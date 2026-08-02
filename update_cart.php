<?php
require_once __DIR__ . '/connect.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Требуется авторизация'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Метод не поддерживается'], JSON_UNESCAPED_UNICODE);
    exit;
}

$productId = (int)($_POST['product_id'] ?? 0);
$newQuantity = (int)($_POST['quantity'] ?? 0);
if ($productId <= 0 || $newQuantity < 1) {
    http_response_code(422);
    echo json_encode(['success' => false, 'message' => 'Некорректные данные'], JSON_UNESCAPED_UNICODE);
    exit;
}

$productStmt = $db->dbs->prepare("SELECT id, price, hranitsya, status FROM products WHERE id = :id");
$productStmt->execute(['id' => $productId]);
$product = $productStmt->fetch(PDO::FETCH_ASSOC);
if (!$product || $product['status'] !== 'Продажа') {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Товар недоступен'], JSON_UNESCAPED_UNICODE);
    exit;
}
if ($newQuantity > (int)$product['hranitsya']) {
    http_response_code(422);
    echo json_encode([
        'success' => false,
        'message' => 'Недостаточно товара на складе',
        'available' => (int)$product['hranitsya']
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}
$_SESSION['cart'][$productId] = $newQuantity;
$cartIds = array_values(array_filter(array_map('intval', array_keys($_SESSION['cart'])), static function ($id) {
    return $id > 0;
}));
if (!$cartIds) {
    echo json_encode(['success' => true, 'item_total' => '0', 'total_price' => '0'], JSON_UNESCAPED_UNICODE);
    exit;
}

$placeholders = implode(',', array_fill(0, count($cartIds), '?'));
$stmt = $db->dbs->prepare("SELECT id, price FROM products WHERE status = 'Продажа' AND id IN ({$placeholders})");
$stmt->execute($cartIds);
$totalPrice = 0.0;
$itemTotal = (float)$product['price'] * $newQuantity;
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $cartProduct) {
    $totalPrice += (float)$cartProduct['price'] * (int)($_SESSION['cart'][(int)$cartProduct['id']] ?? 0);
}

echo json_encode([
    'success' => true,
    'item_total' => number_format($itemTotal, 2, ',', ' '),
    'total_price' => number_format($totalPrice, 2, ',', ' ')
], JSON_UNESCAPED_UNICODE);