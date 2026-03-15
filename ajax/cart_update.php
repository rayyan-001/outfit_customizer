<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

$cartId = (int)($_POST['cart_id'] ?? 0);
$action = clean($_POST['action'] ?? '');
$uid    = $_SESSION['user_id'];

$pdo  = getDB();
$stmt = $pdo->prepare("SELECT ci.*,p.base_price FROM cart ci JOIN products p ON ci.product_id=p.id WHERE ci.id=? AND ci.user_id=?");
$stmt->execute([$cartId,$uid]);
$item = $stmt->fetch();
if (!$item) { echo json_encode(['success'=>false]); exit; }

$removed = false;
if ($action === 'increase') {
    $pdo->prepare("UPDATE cart SET quantity=quantity+1 WHERE id=?")->execute([$cartId]);
    $item['quantity']++;
} elseif ($action === 'decrease') {
    if ($item['quantity'] <= 1) {
        $pdo->prepare("DELETE FROM cart WHERE id=?")->execute([$cartId]);
        $removed = true;
    } else {
        $pdo->prepare("UPDATE cart SET quantity=quantity-1 WHERE id=?")->execute([$cartId]);
        $item['quantity']--;
    }
}

// Recalculate totals
$rows = $pdo->prepare("SELECT ci.unit_price,ci.quantity FROM cart ci WHERE ci.user_id=?");
$rows->execute([$uid]);
$allItems  = $rows->fetchAll();
$subtotal  = array_sum(array_map(fn($r)=>$r['unit_price']*$r['quantity'],$allItems));
$shipping  = ($subtotal >= FREE_SHIPPING_THRESHOLD || empty($allItems)) ? 0 : SHIPPING_COST;
$total     = $subtotal + $shipping;
$totalQty  = array_sum(array_column($allItems,'quantity'));

echo json_encode([
    'success'        => true,
    'removed'        => $removed,
    'quantity'       => $removed ? 0 : $item['quantity'],
    'item_subtotal'  => number_format($removed ? 0 : $item['unit_price']*$item['quantity'],2),
    'subtotal'       => number_format($subtotal,2),
    'shipping'       => $shipping,
    'total'          => number_format($total,2),
    'cart_total_qty' => $totalQty,
]);
