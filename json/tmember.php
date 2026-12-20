<?php
// Team member listing as JSON.
// team == team id, low == first record (1-based, default 1), limit == page size (default 100)
// pass == team password if the team requires one, source == y for yesterday's contributors only
// project_id == project to include statistics for
// WARNING: experimental, the schema is subject to change at any time.

include "../etc/global.php";

$app = App::boot();
$gproj = $app->project;
$tm = $app->team_id;
$pass = $app->pass;
$source = $app->source;
$low = $app->paging->lo;
$limit = $app->paging->limit;
include "json.php";

$low = max(1, (int) App::request_string('low', 'get', '1'));
$limit = (int) App::request_string('limit', 'get', '100');
if ($limit < 1) $limit = 100;

$team = $app->teams->find($tm);
if ($team === null) json_error("That team is not known.", 404);
$tm = $team->id;

$show = ($team->showmembers ?? '');
if ($show == "NO") json_error("This team does not list its members.", 403);
if ($show == "PAS" && $pass != ($team->get_show_password() ?? '')) {
  json_error($pass == "" ? "Password required" : "Invalid password", 403);
}

$source = (($_GET['source'] ?? '') == 'y') ? 'y' : 'o';
$rows = 0;
$members = $app->participantStats->getTeamList($tm, $source, $low, $limit, $rows);

$list = array();
foreach ($members as $i => $m) {
  $s = $m->requireStats();
  $list[] = array(
    'id' => $m->id,
    'name' => $m->display_name,
    'rank-overall' => $low + $i,
    'stats' => array(
      'rank-project' => array('value' => $s->rank, 'change' => $s->rank_change),
      'work-overall' => array('value' => round((float) $s->work_total * $gproj->scale, 0), 'unit' => $gproj->scaled_unit_name),
      'work-day'     => array('value' => round((float) $s->work_today * $gproj->scale, 0), 'unit' => $gproj->scaled_unit_name),
      'work-first'   => array('value' => $s->first_date),
      'work-last'    => array('value' => $s->last_date),
    ),
  );
}

json_out(array(
  'id' => $tm,
  'project' => $gproj->name,
  'project-id' => $gproj->id,
  'date' => $app->last_update('m'),
  'members' => array('start' => $low, 'limit' => $limit, 'total' => $rows, 'list' => $list),
));
