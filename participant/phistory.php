<?php
// Participant history now lives on the summary page (#history); keep old links working.
include "../etc/global.php";
include "../etc/modules.inc";
include "../etc/project.inc";

while (ob_get_level()) ob_end_clean();
header("Location: psummary.php?project_id=" . (int) $project_id . "&id=" . (int) $id . "#history", true, 301);
