<?php
/**
 * JSON endpoint for the Ctrl/⌘K palette. Searches only what this learner
 * may open: their own courses and lessons, their assignments, portal
 * pages, and the public catalogue.
 */
declare(strict_types=1);

require __DIR__ . '/includes/init.php';

header('Content-Type: application/json; charset=UTF-8');
$me = current_learner();
if (!$me) {
    http_response_code(401);
    echo json_encode(['results' => []]);
    exit;
}
$uid = (int) $me['id'];
$q = mb_substr(trim(get_str('q')), 0, 60);
$like = '%' . addcslashes($q, '%_\\') . '%';
$results = [];

$teaching = is_instructor($me);
$pages = $teaching ? [
    ['Instructor studio', 'teach/index.php'], ['My courses', 'teach/courses.php'], ['Grading queue', 'teach/grading.php'],
    ['Learner roster', 'teach/roster.php'], ['Live sessions', 'teach/sessions.php'], ['Questions', 'teach/questions.php'],
    ['Announcements', 'teach/announcements.php'], ['Notifications', 'notifications.php'], ['Profile', 'profile.php'],
] : [
    ['Dashboard', 'index.php'], ['My courses', 'courses.php'], ['Assignments', 'assignments.php'],
    ['Live sessions', 'sessions.php'], ['Certificates', 'certificates.php'], ['Billing and receipts', 'billing.php'],
    ['Notifications', 'notifications.php'], ['Profile and portfolio', 'profile.php'],
];

if ($q === '') {
    foreach (!$teaching && up_next($uid) ? [up_next($uid)] : [] as $n) {
        $it = $n['item'];
        $results[] = ['kind' => 'Next', 'title' => $it['title'], 'context' => $n['enrolment']['course_title'],
            'url' => ($it['type'] === 'lesson' ? 'lesson.php?id=' : 'assignment.php?id=') . (int) $it['id']];
    }
    foreach (array_slice($pages, 0, 6) as [$title, $url]) {
        $results[] = ['kind' => 'Page', 'title' => $title, 'context' => '', 'url' => $url];
    }
} else {
    foreach ($pages as [$title, $url]) {
        if (mb_stripos($title, $q) !== false) {
            $results[] = ['kind' => 'Page', 'title' => $title, 'context' => '', 'url' => $url];
        }
    }
    // Lessons in courses the learner can open (enrolled with access, or teaching).
    $rows = db_all(
        "SELECT l.id, l.title, c.title AS course FROM lessons l JOIN courses c ON c.id = l.course_id
         WHERE (EXISTS (SELECT 1 FROM enrolments e WHERE e.course_id = c.id AND e.learner_id = ? AND e.status IN ('active','completed')
                        AND (e.access_until IS NULL OR e.access_until > ?)) OR c.instructor_id = ?)
           AND (l.title LIKE ? OR l.body LIKE ?)
         ORDER BY (l.title LIKE ?) DESC, c.id, l.position LIMIT 8",
        [$uid, now_sql(), $uid, $like, $like, $like]
    );
    foreach ($rows as $r) {
        $results[] = ['kind' => 'Lesson', 'title' => $r['title'], 'context' => $r['course'], 'url' => 'lesson?id=' . (int) $r['id']];
    }
    $rows = db_all(
        "SELECT a.id, a.title, c.title AS course FROM assignments a JOIN courses c ON c.id = a.course_id
         WHERE EXISTS (SELECT 1 FROM enrolments e WHERE e.course_id = c.id AND e.learner_id = ? AND e.status IN ('active','completed'))
           AND a.title LIKE ? LIMIT 5",
        [$uid, $like]
    );
    foreach ($rows as $r) {
        $results[] = ['kind' => 'Task', 'title' => $r['title'], 'context' => $r['course'], 'url' => 'assignment?id=' . (int) $r['id']];
    }
    if ($teaching) {
        foreach (db_all('SELECT id, title, status FROM courses WHERE instructor_id = ? AND title LIKE ? ORDER BY title LIMIT 4', [$uid, $like]) as $c) {
            $results[] = ['kind' => 'Course', 'title' => $c['title'], 'context' => ucfirst($c['status']), 'url' => 'teach/builder?id=' . (int) $c['id']];
        }
    } else {
        foreach (catalogue_courses(['q' => $q, 'per' => 4])['items'] as $c) {
            $results[] = ['kind' => 'Course', 'title' => $c['title'], 'context' => $c['instructor_name'], 'url' => $BASE . 'explore_course?slug=' . rawurlencode($c['slug'])];
        }
    }
}

echo json_encode(['results' => array_slice($results, 0, 14)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
