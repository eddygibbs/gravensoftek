<?php
/**
 * Floating WhatsApp chat for the public site.
 *
 * A launcher opens a small chat panel: the team's name and reply time, a
 * typing indicator, a greeting, quick replies that adapt to the page, and a
 * message box. Sending opens WhatsApp (wa.me) with the message filled in;
 * nothing is stored or sent from this site. Number, greeting and reply time
 * are edited in Admin > Settings (contact group).
 */

declare(strict_types=1);

/** Digits-only international number for wa.me, or '' when none is set. */
function whatsapp_number(): string
{
    $s = settings();
    $raw = (string) ($s['whatsapp_number'] ?? '') !== '' ? (string) $s['whatsapp_number'] : (string) ($s['contact_phone'] ?? '');
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (str_starts_with($digits, '0') && strlen($digits) === 10) {
        $digits = '256' . substr($digits, 1);   // local Ugandan format, 07xx xxx xxx
    }
    return strlen($digits) >= 9 ? $digits : '';
}

/**
 * @param string $context Short description of what the visitor is looking at,
 *                        e.g. 'the IoT Systems with the ESP32 course'. Shapes the
 *                        first quick reply.
 */
function whatsapp_widget(string $context = ''): string
{
    $number = whatsapp_number();
    if ($number === '') {
        return '';
    }
    $s = settings();
    $greeting = trim((string) ($s['whatsapp_greeting'] ?? '')) ?: 'Hello! You are chatting with the Gravensoft team in Kampala. How can we help?';
    $hours = trim((string) ($s['whatsapp_hours'] ?? '')) ?: 'Usually replies within an hour';

    $chips = [];
    if ($context !== '') {
        $chips[] = ['Ask about ' . $context, 'Hello Gravensoft, I would like to know more about ' . $context . '.'];
    }
    $chips[] = ['Start a project', 'Hello Gravensoft, I would like to talk about a project.'];
    if (stripos($context, 'academy') === false && stripos($context, 'course') === false) {
        $chips[] = ['Academy courses and fees', 'Hello Gravensoft Academy, I would like to know about your courses, fees and the next intake.'];
    } else {
        $chips[] = ['Fees and payment plans', 'Hello Gravensoft Academy, could you tell me about fees, instalments and mobile money payment?'];
    }
    $chips[] = ['Something else', ''];

    $chipHtml = '';
    foreach (array_slice($chips, 0, 4) as [$label, $text]) {
        $chipHtml .= '<button type="button" class="wa__chip" data-wa-chip="' . esc($text) . '">' . esc($label) . '</button>';
    }

    return '<div class="wa" data-wa data-number="' . esc($number) . '">'
        . '<section class="wa__panel" id="waPanel" role="dialog" aria-labelledby="waTitle" hidden>'
        . '<header class="wa__head">'
        . '<span class="wa__avatar"><img src="' . esc(asset('assets/images/logo-mark.png')) . '" alt="" width="40" height="40"><i class="wa__online"></i></span>'
        . '<span class="wa__who"><strong id="waTitle">' . esc($s['company_name']) . '</strong><span>' . esc($hours) . '</span></span>'
        . '<button type="button" class="wa__close" data-wa-close aria-label="Close chat">' . icon('close') . '</button>'
        . '</header>'
        . '<div class="wa__body" data-wa-body aria-live="polite">'
        . '<p class="wa__day"><span>Today</span></p>'
        . '<div class="wa__typing" data-wa-typing aria-label="Typing"><span></span><span></span><span></span></div>'
        . '<div class="wa__msg wa__msg--in" data-wa-greet hidden><p>' . esc($greeting) . '</p><time data-wa-time></time></div>'
        . '<div class="wa__chips" data-wa-chips hidden>' . $chipHtml . '</div>'
        . '</div>'
        . '<form class="wa__compose" data-wa-form>'
        . '<label class="sr-only" for="waText">Your message</label>'
        . '<textarea id="waText" rows="1" maxlength="1000" placeholder="Type a message" data-wa-text></textarea>'
        . '<button class="wa__send" type="submit" aria-label="Send on WhatsApp">' . icon('send') . '</button>'
        . '</form>'
        . '<p class="wa__note">' . icon('whatsapp') . ' Continues in WhatsApp. Nothing is sent until you press send there.</p>'
        . '</section>'
        . '<div class="wa__teaser" data-wa-teaser hidden><button type="button" class="wa__teaser-close" data-wa-teaser-close aria-label="Dismiss">' . icon('close') . '</button>'
        . '<button type="button" class="wa__teaser-body" data-wa-open><strong>' . esc($s['company_name']) . '</strong>Questions about a project or a course? Chat with us on WhatsApp.</button></div>'
        . '<button type="button" class="wa__fab" data-wa-toggle aria-expanded="false" aria-controls="waPanel" aria-label="Chat with us on WhatsApp">'
        . '<span class="wa__fab-icon">' . icon('whatsapp') . icon('close', 'wa__fab-x') . '</span><span class="wa__fab-label">Chat with us</span><b class="wa__badge" data-wa-badge aria-hidden="true">1</b>'
        . '</button>'
        . '</div>';
}
