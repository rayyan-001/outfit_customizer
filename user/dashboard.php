<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireLogin();

$pdo = getDB();
$uid = $_SESSION['user_id'];

$ordersStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id=?");
$ordersStmt->execute([$uid]);
$totalOrders = (int)$ordersStmt->fetchColumn();

$spendStmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE user_id=?");
$spendStmt->execute([$uid]);
$totalSpend = (float)$spendStmt->fetchColumn();

$custStmt = $pdo->prepare("SELECT COUNT(*) FROM customizations WHERE user_id=?");
$custStmt->execute([$uid]);
$totalCust = (int)$custStmt->fetchColumn();

// Recent orders
$recent = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
$recent->execute([$uid]);
$recentOrders = $recent->fetchAll();

$pageTitle = 'My Dashboard';
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container py-5">
  <div class="row align-items-center mb-5">
    <div class="col">
      <h1 class="section-title mb-1">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>!</h1>
      <p class="text-muted mb-0">Here's a summary of your activity</p>
    </div>
    <div class="col-auto">
      <a href="<?= APP_URL ?>/user/customize.php" class="btn btn-accent">
        <i class="bi bi-palette me-2"></i>Create New Design
      </a>
    </div>
  </div>

  <!-- Stats -->
  <div class="row gy-3 mb-5">
    <?php $stats = [
      ['icon'=>'bi-box-seam','color'=>'#FF5C35','label'=>'Total Orders','value'=>$totalOrders],
      ['icon'=>'bi-currency-dollar','color'=>'#2ECC71','label'=>'Total Spent','value'=>'$'.number_format($totalSpend,2)],
      ['icon'=>'bi-palette','color'=>'#3498DB','label'=>'Designs Created','value'=>$totalCust],
      ['icon'=>'bi-bag','color'=>'#9B59B6','label'=>'Cart Items','value'=>getCartCount()],
    ]; foreach ($stats as $s): ?>
    <div class="col-6 col-md-3">
      <div class="stat-card">
        <div class="stat-icon" style="background:<?= $s['color'] ?>22;color:<?= $s['color'] ?>">
          <i class="bi <?= $s['icon'] ?>"></i>
        </div>
        <div>
          <div class="stat-label"><?= $s['label'] ?></div>
          <div class="stat-value"><?= $s['value'] ?></div>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="row gy-4">
    <!-- Recent Orders -->
    <div class="col-lg-8">
      <div class="oc-card p-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
          <h5 class="fw-700 mb-0">Recent Orders</h5>
          <a href="<?= APP_URL ?>/user/orders.php" class="btn btn-outline-light btn-sm">View All</a>
        </div>
        <?php if (empty($recentOrders)): ?>
          <p class="text-muted text-center py-4">No orders yet. <a href="<?= APP_URL ?>/product.php" class="text-accent">Start shopping!</a></p>
        <?php else: ?>
        <div class="table-responsive">
          <table class="oc-table">
            <thead><tr>
              <th>Order #</th><th>Date</th><th>Total</th><th>Status</th>
            </tr></thead>
            <tbody>
            <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td><a href="<?= APP_URL ?>/user/orders.php?id=<?= $o['id'] ?>" class="text-accent"><?= htmlspecialchars($o['order_number']) ?></a></td>
              <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
              <td class="text-accent fw-600">$<?= number_format($o['total_amount'],2) ?></td>
              <td><span class="badge-status <?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Quick Links -->
    <div class="col-lg-4">
      <div class="oc-card p-4">
        <h5 class="fw-700 mb-3">Quick Actions</h5>
        <div class="d-flex flex-column gap-2">
          <?php $links = [
            [APP_URL.'/product.php','bi-grid','Browse Products'],
            [APP_URL.'/user/customize.php','bi-palette','Design Studio'],
            [APP_URL.'/cart.php','bi-bag','View Cart'],
            [APP_URL.'/user/orders.php','bi-box-seam','My Orders'],
            [APP_URL.'/user/profile.php','bi-person','Edit Profile'],
          ]; foreach ($links as [$url,$icon,$label]): ?>
          <a href="<?= $url ?>" class="d-flex align-items-center gap-3 p-3 rounded-xl text-decoration-none"
             style="background:var(--surface2);color:var(--text-light);border:1px solid var(--border);transition:border-color .2s"
             onmouseover="this.style.borderColor='var(--accent)'" onmouseout="this.style.borderColor='var(--border)'">
            <i class="bi <?= $icon ?> text-accent"></i><?= $label ?>
            <i class="bi bi-chevron-right ms-auto text-muted small"></i>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>const APP_URL = '<?= APP_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
