<?php
// One form for both "New event" and "Edit event".
require 'includes/init.php';
require_admin();

$id = (int) input('id', $_GET);
$event = null;
if ($id) {
    $event = find_event($id) ?? not_found();
    if (!is_upcoming($event)) {
        flash('Past or cancelled events cannot be edited.', 'error');
        redirect('manage_events.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if ($id) {
            update_event($id, $_POST);
            flash('Event updated.', 'success');
        } else {
            create_event($_POST);
            flash('Event published.', 'success');
        }
        redirect('manage_events.php');
    } catch (RuleError $error) {
        flash($error->getMessage(), 'error');
    }
    $form = $_POST;   // keep what the organizer typed
} else {
    $form = $event ?? ['organizer' => 'Student Affairs'];
    foreach (['starts_at', 'ends_at', 'deadline'] as $field) {
        if (isset($form[$field])) {
            $form[$field] = date('Y-m-d\TH:i', strtotime($form[$field]));
        }
    }
}

/** Current value of a form field, ready to print. */
function old(string $field): string
{
    global $form;
    return e(is_scalar($form[$field] ?? null) ? $form[$field] : '');
}

$title = $id ? 'Edit event' : 'New event';
$page = 'events';
require 'includes/header.php';
?>
<p class="crumbs"><a href="manage_events.php">Manage events</a> › <?= e($title) ?></p>
<form class="panel form wide-form" method="post">
  <h1><?= e($title) ?></h1>
  <?= csrf_field() ?>
  <label>Title <input name="title" required maxlength="100" value="<?= old('title') ?>"></label>
  <label>Description <textarea name="description" required maxlength="1000" rows="4"><?= old('description') ?></textarea></label>
  <div class="two">
    <label>Category
      <select name="category_id" required>
        <?php foreach (categories() as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= old('category_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Seats <input type="number" name="capacity" required min="1" max="100000" value="<?= old('capacity') ?>"></label>
  </div>
  <div class="two">
    <label>Venue <input name="venue" required maxlength="100" value="<?= old('venue') ?>"></label>
    <label>Organizer <input name="organizer" required maxlength="100" value="<?= old('organizer') ?>"></label>
  </div>
  <div class="three">
    <label>Starts at <input type="datetime-local" name="starts_at" required value="<?= old('starts_at') ?>"></label>
    <label>Ends at <input type="datetime-local" name="ends_at" required value="<?= old('ends_at') ?>"></label>
    <label>Register by <input type="datetime-local" name="deadline" required value="<?= old('deadline') ?>"></label>
  </div>
  <?php if ($id): ?><p class="fine">If you change the time or venue, registered students are notified automatically. Adding seats moves waitlisted students up.</p><?php endif; ?>
  <div class="actions"><button class="btn">Save event</button><a class="btn ghost" href="manage_events.php">Cancel</a></div>
</form>
<?php require 'includes/footer.php'; ?>
