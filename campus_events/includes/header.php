<?php
// Top of every page. Pages set $title, optionally $page (active menu item) and $hero.
$page = $page ?? '';
$isAdmin = $user && $user['role'] === 'admin';
$unread = ($user && !$isAdmin) ? unread_count((int) $user['id']) : 0;
function nav_link(string $href, string $label, string $key, string $page): string
{
    return '<a href="' . $href . '"' . ($key === $page ? ' class="active" aria-current="page"' : '') . '>' . $label . '</a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Find campus events, save your seat and keep track of your registrations.">
  <title><?= e($title ?? 'Home') ?> · Campus Events</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <a class="skip" href="#content">Skip to content</a>
  <header class="topbar">
    <div class="bar">
      <a class="brand" href="index.php"><span class="logo"><?= icon('calendar') ?></span><span>Campus<b>Events</b></span></a>
      <input type="checkbox" id="menu" class="menu-toggle" aria-label="Toggle menu">
      <label for="menu" class="burger" aria-hidden="true"><span></span></label>
      <nav class="nav">
        <?php if ($isAdmin): ?>
          <?= nav_link('admin.php', 'Dashboard', 'dashboard', $page) ?>
          <?= nav_link('manage_events.php', 'Events', 'events', $page) ?>
          <?= nav_link('categories.php', 'Categories', 'categories', $page) ?>
          <?= nav_link('students.php', 'Students', 'students', $page) ?>
        <?php else: ?>
          <?= nav_link('events.php', 'Events', 'events', $page) ?>
          <?php if ($user): ?>
            <?= nav_link('my_registrations.php', 'My registrations', 'mine', $page) ?>
          <?php endif; ?>
        <?php endif; ?>
        <span class="nav-end">
          <?php if ($user): ?>
            <?php if (!$isAdmin): ?>
              <a class="bell <?= $page === 'notifications' ? 'active' : '' ?>" href="notifications.php" title="Notifications">
                <?= icon('bell') ?><span class="sr">Notifications</span>
                <?php if ($unread): ?><span class="count"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
              </a>
            <?php endif; ?>
            <a class="me <?= $page === 'profile' ? 'active' : '' ?>" href="profile.php" title="My profile">
              <span class="avatar"><?= e(initials($user['name'])) ?></span><span class="me-name"><?= e(strtok($user['name'], ' ')) ?></span>
            </a>
            <form method="post" action="logout.php">
              <?= csrf_field() ?>
              <button class="btn ghost small">Log out</button>
            </form>
          <?php else: ?>
            <a class="login-link" href="login.php">Log in</a>
            <a class="btn small" href="signup.php">Sign up</a>
          <?php endif; ?>
        </span>
      </nav>
    </div>
  </header>

  <?php if (!empty($hero)): ?>
    <section class="hero">
      <div class="hero-inner">
        <p class="eyebrow">University of Liberal Arts · Student events</p>
        <h1>Every campus event.<br>One simple place.</h1>
        <p class="lead">Find workshops, talks, sports and cultural nights. Save your seat in a click and get your ticket instantly.</p>
        <div class="hero-actions">
          <a class="btn light" href="events.php">Browse events</a>
          <?php if (!$user): ?><a class="btn outline" href="signup.php">Create free account</a><?php endif; ?>
        </div>
      </div>
    </section>
  <?php endif; ?>

  <main class="container" id="content">
    <?php foreach ($_SESSION['flash'] ?? [] as [$type, $message]): ?>
      <p class="flash <?= e($type) ?>" role="status"><?= e($message) ?></p>
    <?php endforeach; ?>
    <?php unset($_SESSION['flash']); ?>
