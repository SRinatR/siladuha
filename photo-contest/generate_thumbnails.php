<?php
// public_html/photo-contest/generate_thumbnails.php

$sourceDir = __DIR__ . '/assets/media/studio'; // Где лежат оригиналы
$thumbsDir = __DIR__ . '/assets/media/studio/thumbnails'; // Куда складывать миниатюры

// Если папки нет — создаём
if (!is_dir($thumbsDir)) {
    mkdir($thumbsDir, 0755, true);
}

// Все изображения
$images = glob($sourceDir . '/*.{jpg,jpeg,png}', GLOB_BRACE);

foreach ($images as $imagePath) {
    $filename = basename($imagePath);
    $thumbPath = $thumbsDir . '/' . $filename;

    // Если миниатюра уже есть — пропускаем
    if (file_exists($thumbPath)) continue;

    $img = null;
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if ($ext === 'jpg' || $ext === 'jpeg') {
        $img = imagecreatefromjpeg($imagePath);
    } elseif ($ext === 'png') {
        $img = imagecreatefrompng($imagePath);
    }

    if (!$img) continue;

    $width = imagesx($img);
    $height = imagesy($img);

    $newWidth = 600; // Ширина миниатюры
    $newHeight = intval($height * $newWidth / $width);

    $thumb = imagecreatetruecolor($newWidth, $newHeight);

    imagecopyresampled($thumb, $img, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

    if ($ext === 'jpg' || $ext === 'jpeg') {
        imagejpeg($thumb, $thumbPath, 85); // Качество 85%
    } elseif ($ext === 'png') {
        imagepng($thumb, $thumbPath, 6);
    }

    imagedestroy($img);
    imagedestroy($thumb);
}

echo "Миниатюры созданы!";
?>
