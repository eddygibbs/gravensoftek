<?php
/**
 * Live studio reminders: learners get a notification the day before a
 * session. reminded_at records that a session's reminder has gone out.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $has = $pdo->query("SHOW COLUMNS FROM live_sessions LIKE 'reminded_at'")->fetch();
    if (!$has) {
        $pdo->exec('ALTER TABLE live_sessions ADD COLUMN reminded_at DATETIME NULL AFTER status');
    }
};
