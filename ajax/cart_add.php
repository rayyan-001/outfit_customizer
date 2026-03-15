<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

if (!isLoggedIn()) { echo json_encode(['success'=>false,'message'=>'Please login to add items to cart.']); exit; }

$productId = (int)($_POST['product_id'] ?? 0);
$custId    = (int)($_POST['customization_id'] ?? 0) ?: null;
$qty       = max(1,(int)($_POST['quantity'] ?? 1));

if (!$productId) { echo json_encode(['success'=>false,'message'=>'Invalid product.']); exit; }

$pdo = getDB();
$prod = $pdo->prepare("SELECT id,base_price FROM products WHERE id=? AND status='active'");
$prod->execute([$productId]);
$product = $prod->fetch();
if (!$product) { echo json_encode(['success'=>false,'message'=>'Product not found.']); exit; }

// Check if already in cart (no customization)
if (!$custId) {
    $exists = $pdo->prepare("SELECT id,quantity FROM cart WHERE user_id=? AND product_id=? AND customization_id IS NULL");
    $exists->execute([$_SESSION['user_id'],$productId]);
    $row = $exists->fetch();
    if ($row) {
        $pdo->prepare("UPDATE cart SET quantity=quantity+? WHERE id=?")->execute([$qty,$row['id']]);
    } else {
        $pdo->prepare("INSERT INTO cart (user_id,product_id,customization_id,quantity,unit_price) VALUES (?,?,?,?,?)")
            ->execute([$_SESSION['user_id'],$productId,null,$qty,$product['base_price']]);
    }
} else {
    $pdo->prepare("INSERT INTO cart (user_id,product_id,customization_id,quantity,unit_price) VALUES (?,?,?,?,?)")
        ->execute([$_SESSION['user_id'],$productId,$custId,$qty,$product['base_price']]);
}

$cartCount = getCartCount();
echo json_encode(['success'=>true,'cart_count'=>$cartCount,'message'=>'Added to cart!']);
