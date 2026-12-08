<?php
// A printable ticket for one confirmed registration.
require 'includes/init.php';
require_login();

$ticket = query(
    "SELECT r.*, e.title, e.venue, e.starts_at, e.ends_at, e.organizer, e.status AS event_status, u.name, u.student_id
     FROM registrations r JOIN events e ON e.id = r.event_id JOIN users u ON u.id = r.user_id
     WHERE r.id = ? AND r.user_id = ?",
    [(int) input('id', $_GET), $user['id']]
)->fetch() ?: not_found();

if ($ticket['status'] !== 'confirmed' || $ticket['event_status'] !== 'scheduled') {
    flash('Only a confirmed registration has a ticket.', 'error');
    redirect('my_registrations.php');
}

// Decorative bars made from the ticket code (the code itself is what is checked at the door)
$bars = '';
$x = 0;
foreach (str_split($ticket['ticket_code']) as $char) {
    foreach ([ord($char) % 3 + 1, ord($char) % 2 + 1, (ord($char) + 1) % 3 + 1] as $width) {
        $bars .= '<rect x="' . $x . '" y="0" width="' . $width . '" height="40"/>';
        $x += $width * 2;
    }
}

$title = 'Ticket · ' . $ticket['title'];
$page = 'mine';
require 'includes/header.php';
?>
<div class="ticket-wrap">
  <article class="ticket">
    <div class="ticket-main">
      <p class="eyebrow">Campus Events · Admit one</p>
      <h1><?= e($ticket['title']) ?></h1>
      <dl>
        <div><dt>Date</dt><dd><?= e(nice_date($ticket['starts_at'])) ?></dd></div>
        <div><dt>Time</dt><dd><?= e(nice_time($ticket['starts_at'])) ?> – <?= e(nice_time($ticket['ends_at'])) ?></dd></div>
        <div><dt>Venue</dt><dd><?= e($ticket['venue']) ?></dd></div>
        <div><dt>Name</dt><dd><?= e($ticket['name']) ?></dd></div>
        <div><dt>Student ID</dt><dd><?= e($ticket['student_id']) ?></dd></div>
        <div><dt>Organizer</dt><dd><?= e($ticket['organizer']) ?></dd></div>
      </dl>
    </div>
    <div class="ticket-stub">
      <p>Ticket code</p>
      <b class="code big"><?= e($ticket['ticket_code']) ?></b>
      <svg viewBox="0 0 <?= $x ?> 40" preserveAspectRatio="none" aria-hidden="true"><?= $bars ?></svg>
      <?php if ($ticket['checked_in_at']): ?><p class="status open"><?= icon('check') ?>Checked in</p><?php endif; ?>
    </div>
  </article>
  <p class="no-print center">
    <a class="btn ghost" href="my_registrations.php">Back</a><br><small class="muted">To print, press Ctrl+P (or Cmd+P).</small>
  </p>
</div>
<?php require 'includes/footer.php'; ?>
