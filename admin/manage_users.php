<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
requireAdmin();

$pdo = getDB();

// Toggle user status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $uid    = (int)$_POST['user_id'];
    $action = clean($_POST['user_action'] ?? '');
    if ($action === 'toggle') {
        $pdo->prepare("UPDATE users SET status=IF(status='active','banned','active') WHERE id=?")->execute([$uid]);
        setFlash('success','User status updated.');
    } elseif ($action === 'delete') {
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
        setFlash('success','User deleted.');
    }
    header('Location: ' . APP_URL . '/admin/manage_users.php'); exit;
}

$search  = clean($_GET['q']    ?? '');
$page    = max(1,(int)($_GET['page'] ?? 1));
$perPage = 20;
$where   = $search ? "WHERE full_name LIKE '%$search%' OR email LIKE '%$search%' OR username LIKE '%$search%'" : '';
$cntStmt = $pdo->query("SELECT COUNT(*) FROM users $where");
$total   = (int)$cntStmt->fetchColumn();
$pages   = max(1,ceil($total/$perPage));
$offset  = ($page-1)*$perPage;
$users   = $pdo->query("SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) AS order_count FROM users u $where ORDER BY u.created_at DESC LIMIT $perPage OFFSET $offset")->fetchAll();

$pageTitle  = 'Manage Users';
$activePage = 'users';
include __DIR__ . '/includes/admin_header.php';
?>

<div class="d-flex align-items-center justify-content-between mb-4">
  <form method="GET" class="d-flex gap-2">
    <input type="text" name="q" class="search-box" style="width:220px" placeholder="Search users…" value="<?= htmlspecialchars($search) ?>">
    <button class="btn btn-outline-light btn-sm" type="submit"><i class="bi bi-search"></i></button>
  </form>
  <span class="text-muted small"><?= $total ?> user<?= $total!==1?'s':'' ?></span>
</div>

<div class="oc-card overflow-hidden">
  <div class="table-responsive">
    <table class="oc-table">
      <thead><tr>
        <th>User</th><th>Username</th><th>Joined</th><th>Orders</th><th>Status</th><th>Actions</th>
      </tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
      <tr>
        <td>
          <div class="d-flex align-items-center gap-2">
            <div class="user-avatar-sm" style="background:var(--surface2);color:var(--text-muted)"><?= strtoupper(substr($u['full_name'],0,1)) ?></div>
            <div>
              <div class="small fw-600"><?= htmlspecialchars($u['full_name']) ?></div>
              <div class="small text-muted"><?= htmlspecialchars($u['email']) ?></div>
            </div>
          </div>
        </td>
        <td class="text-muted small">@<?= htmlspecialchars($u['username']) ?></td>
        <td class="text-muted small"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
        <td><?= $u['order_count'] ?></td>
        <td>
          <span class="badge-status <?= $u['status']==='active'?'delivered':'cancelled' ?>">
            <?= ucfirst($u['status']) ?>
          </span>
        </td>
        <td>
          <div class="d-flex gap-1">
            <form method="POST" style="display:inline">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <input type="hidden" name="user_action" value="toggle">
              <button class="btn btn-outline-light btn-sm" type="submit" title="Toggle Status">
                <i class="bi bi-toggle-<?= $u['status']==='active'?'on text-success':'off text-danger' ?>"></i>
              </button>
            </form>
            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this user and all their data?')">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <input type="hidden" name="user_action" value="delete">
              <button class="btn btn-outline-danger btn-sm" type="submit" title="Delete User">
                <i class="bi bi-trash"></i>
              </button>
            </form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (empty($users)): ?><tr><td colspan="6" class="text-center text-muted py-4">No users found.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pages > 1): ?>
<nav class="mt-3">
  <ul class="pagination justify-content-center">
    <?php for ($i=1;$i<=$pages;$i++): ?>
    <li class="page-item <?= $i===$page?'active':'' ?>">
      <a class="page-link" href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>"><?= $i ?></a>
    </li>
    <?php endfor; ?>
  </ul>
</nav>
<?php endif; ?>

<?php include __DIR__ . '/includes/admin_footer.php'; ?>
