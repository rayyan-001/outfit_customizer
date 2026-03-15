<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

if (isAdminLoggedIn()) { header('Location: ' . APP_URL . '/admin/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $login    = clean($_POST['login']    ?? '');
    $password = $_POST['password']       ?? '';
    if ($login && $password) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE email=? OR username=?");
        $stmt->execute([$login,$login]);
        $admin = $stmt->fetch();
        if ($admin && password_verify($password, $admin['password'])) {
            loginAdmin($admin);
            header('Location: ' . APP_URL . '/admin/dashboard.php'); exit;
        }
    }
    $error = 'Invalid admin credentials.';
}

// Start session for CSRF
if (session_status() === PHP_SESSION_NONE) session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> – Admin Login</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;700;800&family=DM+Sans:wght@400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body style="background:radial-gradient(ellipse at 30% 50%,rgba(255,92,53,.06) 0%,transparent 70%)">
<div class="auth-page">
  <div class="container py-5">
    <div class="auth-card fade-up">
      <div class="text-center mb-4">
        <div style="width:56px;height:56px;background:rgba(255,92,53,.15);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto .75rem;font-size:1.5rem;color:var(--accent)">
          <i class="bi bi-shield-lock"></i>
        </div>
        <h2 class="auth-title">Admin Panel</h2>
        <p class="text-muted small"><?= APP_NAME ?> Administration</p>
      </div>
      <?php if ($error): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="mb-3">
          <label class="form-label">Email or Username</label>
          <input type="text" name="login" class="form-control" required autofocus placeholder="admin@outfitcustomizer.com">
        </div>
        <div class="mb-4">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required placeholder="Admin password">
        </div>
        <button type="submit" class="btn btn-accent w-100 py-2">
          <i class="bi bi-shield-check me-2"></i>Admin Login
        </button>
      </form>
      <div class="text-center mt-4">
        <a href="<?= APP_URL ?>/login.php" class="text-muted small"><i class="bi bi-arrow-left me-1"></i>Back to User Login</a>
      </div>
      <hr class="divider mt-4">
      <p class="text-center text-muted" style="font-size:.75rem">
        Default: <code>admin@outfitcustomizer.com</code> / <code>password</code>
      </p>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
