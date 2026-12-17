<?php
/**
 * Real photography for services, projects and articles.
 *
 * Photos live in assets/images/photos (Unsplash License, see CREDITS.md
 * in that folder). Only records with no uploaded image are touched, so an
 * image chosen in the admin is never replaced.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $dir = 'assets/images/photos/';
    $sets = [
        'services' => ['image', 'slug', [
            'digital-products' => 'svc-digital-products', 'software-development' => 'svc-software-development',
            'ai-data' => 'svc-ai-data', 'iot-smart-technology' => 'svc-iot',
            'branding-digital-experience' => 'svc-branding', 'ict-digital-transformation' => 'svc-transformation',
        ]],
        'projects' => ['image', 'slug', [
            'farm-intelligence-platform' => 'proj-farm', 'smart-waste-network' => 'proj-waste',
            'property-operations-platform' => 'proj-property', 'institution-management-suite' => 'proj-institution',
            'intelligent-business-dashboard' => 'proj-dashboard', 'connected-security-prototype' => 'proj-security',
        ]],
        'posts' => ['featured_image', 'slug', [
            'how-ai-is-changing-business-software-in-africa' => 'post-ai',
            'from-sensors-to-decisions-understanding-iot-systems' => 'post-iot',
            'why-digital-transformation-fails-without-process-design' => 'post-transformation',
            'building-software-for-real-world-african-businesses' => 'post-software',
            'what-to-consider-before-building-a-custom-management-system' => 'post-systems',
            'the-rise-of-intelligent-dashboards' => 'post-data',
        ]],
    ];
    foreach ($sets as $table => [$col, $key, $map]) {
        $stmt = $pdo->prepare("UPDATE {$table} SET {$col} = ? WHERE {$key} = ? AND ({$col} IS NULL OR {$col} = '')");
        foreach ($map as $slug => $file) {
            $stmt->execute([$dir . $file . '.jpg', $slug]);
        }
    }
};
