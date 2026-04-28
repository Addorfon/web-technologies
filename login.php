<?php
$pageTitle = "Aviatour - Авторизация";
require_once __DIR__ . "/includes/user_auth.php";

if (is_authorized()) {
    header("Location: cabinet.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    list($ok, $text) = login_user($conn, $_POST);
    if ($ok) {
        header("Location: cabinet.php");
        exit;
    }

    $error = $text;
}

require_once __DIR__ . "/includes/header.php";
?>

<section class="card">
    <h1>Авторизация</h1>
    <p>Для входа используйте логин и пароль.</p>

    <?php if ($error !== ''): ?><div class="notice error"><?php echo $error; ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-row">
            <label for="login">Логин</label>
            <input id="login" name="login" type="text" required>
        </div>
        <div class="form-row">
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" required>
        </div>
        <button type="submit">Войти</button>
    </form>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
