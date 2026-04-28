<?php
require_once __DIR__ . "/includes/auth.php";

$productId = (int)($_GET['id'] ?? 0);
if ($productId <= 0) {
    header("Location: products.php");
    exit;
}

$check = $conn->prepare("SELECT id FROM products WHERE id = ?");
$check->bind_param("i", $productId);
$check->execute();
$res = $check->get_result();

if (!$res || $res->num_rows === 0) {
    $check->close();
    header("Location: products.php");
    exit;
}
$check->close();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

if (!isset($_SESSION['cart'][$productId])) {
    $_SESSION['cart'][$productId] = 0;
}

$_SESSION['cart'][$productId]++;

header("Location: cart.php");
exit;
