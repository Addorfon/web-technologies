<?php
$pageTitle = "Aviatour - Личный кабинет";
require_once __DIR__ . "/includes/auth.php";
require_auth();

$userId = (int)$_SESSION['user_id'];
$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $newEmail = trim($_POST['email'] ?? '');
    $file = $_FILES['photo'] ?? null;
    
    if ($newEmail === '') {
        $error = "Поле E-mail не может быть пустым.";
    } else {
        $photoPath = null;
        if (!empty($file['name'])) {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = array('jpg', 'jpeg', 'png', 'webp', 'gif');

            if (!in_array($ext, $allowed, true)) {
                $error = "Недопустимый формат фото.";
            } else {
                $newName = "user_" . time() . "_" . mt_rand(100, 999) . "." . $ext;
                $target = __DIR__ . "/uploads/" . $newName;
                
                if (!is_dir(__DIR__ . "/uploads")) {
                    mkdir(__DIR__ . "/uploads", 0777, true);
                }

                if (move_uploaded_file($file['tmp_name'], $target)) {
                    $photoPath = "uploads/" . $newName;
                } else {
                    $error = "Не удалось загрузить фото.";
                }
            }
        }
        
        if ($error === '') {
            try {
                if ($photoPath) {
                    $updStmt = $conn->prepare("UPDATE users SET email = ?, photo = ? WHERE id = ?");
                    $updStmt->bind_param("ssi", $newEmail, $photoPath, $userId);
                } else {
                    $updStmt = $conn->prepare("UPDATE users SET email = ? WHERE id = ?");
                    $updStmt->bind_param("si", $newEmail, $userId);
                }
                
                if ($updStmt->execute()) {
                    $message = "Профиль успешно обновлен!";
                } else {
                    $error = "Ошибка при обновлении профиля: " . $updStmt->error;
                }
                $updStmt->close();
            } catch (Exception $e) {
                $error = "Произошла ошибка: " . $e->getMessage();
            }
        }
    }
}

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
        
        <hr style="margin: 20px 0;">
        <button id="toggleEditBtn" class="button" style="margin-bottom: 15px;" onclick="document.getElementById('editProfileForm').style.display = document.getElementById('editProfileForm').style.display === 'none' ? 'block' : 'none';">Редактировать профиль</button>
        
        <div id="editProfileForm" style="display: <?php echo (!empty($message) || !empty($error)) ? 'block' : 'none'; ?>;">
            <h2>Редактирование профиля</h2>
            
            <?php if (!empty($message)): ?><div class="notice success"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
            <?php if (!empty($error)): ?><div class="notice error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="update_profile" value="1">
                <div class="form-row">
                    <label for="email">E-mail</label>
                    <input id="email" name="email" type="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="form-row">
                    <label for="photo">Новое фото (опционально)</label>
                    <input id="photo" name="photo" type="file" accept="image/*">
                </div>
                <button type="submit" class="button">Сохранить изменения</button>
            </form>
        </div>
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
