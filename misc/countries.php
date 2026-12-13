<?php
    // vi: ts=4 sw=4 tw=120

    include '../etc/global.php';
    $app = App::boot();
    $project_id = $app->project_id;
    $source = $app->source;

    $app->title = 'Participating Countries';
    $filename = '../cache/countries_' . $source . '_' . $project_id . '.inc';

    include '../templates/header.php';

    if( file_exists($filename)) {
        readfile($filename);
    } else {
        include("../templates/stale.php");
    }

    include '../templates/footer.php';
?>
