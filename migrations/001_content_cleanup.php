<?php
/**
 * Brings an existing install in line with the current seed content:
 *  - Insights articles are no longer flagged as samples.
 *  - Project stages use the two public values (in development / completed).
 *  - Unfilled team seats are replaced with the named team.
 * Rows an editor has already changed are left alone.
 */

declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec('UPDATE posts SET is_sample = 0 WHERE is_sample = 1');

    $pdo->exec("UPDATE projects SET stage = 'completed' WHERE stage = 'demo'");
    $pdo->exec("UPDATE projects SET stage = 'in_development' WHERE stage = 'concept'");
    $pdo->exec("ALTER TABLE projects MODIFY `stage` ENUM('concept','demo','in_development','completed') NOT NULL DEFAULT 'completed'");

    // Remove seats that were never filled (no name), then add the team.
    $pdo->exec("DELETE FROM team_members WHERE is_placeholder = 1 AND TRIM(name) = ''");

    $team = [
        ['Benard', 'AI Engineering & Web Applications Lead',
         "Benard leads the studio's AI and web application work: retrieval systems, model integration and the PHP and JavaScript platforms they run inside. Benard scopes most engagements personally, stays on them through delivery and teaches the Academy's AI and full-stack tracks.",
         'Applied AI, Python, PHP, MySQL, System architecture', 1],
        ['Gibson', 'Robotics & IoT Engineer',
         "Gibson designs the hardware side of Gravensoft's connected systems: sensor nodes, motor control, firmware and the telemetry that carries a reading from a field in Wakiso to a dashboard in Kampala. Gibson also runs the Academy's robotics and IoT labs.",
         'ESP32, Embedded C, Robotics, MQTT, Sensor design', 2],
        ['Imran', 'React & Mobile Engineer',
         "Imran builds the interfaces people actually touch: React web apps and React Native mobile apps, from component architecture to offline sync and app-store release. Imran also teaches the Academy's React and mobile courses.",
         'React, TypeScript, React Native, Next.js, UI engineering', 3],
    ];
    $exists = $pdo->prepare('SELECT COUNT(*) FROM team_members WHERE name = ?');
    $insert = $pdo->prepare(
        "INSERT INTO team_members (name, role, bio, skills, is_placeholder, display_order, status)
         VALUES (?, ?, ?, ?, 0, ?, 'published')"
    );
    foreach ($team as [$name, $role, $bio, $skills, $order]) {
        $exists->execute([$name]);
        if ((int) $exists->fetchColumn() === 0) {
            $insert->execute([$name, $role, $bio, $skills, $order]);
        }
    }
};
