<?php
require 'includes/init.php';
require_login('notifications.php');

$items = query('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50', [$user['id']])->fetchAll();
query('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$user['id']]);   // opening the page marks them as read

$title = 'Notifications';
$page = 'notifications';
require 'includes/header.php';
?>
<div class="page-head"><h1>Notifications</h1></div>
<div class="list">
<?php foreach ($items as $n): ?>
  <a class="note <?= $n['is_read'] ? '' : 'new' ?>" href="<?= e($n['link'] ? safe_next($n['link']) : 'notifications.php') ?>">
    <span class="dot"></span>
    <span class="grow"><?= e($n['message']) ?><small><?= e(nice_datetime($n['created_at'])) ?> · <?= e(time_until($n['created_at'])) ?></small></span>
  </a>
<?php endforeach; ?>
</div>
<?php if (!$items): ?><div class="empty"><p>No notifications yet. We will tell you when a seat is confirmed or an event changes.</p></div><?php endif; ?>
<?php require 'includes/footer.php'; ?>
