<?php
/**
 * Live studios move to meeting links only (Google Meet, Zoom, Teams...).
 * The embedded Jitsi room is gone: meet.jit.si now needs a moderator
 * login and limits embedding.
 *
 * - intakes.meeting_url: one recurring link per intake; a session's own
 *   join_url overrides it.
 * - every session becomes provider 'link'; Jitsi room names are dropped.
 * - the local demo session ("Demo studio: live walkthrough") is removed.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    if (!$pdo->query("SHOW COLUMNS FROM intakes LIKE 'meeting_url'")->fetch()) {
        $pdo->exec('ALTER TABLE intakes ADD COLUMN meeting_url VARCHAR(500) NULL AFTER seats');
    }

    $pdo->exec("UPDATE live_sessions SET provider = 'link' WHERE provider <> 'link'");
    $pdo->exec("ALTER TABLE live_sessions MODIFY provider ENUM('link') NOT NULL DEFAULT 'link'");
    if ($pdo->query("SHOW COLUMNS FROM live_sessions LIKE 'room_name'")->fetch()) {
        $pdo->exec('ALTER TABLE live_sessions DROP COLUMN room_name');
    }

    $pdo->exec("DELETE FROM live_sessions WHERE title = 'Demo studio: live walkthrough'");
};
