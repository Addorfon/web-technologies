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

// Не перебрасываем в корзину. Возвращаем пользователя туда, откуда он пришел (в каталог)
$redirectUrl = "products.php?added=1";
if (isset($_SERVER['HTTP_REFERER']) && strpos($_SERVER['HTTP_REFERER'], 'products.php') !== false) {
    $redirectUrl = $_SERVER['HTTP_REFERER'];
    // Добавим/обновим параметр added=1 для вывода сообщения, если нужно
    if (strpos($redirectUrl, 'added=1') === false) {
        $redirectUrl .= (parse_url($redirectUrl, PHP_URL_QUERY) ? '&' : '?') . 'added=1';
    }
}

header("Location: " . $redirectUrl);
exit;
