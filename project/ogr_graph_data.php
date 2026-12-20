<?php
// Data endpoint for project/ogr_graph.php's uPlot chart.
// Returns OGR Phase 1/2 completion history as JSON:
// [{date, count, pass1, pass2}, ...] oldest first.

include "../etc/global.php";

header('Content-Type: application/json');

$project = (int)App::request_string('project_id', 'get');
$history = (int)App::request_string('history', 'get', '60');
if ($history < 1 || $history > 365) {
    $history = 60;
}

$completion = new OGRCompletionRepository(new DB('dbname=ogr'));
echo json_encode($completion->history($project, $history));
