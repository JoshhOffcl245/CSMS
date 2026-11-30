<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e): void {
    log_error('Uncaught exception', $e);
    show_error_page('An unexpected error occurred. Please try again later.');
});

if (FORCE_HTTPS && !IS_HTTPS && PHP_SAPI !== 'cli') {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
    exit;
}
if (IS_HTTPS) {
    header('Strict-Transport-Security: max-age=31536000');
}
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: geolocation=(), microphone=()');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['path' => COOKIE_PATH, 'httponly' => true, 'secure' => IS_HTTPS, 'samesite' => 'Lax']);
    session_start();
}

if (isset($_SESSION['user'])) {
    $idle = time() - ($_SESSION['last_seen'] ?? time());
    if ($idle > SESSION_IDLE_SECONDS) {
        logout_user();
        session_start();
        flash('error', 'You were logged out after 30 minutes of inactivity.');
    } else {
        $_SESSION['last_seen'] = time();
    }
}

function cookie_options(int $expires): array
{
    return ['expires' => $expires, 'path' => COOKIE_PATH, 'httponly' => true, 'secure' => IS_HTTPS, 'samesite' => 'Lax'];
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['flash'] ??= ['type' => 'error', 'message' => 'Please log in to continue.'];
        redirect('pages/login.php');
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([current_user()['id']]);
    $fresh = $stmt->fetch();
    if (!$fresh || !$fresh['is_active']) {
        log_activity('Session ended: account removed or disabled');
        logout_user();
        session_start();
        flash('error', 'Your account is no longer active. Contact the administrator.');
        redirect('pages/login.php');
    }
    $_SESSION['user']['role'] = $fresh['role'];
    $_SESSION['user']['full_name'] = $fresh['full_name'];
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        log_activity('Blocked from admin page ' . ($_SERVER['REQUEST_URI'] ?? ''));
        flash('error', 'Access denied. That page is for administrators only.');
        redirect('pages/dashboard.php');
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['last_seen'] = time();
    $_SESSION['user'] = [
        'id'            => (int) $user['id'],
        'username'      => $user['username'],
        'full_name'     => $user['full_name'],
        'role'          => $user['role'],
        'profile_photo' => $user['profile_photo'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    setcookie(session_name(), '', cookie_options(time() - 3600));
    session_destroy();
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '-'), 0, 45);
}

function login_lock_minutes(string $username): int
{
    $stmt = db()->prepare('SELECT COUNT(*) AS tries, MAX(attempted_at) AS last_try FROM login_attempts
                           WHERE (username = ? OR ip_address = ?) AND attempted_at > NOW() - INTERVAL ? MINUTE');
    $stmt->execute([$username, client_ip(), LOGIN_LOCK_MINUTES]);
    $row = $stmt->fetch();
    if ((int) $row['tries'] < LOGIN_MAX_ATTEMPTS) {
        return 0;
    }
    $unlockAt = strtotime($row['last_try']) + LOGIN_LOCK_MINUTES * 60;
    return max(1, (int) ceil(($unlockAt - time()) / 60));
}

function record_failed_login(string $username): void
{
    db()->prepare('INSERT INTO login_attempts (username, ip_address) VALUES (?, ?)')->execute([$username, client_ip()]);
}

function clear_failed_logins(string $username): void
{
    db()->prepare('DELETE FROM login_attempts WHERE username = ? OR ip_address = ? OR attempted_at < NOW() - INTERVAL 1 DAY')
        ->execute([$username, client_ip()]);
}

function can_work_on(array $ticket): bool
{
    if (is_admin()) {
        return true;
    }
    $assigned = (int) ($ticket['technician_id'] ?? 0) === current_user()['id'];
    return $assigned && !in_array($ticket['status'], ['released', 'cancelled'], true);
}
