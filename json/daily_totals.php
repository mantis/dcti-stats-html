<?php
// Daily totals for a project as JSON.
// project_id == project id
// WARNING: experimental, the schema is subject to change at any time.

include "../etc/global.php";
$app = App::boot();
$project_id = $app->project_id;
include "json.php";

$days = array();
foreach ($app->projectStats->dailyTotals($project_id) as $row) {
  $days[] = array(
    'date' => $row->date,
    'units' => DBValue::number($row->work_units),
    'participants' => DBValue::integer($row->participants),
    'teams' => DBValue::integer($row->teams),
  );
}

json_out(array('project-id' => $project_id, 'days' => $days));
