<?php
require 'includes/init.php';

$stats = query(
    "SELECT
       (SELECT COUNT(*) FROM events WHERE status = 'scheduled' AND starts_at > ?) AS events,
       (SELECT COUNT(*) FROM users WHERE role = 'student') AS students,
       (SELECT COUNT(*) FROM registrations WHERE status = 'confirmed') AS seats,
       (SELECT COUNT(*) FROM categories) AS categories",
    [now()]
)->fetch();
[$soon] = list_events(['page' => 1], 6);
$counts = query(
    "SELECT c.id, c.name, c.color, COUNT(e.id) AS total FROM categories c
     LEFT JOIN events e ON e.category_id = c.id AND e.status = 'scheduled' AND e.starts_at > ?
     GROUP BY c.id ORDER BY c.name",
    [now()]
)->fetchAll();

$title = 'Find your next campus event';
$page = 'home';
$hero = true;
require 'includes/header.php';
?>
<section class="stats" aria-label="Campus events at a glance">
  <div><b><?= (int) $stats['events'] ?></b><span>Upcoming events</span></div>
  <div><b><?= (int) $stats['students'] ?></b><span>Students joined</span></div>
  <div><b><?= (int) $stats['seats'] ?></b><span>Seats booked</span></div>
  <div><b><?= (int) $stats['categories'] ?></b><span>Event categories</span></div>
</section>

<section class="section">
  <div class="section-head">
    <div><h2>Happening soon</h2><p class="muted">The next events on campus. Seats are limited.</p></div>
    <a class="more" href="events.php">View all events →</a>
  </div>
  <div class="grid">
    <?php foreach ($soon as $event): ?>
      <?php require 'includes/event_card.php'; ?>
    <?php endforeach; ?>
  </div>
  <?php if (!$soon): ?><p class="empty">No upcoming events yet. Please check back soon.</p><?php endif; ?>
</section>

<section class="section">
  <div class="section-head"><div><h2>Browse by category</h2></div></div>
  <div class="cats">
    <?php foreach ($counts as $c): ?>
      <a class="cat" style="--cat: <?= e(safe_color($c['color'])) ?>" href="events.php?category=<?= (int) $c['id'] ?>">
        <b><?= e($c['name']) ?></b><span><?= (int) $c['total'] ?> upcoming</span>
      </a>
    <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <div class="section-head"><div><h2>How it works</h2></div></div>
  <ol class="steps">
    <li><span>1</span><h3>Create your account</h3><p>Sign up with your student ID. It takes under a minute.</p></li>
    <li><span>2</span><h3>Pick an event</h3><p>Search by name, venue or category. If it is full, join the waitlist.</p></li>
    <li><span>3</span><h3>Show your ticket</h3><p>Open your digital ticket and show the code at the entrance.</p></li>
  </ol>
</section>

<?php if (!$user): ?>
<section class="cta">
  <div><h2>Never miss an event again</h2><p>Create an account to register, get waitlist updates and keep all your tickets together.</p></div>
  <a class="btn light" href="signup.php">Get started</a>
</section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
