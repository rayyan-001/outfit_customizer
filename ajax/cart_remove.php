<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) { echo json_encode(['success'=>false]); exit; }

$cartId = (int)($_POST['cart_id'] ?? 0);
$uid    = $_SESSION['user_id'];
$pdo    = getDB();

$pdo->prepare("DELETE FROM cart WHERE id=? AND user_id=?")->execute([$cartId,$uid]);

$rows = $pdo->prepare("SELECT unit_price,quantity FROM cart WHERE user_id=?");
$rows->execute([$uid]);
$allItems = $rows->fetchAll();
$subtotal = array_sum(array_map(fn($r)=>$r['unit_price']*$r['quantity'],$allItems));
$shipping = ($subtotal >= FREE_SHIPPING_THRESHOLD || empty($allItems)) ? 0 : SHIPPING_COST;
$total    = $subtotal + $shipping;
$totalQty = array_sum(array_column($allItems,'quantity'));

echo json_encode([
    'success'        => true,
    'subtotal'       => number_format($subtotal,2),
    'shipping'       => $shipping,
    'total'          => number_format($total,2),
    'cart_total_qty' => $totalQty,
]);
