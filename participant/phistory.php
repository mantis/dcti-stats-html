<?php
// Participant history now lives on the summary page (#history); keep old links working.
include "../etc/global.php";

$app = App::boot();
$project_id = $app->project_id;
$id = $app->id;

while (ob_get_level()) ob_end_clean();
header("Location: psummary.php?project_id=" . (int) $project_id . "&id=" . (int) $id . "#history", true, 301);
