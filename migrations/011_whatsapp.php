<?php
/**
 * WhatsApp: a group invite link per intake (set by the instructor, shown to
 * that intake's enrolled learners) and editable settings for the floating
 * WhatsApp chat on the public site.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    if (!$pdo->query("SHOW COLUMNS FROM intakes LIKE 'whatsapp_url'")->fetch()) {
        $pdo->exec('ALTER TABLE intakes ADD COLUMN whatsapp_url VARCHAR(255) NULL AFTER meeting_url');
    }
    $ins = $pdo->prepare('INSERT IGNORE INTO site_settings (setting_key, setting_value, setting_group, label, input_type, display_order) VALUES (?, ?, ?, ?, ?, ?)');
    $ins->execute(['whatsapp_number', '+256 700 000 000', 'contact', 'WhatsApp number (international format, for the chat button)', 'text', 3]);
    $ins->execute(['whatsapp_greeting', 'Hello! You are chatting with the Gravensoft team in Kampala. Ask about a project, an Academy course or anything else, and we will reply on WhatsApp.', 'contact', 'WhatsApp chat greeting', 'textarea', 4]);
    $ins->execute(['whatsapp_hours', 'Usually replies within an hour, Monday to Friday', 'contact', 'WhatsApp reply time (shown under the name)', 'text', 5]);
};
