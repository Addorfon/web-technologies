<?php
$pageTitle = "Aviatour - Контакты";
require_once __DIR__ . "/includes/auth.php";

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $text = trim($_POST['message'] ?? '');

    if ($name === '' || $email === '' || $text === '') {
        $error = "Заполните все поля формы.";
    } else {
        $to = "admin@example.com";
        $subject = "Сообщение с сайта Aviatour";
        $body = "Имя: " . $name . "\nEmail: " . $email . "\n\n" . $text;
        $headers = "From: " . $email;

        if (@mail($to, $subject, $body, $headers)) {
            $message = "Сообщение отправлено.";
        } else {
            $error = "Почтовый сервер недоступен. Проверьте настройки mail().";
        }
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<section class="card">
    <h1>Контакты</h1>
    <p>Страница обратной связи с использованием почтового сервера.</p>

    <p><strong>Телефон:</strong> +7 (900) 000-00-00</p>
    <p><strong>Email:</strong> info@aviatour.local</p>

    <?php if ($message !== ''): ?><div class="notice success"><?php echo $message; ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="notice error"><?php echo $error; ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-row">
            <label for="name">Ваше имя</label>
            <input id="name" name="name" type="text" required>
        </div>
        <div class="form-row">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" required>
        </div>
        <div class="form-row">
            <label for="message">Сообщение</label>
            <textarea id="message" name="message" rows="6" required></textarea>
        </div>
        <button type="submit">Отправить</button>
    </form>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
