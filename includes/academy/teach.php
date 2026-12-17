<?php
/**
 * Instructor studio services: ownership, grading, roster risk, the
 * course-readiness checklist and Path ordering. Every function that
 * touches a course checks it belongs to the instructor.
 */

declare(strict_types=1);

const MOTIF_OPTIONS = COVER_MOTIFS;

/** Load a course the instructor owns, or stop with 404. */
function teach_course(int $courseId, array $me): array
{
    $c = $courseId > 0 ? course_by_id($courseId) : null;
    if (!$c || (int) $c['instructor_id'] !== (int) $me['id']) {
        http_response_code(404);
        exit('Course not found.');
    }
    return $c;
}

/** The instructor's courses with headline numbers, one query. */
function teach_courses(int $instructorId): array
{
    return db_all(
        "SELECT c.*, cat.name AS category_name, cat.accent, cat.slug AS category_slug,
                (SELECT COUNT(*) FROM enrolments e WHERE e.course_id = c.id AND e.status IN ('active','completed')) AS learners,
                (SELECT COUNT(*) FROM submissions s WHERE s.course_id = c.id AND s.status = 'submitted') AS to_grade,
                (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count,
                (SELECT ROUND(AVG(e.progress_pct)) FROM enrolments e WHERE e.course_id = c.id AND e.status IN ('active','completed')) AS avg_progress,
                (SELECT COUNT(*) FROM enrolments e WHERE e.course_id = c.id AND e.status IN ('active','completed') AND e.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS new_week
         FROM courses c LEFT JOIN course_categories cat ON cat.id = c.category_id
         WHERE c.instructor_id = ? ORDER BY FIELD(c.status,'review','draft','published','archived'), c.updated_at DESC",
        [$instructorId]
    );
}

/** What still blocks a course from being submitted for review. */
function course_readiness(array $course): array
{
    $cid = (int) $course['id'];
    $t = course_totals($cid);
    $capstones = (int) db_value('SELECT COUNT(*) FROM assignments WHERE course_id = ? AND is_capstone = 1', [$cid], 0);
    $empty = (int) db_value('SELECT COUNT(*) FROM modules m WHERE m.course_id = ? AND NOT EXISTS (SELECT 1 FROM lessons l WHERE l.module_id = m.id)
                             AND NOT EXISTS (SELECT 1 FROM assignments a WHERE a.module_id = m.id)', [$cid], 0);
    $checks = [
        'Title, subtitle and summary'          => trim((string) $course['subtitle']) !== '' && mb_strlen(trim((string) $course['summary'])) >= 60,
        'At least three learning outcomes'      => count(lines_list($course['outcomes'])) >= 3,
        'At least two modules'                  => $t['modules'] >= 2,
        'At least four lessons'                 => $t['lessons'] >= 4,
        'No empty modules'                      => $empty === 0,
        'A capstone assignment'                 => $capstones >= 1,
        'Pricing set'                           => $course['pricing_model'] === 'free'
                                                    || ($course['pricing_model'] === 'one_off' && (int) $course['price_ugx'] > 0)
                                                    || ($course['pricing_model'] === 'subscription' && (int) $course['monthly_price_ugx'] > 0),
        'An intake or automatic scheduling'     => (int) $course['auto_intakes'] === 1 || (int) db_value('SELECT COUNT(*) FROM intakes WHERE course_id = ? AND starts_on > ?', [$cid, today_sql()], 0) > 0,
    ];
    return $checks;
}

/**
 * Grade or return a submission. $decision is 'grade' or 'revise'.
 * Returns an error string or null.
 */
function submission_review(int $submissionId, array $me, string $decision, array $scores, string $feedback): ?string
{
    $s = db_one('SELECT s.*, a.title, a.max_points, a.rubric, a.course_id, c.instructor_id, c.title AS course_title
                 FROM submissions s JOIN assignments a ON a.id = s.assignment_id JOIN courses c ON c.id = a.course_id WHERE s.id = ?', [$submissionId]);
    if (!$s || (int) $s['instructor_id'] !== (int) $me['id']) {
        return 'Submission not found.';
    }
    $feedback = trim($feedback);
    if (mb_strlen($feedback) < 10) {
        return 'Write some feedback for the learner (at least a sentence).';
    }
    $rubric = rubric_rows($s['rubric']);
    $clean = [];
    $grade = null;
    if ($decision === 'grade') {
        if ($rubric) {
            foreach ($rubric as $i => $r) {
                $clean[$i] = max(0, min((int) $r['points'], (int) ($scores[$i] ?? 0)));
            }
            $grade = min((int) $s['max_points'], array_sum($clean));
        } else {
            $grade = max(0, min((int) $s['max_points'], (int) ($scores[0] ?? 0)));
        }
    }
    db_run(
        'UPDATE submissions SET status = ?, grade = ?, rubric_scores = ?, feedback = ?, graded_by = ?, graded_at = ? WHERE id = ?',
        [$decision === 'grade' ? 'graded' : 'revise', $grade, $clean ? json_encode(array_values($clean)) : null,
         mb_substr($feedback, 0, 5000), $me['id'], now_sql(), $submissionId]
    );
    notify((int) $s['learner_id'], 'grade',
        $decision === 'grade' ? 'Graded: ' . $s['title'] . ': ' . $grade . '/' . (int) $s['max_points'] : 'Revision requested: ' . $s['title'],
        excerpt_text($feedback, 160), 'assignment.php?id=' . (int) $s['assignment_id']);
    audit('instructor', (int) $me['id'], $me['name'], $decision === 'grade' ? 'submission.graded' : 'submission.revise', 'submission', $submissionId,
        $s['course_title'] . ' · ' . $s['title'] . ($grade !== null ? ' · ' . $grade : ''));
    enrolment_recompute((int) $s['learner_id'], (int) $s['course_id']);
    return null;
}

/**
 * Roster for a course (optionally one intake) with an at-risk flag:
 * no learning activity for 10+ days, or 25+ points behind where the
 * calendar says they should be.
 */
function course_roster(int $courseId, ?int $intakeId, int $weeks): array
{
    $params = [$courseId];
    $sql = "SELECT e.*, l.name, l.email, l.phone, l.avatar_path, i.starts_on, i.name AS intake_name,
                   (SELECT MAX(a.created_at) FROM activity_log a WHERE a.learner_id = e.learner_id AND a.course_id = e.course_id AND a.kind <> 'login') AS last_active
            FROM enrolments e JOIN learners l ON l.id = e.learner_id LEFT JOIN intakes i ON i.id = e.intake_id
            WHERE e.course_id = ? AND e.status IN ('active','completed','awaiting_confirmation','pending_payment')";
    if ($intakeId) {
        $sql .= ' AND e.intake_id = ?';
        $params[] = $intakeId;
    }
    $rows = db_all($sql . ' ORDER BY l.name', $params);
    $now = academy_now()->getTimestamp();
    foreach ($rows as &$r) {
        $reasons = [];
        if ($r['status'] === 'active') {
            $last = $r['last_active'] ? strtotime($r['last_active']) : ($r['activated_at'] ? strtotime($r['activated_at']) : $now);
            if ($now - $last > 10 * 86400) {
                $reasons[] = 'inactive ' . (int) floor(($now - $last) / 86400) . ' days';
            }
            if ($r['starts_on']) {
                $elapsed = max(0, min(1, ($now - strtotime($r['starts_on'])) / max(1, $weeks * 7 * 86400)));
                $expected = (int) round($elapsed * 100);
                if ($expected - (int) $r['progress_pct'] >= 25) {
                    $reasons[] = 'behind (' . (int) $r['progress_pct'] . '% vs ~' . $expected . '%)';
                }
            }
        }
        $r['risk'] = $reasons;
    }
    return $rows;
}

/** Swap an item's position with its neighbour inside the same parent. */
function reorder(string $table, int $id, string $parentCol, int $parentId, string $dir): void
{
    if (!in_array($table, ['modules', 'lessons', 'assignments'], true) || !in_array($parentCol, ['course_id', 'module_id'], true)) {
        return;
    }
    // Normalise positions first so neighbours are unambiguous.
    if ($table === 'modules') {
        $rows = db_all("SELECT id FROM modules WHERE course_id = ? ORDER BY position, id", [$parentId]);
        $ids = array_map('intval', array_column($rows, 'id'));
        $i = array_search($id, $ids, true);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($i === false || !isset($ids[$j])) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        foreach ($ids as $pos => $mid) {
            db_run('UPDATE modules SET position = ? WHERE id = ?', [$pos + 1, $mid]);
        }
        return;
    }
    // Lessons and assignments share one ordering inside a module.
    $items = array_merge(
        array_map(static fn($r) => ['lessons', (int) $r['id'], (int) $r['position'] * 2], db_all('SELECT id, position FROM lessons WHERE module_id = ?', [$parentId])),
        array_map(static fn($r) => ['assignments', (int) $r['id'], (int) $r['position'] * 2 + 1], db_all('SELECT id, position FROM assignments WHERE module_id = ?', [$parentId]))
    );
    usort($items, static fn($a, $b) => $a[2] <=> $b[2]);
    $i = null;
    foreach ($items as $k => $it) {
        if ($it[0] === $table && $it[1] === $id) {
            $i = $k;
        }
    }
    $j = $dir === 'up' ? $i - 1 : $i + 1;
    if ($i === null || !isset($items[$j])) {
        return;
    }
    [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
    foreach ($items as $pos => [$t, $itemId]) {
        db_run("UPDATE {$t} SET position = ? WHERE id = ?", [$pos + 1, $itemId]);
    }
}

/** Next position at the end of a module (shared lesson/assignment order). */
function module_next_position(int $moduleId): int
{
    return 1 + (int) db_value(
        'SELECT GREATEST(COALESCE((SELECT MAX(position) FROM lessons WHERE module_id = ?),0), COALESCE((SELECT MAX(position) FROM assignments WHERE module_id = ?),0))',
        [$moduleId, $moduleId], 0
    );
}

/** Only https:// links (or empty). */
function clean_https_url(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    return (filter_var($url, FILTER_VALIDATE_URL) && preg_match('#^https://#i', $url)) ? mb_substr($url, 0, 500) : null;
}

/** A WhatsApp group invite link: '' when empty, null when it is not one. */
function clean_whatsapp_group(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    return preg_match('#^https://chat\.whatsapp\.com/(invite/)?[A-Za-z0-9]{10,40}/?$#', $url) === 1 ? $url : null;
}
