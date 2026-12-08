<?php
// Registration rules.
// Every change locks the event row first (SELECT ... FOR UPDATE), so two students
// clicking "Register" at the same moment cannot both get the last seat.

/** A request that breaks a rule. The message is shown to the user. */
class RuleError extends Exception
{
}

function transaction(callable $work)
{
    global $conn;
    $conn->beginTransaction();
    try {
        $result = $work();
        $conn->commit();
        return $result;
    } catch (Throwable $error) {
        $conn->rollBack();
        throw $error;
    }
}

function lock_event(int $eventId): array
{
    $event = query('SELECT * FROM events WHERE id = ? FOR UPDATE', [$eventId])->fetch();
    if (!$event) {
        throw new RuleError('Event not found.');
    }
    return $event;
}

function confirmed_count(int $eventId): int
{
    return (int) query(
        "SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status = 'confirmed'",
        [$eventId]
    )->fetchColumn();
}

function is_open(array $event): bool
{
    return $event['status'] === 'scheduled'
        && now() <= $event['deadline']
        && now() < $event['starts_at'];
}

/** Move waitlisted students into free seats, earliest first, and tell them. */
function promote_waitlist(array $event): void
{
    $free = (int) $event['capacity'] - confirmed_count((int) $event['id']);
    if ($free < 1) {
        return;
    }
    $next = query(
        "SELECT id, user_id FROM registrations WHERE event_id = ? AND status = 'waitlisted'
         ORDER BY registered_at, id LIMIT " . $free,
        [$event['id']]
    )->fetchAll();
    foreach ($next as $row) {
        query("UPDATE registrations SET status = 'confirmed' WHERE id = ?", [$row['id']]);
        notify((int) $row['user_id'], 'Good news! A seat opened up and you are now confirmed for '
            . $event['title'] . '.', 'event.php?id=' . $event['id']);
    }
}

/** Give the student a seat or a waitlist place. Returns the new status. */
function register_for_event(int $userId, int $eventId): string
{
    return transaction(function () use ($userId, $eventId) {
        $event = lock_event($eventId);
        if (!is_open($event)) {
            throw new RuleError('Registration is closed for this event.');
        }
        $old = query(
            'SELECT * FROM registrations WHERE user_id = ? AND event_id = ?',
            [$userId, $eventId]
        )->fetch();
        if ($old && $old['status'] !== 'cancelled') {
            throw new RuleError('You are already registered for this event.');
        }

        // A student cannot be in two places at once
        $clash = query(
            "SELECT e.title FROM registrations r JOIN events e ON e.id = r.event_id
             WHERE r.user_id = ? AND r.status = 'confirmed' AND e.status = 'scheduled'
               AND e.id <> ? AND e.starts_at < ? AND e.ends_at > ? LIMIT 1",
            [$userId, $eventId, $event['ends_at'], $event['starts_at']]
        )->fetchColumn();
        if ($clash) {
            throw new RuleError('This event overlaps with "' . $clash . '", which you have already booked.');
        }

        $status = confirmed_count($eventId) < $event['capacity'] ? 'confirmed' : 'waitlisted';
        $code = strtoupper(bin2hex(random_bytes(4)));
        $time = (new DateTime())->format('Y-m-d H:i:s.u');

        if ($old) {
            query(
                'UPDATE registrations SET status = ?, ticket_code = ?, registered_at = ?, checked_in_at = NULL WHERE id = ?',
                [$status, $code, $time, $old['id']]
            );
        } else {
            query(
                'INSERT INTO registrations (user_id, event_id, status, ticket_code, registered_at)
                 VALUES (?, ?, ?, ?, ?)',
                [$userId, $eventId, $status, $code, $time]
            );
        }
        notify($userId, $status === 'confirmed'
            ? 'Seat confirmed for ' . $event['title'] . '.'
            : 'You are on the waitlist for ' . $event['title'] . '. We will tell you if a seat opens.',
            'event.php?id=' . $eventId);
        return $status;
    });
}

/** Cancel the student's own registration and fill the freed seat. */
function cancel_registration(int $userId, int $registrationId): void
{
    $find = 'SELECT * FROM registrations WHERE id = ? AND user_id = ?';
    $found = query($find, [$registrationId, $userId])->fetch();
    if (!$found) {
        throw new RuleError('Registration not found.');
    }

    transaction(function () use ($find, $found, $userId, $registrationId) {
        $event = lock_event((int) $found['event_id']);
        // Read again now that the event is locked
        $registration = query($find . ' FOR UPDATE', [$registrationId, $userId])->fetch();
        if (!$registration || $registration['status'] === 'cancelled') {
            throw new RuleError('Registration not found.');
        }
        if (now() >= $event['starts_at']) {
            throw new RuleError('This event has already started, so it cannot be cancelled.');
        }
        query("UPDATE registrations SET status = 'cancelled', checked_in_at = NULL WHERE id = ?", [$registrationId]);
        if ($event['status'] === 'scheduled') {
            promote_waitlist($event);
        }
    });
}

/** The organizer marks a confirmed student as present (or undoes it). */
function set_check_in(int $registrationId, bool $present): void
{
    $registration = query(
        "SELECT r.*, e.status AS event_status FROM registrations r JOIN events e ON e.id = r.event_id WHERE r.id = ?",
        [$registrationId]
    )->fetch();
    if (!$registration || $registration['status'] !== 'confirmed' || $registration['event_status'] !== 'scheduled') {
        throw new RuleError('Only students with a confirmed seat can be checked in.');
    }
    query('UPDATE registrations SET checked_in_at = ' . ($present ? 'NOW()' : 'NULL') . ' WHERE id = ?', [$registrationId]);
}

/** Has this student attended the event and is it over, so they may review it? */
function can_review(int $userId, array $event): bool
{
    if ($event['status'] !== 'scheduled' || now() < $event['ends_at']) {
        return false;
    }
    return (bool) query(
        "SELECT 1 FROM registrations WHERE user_id = ? AND event_id = ? AND status = 'confirmed' AND checked_in_at IS NOT NULL",
        [$userId, $event['id']]
    )->fetchColumn();
}

function save_feedback(int $userId, array $event, int $rating, string $comment): void
{
    if (!can_review($userId, $event)) {
        throw new RuleError('Only students who attended this event can review it.');
    }
    if ($rating < 1 || $rating > 5) {
        throw new RuleError('Please choose a rating from 1 to 5.');
    }
    if (mb_strlen($comment) > 500) {
        throw new RuleError('The comment is too long (500 characters at most).');
    }
    query(
        'INSERT INTO feedback (user_id, event_id, rating, comment) VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), created_at = NOW()',
        [$userId, $event['id'], $rating, $comment]
    );
}
