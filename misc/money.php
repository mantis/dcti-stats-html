<?php
    // vi: ts=4 sw=4 tw=120

    include '../etc/global.php';
    include '../etc/modules.inc';
    include '../etc/project.inc';

    $title = 'Disposition of Prize Money';
    $filename = '../cache/money_' . $project_id . '.inc';

    include '../templates/header.php';

    if(file_exists($filename)) {
        include "$filename";
    } else {
        include("../templates/stale.inc");
    }

    include '../templates/footer.php';

?>
