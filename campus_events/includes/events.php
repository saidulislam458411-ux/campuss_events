<?php
// Reading and managing events and categories (create, read, update, cancel, delete).

const PER_PAGE = 9;
const PALETTE = ['#2563eb', '#0d9488', '#7c3aed', '#db2777', '#ea580c', '#ca8a04', '#16a34a', '#475569'];

// Every event row also carries its category, seats taken, waitlist size and rating
const EVENT_SELECT = "SELECT e.*, c.name AS category, c.color,
    (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'confirmed') AS taken,
    (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'waitlisted') AS waiting,
    (SELECT ROUND(AVG(f.rating), 1) FROM feedback f WHERE f.event_id = e.id) AS rating,
    (SELECT COUNT(*) FROM feedback f WHERE f.event_id = e.id) AS rating_count
    FROM events e JOIN categories c ON c.id = e.category_id";

function categories(): array
{
    return query('SELECT * FROM categories ORDER BY name')->fetchAll();
}

/**
 * Search the event list. Filters: q, category, when (upcoming|past), sort (date|seats), open, page.
 * Returns [rows, total].
 */
function list_events(array $filter, int $perPage = PER_PAGE): array
{
    $past = ($filter['when'] ?? 'upcoming') === 'past';
    $where = $past ? "e.starts_at <= ? AND e.status = 'scheduled'" : "e.starts_at > ? AND e.status = 'scheduled'";
    $values = [now()];

    if (($filter['q'] ?? '') !== '') {
        $like = '%' . addcslashes($filter['q'], '%_\\') . '%';
        $where .= ' AND (e.title LIKE ? OR e.venue LIKE ? OR e.organizer LIKE ?)';
        array_push($values, $like, $like, $like);
    }
    if ((int) ($filter['category'] ?? 0) > 0) {
        $where .= ' AND e.category_id = ?';
        $values[] = (int) $filter['category'];
    }
    if (!empty($filter['open'])) {
        $where .= " AND e.deadline >= ? AND (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'confirmed') < e.capacity";
        $values[] = now();
    }

    $total = (int) query("SELECT COUNT(*) FROM events e WHERE $where", $values)->fetchColumn();

    $order = $past ? 'e.starts_at DESC' : 'e.starts_at ASC';
    if (($filter['sort'] ?? '') === 'seats' && !$past) {
        $order = '(e.capacity - taken) DESC, e.starts_at ASC';
    }
    $page = max(1, (int) ($filter['page'] ?? 1));
    $rows = query(
        EVENT_SELECT . " WHERE $where ORDER BY $order LIMIT " . (int) $perPage . ' OFFSET ' . (($page - 1) * (int) $perPage),
        $values
    )->fetchAll();
    return [$rows, $total];
}

function all_events(): array
{
    return query(EVENT_SELECT . ' ORDER BY e.starts_at DESC')->fetchAll();
}

function find_event(int $id): ?array
{
    return query(EVENT_SELECT . ' WHERE e.id = ?', [$id])->fetch() ?: null;
}

function is_upcoming(array $event): bool
{
    return $event['status'] === 'scheduled' && now() < $event['starts_at'];
}

function seats_left(array $event): int
{
    return max(0, (int) $event['capacity'] - (int) $event['taken']);
}

function fill_percent(array $event): int
{
    return (int) min(100, round(100 * $event['taken'] / max(1, $event['capacity'])));
}

/** Check the organizer's form and return clean values in database order. */
function validate_event(array $form): array
{
    $limits = ['title' => 100, 'description' => 1000, 'category_id' => 6, 'venue' => 100,
               'organizer' => 100, 'starts_at' => 16, 'ends_at' => 16, 'deadline' => 16, 'capacity' => 6];
    $data = [];
    foreach ($limits as $field => $limit) {
        $data[$field] = input($field, $form);
        if ($data[$field] === '') {
            throw new RuleError('Please fill in every field.');
        }
        if (mb_strlen($data[$field]) > $limit) {
            throw new RuleError('One of the fields is too long.');
        }
    }
    if (!ctype_digit($data['category_id'])
        || !query('SELECT 1 FROM categories WHERE id = ?', [$data['category_id']])->fetchColumn()) {
        throw new RuleError('Please choose a category from the list.');
    }
    if (!ctype_digit($data['capacity']) || $data['capacity'] < 1 || $data['capacity'] > 100000) {
        throw new RuleError('Seats must be a number between 1 and 100000.');
    }
    foreach (['starts_at', 'ends_at', 'deadline'] as $field) {
        // Format sent by <input type="datetime-local">
        $date = DateTime::createFromFormat('Y-m-d\TH:i', $data[$field]);
        if (!$date || $date->format('Y-m-d\TH:i') !== $data[$field]) {
            throw new RuleError('Please enter a valid date and time.');
        }
        $data[$field] = $date->format('Y-m-d H:i:00');
    }
    if ($data['starts_at'] <= now()) {
        throw new RuleError('The event must start in the future.');
    }
    if ($data['ends_at'] <= $data['starts_at']) {
        throw new RuleError('The event must end after it starts.');
    }
    if ($data['deadline'] > $data['starts_at']) {
        throw new RuleError('The registration deadline cannot be after the event starts.');
    }
    // Order matches the INSERT / UPDATE statements below
    return [$data['title'], $data['description'], $data['category_id'], $data['venue'], $data['organizer'],
            $data['starts_at'], $data['ends_at'], $data['deadline'], $data['capacity']];
}

