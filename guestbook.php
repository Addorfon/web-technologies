<?php
$pageTitle = "Aviatour - Гостевая книга";
require_once __DIR__ . "/includes/auth.php";

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $author = trim($_POST['author'] ?? '');
    $text = trim($_POST['message'] ?? '');

    if ($author === '' || $text === '') {
        $error = "Заполните имя и сообщение.";
    } else {
        $stmt = $conn->prepare("INSERT INTO guestbook (author, message) VALUES (?, ?)");
        if ($stmt) {
            $stmt->bind_param("ss", $author, $text);
            if ($stmt->execute()) {
                $message = "Запись добавлена.";
            } else {
                $error = "Ошибка добавления записи.";
            }
            $stmt->close();
        }
    }
}

$entries = $conn->query("SELECT author, message, created_at FROM guestbook ORDER BY id DESC LIMIT 20");

require_once __DIR__ . "/includes/header.php";
?>

<section class="card">
    <h1>Гостевая книга</h1>
    <p>Дополнительный сервис сайта: пользователи оставляют отзывы и пожелания.</p>

    <?php if ($message !== ''): ?><div class="notice success"><?php echo $message; ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="notice error"><?php echo $error; ?></div><?php endif; ?>

    <form method="POST">
        <div class="form-row">
            <label for="author">Имя</label>
            <input id="author" name="author" type="text" required>
        </div>
        <div class="form-row">
            <label for="message">Сообщение</label>
            <textarea id="message" name="message" rows="4" required></textarea>
        </div>
        <button type="submit">Оставить запись</button>
    </form>
</section>

<section class="card">
    <h2>Последние записи</h2>
    <?php if ($entries && $entries->num_rows > 0): ?>
        <div class="table-wrap">
            <table>
                <tr><th>Автор</th><th>Сообщение</th><th>Дата</th></tr>
                <?php while ($entry = $entries->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($entry['author']); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($entry['message'])); ?></td>
                        <td><?php echo $entry['created_at']; ?></td>
                    </tr>
                <?php endwhile; ?>
            </table>
        </div>
    <?php else: ?>
        <p>Пока записей нет.</p>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
