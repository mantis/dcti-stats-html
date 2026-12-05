<?php
// Update static pages in cache/ (replaces static.sh; no wget, no web server needed).
// Usage: php static.php [project_id ...]
// Each page runs in its own PHP process, since the pages define functions/classes.

if (isset($argv[1]) && strpos($argv[1], '--run=') === 0) {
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
    $args = array(5, 8, 24, 25, 26, 27, 28);
    echo "No projects specified, I assume you want all of them\n";
}

// child needs the same extensions the parent was started with (e.g. -d extension=pgsql)
$php = escapeshellarg(PHP_BINARY) . (extension_loaded('pgsql') ? ' -d extension=pgsql' : '');

function render_to($php, $url, $file)
{
    $out = shell_exec("$php " . escapeshellarg(__FILE__) . ' ' . escapeshellarg("--run=$url") . ' 2>&1');
    if ($out === null || $out === '' || preg_match('/^\s*(PHP )?(Fatal error|Warning|Parse error)/m', $out)) {
        fwrite(STDERR, "FAILED $url, leaving $file untouched\n" . substr((string) $out, 0, 500) . "\n");
        return false;
    }
    // temp + rename so a failed run never leaves a half-written cache file
    $tmp = "$file.tmp";
    file_put_contents($tmp, $out);
    chmod($tmp, 0755);
    rename($tmp, $file);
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
        if (!render_to($php, $url, $file)) {
            $failed++;
        }
    }
}
exit($failed ? 1 : 0);
