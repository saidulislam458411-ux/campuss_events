<?php
// Organizer: list of all events with edit, cancel and delete.
require 'includes/init.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) input('id');
    try {
        if (input('action') === 'cancel') {
            cancel_event($id);
            flash('Event cancelled. Registered students have been notified.', 'success');
        } elseif (input('action') === 'delete') {
            delete_event($id);
            flash('Event deleted.', 'success');
        }
    } catch (RuleError $error) {
        flash($error->getMessage(), 'error');
    }
    redirect('manage_events.php');
}

$events = all_events();
$title = 'Manage events';
$page = 'events';
require 'includes/header.php';
?>
<div class="page-head">
  <h1>Manage events</h1>
  <a class="btn" href="event_form.php"><?= icon('plus') ?>New event</a>
</div>

<div class="panel table-wrap">
  <table class="stack">
    <thead><tr><th>Event</th><th>Date</th><th>Seats</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($events as $event): ?>
      <?php $id = (int) $event['id']; $upcoming = is_upcoming($event); ?>
      <tr>
        <td><a href="event.php?id=<?= $id ?>"><b><?= e($event['title']) ?></b></a><br><small class="muted"><?= e($event['category']) ?> · <?= e($event['venue']) ?></small></td>
        <td data-label="Date"><?= e(nice_datetime($event['starts_at'])) ?></td>
        <td data-label="Seats"><?= (int) $event['taken'] ?> / <?= (int) $event['capacity'] ?><?= $event['waiting'] ? '<br><small class="muted">' . (int) $event['waiting'] . ' waiting</small>' : '' ?></td>
        <td data-label="Status">
          <?php if ($event['status'] === 'cancelled'): ?><span class="status closed">Cancelled</span>
          <?php elseif ($upcoming): ?><span class="status open">Upcoming</span>
          <?php else: ?><span class="status past">Finished</span><?php endif; ?>
        </td>
        <td>
          <div class="actions">
            <a class="btn ghost small" href="attendees.php?id=<?= $id ?>">Attendees</a>
            <?php if ($upcoming): ?>
              <a class="btn ghost small" href="event_form.php?id=<?= $id ?>">Edit</a>
              <details class="confirm">
                <summary class="btn danger small">Cancel event</summary>
                <form method="post">
                  <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                  <p>Students will be notified.</p>
                  <button class="btn danger small" name="action" value="cancel">Yes, cancel event</button>
                </form>
              </details>
            <?php endif; ?>
            <details class="confirm">
              <summary class="btn danger small">Delete</summary>
              <form method="post">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
                <p>Only events with no registrations can be deleted.</p>
                <button class="btn danger small" name="action" value="delete">Yes, delete</button>
              </form>
            </details>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$events): ?><tr><td colspan="5" class="muted">No events yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require 'includes/footer.php'; ?>
