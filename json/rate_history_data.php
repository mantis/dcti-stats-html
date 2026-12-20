<?php
// Shared data endpoint for the site's daily-rate charts (pc_index.php's
// Pace sparkline, keyrate.php's history chart). Returns the last N days'
// scaled daily rate as JSON: [{date, rate}, ...] oldest first. Pulled from
// daily_summary.
// days == how many days to return (1-3653, default 30), project_id == project id

include "../etc/global.php";
$app = App::boot();
$gproj = $app->project;
$project_id = $app->project_id;
include "json.php";

$days = (int)App::request_string('days', 'get', '30');
if ($days < 1 || $days > 3653) {
    $days = 30;
}

$rows = array();
foreach ($app->projectStats->rateHistory($project_id, $days) as $result) {
    $rows[] = array(
        'date' => $result['date'],
        'rate' => round((DBValue::number($result['work_units']) * $gproj->scale) / 86400, 2),
    );
}

json_out(array_reverse($rows));
