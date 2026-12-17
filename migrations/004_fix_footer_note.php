<?php
/**
 * The footer note's em dash was stored as "?" by an import made without
 * --default-character-set=utf8mb4. Repair it only if it is still mangled.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $stmt = $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = 'footer_note' AND setting_value = ?");
    $stmt->execute(['Gravensoft Tech — engineering and design, built in Kampala.', 'Gravensoft Tech ? engineering and design, built in Kampala.']);
};
