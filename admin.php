<?php
$pageTitle = "Панель администратора";
require_once __DIR__ . "/includes/db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$admin_login = 'admin';
$admin_pass  = 'admin';

if (isset($_POST['admin_login']) && isset($_POST['admin_password'])) {
    if ($_POST['admin_login'] === $admin_login && $_POST['admin_password'] === $admin_pass) {
        $_SESSION['is_admin'] = true;
        header("Location: admin.php");
        exit;
    } else {
        $login_error = "Неверный логин или пароль администратора.";
    }
}

if (isset($_GET['logout'])) {
    unset($_SESSION['is_admin']);
    header("Location: admin.php");
    exit;
}

require_once __DIR__ . "/includes/header.php";

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    ?>
    <section class="card">
        <h1>Вход в Панель управления</h1>
        <?php if (!empty($login_error)): ?>
            <div class="notice error"><?php echo htmlspecialchars($login_error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-row">
                <label>Логин администратора</label>
                <input type="text" name="admin_login" required>
            </div>
            <div class="form-row">
                <label>Пароль</label>
                <input type="password" name="admin_password" required>
            </div>
            <button type="submit">Войти</button>
        </form>
    </section>
    <?php
    require_once __DIR__ . "/includes/footer.php";
    exit;
}

if (isset($_POST['delete_order_id'])) {
    $delId = (int)$_POST['delete_order_id'];
    $conn->query("DELETE FROM order_items WHERE order_id = $delId");
    $conn->query("DELETE FROM orders WHERE id = $delId");
    $msg = "Заказ удален.";
}

if (isset($_POST['update_order_id'])) {
    $updId = (int)$_POST['update_order_id'];
    $updStatus = $conn->real_escape_string($_POST['status']);
    $conn->query("UPDATE orders SET status = '$updStatus' WHERE id = $updId");
    $msg = "Статус заказа обновлен.";
}

$selected_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if (isset($_POST['update_user_id']) && $selected_user_id > 0) {
    $updUid = (int)$_POST['update_user_id'];
    $updLogin = $conn->real_escape_string(trim($_POST['user_login']));
    $updEmail = $conn->real_escape_string(trim($_POST['user_email']));

    $conn->query("UPDATE users SET login = '$updLogin', email = '$updEmail' WHERE id = $updUid");
    $msg = "Данные клиента обновлены.";
}

if (isset($_POST['block_user_id']) && $selected_user_id > 0) {
    $blkUid = (int)$_POST['block_user_id'];
    // В случае отсутствия поля is_blocked добавляем его
    $conn->query("ALTER TABLE users ADD COLUMN IF NOT EXISTS is_blocked TINYINT(1) DEFAULT 0");
    $conn->query("UPDATE users SET is_blocked = 1 WHERE id = $blkUid");
    $msg = "Пользователь заблокирован.";
}

if (isset($_POST['add_order']) && $selected_user_id > 0) {
    $conn->query("INSERT INTO orders (user_id, status) VALUES ($selected_user_id, 'new')");
    $msg = "Новый заказ добавлен.";
}

$users = array();
$uRes = $conn->query("SELECT id, login, email FROM users ORDER BY login");
if ($uRes) {
    while ($row = $uRes->fetch_assoc()) {
        $users[] = $row;
    }
}

$selected_user_details = null;
if ($selected_user_id > 0) {
    $suRes = $conn->query("SELECT * FROM users WHERE id = $selected_user_id");
    if ($suRes) {
        $selected_user_details = $suRes->fetch_assoc();
    }
}
?>

