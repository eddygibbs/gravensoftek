<?php
/**
 * Gravensoft Academy — launch content.
 *
 * Categories, the three instructors, eight complete courses, intakes
 * scheduled relative to today (they roll forward automatically), a
 * coupon, a welcome announcement, and a student account with progress
 * so every screen has something to show. Login details are in README.
 */

declare(strict_types=1);

require_once APP_ROOT . '/includes/academy/bootstrap.php';

return static function (PDO $pdo): void {
    if ((int) $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn() > 0) {
        return; // already has content — never overwrite a live catalogue
    }

    // ---------------------------------------------------------------
    // Categories
    // ---------------------------------------------------------------
    $categories = [
        'ai-data'            => ['AI & Data', 'Machine learning, language models and analytics that support real decisions.', 'green', 1],
        'web-development'    => ['Web Development', 'Back-end, front-end and full-stack engineering for the web.', 'maroon', 2],
        'robotics-iot'       => ['Robotics & IoT', 'Embedded systems, sensors, connected devices and robots.', 'amber', 3],
        'mobile-development' => ['Mobile Development', 'Android and iOS apps built for East African users and networks.', 'ink', 4],
    ];
    $catId = [];
    $stmt = $pdo->prepare('INSERT INTO course_categories (name, slug, description, accent, display_order) VALUES (?, ?, ?, ?, ?)');
    foreach ($categories as $slug => [$name, $desc, $accent, $order]) {
        $stmt->execute([$name, $slug, $desc, $accent, $order]);
        $catId[$slug] = (int) $pdo->lastInsertId();
    }

    // ---------------------------------------------------------------
    // People
    // ---------------------------------------------------------------
    $instructors = [
        'benard' => ['Benard', 'benard@gravensoft.tech', 'AI Engineering & Web Applications Lead',
            'Benard leads AI and web application work at Gravensoft Tech: retrieval systems, model integration and the PHP and JavaScript platforms they run inside. Benard has built business systems for retail, education and agriculture clients across Uganda and teaches the way production work is actually done — small steps, real data, and every decision explained.',
            'Applied AI, LLM applications, Python, PHP, MySQL, System architecture'],
        'gibson' => ['Gibson', 'gibson@gravensoft.tech', 'Robotics & IoT Engineer',
            'Gibson designs the hardware side of Gravensoft\'s connected systems: sensor nodes, motor control, firmware and telemetry that carries a reading from a field in Wakiso to a dashboard in Kampala. Gibson\'s labs are hands-on from the first session, with an emphasis on building things that survive dust, heat and unreliable power.',
            'ESP32, Embedded C/C++, Robotics, PID control, MQTT, Sensor design'],
        'imran'  => ['Imran', 'imran@gravensoft.tech', 'React & Mobile Engineer',
            'Imran builds the interfaces people actually touch: React web apps and React Native mobile apps, from component architecture to offline sync and app-store release. Imran focuses on apps that stay fast on budget Android phones and keep working when the network does not.',
            'React, TypeScript, React Native, Expo, Performance, UI engineering'],
    ];
    $teachHash = password_hash('Teach@Gravensoft26', PASSWORD_DEFAULT);
    $people = [];
    $stmt = $pdo->prepare(
        "INSERT INTO learners (role, status, name, email, password_hash, headline, bio, expertise, application_status, portfolio_slug)
         VALUES ('instructor', 'active', ?, ?, ?, ?, ?, ?, 'approved', ?)"
    );
    foreach ($instructors as $key => [$name, $email, $headline, $bio, $expertise]) {
        $stmt->execute([$name, $email, $teachHash, $headline, $bio, $expertise, $key]);
        $people[$key] = (int) $pdo->lastInsertId();
    }

    $pdo->prepare(
        "INSERT INTO learners (role, status, name, email, password_hash, phone, headline, weekly_goal, portfolio_public, portfolio_slug)
         VALUES ('student', 'active', 'Amina Nakato', 'student@gravensoft.tech', ?, '0772 410 233', 'Learning full-stack development', 4, 1, 'amina-nakato')"
    )->execute([password_hash('Learn@Gravensoft26', PASSWORD_DEFAULT)]);
    $studentId = (int) $pdo->lastInsertId();

    // ---------------------------------------------------------------
    // Courses
    // ---------------------------------------------------------------
    $courses = array_merge(
        require __DIR__ . '/seed/courses_benard.php',
        require __DIR__ . '/seed/courses_gibson.php',
        require __DIR__ . '/seed/courses_imran.php'
    );

    $defaultRubric = json_encode([
        ['criterion' => 'Meets the brief', 'points' => 40, 'guide' => 'Every stated requirement is present and works.'],
        ['criterion' => 'Quality of the work', 'points' => 35, 'guide' => 'Clear structure, sensible decisions, no obvious defects.'],
        ['criterion' => 'Explanation', 'points' => 25, 'guide' => 'The write-up explains choices and limitations honestly.'],
    ]);
    $capstoneRubric = json_encode([
        ['criterion' => 'Solves a real problem', 'points' => 25, 'guide' => 'A clear user, a clear problem, and evidence the solution addresses it.'],
        ['criterion' => 'Technical execution', 'points' => 35, 'guide' => 'Works reliably; uses the techniques taught in the course correctly.'],
        ['criterion' => 'Security and robustness', 'points' => 20, 'guide' => 'Handles bad input, failures and edge cases sensibly.'],
        ['criterion' => 'Documentation and handover', 'points' => 20, 'guide' => 'Someone else could run, use and maintain it.'],
    ]);

    $insCourse = $pdo->prepare(
        'INSERT INTO courses (instructor_id, category_id, title, slug, subtitle, summary, description, outcomes, requirements, audience, tools,
            level, duration_weeks, hours_per_week, delivery, cover_motif, pricing_model, price_ugx, monthly_price_ugx, early_bird_price_ugx,
            early_bird_days, instalments, intake_every_weeks, default_seats, auto_intakes, live_template, capstone_brief, status,
            submitted_at, published_at, featured, display_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 14, ?, ?, ?, 1, ?, ?, "published", ?, ?, ?, ?)'
    );
    $insModule = $pdo->prepare('INSERT INTO modules (course_id, title, summary, position) VALUES (?, ?, ?, ?)');
    $insLesson = $pdo->prepare(
        'INSERT INTO lessons (course_id, module_id, title, kind, duration_minutes, body, is_preview, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insAssign = $pdo->prepare(
        'INSERT INTO assignments (course_id, module_id, title, brief, submission_types, max_points, pass_points, due_offset_days, rubric, is_capstone, position)
         VALUES (?, ?, ?, ?, ?, 100, ?, ?, ?, ?, ?)'
    );

    $courseIds = [];
    $publishedAt = academy_now()->modify('-60 days')->format('Y-m-d H:i:s');
    foreach ($courses as $c) {
        // One studio session a week, each tied to the module running then.
        $template = [];
        $mCount = count($c['modules']);
        for ($w = 1; $w <= $c['weeks']; $w++) {
            $mIndex = min($mCount - 1, intdiv(($w - 1) * $mCount, $c['weeks']));
            $title = match (true) {
                $w === 1          => 'Kick-off studio: ' . $c['modules'][0]['title'],
                $w === $c['weeks'] => 'Capstone critique and demo day',
                default           => 'Week ' . $w . ' studio: ' . $c['modules'][$mIndex]['title'],
            };
            $template[] = [
                'week' => $w, 'day' => $c['live']['day'], 'time' => $c['live']['time'], 'minutes' => $c['live']['minutes'],
                'module' => $mIndex + 1, 'title' => $title,
                'description' => $w === $c['weeks']
                    ? 'Each learner presents their capstone in five minutes, followed by feedback from the instructor and the cohort.'
                    : 'Live walkthrough of the week\'s hardest problem, then open questions. Bring your code and your blockers.',
            ];
        }

        $insCourse->execute([
            $people[$c['instructor']], $catId[$c['category']], $c['title'], $c['slug'], $c['subtitle'], $c['summary'], $c['description'],
            implode("\n", $c['outcomes']), implode("\n", $c['requirements']), implode("\n", $c['audience']), $c['tools'],
            $c['level'], $c['weeks'], $c['hours'], $c['slug'] === 'robotics-embedded-control' ? 'hybrid' : 'online', $c['motif'],
            $c['pricing'], $c['price'], $c['monthly'] ?? 0, $c['early'], $c['instalments'], $c['every'], $c['seats'],
            json_encode($template), $c['capstone'], $publishedAt, $publishedAt, $c['featured'], $c['order'],
        ]);
        $courseId = (int) $pdo->lastInsertId();
        $courseIds[$c['slug']] = $courseId;

        foreach ($c['modules'] as $mi => $m) {
            $insModule->execute([$courseId, $m['title'], $m['summary'], $mi + 1]);
            $moduleId = (int) $pdo->lastInsertId();
            foreach ($m['items'] as $pos => $item) {
                if ($item[0] === 'lesson') {
                    [, $title, $minutes, $preview, $body] = $item;
                    $kind = str_contains(strtolower($title), 'lab') || in_array($c['category'], ['robotics-iot'], true) && $pos > 0 ? 'lab' : 'reading';
                    $insLesson->execute([$courseId, $moduleId, $title, $kind, $minutes, $body, $preview ? 1 : 0, $pos + 1]);
                } else {
                    [, $title, $brief, $types, $offset] = $item;
                    $capstone = !empty($item[5]);
                    $insAssign->execute([$courseId, $moduleId, $title, '<p>' . htmlspecialchars($brief, ENT_QUOTES, 'UTF-8') . '</p>', $types,
                        $capstone ? 60 : 50, $offset, $capstone ? $capstoneRubric : $defaultRubric, $capstone ? 1 : 0, $pos + 1]);
                }
            }
        }
    }

    // ---------------------------------------------------------------
    // Intakes: one running now, plus upcoming ones kept ahead of today.
    // ---------------------------------------------------------------
    $runningStart = next_monday(academy_now()->modify('-20 days'))->format('Y-m-d');
    $runningIntake = [];
    foreach ($courseIds as $slug => $id) {
        $course = db_one('SELECT * FROM courses WHERE id = ?', [$id]);
        $runningIntake[$slug] = intake_create($course, $runningStart, true);
    }
    intakes_roll_forward();

    // ---------------------------------------------------------------
    // Coupon and announcements
    // ---------------------------------------------------------------
    $pdo->prepare("INSERT INTO coupons (code, description, kind, value, max_uses, valid_from, valid_until) VALUES ('ALUMNI15', 'Returning Gravensoft Academy learners', 'percent', 15, 100, ?, ?)")
        ->execute([today_sql(), academy_now()->modify('+12 months')->format('Y-m-d')]);

    $pdo->prepare("INSERT INTO announcements (scope, title, body, published_at) VALUES ('platform', ?, ?, ?)")
        ->execute([
            'Studio sessions now recorded by default',
            'Every live studio session is now recorded and attached to the session page within 24 hours, so a missed Tuesday evening is never a missed week. Slides and code from each session are attached alongside the recording.',
            academy_now()->modify('-6 days')->format('Y-m-d H:i:s'),
        ]);

    // ---------------------------------------------------------------
    // The student account: enrolled and part-way through Full-Stack.
    // ---------------------------------------------------------------
    $fsId = $courseIds['full-stack-web-development-php-mysql'];
    $fs = db_one('SELECT * FROM courses WHERE id = ?', [$fsId]);
    $intakeId = $runningIntake['full-stack-web-development-php-mysql'];
    $activated = academy_now()->modify('-19 days')->format('Y-m-d H:i:s');

    $pdo->prepare(
        "INSERT INTO enrolments (learner_id, course_id, intake_id, status, access_type, list_price_ugx, price_ugx, instalments_total, instalments_paid, activated_at, created_at)
         VALUES (?, ?, ?, 'active', 'instalment', ?, ?, 2, 1, ?, ?)"
    )->execute([$studentId, $fsId, $intakeId, (int) $fs['price_ugx'], (int) $fs['early_bird_price_ugx'], $activated, $activated]);
    $enrolmentId = (int) $pdo->lastInsertId();

    $adminId = (int) ($pdo->query("SELECT id FROM users WHERE role = 'admin' ORDER BY id LIMIT 1")->fetchColumn() ?: 0);
    $pdo->prepare(
        "INSERT INTO payments (enrolment_id, learner_id, course_id, amount_ugx, method, purpose, instalment_no, txn_ref, payer_phone, status, reviewed_by, reviewed_at, created_at)
         VALUES (?, ?, ?, ?, 'mtn_momo', 'instalment', 1, 'MP2611QX7Z41', '0772 410 233', 'approved', ?, ?, ?)"
    )->execute([$enrolmentId, $studentId, $fsId, intdiv((int) $fs['early_bird_price_ugx'], 2), $adminId ?: null, $activated, $activated]);
    $paymentId = (int) $pdo->lastInsertId();
    receipt_issue(db_one('SELECT * FROM payments WHERE id = ?', [$paymentId]));

    // Progress: the first five lessons done, the first assignment graded.
    $flat = course_path_flat(course_path($fsId));
    $done = 0;
    $dayOffset = 18;
    foreach ($flat as $item) {
        if ($item['type'] === 'lesson' && $done < 5) {
            $when = academy_now()->modify('-' . $dayOffset . ' days')->setTime(19, 10 + $done * 7)->format('Y-m-d H:i:s');
            $pdo->prepare('INSERT INTO lesson_progress (learner_id, lesson_id, course_id, completed_at, last_viewed_at) VALUES (?, ?, ?, ?, ?)')
                ->execute([$studentId, $item['id'], $fsId, $when, $when]);
            $pdo->prepare('INSERT INTO activity_log (learner_id, course_id, kind, ref_id, day, created_at) VALUES (?, ?, "lesson", ?, ?, ?)')
                ->execute([$studentId, $fsId, $item['id'], substr($when, 0, 10), $when]);
            $done++;
            $dayOffset -= 3;
        }
    }
    $firstAssignment = null;
    foreach ($flat as $item) {
        if ($item['type'] === 'assignment') {
            $firstAssignment = $item;
            break;
        }
    }
    if ($firstAssignment) {
        $sub = academy_now()->modify('-9 days')->setTime(21, 4)->format('Y-m-d H:i:s');
        $graded = academy_now()->modify('-7 days')->setTime(10, 30)->format('Y-m-d H:i:s');
        $pdo->prepare(
            "INSERT INTO submissions (assignment_id, learner_id, course_id, attempt, body, link_url, status, grade, rubric_scores, feedback, graded_by, graded_at, submitted_at)
             VALUES (?, ?, ?, 1, ?, 'https://github.com/', 'graded', 84, ?, ?, ?, ?, ?)"
        )->execute([
            $firstAssignment['id'], $studentId, $fsId,
            'Product page with ten items, a search form and a contact section. Tested at 360 px and with the accessibility inspector — no errors. I used a table for the products because the columns are genuinely tabular (name, unit, price, stock).',
            json_encode([34, 30, 20]),
            'Clean, semantic markup and a sensible table. The page holds up at 360 px. Two things for next time: give the search input a visible label rather than relying on the placeholder, and check colour contrast on the price column. Good start.',
            $people['benard'], $graded, $sub,
        ]);
        $pdo->prepare('INSERT INTO activity_log (learner_id, course_id, kind, ref_id, day, created_at) VALUES (?, ?, "submission", ?, ?, ?)')
            ->execute([$studentId, $fsId, $firstAssignment['id'], substr($sub, 0, 10), $sub]);
    }

    // A few more active days so the heatmap reflects a real rhythm.
    foreach ([16, 15, 12, 11, 8, 6, 5, 4, 2, 1] as $daysAgo) {
        $when = academy_now()->modify("-{$daysAgo} days")->setTime(20, 15)->format('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO activity_log (learner_id, course_id, kind, day, created_at) VALUES (?, ?, "session", ?, ?)')
            ->execute([$studentId, $fsId, substr($when, 0, 10), $when]);
    }

    // A question on a lesson, answered and pinned by the instructor.
    $qLesson = null;
    foreach ($flat as $item) {
        if ($item['type'] === 'lesson' && str_contains($item['title'], 'Normalisation')) {
            $qLesson = $item;
        }
    }
    if ($qLesson) {
        $asked = academy_now()->modify('-5 days')->setTime(20, 41)->format('Y-m-d H:i:s');
        $answered = academy_now()->modify('-5 days')->setTime(22, 2)->format('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO discussion_threads (course_id, lesson_id, learner_id, title, body, is_answered, reply_count, last_activity_at, created_at) VALUES (?, ?, ?, ?, ?, 1, 1, ?, ?)')
            ->execute([$fsId, $qLesson['id'], $studentId, 'Should the sale total be stored or calculated?',
                'The lesson says derived values should be computed, but the receipt needs the exact total the customer paid even if prices change later. Should I store the total on the sale row?',
                $answered, $asked]);
        $threadId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO discussion_replies (thread_id, learner_id, body, is_instructor, is_pinned, created_at) VALUES (?, ?, ?, 1, 1, ?)')
            ->execute([$threadId, $people['benard'],
                'Good catch — this is the exception that proves the rule. The total is not really derived: it is a historical fact about what was charged. Store the unit price on each sale line at the moment of sale, and store the sale total too. Prices in the products table can then change without rewriting history. What you should not store is something like "items in stock", which you can always compute from movements.',
                $answered]);
    }

    $pdo->prepare("INSERT INTO announcements (scope, course_id, intake_id, author_learner, title, body, published_at) VALUES ('course', ?, ?, ?, ?, ?, ?)")
        ->execute([$fsId, $intakeId, $people['benard'], 'Week 3: bring your schema to the studio',
            'This week\'s studio is a schema review. Bring your hardware shop schema — even half-finished — and we will critique three of them live. Pay particular attention to how you store prices on sale lines.',
            academy_now()->modify('-2 days')->format('Y-m-d H:i:s')]);

    $pdo->prepare('INSERT INTO notifications (learner_id, kind, title, body, link, created_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$studentId, 'grade', 'Assignment graded: 84/100', 'Benard left feedback on "Shop front".', 'course.php?id=' . $fsId, academy_now()->modify('-7 days')->format('Y-m-d H:i:s')]);
    $pdo->prepare('INSERT INTO notifications (learner_id, kind, title, body, link, created_at) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$studentId, 'answer', 'Your question was answered', 'Benard replied to "Should the sale total be stored or calculated?"', 'course.php?id=' . $fsId, academy_now()->modify('-5 days')->format('Y-m-d H:i:s')]);

    enrolment_recompute($studentId, $fsId);
};
