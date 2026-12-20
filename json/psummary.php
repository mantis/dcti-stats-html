<?php
// Participant summary as JSON.
// id == participant id, project_id == project id,
// show_friends / show_neighbors == include those lists
// WARNING: experimental, the schema is subject to change at any time.

include "../etc/global.php";

$app = App::boot();
$gproj = $app->project;
$project_id = $app->project_id;
$id = $app->id;
include "json.php";

$gpart = $app->participants->find($id);
if ($gpart === null) json_error("Participant not found", 404);

// Retired participants redirect to the participant they were merged into.
if ($gpart->retire_to > 0) {
  $q = array('project_id' => $project_id, 'id' => $gpart->retire_to);
  foreach (array('show_friends', 'show_neighbors') as $k) if (isset($_GET[$k])) $q[$k] = 1;
  header("Location: psummary.php?" . http_build_query($q));
  exit;
}

$gpartstats = $app->participantStats->getStats($gpart->id);
if (!$gpartstats->are_stats_loaded()) json_error("No stats for the user", 404);

/**
 * @param Participant[] $list
 * @return list<array<string, mixed>>
 */
function participant_list(array $list, Project $proj): array
{
  $out = array();
  foreach ($list as $p) {
    $out[] = array(
      'id' => (int) $p->id,
      'name' => $p->display_name,
      'stats' => json_participant_stats($p->requireStats(), $proj),
    );
  }
  return $out;
}

$out = array(
  'id' => $app->id,
  'project' => $gproj->name,
  'project-id' => $gproj->id,
  'last-update' => $app->last_update('ec'),
  'name' => $gpart->display_name,
  'motto' => $gpart->motto,
  'stats' => json_participant_stats($gpartstats, $gproj),
);
if (isset($_GET['show_friends']))   $out['friends']   = participant_list($app->participantStats->getFriends($gpart->id), $gproj);
if (isset($_GET['show_neighbors'])) $out['neighbors'] = participant_list($app->participantStats->getNeighbors($gpart->id, (int)$gpartstats->overall_rank), $gproj);

json_out($out);
