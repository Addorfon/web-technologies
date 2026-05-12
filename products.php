<?php
$pageTitle = "Aviatour - Туры";
require_once __DIR__ . "/includes/auth.php";

function get_tour_image_src($tourName)
{
    $map = array(
        'Тур в Стамбул' => 'assets/img/image12.png',
        'Пляжный тур в Хургаду' => 'assets/img/image9.png',
        'Уикенд в Санкт-Петербурге' => 'assets/img/image5.png',
        'Тур в Анталию' => 'assets/img/image3.png',
        'Каир и пирамиды' => 'assets/img/image1.png'
    );

    if (isset($map[$tourName])) {
        return $map[$tourName];
    }

    $images = glob(__DIR__ . "/assets/img/*.{png,jpg,jpeg,webp,gif}", GLOB_BRACE);

    if (!empty($images)) {
        return "assets/img/" . basename($images[0]);
    }

    return "../photo1.jpg";
}

$q = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');

$sql = "SELECT id, name, category, description, price FROM products WHERE 1=1";
$params = array();
$types = "";

if ($q !== '') {
    $sql .= " AND (name LIKE ? OR description LIKE ?)";
    $like = "%" . $q . "%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

if ($category !== '') {
    $sql .= " AND category = ?";
    $params[] = $category;
    $types .= "s";
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
if ($stmt && !empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$products = false;
if ($stmt) {
    $stmt->execute();
    $products = $stmt->get_result();
}

$catResult = $conn->query("SELECT DISTINCT category FROM products ORDER BY category");
$categories = array();
if ($catResult) {
    while ($c = $catResult->fetch_assoc()) {
        $categories[] = $c['category'];
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<section class="card">
    <h1>Каталог туров</h1>
    
    <?php if (isset($_GET['added']) && $_GET['added'] == 1): ?>
        <div class="notice success">Тур успешно добавлен в корзину!</div>
    <?php endif; ?>

    <form method="GET" class="grid">
        <div class="form-row">
            <label for="q">Поиск</label>
            <input id="q" type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Название тура или описание">
        </div>
        <div class="form-row">
            <label for="category">Тип тура</label>
            <select id="category" name="category">
                <option value="">Все типы</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>><?php echo htmlspecialchars($cat); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-row">
            <label>&nbsp;</label>
            <button type="submit">Применить</button>
        </div>
    </form>
</section>

<section class="grid">
    <?php if ($products && $products->num_rows > 0): ?>
        <?php while ($p = $products->fetch_assoc()): ?>
            <article class="card">
                <img class="product-image" src="<?php echo htmlspecialchars(get_tour_image_src($p['name'])); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
                <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                <p><span class="badge"><?php echo htmlspecialchars($p['category']); ?></span></p>
                <p><?php echo htmlspecialchars($p['description']); ?></p>
                <p><strong><?php echo number_format((float)$p['price'], 2, '.', ' '); ?> руб.</strong></p>
                <a class="button button-book" href="add_to_cart.php?id=<?php echo $p['id']; ?>">Забронировать</a>
            </article>
        <?php endwhile; ?>
    <?php else: ?>
        <section class="card"><p>По вашему запросу туры не найдены.</p></section>
    <?php endif; ?>
</section>

<?php
if ($stmt) {
    $stmt->close();
}
require_once __DIR__ . "/includes/footer.php";
?>
