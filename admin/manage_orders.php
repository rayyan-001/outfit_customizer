<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireAdmin();

$pdo = getDB();

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    verifyCsrf();
    $orderId = (int)$_POST['order_id'];
    $status  = clean($_POST['order_status']);
    $allowed = ['pending','confirmed','processing','shipped','delivered','cancelled'];
    if (in_array($status, $allowed)) {
        $pdo->prepare("UPDATE orders SET order_status=? WHERE id=?")->execute([$status, $orderId]);
        setFlash('success', 'Order status updated.');
    }
    header('Location: ' . APP_URL . '/admin/manage_orders.php?view=' . $orderId); exit;
}

// View single order
$viewId = (int)($_GET['view'] ?? 0);
$order  = null;
$orderItems = [];
if ($viewId) {
    $os = $pdo->prepare("SELECT o.*, u.full_name, u.email AS user_email FROM orders o JOIN users u ON o.user_id=u.id WHERE o.id=?");
    $os->execute([$viewId]);
    $order = $os->fetch();
    if ($order) {
        $oi = $pdo->prepare("
            SELECT oi.*, cu.selected_color, cu.selected_size, cu.custom_text, cu.logo_path, cu.preview_image, cu.text_font
            FROM order_items oi LEFT JOIN customizations cu ON oi.customization_id=cu.id
            WHERE oi.order_id=?
        ");
        $oi->execute([$viewId]);
        $orderItems = $oi->fetchAll();
    }
}

// Filter / list
$filterStatus = clean($_GET['status'] ?? '');
$search       = clean($_GET['q']      ?? '');
$page         = max(1,(int)($_GET['page'] ?? 1));
$perPage      = 15;
$where = []; $params = [];
if ($filterStatus) { $where[] = 'o.order_status=?'; $params[] = $filterStatus; }
if ($search)       { $where[] = '(o.order_number LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$cntStmt  = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON o.user_id=u.id $whereSql");
$cntStmt->execute($params);
$total  = (int)$cntStmt->fetchColumn();
$pages  = max(1,ceil($total/$perPage));
$offset = ($page-1)*$perPage;
$listStmt = $pdo->prepare("SELECT o.*, u.full_name FROM orders o JOIN users u ON o.user_id=u.id $whereSql ORDER BY o.created_at DESC LIMIT $perPage OFFSET $offset");
$listStmt->execute($params);
$orders = $listStmt->fetchAll();

$pageTitle  = 'Manage Orders';
$activePage = 'orders';
include __DIR__ . '/includes/admin_header.php';

$statusOptions = ['pending','confirmed','processing','shipped','delivered','cancelled'];
?>

<?php if ($order): ?>
<!-- Order Detail -->
<div class="d-flex align-items-center gap-2 mb-4">
  <a href="<?= APP_URL ?>/admin/manage_orders.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left"></i></a>
  <h5 class="fw-700 mb-0">Order <?= htmlspecialchars($order['order_number']) ?></h5>
  <span class="badge-status <?= $order['order_status'] ?>"><?= ucfirst($order['order_status']) ?></span>
</div>
<div class="row gy-4">
  <div class="col-lg-8">
    <div class="oc-card p-4 mb-4">
      <h6 class="fw-700 mb-3">Items Ordered</h6>
      <?php foreach ($orderItems as $item): ?>
      <div class="d-flex gap-3 mb-3 pb-3" style="border-bottom:1px solid var(--border)">
        <div style="width:70px;height:70px;background:var(--surface2);border-radius:10px;flex-shrink:0;overflow:hidden;display:flex;align-items:center;justify-content:center">
          <?php if ($item['preview_image']): ?>
            <img src="<?= APP_URL ?>/uploads/logos/<?= htmlspecialchars($item['preview_image']) ?>" style="width:100%;height:100%;object-fit:cover">
          <?php else: ?>
            <i class="bi bi-shirt opacity-25 fs-3"></i>
          <?php endif; ?>
        </div>
        <div class="flex-grow-1">
          <div class="fw-600"><?= htmlspecialchars($item['product_name']) ?></div>
          <div class="d-flex flex-wrap gap-2 mt-1">
            <?php if ($item['selected_size']): ?><span class="badge bg-surface2 text-muted">Size: <?= htmlspecialchars($item['selected_size']) ?></span><?php endif; ?>
            <?php if ($item['selected_color']): ?>
              <span class="badge d-flex align-items-center gap-1" style="background:var(--surface2);color:var(--text-muted)">
                <span style="width:10px;height:10px;background:<?= htmlspecialchars($item['selected_color']) ?>;border-radius:50%"></span>
                <?= htmlspecialchars($item['selected_color']) ?>
              </span>
            <?php endif; ?>
            <?php if ($item['custom_text']): ?><span class="badge bg-surface2 text-muted">Text: "<?= htmlspecialchars($item['custom_text']) ?>"</span><?php endif; ?>
            <?php if ($item['logo_path']): ?><span class="badge bg-surface2 text-muted"><i class="bi bi-image me-1"></i>Custom Logo</span><?php endif; ?>
          </div>
          <small class="text-muted">Qty: <?= $item['quantity'] ?> × $<?= number_format($item['unit_price'],2) ?></small>
        </div>
        <div class="text-accent fw-600">$<?= number_format($item['subtotal'],2) ?></div>
      </div>
      <?php endforeach; ?>
      <div class="d-flex justify-content-end">
        <div style="min-width:200px">
          <div class="d-flex justify-content-between text-muted mb-1 small"><span>Subtotal</span><span>$<?= number_format($order['subtotal'],2) ?></span></div>
          <div class="d-flex justify-content-between text-muted mb-2 small"><span>Shipping</span><span><?= $order['shipping_cost']==0?'FREE':'$'.number_format($order['shipping_cost'],2) ?></span></div>
          <div class="d-flex justify-content-between fw-700"><span>Total</span><span class="text-accent">$<?= number_format($order['total_amount'],2) ?></span></div>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <!-- Update Status -->
    <div class="oc-card p-4 mb-3">
      <h6 class="fw-700 mb-3">Update Order Status</h6>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="update_status" value="1">
        <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
        <select name="order_status" class="form-select mb-3">
          <?php foreach ($statusOptions as $s): ?>
          <option value="<?= $s ?>" <?= $order['order_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-accent w-100">Update Status</button>
      </form>
    </div>
    <!-- Customer Info -->
    <div class="oc-card p-4 mb-3">
      <h6 class="fw-700 mb-3">Customer</h6>
      <p class="fw-600 mb-1"><?= htmlspecialchars($order['full_name']) ?></p>
      <p class="text-muted small mb-1"><?= htmlspecialchars($order['user_email']) ?></p>
    </div>
    <!-- Shipping -->
    <div class="oc-card p-4">
      <h6 class="fw-700 mb-3">Shipping To</h6>
      <p class="mb-1"><?= htmlspecialchars($order['shipping_name']) ?></p>
      <p class="text-muted small mb-1"><?= htmlspecialchars($order['shipping_address']) ?></p>
      <p class="text-muted small mb-1"><?= htmlspecialchars($order['shipping_city']) ?>, <?= htmlspecialchars($order['shipping_country']) ?></p>
      <?php if ($order['shipping_phone']): ?><p class="text-muted small mb-0"><?= htmlspecialchars($order['shipping_phone']) ?></p><?php endif; ?>
    </div>
  </div>
</div>

<?php else: ?>
<!-- Orders List -->
<div class="d-flex flex-wrap align-items-center gap-2 mb-4">
  <form method="GET" class="d-flex gap-2">
    <input type="text" name="q" class="search-box" style="width:200px" placeholder="Search orders/customers…" value="<?= htmlspecialchars($search) ?>">
    <select name="status" class="form-select form-select-sm" style="width:auto">
      <option value="">All Status</option>
      <?php foreach ($statusOptions as $s): ?>
      <option value="<?= $s ?>" <?= $filterStatus===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline-light btn-sm" type="submit"><i class="bi bi-filter"></i></button>
  </form>
  <span class="text-muted small ms-auto"><?= $total ?> orders</span>
</div>

<div class="oc-card overflow-hidden">
  <div class="table-responsive">
    <table class="oc-table">
      <thead><tr>
        <th>Order #</th><th>Customer</th><th>Date</th><th>Total</th><th>Payment</th><th>Status</th><th>Action</th>
      </tr></thead>
      <tbody>
      <?php foreach ($orders as $o): ?>
      <tr>
        <td class="fw-600 text-accent"><?= htmlspecialchars($o['order_number']) ?></td>
        <td><?= htmlspecialchars($o['full_name']) ?></td>
        <td class="text-muted small"><?= date('d M Y', strtotime($o['created_at'])) ?></td>
        <td class="fw-600">$<?= number_format($o['total_amount'],2) ?></td>
        <td><span class="badge-status <?= $o['payment_status'] ?>"><?= ucfirst($o['payment_status']) ?></span></td>
        <td><span class="badge-status <?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
        <td><a href="?view=<?= $o['id'] ?>" class="btn btn-outline-light btn-sm">View</a></td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($orders)): ?><tr><td colspan="7" class="text-center text-muted py-4">No orders found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pages > 1): ?>
<nav class="mt-3">
  <ul class="pagination justify-content-center">
    <?php for ($i=1;$i<=$pages;$i++): ?>
    <li class="page-item <?= $i===$page?'active':'' ?>">
      <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"><?= $i ?></a>
    </li>
    <?php endfor; ?>
  </ul>
</nav>
<?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
