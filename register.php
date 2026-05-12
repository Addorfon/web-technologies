<?php
$pageTitle = "Aviatour - Регистрация";
require_once __DIR__ . "/includes/user_auth.php";

function userErrorHandler($errno, $errstr, $errfile, $errline, $vars = array()) {
    global $error;
    
    $dt = date("Y-m-d H:i:s (T)");
    
    $errortype = array(
        E_ERROR => 'Ошибка',
        E_USER_ERROR => 'Пользовательская ошибка',
        E_USER_WARNING => 'Пользовательское предупреждение',
        E_USER_NOTICE => 'Пользовательское уведомление'
    );
    
    $user_errors = array(E_USER_ERROR, E_USER_WARNING, E_USER_NOTICE);
    
    $err = "<errorentry>\n";
    $err .= "\t<datetime>" . $dt . "</datetime>\n";
    $err .= "\t<errornum>" . $errno . "</errornum>\n";
    $err .= "\t<errortype>" . (isset($errortype[$errno]) ? $errortype[$errno] : 'Неизвестно') . "</errortype>\n";
    $err .= "\t<errormsg>" . $errstr . "</errormsg>\n";
    $err .= "\t<scriptname>" . $errfile . "</scriptname>\n";
    $err .= "\t<scriptlinenum>" . $errline . "</scriptlinenum>\n";
    $err .= "</errorentry>\n\n";

    error_log($err, 3, __DIR__ . "/error_log.xml");

    if (in_array($errno, $user_errors)) {
        $error .= (isset($errortype[$errno]) ? $errortype[$errno] : 'Ошибка') . ": $errstr<br>";
    }

    return true;
}
set_error_handler("userErrorHandler");


$message = "";
$validation_error = "";
$db_error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $captcha_input = $_POST['captcha'] ?? '';
    $captcha_session = $_SESSION['captcha'] ?? '';
    
    if (empty($captcha_session) || strtolower($captcha_input) !== strtolower($captcha_session)) {
        $validation_error = "Проверка на робота провалена! Неверный код с картинки.";
    } else {
        unset($_SESSION['captcha']);
        
        list($ok, $text, $isCritical) = array_pad(register_user($conn, $_POST, $_FILES['photo'] ?? array()), 3, false);
        if ($ok) {
            $message = $text;
        } else {
            if ($isCritical) {
                $db_error = "Ошибка базы данных: " . $text;
                trigger_error("КРИТИЧЕСКАЯ ОШИБКА БАЗЫ ДАННЫХ: " . $text, E_USER_ERROR);
            } else {
                $validation_error = $text;
            }
        }
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<section class="card">
    <h1>Регистрация</h1>
    <p>Создайте учетную запись пользователя.</p>

    <?php if ($message !== ''): ?><div class="notice success"><?php echo $message; ?></div><?php endif; ?>
    <?php if ($validation_error !== ''): ?><div class="notice error">Пользовательская ошибка: <?php echo $validation_error; ?></div><?php endif; ?>
    <?php if ($db_error !== ''): ?><div class="notice error" style="background-color: #f88; color: #fff;">Диагностика БД: <?php echo $db_error; ?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-row">
            <label for="login">Логин</label>
            <input id="login" name="login" type="text">
        </div>
        <div class="form-row">
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password">
        </div>
        <div class="form-row">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email">
        </div>
        <div class="form-row">
            <label for="captcha">Введите код с картинки (защита от роботов)</label>
            <div style="margin-bottom: 10px;">
                <img src="captcha.php" alt="Капча" style="vertical-align: middle; border: 1px solid #ccc; border-radius: 4px; width: 180px; height: 60px;">
            </div>
            <input id="captcha" name="captcha" type="text">
        </div>
        <div class="form-row">
            <label for="photo">Фото (необязательно)</label>
            <input id="photo" name="photo" type="file" accept="image/*">
        </div>
        <button type="submit">Зарегистрироваться</button>
    </form>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
