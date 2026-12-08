<?php
// Organizer dashboard: numbers at a glance.
require 'includes/init.php';
require_admin();

$stats = query(
    "SELECT
       (SELECT COUNT(*) FROM events WHERE status = 'scheduled' AND starts_at > ?) AS upcoming,
       (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
       (SELECT COUNT(*) FROM registrations WHERE status = 'confirmed') AS confirmed,
       (SELECT COUNT(*) FROM registrations WHERE status = 'waitlisted') AS waitlisted,
       (SELECT ROUND(AVG(rating), 1) FROM feedback) AS rating",
    [now()]
)->fetch();

$byCategory = query(
    "SELECT c.name, c.color, COUNT(r.id) AS total FROM categories c
     LEFT JOIN events e ON e.category_id = c.id AND e.status = 'scheduled'
     LEFT JOIN registrations r ON r.event_id = e.id AND r.status = 'confirmed'
     GROUP BY c.id ORDER BY total DESC, c.name",
)->fetchAll();
$maxTotal = max(1, ...array_map(fn($c) => (int) $c['total'], $byCategory ?: [['total' => 1]]));

$soon = query(EVENT_SELECT . " WHERE e.status = 'scheduled' AND e.starts_at > ? ORDER BY e.starts_at LIMIT 5", [now()])->fetchAll();
$recent = query(
    "SELECT r.status, r.registered_at, u.name, e.title, e.id AS event_id FROM registrations r
     JOIN users u ON u.id = r.user_id JOIN events e ON e.id = r.event_id
     ORDER BY r.registered_at DESC LIMIT 8"
)->fetchAll();

$title = 'Dashboard';
$page = 'dashboard';
require 'includes/header.php';
?>
<div class="page-head">
  <div><h1>Dashboard</h1><p class="muted">Welcome back, <?= e(strtok($user['name'], ' ')) ?>.</p></div>
  <a class="btn" href="event_form.php"><?= icon('plus') ?>New event</a>
</div>

<section class="kpis">
  <div class="kpi"><span>Upcoming events</span><b><?= (int) $stats['upcoming'] ?></b></div>
  <div class="kpi"><span>Registered students</span><b><?= (int) $stats['students'] ?></b></div>
  <div class="kpi"><span>Confirmed seats</span><b><?= (int) $stats['confirmed'] ?></b></div>
  <div class="kpi"><span>On waitlists</span><b><?= (int) $stats['waitlisted'] ?></b></div>
  <div class="kpi"><span>Average rating</span><b><?= $stats['rating'] ? e($stats['rating']) . ' ★' : '–' ?></b></div>
</section>

<div class="dash">
  <section class="panel">
    <div class="section-head"><h2>Next events</h2><a class="more" href="manage_events.php">Manage all →</a></div>
    <?php foreach ($soon as $event): ?>
      <div class="mini">
        <div class="grow">
          <a href="attendees.php?id=<?= (int) $event['id'] ?>"><b><?= e($event['title']) ?></b></a>
          <p class="muted"><?= e(nice_datetime($event['starts_at'])) ?> · <?= e($event['venue']) ?></p>
        </div>
        <div class="mini-seats"><div class="meter"><span style="width: <?= fill_percent($event) ?>%"></span></div>
          <small><?= (int) $event['taken'] ?>/<?= (int) $event['capacity'] ?><?= $event['waiting'] ? ' · ' . (int) $event['waiting'] . ' waiting' : '' ?></small></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$soon): ?><p class="muted">No upcoming events. <a href="event_form.php">Create one</a>.</p><?php endif; ?>
  </section>

  <section class="panel">
    <h2>Seats by category</h2>
    <?php foreach ($byCategory as $c): ?>
      <div class="bar-row" style="--cat: <?= e(safe_color($c['color'])) ?>">
        <span><?= e($c['name']) ?></span>
        <div class="meter"><span style="width: <?= round(100 * $c['total'] / $maxTotal) ?>%"></span></div>
        <b><?= (int) $c['total'] ?></b>
      </div>
    <?php endforeach; ?>
  </section>

  <section class="panel wide">
    <h2>Recent registrations</h2>
    <div class="table-wrap"><table class="stack">
      <thead><tr><th>Student</th><th>Event</th><th>Status</th><th>When</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $r): ?>
        <tr>
          <td><?= e($r['name']) ?></td>
          <td data-label="Event"><a href="attendees.php?id=<?= (int) $r['event_id'] ?>"><?= e($r['title']) ?></a></td>
          <td data-label="Status"><span class="status <?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
          <td data-label="When"><?= e(time_until(substr($r['registered_at'], 0, 19))) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="4" class="muted">No registrations yet.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </section>
</div>
<?php require 'includes/footer.php'; ?>
