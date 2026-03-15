<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireAdmin();

$pdo    = getDB();
$action = clean($_GET['action'] ?? 'list');
$editId = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $pAction = clean($_POST['form_action'] ?? '');

    if ($pAction === 'save') {
        $cid  = (int)($_POST['cat_id'] ?? 0);
        $name = clean($_POST['name'] ?? '');
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i','-',trim($_POST['slug'] ?? $name)));
        $desc = clean($_POST['description'] ?? '');
        $sort = (int)($_POST['sort_order'] ?? 0);
        if (!$name) { setFlash('error','Name is required.'); header('Location: ' . APP_URL . '/admin/manage_categories.php'); exit; }
        if ($cid) {
            $pdo->prepare("UPDATE categories SET name=?,slug=?,description=?,sort_order=? WHERE id=?")->execute([$name,$slug,$desc,$sort,$cid]);
            setFlash('success','Category updated.');
        } else {
            $pdo->prepare("INSERT INTO categories (name,slug,description,sort_order) VALUES (?,?,?,?)")->execute([$name,$slug,$desc,$sort]);
            setFlash('success','Category added.');
        }
    } elseif ($pAction === 'delete') {
        $cid = (int)$_POST['cat_id'];
        $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$cid]);
        setFlash('success','Category deleted.');
    }
    header('Location: ' . APP_URL . '/admin/manage_categories.php'); exit;
}

$cats = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id=c.id) AS product_count FROM categories c ORDER BY sort_order")->fetchAll();
$editCat = null;
if ($action === 'edit' && $editId) {
    foreach ($cats as $c) { if ((int)$c['id'] === $editId) { $editCat = $c; break; } }
}

$pageTitle  = 'Manage Categories';
$activePage = 'categories';
include __DIR__ . '/includes/admin_header.php';
?>

<div class="row gy-4">
  <!-- Form -->
  <div class="col-lg-4">
    <div class="admin-form-section">
      <h6><i class="bi bi-tag me-2"></i><?= $editCat ? 'Edit Category' : 'Add Category' ?></h6>
      <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="form_action" value="save">
        <input type="hidden" name="cat_id" value="<?= $editCat['id'] ?? 0 ?>">
        <div class="mb-3">
          <label class="form-label">Name *</label>
          <input type="text" name="name" class="form-control" required value="<?= htmlspecialchars($editCat['name'] ?? '') ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Slug</label>
          <input type="text" name="slug" class="form-control" value="<?= htmlspecialchars($editCat['slug'] ?? '') ?>" placeholder="auto">
        </div>
        <div class="mb-3">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="2"><?= htmlspecialchars($editCat['description'] ?? '') ?></textarea>
        </div>
        <div class="mb-4">
          <label class="form-label">Sort Order</label>
          <input type="number" name="sort_order" class="form-control" min="0" value="<?= $editCat['sort_order'] ?? 0 ?>">
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-accent flex-grow-1">
            <i class="bi bi-check2 me-1"></i><?= $editCat ? 'Update' : 'Add Category' ?>
          </button>
          <?php if ($editCat): ?>
          <a href="<?= APP_URL ?>/admin/manage_categories.php" class="btn btn-outline-light">Cancel</a>
          <?php endif; ?>
        </div>
      </form>
    </div>
  </div>

  <!-- List -->
  <div class="col-lg-8">
    <div class="oc-card overflow-hidden">
      <div class="p-3 border-bottom" style="border-color:var(--border)!important">
        <h6 class="fw-700 mb-0">All Categories</h6>
      </div>
      <div class="table-responsive">
        <table class="oc-table">
          <thead><tr><th>Name</th><th>Slug</th><th>Products</th><th>Sort</th><th>Actions</th></tr></thead>
          <tbody>
          <?php foreach ($cats as $c): ?>
          <tr>
            <td class="fw-600"><?= htmlspecialchars($c['name']) ?></td>
            <td class="text-muted small"><code><?= htmlspecialchars($c['slug']) ?></code></td>
            <td><?= $c['product_count'] ?></td>
            <td><?= $c['sort_order'] ?></td>
            <td>
              <div class="d-flex gap-1">
                <a href="?action=edit&id=<?= $c['id'] ?>" class="btn btn-outline-light btn-sm"><i class="bi bi-pencil"></i></a>
                <form method="POST" style="display:inline" onsubmit="return confirm('Delete this category? Products will also be deleted!')">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="form_action" value="delete">
                  <input type="hidden" name="cat_id" value="<?= $c['id'] ?>">
                  <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
