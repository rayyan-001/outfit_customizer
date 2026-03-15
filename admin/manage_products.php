<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireAdmin();

$pdo    = getDB();
$action = clean($_GET['action'] ?? 'list');
$editId = (int)($_GET['id'] ?? 0);

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $pAction = clean($_POST['form_action'] ?? '');

    if ($pAction === 'save') {
        $pid      = (int)($_POST['product_id'] ?? 0);
        $catId    = (int)$_POST['category_id'];
        $name     = clean($_POST['name']  ?? '');
        $slug     = strtolower(preg_replace('/[^a-z0-9]+/i','-', trim($_POST['slug'] ?? $name)));
        $desc     = clean($_POST['description'] ?? '');
        $price    = (float)($_POST['base_price'] ?? 0);
        $stock    = (int)($_POST['stock'] ?? 100);
        $featured = isset($_POST['featured']) ? 1 : 0;
        $status   = clean($_POST['status'] ?? 'active');

        // Colors & sizes as JSON
        $colorsRaw = array_filter(array_map('trim', explode(',', $_POST['colors'] ?? '')));
        $sizesRaw  = array_filter(array_map('trim', explode(',', $_POST['sizes']  ?? '')));
        $colorsJson = json_encode(array_values($colorsRaw));
        $sizesJson  = json_encode(array_values($sizesRaw));

        // Image upload
        $imageName = clean($_POST['existing_image'] ?? '');
        if (!empty($_FILES['base_image']['name'])) {
            $up = handleUpload($_FILES['base_image'], UPLOAD_PRODUCTS, 'product');
            if ($up['success']) {
                $imageName = $up['path'];
                // Log
                $ul = $pdo->prepare("INSERT INTO uploads (user_id,original_name,stored_name,file_type,file_size,upload_type) VALUES (NULL,?,?,?,?,'product_image')");
                $ul->execute([$_FILES['base_image']['name'],$up['path'],$_FILES['base_image']['type'],$_FILES['base_image']['size']]);
            } else {
                setFlash('error', $up['error']);
                header('Location: ' . APP_URL . '/admin/manage_products.php'); exit;
            }
        }

        if ($pid) {
            $stmt = $pdo->prepare("UPDATE products SET category_id=?,name=?,slug=?,description=?,base_price=?,base_image=?,available_colors=?,available_sizes=?,stock=?,featured=?,status=? WHERE id=?");
            $stmt->execute([$catId,$name,$slug,$desc,$price,$imageName,$colorsJson,$sizesJson,$stock,$featured,$status,$pid]);
            setFlash('success','Product updated.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (category_id,name,slug,description,base_price,base_image,available_colors,available_sizes,stock,featured,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->execute([$catId,$name,$slug,$desc,$price,$imageName,$colorsJson,$sizesJson,$stock,$featured,$status]);
            setFlash('success','Product added.');
        }
        header('Location: ' . APP_URL . '/admin/manage_products.php'); exit;

    } elseif ($pAction === 'delete') {
        $pid = (int)$_POST['product_id'];
        $pdo->prepare("DELETE FROM products WHERE id=?")->execute([$pid]);
        setFlash('success','Product deleted.');
        header('Location: ' . APP_URL . '/admin/manage_products.php'); exit;

    } elseif ($pAction === 'toggle_status') {
        $pid = (int)$_POST['product_id'];
        $pdo->prepare("UPDATE products SET status = IF(status='active','inactive','active') WHERE id=?")->execute([$pid]);
        header('Location: ' . APP_URL . '/admin/manage_products.php'); exit;
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$product    = null;
if ($action === 'edit' && $editId) {
    $s = $pdo->prepare("SELECT * FROM products WHERE id=?");
    $s->execute([$editId]);
    $product = $s->fetch();
}

// List with search
$search = clean($_GET['q'] ?? '');
$where  = $search ? "WHERE p.name LIKE '%$search%'" : '';
$products = $pdo->query("SELECT p.*,c.name AS cat_name FROM products p JOIN categories c ON p.category_id=c.id $where ORDER BY p.id DESC")->fetchAll();

$pageTitle  = 'Manage Products';
$activePage = 'products';
include __DIR__ . '/includes/admin_header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<!-- Add / Edit Form -->
<div class="d-flex align-items-center gap-2 mb-4">
  <a href="<?= APP_URL ?>/admin/manage_products.php" class="btn btn-outline-light btn-sm"><i class="bi bi-arrow-left"></i></a>
  <h5 class="fw-700 mb-0"><?= $product ? 'Edit Product' : 'Add Product' ?></h5>
</div>
<form method="POST" enctype="multipart/form-data" class="row gy-4">
  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
  <input type="hidden" name="form_action" value="save">
  <input type="hidden" name="product_id" value="<?= $product['id'] ?? 0 ?>">
  <input type="hidden" name="existing_image" value="<?= htmlspecialchars($product['base_image'] ?? '') ?>">

  <div class="col-lg-8">
    <div class="admin-form-section">
      <h6><i class="bi bi-info-circle me-2"></i>Basic Information</h6>
      <div class="row g-3">
        <div class="col-md-8">
          <label class="form-label">Product Name *</label>
          <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($product['name'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label class="form-label">Category *</label>
          <select name="category_id" class="form-select" required>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= ($product['category_id']??0)==$cat['id']?'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Slug</label>
          <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($product['slug'] ?? '') ?>" placeholder="auto-generated if empty">
        </div>
        <div class="col-md-3">
          <label class="form-label">Base Price ($) *</label>
          <input type="number" name="base_price" class="form-control" step="0.01" min="0" required value="<?= $product['base_price'] ?? '' ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">Stock</label>
          <input type="number" name="stock" class="form-control" min="0" value="<?= $product['stock'] ?? 100 ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
        </div>
      </div>
    </div>

    <div class="admin-form-section">
      <h6><i class="bi bi-palette me-2"></i>Customization Options</h6>
      <div class="row g-3">
        <div class="col-12">
          <label class="form-label">Available Colors <small class="text-muted">(comma-separated hex codes)</small></label>
          <input type="text" name="colors" class="form-control" placeholder="#FFFFFF, #000000, #FF4444, #4444FF"
            value="<?= htmlspecialchars(implode(', ', json_decode($product['available_colors'] ?? '[]', true))) ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Available Sizes <small class="text-muted">(comma-separated)</small></label>
          <input type="text" name="sizes" class="form-control" placeholder="XS, S, M, L, XL, XXL"
            value="<?= htmlspecialchars(implode(', ', json_decode($product['available_sizes'] ?? '[]', true))) ?>">
        </div>
      </div>
    </div>
  </div>

  <div class="col-lg-4">
    <div class="admin-form-section">
      <h6><i class="bi bi-image me-2"></i>Product Image</h6>
      <?php if (!empty($product['base_image'])): ?>
        <img src="<?= APP_URL ?>/uploads/products/<?= htmlspecialchars($product['base_image']) ?>"
             class="img-fluid rounded mb-3" style="max-height:180px;object-fit:cover">
      <?php endif; ?>
      <div class="upload-zone" onclick="document.getElementById('img-upload').click()">
        <i class="bi bi-cloud-upload" style="font-size:1.8rem;color:var(--accent)"></i>
        <p class="small text-muted mb-0 mt-1">Click to upload base image</p>
        <input type="file" id="img-upload" name="base_image" accept="image/*" style="display:none"
               class="file-preview-input" data-preview="#img-preview">
      </div>
      <img id="img-preview" src="" style="display:none;max-height:120px;margin-top:.75rem;border-radius:8px">
    </div>
    <div class="admin-form-section">
      <h6><i class="bi bi-toggles me-2"></i>Status & Options</h6>
      <div class="mb-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
          <option value="active" <?= ($product['status']??'active')==='active'?'selected':'' ?>>Active</option>
          <option value="inactive" <?= ($product['status']??'')==='inactive'?'selected':'' ?>>Inactive</option>
        </select>
      </div>
      <div class="form-check">
        <input type="checkbox" name="featured" id="featured" class="form-check-input" <?= ($product['featured']??0)?'checked':'' ?>>
        <label class="form-check-label" for="featured">Featured Product</label>
      </div>
    </div>
    <button type="submit" class="btn btn-accent w-100 py-2">
      <i class="bi bi-check2 me-1"></i><?= $product ? 'Update Product' : 'Add Product' ?>
    </button>
  </div>
</form>

<?php else: ?>
<!-- Products List -->
<div class="d-flex align-items-center justify-content-between mb-4">
  <div class="d-flex gap-2">
    <form method="GET" class="d-flex gap-2">
      <input type="text" name="q" class="search-box" style="width:200px" placeholder="Search products…" value="<?= htmlspecialchars($search) ?>">
      <button class="btn btn-outline-light btn-sm" type="submit"><i class="bi bi-search"></i></button>
    </form>
  </div>
  <a href="?action=add" class="btn btn-accent btn-sm"><i class="bi bi-plus-circle me-1"></i>Add Product</a>
</div>

<div class="oc-card overflow-hidden">
  <div class="table-responsive">
    <table class="oc-table">
      <thead><tr>
        <th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php foreach ($products as $p): ?>
      <tr>
        <td>
          <?php if ($p['base_image']): ?>
            <img src="<?= APP_URL ?>/uploads/products/<?= htmlspecialchars($p['base_image']) ?>" class="admin-table-img">
          <?php else: ?>
            <div class="admin-table-img d-flex align-items-center justify-content-center"><i class="bi bi-shirt opacity-25"></i></div>
          <?php endif; ?>
        </td>
        <td>
          <div class="fw-600"><?= htmlspecialchars($p['name']) ?></div>
          <?php if ($p['featured']): ?><span class="badge bg-accent" style="font-size:.65rem">Featured</span><?php endif; ?>
        </td>
        <td class="text-muted"><?= htmlspecialchars($p['cat_name']) ?></td>
        <td class="text-accent fw-600">$<?= number_format($p['base_price'],2) ?></td>
        <td><?= $p['stock'] ?></td>
        <td>
          <form method="POST" style="display:inline">
            <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
            <input type="hidden" name="form_action" value="toggle_status">
            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
            <button type="submit" class="badge-status <?= $p['status'] ?>" style="border:none;cursor:pointer;background:none;padding:.3rem .75rem">
              <?= ucfirst($p['status']) ?>
            </button>
          </form>
        </td>
        <td>
          <div class="d-flex gap-1">
            <a href="?action=edit&id=<?= $p['id'] ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-pencil"></i></a>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this product?')">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="form_action" value="delete">
              <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
              <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($products)): ?>
        <tr><td colspan="7" class="text-center text-muted py-4">No products found.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
