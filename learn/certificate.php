<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();

$cert = certificate_by_code(get_str('code'));
if (!$cert || (int) $cert['learner_id'] !== (int) $me['id']) {
    http_response_code(404);
    flash('error', 'That certificate could not be found.');
    redirect('certificates');
}
$verifyUrl = site_url('verify.php?code=' . $cert['code'] . '&seal=' . rawurlencode(certificate_seal($cert)));

portal_start(['title' => 'Certificate', 'active' => 'certificates', 'me' => $me, 'wide' => true,
    'crumbs' => [['label' => 'Certificates', 'href' => 'certificates'], ['label' => $cert['course_title']]],
    'actions' => '<button class="btn btn--sm no-print" type="button" data-print>Print or save as PDF</button> <a class="btn btn--sm btn--ghost no-print" href="' . esc($verifyUrl) . '" target="_blank" rel="noopener">Public verification link</a>']);
?>
<style>@page { size: A4 landscape; margin: 6mm; }</style>
<?= certificate_document($cert, $verifyUrl, $SITE) ?>
<p class="doc-note no-print">The QR code opens the public record of this certificate. Anyone checking it should see the same name, course and seal shown here.</p>
<?php portal_end(); ?>
