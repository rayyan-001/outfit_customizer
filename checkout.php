<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';
requireLogin();

$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT ci.*, p.name AS product_name, p.base_image,
           cu.selected_color, cu.selected_size, cu.custom_text, cu.preview_image
    FROM cart ci
    JOIN products p ON ci.product_id = p.id
    LEFT JOIN customizations cu ON ci.customization_id = cu.id
    WHERE ci.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cartItems = $stmt->fetchAll();
if (empty($cartItems)) { header('Location: ' . APP_URL . '/cart.php'); exit; }

$subtotal = array_sum(array_map(fn($r) => $r['unit_price'] * $r['quantity'], $cartItems));
$shipping  = $subtotal >= FREE_SHIPPING_THRESHOLD ? 0 : SHIPPING_COST;
$total     = $subtotal + $shipping;

// Fetch user info
$user = $pdo->prepare("SELECT * FROM users WHERE id=?");
$user->execute([$_SESSION['user_id']]);
$user = $user->fetch();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name    = clean($_POST['shipping_name']    ?? '');
    $email   = clean($_POST['shipping_email']   ?? '');
    $phone   = clean($_POST['shipping_phone']   ?? '');
    $address = clean($_POST['shipping_address'] ?? '');
    $city    = clean($_POST['shipping_city']    ?? '');
    $country = clean($_POST['shipping_country'] ?? '');
    $notes   = clean($_POST['notes']            ?? '');
    $payment = clean($_POST['payment_method']   ?? 'cod');

    if (!$name)    $errors[] = 'Full name is required.';
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required.';
    if (!$address) $errors[] = 'Address is required.';
    if (!$city)    $errors[] = 'City is required.';
    if (!$country) $errors[] = 'Country is required.';

    if (empty($errors)) {
        $orderNum = generateOrderNumber();
        $oStmt = $pdo->prepare("INSERT INTO orders
            (user_id,order_number,subtotal,shipping_cost,total_amount,
             shipping_name,shipping_email,shipping_phone,shipping_address,
             shipping_city,shipping_country,payment_method,notes)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $oStmt->execute([
            $_SESSION['user_id'],$orderNum,$subtotal,$shipping,$total,
            $name,$email,$phone,$address,$city,$country,$payment,$notes
        ]);
        $orderId = $pdo->lastInsertId();

        foreach ($cartItems as $ci) {
            $sub = $ci['unit_price'] * $ci['quantity'];
            $iStmt = $pdo->prepare("INSERT INTO order_items (order_id,product_id,customization_id,product_name,quantity,unit_price,subtotal) VALUES (?,?,?,?,?,?,?)");
            $iStmt->execute([$orderId,$ci['product_id'],$ci['customization_id'],$ci['product_name'],$ci['quantity'],$ci['unit_price'],$sub]);
        }
        // Clear cart
        $pdo->prepare("DELETE FROM cart WHERE user_id=?")->execute([$_SESSION['user_id']]);

        setFlash('success', "Order #$orderNum placed successfully! Thank you!");
        header('Location: ' . APP_URL . '/user/orders.php'); exit;
    }
}
$pageTitle = 'Checkout';
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container py-5">
  <h1 class="section-title mb-1">Checkout</h1>
  <p class="text-muted mb-4">Complete your order details below</p>

  <?php if ($errors): ?>
  <div class="alert alert-danger mb-4">
    <?php foreach ($errors as $e): ?><div><?= htmlspecialchars($e) ?></div><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <form method="POST" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <div class="row gy-4">
      <div class="col-lg-7">
        <div class="oc-card p-4 mb-4">
          <h5 class="fw-700 mb-4">Shipping Information</h5>
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label">Full Name *</label>
              <input type="text" name="shipping_name" class="form-control" required value="<?= htmlspecialchars($user['full_name'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Email *</label>
              <input type="email" name="shipping_email" class="form-control" required value="<?= htmlspecialchars($user['email'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone</label>
              <input type="tel" name="shipping_phone" class="form-control" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
            </div>
            <div class="col-12">
              <label class="form-label">Address *</label>
              <textarea name="shipping_address" class="form-control" rows="2" required><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">City *</label>
              <input type="text" name="shipping_city" class="form-control" required value="<?= htmlspecialchars($user['city'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Country *</label>
              <input type="text" name="shipping_country" class="form-control" required value="<?= htmlspecialchars($user['country'] ?? 'India') ?>">
            </div>
          </div>
        </div>

        <div class="oc-card p-4 mb-4">
          <h5 class="fw-700 mb-4">Payment Method</h5>
          <div class="d-flex flex-column gap-2">
            <?php $methods = [['cod','Cash on Delivery','bi-cash-stack'],['card','Credit/Debit Card','bi-credit-card'],['upi','UPI Payment','bi-qr-code']];
            foreach ($methods as [$v,$l,$icon]): ?>
            <label class="d-flex align-items-center gap-3 p-3 rounded-xl" style="background:var(--surface2);border:1.5px solid var(--border);cursor:pointer;transition:border-color .15s"
                   onmouseover="this.style.borderColor='var(--accent)'" onmouseout="this.style.borderColor='var(--border)'">
              <input type="radio" name="payment_method" value="<?= $v ?>" class="form-check-input" <?= $v==='cod'?'checked':'' ?>>
              <i class="bi <?= $icon ?> text-accent fs-5"></i>
              <span><?= $l ?></span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="oc-card p-4">
          <h5 class="fw-700 mb-3">Order Notes</h5>
          <textarea name="notes" class="form-control" rows="3" placeholder="Any special instructions…"></textarea>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="oc-card p-4 sticky-top" style="top:80px">
          <h5 class="fw-700 mb-3">Order Summary</h5>
          <?php foreach ($cartItems as $ci): ?>
          <div class="d-flex gap-3 mb-3 pb-3" style="border-bottom:1px solid var(--border)">
            <div style="width:56px;height:56px;background:var(--surface2);border-radius:8px;flex-shrink:0;display:flex;align-items:center;justify-content:center;overflow:hidden">
              <?php if ($ci['preview_image']): ?>
                <img src="<?= APP_URL ?>/uploads/logos/<?= htmlspecialchars($ci['preview_image']) ?>" style="width:100%;height:100%;object-fit:cover">
              <?php else: ?>
                <i class="bi bi-shirt opacity-25"></i>
              <?php endif; ?>
            </div>
            <div class="flex-grow-1">
              <div class="small fw-600"><?= htmlspecialchars($ci['product_name']) ?></div>
              <?php if ($ci['selected_size']): ?><div class="small text-muted">Size: <?= htmlspecialchars($ci['selected_size']) ?></div><?php endif; ?>
              <div class="small text-muted">Qty: <?= $ci['quantity'] ?></div>
            </div>
            <div class="text-accent fw-600 small">$<?= number_format($ci['unit_price']*$ci['quantity'],2) ?></div>
          </div>
          <?php endforeach; ?>
          <div class="d-flex justify-content-between text-muted mb-1 small">
            <span>Subtotal</span><span>$<?= number_format($subtotal,2) ?></span>
          </div>
          <div class="d-flex justify-content-between text-muted mb-3 small">
            <span>Shipping</span><span><?= $shipping===0?'FREE':'$'.number_format($shipping,2) ?></span>
          </div>
          <hr class="divider">
          <div class="d-flex justify-content-between mb-4">
            <strong>Total</strong>
            <strong class="product-price">$<?= number_format($total,2) ?></strong>
          </div>
          <button type="submit" class="btn btn-accent w-100 py-2 fw-700">
            <i class="bi bi-lock me-2"></i>Place Order — $<?= number_format($total,2) ?>
          </button>
          <p class="text-center text-muted small mt-2 mb-0">
            <i class="bi bi-shield-check me-1 text-success"></i>Your order is secure and protected
          </p>
        </div>
      </div>
    </div>
  </form>
</div>

<script>const APP_URL = '<?= APP_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
