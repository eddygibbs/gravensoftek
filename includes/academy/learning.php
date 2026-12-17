<?php
/**
 * Learning: progress, completion and certificates, activity (heatmap,
 * streaks, weekly goal), "Up next", notifications and the request-time
 * maintenance jobs.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// Activity
// ---------------------------------------------------------------------

/** Kinds that count as learning (login alone does not). */
const LEARNING_KINDS = ['lesson', 'submission', 'question', 'reply', 'session', 'enrol'];

function activity_record(int $learnerId, string $kind, ?int $courseId = null, ?int $refId = null): void
{
    db_run(
        'INSERT INTO activity_log (learner_id, course_id, kind, ref_id, day, created_at) VALUES (?, ?, ?, ?, ?, ?)',
        [$learnerId, $courseId, mb_substr($kind, 0, 30), $refId, today_sql(), now_sql()]
    );
    if ($courseId) {
        db_run('UPDATE enrolments SET last_activity_at = ? WHERE learner_id = ? AND course_id = ?', [now_sql(), $learnerId, $courseId]);
    }
}

/** day (Y-m-d) => count of learning actions, for the last $weeks weeks. */
function activity_heatmap(int $learnerId, int $weeks = 20): array
{
    $from = academy_now()->modify('-' . ($weeks * 7) . ' days')->format('Y-m-d');
    $rows = db_all(
        'SELECT day, COUNT(*) AS n FROM activity_log
         WHERE learner_id = ? AND day >= ? AND kind IN (' . in_list(LEARNING_KINDS) . ')
         GROUP BY day',
        array_merge([$learnerId, $from], LEARNING_KINDS)
    );
    $out = [];
    foreach ($rows as $r) {
        $out[$r['day']] = (int) $r['n'];
    }
    return $out;
}

/** Consecutive days with learning activity, ending today or yesterday. */
function activity_streak(array $heatmap): int
{
    $day = academy_now();
    if (!isset($heatmap[$day->format('Y-m-d')])) {
        $day = $day->modify('-1 day');
    }
    $n = 0;
    while (isset($heatmap[$day->format('Y-m-d')])) {
        $n++;
        $day = $day->modify('-1 day');
    }
    return $n;
}

/** Lessons completed since Monday. */
function lessons_this_week(int $learnerId): int
{
    $monday = academy_now()->modify('monday this week')->format('Y-m-d 00:00:00');
    return (int) db_value('SELECT COUNT(*) FROM lesson_progress WHERE learner_id = ? AND completed_at >= ?', [$learnerId, $monday], 0);
}

// ---------------------------------------------------------------------
// Progress
// ---------------------------------------------------------------------

/**
 * Everything needed to draw a learner's Path for one course:
 * completed lesson ids and the latest submission per assignment.
 */
function learner_course_state(int $learnerId, int $courseId): array
{
    $done = db_all('SELECT lesson_id FROM lesson_progress WHERE learner_id = ? AND course_id = ? AND completed_at IS NOT NULL', [$learnerId, $courseId]);
    $subs = db_all(
        'SELECT s.* FROM submissions s
         JOIN (SELECT assignment_id, MAX(attempt) AS a FROM submissions WHERE learner_id = ? AND course_id = ? GROUP BY assignment_id) t
           ON t.assignment_id = s.assignment_id AND t.a = s.attempt
         WHERE s.learner_id = ?',
        [$learnerId, $courseId, $learnerId]
    );
    $byAssignment = [];
    foreach ($subs as $s) {
        $byAssignment[(int) $s['assignment_id']] = $s;
    }
    return ['lessons' => array_flip(array_map('intval', array_column($done, 'lesson_id'))), 'submissions' => $byAssignment];
}

/** Is a Path item finished for this learner? */
function path_item_done(array $item, array $state): bool
{
    if ($item['type'] === 'lesson') {
        return isset($state['lessons'][(int) $item['id']]);
    }
    $s = $state['submissions'][(int) $item['id']] ?? null;
    return $s !== null && $s['status'] === 'graded';
}

/** Status word for an assignment item: todo | submitted | revise | graded */
function assignment_state(array $item, array $state): string
{
    $s = $state['submissions'][(int) $item['id']] ?? null;
    return $s['status'] ?? 'todo';
}

