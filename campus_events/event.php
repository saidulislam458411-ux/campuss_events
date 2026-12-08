<?php
require 'includes/init.php';

$event = find_event((int) input('id', $_GET)) ?? not_found();

// Posting a review
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_login('event.php?id=' . $event['id']);
    try {
        save_feedback((int) $user['id'], $event, (int) input('rating'), input('comment'));
        flash('Thank you! Your review has been saved.', 'success');
    } catch (RuleError $error) {
        flash($error->getMessage(), 'error');
    }
    redirect('event.php?id=' . $event['id']);
}

$mine = null;
$myReview = null;
if ($user) {
    $mine = query(
        "SELECT * FROM registrations WHERE user_id = ? AND event_id = ? AND status <> 'cancelled'",
        [$user['id'], $event['id']]
    )->fetch() ?: null;
    $myReview = query('SELECT * FROM feedback WHERE user_id = ? AND event_id = ?', [$user['id'], $event['id']])->fetch() ?: null;
}
$reviews = query(
    'SELECT f.*, u.name FROM feedback f JOIN users u ON u.id = f.user_id WHERE f.event_id = ? ORDER BY f.created_at DESC LIMIT 20',
    [$event['id']]
)->fetchAll();

$started = now() >= $event['starts_at'];
$left = seats_left($event);
$title = $event['title'];
$page = 'events';
require 'includes/header.php';
?>
<p class="crumbs"><a href="events.php">Events</a> › <?= e($event['category']) ?></p>

<div class="detail" style="--cat: <?= e(safe_color($event['color'])) ?>">
  <article class="panel main">
    <span class="chip"><?= e($event['category']) ?></span>
    <h1><?= e($event['title']) ?></h1>
    <?php if ($event['rating']): ?>
      <p class="rating-line"><?= stars($event['rating']) ?> <b><?= e($event['rating']) ?></b> <span class="muted">(<?= (int) $event['rating_count'] ?> review<?= $event['rating_count'] == 1 ? '' : 's' ?>)</span></p>
    <?php endif; ?>
    <?php if ($event['status'] === 'cancelled'): ?>
      <p class="flash error">This event has been cancelled by the organizer.</p>
    <?php endif; ?>
    <h2>About this event</h2>
    <p class="description"><?= e($event['description']) ?></p>
    <dl class="facts">
      <dt><?= icon('calendar') ?>When</dt><dd><?= e(when_range($event['starts_at'], $event['ends_at'])) ?>
        <?php if (!$started && $event['status'] === 'scheduled'): ?><span class="soon"><?= e(time_until($event['starts_at'])) ?></span><?php endif; ?></dd>
      <dt><?= icon('pin') ?>Where</dt><dd><?= e($event['venue']) ?></dd>
      <dt><?= icon('users') ?>Organizer</dt><dd><?= e($event['organizer']) ?></dd>
      <dt><?= icon('clock') ?>Register by</dt><dd><?= e(nice_datetime($event['deadline'])) ?></dd>
    </dl>
    <?php if ($event['status'] === 'scheduled'): ?>
      <a class="btn ghost small" href="calendar.php?id=<?= (int) $event['id'] ?>"><?= icon('download') ?>Add to my calendar</a>
    <?php endif; ?>
  </article>

  <aside class="panel side">
    <h2>Registration</h2>
    <div class="meter big"><span style="width: <?= fill_percent($event) ?>%"></span></div>
    <p class="seat-line"><b><?= $left ?></b> of <?= (int) $event['capacity'] ?> seats left
      <?php if ($event['waiting']): ?><br><span class="muted"><?= (int) $event['waiting'] ?> on the waitlist</span><?php endif; ?></p>

    <?php if ($event['status'] === 'cancelled'): ?>
      <p class="status closed">Event cancelled</p>
    <?php elseif ($mine): ?>
      <p>Your status: <span class="status <?= e($mine['status']) ?>"><?= e(ucfirst($mine['status'])) ?></span></p>
      <?php if ($mine['status'] === 'confirmed'): ?>
        <p class="muted">Ticket code <b class="code"><?= e($mine['ticket_code']) ?></b></p>
        <a class="btn block" href="ticket.php?id=<?= (int) $mine['id'] ?>"><?= icon('ticket') ?>View ticket</a>
      <?php endif; ?>
      <a class="btn ghost block" href="my_registrations.php">Manage in my registrations</a>
    <?php elseif ($started): ?>
      <p class="status past">This event has started</p>
    <?php elseif (!is_open($event)): ?>
      <p class="status closed">Registration is closed</p>
    <?php elseif (!$user): ?>
      <a class="btn block" href="login.php?next=<?= e(urlencode('event.php?id=' . $event['id'])) ?>">Log in to register</a>
      <p class="muted center">New here? <a href="signup.php?next=<?= e(urlencode('event.php?id=' . $event['id'])) ?>">Create an account</a></p>
    <?php elseif ($user['role'] === 'student'): ?>
      <form method="post" action="register.php">
        <?= csrf_field() ?>
        <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
        <button class="btn block"><?= $left > 0 ? 'Register for this event' : 'Join the waitlist' ?></button>
      </form>
      <?php if ($left === 0): ?><p class="muted">This event is full. If someone cancels, the first person on the waitlist gets the seat.</p><?php endif; ?>
    <?php else: ?>
      <p class="muted">You are logged in as the organizer. <a href="attendees.php?id=<?= (int) $event['id'] ?>">View attendees</a></p>
    <?php endif; ?>
  </aside>
</div>

<?php if ($user && can_review((int) $user['id'], $event)): ?>
  <section class="panel review-form">
    <h2><?= $myReview ? 'Update your review' : 'How was the event?' ?></h2>
    <form method="post">
      <?= csrf_field() ?>
      <fieldset class="rate"><legend class="sr">Rating</legend>
        <?php for ($i = 5; $i >= 1; $i--): ?>
          <input type="radio" id="r<?= $i ?>" name="rating" value="<?= $i ?>" <?= $myReview && $myReview['rating'] == $i ? 'checked' : '' ?> required>
          <label for="r<?= $i ?>" title="<?= $i ?> stars">★</label>
        <?php endfor; ?>
      </fieldset>
      <label>Comment (optional)
        <textarea name="comment" maxlength="500" rows="3"><?= e($myReview['comment'] ?? '') ?></textarea></label>
      <button class="btn">Save review</button>
    </form>
  </section>
<?php endif; ?>

<?php if ($reviews): ?>
  <section class="reviews">
    <h2>What students said</h2>
    <?php foreach ($reviews as $r): ?>
      <article class="review">
        <span class="avatar"><?= e(initials($r['name'])) ?></span>
        <div>
          <p><b><?= e(strtok($r['name'], ' ')) ?></b> <?= stars($r['rating']) ?> <span class="muted"><?= e(nice_date($r['created_at'])) ?></span></p>
          <?php if ($r['comment'] !== ''): ?><p><?= e($r['comment']) ?></p><?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