<section class="card">
    <div style="display:flex; justify-content:space-between; align-items:center;">
        <h1>Административная панель</h1>
        <a href="admin.php?logout=1" class="btn" style="background:#d9534f; color:#fff; padding:5px 10px; text-decoration:none; border-radius:4px;">Выйти</a>
    </div>

    <?php if (!empty($msg)): ?>
        <div class="notice success"><?php echo $msg; ?></div>
    <?php endif; ?>

    <form method="GET" style="margin-bottom: 20px;">
        <label>Выберите клиента для просмотра заказов:</label>
        <select name="user_id" onchange="this.form.submit()">
            <option value="0">--- Выберите клиента ---</option>
            <?php foreach ($users as $u): ?>
                <option value="<?php echo $u['id']; ?>" <?php if ($selected_user_id == $u['id']) echo 'selected'; ?>>
                    <?php echo htmlspecialchars($u['login']); ?> (<?php echo htmlspecialchars($u['email']); ?>)
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if ($selected_user_id > 0 && $selected_user_details): ?>
        <div style="background: #f9f9f9; padding: 15px; border: 1px solid #ddd; margin-bottom: 20px; border-radius: 4px;">
            <h3>Редактировать данные клиента</h3>
            <div style="display: flex; gap: 20px; align-items: flex-end;">
                <form method="POST" id="user-details-form" style="display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap;">
                    <input type="hidden" name="update_user_id" value="<?php echo $selected_user_id; ?>">
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: bold; margin-bottom: 5px;">Логин</label>
                        <input type="text" id="user_login" name="user_login" value="<?php echo htmlspecialchars($selected_user_details['login']); ?>" required style="padding: 5px; width: 200px; background: #eee;" readonly>
                    </div>
                    <div>
                        <label style="display: block; font-size: 12px; font-weight: bold; margin-bottom: 5px;">E-mail</label>
                        <input type="email" id="user_email" name="user_email" value="<?php echo htmlspecialchars($selected_user_details['email']); ?>" required style="padding: 5px; width: 250px; background: #eee;" readonly>
                    </div>
                    
                    <button type="button" id="btn_edit" onclick="enableEdit()" style="padding: 6px 12px; background: #f0ad4e; color: white; border: none; border-radius: 4px; cursor: pointer;">Обновить</button>
                    <button type="submit" id="btn_save" style="padding: 6px 12px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; display: none;">Сохранить</button>
                    <button type="button" id="btn_cancel" onclick="cancelEdit()" style="padding: 6px 12px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; display: none;">Отменить</button>
                </form>

                <form method="POST" style="margin:0;" onsubmit="return confirm('Вы уверены, что хотите заблокировать этого клиента?');">
                    <input type="hidden" name="block_user_id" value="<?php echo $selected_user_id; ?>">
                    <button type="submit" style="padding: 6px 12px; background: #d9534f; color: white; border: none; border-radius: 4px; cursor: pointer;">Заблокировать пользователя</button>
                </form>
            </div>
            
            <script>
                const origLogin = "<?php echo addslashes($selected_user_details['login']); ?>";
                const origEmail = "<?php echo addslashes($selected_user_details['email']); ?>";

                function enableEdit() {
                    document.getElementById('user_login').removeAttribute('readonly');
                    document.getElementById('user_login').style.background = '#fff';
                    document.getElementById('user_email').removeAttribute('readonly');
                    document.getElementById('user_email').style.background = '#fff';
                    document.getElementById('btn_edit').style.display = 'none';
                    document.getElementById('btn_save').style.display = 'inline-block';
                    document.getElementById('btn_cancel').style.display = 'inline-block';
                }

                function cancelEdit() {
                    document.getElementById('user_login').setAttribute('readonly', 'readonly');
                    document.getElementById('user_login').style.background = '#eee';
                    document.getElementById('user_login').value = origLogin;
                    document.getElementById('user_email').setAttribute('readonly', 'readonly');
                    document.getElementById('user_email').style.background = '#eee';
                    document.getElementById('user_email').value = origEmail;
                    document.getElementById('btn_edit').style.display = 'inline-block';
                    document.getElementById('btn_save').style.display = 'none';
                    document.getElementById('btn_cancel').style.display = 'none';
                }
            </script>
        </div>

        <div style="display:flex; justify-content:space-between; align-items:center; margin-top:20px;">
            <h2>Заказы клиента</h2>
            <form method="POST" style="margin:0;">
                <input type="hidden" name="add_order" value="1">
                <button type="submit" style="background:#5cb85c; color:#fff; padding:5px 10px; border-radius:4px; border:none; cursor:pointer;">+ Создать заказ</button>
            </form>
        </div>
        <?php
        $ordersQuery = "
            SELECT o.id, o.status, o.created_at, SUM(oi.quantity * oi.price) as total_price
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE o.user_id = $selected_user_id
            GROUP BY o.id
            ORDER BY o.created_at DESC
        ";
        $oRes = $conn->query($ordersQuery);

        if ($oRes && $oRes->num_rows > 0):
        ?>
            <table style="width:100%; border-collapse: collapse;">
                <thead>
                    <tr style="background:#f4f4f4;">
                        <th style="padding:10px; border:1px solid #ddd;">№ заказа</th>
                        <th style="padding:10px; border:1px solid #ddd;">Дата</th>
                        <th style="padding:10px; border:1px solid #ddd;">Сумма (руб.)</th>
                        <th style="padding:10px; border:1px solid #ddd;">Статус</th>
                        <th style="padding:10px; border:1px solid #ddd;">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($ord = $oRes->fetch_assoc()): ?>
                        <tr>
                            <td style="padding:10px; border:1px solid #ddd; text-align:center;"><?php echo $ord['id']; ?></td>
                            <td style="padding:10px; border:1px solid #ddd; text-align:center;"><?php echo $ord['created_at']; ?></td>
                            <td style="padding:10px; border:1px solid #ddd; text-align:center;"><?php echo number_format($ord['total_price'], 2); ?></td>
                            <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                                <form method="POST" style="margin:0; display:inline-flex; align-items:center;">
                                    <input type="hidden" name="update_order_id" value="<?php echo $ord['id']; ?>">
                                    <select name="status" style="margin-right:5px; padding:3px;">
                                        <option value="new" <?php echo $ord['status'] === 'new' ? 'selected' : ''; ?>>Создан</option>
                                        <option value="paid" <?php echo $ord['status'] === 'paid' ? 'selected' : ''; ?>>Оплачен</option>
                                        <option value="completed" <?php echo $ord['status'] === 'completed' ? 'selected' : ''; ?>>Завершен</option>
                                        <?php if (!in_array($ord['status'], ['new', 'paid', 'completed'])): ?>
                                            <option value="<?php echo htmlspecialchars($ord['status']); ?>" selected><?php echo htmlspecialchars($ord['status']); ?></option>
                                        <?php endif; ?>
                                    </select>
                                    <button type="submit" style="padding:3px 8px; font-size:12px;">Обновить</button>
                                </form>
                            </td>
                            <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                                <form method="POST" style="margin:0;" onsubmit="return confirm('Удалить заказ?');">
                                    <input type="hidden" name="delete_order_id" value="<?php echo $ord['id']; ?>">
                                    <button type="submit" style="background:#d9534f; color:#fff; padding:3px 8px; font-size:12px;">Удалить</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>У данного клиента нет заказов.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>