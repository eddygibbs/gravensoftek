<?php
/**
 * Real WhatsApp number for the floating chat and the footer button.
 * Only replaces the placeholder, so a number edited in Admin > Settings
 * is never overwritten.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->prepare("UPDATE site_settings SET setting_value = ? WHERE setting_key = 'whatsapp_number' AND (setting_value IS NULL OR setting_value = '' OR setting_value = '+256 700 000 000')")
        ->execute(['+256 772 375 905']);
};
