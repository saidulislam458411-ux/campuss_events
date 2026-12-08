<?php
// Organizer: list of students, block or unblock an account.
require 'includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = input('action') === 'block' ? 'blocked' : 'active';
    query("UPDATE users SET status = ? WHERE id = ? AND role = 'student'", [$status, (int) input('id')]);
    flash($status === 'blocked' ? 'Student blocked. They can no longer log in.' : 'Student unblocked.', 'success');
    redirect('students.php?q=' . urlencode(input('q')));
}

$search = input('q', $_GET);
$page_no = max(1, (int) input('page', $_GET));
$where = "u.role = 'student'";
$values = [];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $where .= ' AND (u.name LIKE ? OR u.student_id LIKE ? OR u.email LIKE ?)';
    $values = [$like, $like, $like];
}
$total = (int) query("SELECT COUNT(*) FROM users u WHERE $where", $values)->fetchColumn();
$rows = query(
    "SELECT u.*, (SELECT COUNT(*) FROM registrations r WHERE r.user_id = u.id AND r.status = 'confirmed') AS booked,
            (SELECT COUNT(*) FROM registrations r WHERE r.user_id = u.id AND r.checked_in_at IS NOT NULL) AS attended
     FROM users u WHERE $where ORDER BY u.created_at DESC, u.id DESC LIMIT 20 OFFSET " . (($page_no - 1) * 20),
    $values
)->fetchAll();

$title = 'Students';
$page = 'students';
require 'includes/header.php';
?>
<div class="page-head"><h1>Students <small class="muted">(<?= $total ?>)</small></h1></div>
<form class="filters" method="get">
  <label class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Name, student ID or email" aria-label="Search students"></label>
  <button class="btn">Search</button>
  <?php if ($search !== ''): ?><a class="reset" href="students.php">Clear</a><?php endif; ?>
</form>
<div class="panel table-wrap">
  <table class="stack">
    <thead><tr><th>Student</th><th>Email</th><th>Seats / attended</th><th>Joined</th><th>Account</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $s): ?>
      <tr>
        <td><b><?= e($s['name']) ?></b><br><small class="muted"><?= e($s['student_id']) ?><?= $s['department'] ? ' · ' . e($s['department']) : '' ?></small></td>
        <td data-label="Email"><?= e($s['email']) ?></td>
        <td data-label="Seats / attended"><?= (int) $s['booked'] ?> / <?= (int) $s['attended'] ?></td>
        <td data-label="Joined"><?= e(nice_date($s['created_at'])) ?></td>
        <td>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="q" value="<?= e($search) ?>">
            <?php if ($s['status'] === 'blocked'): ?>
              <span class="status closed">Blocked</span> <button class="link" name="action" value="unblock">Unblock</button>
            <?php else: ?>
              <span class="status open">Active</span> <button class="link red" name="action" value="block">Block</button>
            <?php endif; ?>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted">No students found.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?= pagination($total, 20, $page_no) ?>
<?php require 'includes/footer.php'; ?>
