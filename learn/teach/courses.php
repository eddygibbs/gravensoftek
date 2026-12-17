<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');
$courses = teach_courses((int) $me['id']);
$filter = in_array(get_str('show'), ['published', 'draft', 'review'], true) ? get_str('show') : '';
$counts = array_count_values(array_column($courses, 'status'));
$shown = $filter ? array_values(array_filter($courses, static fn(array $c): bool => $c['status'] === $filter)) : $courses;

portal_start(['title' => 'My courses', 'area' => 'teach', 'active' => 'courses', 'me' => $me,
    'lead' => 'Everything you teach, with learners, progress and what needs grading.',
    'actions' => '<a class="btn btn--sm" href="builder">' . icon('plus') . ' New course</a>']);
?>
<?php if ($courses): ?>
  <nav class="seg" aria-label="Filter courses">
    <a href="courses"<?= $filter === '' ? ' aria-current="page"' : '' ?>>All <b><?= count($courses) ?></b></a>
    <a href="courses?show=published"<?= $filter === 'published' ? ' aria-current="page"' : '' ?>>Live <b><?= (int) ($counts['published'] ?? 0) ?></b></a>
    <a href="courses?show=review"<?= $filter === 'review' ? ' aria-current="page"' : '' ?>>In review <b><?= (int) ($counts['review'] ?? 0) ?></b></a>
    <a href="courses?show=draft"<?= $filter === 'draft' ? ' aria-current="page"' : '' ?>>Drafts <b><?= (int) ($counts['draft'] ?? 0) ?></b></a>
  </nav>
<?php endif; ?>

<div class="scards">
  <?php foreach ($shown as $c): ?>
    <?php $p = (int) $c['avg_progress']; ?>
    <article class="scard">
      <a class="scard__cover" href="builder?id=<?= (int) $c['id'] ?>" tabindex="-1" aria-hidden="true">
        <?= course_cover($c) ?>
        <span class="scard__status scard__status--<?= esc($c['status']) ?>"><i></i><?= esc($c['status'] === 'published' ? 'Live' : ucfirst($c['status'])) ?></span>
        <?php if ((int) $c['to_grade']): ?><span class="scard__flag"><?= (int) $c['to_grade'] ?> to grade</span><?php endif; ?>
      </a>
      <div class="scard__body">
        <div><h2 class="scard__title"><a href="builder?id=<?= (int) $c['id'] ?>"><?= esc($c['title']) ?></a></h2>
          <p class="scard__meta"><?= esc($c['category_name'] ?? 'Uncategorised') ?> · <?= esc(level_label($c['level'])) ?> · <?= esc(price_headline($c)) ?></p></div>
        <?php if ($c['status'] === 'draft' && $c['review_note']): ?><p class="scard__note"><strong>Review note:</strong> <?= esc(excerpt_text($c['review_note'], 140)) ?></p><?php endif; ?>
        <div class="scard__nums">
          <div><b><?= (int) $c['learners'] ?></b><span>learners</span></div>
          <div><b><?= (int) $c['lesson_count'] ?></b><span>lessons</span></div>
          <div><b><?= (int) $c['to_grade'] ?></b><span>to grade</span></div>
        </div>
        <?php if ((int) $c['learners']): ?>
          <div class="scard__progress"><p><span>Average progress</span><span><?= $p ?>%</span></p><div class="bar"><i style="width:<?= $p ?>%"></i></div></div>
        <?php endif; ?>
        <div class="scard__foot">
          <a class="btn btn--sm" href="builder?id=<?= (int) $c['id'] ?>">Edit</a>
          <?php if ($c['status'] === 'published'): ?>
            <a class="btn btn--sm btn--ghost" href="roster?course=<?= (int) $c['id'] ?>">Learners</a>
            <a class="btn btn--sm btn--quiet" href="../course?id=<?= (int) $c['id'] ?>">Preview</a>
          <?php endif; ?>
        </div>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if (!$filter): ?>
    <a class="scard scard--new" href="builder"><span class="scard__plus"><?= icon('plus') ?></span><strong><?= $courses ? 'Start a new course' : 'Build your first course' ?></strong><p>The builder walks you through details, The Path, intakes and pricing.</p></a>
  <?php elseif (!$shown): ?>
    <div class="panel"><p class="empty-note">No courses here.</p></div>
  <?php endif; ?>
</div>
<?php portal_end(); ?>
