
<?php
// includes/header.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/auth.php';

$cartCount = isLoggedIn() ? getCartCount() : 0;

$flashSuccess = getFlash('success');
$flashError   = getFlash('error');
$flashInfo    = getFlash('info');

// Safely get the logged-in user's name
$currentUserName = trim((string)($_SESSION['user_name'] ?? 'User'));

if ($currentUserName === '') {
    $currentUserName = 'User';
}

$userInitial = strtoupper(substr($currentUserName, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> – <?= htmlspecialchars($pageTitle ?? 'Custom Clothing', ENT_QUOTES, 'UTF-8') ?></title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark oc-navbar sticky-top">
  <div class="container">

    <a class="navbar-brand fw-800" href="<?= APP_URL ?>/index.php">
      <i class="bi bi-scissors"></i> <?= APP_NAME ?>
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="navMain">

      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <li class="nav-item">
          <a class="nav-link" href="<?= APP_URL ?>/index.php">Home</a>
        </li>

        <li class="nav-item">
          <a class="nav-link" href="<?= APP_URL ?>/product.php">Products</a>
        </li>

        <?php if (isLoggedIn()): ?>
        <li class="nav-item">
          <a class="nav-link" href="<?= APP_URL ?>/user/customize.php">Customize</a>
        </li>
        <?php endif; ?>
      </ul>

      <ul class="navbar-nav ms-auto align-items-center gap-2">

        <?php if (isLoggedIn()): ?>

          <li class="nav-item">
            <a class="nav-link position-relative" href="<?= APP_URL ?>/cart.php">
              <i class="bi bi-bag fs-5"></i>

              <?php if ($cartCount > 0): ?>
                <span class="badge bg-accent rounded-pill cart-badge">
                  <?= (int)$cartCount ?>
                </span>
              <?php endif; ?>
            </a>
          </li>

          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-1"
               href="#" data-bs-toggle="dropdown">

              <div class="user-avatar-sm">
                <?= htmlspecialchars($userInitial, ENT_QUOTES, 'UTF-8') ?>
              </div>

              <span class="d-none d-md-inline">
                <?= htmlspecialchars($currentUserName, ENT_QUOTES, 'UTF-8') ?>
              </span>

            </a>

            <ul class="dropdown-menu dropdown-menu-end oc-dropdown">

              <li>
                <a class="dropdown-item" href="<?= APP_URL ?>/user/dashboard.php">
                  <i class="bi bi-grid-1x2"></i> Dashboard
                </a>
              </li>

              <li>
                <a class="dropdown-item" href="<?= APP_URL ?>/user/orders.php">
                  <i class="bi bi-box-seam"></i> My Orders
                </a>
              </li>

              <li>
                <a class="dropdown-item" href="<?= APP_URL ?>/user/profile.php">
                  <i class="bi bi-person"></i> Profile
                </a>
              </li>

              <li><hr class="dropdown-divider"></li>

              <li>
                <a class="dropdown-item text-danger" href="<?= APP_URL ?>/logout.php">
                  <i class="bi bi-box-arrow-right"></i> Logout
                </a>
              </li>

            </ul>
          </li>

        <?php else: ?>

          <li class="nav-item">
            <a class="btn btn-outline-light btn-sm px-3" href="<?= APP_URL ?>/login.php">
              Login
            </a>
          </li>

          <li class="nav-item">
            <a class="btn btn-accent btn-sm px-3" href="<?= APP_URL ?>/register.php">
              Sign Up
            </a>
          </li>

        <?php endif; ?>

      </ul>
    </div>
  </div>
</nav>

<!-- FLASH MESSAGES -->
<?php if ($flashSuccess || $flashError || $flashInfo): ?>

<div class="container mt-3">

  <?php if ($flashSuccess): ?>
    <div class="alert alert-success alert-dismissible fade show">
      <i class="bi bi-check-circle me-2"></i>
      <?= htmlspecialchars((string)$flashSuccess, ENT_QUOTES, 'UTF-8') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if ($flashError): ?>
    <div class="alert alert-danger alert-dismissible fade show">
      <i class="bi bi-exclamation-circle me-2"></i>
      <?= htmlspecialchars((string)$flashError, ENT_QUOTES, 'UTF-8') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

  <?php if ($flashInfo): ?>
    <div class="alert alert-info alert-dismissible fade show">
      <i class="bi bi-info-circle me-2"></i>
      <?= htmlspecialchars((string)$flashInfo, ENT_QUOTES, 'UTF-8') ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  <?php endif; ?>

</div>
<?php endif; ?>

<main class="main-content">
