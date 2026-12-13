<?php

include "etc/global.php";

$app = App::boot();
$project_id = $app->project_id;

$app->title = "Overall Project Stats";

// The page is a cached copy, so the footer shows the date it was generated for (see the marker in pc_index.php),
// not the live last-update date.
$fh = @fopen("cache/index_$project_id.inc", 'r');
$first = $fh ? fgets($fh) : false;   // the marker is the first line
if ($first !== false && preg_match('/<!-- lastupdate: (.+?) -->/', $first, $m)) {
    $app->lastupdate = $m[1];
}

include "templates/header.php";
if ($fh) {
    echo $first;
    fpassthru($fh);   // stream the rest without loading it into memory
    fclose($fh);
} else {
    include("templates/stale.php");
}

include "templates/footer.php";
?>
