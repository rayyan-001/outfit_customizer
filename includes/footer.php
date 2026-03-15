<?php // includes/footer.php ?>
</main>

<footer class="oc-footer mt-auto">
  <div class="container">
    <div class="row gy-4 py-5">
      <div class="col-lg-4">
        <h5 class="fw-700 text-white mb-3"><i class="bi bi-scissors me-2"></i><?= APP_NAME ?></h5>
        <p class="text-muted small">Design your dream outfit. Choose colors, add text, upload logos — your clothing, your way.</p>
      </div>
      <div class="col-lg-2">
        <h6 class="text-white fw-600 mb-3">Shop</h6>
        <ul class="list-unstyled small">
          <li><a href="<?= APP_URL ?>/product.php?cat=t-shirts" class="footer-link">T-Shirts</a></li>
          <li><a href="<?= APP_URL ?>/product.php?cat=hoodies" class="footer-link">Hoodies</a></li>
          <li><a href="<?= APP_URL ?>/product.php?cat=jackets" class="footer-link">Jackets</a></li>
          <li><a href="<?= APP_URL ?>/product.php?cat=polo-shirts" class="footer-link">Polo Shirts</a></li>
        </ul>
      </div>
      <div class="col-lg-2">
        <h6 class="text-white fw-600 mb-3">Account</h6>
        <ul class="list-unstyled small">
          <li><a href="<?= APP_URL ?>/login.php" class="footer-link">Login</a></li>
          <li><a href="<?= APP_URL ?>/register.php" class="footer-link">Register</a></li>
          <li><a href="<?= APP_URL ?>/user/orders.php" class="footer-link">Orders</a></li>
          <li><a href="<?= APP_URL ?>/user/profile.php" class="footer-link">Profile</a></li>
        </ul>
      </div>
      <div class="col-lg-4">
        <h6 class="text-white fw-600 mb-3">Newsletter</h6>
        <p class="text-muted small">Get the latest designs and offers.</p>
        <div class="input-group">
          <input type="email" class="form-control form-control-sm" placeholder="your@email.com">
          <button class="btn btn-accent btn-sm">Subscribe</button>
        </div>
      </div>
    </div>
    <hr class="border-secondary">
    <div class="row py-3 align-items-center">
      <div class="col-md-6 text-center text-md-start">
        <small class="text-muted">&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</small>
      </div>
      <div class="col-md-6 text-center text-md-end mt-2 mt-md-0">
        <small class="text-muted">Built with PHP + MySQL + Bootstrap 5</small>
      </div>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?= APP_URL ?>/assets/js/main.js"></script>
</body>
</html>
