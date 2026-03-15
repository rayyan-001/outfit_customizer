<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireLogin();

$pdo  = getDB();
$uid  = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$uid]);
$user = $stmt->fetch();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? 'profile';

    if ($action === 'profile') {
        $full_name = clean($_POST['full_name'] ?? '');
        $phone     = clean($_POST['phone']     ?? '');
        $address   = clean($_POST['address']   ?? '');
        $city      = clean($_POST['city']      ?? '');
        $country   = clean($_POST['country']   ?? '');
        if (!$full_name) $errors[] = 'Full name is required.';
        if (empty($errors)) {
            $upd = $pdo->prepare("UPDATE users SET full_name=?,phone=?,address=?,city=?,country=? WHERE id=?");
            $upd->execute([$full_name,$phone,$address,$city,$country,$uid]);
            $_SESSION['user_name'] = $full_name;
            setFlash('success','Profile updated successfully!');
            header('Location: ' . $_SERVER['REQUEST_URI']); exit;
        }
    } elseif ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password']     ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $user['password'])) $errors[] = 'Current password is incorrect.';
        if (strlen($new) < 6) $errors[] = 'New password must be at least 6 characters.';
        if ($new !== $confirm) $errors[] = 'Passwords do not match.';
        if (empty($errors)) {
            $hash = password_hash($new, PASSWORD_BCRYPT, ['cost'=>12]);
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash,$uid]);
            setFlash('success','Password changed successfully!');
            header('Location: ' . $_SERVER['REQUEST_URI']); exit;
        }
    }
}
// Re-fetch after update
$stmt->execute([$uid]);
$user = $stmt->fetch();
$pageTitle = 'My Profile';
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<div class="container py-5" style="max-width:800px">
  <h1 class="section-title mb-1">My Profile</h1>
  <p class="text-muted mb-4">Manage your account information</p>

  <?php if ($errors): ?>
  <div class="alert alert-danger mb-4"><?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?></div>
  <?php endif; ?>

  <!-- Profile Info -->
  <div class="oc-card p-4 mb-4">
    <div class="d-flex align-items-center gap-3 mb-4">
      <div style="width:64px;height:64px;background:var(--accent);border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:'Syne',sans-serif;font-weight:800;font-size:1.6rem">
        <?= strtoupper(substr($user['full_name'],0,1)) ?>
      </div>
      <div>
        <div class="fw-700 fs-5"><?= htmlspecialchars($user['full_name']) ?></div>
        <div class="text-muted small"><?= htmlspecialchars($user['email']) ?> &nbsp;·&nbsp; Member since <?= date('M Y', strtotime($user['created_at'])) ?></div>
      </div>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="profile">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Full Name *</label>
          <input type="text" name="full_name" class="form-control" required value="<?= htmlspecialchars($user['full_name']) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Phone</label>
          <input type="tel" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Address</label>
          <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label">City</label>
          <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($user['city'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Country</label>
          <input type="text" name="country" class="form-control" value="<?= htmlspecialchars($user['country'] ?? '') ?>">
        </div>
      </div>
      <div class="mt-4">
        <button type="submit" class="btn btn-accent px-4">
          <i class="bi bi-check2 me-1"></i>Save Changes
        </button>
      </div>
    </form>
  </div>

  <!-- Change Password -->
  <div class="oc-card p-4">
    <h5 class="fw-700 mb-4"><i class="bi bi-shield-lock me-2 text-accent"></i>Change Password</h5>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
      <input type="hidden" name="action" value="password">
      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Current Password</label>
          <input type="password" name="current_password" class="form-control" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">New Password</label>
          <input type="password" name="new_password" class="form-control" required minlength="6">
        </div>
        <div class="col-md-6">
          <label class="form-label">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" required>
        </div>
      </div>
      <div class="mt-4">
        <button type="submit" class="btn btn-outline-light px-4">
          <i class="bi bi-key me-1"></i>Update Password
        </button>
      </div>
    </form>
  </div>
</div>
<script>const APP_URL = '<?= APP_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
