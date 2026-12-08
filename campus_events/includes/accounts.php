<?php
// Accounts: sign up, log in, profile and account deletion.

const MAX_FAILED_LOGINS = 5;
const LOCK_MINUTES = 10;

function create_student(string $name, string $studentId, string $email, string $password, string $department): int
{
    global $conn;
    if ($name === '' || mb_strlen($name) > 80
        || !preg_match('/^[A-Za-z0-9-]{4,20}$/D', $studentId)
        || strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || mb_strlen($department) > 60) {
        throw new RuleError('Please fill in your name, a student ID (4-20 letters or digits) and a valid email.');
    }
    if (strlen($password) < 8) {
        throw new RuleError('The password must have at least 8 characters.');
    }
    try {
        query(
            'INSERT INTO users (name, student_id, email, password_hash, department) VALUES (?, ?, ?, ?, ?)',
            [$name, $studentId, $email, password_hash($password, PASSWORD_DEFAULT), $department ?: null]
        );
    } catch (PDOException $error) {
        if ($error->getCode() !== '23000') {   // 23000 = duplicate value
            throw $error;
        }
        throw new RuleError('An account with this student ID or email already exists.');
    }
    return (int) $conn->lastInsertId();
}

/** Check the email and password. Returns the account or throws a RuleError. */
function check_login(string $email, string $password): array
{
    $account = query('SELECT * FROM users WHERE email = ?', [$email])->fetch();
    $wrong = new RuleError('Wrong email or password.');
    if (!$account) {
        throw $wrong;
    }
    if ($account['locked_until'] && $account['locked_until'] > now()) {
        $minutes = max(1, (int) ceil((strtotime($account['locked_until']) - time()) / 60));
        throw new RuleError("Too many wrong attempts. Try again in $minutes minute(s).");
    }
    if (!password_verify($password, $account['password_hash'])) {
        $failed = (int) $account['failed_logins'] + 1;
        if ($failed >= MAX_FAILED_LOGINS) {
            query('UPDATE users SET failed_logins = 0, locked_until = ? WHERE id = ?',
                [date('Y-m-d H:i:s', time() + LOCK_MINUTES * 60), $account['id']]);
        } else {
            query('UPDATE users SET failed_logins = ? WHERE id = ?', [$failed, $account['id']]);
        }
        throw $wrong;
    }
    if ($account['status'] === 'blocked') {
        throw new RuleError('This account has been blocked. Please contact the organizer.');
    }
    query('UPDATE users SET failed_logins = 0, locked_until = NULL WHERE id = ?', [$account['id']]);
    return $account;
}

function update_profile(int $userId, string $name, string $department, string $phone): void
{
    if ($name === '' || mb_strlen($name) > 80 || mb_strlen($department) > 60) {
        throw new RuleError('Please enter your name (80 characters at most).');
    }
    if ($phone !== '' && !preg_match('/^[0-9+ -]{6,20}$/D', $phone)) {
        throw new RuleError('Please enter a valid phone number or leave it empty.');
    }
    query('UPDATE users SET name = ?, department = ?, phone = ? WHERE id = ?',
        [$name, $department ?: null, $phone ?: null, $userId]);
}

function change_password(array $account, string $current, string $new): void
{
    if (!password_verify($current, $account['password_hash'])) {
        throw new RuleError('Your current password is not correct.');
    }
    if (strlen($new) < 8) {
        throw new RuleError('The new password must have at least 8 characters.');
    }
    query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $account['id']]);
}

/** Delete a student's account and personal data. Their seats go to the waitlist first. */
function delete_account(array $account, string $password): void
{
    if ($account['role'] !== 'student') {
        throw new RuleError('The organizer account cannot be deleted here.');
    }
    if (!password_verify($password, $account['password_hash'])) {
        throw new RuleError('Your password is not correct.');
    }
    $open = query(
        "SELECT r.id FROM registrations r JOIN events e ON e.id = r.event_id
         WHERE r.user_id = ? AND r.status <> 'cancelled' AND e.starts_at > ?",
        [$account['id'], now()]
    )->fetchAll();
    foreach ($open as $row) {
        cancel_registration((int) $account['id'], (int) $row['id']);   // frees the seat for the waitlist
    }
    query('DELETE FROM users WHERE id = ?', [$account['id']]);         // cascades to registrations, reviews, notifications
}
