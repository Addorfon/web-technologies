<?php
$pageTitle = "Aviatour - Галерея";
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/header.php";

$gallery = array(
    array("src" => "./assets/img/image1.png", "alt" => "Туристическое направление 2"),
    array("src" => "./assets/img/image2.png", "alt" => "Туристическое направление 3"),
    array("src" => "./assets/img/image3.png", "alt" => "Туристическое направление 2"),
    array("src" => "./assets/img/image4.png", "alt" => "Туристическое направление 3"),
    array("src" => "./assets/img/image5.png", "alt" => "Туристическое направление 2"),
    array("src" => "./assets/img/image6.png", "alt" => "Туристическое направление 2"),
    array("src" => "./assets/img/image7.png", "alt" => "Туристическое направление 2"),
    array("src" => "./assets/img/image8.png", "alt" => "Туристическое направление 2"),
    array("src" => "./assets/img/image9.png", "alt" => "Туристическое направление 2"),
    array("src" => "./assets/img/image10.png", "alt" => "Туристическое направление 2"),
    array("src" => "./assets/img/image11.png", "alt" => "Туристическое направление 2"),
    array("src" => "./assets/img/image12.png", "alt" => "Туристическое направление 2"),
);
?>

<section class="card">
    <h1>Галерея туров и направлений</h1>
    <p>Локальные изображения из проекта. Новые фото можно положить в папку assets/img.</p>
</section>

<section class="grid gallery">
    <?php foreach ($gallery as $photo): ?>
        <article class="card">
            <img src="<?php echo $photo['src']; ?>" alt="<?php echo $photo['alt']; ?>">
        </article>
    <?php endforeach; ?>
</section>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
