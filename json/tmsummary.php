<?php
// Team summary as JSON.
// team == team id, project_id == project id
// WARNING: experimental, the schema is subject to change at any time.

include "../etc/global.php";

include "../etc/markup.php";
$app = App::boot();
$gproj = $app->project;
$tm = $app->team_id;
include "json.php";

$team = $app->teams->find($tm);
if ($team === null) json_error("That team is not known.", 404);

$stats = $app->teamStats->getStats($team->id);
$projectWork = $gproj->total_units > 0 && $stats->work_today > 0
    ? ($app->projectStats->getStats($gproj->id)->work_units ?? 0)
    : null;
$nearby = array();
foreach ($app->teamStats->getNeighborsFull($stats->overall_rank ?? 0) as $t) {
  $s = $t->requireStats();
  $nearby[] = array(
    'id' => $t->id,
    'name' => $t->name,
    'membership' => json_membership($t),
    'stats' => array('date' => $s->last_date) + json_team_stats($s, $gproj),
  );
}

json_out(array(
  'id' => $team->id,
  'project' => $gproj->name,
  'project-id' => $gproj->id,
  'date' => $app->last_update('t'),
  'name' => $team->name,
  'logo' => ($team->logo ?? ''),
  'description_html' => markup_to_html(($team->description ?? '')),
  'contact' => ($team->contactemail ?? ''),
  'membership' => json_membership($team),
  'stats' => array('date' => $stats->last_date) + json_team_stats($stats, $gproj, $projectWork),
  'nearby-teams' => $nearby,
));
