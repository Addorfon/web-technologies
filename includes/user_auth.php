<?php
require_once __DIR__ . "/auth.php";

function register_user($conn, $data, $file)
{
    $login = trim($data['login'] ?? '');
    $password = trim($data['password'] ?? '');
    $regDate = trim($data['reg_date'] ?? '');
    $email = trim($data['email'] ?? '');

    if ($login === '' || $password === '' || $regDate === '' || $email === '') {
        return array(false, "Заполните все обязательные поля.");
    }

    $photoPath = null;
    if (!empty($file['name'])) {
        if (!is_dir(__DIR__ . "/../uploads")) {
            mkdir(__DIR__ . "/../uploads", 0777, true);
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = array('jpg', 'jpeg', 'png', 'webp', 'gif');

        if (!in_array($ext, $allowed, true)) {
            return array(false, "Недопустимый формат фото.");
        }

        $newName = "user_" . time() . "_" . mt_rand(100, 999) . "." . $ext;
        $target = __DIR__ . "/../uploads/" . $newName;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            return array(false, "Не удалось загрузить фото.");
        }

        $photoPath = "uploads/" . $newName;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO users (login, password_hash, reg_date, email, photo) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) {
        return array(false, "Ошибка подготовки запроса: " . $conn->error);
    }

    $stmt->bind_param("sssss", $login, $hash, $regDate, $email, $photoPath);
    $ok = $stmt->execute();
    $stmt->close();

    if (!$ok) {
        return array(false, "Не удалось зарегистрироваться: возможно, логин или email уже заняты.");
    }

    return array(true, "Регистрация завершена. Теперь можно войти в систему.");
}

function login_user($conn, $data)
{
    $login = trim($data['login'] ?? '');
    $password = trim($data['password'] ?? '');

    $stmt = $conn->prepare("SELECT id, login, password_hash FROM users WHERE login = ? LIMIT 1");
    if (!$stmt) {
        return array(false, "Ошибка подготовки запроса: " . $conn->error);
    }

    $stmt->bind_param("s", $login);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['user_login'] = $user['login'];
        return array(true, "");
    }

    return array(false, "Неверный логин или пароль.");
}
