<?php
$sourceFile = 'C:\Users\Arezlv\.gemini\antigravity\brain\55d72133-f787-4de6-bdc7-b4f41f0ad6af\media__1777669046942.png';
$destFile = 'c:\xampp\htdocs\lostandfound\uploads\logo.png';

$imgData = file_get_contents($sourceFile);
$img = imagecreatefromstring($imgData);

if (!$img) {
    die('Failed to load image');
}

$width = imagesx($img);
$height = imagesy($img);

$newImg = imagecreatetruecolor($width, $height);
imagealphablending($newImg, false);
imagesavealpha($newImg, true);
$transparent = imagecolorallocatealpha($newImg, 255, 255, 255, 127);
imagefilledrectangle($newImg, 0, 0, $width, $height, $transparent);

$tolerance = 50;

for ($x = 0; $x < $width; $x++) {
    for ($y = 0; $y < $height; $y++) {
        $rgb = imagecolorat($img, $x, $y);
        $colors = imagecolorsforindex($img, $rgb);
        
        if ($colors['red'] >= 255 - $tolerance && 
            $colors['green'] >= 255 - $tolerance && 
            $colors['blue'] >= 255 - $tolerance) {
            imagesetpixel($newImg, $x, $y, $transparent);
        } else {
            $color = imagecolorallocatealpha($newImg, $colors['red'], $colors['green'], $colors['blue'], $colors['alpha']);
            imagesetpixel($newImg, $x, $y, $color);
        }
    }
}

imagepng($newImg, $destFile);
imagedestroy($img);
imagedestroy($newImg);
echo 'Done';
?>
