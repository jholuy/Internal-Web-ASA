<?php
require_once __DIR__ . '/../config/database.php';
// Harden session cookie
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Basic security headers (safe defaults)
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
// Prevent caching of authenticated pages (fix back/forward showing stale dashboard)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Session idle timeout (30 minutes)
if (isset($_SESSION['LAST_ACTIVITY']) && (time() - (int)$_SESSION['LAST_ACTIVITY'] > 1800)) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: '. BASE_URL .'/src/auth/login.php');
    exit;
}
$_SESSION['LAST_ACTIVITY'] = time();

// CSRF token
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Cek jika user belum login (tidak ada akun)
if (!isset($_SESSION['user_id'])) {
    if (basename($_SERVER['SCRIPT_NAME']) !== 'login.php') {
        // If this is an AJAX request, return JSON 401 instead of redirecting
        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($isAjax) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        header('Location: ' . BASE_URL . '/src/auth/login.php');
        exit;
    }
} else {
    if (basename($_SERVER['SCRIPT_NAME']) === 'login.php') {
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
}

// Variabel user selalu ada setelah include ini
$user = [
    'id' => $_SESSION['user_id'] ?? null,
    'full_name' => $_SESSION['full_name'] ?? ($_SESSION['username'] ?? 'User'),
    'role' => $_SESSION['role'] ?? '',
    'username' => $_SESSION['username'] ?? '',
];


function require_role(string $role) {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Unauthorized: role ' . $role . ' required']);
        exit;
    }
}


function has_role($roles): bool {
    $cur = $_SESSION['role'] ?? '';
    if (is_array($roles)) return in_array($cur, $roles, true);
    return $cur === $roles;
}

/** Kembalikan token CSRF saat ini */
function csrf_token(): string { return $_SESSION['csrf'] ?? ''; }

/** Validasi token CSRF dari input */
function verify_csrf(?string $token): bool {
    $sess = $_SESSION['csrf'] ?? '';
    return $token !== null && $sess !== '' && hash_equals($sess, $token);
}
?>