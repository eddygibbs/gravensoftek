<?php
/**
 * Authorised downloads for private files. Every branch checks that the
 * signed-in person may see the specific object before streaming it.
 */
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_learner();
$uid = (int) $me['id'];

$deny = static function (): never {
    http_response_code(404);
    exit('File not found.');
};

// Submission file: its author, or the instructor of its course.
if ($id = get_int('submission')) {
    $s = db_one('SELECT s.file_key, s.file_name, s.learner_id, c.instructor_id FROM submissions s JOIN courses c ON c.id = s.course_id WHERE s.id = ?', [$id]);
    if (!$s || !$s['file_key'] || ($uid !== (int) $s['learner_id'] && $uid !== (int) $s['instructor_id'])) {
        $deny();
    }
    storage_stream($s['file_key'], (string) $s['file_name']);
}

// Lesson resource file: anyone with access to the course.
if ($id = get_int('resource')) {
    $r = db_one('SELECT r.*, l.course_id FROM resources r JOIN lessons l ON l.id = r.lesson_id WHERE r.id = ? AND r.kind = "file"', [$id]);
    $course = $r ? course_by_id((int) $r['course_id']) : null;
    if (!$r || !$course || !course_access($me, $course)[0]) {
        $deny();
    }
    storage_stream((string) $r['storage_key'], (string) ($r['file_name'] ?: $r['title']));
}

// Uploaded lesson video: anyone with access to the course (inline).
if ($id = get_int('lesson_video')) {
    $l = db_one('SELECT id, course_id, video_ref, title FROM lessons WHERE id = ? AND video_provider = "upload"', [$id]);
    $course = $l ? course_by_id((int) $l['course_id']) : null;
    if (!$l || !$course || !course_access($me, $course)[0]) {
        $deny();
    }
    $path = storage_path((string) $l['video_ref']);
    if (!$path) {
        $deny();
    }
    // Video must stream inline for the <video> element.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: ' . ((new finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'video/mp4'));
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=3600');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

// Payment proof: only the learner who uploaded it (admins use the admin route).
if ($id = get_int('proof')) {
    $p = db_one('SELECT proof_key, proof_name, learner_id FROM payments WHERE id = ?', [$id]);
    if (!$p || !$p['proof_key'] || (int) $p['learner_id'] !== $uid) {
        $deny();
    }
    storage_stream($p['proof_key'], (string) $p['proof_name'], true);
}

$deny();
