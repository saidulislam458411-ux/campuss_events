<?php
require 'includes/init.php';

$filter = [
    'q'        => input('q', $_GET),
    'category' => (int) input('category', $_GET),
    'when'     => input('when', $_GET) === 'past' ? 'past' : 'upcoming',
    'sort'     => input('sort', $_GET) === 'seats' ? 'seats' : 'date',
    'open'     => input('open', $_GET) === '1',
    'page'     => max(1, (int) input('page', $_GET)),
];
[$events, $total] = list_events($filter);

// The student's own status on each event, to show on the cards
$mineByEvent = [];
if ($user) {
    foreach (query("SELECT event_id, status FROM registrations WHERE user_id = ? AND status <> 'cancelled'", [$user['id']])->fetchAll() as $row) {
        $mineByEvent[$row['event_id']] = $row['status'];
    }
}

$title = $filter['when'] === 'past' ? 'Past events' : 'Upcoming events';
$page = 'events';
require 'includes/header.php';
?>
<div class="page-head">
  <h1><?= e($title) ?></h1>
  <div class="tabs">
    <a href="events.php" class="<?= $filter['when'] === 'upcoming' ? 'on' : '' ?>">Upcoming</a>
    <a href="events.php?when=past" class="<?= $filter['when'] === 'past' ? 'on' : '' ?>">Past</a>
  </div>
</div>

<form class="filters" method="get" action="events.php">
  <input type="hidden" name="when" value="<?= e($filter['when']) ?>">
  <label class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($filter['q']) ?>" placeholder="Search title, venue or organizer" aria-label="Search events"></label>
  <select name="category" aria-label="Category">
    <option value="0">All categories</option>
    <?php foreach (categories() as $c): ?>
      <option value="<?= (int) $c['id'] ?>" <?= $c['id'] == $filter['category'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if ($filter['when'] === 'upcoming'): ?>
    <select name="sort" aria-label="Sort by">
      <option value="date">Soonest first</option>
      <option value="seats" <?= $filter['sort'] === 'seats' ? 'selected' : '' ?>>Most seats left</option>
    </select>
    <label class="check"><input type="checkbox" name="open" value="1" <?= $filter['open'] ? 'checked' : '' ?>> Seats available</label>
  <?php endif; ?>
  <button class="btn">Search</button>
  <?php if ($filter['q'] !== '' || $filter['category'] || $filter['open'] || $filter['sort'] === 'seats'): ?>
    <a class="reset" href="events.php?when=<?= e($filter['when']) ?>">Clear</a>
  <?php endif; ?>
</form>

<p class="muted result-count"><?= $total ?> event<?= $total === 1 ? '' : 's' ?> found</p>
<div class="grid">
  <?php foreach ($events as $event): $mine = $mineByEvent[$event['id']] ?? null; ?>
    <?php require 'includes/event_card.php'; ?>
  <?php endforeach; ?>
</div>
<?php if (!$events): ?>
  <div class="empty"><p>No events match your search.</p><a class="btn" href="events.php">Show all events</a></div>
<?php endif; ?>
<?= pagination($total, PER_PAGE, $filter['page']) ?>
<?php require 'includes/footer.php'; ?>
