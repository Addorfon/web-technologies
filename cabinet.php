<?php
$pageTitle = "Aviatour - Личный кабинет";
require_once __DIR__ . "/includes/auth.php";
require_auth();

$userId = (int)$_SESSION['user_id'];

$stmtUser = $conn->prepare("SELECT login, reg_date, email, photo FROM users WHERE id = ? LIMIT 1");
$stmtUser->bind_param("i", $userId);
$stmtUser->execute();
$userRes = $stmtUser->get_result();
$user = $userRes ? $userRes->fetch_assoc() : null;
$stmtUser->close();

$sqlOrders = "SELECT o.id, o.created_at, o.status,
              COALESCE(SUM(oi.quantity * oi.price), 0) AS total
              FROM orders o
              LEFT JOIN order_items oi ON oi.order_id = o.id
              WHERE o.user_id = ?
              GROUP BY o.id, o.created_at, o.status
              ORDER BY o.id DESC";

$stmtOrders = $conn->prepare($sqlOrders);
$stmtOrders->bind_param("i", $userId);
$stmtOrders->execute();
$orders = $stmtOrders->get_result();

require_once __DIR__ . "/includes/header.php";
?>

<section class="card">
    <h1>Личный кабинет</h1>
    <?php if ($user): ?>
        <p><strong>Логин:</strong> <?php echo htmlspecialchars($user['login']); ?></p>
        <p><strong>E-mail:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
        <p><strong>Дата регистрации:</strong> <?php echo htmlspecialchars($user['reg_date']); ?></p>
        <?php if (!empty($user['photo'])): ?>
            <p><img src="<?php echo htmlspecialchars($user['photo']); ?>" alt="Фото пользователя" style="width:120px;border-radius:10px;"></p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section class="card">
    <h2>Мои бронирования</h2>
    <?php if ($orders && $orders->num_rows > 0): ?>
        <div class="table-wrap">
            <table>
                <tr><th>ID брони</th><th>Дата</th><th>Статус</th><th>Сумма</th></tr>
                <?php while ($order = $orders->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo $order['id']; ?></td>
                        <td><?php echo $order['created_at']; ?></td>
                        <td><?php echo htmlspecialchars($order['status']); ?></td>
                        <td><?php echo number_format((float)$order['total'], 2, '.', ' '); ?> руб.</td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>
    <?php else: ?>
        <p>У вас пока нет оформленных бронирований.</p>
    <?php endif; ?>
</section>

<?php
$stmtOrders->close();
require_once __DIR__ . "/includes/footer.php";
?>
