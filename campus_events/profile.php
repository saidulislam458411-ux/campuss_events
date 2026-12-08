<?php
require 'includes/init.php';
require_login('profile.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        switch (input('action')) {
            case 'profile':
                update_profile((int) $user['id'], input('name'), input('department'), input('phone'));
                flash('Profile updated.', 'success');
                break;
            case 'password':
                change_password($user, $_POST['current'] ?? '', $_POST['new'] ?? '');
                flash('Password changed.', 'success');
                break;
            case 'delete':
                delete_account($user, $_POST['password'] ?? '');
                $_SESSION = [];
                session_regenerate_id(true);
                flash('Your account and personal data have been deleted.');
                redirect('index.php');
        }
    } catch (RuleError $error) {
        flash($error->getMessage(), 'error');
    }
    redirect('profile.php');
}

$summary = query(
    "SELECT SUM(status = 'confirmed') AS booked, SUM(checked_in_at IS NOT NULL) AS attended FROM registrations WHERE user_id = ?",
    [$user['id']]
)->fetch();

$title = 'My profile';
$page = 'profile';
require 'includes/header.php';
?>
<div class="page-head"><h1>My profile</h1></div>
<div class="profile">
  <section class="panel">
    <div class="who">
      <span class="avatar large"><?= e(initials($user['name'])) ?></span>
      <div><h2><?= e($user['name']) ?></h2>
        <p class="muted"><?= e($user['email']) ?><?= $user['student_id'] ? ' · ' . e($user['student_id']) : '' ?></p>
        <?php if ($user['role'] === 'student'): ?>
          <p class="muted"><?= (int) $summary['booked'] ?> seats booked · <?= (int) $summary['attended'] ?> events attended</p>
        <?php endif; ?>
      </div>
    </div>
    <form class="form" method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <h3>Personal details</h3>
      <label>Full name <input name="name" required maxlength="80" value="<?= e($user['name']) ?>"></label>
      <div class="two">
        <label>Department <input name="department" maxlength="60" value="<?= e($user['department']) ?>"></label>
        <label>Phone <input name="phone" maxlength="20" value="<?= e($user['phone']) ?>" placeholder="Optional"></label>
      </div>
      <button class="btn">Save changes</button>
    </form>
  </section>

  <section class="panel">
    <form class="form" method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="password">
      <h3>Change password</h3>
      <label>Current password <input type="password" name="current" required autocomplete="current-password"></label>
      <label>New password <small>(at least 8 characters)</small> <input type="password" name="new" required minlength="8" autocomplete="new-password"></label>
      <button class="btn">Change password</button>
    </form>

    <?php if ($user['role'] === 'student'): ?>
    <details class="danger-zone">
      <summary>Delete my account</summary>
      <form class="form" method="post">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <p class="muted">This removes your account, registrations, reviews and notifications for good. Your seats are released to the waitlist.</p>
        <label>Enter your password to confirm <input type="password" name="password" required autocomplete="current-password"></label>
        <button class="btn danger">Delete everything</button>
      </form>
    </details>
    <?php endif; ?>
  </section>
</div>
<?php require 'includes/footer.php'; ?>
