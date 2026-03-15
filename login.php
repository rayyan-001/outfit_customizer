<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

if (isLoggedIn()) { header('Location: ' . APP_URL . '/user/dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $login    = clean($_POST['login']    ?? '');
    $password = $_POST['password']       ?? '';
    if ($login && $password) {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE (email=? OR username=?) AND status='active'");
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            loginUser($user);
            setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
            $redir = $_SESSION['intended_url'] ?? APP_URL . '/user/dashboard.php';
            unset($_SESSION['intended_url']);
            header('Location: ' . $redir); exit;
        }
    }
    $error = 'Invalid credentials. Please try again.';
}
$pageTitle = 'Login';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="auth-page">
  <div class="container py-5">
    <div class="auth-card fade-up">
      <div class="text-center mb-4">
        <span class="text-accent fw-700" style="font-size:2rem"><i class="bi bi-scissors"></i></span>
        <h2 class="auth-title mt-2">Welcome Back</h2>
        <p class="text-muted small">Login to your <?= APP_NAME ?> account</p>
      </div>

      <?php if ($error): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="mb-3">
          <label class="form-label">Email or Username</label>
          <input type="text" name="login" class="form-control" required placeholder="Enter email or username" autofocus>
        </div>
        <div class="mb-4">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required placeholder="Your password">
        </div>
        <button type="submit" class="btn btn-accent w-100 py-2">
          <i class="bi bi-box-arrow-in-right me-2"></i>Login
        </button>
      </form>

      <p class="text-center text-muted small mt-4 mb-0">
        Don't have an account? <a href="<?= APP_URL ?>/register.php" class="text-accent">Sign up free</a>
      </p>
      <hr class="divider mt-4">
      <p class="text-center text-muted small mb-0">
        <a href="<?= APP_URL ?>/admin/login.php" class="text-muted"><i class="bi bi-shield me-1"></i>Admin Panel</a>
      </p>
    </div>
  </div>
</div>

<script>const APP_URL = '<?= APP_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
