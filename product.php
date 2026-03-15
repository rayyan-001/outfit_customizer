<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$pdo = getDB();
$catSlug = clean($_GET['cat'] ?? '');
$search  = clean($_GET['q']   ?? '');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

// Build query
$where  = ['p.status = "active"'];
$params = [];
if ($catSlug) {
    $where[]  = 'c.slug = ?';
    $params[] = $catSlug;
}
if ($search) {
    $where[]  = '(p.name LIKE ? OR p.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$totalRows = $pdo->prepare("SELECT COUNT(*) FROM products p JOIN categories c ON p.category_id=c.id $whereSql");
$totalRows->execute($params);
$total = (int)$totalRows->fetchColumn();
$pages = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

$stmt = $pdo->prepare("
    SELECT p.*, c.name AS cat_name, c.slug AS cat_slug
    FROM products p
    JOIN categories c ON p.category_id = c.id
    $whereSql
    ORDER BY p.featured DESC, p.id DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$products = $stmt->fetchAll();

$cats = $pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();

$pageTitle = 'Products' . ($catSlug ? ' – ' . ucfirst($catSlug) : '');
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="container py-5">
  <!-- Header -->
  <div class="row align-items-center mb-4">
    <div class="col">
      <span class="section-label">Explore</span>
      <h1 class="section-title mb-0">
        <?= $catSlug ? htmlspecialchars(ucwords(str_replace('-',' ',$catSlug))) : 'All Products' ?>
        <small class="text-muted fs-5 fw-400">(<?= $total ?>)</small>
      </h1>
    </div>
  </div>

  <div class="row gy-4">
    <!-- Sidebar Filters -->
    <div class="col-lg-3">
      <div class="oc-card p-4 mb-3">
        <h6 class="fw-700 mb-3 text-accent">Search</h6>
        <form method="GET" action="">
          <?php if ($catSlug): ?><input type="hidden" name="cat" value="<?= htmlspecialchars($catSlug) ?>"><?php endif; ?>
          <div class="input-group">
            <input type="text" name="q" class="form-control form-control-sm" placeholder="Search products…" value="<?= htmlspecialchars($search) ?>">
            <button class="btn btn-accent btn-sm" type="submit"><i class="bi bi-search"></i></button>
          </div>
        </form>
      </div>
      <div class="oc-card p-4">
        <h6 class="fw-700 mb-3 text-accent">Categories</h6>
        <ul class="list-unstyled mb-0">
          <li class="mb-1">
            <a href="<?= APP_URL ?>/product.php" class="d-flex justify-content-between align-items-center py-1 px-2 rounded <?= !$catSlug ? 'text-accent' : 'text-muted' ?>" style="text-decoration:none;transition:color .15s">
              All Products
              <span class="badge bg-surface2 text-muted"><?= $total ?></span>
            </a>
          </li>
          <?php foreach ($cats as $cat):
            $cCount = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id=? AND status='active'");
            $cCount->execute([$cat['id']]);
            $cc = (int)$cCount->fetchColumn();
          ?>
          <li class="mb-1">
            <a href="<?= APP_URL ?>/product.php?cat=<?= urlencode($cat['slug']) ?>" class="d-flex justify-content-between align-items-center py-1 px-2 rounded <?= $catSlug===$cat['slug'] ? 'text-accent' : 'text-muted' ?>" style="text-decoration:none">
              <?= htmlspecialchars($cat['name']) ?>
              <span class="badge bg-surface2 text-muted"><?= $cc ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <!-- Products Grid -->
    <div class="col-lg-9">
      <?php if (empty($products)): ?>
        <div class="text-center py-5 text-muted">
          <i class="bi bi-bag-x" style="font-size:3rem"></i>
          <p class="mt-3">No products found. <a href="<?= APP_URL ?>/product.php" class="text-accent">Clear filters</a></p>
        </div>
      <?php else: ?>
      <div class="row gy-4" id="products-grid">
        <?php foreach ($products as $p):
          $colors = json_decode($p['available_colors'] ?? '[]', true);
        ?>
        <div class="col-md-6 col-xl-4 product-card-wrap" data-cat="<?= htmlspecialchars($p['cat_name']) ?>">
          <div class="oc-card product-card h-100">
            <div class="product-img-wrap" style="aspect-ratio:1;position:relative">
              <?php if ($p['base_image']): ?>
                <img src="<?= APP_URL ?>/uploads/products/<?= htmlspecialchars($p['base_image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
              <?php else: ?>
                <div class="d-flex align-items-center justify-content-center w-100 h-100">
                  <i class="bi bi-shirt" style="font-size:4rem;opacity:.15"></i>
                </div>
              <?php endif; ?>
              <?php if ($p['featured']): ?>
                <span class="badge bg-accent position-absolute" style="top:10px;left:10px">Featured</span>
              <?php endif; ?>
              <div class="product-overlay">
                <a href="<?= APP_URL ?>/user/customize.php?product=<?= $p['id'] ?>" class="btn btn-light btn-sm px-3">
                  <i class="bi bi-palette me-1"></i>Customize
                </a>
                <button class="btn btn-outline-light btn-sm px-3 btn-add-cart" data-product-id="<?= $p['id'] ?>">
                  <i class="bi bi-bag-plus me-1"></i>Quick Add
                </button>
              </div>
            </div>
            <div class="product-body">
              <div class="d-flex align-items-start justify-content-between mb-1">
                <div>
                  <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                  <small class="text-muted"><?= htmlspecialchars($p['cat_name']) ?></small>
                </div>
                <span class="product-price">$<?= number_format($p['base_price'], 2) ?></span>
              </div>
              <?php if ($colors): ?>
              <div class="d-flex gap-1 flex-wrap my-2">
                <?php foreach (array_slice($colors, 0, 7) as $c): ?>
                <span title="<?= htmlspecialchars($c) ?>" style="width:16px;height:16px;background:<?= htmlspecialchars($c) ?>;border-radius:50%;border:1.5px solid rgba(255,255,255,.1)"></span>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
              <a href="<?= APP_URL ?>/user/customize.php?product=<?= $p['id'] ?>" class="btn btn-accent btn-sm w-100 mt-1">
                <i class="bi bi-palette me-1"></i>Customize This
              </a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Pagination -->
      <?php if ($pages > 1): ?>
      <nav class="mt-4">
        <ul class="pagination justify-content-center">
          <?php if ($page > 1): ?>
          <li class="page-item">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$page-1])) ?>"><i class="bi bi-chevron-left"></i></a>
          </li>
          <?php endif; ?>
          <?php for ($i=1;$i<=$pages;$i++): ?>
          <li class="page-item <?= $i===$page?'active':'' ?>">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"><?= $i ?></a>
          </li>
          <?php endfor; ?>
          <?php if ($page < $pages): ?>
          <li class="page-item">
            <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$page+1])) ?>"><i class="bi bi-chevron-right"></i></a>
          </li>
          <?php endif; ?>
        </ul>
      </nav>
      <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>const APP_URL = '<?= APP_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