function lesson_set_complete(int $learnerId, array $lesson, bool $complete): void
{
    db_run(
        'INSERT INTO lesson_progress (learner_id, lesson_id, course_id, completed_at, last_viewed_at)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE completed_at = ?, last_viewed_at = ?',
        [$learnerId, $lesson['id'], $lesson['course_id'], $complete ? now_sql() : null, now_sql(), $complete ? now_sql() : null, now_sql()]
    );
    if ($complete) {
        activity_record($learnerId, 'lesson', (int) $lesson['course_id'], (int) $lesson['id']);
    }
    enrolment_recompute($learnerId, (int) $lesson['course_id']);
}

function lesson_touch(int $learnerId, array $lesson): void
{
    db_run(
        'INSERT INTO lesson_progress (learner_id, lesson_id, course_id, last_viewed_at) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE last_viewed_at = ?',
        [$learnerId, $lesson['id'], $lesson['course_id'], now_sql(), now_sql()]
    );
}

/**
 * Recalculate the cached progress percentage and complete the enrolment
 * (issuing a certificate) when every lesson is done and every assignment
 * — including the capstone — has a passing grade.
 */
function enrolment_recompute(int $learnerId, int $courseId): int
{
    $e = enrolment_for($learnerId, $courseId);
    if (!$e || !in_array($e['status'], ['active', 'completed'], true)) {
        return 0;
    }
    $totals = course_totals($courseId);
    $lessonsDone = (int) db_value('SELECT COUNT(*) FROM lesson_progress WHERE learner_id = ? AND course_id = ? AND completed_at IS NOT NULL', [$learnerId, $courseId], 0);
    $passed = (int) db_value(
        'SELECT COUNT(DISTINCT s.assignment_id) FROM submissions s JOIN assignments a ON a.id = s.assignment_id
         WHERE s.learner_id = ? AND s.course_id = ? AND s.status = "graded" AND s.grade >= a.pass_points',
        [$learnerId, $courseId], 0
    );
    $all = $totals['lessons'] + $totals['assignments'];
    $pct = $all > 0 ? (int) floor(($lessonsDone + $passed) * 100 / $all) : 0;
    db_run('UPDATE enrolments SET progress_pct = ? WHERE id = ?', [min(100, $pct), $e['id']]);

    $paidUp = $e['access_type'] !== 'instalment' || (int) $e['instalments_paid'] >= (int) $e['instalments_total'];
    if ($all > 0 && $lessonsDone >= $totals['lessons'] && $passed >= $totals['assignments'] && $e['status'] === 'active' && $paidUp) {
        db_run("UPDATE enrolments SET status = 'completed', completed_at = ? WHERE id = ?", [now_sql(), $e['id']]);
        $code = certificate_issue($learnerId, $courseId, (int) $e['id']);
        $course = db_one('SELECT title FROM courses WHERE id = ?', [$courseId]);
        notify($learnerId, 'certificate', 'Certificate issued: ' . ($course['title'] ?? 'course'),
            'Congratulations on finishing. Your certificate is ready to download and share.', 'certificate.php?code=' . $code);
    }
    return $pct;
}

// ---------------------------------------------------------------------
// Up next
// ---------------------------------------------------------------------

/**
 * The single next thing to do across the learner's active courses:
 * the first unfinished Path item in the course touched most recently.
 */
function up_next(int $learnerId): ?array
{
    $enrolments = db_all(
        "SELECT e.*, c.title AS course_title, c.slug, c.cover_motif, c.cover_image, c.level, c.duration_weeks,
                cat.accent, cat.slug AS category_slug
         FROM enrolments e JOIN courses c ON c.id = e.course_id LEFT JOIN course_categories cat ON cat.id = c.category_id
         WHERE e.learner_id = ? AND e.status = 'active' AND (e.access_until IS NULL OR e.access_until > ?)
         ORDER BY e.last_activity_at IS NULL, e.last_activity_at DESC, e.activated_at DESC LIMIT 3",
        [$learnerId, now_sql()]
    );
    foreach ($enrolments as $e) {
        $flat = course_path_flat(course_path((int) $e['course_id']));
        $state = learner_course_state($learnerId, (int) $e['course_id']);
        foreach ($flat as $item) {
            if ($item['type'] === 'assignment' && assignment_state($item, $state) === 'submitted') {
                continue; // waiting on the instructor, not on the learner
            }
            if (!path_item_done($item, $state)) {
                return ['enrolment' => $e, 'item' => $item];
            }
        }
    }
    return null;
}

