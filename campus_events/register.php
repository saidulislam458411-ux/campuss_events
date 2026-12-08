<?php
require 'includes/init.php';
require_post();

$eventId = (int) input('event_id');
require_login('event.php?id=' . $eventId);

if ($user['role'] !== 'student') {
    flash('Only students can register for events.', 'error');
    redirect('event.php?id=' . $eventId);
}

try {
    if (register_for_event((int) $user['id'], $eventId) === 'confirmed') {
        flash('Seat confirmed! Your ticket is ready below.', 'success');
    } else {
        flash('The event is full, so you are on the waitlist. We will notify you if a seat opens.');
    }
} catch (RuleError $error) {
    flash($error->getMessage(), 'error');
    redirect('event.php?id=' . $eventId);
}
redirect('my_registrations.php');
