<?php
// Data endpoint for misc/participation.php's chart. Returns daily active
// participant/team counts as JSON: [{date, participants, teams}, ...]
// oldest first, pulled from daily_summary.
// days == how many days to return (1-3653, default 30), project_id == project id

include "../etc/global.php";
$app = App::boot();
$project_id = $app->project_id;
include "json.php";

$days = (int)App::request_string('days', 'get', '30');
if ($days < 1 || $days > 3653) {
    $days = 30;
}

$rows = array();
foreach ($app->projectStats->participationHistory($project_id, $days) as $result) {
    $rows[] = array(
        'date'        => $result['date'],
        'participants' => DBValue::integer($result['participants']),
        'teams'        => DBValue::integer($result['teams']),
    );
}

json_out(array_reverse($rows));
