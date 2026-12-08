<?php
// One event card. Expects $event. Optional $mine (the student's registration status for it).
$left = seats_left($event);
$full = $left === 0;
$closed = !is_open($event);
?>
<article class="event-card" style="--cat: <?= e(safe_color($event['color'])) ?>">
  <div class="card-top">
    <span class="date-box"><b><?= e(date('d', strtotime($event['starts_at']))) ?></b><small><?= e(date('M', strtotime($event['starts_at']))) ?></small></span>
    <span class="chip"><?= e($event['category']) ?></span>
  </div>
  <h3><a href="event.php?id=<?= (int) $event['id'] ?>"><?= e($event['title']) ?></a></h3>
  <ul class="meta">
    <li><?= icon('clock') ?><?= e(nice_date($event['starts_at'])) ?> · <?= e(nice_time($event['starts_at'])) ?></li>
    <li><?= icon('pin') ?><?= e($event['venue']) ?></li>
  </ul>
  <div class="seats">
    <div class="meter"><span style="width: <?= fill_percent($event) ?>%"></span></div>
    <p><?= $full ? 'Full' . ($event['waiting'] ? ' · ' . (int) $event['waiting'] . ' waiting' : '') : $left . ' of ' . (int) $event['capacity'] . ' seats left' ?></p>
  </div>
  <div class="card-foot">
    <?php if (!empty($mine)): ?>
      <span class="status <?= e($mine) ?>"><?= e(ucfirst($mine)) ?></span>
    <?php elseif ($event['starts_at'] <= now()): ?>
      <span class="status past"><?= $event['rating'] ? stars($event['rating']) . ' ' . e($event['rating']) : 'Finished' ?></span>
    <?php elseif ($closed): ?>
      <span class="status closed">Registration closed</span>
    <?php elseif ($full): ?>
      <span class="status waitlisted">Waitlist open</span>
    <?php else: ?>
      <span class="status open">Open</span>
    <?php endif; ?>
    <a class="more" href="event.php?id=<?= (int) $event['id'] ?>">Details →</a>
  </div>
</article>
