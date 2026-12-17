<?php
/**
 * Document head.
 *
 * Pages set these before including this file:
 *   $page_title       (string, required)
 *   $page_description (string, required)
 *   $page_path        (string, e.g. '' for home, 'about.php')
 *   $page_type        (string, optional — 'website' | 'article')
 *   $og_image_path    (string, optional — relative path to a share image)
 *   $breadcrumbs      (array, optional — [['label' => .., 'href' => ..], ..])
 *   $extra_schema     (string, optional — additional JSON-LD blocks)
 *   $body_class       (string, optional)
 *   $extra_css        (array, optional — extra stylesheet paths, relative)
 *   $meta_robots      (string, optional — overrides the robots meta)
 */

if (!defined('APP_ROOT')) {
    require_once __DIR__ . '/config.php';
}

$s = settings();

$page_type       = $page_type ?? 'website';
$page_path       = $page_path ?? '';
$canonical       = site_url($page_path);
$og_image        = site_url($og_image_path ?? 'assets/images/og-cover.jpg');
$page_title      = $page_title ?? $s['seo_default_title'];
$page_description = $page_description ?? $s['seo_default_description'];

// ---- Organization schema (present on every page) --------------------
$sameAs = array_values(array_filter([
    $s['social_linkedin'] ?? '',
    $s['social_x'] ?? '',
    $s['social_instagram'] ?? '',
    $s['social_github'] ?? '',
]));

$org = [
    '@context'    => 'https://schema.org',
    '@type'       => 'Organization',
    '@id'         => site_url('#organization'),
    'name'        => $s['company_name'],
    'url'         => site_url(''),
    'logo'        => site_url($s['logo_path']),
    'image'       => site_url('assets/images/logo.jpg'),
    'description' => $s['company_description'],
    'email'       => $s['contact_email'],
    'telephone'   => $s['contact_phone'],
    'address'     => [
        '@type'           => 'PostalAddress',
        'addressLocality' => $s['contact_city'],
        'addressCountry'  => 'UG',
    ],
    'areaServed'  => ['Uganda', 'East Africa', 'International'],
    'knowsAbout'  => [
        'Software development',
        'Digital product design',
        'Artificial intelligence applications',
        'Data analytics and dashboards',
        'Internet of Things',
        'Embedded systems',
        'Brand identity and digital experience',
        'ICT consulting and digital transformation',
        'Technology training and education',
    ],
    'department'  => [
        '@type'       => 'EducationalOrganization',
        '@id'         => site_url('academy#academy'),
        'name'        => 'Gravensoft Academy',
        'url'         => site_url('academy'),
        'description' => 'Cohort-based courses in software development, AI, mobile and connected hardware, taught by Gravensoft engineers with weekly live studios, reviewed assignments and verifiable certificates.',
        'parentOrganization' => ['@id' => site_url('#organization')],
    ],
];
if ($sameAs) {
    $org['sameAs'] = $sameAs;
}

// ---- WebSite schema -------------------------------------------------
$website = [
    '@context'   => 'https://schema.org',
    '@type'      => 'WebSite',
    '@id'        => site_url('#website'),
    'url'        => site_url(''),
    'name'       => $s['company_name'],
    'publisher'  => ['@id' => site_url('#organization')],
    'inLanguage' => 'en-UG',
];

// ---- Breadcrumb schema ---------------------------------------------
$breadcrumb_schema = '';
if (!empty($breadcrumbs)) {
    $items = [];
    $pos = 1;
    foreach ($breadcrumbs as $crumb) {
        $items[] = [
            '@type'    => 'ListItem',
            'position' => $pos++,
            'name'     => $crumb['label'],
            'item'     => site_url($crumb['href'] ?? ''),
        ];
    }
    $breadcrumb_schema = json_ld([
        '@context'        => 'https://schema.org',
        '@type'           => 'BreadcrumbList',
        'itemListElement' => $items,
    ]);
}
?>
<!DOCTYPE html>
<html lang="en-UG">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#F6F1EA" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#0E0F11" media="(prefers-color-scheme: dark)">
<meta name="color-scheme" content="light dark">
<script<?= function_exists('csp_nonce') ? ' nonce="' . esc(csp_nonce()) . '"' : '' ?>>
(function(){try{var t=localStorage.getItem('gs-theme');if(t==='dark'||t==='light'){document.documentElement.setAttribute('data-theme',t);}}catch(e){}})();
</script>

<title><?= esc($page_title) ?></title>
<meta name="description" content="<?= esc($page_description) ?>">
<meta name="robots" content="<?= esc($meta_robots ?? 'index, follow, max-image-preview:large, max-snippet:-1') ?>">
<link rel="canonical" href="<?= esc($canonical) ?>">

<meta property="og:site_name" content="<?= esc($s['company_name']) ?>">
<meta property="og:title" content="<?= esc($page_title) ?>">
<meta property="og:description" content="<?= esc($page_description) ?>">
<meta property="og:type" content="<?= esc($page_type) ?>">
<meta property="og:url" content="<?= esc($canonical) ?>">
<meta property="og:image" content="<?= esc($og_image) ?>">
<meta property="og:locale" content="en_UG">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= esc($page_title) ?>">
<meta name="twitter:description" content="<?= esc($page_description) ?>">
<meta name="twitter:image" content="<?= esc($og_image) ?>">

<link rel="icon" type="image/png" sizes="64x64" href="assets/images/favicon-64.png">
<link rel="icon" type="image/png" sizes="32x32" href="assets/images/favicon-32.png">
<link rel="apple-touch-icon" href="assets/images/favicon-180.png">

<link rel="preload" href="assets/fonts/files/pjs-700.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/files/inter-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= esc(asset('assets/fonts/fonts.css')) ?>">
<link rel="stylesheet" href="<?= esc(asset('assets/css/style.css')) ?>">
<?php foreach ($extra_css ?? [] as $__css): ?>
<link rel="stylesheet" href="<?= esc(asset($__css)) ?>">
<?php endforeach; ?>

<?= json_ld($org) ?>
<?= json_ld($website) ?>
<?= $breadcrumb_schema ?>
<?= $extra_schema ?? '' ?>
</head>
<body<?= isset($body_class) ? ' class="' . esc($body_class) . '"' : '' ?>>
<a class="skip-link" href="#main">Skip to content</a>
