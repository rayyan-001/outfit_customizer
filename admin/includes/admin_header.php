<?php
// admin/includes/admin_header.php
require_once __DIR__ . '/../../includes/auth.php';
requireAdmin();
$adminFlashS = getFlash('success');
$adminFlashE = getFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= APP_NAME ?> Admin – <?= $pageTitle ?? 'Dashboard' ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/css/style.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/css/admin.css" rel="stylesheet">
</head>
<body>

<!-- Admin Sidebar -->
<aside class="admin-sidebar">
  <div class="sidebar-brand">
    <i class="bi bi-scissors"></i> <?= APP_NAME ?>
    <span class="badge bg-accent ms-1" style="font-size:.6rem;padding:.3rem .5rem">Admin</span>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Main</div>
    <a href="<?= APP_URL ?>/admin/dashboard.php" class="nav-link <?= ($activePage??'')==='dashboard'?'active':'' ?>">
      <i class="bi bi-grid-1x2"></i> Dashboard
    </a>
    <div class="nav-section">Catalog</div>
    <a href="<?= APP_URL ?>/admin/manage_products.php" class="nav-link <?= ($activePage??'')==='products'?'active':'' ?>">
      <i class="bi bi-shirt"></i> Products
    </a>
    <a href="<?= APP_URL ?>/admin/manage_categories.php" class="nav-link <?= ($activePage??'')==='categories'?'active':'' ?>">
      <i class="bi bi-tags"></i> Categories
    </a>
    <div class="nav-section">Orders</div>
    <a href="<?= APP_URL ?>/admin/manage_orders.php" class="nav-link <?= ($activePage??'')==='orders'?'active':'' ?>">
      <i class="bi bi-box-seam"></i> Orders
    </a>
    <div class="nav-section">Users</div>
    <a href="<?= APP_URL ?>/admin/manage_users.php" class="nav-link <?= ($activePage??'')==='users'?'active':'' ?>">
      <i class="bi bi-people"></i> Users
    </a>
    <div class="nav-section">Settings</div>
    <a href="<?= APP_URL ?>/index.php" class="nav-link" target="_blank">
      <i class="bi bi-box-arrow-up-right"></i> View Site
    </a>
    <a href="<?= APP_URL ?>/admin/logout.php" class="nav-link text-danger-soft">
      <i class="bi bi-box-arrow-right"></i> Logout
    </a>
  </nav>
</aside>

<!-- Admin Main -->
<div class="admin-main">
  <div class="admin-topbar">
    <div class="d-flex align-items-center gap-3">
      <button id="adminToggle" class="btn btn-sm btn-outline-secondary d-lg-none">
        <i class="bi bi-list fs-5"></i>
      </button>
      <h6 class="mb-0 fw-700"><?= $pageTitle ?? 'Dashboard' ?></h6>
    </div>
    <div class="d-flex align-items-center gap-3">
      <span class="text-muted small d-none d-md-inline"><?= date('D, d M Y') ?></span>
      <div class="user-avatar-sm"><?= strtoupper(substr($_SESSION['admin_name']??'A',0,1)) ?></div>
      <span class="small text-muted d-none d-md-inline"><?= htmlspecialchars($_SESSION['admin_name']??'Admin') ?></span>
    </div>
  </div>
  <div class="admin-content">
    <?php if ($adminFlashS): ?><div class="alert alert-success alert-dismissible fade show mb-3"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($adminFlashS) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
    <?php if ($adminFlashE): ?><div class="alert alert-danger alert-dismissible fade show mb-3"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($adminFlashE) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>
