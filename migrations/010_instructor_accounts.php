<?php
/**
 * Instructor accounts are created by an admin only and are teaching-only.
 * The old self-service application flow is gone: any application still
 * pending is copied into the admin's Messages as a teaching enquiry (so
 * nothing is lost), then the application state is cleared.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pending = $pdo->query("SELECT name, email, phone, expertise, application_note, applied_at FROM learners
                            WHERE application_status = 'pending' AND role = 'student' AND email NOT LIKE 'e2e-%'")->fetchAll(PDO::FETCH_ASSOC);
    $ins = $pdo->prepare('INSERT INTO contact_messages (name, email, phone, project_type, message, created_at) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($pending as $p) {
        $msg = 'Areas they would teach: ' . ($p['expertise'] ?: 'not given') . "\n\n" . ($p['application_note'] ?: '')
             . "\n\n(Moved from the old in-portal application. They have a learner account with this email, so their instructor account needs a different address.)";
        $ins->execute([$p['name'], $p['email'], $p['phone'], 'Teaching enquiry', $msg, $p['applied_at'] ?: date('Y-m-d H:i:s')]);
    }
    $pdo->exec("UPDATE learners SET application_status = 'none', application_note = NULL, application_reply = NULL, applied_at = NULL WHERE role = 'student'");
};
