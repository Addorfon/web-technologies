<?php
$pageTitle = "Aviatour - Бронирование";
require_once __DIR__ . "/includes/auth.php";

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
}

$message = "";
if (isset($_GET['message']) && $_GET['message'] === 'deleted') {
    $message = "Тур удален из корзины.";
}
$error = "";

if (isset($_GET['remove'])) {
    $removeId = (int)$_GET['remove'];
    if (isset($_SESSION['cart'][$removeId])) {
        unset($_SESSION['cart'][$removeId]);
        header("Location: cart.php?message=deleted");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    $qty = $_POST['qty'] ?? array();
    $newCart = array();

    foreach ($qty as $id => $count) {
        $productId = (int)$id;
        $quantity = (int)$count;
        if ($productId > 0 && $quantity > 0) {
            $newCart[$productId] = $quantity;
        }
    }

    $_SESSION['cart'] = $newCart;
    $message = "Список бронирования обновлен.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    require_auth();

    if (empty($_SESSION['cart'])) {
        $error = "Список бронирования пуст.";
    } else {
        $userId = (int)$_SESSION['user_id'];
        $ids = array_keys($_SESSION['cart']);
        $ids = array_map('intval', $ids);

        $products = array();
        if (!empty($ids)) {
            $sqlProducts = "SELECT id, price FROM products WHERE id IN (" . implode(',', $ids) . ")";
            $resProducts = $conn->query($sqlProducts);
            while ($row = $resProducts->fetch_assoc()) {
                $products[(int)$row['id']] = (float)$row['price'];
            }
        }

        $conn->begin_transaction();

        try {
            $stmtOrder = $conn->prepare("INSERT INTO orders (user_id, status) VALUES (?, 'new')");
            $stmtOrder->bind_param("i", $userId);
            $stmtOrder->execute();
            $orderId = $stmtOrder->insert_id;
            $stmtOrder->close();

            $stmtItem = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");

            foreach ($_SESSION['cart'] as $productId => $quantity) {
                $pid = (int)$productId;
                $qtyValue = (int)$quantity;
                if (!isset($products[$pid])) {
                    continue;
                }
                $price = $products[$pid];
                $stmtItem->bind_param("iiid", $orderId, $pid, $qtyValue, $price);
                $stmtItem->execute();
            }

            $stmtItem->close();
            $conn->commit();
            $_SESSION['cart'] = array();
            $message = "Бронирование успешно оформлено.";
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Не удалось оформить бронирование.";
        }
    }
}

$items = array();
$total = 0.0;
if (!empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $ids = array_map('intval', $ids);
    $sql = "SELECT id, name, price FROM products WHERE id IN (" . implode(',', $ids) . ")";
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $id = (int)$row['id'];
            $qty = (int)$_SESSION['cart'][$id];
            $sum = $qty * (float)$row['price'];
            $total += $sum;
            $items[] = array(
                'id' => $id,
                'name' => $row['name'],
                'price' => (float)$row['price'],
                'qty' => $qty,
                'sum' => $sum
            );
        }
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<section class="card">
    <h1>Корзина бронирования</h1>
    <p>Это временное хранилище выбранных туров перед оформлением заказа.</p>

    <?php if ($message !== ''): ?><div class="notice success"><?php echo $message; ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="notice error"><?php echo $error; ?></div><?php endif; ?>

    <?php if (empty($items)): ?>
        <p>Список бронирования пуст. Перейдите в <a href="products.php">каталог туров</a>.</p>
    <?php else: ?>
        <form method="POST">
            <div class="table-wrap">
                <table>
                    <tr>
                        <th>Тур</th>
                        <th>Цена</th>
                        <th>Количество мест</th>
                        <th>Сумма</th>
                        <th>Действие</th>
                    </tr>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo number_format($item['price'], 2, '.', ' '); ?> руб.</td>
                            <td><input style="width:90px" type="number" min="1" name="qty[<?php echo $item['id']; ?>]" value="<?php echo $item['qty']; ?>"></td>
                            <td><?php echo number_format($item['sum'], 2, '.', ' '); ?> руб.</td>
                            <td><a href="cart.php?remove=<?php echo $item['id']; ?>" style="background-color: #e74c3c; color: white; padding: 6px 12px; text-decoration: none; border-radius: 4px; display: inline-block;">Удалить</a></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <p><strong>Итого: <?php echo number_format($total, 2, '.', ' '); ?> руб.</strong></p>
            <button type="submit" name="update_cart">Обновить список</button>
            <button type="submit" name="checkout">Оформить бронирование</button>
        </form>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
