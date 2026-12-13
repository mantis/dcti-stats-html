<?php
// Data endpoint for misc/participation.php's chart. Returns daily active
// participant/team counts as JSON: [{date, participants, teams}, ...]
// oldest first, pulled from daily_summary.
// days == how many days to return (1-3653, default 30), project_id == project id

include "../etc/global.php";
$app = App::boot();
$gdb = $app->db;
$project_id = $app->project_id;
include "json.php";

$days = (int)($_GET['days'] ?? 30);
if ($days < 1 || $days > 3653) {
    $days = 30;
}

$query_id = $gdb->query_bound(
    "SELECT date, participants, teams FROM daily_summary WHERE project_id = $1 ORDER BY date DESC LIMIT $2",
    array($project_id, $days)
);

$rows = array();
while ($result = $gdb->fetch_array($query_id)) {
    $rows[] = array(
        'date'        => $result['date'],
        'participants' => (int) $result['participants'],
        'teams'        => (int) $result['teams'],
    );
}

json_out(array_reverse($rows));
