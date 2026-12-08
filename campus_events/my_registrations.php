<?php
require 'includes/init.php';
require_login('my_registrations.php');

$tab = in_array(input('tab', $_GET), ['past', 'cancelled'], true) ? input('tab', $_GET) : 'upcoming';

$all = query(
    "SELECT r.*, e.title, e.venue, e.starts_at, e.ends_at, e.status AS event_status, c.name AS category, c.color
     FROM registrations r JOIN events e ON e.id = r.event_id JOIN categories c ON c.id = e.category_id
     WHERE r.user_id = ? ORDER BY e.starts_at",
    [$user['id']]
)->fetchAll();

$groups = ['upcoming' => [], 'past' => [], 'cancelled' => []];
foreach ($all as $r) {
    if ($r['status'] === 'cancelled' || $r['event_status'] === 'cancelled') {
        $groups['cancelled'][] = $r;
    } elseif ($r['starts_at'] > now()) {
        $groups['upcoming'][] = $r;
    } else {
        $groups['past'][] = $r;
    }
}
$rows = $groups[$tab];
if ($tab === 'past') {
    $rows = array_reverse($rows);
}

$title = 'My registrations';
$page = 'mine';
require 'includes/header.php';
?>
<div class="page-head">
  <h1>My registrations</h1>
  <div class="tabs">
    <?php foreach (['upcoming' => 'Upcoming', 'past' => 'Past', 'cancelled' => 'Cancelled'] as $key => $label): ?>
      <a href="?tab=<?= $key ?>" class="<?= $tab === $key ? 'on' : '' ?>"><?= $label ?> <small><?= count($groups[$key]) ?></small></a>
    <?php endforeach; ?>
  </div>
</div>

<div class="list">
<?php foreach ($rows as $r): ?>
  <article class="row-card" style="--cat: <?= e(safe_color($r['color'])) ?>">
    <span class="date-box"><b><?= e(date('d', strtotime($r['starts_at']))) ?></b><small><?= e(date('M', strtotime($r['starts_at']))) ?></small></span>
    <div class="grow">
      <h3><a href="event.php?id=<?= (int) $r['event_id'] ?>"><?= e($r['title']) ?></a></h3>
      <p class="muted"><?= e(nice_date($r['starts_at'])) ?> · <?= e(nice_time($r['starts_at'])) ?> · <?= e($r['venue']) ?></p>
      <p>
        <?php if ($r['event_status'] === 'cancelled'): ?>
          <span class="status closed">Event cancelled</span>
        <?php elseif ($r['status'] === 'cancelled'): ?>
          <span class="status closed">You cancelled</span>
        <?php else: ?>
          <span class="status <?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
          <?php if ($r['checked_in_at']): ?><span class="status open"><?= icon('check') ?>Attended</span><?php endif; ?>
          <?php if ($r['status'] === 'confirmed' && $tab === 'upcoming'): ?><span class="muted">Ticket <b class="code"><?= e($r['ticket_code']) ?></b></span><?php endif; ?>
          <?php if ($r['status'] === 'waitlisted'): ?>
            <?php $position = (int) query("SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status = 'waitlisted' AND (registered_at < ? OR (registered_at = ? AND id <= ?))",
                [$r['event_id'], $r['registered_at'], $r['registered_at'], $r['id']])->fetchColumn(); ?>
            <span class="muted">Position <?= $position ?> in the waitlist</span>
          <?php endif; ?>
        <?php endif; ?>
      </p>
    </div>
    <div class="actions">
      <?php if ($r['status'] === 'confirmed' && $r['event_status'] === 'scheduled' && $tab === 'upcoming'): ?>
        <a class="btn small" href="ticket.php?id=<?= (int) $r['id'] ?>"><?= icon('ticket') ?>Ticket</a>
      <?php endif; ?>
      <?php if ($tab === 'past' && $r['checked_in_at']): ?>
        <a class="btn ghost small" href="event.php?id=<?= (int) $r['event_id'] ?>"><?= icon('star') ?>Review</a>
      <?php endif; ?>
      <?php if ($tab === 'upcoming'): ?>
        <details class="confirm">
          <summary class="btn danger small">Cancel</summary>
          <form method="post" action="cancel.php">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <p>Your place goes to the next student.</p>
            <button class="btn danger small">Yes, cancel it</button>
          </form>
        </details>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
</div>

<?php if (!$rows): ?>
  <div class="empty">
    <p><?= $tab === 'upcoming' ? 'You have no upcoming registrations.' : 'Nothing here yet.' ?></p>
    <a class="btn" href="events.php">Browse events</a>
  </div>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
