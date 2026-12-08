<?php
require 'includes/init.php';

$email = strtolower(input('email'));
$next = safe_next(input('next', $_GET));

if ($user) {
    redirect($user['role'] === 'admin' ? 'admin.php' : $next);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $account = check_login($email, is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
        start_user_session((int) $account['id']);
        redirect($account['role'] === 'admin' ? 'admin.php' : $next);
    } catch (RuleError $error) {
        flash($error->getMessage(), 'error');
    }
}

$title = 'Log in';
require 'includes/header.php';
?>
<div class="auth">
  <aside class="auth-art">
    <h2>Welcome back</h2>
    <p>Log in to see your tickets, waitlist updates and upcoming events.</p>
  </aside>
  <form class="panel form" method="post">
    <h1>Log in</h1>
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" required autocomplete="email" value="<?= e($email) ?>"></label>
    <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn block">Log in</button>
    <p class="center">New student? <a href="signup.php?next=<?= e(urlencode($next)) ?>">Create an account</a></p>
  </form>
</div>
<?php require 'includes/footer.php'; ?>
