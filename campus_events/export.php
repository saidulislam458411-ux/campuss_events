<?php
// Organizer: download the attendee list of one event as a CSV file (opens in Excel).
require 'includes/init.php';
require_admin();

$event = find_event((int) input('id', $_GET)) ?? not_found();
$rows = query(
    "SELECT u.name, u.student_id, u.email, u.department, r.status, r.ticket_code, r.registered_at, r.checked_in_at
     FROM registrations r JOIN users u ON u.id = r.user_id
     WHERE r.event_id = ? AND r.status <> 'cancelled' ORDER BY FIELD(r.status, 'confirmed', 'waitlisted'), r.registered_at",
    [$event['id']]
)->fetchAll();

// A cell starting with = + - @ could run as a formula in Excel, so it is made harmless
$safe = fn($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="attendees-event-' . (int) $event['id'] . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // lets Excel read UTF-8 correctly
fputcsv($out, ['Name', 'Student ID', 'Email', 'Department', 'Status', 'Ticket code', 'Registered at', 'Checked in at']);
foreach ($rows as $r) {
    fputcsv($out, array_map($safe, [$r['name'], $r['student_id'], $r['email'], $r['department'], $r['status'],
        $r['status'] === 'confirmed' ? $r['ticket_code'] : '', substr($r['registered_at'], 0, 19), $r['checked_in_at']]));
}
