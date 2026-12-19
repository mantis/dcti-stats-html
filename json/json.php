<?php
// Shared helpers for the json/ endpoints. Include after project.php.

// Drop anything buffered so far (project.php starts output buffering), then emit $data as JSON.
/**
 * @param mixed $data  anything json_encode() accepts.
 * @param int $status  the HTTP status code.
 * @return never
 */
function json_out($data, $status = 200): never
{
  while (ob_get_level()) ob_end_clean();
  http_response_code($status);
  header("Content-Type: application/json; charset=utf-8");
  // DB is UTF8; substitute (rather than fail on) any stray invalid byte.
  echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
  exit;
}

/**
 * @param string $message  the error text.
 * @param int $status  the HTTP status code.
 * @param int|null $code  an optional application error code.
 * @return never
 */
function json_error($message, $status = 400, $code = null): never
{
  json_out(array('error' => array_filter(array('code' => $code, 'message' => $message))), $status);
}

// Participant stats block, keyed by stat name (ranks carry a "change").
/**
 * @param ParticipantStats $stats
 * @param Project $proj
 * @return array<string, array<string, mixed>>
 */
function json_participant_stats($stats, $proj)
{
  $scale = $proj->get_scale();
  $out = array(
    'rank-project'     => array('value' => $stats->get_stats_item("overall_rank"), 'change' => $stats->get_stats_item("overall_change")),
  );
  // Participants idle yesterday all share one tied day rank, which carries no information (same as json_team_stats).
  if ($stats->get_stats_item("work_today") > 0) {
    $out['rank-project-day'] = array('value' => $stats->get_stats_item("day_rank"), 'change' => $stats->get_stats_item("day_change"));
  }
  return $out + array(
    'work-overall'     => array('value' => round((float) $stats->get_stats_item("work_total") * $scale, 0), 'unit' => $proj->get_scaled_unit_name()),
    'work-day'         => array('value' => round((float) $stats->get_stats_item("work_today") * $scale, 0), 'unit' => $proj->get_scaled_unit_name()),
    'work-first'       => array('value' => $stats->get_stats_item("first_date")),
    'work-last'        => array('value' => $stats->get_stats_item("last_date")),
    'days-working'     => array('value' => $stats->get_stats_item("days_working")),
  );
}

// Team stats block; $full adds the fields only shown for the team itself.
/**
 * @param TeamStats $stats
 * @param Project $proj
 * @param bool $full  also add the fields only shown for the team itself.
 * @return array<string, array<string, mixed>>
 */
function json_team_stats($stats, $proj, $full = false)
{
  $scale = $proj->get_scale();
  $unit = $proj->get_scaled_unit_name();
  $out = array(
    'overall-rank' => array('value' => $stats->get_stats_item("overall_rank"), 'change' => $stats->get_stats_item('overall_rank_previous') - $stats->get_stats_item("overall_rank")),
    'overall-work' => array('value' => round($stats->get_stats_item("work_total") * $scale, 0), 'unit' => $unit),
  );
  if ($stats->get_stats_item("work_today") > 0) {
    $out['day-rank'] = array('value' => $stats->get_stats_item("day_rank"), 'change' => $stats->get_stats_item('day_rank_previous') - $stats->get_stats_item("day_rank"));
    $out['day-work'] = array('value' => round($stats->get_stats_item("work_today") * $scale, 0), 'unit' => $unit);
  }
  $out['time-working'] = array('value' => round($stats->get_stats_item("days_working"), 0), 'unit' => 'days');
  if ($full && $proj->get_total_units() > 0 && $stats->get_stats_item("work_today") > 0) {
    $projstats = $proj->get_current_stats();
    $out['odds'] = array('value' => round($projstats->get_stats_item("work_units") / $stats->get_stats_item("work_today"), 0));
  }
  $out['members-overall'] = array('value' => round($stats->get_stats_item("members_overall"), 0));
  $out['members-current'] = array('value' => round($stats->get_stats_item("members_current"), 0));
  $out['members-day']     = array('value' => round($stats->get_stats_item("members_today"), 0));
  return $out;
}

// Map the show_members setting to its public label.
/**
 * @param Team $team
 * @return string "private", "password" or "public".
 */
function json_membership(Team $team): string
{
    return match ($team->get_show_members()) {
        "NO" => "private",
        "PAS" => "password",
        default => "public",
    };
}
