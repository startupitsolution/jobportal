<?php

/**
 * Generate all branding assets (site logo, favicon, Android launcher icons,
 * Flutter splash asset) from a single source image.
 *
 * Usage: php scripts/apply_branding_assets.php "C:/path/to/logo.png"
 */

$src = $argv[1] ?? null;
if (!$src || !is_file($src)) {
    fwrite(STDERR, "Usage: php scripts/apply_branding_assets.php <source-image>\n");
    exit(1);
}

$root = dirname(__DIR__);
$repoRoot = dirname($root);

$img = imagecreatefrompng($src) ?: imagecreatefromjpeg($src) ?: imagecreatefromwebp($src);
if (!$img) {
    fwrite(STDERR, "Could not decode source image (need png/jpg/webp).\n");
    exit(1);
}
$sw = imagesx($img);
$sh = imagesy($img);
echo "Source: {$sw}x{$sh}\n";

function saveResized($img, int $sw, int $sh, int $size, string $dest): void
{
    $dst = imagecreatetruecolor($size, $size);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefill($dst, 0, 0, $transparent);
    imagecopyresampled($dst, $img, 0, 0, 0, 0, $size, $size, $sw, $sh);
    @mkdir(dirname($dest), 0755, true);
    imagepng($dst, $dest, 6);
    imagedestroy($dst);
    echo "Wrote {$dest} ({$size}px)\n";
}

// 1. Website logo — cap at 512px, keeps transparency
saveResized($img, $sw, $sh, min(512, $sw), $root . '/storage/app/public/branding/site-logo.png');

// 2. Website favicon (PNG, referenced via site_favicon setting)
saveResized($img, $sw, $sh, 256, $root . '/storage/app/public/branding/site-favicon.png');

// 3. public/favicon.ico — real ICO container holding a 48px PNG (fallback when no setting)
$icoPng = $root . '/storage/app/public/branding/favicon-48.png';
saveResized($img, $sw, $sh, 48, $icoPng);
$pngData = file_get_contents($icoPng);
$ico = pack('vvv', 0, 1, 1)                                // ICO header
    . pack('CCCCvvVV', 48, 48, 0, 0, 1, 32, strlen($pngData), 22)
    . $pngData;
file_put_contents($root . '/public/favicon.ico', $ico);
echo "Wrote {$root}/public/favicon.ico\n";
unlink($icoPng);

// 4. Android launcher icons (ic_launcher.png per density bucket)
$densities = ['mdpi' => 48, 'hdpi' => 72, 'xhdpi' => 96, 'xxhdpi' => 144, 'xxxhdpi' => 192];
foreach ($densities as $bucket => $px) {
    saveResized($img, $sw, $sh, $px, $repoRoot . "/mobile/android/app/src/main/res/mipmap-{$bucket}/ic_launcher.png");
}

// 5. Flutter bundled asset for splash/login branding
saveResized($img, $sw, $sh, 512, $repoRoot . '/mobile/assets/branding/logo.png');

imagedestroy($img);
echo "Done.\n";
