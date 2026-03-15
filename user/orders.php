<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireLogin();

$pdo = getDB();
$uid = $_SESSION['user_id'];

// Single order detail view
$viewId = (int)($_GET['id'] ?? 0);
$order  = null;
$orderItems = [];
if ($viewId) {
    $os = $pdo->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
    $os->execute([$viewId, $uid]);
    $order = $os->fetch();
    if ($order) {
        $oi = $pdo->prepare("
            SELECT oi.*, cu.selected_color, cu.selected_size, cu.custom_text, cu.preview_image
            FROM order_items oi
            LEFT JOIN customizations cu ON oi.customization_id = cu.id
            WHERE oi.order_id = ?
        ");
        $oi->execute([$viewId]);
        $orderItems = $oi->fetchAll();
    }
}

// List all orders
$page    = max(1,(int)($_GET['page'] ?? 1));
$perPage = 10;
$total   = (int)$pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id=?")->execute([$uid]) ? 0 : 0;
$cntStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id=?");
$cntStmt->execute([$uid]);
$total = (int)$cntStmt->fetchColumn();
$pages  = max(1,ceil($total/$perPage));
$offset = ($page-1)*$perPage;
$stmt   = $pdo->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute([$uid]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders';
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<div class="container py-5">

<?php if ($order): ?>
  <!-- Order Detail -->
  <div class="mb-4">
    <a href="<?= APP_URL ?>/user/orders.php" class="btn btn-outline-light btn-sm">
      <i class="bi bi-arrow-left me-1"></i>Back to Orders
    </a>
  </div>
  <div class="row gy-4">
    <div class="col-lg-8">
      <div class="oc-card p-4 mb-4">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div>
            <h4 class="fw-700 mb-1"><?= htmlspecialchars($order['order_number']) ?></h4>
            <small class="text-muted">Placed on <?= date('d M Y, H:i', strtotime($order['created_at'])) ?></small>
          </div>
          <span class="badge-status <?= $order['order_status'] ?>"><?= ucfirst($order['order_status']) ?></span>
        </div>
        <hr class="divider">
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
              <?php if ($item['selected_size']): ?>
                <span class="badge bg-surface2 text-muted">Size: <?= htmlspecialchars($item['selected_size']) ?></span>
              <?php endif; ?>
              <?php if ($item['selected_color']): ?>
                <span class="badge d-flex align-items-center gap-1" style="background:var(--surface2);color:var(--text-muted)">
                  <span style="width:10px;height:10px;background:<?= htmlspecialchars($item['selected_color']) ?>;border-radius:50%"></span>
                  <?= htmlspecialchars($item['selected_color']) ?>
                </span>
              <?php endif; ?>
              <?php if ($item['custom_text']): ?>
                <span class="badge bg-surface2 text-muted">"<?= htmlspecialchars($item['custom_text']) ?>"</span>
              <?php endif; ?>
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
      <div class="oc-card p-4 mb-3">
        <h6 class="fw-700 mb-3">Shipping To</h6>
        <p class="mb-1 fw-600"><?= htmlspecialchars($order['shipping_name']) ?></p>
        <p class="text-muted small mb-1"><?= htmlspecialchars($order['shipping_address']) ?></p>
        <p class="text-muted small mb-1"><?= htmlspecialchars($order['shipping_city']) ?>, <?= htmlspecialchars($order['shipping_country']) ?></p>
        <p class="text-muted small mb-0"><?= htmlspecialchars($order['shipping_email']) ?></p>
      </div>
      <div class="oc-card p-4">
        <h6 class="fw-700 mb-3">Payment</h6>
        <div class="d-flex justify-content-between mb-2">
          <span class="text-muted small">Method</span>
          <span class="small"><?= strtoupper(htmlspecialchars($order['payment_method'])) ?></span>
        </div>
        <div class="d-flex justify-content-between">
          <span class="text-muted small">Status</span>
          <span class="badge-status <?= $order['payment_status'] ?>"><?= ucfirst($order['payment_status']) ?></span>
        </div>
      </div>
    </div>
  </div>

<?php else: ?>
  <!-- Orders List -->
  <h1 class="section-title mb-1">My Orders</h1>
  <p class="text-muted mb-4"><?= $total ?> order<?= $total!==1?'s':'' ?></p>

  <?php if (empty($orders)): ?>
    <div class="text-center py-5">
      <i class="bi bi-bag-x" style="font-size:3rem;color:var(--text-muted)"></i>
      <h5 class="mt-3">No orders yet</h5>
      <p class="text-muted">Start by browsing and customizing a product.</p>
      <a href="<?= APP_URL ?>/product.php" class="btn btn-accent">Shop Now</a>
    </div>
  <?php else: ?>
    <div class="oc-card overflow-hidden">
      <div class="table-responsive">
        <table class="oc-table">
          <thead><tr>
            <th>Order #</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Action</th>
          </tr></thead>
          <tbody>
          <?php foreach ($orders as $o):
            $itemCnt = $pdo->prepare("SELECT SUM(quantity) FROM order_items WHERE order_id=?");
            $itemCnt->execute([$o['id']]);
            $iCount = (int)$itemCnt->fetchColumn();
          ?>
          <tr>
            <td><a href="?id=<?= $o['id'] ?>" class="text-accent fw-600"><?= htmlspecialchars($o['order_number']) ?></a></td>
            <td><?= date('d M Y', strtotime($o['created_at'])) ?></td>
            <td><?= $iCount ?> item<?= $iCount!==1?'s':'' ?></td>
            <td class="text-accent fw-600">$<?= number_format($o['total_amount'],2) ?></td>
            <td><span class="badge-status <?= $o['order_status'] ?>"><?= ucfirst($o['order_status']) ?></span></td>
            <td><a href="?id=<?= $o['id'] ?>" class="btn btn-outline-light btn-sm">View</a></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php if ($pages > 1): ?>
    <nav class="mt-4">
      <ul class="pagination justify-content-center">
        <?php for ($i=1;$i<=$pages;$i++): ?>
        <li class="page-item <?= $i===$page?'active':'' ?>"><a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a></li>
        <?php endfor; ?>
      </ul>
    </nav>
    <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>
</div>
<script>const APP_URL = '<?= APP_URL ?>';</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
