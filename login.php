<?php
$pageTitle = "Aviatour - Авторизация";
require_once __DIR__ . "/includes/user_auth.php";

if (is_authorized()) {
    header("Location: cabinet.php");
    exit;
}

$validation_error = "";
$db_error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($ok, $text, $isCritical) = array_pad(login_user($conn, $_POST), 3, false);
    if ($ok) {
        header("Location: cabinet.php");
        exit;
    }

    if ($isCritical) {
        $db_error = $text;
    } else {
        $validation_error = $text;
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<section class="card">
    <h1>Авторизация</h1>
    <p>Для входа используйте логин и пароль.</p>

    <?php if ($validation_error !== ''): ?><div class="notice error">Пользовательская ошибка: <?php echo $validation_error; ?></div><?php endif; ?>
    <?php if ($db_error !== ''): ?><div class="notice error" style="background-color: #f88; color: #fff;">Диагностика БД: <?php echo $db_error; ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-row">
            <label for="login">Логин</label>
            <input id="login" name="login" type="text">
        </div>
        <div class="form-row">
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password">
        </div>
        <button type="submit">Войти</button>
    </form>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
