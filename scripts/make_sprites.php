<?php
// Packs the 14x14 icon sets (flags, cpu, os) into one sprite PNG each plus css/sprites.css.
// Run after adding/changing any icon:  php scripts/make_sprites.php   (needs the gd extension)
// Markup: <span class="flag flag-us"></span>, <span class="cpu cpu-AMD"></span>, <span class="os os-Linux"></span>
// A bare class (no -name) shows that set's unknown.gif.

$root = dirname(__DIR__);
$size = 14;
$css = '';
foreach (array('flag' => 'flags', 'cpu' => 'cpu', 'os' => 'os') as $cls => $dir) {
    $gifs = glob("$root/images/icons/$dir/*.gif");
    $pngs = glob("$root/images/icons/$dir/*.png");
    if ($gifs === false || $pngs === false) {
        throw new RuntimeException("Cannot find icons for $dir");
    }
    $files = array_merge($gifs, $pngs);
    if (!$files) {
        throw new RuntimeException("No icons found for $dir");
    }
    sort($files);
    $img = imagecreatetruecolor($size * count($files), $size);
    if ($img === false) {
        throw new RuntimeException("Cannot create sprite for $dir");
    }
    imagealphablending($img, false);
    imagesavealpha($img, true);
    $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
    if ($transparent === false) {
        throw new RuntimeException("Cannot initialise sprite for $dir");
    }
    imagefill($img, 0, 0, $transparent);
    $rules = '';
    $pos = array();
    foreach ($files as $i => $f) {
        $g = preg_match('/\.png$/', $f) ? imagecreatefrompng($f) : imagecreatefromgif($f);
        if ($g === false) {
            throw new RuntimeException("Cannot decode $f");
        }
        imagealphablending($img, true);
        imagecopyresampled($img, $g, $i * $size, 0, 0, 0, $size, $size, imagesx($g), imagesy($g));
        $name = pathinfo($f, PATHINFO_FILENAME);
        $pos[$name] = $i * $size;
        $rules .= ".$cls-$name{background-position:-" . ($i * $size) . "px 0}\n";
    }
    $sprite = "/images/icons/$dir.png";
    if (!isset($pos['unknown']) || !imagepng($img, $root . $sprite, 9)) {
        throw new RuntimeException("Missing fallback icon or failed to write $sprite");
    }
    // bare class shows unknown; specific rules come after so they win
    $css .= ".$cls{display:inline-block;width:{$size}px;height:{$size}px;flex:none;background:url($sprite) -{$pos['unknown']}px 0 no-repeat}\n" . $rules;
    echo "$cls: " . count($files) . " icons, " . filesize($root . $sprite) . " byte sprite\n";
}
file_put_contents("$root/css/sprites.css", $css);
