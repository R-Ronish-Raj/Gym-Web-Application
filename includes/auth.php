<?php
/**
 * SP Galaxy Gym - Session & Auth Helper
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/schema.php';
ensureGymSchema();

function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_samesite', 'Strict');
        session_start();
    }
}

function isLoggedIn(): bool {
    startSecureSession();
    if (!isset($_SESSION['admin_id']) || !isset($_SESSION['last_activity'])) {
        return false;
    }
    if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
        session_destroy();
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/auth/login.php');
        exit;
    }
}

function isScannerLoggedIn(): bool {
    startSecureSession();
    if (!isset($_SESSION['scanner_id']) || !isset($_SESSION['scanner_last_activity'])) {
        return false;
    }
    if (time() - $_SESSION['scanner_last_activity'] > SESSION_TIMEOUT) {
        unset($_SESSION['scanner_id'], $_SESSION['scanner_name'], $_SESSION['scanner_last_activity']);
        return false;
    }
    $_SESSION['scanner_last_activity'] = time();
    return true;
}

function requireScannerLogin(): void {
    if (!isScannerLoggedIn()) {
        header('Location: ' . APP_URL . '/scanner/login.php');
        exit;
    }
}

function loginAdmin(string $username, string $password): array {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM admins WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        startSecureSession();
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['last_activity'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        logActivity($admin['id'], 'LOGIN', 'Admin logged in');
        return ['success' => true];
    }
    return ['success' => false, 'error' => 'Invalid username or password'];
}

function loginScanner(string $username, string $password): array {
    $db = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM scanner_users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $scanner = $stmt->fetch();

    if ($scanner && password_verify($password, $scanner['password'])) {
        startSecureSession();
        session_regenerate_id(true);
        $_SESSION['scanner_id'] = $scanner['id'];
        $_SESSION['scanner_name'] = $scanner['full_name'] ?: $scanner['username'];
        $_SESSION['scanner_last_activity'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        return ['success' => true];
    }
    return ['success' => false, 'error' => 'Invalid scanner username or password'];
}

function logoutScanner(): void {
    startSecureSession();
    unset($_SESSION['scanner_id'], $_SESSION['scanner_name'], $_SESSION['scanner_last_activity']);
    header('Location: ' . APP_URL . '/scanner/login.php');
    exit;
}

function logoutAdmin(): void {
    startSecureSession();
    if (isset($_SESSION['admin_id'])) {
        logActivity($_SESSION['admin_id'], 'LOGOUT', 'Admin logged out');
    }
    session_destroy();
    header('Location: ' . APP_URL . '/auth/login.php');
    exit;
}

function logActivity(int $adminId, string $action, string $description): void {
    try {
        $db = Database::getInstance();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt = $db->prepare("INSERT INTO activity_logs (admin_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$adminId, $action, $description, $ip]);
    } catch (Exception $e) {
        // Silent fail for logging
    }
}

function generateCSRFToken(): string {
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
