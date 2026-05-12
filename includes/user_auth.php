<?php
require_once __DIR__ . "/auth.php";

function register_user($conn, $data, $file)
{
    $login = trim($data['login'] ?? '');
    $password = trim($data['password'] ?? '');
    $regDate = date('Y-m-d');
    $email = trim($data['email'] ?? '');

    $errors = [];
    if ($login === '') {
        $errors[] = "Поле 'Логин' не заполнено.";
    }
    if ($password === '') {
        $errors[] = "Поле 'Пароль' не заполнено.";
    }
    if ($email === '') {
        $errors[] = "Поле 'E-mail' не заполнено.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Неверный формат E-mail.";
    }

    if (!empty($errors)) {
        return array(false, implode("<br>", $errors), false);
    }

    $photoPath = null;
    if (!empty($file['name'])) {
        if (!is_dir(__DIR__ . "/../uploads")) {
            mkdir(__DIR__ . "/../uploads", 0777, true);
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = array('jpg', 'jpeg', 'png', 'webp', 'gif');

        if (!in_array($ext, $allowed, true)) {
            return array(false, "Недопустимый формат фото.", false);
        }

        $newName = "user_" . time() . "_" . mt_rand(100, 999) . "." . $ext;
        $target = __DIR__ . "/../uploads/" . $newName;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            return array(false, "Не удалось загрузить фото.", false);
        }

        $photoPath = "uploads/" . $newName;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $stmt = $conn->prepare("INSERT INTO us (login, password_hash, reg_date, email, photo) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            throw new Exception("Ошибка БД (подготовка запроса): " . mysqli_error($conn));
        }

        $stmt->bind_param("sssss", $login, $hash, $regDate, $email, $photoPath);
        $ok = $stmt->execute();
        
        if (!$ok) {
            throw new Exception("Ошибка БД (выполнение запроса): " . mysqli_error($conn));
        }
        $stmt->close();
    } catch (Exception $e) {
        return array(false, $e->getMessage(), true);
    }

    return array(true, "Регистрация завершена. Теперь можно войти в систему.", false);
}

function login_user($conn, $data)
{
    $login = trim($data['login'] ?? '');
    $password = trim($data['password'] ?? '');
    
    if ($login === '' || $password === '') {
        return array(false, "Поля логин и пароль обязательны.", false);
    }

    $stmt = $conn->prepare("SELECT id, login, password_hash FROM users WHERE login = ? LIMIT 1");
    if (!$stmt) {
        return array(false, "Ошибка БД: " . mysqli_error($conn), true);
    }

    $stmt->bind_param("s", $login);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_login'] = $user['login'];
        return array(true, "", false);
    }

    return array(false, "Неверный логин или пароль.", false);
}
