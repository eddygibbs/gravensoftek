<?php
/**
 * Gravensoft Academy — loads configuration and every Academy service.
 * Public academy pages, the learner portal, the instructor studio and the
 * admin Academy section all start here.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

foreach (['core', 'auth', 'catalogue', 'commerce', 'learning', 'covers', 'qr', 'ui', 'teach', 'documents'] as $__service) {
    $__file = __DIR__ . '/' . $__service . '.php';
    if (is_file($__file)) {
        require_once $__file;
    }
}
unset($__service, $__file);

/** True once the Academy tables exist (migrations have been run). */
function academy_ready(): bool
{
    static $ready = null;
    if ($ready === null) {
        $ready = db() !== null && db_value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'learners'", [], 0) > 0;
    }
    return $ready;
}