// ---------------------------------------------------------------------
// Assignments
// ---------------------------------------------------------------------

/** Due date for an assignment within an intake (end of that day). */
function assignment_due(array $assignment, ?array $intake): ?string
{
    if (!$intake) {
        return null;
    }
    return (new DateTimeImmutable($intake['starts_on']))->modify('+' . (int) $assignment['due_offset_days'] . ' days')->format('Y-m-d 23:59:00');
}

/** Decode a rubric into [ ['criterion'=>..,'points'=>..], .. ]. */
function rubric_rows(?string $json): array
{
    $rows = json_decode((string) $json, true);
    if (!is_array($rows)) {
        return [];
    }
    $out = [];
    foreach ($rows as $r) {
        if (is_array($r) && !empty($r['criterion'])) {
            $out[] = ['criterion' => (string) $r['criterion'], 'points' => max(0, (int) ($r['points'] ?? 0)), 'guide' => (string) ($r['guide'] ?? '')];
        }
    }
    return $out;
}

// ---------------------------------------------------------------------
// Certificates
// ---------------------------------------------------------------------

/** Issue (once) and return the verification code. */
function certificate_issue(int $learnerId, int $courseId, ?int $enrolmentId): string
{
    $existing = db_value('SELECT code FROM certificates WHERE learner_id = ? AND course_id = ?', [$learnerId, $courseId]);
    if ($existing) {
        return (string) $existing;
    }
    $learner = db_one('SELECT name FROM learners WHERE id = ?', [$learnerId]);
    $course = db_one('SELECT title FROM courses WHERE id = ?', [$courseId]);
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($try = 0; $try < 5; $try++) {
        $raw = '';
        for ($i = 0; $i < 10; $i++) {
            $raw .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $code = 'GSA-' . substr($raw, 0, 4) . '-' . substr($raw, 4, 4) . '-' . substr($raw, 8, 2);
        $ok = db_run(
            'INSERT INTO certificates (learner_id, course_id, enrolment_id, code, learner_name, course_title, issued_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$learnerId, $courseId, $enrolmentId, $code, $learner['name'] ?? '', $course['title'] ?? '', now_sql()]
        );
        if ($ok) {
            return $code;
        }
    }
    throw new RuntimeException('Could not issue a certificate code.');
}

function certificate_by_code(string $code): ?array
{
    $code = strtoupper(trim($code));
    if (preg_match('/^GSA-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{2}$/', $code) !== 1) {
        return null;
    }
    return db_one(
        'SELECT ce.*, c.slug AS course_slug, c.duration_weeks, c.hours_per_week, l.name AS instructor_name, e.intake_id, i.starts_on, i.ends_on
         FROM certificates ce
         JOIN courses c ON c.id = ce.course_id
         JOIN learners l ON l.id = c.instructor_id
         LEFT JOIN enrolments e ON e.id = ce.enrolment_id
         LEFT JOIN intakes i ON i.id = e.intake_id
         WHERE ce.code = ? LIMIT 1',
        [$code]
    );
}

// ---------------------------------------------------------------------
// Notifications
// ---------------------------------------------------------------------

function notify(int $learnerId, string $kind, string $title, string $body = '', string $link = ''): void
{
    // Links are portal-relative paths only.
    $link = safe_redirect_target($link, '');
    db_run(
        'INSERT INTO notifications (learner_id, kind, title, body, link, created_at) VALUES (?, ?, ?, ?, ?, ?)',
        [$learnerId, mb_substr($kind, 0, 30), mb_substr($title, 0, 200), $body !== '' ? mb_substr($body, 0, 500) : null, $link !== '' ? $link : null, now_sql()]
    );
}

/** Notify every learner enrolled (active) in a course, optionally one intake. */
function notify_course(int $courseId, ?int $intakeId, string $kind, string $title, string $body, string $link): int
{
    $params = [$courseId];
    $sql = "SELECT learner_id FROM enrolments WHERE course_id = ? AND status IN ('active','completed')";
    if ($intakeId) {
        $sql .= ' AND intake_id = ?';
        $params[] = $intakeId;
    }
    $ids = array_map('intval', array_column(db_all($sql, $params), 'learner_id'));
    foreach ($ids as $id) {
        notify($id, $kind, $title, $body, $link);
    }
    return count($ids);
}

function notifications_unread(int $learnerId): int
{
    return (int) db_value('SELECT COUNT(*) FROM notifications WHERE learner_id = ? AND read_at IS NULL', [$learnerId], 0);
}

function notifications_recent(int $learnerId, int $limit = 8, int $offset = 0): array
{
    return db_all(
        'SELECT * FROM notifications WHERE learner_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset),
        [$learnerId]
    );
}

function notifications_mark_read(int $learnerId, ?int $id = null): void
{
    if ($id) {
        db_run('UPDATE notifications SET read_at = ? WHERE id = ? AND learner_id = ? AND read_at IS NULL', [now_sql(), $id, $learnerId]);
        return;
    }
    db_run('UPDATE notifications SET read_at = ? WHERE learner_id = ? AND read_at IS NULL', [now_sql(), $learnerId]);
}

// ---------------------------------------------------------------------
// Request-time jobs (no cron needed)
// ---------------------------------------------------------------------

/**
 * Housekeeping that would normally be a cron job. Runs at most once
 * every five minutes; the atomic UPDATE guarantees one winner when
 * several requests arrive together.
 */
function academy_run_jobs(bool $force = false): bool
{
    $pdo = db();
    if (!$pdo) {
        return false;
    }
    db_run('INSERT IGNORE INTO academy_jobs (name, last_run) VALUES ("maintenance", "2000-01-01 00:00:00")');
    $claimed = $force
        ? db_run('UPDATE academy_jobs SET last_run = ? WHERE name = "maintenance"', [now_sql()])
        : db_run('UPDATE academy_jobs SET last_run = ? WHERE name = "maintenance" AND last_run < ?',
            [now_sql(), academy_now()->modify('-5 minutes')->format('Y-m-d H:i:s')]);
    if (!$claimed) {
        return false;
    }
    try {
        $now = now_sql();

        // 1. Seat holds that ran out: the seat is released but the
        //    payment stays in the queue for review.
        foreach (db_all("SELECT e.id, e.learner_id, c.title FROM enrolments e JOIN courses c ON c.id = e.course_id
                         WHERE e.status = 'awaiting_confirmation' AND e.hold_expires_at IS NOT NULL AND e.hold_expires_at < ?", [$now]) as $row) {
            db_run("UPDATE enrolments SET status = 'pending_payment', hold_expires_at = NULL WHERE id = ? AND status = 'awaiting_confirmation'", [$row['id']]);
            notify((int) $row['learner_id'], 'payment', 'Seat hold expired: ' . $row['title'],
                'Your payment is still being reviewed, but the seat is no longer reserved. Contact the Academy if this is urgent.', 'billing.php');
        }

        // 2. Subscriptions that ran out.
        foreach (db_all("SELECT e.id, e.learner_id, e.course_id, c.title FROM enrolments e JOIN courses c ON c.id = e.course_id
                         WHERE e.access_type = 'subscription' AND e.status = 'active' AND e.access_until IS NOT NULL AND e.access_until < ?", [$now]) as $row) {
            db_run("UPDATE enrolments SET status = 'expired' WHERE id = ?", [$row['id']]);
            notify((int) $row['learner_id'], 'billing', 'Subscription ended: ' . $row['title'],
                'Renew to pick up where you left off. Your progress is saved.', 'checkout.php?enrolment=' . $row['id']);
        }

        // Live studio reminders, sent once, the day before.
        $tomorrow = academy_now()->modify('+24 hours')->format('Y-m-d H:i:s');
        foreach (db_all("SELECT s.id, s.course_id, s.intake_id, s.title, s.starts_at, s.join_url, c.title AS course_title, c.instructor_id
                           FROM live_sessions s JOIN courses c ON c.id = s.course_id
                          WHERE s.status = 'scheduled' AND s.reminded_at IS NULL AND s.starts_at BETWEEN ? AND ?", [$now, $tomorrow]) as $row) {
            // Claim the session first so a parallel run cannot send twice.
            if (!db_run('UPDATE live_sessions SET reminded_at = ? WHERE id = ? AND reminded_at IS NULL', [$now, $row['id']])) {
                continue;
            }
            $learners = db_all("SELECT DISTINCT learner_id FROM enrolments WHERE course_id = ? AND status = 'active'"
                . ($row['intake_id'] ? ' AND intake_id = ?' : ''), $row['intake_id'] ? [$row['course_id'], $row['intake_id']] : [$row['course_id']]);
            foreach ($learners as $l) {
                notify((int) $l['learner_id'], 'session', 'Live studio ' . date('D H:i', strtotime($row['starts_at'])) . ': ' . $row['title'],
                    $row['course_title'] . '. Join opens 10 minutes before the start.', 'session.php?id=' . $row['id']);
            }
            // Warn the instructor if any of those learners would find no link.
            $missing = $row['join_url'] ? 0 : (int) db_value(
                "SELECT COUNT(*) FROM intakes i WHERE i.course_id = ? AND (i.meeting_url IS NULL OR i.meeting_url = '')"
                . ($row['intake_id'] ? ' AND i.id = ?' : " AND EXISTS (SELECT 1 FROM enrolments e WHERE e.intake_id = i.id AND e.status = 'active')"),
                $row['intake_id'] ? [$row['course_id'], $row['intake_id']] : [$row['course_id']]);
            if ($missing && $row['instructor_id'] && $learners) {
                notify((int) $row['instructor_id'], 'session', 'Meeting link needed: ' . $row['title'],
                    'Studio ' . date('D H:i', strtotime($row['starts_at'])) . ' has no meeting link yet. Add one so learners can join.', 'teach/sessions.php');
            }
        }

        // 3. Renewal reminders seven days ahead.
        $soon = academy_now()->modify('+7 days')->format('Y-m-d H:i:s');
        foreach (db_all("SELECT e.id, e.learner_id, e.access_until, c.title FROM enrolments e JOIN courses c ON c.id = e.course_id
                         WHERE e.access_type = 'subscription' AND e.status = 'active' AND e.renewal_notified = 0
                           AND e.access_until IS NOT NULL AND e.access_until BETWEEN ? AND ?", [$now, $soon]) as $row) {
            db_run('UPDATE enrolments SET renewal_notified = 1 WHERE id = ?', [$row['id']]);
            notify((int) $row['learner_id'], 'billing', 'Renewal due ' . date('j M', strtotime($row['access_until'])) . ': ' . $row['title'],
                'Renew before then to keep access without a gap.', 'checkout.php?enrolment=' . $row['id']);
        }

        // 4. Keep future intakes scheduled.
        intakes_roll_forward();

        // 5. Old rate-limit rows.
        db_run('DELETE FROM rate_limits WHERE reset_at < ?', [academy_now()->modify('-1 day')->format('Y-m-d H:i:s')]);
    } catch (Throwable $e) {
        error_log('Academy jobs failed: ' . $e->getMessage());
    }
    return true;
}

// ---------------------------------------------------------------------
// Learner views (dashboard, lists)
// ---------------------------------------------------------------------

/** All of a learner's enrolments with course details, newest activity first. */
function learner_enrolments(int $learnerId): array
{
    return db_all(
        'SELECT e.*, c.title, c.slug, c.cover_motif, c.cover_image, c.level, c.duration_weeks, c.instructor_id, c.pricing_model,
                cat.slug AS category_slug, cat.accent, l.name AS instructor_name, i.starts_on, i.ends_on, i.name AS intake_name
         FROM enrolments e
         JOIN courses c ON c.id = e.course_id
         JOIN learners l ON l.id = c.instructor_id
         LEFT JOIN course_categories cat ON cat.id = c.category_id
         LEFT JOIN intakes i ON i.id = e.intake_id
         WHERE e.learner_id = ?
         ORDER BY FIELD(e.status, "active", "awaiting_confirmation", "pending_payment", "rejected", "expired", "completed", "cancelled"),
                  e.last_activity_at DESC, e.created_at DESC',
        [$learnerId]
    );
}

/** Live sessions for the learner's active intakes from now (or the past). */
function learner_sessions(int $learnerId, bool $upcoming = true, int $limit = 5): array
{
    // Upcoming keeps a session listed until it ends; past = already started and over.
    $cond = $upcoming
        ? 'DATE_ADD(s.starts_at, INTERVAL s.duration_minutes MINUTE) >= ?'
        : 'DATE_ADD(s.starts_at, INTERVAL s.duration_minutes MINUTE) < ?';
    $order = $upcoming ? 'ASC' : 'DESC';
    $from = now_sql();
    return db_all(
        "SELECT s.*, c.title AS course_title, c.id AS course_id, e.intake_id AS learner_intake
         FROM live_sessions s
         JOIN enrolments e ON e.course_id = s.course_id AND e.learner_id = ? AND e.status IN ('active','completed')
              AND (s.intake_id IS NULL OR s.intake_id = e.intake_id)
         JOIN courses c ON c.id = s.course_id
         WHERE s.status = 'scheduled' AND {$cond}
         ORDER BY s.starts_at {$order} LIMIT " . max(1, $limit),
        [$learnerId, $from]
    );
}

/**
 * Assignments across active enrolments with due date and state, ordered
 * by due date. $onlyOpen drops graded work.
 */
function learner_assignments(int $learnerId, bool $onlyOpen = true): array
{
    $rows = db_all(
        "SELECT a.id, a.title, a.course_id, a.is_capstone, a.due_offset_days, a.max_points, c.title AS course_title,
                i.starts_on, i.ends_on, i.id AS intake_id,
                s.status AS sub_status, s.grade, s.submitted_at
         FROM enrolments e
         JOIN courses c ON c.id = e.course_id
         JOIN assignments a ON a.course_id = e.course_id
         LEFT JOIN intakes i ON i.id = e.intake_id
         LEFT JOIN submissions s ON s.id = (
              SELECT s2.id FROM submissions s2 WHERE s2.assignment_id = a.id AND s2.learner_id = e.learner_id ORDER BY s2.attempt DESC LIMIT 1)
         WHERE e.learner_id = ? AND e.status IN ('active','completed') AND (e.access_until IS NULL OR e.access_until > ?)
         ORDER BY a.course_id, a.module_id, a.position",
        [$learnerId, now_sql()]
    );
    $out = [];
    foreach ($rows as $r) {
        $state = $r['sub_status'] ?? 'todo';
        if ($onlyOpen && $state === 'graded') {
            continue;
        }
        $r['state'] = $state;
        $r['due_at'] = $r['starts_on'] ? assignment_due($r, ['starts_on' => $r['starts_on']]) : null;
        $out[] = $r;
    }
    usort($out, static fn(array $a, array $b): int => strcmp((string) $a['due_at'], (string) $b['due_at']));
    return $out;
}

/** Announcements visible to a learner: platform-wide plus their courses. */
function learner_announcements(int $learnerId, int $limit = 4): array
{
    return db_all(
        "SELECT a.*, c.title AS course_title, COALESCE(l.name, 'Gravensoft Academy') AS author
         FROM announcements a
         LEFT JOIN courses c ON c.id = a.course_id
         LEFT JOIN learners l ON l.id = a.author_learner
         WHERE a.published_at <= ? AND (a.scope = 'platform' OR EXISTS (
              SELECT 1 FROM enrolments e WHERE e.learner_id = ? AND e.course_id = a.course_id
                AND e.status IN ('active','completed') AND (a.intake_id IS NULL OR a.intake_id = e.intake_id)))
         ORDER BY a.published_at DESC LIMIT " . max(1, $limit),
        [now_sql(), $learnerId]
    );
}

/** Is a live session joinable now? Opens 10 minutes before the start. */
function session_join_open(array $s): bool
{
    $start = strtotime($s['starts_at']);
    $now = academy_now()->getTimestamp();
    return $now >= $start - 600 && $now <= $start + (int) $s['duration_minutes'] * 60 + 900;
}

/**
 * The meeting link a session opens: its own link first, then the
 * recurring link of its intake. Sessions for all intakes fall back to
 * the viewer's own intake ($intakeId).
 */
function session_meeting_url(array $s, ?int $intakeId = null): ?string
{
    if (!empty($s['join_url'])) {
        return (string) $s['join_url'];
    }
    $iid = $s['intake_id'] !== null ? (int) $s['intake_id'] : $intakeId;
    if (!$iid) {
        return null;
    }
    $url = db_value('SELECT meeting_url FROM intakes WHERE id = ?', [$iid]);
    return $url ? (string) $url : null;
}

/** Human name of the meeting service behind a link, for button labels. */
function meeting_service(?string $url): string
{
    $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));
    $map = [
        'meet.google.com' => 'Google Meet', 'zoom.us' => 'Zoom', 'zoom.com' => 'Zoom',
        'teams.microsoft.com' => 'Microsoft Teams', 'teams.live.com' => 'Microsoft Teams',
        'webex.com' => 'Webex', 'whereby.com' => 'Whereby', 'meet.jit.si' => 'Jitsi Meet',
    ];
    foreach ($map as $domain => $name) {
        if ($host === $domain || str_ends_with($host, '.' . $domain)) {
            return $name;
        }
    }
    return 'the meeting';
}
