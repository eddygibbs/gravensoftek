<?php
/**
 * llms.txt (https://llmstxt.org): a plain Markdown guide to the public site
 * for AI assistants and answer engines. Served at /llms.txt by .htaccess and
 * generated from the database so it never goes stale.
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/academy/bootstrap.php';

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: public, max-age=3600');

$s = settings();
$line = static fn(string $v): string => trim((string) preg_replace('/\s+/', ' ', strip_tags($v)));
$out = [];

$out[] = '# ' . $s['company_name'];
$out[] = '';
$out[] = '> ' . $line($s['company_description']);
$out[] = '';
$out[] = 'Based in ' . $line($s['contact_address']) . '. Contact: ' . $s['contact_email'] . ($s['contact_phone'] ? ', ' . $s['contact_phone'] : '') . '.';
$out[] = 'Gravensoft Tech builds software for clients and runs Gravensoft Academy, a cohort-based learning platform taught by its engineers. Prices are in Uganda shillings (UGX). Times are East Africa Time (EAT, UTC+3).';
$out[] = '';

$out[] = '## Services';
$out[] = '';
foreach (get_services(false) as $svc) {
    $out[] = '- [' . $svc['name'] . '](' . site_url('services.php') . '#' . $svc['slug'] . '): ' . $line((string) $svc['short_description']);
}
$out[] = '';

if (academy_ready()) {
    $out[] = '## Gravensoft Academy';
    $out[] = '';
    $out[] = 'Courses run in small intakes with a weekly live studio on Google Meet or Zoom, written feedback on every assignment, a capstone project and a certificate that anyone can verify. Payment by mobile money or bank, in full, in instalments or monthly, depending on the course.';
    $out[] = '';
    foreach (catalogue_courses(['per' => 50])['items'] as $c) {
        $price = $c['pricing_model'] === 'free' ? 'free'
            : ($c['pricing_model'] === 'subscription' ? ugx((int) $c['monthly_price_ugx']) . ' per month' : ugx((int) $c['price_ugx']));
        $next = $c['next_start'] ? 'next intake ' . date('j F Y', strtotime($c['next_start'])) : 'new intake soon';
        $out[] = '- [' . $c['title'] . '](' . site_url('course.php?slug=' . $c['slug']) . '): ' . $line((string) $c['subtitle'])
            . ' ' . level_label($c['level']) . ', ' . (int) $c['duration_weeks'] . ' weeks, ' . $price . ', ' . $next . ', taught by ' . $c['instructor_name'] . '.';
    }
    $out[] = '';
    $out[] = '- [All courses](' . site_url('academy.php') . '): the catalogue with intakes and prices';
    $out[] = '- [Learner showcase](' . site_url('showcase.php') . '): capstone projects published with consent';
    $out[] = '- [Verify a certificate](' . site_url('verify.php') . '): check a certificate code or receipt';
    $out[] = '- [Teach with Gravensoft](' . site_url('teach.php') . '): how instructors are chosen and how to get in touch';
    $out[] = '';
}

$projects = get_projects();
if ($projects) {
    $out[] = '## Selected work';
    $out[] = '';
    foreach ($projects as $p) {
        $out[] = '- [' . $p['name'] . '](' . site_url('project.php?slug=' . $p['slug']) . '): ' . $line((string) $p['short_description']);
    }
    $out[] = '';
}

$posts = get_posts(['limit' => 10]);
if ($posts) {
    $out[] = '## Insights';
    $out[] = '';
    foreach ($posts as $p) {
        $out[] = '- [' . $p['title'] . '](' . site_url('blog-post.php?slug=' . $p['slug']) . ')' . (!empty($p['excerpt']) ? ': ' . $line((string) $p['excerpt']) : '');
    }
    $out[] = '';
}

$out[] = '## Company';
$out[] = '';
$out[] = '- [About](' . site_url('about.php') . '): who we are and how we work';
$out[] = '- [Team](' . site_url('team.php') . '): the engineers behind the work';
$out[] = '- [Contact](' . site_url('contact.php') . '): start a project or ask a question';
$out[] = '';
$out[] = '## Optional';
$out[] = '';
$out[] = '- [Privacy policy](' . site_url('privacy.php') . ')';
$out[] = '- [Terms of use](' . site_url('terms.php') . ')';
$out[] = '- [Refund policy](' . site_url('refunds.php') . ')';
$out[] = '- [Sitemap](' . site_url('sitemap.xml') . ')';

echo implode("\n", $out) . "\n";
