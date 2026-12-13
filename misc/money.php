<?php
    // vi: ts=4 sw=4 tw=120

    include '../etc/global.php';
    $app = App::boot();
    $project_id = $app->project_id;

    $app->title = 'Disposition of Prize Money';
    $filename = '../cache/money_' . $project_id . '.inc';

    include '../templates/header.php';

    if(file_exists($filename)) {
        include "$filename";
    } else {
        include("../templates/stale.php");
    }

    include '../templates/footer.php';

?>
