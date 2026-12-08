<?php
// Small helpers used on many pages.

/** Run a prepared statement. Values are never pasted into the SQL text. */
function query(string $sql, array $values = []): PDOStatement
{
    global $conn;
    $statement = $conn->prepare($sql);
    $statement->execute($values);
    return $statement;
}

/** Make text safe to print inside HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Read one text field from a form ($_POST by default). */
function input(string $name, ?array $source = null): string
{
    $value = ($source ?? $_POST)[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function nice_date(string $value): string
{
    return date('D, d M Y', strtotime($value));
}

function nice_time(string $value): string
{
    return date('h:i A', strtotime($value));
}

function nice_datetime(string $value): string
{
    return nice_date($value) . ', ' . nice_time($value);
}

/** "Wed, 02 Dec 2026 · 02:00 PM – 05:00 PM" */
function when_range(string $start, string $end): string
{
    if (substr($start, 0, 10) === substr($end, 0, 10)) {
        return nice_date($start) . ' · ' . nice_time($start) . ' – ' . nice_time($end);
    }
    return nice_datetime($start) . ' – ' . nice_datetime($end);
}

/** "in 3 days", "in 5 hours", "2 days ago" */
function time_until(string $value): string
{
    $seconds = strtotime($value) - time();
    $future = $seconds >= 0;
    $seconds = abs($seconds);
    if ($seconds < 3600) {
        $text = max(1, intdiv($seconds, 60)) . ' min';
    } elseif ($seconds < 86400) {
        $text = intdiv($seconds, 3600) . ' hours';
    } else {
        $days = intdiv($seconds, 86400);
        $text = $days . ($days === 1 ? ' day' : ' days');
    }
    return $future ? "in $text" : "$text ago";
}

function redirect(string $page): void
{
    header('Location: ' . $page);
    exit;
}

/** Message shown once on the next page. Types: success, info, error. */
function flash(string $message, string $type = 'info'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

/** Hidden field that every POST form needs. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

/** Only allow redirects to known pages inside this site. */
function safe_next(string $page): string
{
    $allowed = '/^(index\.php|events\.php(\?[\w=&%.+-]*)?|my_registrations\.php|profile\.php|notifications\.php|event\.php\?id=\d+)$/D';
    return preg_match($allowed, $page) ? $page : 'index.php';
}

function require_login(string $next = ''): void
{
    global $user;
    if (!$user) {
        flash('Please log in to continue.');
        redirect('login.php' . ($next ? '?next=' . urlencode($next) : ''));
    }
}

function require_admin(): void
{
    global $user;
    require_login();
    if ($user['role'] !== 'admin') {
        error_page(403, 'Organizers only', 'Only the organizer can open this page.');
    }
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php');
    }
}

function start_user_session(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
}

/** A styled error page (403, 404). */
function error_page(int $code, string $heading, string $text): void
{
    global $user;
    http_response_code($code);
    $title = $heading;
    require __DIR__ . '/header.php';
    echo '<div class="empty big"><h1>' . e($heading) . '</h1><p>' . e($text)
        . '</p><a class="btn" href="index.php">Back to home</a></div>';
    require __DIR__ . '/footer.php';
    exit;
}

function not_found(): void
{
    error_page(404, 'Page not found', 'We could not find what you were looking for.');
}

/** Send a message to a student's notification list. */
function notify(int $userId, string $message, ?string $link = null): void
{
    query('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)', [$userId, $message, $link]);
}

function unread_count(int $userId): int
{
    return (int) query('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId])->fetchColumn();
}

function initials(string $name): string
{
    $letters = '';
    foreach (array_slice(preg_split('/\s+/', trim($name)), 0, 2) as $word) {
        $letters .= mb_strtoupper(mb_substr($word, 0, 1));
    }
    return $letters;
}

/** Current page address with some query values replaced (used by filters and pages). */
function url_with(array $changes): string
{
    $params = array_merge($_GET, $changes);
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    return strtok($_SERVER['REQUEST_URI'], '?') . ($params ? '?' . http_build_query($params) : '');
}

/** Small line icons (inline SVG, no image files needed). */
function icon(string $name): string
{
    $paths = [
        'calendar' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/>',
        'pin'      => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>',
        'bell'     => '<path d="M6 17V11a6 6 0 1 1 12 0v6l2 2H4zM10 21h4"/>',
        'ticket'   => '<path d="M3 8a2 2 0 0 0 0 4v0a2 2 0 0 0 0 4v2h18v-2a2 2 0 0 1 0-4v0a2 2 0 0 1 0-4V6H3z"/><path d="M14 6v12" stroke-dasharray="2 2"/>',
        'check'    => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'star'     => '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
        'download' => '<path d="M12 4v11M7 11l5 5 5-5M4 20h16"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
        . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/** Five stars, filled up to $rating. */
function stars($rating): string
{
    $out = '<span class="stars" aria-label="' . e($rating) . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<span class="' . ($i <= round((float) $rating) ? 'on' : '') . '">★</span>';
    }
    return $out . '</span>';
}

/** Only accept a colour that looks like #rrggbb. */
function safe_color(string $color): string
{
    return preg_match('/^#[0-9a-fA-F]{6}$/D', $color) ? $color : '#4f46e5';
}

/** Page buttons for long lists. */
function pagination(int $total, int $perPage, int $page): string
{
    $pages = (int) ceil($total / $perPage);
    if ($pages <= 1) {
        return '';
    }
    $html = '<nav class="pager" aria-label="Pages">';
    if ($page > 1) {
        $html .= '<a href="' . e(url_with(['page' => $page - 1])) . '">← Previous</a>';
    }
    $html .= '<span>Page ' . $page . ' of ' . $pages . '</span>';
    if ($page < $pages) {
        $html .= '<a href="' . e(url_with(['page' => $page + 1])) . '">Next →</a>';
    }
    return $html . '</nav>';
}
