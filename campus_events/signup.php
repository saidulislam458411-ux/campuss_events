<?php
require 'includes/init.php';

$name = input('name');
$studentId = strtoupper(input('student_id'));
$email = strtolower(input('email'));
$department = input('department');
$next = safe_next(input('next', $_GET));

if ($user) {
    redirect($next);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $id = create_student($name, $studentId, $email, $password, $department);
        start_user_session($id);
        flash('Welcome to Campus Events! Your account is ready.', 'success');
        redirect($next);
    } catch (RuleError $error) {
        flash($error->getMessage(), 'error');
    }
}

$title = 'Create account';
require 'includes/header.php';
?>
<div class="auth">
  <aside class="auth-art">
    <h2>Join your campus community</h2>
    <ul>
      <li><?= icon('check') ?>Register for events in one click</li>
      <li><?= icon('check') ?>Join waitlists and get notified</li>
      <li><?= icon('check') ?>Keep all your tickets in one place</li>
    </ul>
  </aside>
  <form class="panel form" method="post">
    <h1>Create your account</h1>
    <?= csrf_field() ?>
    <label>Full name <input name="name" required maxlength="80" autocomplete="name" value="<?= e($name) ?>"></label>
    <div class="two">
      <label>Student ID <input name="student_id" required maxlength="20" pattern="[A-Za-z0-9\-]{4,20}" value="<?= e($studentId) ?>"></label>
      <label>Department <input name="department" maxlength="60" value="<?= e($department) ?>" placeholder="Optional"></label>
    </div>
    <label>Email <input type="email" name="email" required maxlength="120" autocomplete="email" value="<?= e($email) ?>"></label>
    <label>Password <small>(at least 8 characters)</small>
      <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <button class="btn block">Create account</button>
    <p class="fine">We store only these details, to manage your registrations. The organizer sees your name,
      student ID and email for events you join. Your password is stored hashed. You can delete your account any time from your profile.</p>
    <p class="center">Already registered? <a href="login.php?next=<?= e(urlencode($next)) ?>">Log in</a></p>
  </form>
</div>
<?php require 'includes/footer.php'; ?>
