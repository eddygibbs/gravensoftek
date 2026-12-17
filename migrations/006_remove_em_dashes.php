<?php
/**
 * House style: no em dashes in published copy. Rewrites seeded and
 * editorial content (not learner-written text): asides become
 * parentheses, joins become commas or colons, title separators a bar.
 */

declare(strict_types=1);

if (!function_exists('gs_strip_em_dashes')) {
    function gs_strip_em_dashes(string $text, bool $isTitle = false): string
    {
        $text = str_replace(['&mdash;', '&#8212;', "\u{00A0}—", "—\u{00A0}"], ['—', '—', ' —', '— '], $text);
        if ($isTitle) {
            $text = preg_replace('/\s+—\s+/u', ' | ', $text);
        }
        // A line that starts with a dash (an old list style): drop it.
        $text = preg_replace('/(^|[>\n])[ \t]*—[ \t]*/u', '$1', $text);
        // A pair inside one sentence is an aside: parentheses.
        $text = preg_replace('/\s+—\s+([^—.!?<>\n]{1,140}?)\s+—\s+/u', ' ($1) ', $text);
        // Before a joining word, a comma reads naturally.
        $text = preg_replace('/\s+—\s+(?=(?:which|and|but|so|because|not|or|then|including|especially|usually|while|whereas|though|although|even|as|where|when|until|unless)\b)/iu', ', ', $text);
        // Anything else introduces an explanation or a list: a colon.
        $text = preg_replace('/\s*—\s*/u', ': ', $text);
        // Tidy punctuation a join can leave behind.
        $text = preg_replace('/[,:]\s*([,.;:!?)])/u', '$1', $text);
        return $text;
    }
}

return static function (PDO $pdo): void {
    $columns = [
        'site_settings' => ['setting_key', ['setting_value']],
        'services' => ['id', ['name', 'category', 'short_description', 'full_description', 'capabilities']],
        'projects' => ['id', ['name', 'project_type', 'short_description', 'full_description', 'technology']],
        'posts' => ['id', ['title', 'excerpt', 'content', 'seo_title', 'seo_description']],
        'team_members' => ['id', ['role', 'bio']],
        'categories' => ['id', ['name', 'description']],
        'course_categories' => ['id', ['description']],
        'courses' => ['id', ['title', 'subtitle', 'summary', 'description', 'outcomes', 'requirements', 'audience', 'capstone_brief', 'tools']],
        'modules' => ['id', ['title', 'summary']],
        'lessons' => ['id', ['title', 'body']],
        'assignments' => ['id', ['title', 'brief']],
        'live_sessions' => ['id', ['title', 'description']],
        'announcements' => ['id', ['title', 'body']],
        'project_images' => ['id', ['caption']],
        'showcase_items' => ['id', ['title', 'summary']],
        'learners' => ['id', ['headline', 'bio']],
    ];
    $titleCols = ['seo_title'];

    foreach ($columns as $table => [$pk, $cols]) {
        $exists = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($table))->fetchColumn();
        if (!$exists) {
            continue;
        }
        $where = implode(' OR ', array_map(static fn($c) => "`{$c}` LIKE '%—%' OR `{$c}` LIKE '%&mdash;%'", $cols));
        $rows = $pdo->query("SELECT `{$pk}`, `" . implode('`, `', $cols) . "` FROM `{$table}` WHERE {$where}")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $set = [];
            $vals = [];
            foreach ($cols as $c) {
                if ($row[$c] === null) {
                    continue;
                }
                $new = gs_strip_em_dashes((string) $row[$c], in_array($c, $titleCols, true));
                if ($new !== $row[$c]) {
                    $set[] = "`{$c}` = ?";
                    $vals[] = $new;
                }
            }
            if ($set) {
                $vals[] = $row[$pk];
                $pdo->prepare("UPDATE `{$table}` SET " . implode(', ', $set) . " WHERE `{$pk}` = ?")->execute($vals);
            }
        }
    }
};
