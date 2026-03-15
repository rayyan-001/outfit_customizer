<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireLogin();

$pdo       = getDB();
$productId = (int)($_GET['product'] ?? 0);

// Fetch product
if ($productId) {
    $stmt = $pdo->prepare("SELECT p.*, c.name AS cat_name FROM products p JOIN categories c ON p.category_id=c.id WHERE p.id=? AND p.status='active'");
    $stmt->execute([$productId]);
    $product = $stmt->fetch();
}
if (empty($product)) {
    // Default to first product
    $product = $pdo->query("SELECT p.*, c.name AS cat_name FROM products p JOIN categories c ON p.category_id=c.id WHERE p.status='active' LIMIT 1")->fetch();
}
if (!$product) { setFlash('error','No products available.'); header('Location: ' . APP_URL . '/product.php'); exit; }

$colors  = json_decode($product['available_colors'] ?? '[]', true);
$sizes   = json_decode($product['available_sizes']  ?? '[]', true);
$allProds= $pdo->query("SELECT id,name FROM products WHERE status='active' ORDER BY name")->fetchAll();

// Map cat to shirt type
$typeMap = ['T-Shirts'=>'tshirt','Hoodies'=>'hoodie','Jackets'=>'jacket','Polo Shirts'=>'tshirt'];
$shirtType = $typeMap[$product['cat_name']] ?? 'tshirt';

// Handle form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $color     = clean($_POST['selected_color']    ?? ($colors[0] ?? '#FFFFFF'));
    $size      = clean($_POST['selected_size']     ?? '');
    $custText  = clean($_POST['custom_text']       ?? '');
    $textColor = clean($_POST['text_color']        ?? '#000000');
    $textFont  = clean($_POST['text_font']         ?? 'Arial');
    $canvasData= $_POST['canvas_data']             ?? '';
    $logoX     = (int)($_POST['logo_x']            ?? 0);
    $logoY     = (int)($_POST['logo_y']            ?? 0);
    $logoW     = (int)($_POST['logo_w']            ?? 100);
    $logoH     = (int)($_POST['logo_h']            ?? 100);

    if (!$size) { setFlash('error','Please select a size.'); header('Location: ' . $_SERVER['REQUEST_URI']); exit; }

    $logoPath = null;
    if (!empty($_FILES['logo']['name'])) {
        $up = handleUpload($_FILES['logo'], UPLOAD_LOGOS, 'logo');
        if ($up['success']) {
            $logoPath = $up['path'];
            // Log in uploads table
            $ul = $pdo->prepare("INSERT INTO uploads (user_id,original_name,stored_name,file_type,file_size,upload_type) VALUES (?,?,?,?,?,?)");
            $ul->execute([$_SESSION['user_id'],$_FILES['logo']['name'],$up['path'],$_FILES['logo']['type'],$_FILES['logo']['size'],'logo']);
        } else {
            setFlash('error', $up['error']); header('Location: ' . $_SERVER['REQUEST_URI']); exit;
        }
    }

    // Save preview image (base64 -> file)
    $previewPath = null;
    if ($canvasData && strpos($canvasData,'data:image') === 0) {
        $imgData = base64_decode(preg_replace('#^data:image/\w+;base64,#i','', $canvasData));
        $previewName = 'preview_' . $_SESSION['user_id'] . '_' . time() . '.png';
        file_put_contents(UPLOAD_LOGOS . $previewName, $imgData);
        $previewPath = $previewName;
    }

    $ins = $pdo->prepare("INSERT INTO customizations
        (user_id,product_id,selected_color,selected_size,custom_text,text_color,text_font,logo_path,logo_x,logo_y,logo_width,logo_height,preview_image)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $ins->execute([
        $_SESSION['user_id'], $product['id'], $color, $size, $custText,
        $textColor, $textFont, $logoPath, $logoX, $logoY, $logoW, $logoH, $previewPath
    ]);
    $custId = $pdo->lastInsertId();

    // Add to cart
    $cartStmt = $pdo->prepare("INSERT INTO cart (user_id,product_id,customization_id,quantity,unit_price) VALUES (?,?,?,1,?)");
    $cartStmt->execute([$_SESSION['user_id'], $product['id'], $custId, $product['base_price']]);

    setFlash('success', 'Custom outfit added to cart!');
    header('Location: ' . APP_URL . '/cart.php'); exit;
}

