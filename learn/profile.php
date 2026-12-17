<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_learner();
$uid = (int) $me['id'];
$errors = [];

if (is_post()) {
    portal_require_post_csrf();
    $action = post_str('action');

    if ($action === 'profile') {
        $name = mb_substr(post_str('name'), 0, 120);
        $phone = mb_substr(post_str('phone'), 0, 40);
        $goal = max(1, min(20, post_int('weekly_goal', 4)));
        $public = isset($_POST['portfolio_public']) ? 1 : 0;
        $slug = strtolower(trim(post_str('portfolio_slug')));
        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Enter your name.';
        }
        if ($phone !== '' && preg_match('/^[+0-9 ()-]{7,20}$/', $phone) !== 1) {
            $errors['phone'] = 'Enter a valid phone number.';
        }
        if ($public) {
            if (preg_match('/^[a-z0-9](?:[a-z0-9-]{1,38}[a-z0-9])$/', $slug) !== 1) {
                $errors['portfolio_slug'] = 'Use 3 to 40 lowercase letters, numbers and hyphens.';
            } elseif (db_value('SELECT id FROM learners WHERE portfolio_slug = ? AND id <> ?', [$slug, $uid])) {
                $errors['portfolio_slug'] = 'That address is taken. Try another.';
            }
        }
        [$avatar, $avatarErr] = handle_image_upload('avatar', 'avatars');
        if ($avatarErr) {
            $errors['avatar'] = $avatarErr;
        }
        if (!$errors) {
            db_run(
                'UPDATE learners SET name = ?, phone = ?, headline = ?, bio = ?, weekly_goal = ?, portfolio_public = ?, portfolio_slug = ?' . ($avatar ? ', avatar_path = ?' : '') . ' WHERE id = ?',
                array_merge([$name, $phone ?: null, mb_substr(post_str('headline'), 0, 160) ?: null, mb_substr(post_str('bio'), 0, 2000) ?: null,
                    $goal, $public, $slug !== '' ? $slug : $me['portfolio_slug']], $avatar ? [$avatar] : [], [$uid])
            );
            if ($avatar && $me['avatar_path']) {
                delete_upload($me['avatar_path']);
            }
            flash('success', 'Profile saved.');
            redirect('profile');
        }
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current'] ?? '');
        $new = (string) ($_POST['new'] ?? '');
        if (!rate_limit_hit('pwchange:' . $uid, 10, 3600)) {
            $errors['current'] = 'Too many attempts. Please wait and try again.';
        } elseif (!password_verify($current, (string) $me['password_hash'])) {
            $errors['current'] = 'Your current password is not right.';
        } elseif ($p = password_problem($new, $me['email'], $me['name'])) {
            $errors['new'] = $p;
        } elseif ($new !== ($_POST['new2'] ?? '')) {
            $errors['new2'] = 'The two new passwords do not match.';
        } else {
            db_run('UPDATE learners SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $uid]);
            db_run('UPDATE password_resets SET used_at = NOW() WHERE learner_id = ? AND used_at IS NULL', [$uid]);
            session_regenerate_id(true);
            flash('success', 'Password changed.');
            redirect('profile');
        }
    }
    $me = current_learner(true);
}

$teaching = is_instructor($me);
portal_start(['title' => 'Profile', 'me' => $me, 'lead' => $teaching ? 'How you appear to learners on your courses and the public Academy pages.' : 'How you appear to instructors, on certificates and on your public portfolio.']);
?>
<div class="cols">
  <form class="panel" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <div class="panel__head"><h2>Profile</h2></div>
    <div class="fgrid">
      <div class="fld"><label for="name"><?= $teaching ? 'Name' : 'Name (as on certificates)' ?></label><input id="name" name="name" required maxlength="120" value="<?= esc(post_str('name') ?: $me['name']) ?>"><?= field_error($errors, 'name') ?></div>
      <div class="fld"><label for="phone">Phone</label><input id="phone" name="phone" type="tel" maxlength="40" value="<?= esc((string) $me['phone']) ?>"><?= field_error($errors, 'phone') ?></div>
      <div class="fld full"><label for="headline">Headline</label><input id="headline" name="headline" maxlength="160" placeholder="<?= $teaching ? 'e.g. Senior engineer, payments and mobile money' : 'e.g. Junior developer at a Kampala SACCO' ?>" value="<?= esc((string) $me['headline']) ?>"></div>
      <div class="fld full"><label for="bio">About you</label><textarea id="bio" name="bio" rows="4" maxlength="2000"><?= esc((string) $me['bio']) ?></textarea></div>
      <div class="fld"><label for="avatar">Photo</label><input id="avatar" name="avatar" type="file" accept="image/*"><?= field_error($errors, 'avatar') ?></div>
      <?php if (!$teaching): ?>
      <div class="fld" id="goal"><label for="weekly_goal">Weekly goal (lessons)</label><input id="weekly_goal" name="weekly_goal" type="number" min="1" max="20" value="<?= (int) $me['weekly_goal'] ?>"></div>
      <div class="fld full" style="border-top:1px solid var(--line);padding-top:1rem">
        <label class="check"><input type="checkbox" name="portfolio_public" value="1"<?= (int) $me['portfolio_public'] ? ' checked' : '' ?>> Publish a public portfolio with my approved capstones and certificates</label>
      </div>
      <div class="fld full"><label for="portfolio_slug">Portfolio address</label>
        <div style="display:flex;align-items:center;gap:.4rem;flex-wrap:wrap"><span class="small muted"><?= esc(preg_replace('#^https?://#', '', site_url('portfolio.php?u='))) ?></span><input id="portfolio_slug" name="portfolio_slug" maxlength="40" style="max-width:220px" value="<?= esc((string) ($me['portfolio_slug'] ?: slugify($me['name']))) ?>"></div>
        <?= field_error($errors, 'portfolio_slug') ?>
        <?php if ((int) $me['portfolio_public'] && $me['portfolio_slug']): ?><small><a class="tlink" href="<?= esc($SITE) ?>portfolio?u=<?= urlencode($me['portfolio_slug']) ?>" target="_blank" rel="noopener">View your portfolio</a></small><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="factions"><button class="btn" type="submit">Save profile</button></div>
  </form>

  <form class="panel" method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <div class="panel__head"><h2>Password</h2></div>
    <div class="fgrid fgrid--1">
      <div class="fld"><label for="current">Current password</label><input id="current" name="current" type="password" autocomplete="current-password" required><?= field_error($errors, 'current') ?></div>
      <div class="fld"><label for="new">New password</label><input id="new" name="new" type="password" autocomplete="new-password" required minlength="10"><?= field_error($errors, 'new') ?></div>
      <div class="fld"><label for="new2">Repeat new password</label><input id="new2" name="new2" type="password" autocomplete="new-password" required minlength="10"><?= field_error($errors, 'new2') ?></div>
    </div>
    <div class="factions"><button class="btn btn--ghost" type="submit">Change password</button></div>
    <p class="small muted" style="margin-top:1rem">Signed in as <?= esc($me['email']) ?>. To change your email, contact the Academy team.</p>
  </form>
</div>
<?php portal_end(); ?>
