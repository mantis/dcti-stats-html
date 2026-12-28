<?php
// Update static pages in cache/ (replaces static.sh; no wget, no web server needed).
// Usage: php static.php [project_id ...]
// Each page runs in its own PHP process, since the pages define functions/classes.

if (PHP_SAPI !== 'cli' || !isset($argv)) {
    exit(1);
}

if (isset($argv[1]) && str_starts_with($argv[1], '--run=')) {
    // child: render one page (script?query) to stdout
    list($script, $query) = array_pad(explode('?', substr($argv[1], 6), 2), 2, '');
    parse_str($query, $_GET);
    $_REQUEST = $_GET;
    $_SERVER['SCRIPT_NAME'] = '/' . $script;
    chdir(__DIR__ . '/' . dirname($script));
    include basename($script);
    exit(0);
}

$args = array_map('intval', array_slice($argv, 1));
if (!$args) {
    $args = array(5, 8, 24, 25, 26, 27, 28, 205);
    echo "No projects specified, I assume you want all of them\n";
}

require_once __DIR__ . '/scripts/static_renderer.php';

function render_to(string $url, string $file): bool
{
    $out = render_static_page($url);
    if ($out === null) {
        return false;
    }
    // temp + rename so a failed run never leaves a half-written cache file
    $tmp = "$file.tmp";
    if (file_put_contents($tmp, $out) !== strlen($out) || !chmod($tmp, 0755) || !rename($tmp, $file)) {
        fwrite(STDERR, "FAILED to publish $file\n");
        return false;
    }
    echo "ok $file (" . strlen($out) . " bytes)\n";
    return true;
}

chdir(__DIR__);
echo "Updating static pages for projects " . implode(' ', $args) . "\n\n";
$failed = 0;
foreach ($args as $p) {
    $jobs = array(
        "pc_index.php?project_id=$p"                   => "cache/index_$p.inc",
        "misc/pc_countries.php?project_id=$p&source=o" => "cache/countries_o_$p.inc",
        "misc/pc_countries.php?project_id=$p&source=y" => "cache/countries_y_$p.inc",
    );
    if (!in_array($p, array(3, 5, 205))) {
        $jobs["misc/pc_money.php?project_id=$p&source=y"] = "cache/money_$p.inc";
    }
    foreach ($jobs as $url => $file) {
        if (!render_to($url, $file)) {
            $failed++;
        }
    }
}
exit($failed ? 1 : 0);
