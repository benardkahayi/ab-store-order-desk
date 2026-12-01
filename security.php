<?php
/**
 * security.php: include at the very top of every page, instead of session_start().
 *
 *  - starts the session with safe cookie settings
 *  - CSRF protection: every POST must carry the session's token. The token is added
 *    automatically to every <form method="post"> on the page, and exposed to JavaScript
 *    as window.CSRF_TOKEN. One-click action links add it with csrf_query().
 *  - e(): HTML-escape helper
 *  - login throttling helpers (used by admin_login.php and customer_login.php)
 */

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
}

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** "&csrf=..." to append to a one-click action link. */
function csrf_query(): string {
    return '&csrf=' . urlencode(csrf_token());
}

function csrf_valid(?string $token): bool {
    return is_string($token) && $token !== '' && hash_equals(csrf_token(), $token);
}

function csrf_fail(): void {
    http_response_code(403);
    exit('Security check failed. Please go back, refresh the page and try again.');
}

/** For one-click action links (GET): require the token in the URL. */
function require_csrf_param(): void {
    if (!csrf_valid($_GET['csrf'] ?? $_POST['csrf_token'] ?? null)) csrf_fail();
}

csrf_token(); // create it now, while the session is open

// Every POST request must carry the token.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !defined('CSRF_EXEMPT')) {
    if (!csrf_valid($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) csrf_fail();
}

// Add the token to every POST form, and give it to JavaScript.
ob_start(function (string $html): string {
    // Only touch HTML pages (not JSON, CSV, ...).
    foreach (headers_list() as $h) {
        if (stripos($h, 'Content-Type:') === 0 && stripos($h, 'text/html') === false) return $html;
    }
    $token = csrf_token();
    $field = '<input type="hidden" name="csrf_token" value="' . $token . '">';
    $html = preg_replace(
        '/<form\b[^>]*\bmethod\s*=\s*(["\']?)post\1[^>]*>/i',
        '$0' . $field,
        $html
    );
    $script = '<script>window.CSRF_TOKEN=' . json_encode($token) . ';</script>';
    if (stripos($html, '</head>') !== false) {
        return preg_replace('/<\/head>/i', $script . '</head>', $html, 1);
    }
    // Pages without <head> (e.g. those built on a layout file): add it where HTML ends.
    if (stripos($html, '</body>') !== false) {
        return preg_replace('/<\/body>/i', $script . '</body>', $html, 1);
    }
    return $html;
});

// ── Login throttling ────────────────────────────────────────────────────────
const LOGIN_MAX_FAILURES   = 5;    // failed attempts allowed ...
const LOGIN_WINDOW_MINUTES = 15;   // ... per this many minutes, per IP + account

function client_ip(): string {
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

function ensure_login_attempts_table(PDO $conn): void {
    static $done = false;
    if ($done) return;
    $conn->exec("CREATE TABLE IF NOT EXISTS login_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        scope VARCHAR(20) NOT NULL,
        identifier VARCHAR(100) NOT NULL,
        ip VARCHAR(45) NOT NULL,
        attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_lookup (scope, ip, attempted_at)
    )");
    $done = true;
}

/** True when this IP has too many recent failures for this account or overall. */
function login_blocked(PDO $conn, string $scope, string $identifier): bool {
    ensure_login_attempts_table($conn);
    $stmt = $conn->prepare("SELECT
            SUM(identifier = ?) AS for_account, COUNT(*) AS for_ip
        FROM login_attempts
        WHERE scope = ? AND ip = ? AND attempted_at > (NOW() - INTERVAL " . LOGIN_WINDOW_MINUTES . " MINUTE)");
    $stmt->execute([strtolower($identifier), $scope, client_ip()]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return (int)$row['for_account'] >= LOGIN_MAX_FAILURES || (int)$row['for_ip'] >= LOGIN_MAX_FAILURES * 4;
}

function record_login_failure(PDO $conn, string $scope, string $identifier): void {
    ensure_login_attempts_table($conn);
    $conn->prepare("INSERT INTO login_attempts (scope, identifier, ip) VALUES (?, ?, ?)")
         ->execute([$scope, strtolower(substr($identifier, 0, 100)), client_ip()]);
    // Housekeeping: forget old attempts.
    $conn->exec("DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)");
}

function clear_login_failures(PDO $conn, string $scope, string $identifier): void {
    ensure_login_attempts_table($conn);
    $conn->prepare("DELETE FROM login_attempts WHERE scope = ? AND identifier = ? AND ip = ?")
         ->execute([$scope, strtolower($identifier), client_ip()]);
}
