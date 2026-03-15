<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

if (isLoggedIn()) { header('Location: ' . APP_URL . '/user/dashboard.php'); exit; }

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $old = [
        'username'  => clean($_POST['username'] ?? ''),
        'email'     => clean($_POST['email'] ?? ''),
        'full_name' => clean($_POST['full_name'] ?? ''),
    ];
    $password  = $_POST['password']  ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (strlen($old['username']) < 3)   $errors[] = 'Username must be at least 3 characters.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if (strlen($old['full_name']) < 2)  $errors[] = 'Full name is required.';
    if (strlen($password) < 6)          $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $password2)       $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email=? OR username=?");
        $stmt->execute([$old['email'], $old['username']]);
        if ($stmt->fetch()) {
            $errors[] = 'Username or email already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $ins  = $pdo->prepare("INSERT INTO users (username,email,password,full_name) VALUES (?,?,?,?)");
            $ins->execute([$old['username'], $old['email'], $hash, $old['full_name']]);
            setFlash('success', 'Account created! Please login.');
            header('Location: ' . APP_URL . '/login.php');
            exit;
        }
    }
}
$pageTitle = 'Create Account';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="auth-page">
  <div class="container py-5">
    <div class="auth-card fade-up">
      <div class="text-center mb-4">
        <span class="text-accent fw-700" style="font-size:2rem"><i class="bi bi-scissors"></i></span>
        <h2 class="auth-title mt-2">Create Account</h2>
        <p class="text-muted small">Join <?= APP_NAME ?> and start designing</p>
      </div>

      <?php if ($errors): ?>
      <div class="alert alert-danger mb-3">
        <?php foreach ($errors as $e): ?>
          <div class="d-flex align-items-center gap-2"><i class="bi bi-exclamation-circle"></i><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($old['full_name'] ?? '') ?>" required placeholder="John Doe">
        </div>
        <div class="mb-3">
          <label class="form-label">Username</label>
          <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($old['username'] ?? '') ?>" required placeholder="johndoe" minlength="3">
        </div>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($old['email'] ?? '') ?>" required placeholder="john@example.com">
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required placeholder="Min. 6 characters" minlength="6">
        </div>
        <div class="mb-4">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="password2" class="form-control" required placeholder="Repeat password">
        </div>
        <button type="submit" class="btn btn-accent w-100 py-2">
          <i class="bi bi-person-check me-2"></i>Create Account
        </button>
      </form>

      <p class="text-center text-muted small mt-4 mb-0">
        Already have an account? <a href="<?= APP_URL ?>/login.php" class="text-accent">Login here</a>
      </p>
    </div>
  </div>
</div>

<script>const APP_URL = '<?= APP_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
