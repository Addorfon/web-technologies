<?php
session_start();

$characters = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$captcha_string = '';
for ($i = 0; $i < 5; $i++) {
    $captcha_string .= $characters[rand(0, strlen($characters) - 1)];
}

$_SESSION['captcha'] = $captcha_string;

$width = 120;
$height = 40;
$image = imagecreate($width, $height);

$bg_color = imagecolorallocate($image, 240, 240, 240);
$text_color = imagecolorallocate($image, 50, 50, 50); 
$line_color = imagecolorallocate($image, 150, 150, 150);
$pixel_color = imagecolorallocate($image, 100, 100, 100); 

for ($i = 0; $i < 5; $i++) {
    imageline($image, 0, rand() % $height, $width, rand() % $height, $line_color);
}
for ($i = 0; $i < 500; $i++) {
    imagesetpixel($image, rand() % $width, rand() % $height, $pixel_color);
}

$font_size = 5; 
imagestring($image, $font_size, 35, 12, $captcha_string, $text_color);

$large_width = 240; 
$large_height = 80;
$large_image = imagecreate($large_width, $large_height);
imagecopyresized($large_image, $image, 0, 0, 0, 0, $large_width, $large_height, $width, $height);

header('Content-type: image/png');
imagepng($large_image);

imagedestroy($image);
imagedestroy($large_image);
?>