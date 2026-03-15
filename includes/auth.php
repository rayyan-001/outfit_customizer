<?php
// ============================================================
// includes/auth.php - Authentication & Session Helpers
// ============================================================
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => false,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ---- User Auth ----
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin(string $redirect = '/login.php'): void {
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = 'Please login to continue.';
        header('Location: ' . APP_URL . $redirect);
        exit;
    }
}

function loginUser(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['username']  = $user['username'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email']= $user['email'];
}

function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ---- Admin Auth ----
function isAdminLoggedIn(): bool {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

function requireAdmin(): void {
    if (!isAdminLoggedIn()) {
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
}

function loginAdmin(array $admin): void {
    session_regenerate_id(true);
    $_SESSION['admin_id']   = $admin['id'];
    $_SESSION['admin_name'] = $admin['full_name'];
    $_SESSION['admin_email']= $admin['email'];
}

function logoutAdmin(): void {
    unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_email']);
}

// ---- Flash Messages ----
function setFlash(string $type, string $msg): void {
    $_SESSION['flash_' . $type] = $msg;
}

function getFlash(string $type): ?string {
    if (isset($_SESSION['flash_' . $type])) {
        $msg = $_SESSION['flash_' . $type];
        unset($_SESSION['flash_' . $type]);
        return $msg;
    }
    return null;
}

// ---- CSRF ----
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('CSRF token mismatch.');
    }
}

// ---- Input Sanitization ----
function clean(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

// ---- File Upload ----
function handleUpload(array $file, string $dir, string $type = 'logo'): array {
    $result = ['success' => false, 'path' => '', 'error' => ''];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $result['error'] = 'Upload error code: ' . $file['error'];
        return $result;
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        $result['error'] = 'File too large. Max 5MB.';
        return $result;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, ALLOWED_TYPES)) {
        $result['error'] = 'Invalid file type. Only JPG, PNG, GIF, WEBP allowed.';
        return $result;
    }
    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $newName  = $type . '_' . uniqid() . '_' . time() . '.' . $ext;
    $destPath = rtrim($dir, '/') . '/' . $newName;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    if (move_uploaded_file($file['tmp_name'], $destPath)) {
        $result['success'] = true;
        $result['path']    = $newName;
    } else {
        $result['error'] = 'Failed to move uploaded file.';
    }
    return $result;
}

// ---- Cart Count ----
function getCartCount(): int {
    if (!isLoggedIn()) return 0;
    require_once __DIR__ . '/db.php';
    $pdo  = getDB();
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM cart WHERE user_id=?");
    $stmt->execute([$_SESSION['user_id']]);
    return (int)$stmt->fetchColumn();
}

// ---- Order Number Generator ----
function generateOrderNumber(): string {
    return 'OC-' . strtoupper(substr(uniqid(), -6)) . '-' . date('Ymd');
}
