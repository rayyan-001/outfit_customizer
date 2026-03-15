<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/db.php';

$pageTitle = 'Design Your Dream Outfit';
$pdo = getDB();

// Fetch featured products
$featured = $pdo->query("
    SELECT p.*, c.name AS cat_name
    FROM products p
    JOIN categories c ON p.category_id = c.id
    WHERE p.featured = 1 AND p.status = 'active'
    ORDER BY p.id DESC LIMIT 6
")->fetchAll();

// Fetch categories
$cats = $pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<!-- HERO -->
<section class="hero-section">
  <div class="container">
    <div class="row align-items-center gy-4">
      <div class="col-lg-6 fade-up">
        <div class="hero-badge"><i class="bi bi-stars"></i> 100% Custom Made</div>
        <h1 class="hero-title">
          Design Your<br><span class="highlight">Perfect</span><br>Outfit
        </h1>
        <p class="text-muted mt-3 mb-4" style="font-size:1.05rem;max-width:460px;">
          Choose from T-shirts, hoodies, and jackets. Add your colors, custom text, and logos — then wear your creation.
        </p>
        <div class="d-flex gap-3 flex-wrap">
          <a href="<?= APP_URL ?>/product.php" class="btn btn-accent btn-lg px-4">
            <i class="bi bi-grid me-2"></i>Browse Products
          </a>
          <?php if (isLoggedIn()): ?>
            <a href="<?= APP_URL ?>/user/customize.php" class="btn btn-outline-light btn-lg px-4">
              <i class="bi bi-palette me-2"></i>Start Designing
            </a>
          <?php else: ?>
            <a href="<?= APP_URL ?>/register.php" class="btn btn-outline-light btn-lg px-4">
              <i class="bi bi-person-plus me-2"></i>Get Started Free
            </a>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-6 text-center fade-up" style="animation-delay:.2s">
        <!-- Animated clothing SVG placeholder -->
        <div class="hero-illustration">
          <svg viewBox="0 0 400 360" xmlns="http://www.w3.org/2000/svg" style="max-width:420px;width:100%">
            <defs>
              <linearGradient id="g1" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#FF5C35"/>
                <stop offset="100%" stop-color="#FF8C00"/>
              </linearGradient>
            </defs>
            <!-- T-Shirt -->
            <path d="M130 70 L95 115 L45 105 L30 195 L75 205 L75 330 L325 330 L325 205 L370 195 L355 105 L305 115 L270 70 Q250 55 200 53 Q150 55 130 70Z"
                  fill="url(#g1)" opacity=".9"/>
            <path d="M130 70 Q150 100 200 103 Q250 100 270 70 Q250 55 200 53 Q150 55 130 70Z"
                  fill="#FF3A00" opacity=".4"/>
            <!-- Design text on shirt -->
            <text x="200" y="200" text-anchor="middle" font-family="Syne,sans-serif" font-weight="800"
                  font-size="26" fill="white" opacity=".9">YOUR</text>
            <text x="200" y="232" text-anchor="middle" font-family="Syne,sans-serif" font-weight="800"
                  font-size="26" fill="white" opacity=".9">DESIGN</text>
            <!-- Stars decoration -->
            <text x="140" y="176" font-size="16" fill="white" opacity=".5">★</text>
            <text x="255" y="176" font-size="16" fill="white" opacity=".5">★</text>
            <!-- Floating elements -->
            <circle cx="50" cy="60" r="8" fill="#FF5C35" opacity=".3">
              <animate attributeName="cy" values="60;50;60" dur="3s" repeatCount="indefinite"/>
            </circle>
            <circle cx="350" cy="120" r="5" fill="#FF8C00" opacity=".4">
              <animate attributeName="cy" values="120;110;120" dur="2.5s" repeatCount="indefinite"/>
            </circle>
            <circle cx="80" cy="300" r="6" fill="#FF5C35" opacity=".2">
              <animate attributeName="cy" values="300;290;300" dur="4s" repeatCount="indefinite"/>
            </circle>
          </svg>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- HOW IT WORKS -->
<section class="py-5 mt-2">
  <div class="container">
    <div class="text-center mb-5">
      <span class="section-label">Simple Process</span>
      <h2 class="section-title">How It Works</h2>
    </div>
    <div class="row gy-4">
      <?php
      $steps = [
        ['bi-grid','Choose a Product','Browse our range of T-shirts, hoodies, and jackets.','1'],
        ['bi-palette','Customize Design','Pick colors, add custom text, upload your logo.','2'],
        ['bi-eye','Preview & Perfect','See your creation in real-time on our interactive canvas.','3'],
        ['bi-truck','Order & Receive','Add to cart, checkout, and get it delivered to your door.','4'],
      ];
      foreach ($steps as $i => $s): ?>
      <div class="col-md-3 text-center fade-up" style="animation-delay:<?= $i*.1 ?>s">
        <div class="oc-card p-4 h-100">
          <div class="d-flex align-items-center justify-content-center mb-3">
            <div class="stat-icon" style="background:rgba(255,92,53,.15);color:var(--accent);width:60px;height:60px;font-size:1.6rem;">
              <i class="bi <?= $s[0] ?>"></i>
            </div>
          </div>
          <span class="badge bg-accent rounded-pill mb-2"><?= $s[3] ?></span>
          <h5 class="fw-700"><?= $s[1] ?></h5>
          <p class="text-muted small mb-0"><?= $s[2] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CATEGORIES -->
<section class="py-5" style="background:var(--surface);border-top:1px solid var(--border);border-bottom:1px solid var(--border)">
  <div class="container">
    <div class="row align-items-center mb-4">
      <div class="col">
        <span class="section-label">Collections</span>
        <h2 class="section-title mb-0">Shop by Category</h2>
      </div>
      <div class="col-auto">
        <a href="<?= APP_URL ?>/product.php" class="btn btn-outline-light btn-sm">View All <i class="bi bi-arrow-right ms-1"></i></a>
      </div>
    </div>
    <div class="row gy-3">
      <?php foreach ($cats as $cat): ?>
      <div class="col-md-3 col-6">
        <a href="<?= APP_URL ?>/product.php?cat=<?= urlencode($cat['slug']) ?>" class="oc-card d-block text-center p-4 text-decoration-none">
          <div class="stat-icon mx-auto mb-3" style="background:rgba(255,92,53,.12);color:var(--accent);width:60px;height:60px;font-size:1.6rem;">
            <i class="bi bi-shirt"></i>
          </div>
          <h6 class="fw-700 mb-1"><?= htmlspecialchars($cat['name']) ?></h6>
          <small class="text-muted"><?= htmlspecialchars($cat['description'] ?? '') ?></small>
        </a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- FEATURED PRODUCTS -->
<section class="py-5">
  <div class="container">
    <div class="row align-items-center mb-4">
      <div class="col">
        <span class="section-label">Bestsellers</span>
        <h2 class="section-title mb-0">Featured Products</h2>
      </div>
      <div class="col-auto">
        <a href="<?= APP_URL ?>/product.php" class="btn btn-outline-light btn-sm">All Products <i class="bi bi-arrow-right ms-1"></i></a>
      </div>
    </div>
    <div class="row gy-4">
      <?php foreach ($featured as $p):
        $colors = json_decode($p['available_colors'] ?? '[]', true);
      ?>
      <div class="col-lg-4 col-md-6 product-card-wrap fade-up" data-cat="<?= htmlspecialchars($p['cat_name']) ?>">
        <div class="oc-card product-card h-100">
          <div class="product-img-wrap" style="aspect-ratio:1;position:relative">
            <?php if ($p['base_image']): ?>
              <img src="<?= APP_URL ?>/uploads/products/<?= htmlspecialchars($p['base_image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>">
            <?php else: ?>
              <div class="product-img-placeholder d-flex align-items-center justify-content-center w-100 h-100">
                <i class="bi bi-shirt" style="font-size:5rem;opacity:.2"></i>
              </div>
            <?php endif; ?>
            <div class="product-overlay">
              <a href="<?= APP_URL ?>/user/customize.php?product=<?= $p['id'] ?>" class="btn btn-light btn-sm px-3">
                <i class="bi bi-palette me-1"></i>Customize
              </a>
              <button class="btn btn-outline-light btn-sm px-3 btn-add-cart"
                      data-product-id="<?= $p['id'] ?>">
                <i class="bi bi-bag-plus me-1"></i>Quick Add
              </button>
            </div>
          </div>
          <div class="product-body">
            <div class="d-flex align-items-start justify-content-between mb-2">
              <div>
                <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                <small class="text-muted"><?= htmlspecialchars($p['cat_name']) ?></small>
              </div>
              <span class="product-price">$<?= number_format($p['base_price'], 2) ?></span>
            </div>
            <?php if ($colors): ?>
            <div class="d-flex gap-1 flex-wrap mt-2 mb-3">
              <?php foreach (array_slice($colors, 0, 6) as $c): ?>
              <span style="width:18px;height:18px;background:<?= htmlspecialchars($c) ?>;border-radius:50%;border:1.5px solid rgba(255,255,255,.1);display:inline-block"></span>
              <?php endforeach; ?>
              <?php if (count($colors) > 6): ?>
              <small class="text-muted align-self-center">+<?= count($colors)-6 ?></small>
              <?php endif; ?>
            </div>
            <?php endif; ?>
            <a href="<?= APP_URL ?>/user/customize.php?product=<?= $p['id'] ?>" class="btn btn-accent btn-sm w-100">
              <i class="bi bi-palette me-1"></i>Customize This
            </a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA BANNER -->
<section class="py-5" style="background:linear-gradient(135deg,#1a0500,#0d0d0d);border-top:1px solid var(--border)">
  <div class="container text-center py-3">
    <h2 class="section-title mb-3">Ready to Create Your <span class="text-accent">Masterpiece?</span></h2>
    <p class="text-muted mb-4" style="max-width:500px;margin:0 auto 1.5rem">
      Join thousands of customers who've designed their perfect outfit. It's free to start!
    </p>
    <?php if (!isLoggedIn()): ?>
    <a href="<?= APP_URL ?>/register.php" class="btn btn-accent btn-lg px-5">
      <i class="bi bi-person-plus me-2"></i>Create Free Account
    </a>
    <?php else: ?>
    <a href="<?= APP_URL ?>/user/customize.php" class="btn btn-accent btn-lg px-5">
      <i class="bi bi-palette me-2"></i>Open Designer Studio
    </a>
    <?php endif; ?>
  </div>
</section>

<script>const APP_URL = '<?= APP_URL ?>';</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
