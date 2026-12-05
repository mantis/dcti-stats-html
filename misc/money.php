<?php
    // $Id: money.php,v 1.9 2004/07/29 12:51:46 decibel Exp $
    // vi: ts=4 sw=4 tw=120

    include '../etc/global.inc';
    include '../etc/modules.inc';
    include '../etc/project.inc';

    $title = 'Disposition of Prize Money';
    $filename = '../cache/money_' . $project_id . '.inc';

    include '../templates/header.inc';

    if(file_exists($filename)) {
        include "$filename";
    } else {
        include("../templates/stale.inc");
    }

    include '../templates/footer.inc';

?>