$pageTitle = 'Customize ' . $product['name'];
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="container-fluid py-4" style="max-width:1300px">
  <!-- Breadcrumb -->
  <nav class="mb-4">
    <ol class="breadcrumb" style="background:none;padding:0">
      <li class="breadcrumb-item"><a href="<?= APP_URL ?>/product.php" class="text-muted">Products</a></li>
      <li class="breadcrumb-item active text-accent"><?= htmlspecialchars($product['name']) ?></li>
    </ol>
  </nav>

  <div class="row mb-3 align-items-center">
    <div class="col">
      <h1 class="section-title mb-1">Design Studio</h1>
      <p class="text-muted mb-0">Customize <strong class="text-white"><?= htmlspecialchars($product['name']) ?></strong> — drag elements to position them</p>
    </div>
    <div class="col-auto d-flex gap-2">
      <button id="btn-download-preview" class="btn btn-outline-light btn-sm">
        <i class="bi bi-download me-1"></i>Download Preview
      </button>
    </div>
  </div>

  <form method="POST" enctype="multipart/form-data" id="customizer-form">
    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
    <input type="hidden" name="selected_size" id="selected-size" value="">
    <input type="hidden" name="canvas_data"   id="canvas-data"   value="">
    <input type="hidden" name="custom_text"   id="hidden-text"   value="">
    <input type="hidden" name="selected_color" id="hidden-color" value="<?= htmlspecialchars($colors[0] ?? '#FFFFFF') ?>">
    <input type="hidden" name="text_font"      id="hidden-font"  value="Arial">
    <input type="hidden" name="text_color"     id="hidden-text-color" value="#000000">
    <input type="hidden" name="logo_x"  id="hidden-logo-x" value="0">
    <input type="hidden" name="logo_y"  id="hidden-logo-y" value="0">
    <input type="hidden" name="logo_w"  id="hidden-logo-w" value="150">
    <input type="hidden" name="logo_h"  id="hidden-logo-h" value="150">

    <div class="customizer-wrap">
      <!-- CANVAS -->
      <div>
        <div id="canvas-container">
          <canvas id="customizer-canvas"></canvas>
        </div>
        <p class="text-muted small text-center mt-2">
          <i class="bi bi-info-circle me-1"></i>Click and drag text or logo to reposition. Drag corner handle to resize logo.
        </p>
      </div>

      <!-- CONTROLS -->
      <div class="customizer-controls">

        <!-- Product selector -->
        <div class="ctrl-section">
          <div class="ctrl-label"><i class="bi bi-shirt"></i> Product</div>
          <select id="product-type-select" class="form-select form-select-sm" onchange="window.location='<?= APP_URL ?>/user/customize.php?product='+this.value">
            <?php foreach ($allProds as $ap): ?>
            <option value="<?= $ap['id'] ?>" <?= $ap['id']==$product['id']?'selected':'' ?>><?= htmlspecialchars($ap['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <input type="hidden" id="product-type-select-type" value="<?= $shirtType ?>">
        </div>

        <!-- Colors -->
        <div class="ctrl-section">
          <div class="ctrl-label"><i class="bi bi-palette"></i> Shirt Color</div>
          <div class="color-swatches mb-2">
            <?php foreach ($colors as $c): ?>
            <div class="color-swatch" data-color="<?= htmlspecialchars($c) ?>"
                 style="background:<?= htmlspecialchars($c) ?>"
                 title="<?= htmlspecialchars($c) ?>"></div>
            <?php endforeach; ?>
          </div>
          <div class="d-flex align-items-center gap-2 mt-2">
            <label class="form-label mb-0 small">Custom:</label>
            <input type="color" id="custom-color" class="form-control form-control-sm p-0" style="width:40px;height:30px;cursor:pointer;background:none;border:1px solid var(--border)">
          </div>
        </div>

        <!-- Sizes -->
        <div class="ctrl-section">
          <div class="ctrl-label"><i class="bi bi-rulers"></i> Size <span class="text-danger">*</span></div>
          <div class="d-flex flex-wrap gap-2">
            <?php foreach ($sizes as $s): ?>
            <button type="button" class="size-btn" data-size="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars($s) ?></button>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Text -->
        <div class="ctrl-section">
          <div class="ctrl-label"><i class="bi bi-fonts"></i> Custom Text</div>
          <input type="text" id="custom-text" class="form-control form-control-sm mb-2" placeholder="e.g. MY TEAM, EST 2024…" maxlength="40">
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label mb-1" style="font-size:.75rem">Color</label>
              <input type="color" id="text-color" value="#FFFFFF" class="form-control form-control-sm p-0" style="height:32px;background:none;cursor:pointer">
            </div>
            <div class="col-6">
              <label class="form-label mb-1" style="font-size:.75rem">Font</label>
              <select id="text-font" class="form-select form-select-sm">
                <option value="Arial">Arial</option>
                <option value="Georgia">Georgia</option>
                <option value="'Courier New'">Courier</option>
                <option value="Impact">Impact</option>
                <option value="Verdana">Verdana</option>
                <option value="'Times New Roman'">Times</option>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label mb-1" style="font-size:.75rem">Size: <span id="text-size-val">28px</span></label>
              <input type="range" id="text-size" class="form-range" min="14" max="60" value="28">
            </div>
          </div>
        </div>

        <!-- Logo Upload -->
        <div class="ctrl-section">
          <div class="ctrl-label"><i class="bi bi-image"></i> Upload Logo</div>
          <div class="upload-zone" onclick="document.getElementById('logo-upload').click()">
            <i class="bi bi-cloud-upload" style="font-size:1.8rem;color:var(--accent)"></i>
            <p class="small text-muted mb-0 mt-1">Click or drag image here<br><span style="font-size:.75rem">JPG, PNG, GIF – max 5MB</span></p>
            <input type="file" id="logo-upload" name="logo" accept="image/*" style="display:none">
          </div>
          <button type="button" id="remove-logo" class="btn btn-outline-danger btn-sm w-100 mt-2">
            <i class="bi bi-trash me-1"></i>Remove Logo
          </button>
        </div>

        <!-- Price & Submit -->
        <div class="ctrl-section pb-0 border-0">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="text-muted">Base Price</span>
            <span class="product-price" style="font-size:1.5rem">$<?= number_format($product['base_price'],2) ?></span>
          </div>
          <button type="submit" class="btn btn-accent w-100 py-2 fw-700">
            <i class="bi bi-bag-plus me-2"></i>Add to Cart
          </button>
          <p class="text-center text-muted small mt-2 mb-0">Free shipping on orders over $<?= number_format(FREE_SHIPPING_THRESHOLD,0) ?></p>
        </div>

      </div>
    </div>
  </form>
</div>

<script>
const APP_URL = '<?= APP_URL ?>';
// Override product type based on PHP
document.addEventListener('DOMContentLoaded', function () {
  const sel = document.getElementById('product-type-select');
  if (sel) {
    // Store type for canvas script
    window._initialShirtType = '<?= $shirtType ?>';
  }
});
</script>
<script src="<?= APP_URL ?>/assets/js/customizer.js"></script>
<!-- Patch initial shirt type -->
<script>
(function(){
  // The customizer IIFE already ran; patch state by simulating swatch click
  const firstSwatch = document.querySelector('.color-swatch');
  if (firstSwatch) firstSwatch.click();
  // Set correct shirt type
  // The customizer reads canvas element but we need to re-init type
  // Handled via product-type-select change or direct state manipulation
})();
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>
