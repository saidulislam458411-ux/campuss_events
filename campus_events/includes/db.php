<?php
// Database connection (default XAMPP settings).
$host     = 'localhost';
$dbname   = 'campus_events';   // same name as campus_events.sql
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Cannot connect to the database "' . $dbname . '". Start MySQL in XAMPP, import campus_events.sql, '
        . 'and check the settings in includes/db.php.');
}
