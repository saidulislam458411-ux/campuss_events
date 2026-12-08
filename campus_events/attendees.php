<?php
// Organizer: who registered, check students in at the entrance.
require 'includes/init.php';
require_admin();

$event = find_event((int) input('id', $_GET)) ?? not_found();
$id = (int) $event['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        set_check_in((int) input('registration_id'), input('action') === 'in');
    } catch (RuleError $error) {
        flash($error->getMessage(), 'error');
    }
    redirect('attendees.php?id=' . $id . '&q=' . urlencode(input('q')));
}

$search = input('q', $_GET);
$sql = "SELECT r.id, r.status, r.ticket_code, r.checked_in_at, r.registered_at, u.name, u.student_id, u.email, u.department
        FROM registrations r JOIN users u ON u.id = r.user_id
        WHERE r.event_id = ? AND r.status <> 'cancelled'";
$values = [$id];
if ($search !== '') {
    $like = '%' . addcslashes($search, '%_\\') . '%';
    $sql .= ' AND (u.name LIKE ? OR u.student_id LIKE ? OR r.ticket_code LIKE ?)';
    array_push($values, $like, $like, $like);
}
$attendees = query($sql . " ORDER BY FIELD(r.status, 'confirmed', 'waitlisted'), r.registered_at", $values)->fetchAll();
$present = (int) query('SELECT COUNT(*) FROM registrations WHERE event_id = ? AND checked_in_at IS NOT NULL', [$id])->fetchColumn();

$title = 'Attendees';
$page = 'events';
require 'includes/header.php';
?>
<p class="crumbs"><a href="manage_events.php">Manage events</a> › Attendees</p>
<div class="page-head">
  <div><h1><?= e($event['title']) ?></h1>
    <p class="muted"><?= e(nice_datetime($event['starts_at'])) ?> · <?= e($event['venue']) ?></p></div>
  <a class="btn ghost" href="export.php?id=<?= $id ?>"><?= icon('download') ?>Download CSV</a>
</div>

<section class="kpis small">
  <div class="kpi"><span>Confirmed</span><b><?= (int) $event['taken'] ?> / <?= (int) $event['capacity'] ?></b></div>
  <div class="kpi"><span>Waitlist</span><b><?= (int) $event['waiting'] ?></b></div>
  <div class="kpi"><span>Checked in</span><b><?= $present ?></b></div>
  <div class="kpi"><span>Rating</span><b><?= $event['rating'] ? e($event['rating']) . ' ★' : '–' ?></b></div>
</section>

<form class="filters" method="get">
  <input type="hidden" name="id" value="<?= $id ?>">
  <label class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Name, student ID or ticket code" aria-label="Search attendees"></label>
  <button class="btn">Search</button>
  <?php if ($search !== ''): ?><a class="reset" href="attendees.php?id=<?= $id ?>">Clear</a><?php endif; ?>
</form>

<p class="fine no-print">Personal data: use it only for running this event.</p>
<div class="panel table-wrap">
  <table class="stack">
    <thead><tr><th>Student</th><th>Contact</th><th>Status</th><th>Ticket</th><th>Check-in</th></tr></thead>
    <tbody>
    <?php foreach ($attendees as $a): ?>
      <tr>
        <td><b><?= e($a['name']) ?></b><br><small class="muted"><?= e($a['student_id']) ?><?= $a['department'] ? ' · ' . e($a['department']) : '' ?></small></td>
        <td data-label="Email"><?= e($a['email']) ?></td>
        <td data-label="Status"><span class="status <?= e($a['status']) ?>"><?= e(ucfirst($a['status'])) ?></span></td>
        <td data-label="Ticket"><?= $a['status'] === 'confirmed' ? '<b class="code">' . e($a['ticket_code']) . '</b>' : '–' ?></td>
        <td>
          <?php if ($a['status'] === 'confirmed' && $event['status'] === 'scheduled'): ?>
            <form method="post" class="inline">
              <?= csrf_field() ?>
              <input type="hidden" name="registration_id" value="<?= (int) $a['id'] ?>">
              <input type="hidden" name="q" value="<?= e($search) ?>">
              <?php if ($a['checked_in_at']): ?>
                <span class="status open"><?= icon('check') ?><?= e(nice_time($a['checked_in_at'])) ?></span>
                <button class="link" name="action" value="out">Undo</button>
              <?php else: ?>
                <button class="btn small" name="action" value="in">Check in</button>
              <?php endif; ?>
            </form>
          <?php else: ?>–<?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$attendees): ?><tr><td colspan="5" class="muted">No registrations found.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'includes/footer.php'; ?>
