<?php
    // vi: ts=4 sw=4 tw=120

    include '../etc/global.php';
    include '../etc/modules.inc';
    include '../etc/project.inc';

    $title = 'Participating Countries';
    $filename = '../cache/countries_' . $source . '_' . $project_id . '.inc';

    include '../templates/header.php';

    if( file_exists($filename)) {
        readfile($filename);
    } else {
        include("../templates/stale.inc");
    }

    include '../templates/footer.php';
?>
