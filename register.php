<?php
$pageTitle = "Aviatour - Регистрация";
require_once __DIR__ . "/includes/user_auth.php";

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($ok, $text) = register_user($conn, $_POST, $_FILES['photo'] ?? array());
    if ($ok) {
        $message = $text;
    } else {
        $error = $text;
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<section class="card">
    <h1>Регистрация</h1>
    <p>Создайте учетную запись пользователя.</p>

    <?php if ($message !== ''): ?><div class="notice success"><?php echo $message; ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="notice error"><?php echo $error; ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-row">
            <label for="login">Логин</label>
            <input id="login" name="login" type="text" required>
        </div>
        <div class="form-row">
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" required>
        </div>
        <div class="form-row">
            <label for="reg_date">Дата регистрации</label>
            <input id="reg_date" name="reg_date" type="date" required>
        </div>
        <div class="form-row">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" required>
        </div>
        <div class="form-row">
            <label for="photo">Фото (необязательно)</label>
            <input id="photo" name="photo" type="file" accept="image/*">
        </div>
        <button type="submit">Зарегистрироваться</button>
    </form>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