function create_event(array $form): void
{
    query(
        'INSERT INTO events (title, description, category_id, venue, organizer, starts_at, ends_at, deadline, capacity)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        validate_event($form)
    );
}

function update_event(int $id, array $form): void
{
    $values = validate_event($form);
    $capacity = (int) $values[8];

    transaction(function () use ($id, $values, $capacity) {
        $old = lock_event($id);
        if (!is_upcoming($old)) {
            throw new RuleError('Past or cancelled events cannot be edited.');
        }
        $confirmed = confirmed_count($id);
        if ($capacity < $confirmed) {
            throw new RuleError("$confirmed seats are already confirmed. Seats cannot be fewer.");
        }
        query(
            'UPDATE events SET title = ?, description = ?, category_id = ?, venue = ?, organizer = ?,
             starts_at = ?, ends_at = ?, deadline = ?, capacity = ? WHERE id = ?',
            array_merge($values, [$id])
        );
        $event = lock_event($id);
        // Tell registered students when the time or place changes
        if ($old['starts_at'] !== $event['starts_at'] || $old['ends_at'] !== $event['ends_at'] || $old['venue'] !== $event['venue']) {
            $message = $event['title'] . ' has been updated. New time: ' . nice_datetime($event['starts_at'])
                . ', venue: ' . $event['venue'] . '.';
            foreach (query("SELECT user_id FROM registrations WHERE event_id = ? AND status <> 'cancelled'", [$id])->fetchAll() as $row) {
                notify((int) $row['user_id'], $message, 'event.php?id=' . $id);
            }
        }
        promote_waitlist($event);
    });
}

/** Keep the record, so students can see that the event was called off. */
function cancel_event(int $id): void
{
    transaction(function () use ($id) {
        $event = lock_event($id);
        if (!is_upcoming($event)) {
            throw new RuleError('Only an upcoming event can be cancelled.');
        }
        query("UPDATE events SET status = 'cancelled' WHERE id = ?", [$id]);
        foreach (query("SELECT user_id FROM registrations WHERE event_id = ? AND status <> 'cancelled'", [$id])->fetchAll() as $row) {
            notify((int) $row['user_id'], $event['title'] . ' has been cancelled by the organizer.', 'event.php?id=' . $id);
        }
    });
}

/** Only events that nobody ever registered for can be removed completely. */
function delete_event(int $id): void
{
    transaction(function () use ($id) {
        lock_event($id);
        if (query('SELECT COUNT(*) FROM registrations WHERE event_id = ?', [$id])->fetchColumn()) {
            throw new RuleError('Students have registered for this event. Cancel it instead.');
        }
        query('DELETE FROM events WHERE id = ?', [$id]);
    });
}

// ---------- Categories ----------

function save_category(int $id, string $name, string $color): void
{
    if ($name === '' || mb_strlen($name) > 40) {
        throw new RuleError('Please enter a category name (40 characters at most).');
    }
    if (!in_array($color, PALETTE, true)) {
        throw new RuleError('Please choose a colour from the list.');
    }
    try {
        if ($id) {
            query('UPDATE categories SET name = ?, color = ? WHERE id = ?', [$name, $color, $id]);
        } else {
            query('INSERT INTO categories (name, color) VALUES (?, ?)', [$name, $color]);
        }
    } catch (PDOException $error) {
        if ($error->getCode() !== '23000') {
            throw $error;
        }
        throw new RuleError('A category with this name already exists.');
    }
}

function delete_category(int $id): void
{
    if (query('SELECT COUNT(*) FROM events WHERE category_id = ?', [$id])->fetchColumn()) {
        throw new RuleError('Events still use this category, so it cannot be deleted.');
    }
    query('DELETE FROM categories WHERE id = ?', [$id]);
}
