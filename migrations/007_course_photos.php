<?php
/**
 * Photo covers for the seeded courses (Unsplash License, see
 * assets/images/photos/CREDITS.md). Courses with an uploaded cover keep it.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $map = [
        'applied-machine-learning-python' => 'course-ml',
        'ai-engineering-llm-applications' => 'course-llm',
        'ai-for-business-teams' => 'course-ai-business',
        'full-stack-web-development-php-mysql' => 'course-fullstack',
        'modern-web-apps-react' => 'course-react',
        'iot-systems-esp32' => 'course-iot',
        'robotics-embedded-control' => 'course-robotics',
        'mobile-apps-react-native' => 'course-mobile',
    ];
    $stmt = $pdo->prepare("UPDATE courses SET cover_image = ? WHERE slug = ? AND (cover_image IS NULL OR cover_image = '')");
    foreach ($map as $slug => $file) {
        $stmt->execute(['assets/images/photos/' . $file . '.jpg', $slug]);
    }
};
