<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
requireLogin();

$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT ci.*, p.name AS product_name, p.base_price, p.base_image,
           cu.selected_color, cu.selected_size, cu.custom_text, cu.preview_image
    FROM cart ci
    JOIN products p ON ci.product_id = p.id
    LEFT JOIN customizations cu ON ci.customization_id = cu.id
    WHERE ci.user_id = ?
    ORDER BY ci.added_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$cartItems = $stmt->fetchAll();

$subtotal = array_sum(array_map(fn($r) => $r['unit_price'] * $r['quantity'], $cartItems));
$shipping  = ($subtotal >= FREE_SHIPPING_THRESHOLD || empty($cartItems)) ? 0 : SHIPPING_COST;
$total     = $subtotal + $shipping;
$pageTitle = 'Shopping Cart';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container py-5">
  <h1 class="section-title mb-1">Shopping Cart</h1>
  <p class="text-muted mb-4"><?= count($cartItems) ?> item<?= count($cartItems)!==1?'s':'' ?></p>

  <?php if (empty($cartItems)): ?>
    <div class="text-center py-5">
      <i class="bi bi-bag" style="font-size:4rem;color:var(--text-muted)"></i>
      <h4 class="mt-3">Your cart is empty</h4>
      <p class="text-muted">Looks like you haven't customized anything yet.</p>
      <a href="<?= APP_URL ?>/product.php" class="btn btn-accent mt-2">Browse Products</a>
    </div>
  <?php else: ?>
  <div class="row gy-4">
    <div class="col-lg-8">
      <?php foreach ($cartItems as $item): ?>
      <div class="cart-item cart-row" data-cart-id="<?= $item['id'] ?>">
        <div class="cart-item-img">
          <?php if ($item['preview_image']): ?>
            <img src="<?= APP_URL ?>/uploads/logos/<?= htmlspecialchars($item['preview_image']) ?>" alt="Preview">
          <?php elseif ($item['base_image']): ?>
            <img src="<?= APP_URL ?>/uploads/products/<?= htmlspecialchars($item['base_image']) ?>" alt="Product">
          <?php else: ?>
            <i class="bi bi-shirt" style="opacity:.3"></i>
          <?php endif; ?>
        </div>
        <div class="flex-grow-1">
          <div class="fw-700"><?= htmlspecialchars($item['product_name']) ?></div>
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
              <span class="badge bg-surface2 text-muted">Text: "<?= htmlspecialchars($item['custom_text']) ?>"</span>
            <?php endif; ?>
          </div>
        </div>
        <div class="d-flex flex-column align-items-end gap-2">
          <span class="product-price item-subtotal">$<?= number_format($item['unit_price'] * $item['quantity'], 2) ?></span>
          <div class="qty-control">
            <button class="qty-btn" data-action="decrease"><i class="bi bi-dash"></i></button>
            <span class="qty-value"><?= $item['quantity'] ?></span>
            <button class="qty-btn" data-action="increase"><i class="bi bi-plus"></i></button>
          </div>
          <button class="btn btn-sm btn-outline-danger btn-remove-cart"><i class="bi bi-trash"></i></button>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Order Summary -->
    <div class="col-lg-4">
      <div class="oc-card p-4">
        <h5 class="fw-700 mb-3">Order Summary</h5>
        <div class="d-flex justify-content-between mb-2 text-muted">
          <span>Subtotal</span>
          <span id="cart-subtotal">$<?= number_format($subtotal, 2) ?></span>
        </div>
        <div class="d-flex justify-content-between mb-3 text-muted">
          <span>Shipping</span>
          <span id="cart-shipping"><?= $shipping === 0 ? 'FREE' : '$' . number_format($shipping, 2) ?></span>
        </div>
        <?php if ($subtotal < FREE_SHIPPING_THRESHOLD && $subtotal > 0): ?>
        <div class="alert py-2 px-3 mb-3" style="background:rgba(255,92,53,.1);border:1px solid rgba(255,92,53,.2);font-size:.82rem;color:var(--text-light);border-radius:8px">
          <i class="bi bi-truck me-1 text-accent"></i>
          Add <strong>$<?= number_format(FREE_SHIPPING_THRESHOLD - $subtotal, 2) ?></strong> more for free shipping!
        </div>
        <?php endif; ?>
        <hr class="divider">
        <div class="d-flex justify-content-between mb-4">
          <strong>Total</strong>
          <strong class="product-price" id="cart-total">$<?= number_format($total, 2) ?></strong>
        </div>
        <a href="<?= APP_URL ?>/checkout.php" class="btn btn-accent w-100 py-2">
          <i class="bi bi-lock me-2"></i>Proceed to Checkout
        </a>
        <a href="<?= APP_URL ?>/product.php" class="btn btn-outline-light w-100 mt-2">
          <i class="bi bi-arrow-left me-2"></i>Continue Shopping
        </a>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>const APP_URL = '<?= APP_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
