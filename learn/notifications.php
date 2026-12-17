<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_learner();
$uid = (int) $me['id'];

if (is_post()) {
    portal_require_post_csrf();
    if (post_str('action') === 'read_all') {
        notifications_mark_read($uid);
        flash('success', 'All notifications marked as read.');
    }
    redirect('notifications');
}

// Opening one marks it read and follows its (portal-relative) link.
if ($open = get_int('open')) {
    $n = db_one('SELECT * FROM notifications WHERE id = ? AND learner_id = ?', [$open, $uid]);
    if ($n) {
        notifications_mark_read($uid, (int) $n['id']);
        redirect(safe_redirect_target((string) $n['link'], 'notifications.php'));
    }
    redirect('notifications');
}

$total = (int) db_value('SELECT COUNT(*) FROM notifications WHERE learner_id = ?', [$uid], 0);
$pager = academy_paginate($total, 25, get_int('page', 1));
$items = notifications_recent($uid, $pager['per'], $pager['offset']);

portal_start(['title' => 'Notifications', 'me' => $me,
    'actions' => '<form method="post">' . csrf_field() . '<input type="hidden" name="action" value="read_all"><button class="btn btn--sm btn--ghost" type="submit">Mark all read</button></form>']);
?>
<div class="panel">
  <?php if ($items): ?>
    <ul class="notes" style="max-height:none">
      <?php foreach ($items as $n): ?>
        <li class="<?= $n['read_at'] ? '' : 'is-unread' ?>"><a href="notifications?open=<?= (int) $n['id'] ?>">
          <strong><?= esc($n['title']) ?></strong><?php if ($n['body']): ?><span><?= esc($n['body']) ?></span><?php endif; ?>
          <time datetime="<?= esc($n['created_at']) ?>"><?= esc(date('j M Y, H:i', strtotime($n['created_at']))) ?></time></a></li>
      <?php endforeach; ?>
    </ul>
    <?= pager_html($pager, static fn(int $p): string => 'notifications.php?page=' . $p) ?>
  <?php else: ?><p class="empty-note">No notifications yet.</p><?php endif; ?>
</div>
<?php portal_end(); ?>
