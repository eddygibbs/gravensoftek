<?php
/**
 * Loads the Academy services into the admin CMS. Admin Academy pages are
 * restricted to administrators (not editors): they approve payments and
 * manage people.
 */

declare(strict_types=1);

require_once __DIR__ . '/../../includes/academy/bootstrap.php';

/** The admin as an "actor" array for the Academy services. */
function academy_admin(): array
{
    $u = current_user();
    return ['id' => (int) $u['id'], 'name' => $u['name'] ?: $u['email']];
}

/** Pending-work counts for the sidebar. */
function academy_admin_counts(): array
{
    static $c = null;
    if ($c !== null) {
        return $c;
    }
    if (!academy_ready()) {
        return $c = ['payments' => 0, 'courses' => 0, 'showcase' => 0];
    }
    $row = db_one(
        "SELECT (SELECT COUNT(*) FROM payments WHERE status = 'awaiting') AS payments,
                (SELECT COUNT(*) FROM courses WHERE status = 'review') AS courses,
                (SELECT COUNT(*) FROM showcase_items WHERE status = 'pending') AS showcase"
    ) ?? [];
    return $c = array_map('intval', $row + ['payments' => 0, 'courses' => 0, 'showcase' => 0]);
}

/** Learner-facing status as a Bootstrap badge. */
function academy_badge(string $status): string
{
    $map = [
        'active' => 'success', 'completed' => 'success', 'approved' => 'success', 'published' => 'success',
        'awaiting' => 'maroon', 'awaiting_confirmation' => 'maroon', 'review' => 'maroon', 'pending' => 'maroon',
        'pending_payment' => 'secondary', 'draft' => 'secondary', 'archived' => 'secondary', 'cancelled' => 'secondary',
        'rejected' => 'danger', 'expired' => 'secondary', 'disabled' => 'secondary', 'hidden' => 'secondary',
    ];
    $label = ENROLMENT_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
    return '<span class="badge badge-' . ($map[$status] ?? 'secondary') . '">' . esc($label) . '</span>';
}
