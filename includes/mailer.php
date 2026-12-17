<?php
/**
 * Plain-text email over authenticated SMTP, with no dependencies.
 *
 * Used when SMTP_HOST is configured (Docker / production). Supports
 * STARTTLS on port 587 (SMTP_SECURE=tls) and implicit TLS on port 465
 * (SMTP_SECURE=ssl). Certificates are always verified.
 */

declare(strict_types=1);

/**
 * Send one message. Returns true when the server accepted it for
 * delivery; on failure logs the reason and returns false.
 */
function smtp_send(string $to, string $subject, string $body, string $fromEmail, string $fromName = ''): bool
{
    $clean = static fn(string $s): string => str_replace(["\r", "\n"], '', $s);
    $to = $clean($to);
    $fromEmail = $clean($fromEmail);
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('SMTP: invalid sender or recipient address');
        return false;
    }

    $secure = SMTP_SECURE === 'ssl' ? 'ssl' : 'tls';
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . SMTP_HOST . ':' . SMTP_PORT;
    $context = stream_context_create(['ssl' => [
        'verify_peer'      => true,
        'verify_peer_name' => true,
        'peer_name'        => SMTP_HOST,
    ]]);

    $errno = 0;
    $errstr = '';
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if (!$fp) {
        error_log("SMTP: cannot connect to {$remote}: {$errstr}");
        return false;
    }
    stream_set_timeout($fp, 20);

    $hostname = preg_replace('/[^A-Za-z0-9.-]/', '', (string) (gethostname() ?: 'localhost')) ?: 'localhost';

    try {
        smtp_expect($fp, 220);
        smtp_command($fp, "EHLO {$hostname}", 250);
        if ($secure === 'tls') {
            smtp_command($fp, 'STARTTLS', 220);
            $crypto = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
            if (!stream_socket_enable_crypto($fp, true, $crypto)) {
                throw new RuntimeException('STARTTLS negotiation failed');
            }
            smtp_command($fp, "EHLO {$hostname}", 250);
        }
        if (SMTP_USER !== '') {
            smtp_command($fp, 'AUTH LOGIN', 334);
            smtp_command($fp, base64_encode(SMTP_USER), 334);
            smtp_command($fp, base64_encode(SMTP_PASS), 235, true);
        }
        smtp_command($fp, "MAIL FROM:<{$fromEmail}>", 250);
        smtp_command($fp, "RCPT TO:<{$to}>", [250, 251]);
        smtp_command($fp, 'DATA', 354);

        $domain = substr(strrchr($fromEmail, '@') ?: '@localhost', 1);
        $fromHeader = $fromName !== ''
            ? '=?UTF-8?B?' . base64_encode($clean($fromName)) . "?= <{$fromEmail}>"
            : $fromEmail;
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . $fromHeader,
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($clean($subject)) . '?=',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        $data = implode("\r\n", $headers) . "\r\n\r\n"
            . rtrim(chunk_split(base64_encode($body), 76, "\r\n")) . "\r\n.";
        smtp_command($fp, $data, 250);
        smtp_command($fp, 'QUIT', 221);
        return true;
    } catch (RuntimeException $e) {
        error_log('SMTP: ' . $e->getMessage());
        return false;
    } finally {
        fclose($fp);
    }
}

/** @param resource $fp */
function smtp_command($fp, string $line, int|array $expect, bool $secret = false): void
{
    if (fwrite($fp, $line . "\r\n") === false) {
        throw new RuntimeException('write failed' . ($secret ? '' : " on: {$line}"));
    }
    smtp_expect($fp, $expect);
}

/**
 * Read a (possibly multi-line) reply and check its code.
 *
 * @param resource $fp
 */
function smtp_expect($fp, int|array $expect): void
{
    $reply = '';
    while (($line = fgets($fp, 1024)) !== false) {
        $reply .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') {
            break;
        }
    }
    $code = (int) substr($reply, 0, 3);
    if (!in_array($code, (array) $expect, true)) {
        throw new RuntimeException('unexpected reply: ' . trim($reply !== '' ? $reply : 'connection closed'));
    }
}
