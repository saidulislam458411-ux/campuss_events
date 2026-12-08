<?php
// Download an event as an .ics file for Google Calendar, Outlook or phone calendars.
require 'includes/init.php';

$event = find_event((int) input('id', $_GET)) ?? not_found();

$utc = function (string $local): string {
    return (new DateTime($local, new DateTimeZone('Asia/Dhaka')))->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z');
};
$text = function (string $value): string {
    return str_replace(["\\", ';', ',', "\r", "\n"], ["\\\\", '\;', '\,', '', '\n'], $value);
};

$lines = [
    'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Campus Events//EN', 'BEGIN:VEVENT',
    'UID:event-' . $event['id'] . '@campus-events',
    'DTSTAMP:' . gmdate('Ymd\THis\Z'),
    'DTSTART:' . $utc($event['starts_at']),
    'DTEND:' . $utc($event['ends_at']),
    'SUMMARY:' . $text($event['title']),
    'LOCATION:' . $text($event['venue']),
    'DESCRIPTION:' . $text($event['description'] . ' Organizer: ' . $event['organizer']),
    'END:VEVENT', 'END:VCALENDAR',
];

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="event-' . (int) $event['id'] . '.ics"');
echo implode("\r\n", $lines) . "\r\n";
