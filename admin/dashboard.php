<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireAdmin();

$pdo = getDB();
$stats = [
    'users'       => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'products'    => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn(),
    'orders'      => (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'revenue'     => (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE order_status NOT IN ('cancelled')")->fetchColumn(),
    'pending'     => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE order_status='pending'")->fetchColumn(),
    'customizations' => (int)$pdo->query("SELECT COUNT(*) FROM customizations")->fetchColumn(),
];

$recentOrders = $pdo->query("
    SELECT o.*, u.full_name, u.email
    FROM orders o JOIN users u ON o.user_id=u.id
    ORDER BY o.created_at DESC LIMIT 8
")->fetchAll();

$topProducts = $pdo->query("
    SELECT p.name, SUM(oi.quantity) AS sold, SUM(oi.subtotal) AS revenue
    FROM order_items oi JOIN products p ON oi.product_id=p.id
    GROUP BY oi.product_id ORDER BY sold DESC LIMIT 5
")->fetchAll();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
include __DIR__ . '/includes/admin_header.php';
?>

<!-- Stats Grid -->
<div class="row gy-3 mb-4">
  <?php $cards = [
    ['bi-people','#3498DB','Total Users',$stats['users'],'users'],
    ['bi-shirt','#2ECC71','Active Products',$stats['products'],'products'],
    ['bi-box-seam','#FF5C35','Total Orders',$stats['orders'],'orders'],
    ['bi-currency-dollar','#F39C12','Revenue','$'.number_format($stats['revenue'],2),'revenue'],
    ['bi-clock','#9B59B6','Pending Orders',$stats['pending'],'pending'],
    ['bi-palette','#1ABC9C','Designs Made',$stats['customizations'],'designs'],
  ]; foreach ($cards as [$icon,$color,$label,$val,$key]): ?>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="stat-card">
      <div class="stat-icon" style="background:<?= $color ?>22;color:<?= $color ?>"><i class="bi <?= $icon ?>"></i></div>
      <div>
        <div class="stat-label"><?= $label ?></div>
        <div class="stat-value"><?= $val ?></div>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<div class="row gy-4">
  <!-- Recent Orders -->
  <div class="col-xl-8">
    <div class="oc-card overflow-hidden">
      <div class="d-flex align-items-center justify-content-between p-3 border-bottom" style="border-color:var(--border)!important">
        <h6 class="fw-700 mb-0">Recent Orders</h6>
        <a href="<?= APP_URL ?>/admin/manage_orders.php" class="btn btn-outline-light btn-sm">View All</a>
      </div>
      <div class="table-responsive">
        <table class="oc-table">
          <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
          <tbody>
          <?php foreach ($recentOrders as $o): ?>
          <tr>
            <td class="fw-600 text-accent"><?= htmlspecialchars($o['order_number']) ?></td>
            <td>
              <div class="small fw-600"><?= htmlspecialchars($o['full_name']) ?></div>
              <div class="small text-muted"><?= htmlspecialchars($o['email']) ?></div>
            </td>
            <td class="fw-600">$<?= number_format($o['total_amount'],2) ?></td>
            <td><span class="badge-status <?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
            <td class="text-muted small"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
            <td>
              <a href="<?= APP_URL ?>/admin/manage_orders.php?view=<?= $o['id'] ?>" class="btn btn-outline-light btn-sm">View</a>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Top Products -->
  <div class="col-xl-4">
    <div class="oc-card p-4">
      <h6 class="fw-700 mb-3">Top Selling Products</h6>
      <?php if (empty($topProducts)): ?>
        <p class="text-muted small">No sales data yet.</p>
      <?php else: ?>
      <?php foreach ($topProducts as $i => $tp): ?>
      <div class="d-flex align-items-center gap-3 mb-3">
        <span class="fw-800 text-accent" style="font-size:1.1rem;min-width:20px"><?= $i+1 ?></span>
        <div class="flex-grow-1">
          <div class="small fw-600"><?= htmlspecialchars($tp['name']) ?></div>
          <div class="small text-muted"><?= $tp['sold'] ?> sold · $<?= number_format($tp['revenue'],2) ?></div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <!-- Quick Actions -->
    <div class="oc-card p-4 mt-3">
      <h6 class="fw-700 mb-3">Quick Actions</h6>
      <div class="d-flex flex-column gap-2">
        <a href="<?= APP_URL ?>/admin/manage_products.php?action=add" class="btn btn-accent btn-sm">
          <i class="bi bi-plus-circle me-1"></i>Add Product
        </a>
        <a href="<?= APP_URL ?>/admin/manage_categories.php?action=add" class="btn btn-outline-light btn-sm">
          <i class="bi bi-tag me-1"></i>Add Category
        </a>
        <a href="<?= APP_URL ?>/admin/manage_orders.php?status=pending" class="btn btn-outline-light btn-sm">
          <i class="bi bi-clock me-1"></i>Pending Orders (<?= $stats['pending'] ?>)
        </a>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
