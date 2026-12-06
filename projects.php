<?php

include "etc/global.php";
include "etc/modules.inc";
include "etc/project.inc";

$title = "Overall Project Stats";

include "templates/header.php";
if( file_exists("cache/index_$project_id.inc")) {
    readfile( "cache/index_$project_id.inc");
} else {
    include("templates/stale.inc");
}

include "templates/footer.php";
?>
