<?php
// vi: ts=2 sw=2 tw=120
// Variables Passed in url:
//  team == team id to display

include "../etc/global.php";

$app = App::boot();
$gproj = $app->project;
$project_id = $app->project_id;
$tm = $app->team_id;
include "../etc/markup.php";

// Query server
$team = $app->teams->find($tm);
if($team === null) {
	$app->title = "Team Summary";
	include "../templates/header.php";
	echo '<p class="text-center text-slate-600">That team is not known.</p>';
	include "../templates/footer.php";
	exit;
}

// Set the current $tm to be the retrieved team_id (to support team renumbering)
$tm = $team->id;

$app->title = "Team #$tm Summary";
$app->lastupdate = $app->last_update('t');
include "../templates/header.php";

$stats = $app->teamStats->getStats($team->id);

$neighbors = $app->teamStats->getNeighbors($stats->overall_rank ?? 0);

if (private_markupurl_safety(($team->logo ?? '')) != "") {
  $logo = "<img src=\"".($team->logo ?? '')."\" alt=\"team logo\">";
} else {
  $logo = "";
}
?>
<div class="text-center">
<h1 class="phead mb-4"><?= safe_display($team->name) ?></h1>
<?php if($team->id !== $app->team_id) {?>
  <h2 class="phead2 text-red-600 mb-4">NOTICE: This team has been renumbered, the new
  team ID is <?=$team->id?>.</h2>
<?php }?>
<?php if ($logo != "" || ($team->description ?? '') != "") { ?>
  <div class="flex items-center justify-center gap-4 mb-4">
    <?= $logo ?>
    <div class="text-left text-sm text-slate-700"><?= markup_to_html(($team->description ?? '')) ?></div>
  </div>
<?php } ?>
  <p class="mb-4 text-sm text-slate-600">
    Team Contact: <a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="mailto:<?= safe_display(($team->contactemail ?? '')) ?>"><?=($team->contactname ?? '')?></a>.
  </p>
  <div class="mx-auto max-w-md overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
  <table class="w-full text-sm">
    <tr class="border-b border-slate-200">
      <td class="py-2 px-3"></td>
      <td class="phead2 py-2 px-3 text-center">Overall</td>
<?php if ($stats->work_today > 0) { ?>
      <td class="phead2 py-2 px-3 text-center">Yesterday</td>
<?php } ?>
    </tr>
    <tr class="border-b border-slate-100">
      <td class="phead2 py-1.5 px-3 text-left">Rank:</td>
      <td class="py-1.5 px-3 text-right tabular-nums whitespace-nowrap"><?= $stats->overall_rank . " " . html_rank_arrow($stats->overall_rank_previous - $stats->overall_rank) ?></td>
<?php if ($stats->work_today > 0) { ?>
      <td class="py-1.5 px-3 text-right tabular-nums whitespace-nowrap"><?= $stats->day_rank . " " . html_rank_arrow($stats->day_rank_previous - $stats->day_rank) ?></td>
<?php } ?>
    </tr>
    <tr class="border-b border-slate-100">
      <td class="phead2 py-1.5 px-3 text-left"><?= $gproj->get_scaled_unit_name() ?>:</td>
      <td class="py-1.5 px-3 text-right tabular-nums"><?= number_style_convert($stats->work_total * $gproj->get_scale()) ?></td>
<?php if ($stats->work_today > 0) { ?>
      <td class="py-1.5 px-3 text-right tabular-nums"><?= number_style_convert($stats->work_today * $gproj->get_scale()) ?></td>
<?php } ?>
    </tr>
    <?php if ($stats->days_working > 0) { ?>
    <tr class="border-b border-slate-100">
      <td class="phead2 py-1.5 px-3 text-left"><?= $gproj->get_scaled_unit_name() ?>/sec:</td>
      <td class="py-1.5 px-3 text-right tabular-nums"><?= number_style_convert($stats->work_total * $gproj->get_scale() / (86400 * $stats->days_working), 3) ?></td>
<?php if ($stats->work_today > 0) { ?>
      <td class="py-1.5 px-3 text-right tabular-nums"><?= number_style_convert($stats->work_today * $gproj->get_scale() / 86400, 3) ?></td>
    <?php } ?>
    </tr>
<?php } ?>
    <?php if($stats->members_overall > 0) {?>
    <tr class="border-b border-slate-100">
      <td class="phead2 py-1.5 px-3 text-left"><?= $gproj->get_scaled_unit_name() ?>/member:</td>
      <td class="py-1.5 px-3 text-right tabular-nums"><?= number_style_convert($stats->work_total * $gproj->get_scale() / $stats->members_overall) ?></td>
<?php if ($stats->work_today > 0) { ?>
      <td class="py-1.5 px-3 text-right tabular-nums"><?= number_style_convert($stats->work_today * $gproj->get_scale() / $stats->members_today) ?></td>
<?php } ?>
    </tr>
    <?php }?>
    <tr>
      <td class="phead2 py-1.5 px-3 text-left">Time Working:</td>
      <td class="py-1.5 px-3 text-right tabular-nums" colspan="<?= ($stats->work_today > 0) ? 3 : 2 ?>"><?= number_style_convert($stats->days_working) ?> days</td>
    </tr>
  </table>
  </div>
  <?php
  $t_show_odds = ($gproj->get_total_units() > 0);
  if ($t_show_odds) {
      if ($stats->work_today == 0) {
          $t_odds_value = "a zillion-trillion";
      } else {
          $gprojstats = $gproj->get_current_stats();
          $t_odds_value = "1 in " . number_style_convert($gprojstats->get_stats_item('work_units') / $stats->work_today);
      }
  }
  ?>
  <div class="mx-auto mt-4 grid max-w-3xl grid-cols-2 gap-3 sm:grid-cols-4">
   <?php if ($t_show_odds) { ?>
    <div class="rounded-lg border border-slate-200 bg-white px-4 py-3 shadow-sm">
     <div class="text-2xl font-semibold text-slate-900"><?=$t_odds_value?></div>
     <div class="mt-1 text-xs text-slate-500">Odds of finding the key first</div>
    </div>
   <?php } ?>
    <div class="rounded-lg border border-slate-200 bg-white px-4 py-3 shadow-sm">
     <div class="text-2xl font-semibold text-slate-900"><?=number_style_convert($stats->members_overall)?></div>
     <div class="mt-1 text-xs text-slate-500">Participants contributed</div>
    </div>
    <div class="rounded-lg border border-slate-200 bg-white px-4 py-3 shadow-sm">
     <div class="text-2xl font-semibold text-slate-900"><?=number_style_convert($stats->members_current)?></div>
     <div class="mt-1 text-xs text-slate-500">Current members</div>
    </div>
    <div class="rounded-lg border border-slate-200 bg-white px-4 py-3 shadow-sm">
     <div class="text-2xl font-semibold text-slate-900"><?=number_style_convert($stats->members_today)?></div>
     <div class="mt-1 text-xs text-slate-500">Submitted work today</div>
    </div>
  </div>
  <?php
  //Some buttons to view team history will go here
  if (($team->showmembers ?? '') == "NO") {
    ?>
    <p class="mt-4 text-sm text-slate-600">This team wishes to keep its membership private.</p>
  <?php } else { ?>
    <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-sm text-slate-600">
     <span>View this team's participant stats:</span>
     <?php if ($stats->work_today > 0) { ?>
      <a class="rounded border border-indigo-200 bg-indigo-50 px-3 py-1 font-medium text-indigo-700 hover:bg-indigo-100" href="tmember.php?project_id=<?=$project_id?>&amp;team=<?=$tm?>&amp;source=y">Yesterday</a>
     <?php } ?>
      <a class="rounded border border-indigo-200 bg-indigo-50 px-3 py-1 font-medium text-indigo-700 hover:bg-indigo-100" href="tmember.php?project_id=<?=$project_id?>&amp;team=<?=$tm?>">Overall</a>
     <?php if (($team->showmembers ?? '') == "PAS") { ?>
      <span class="text-xs text-slate-400">(password required)</span>
     <?php } ?>
    </div>
  <?php }

  //A list of teams goes here
  ?>
  <div class="mx-auto mt-4 max-w-3xl overflow-hidden rounded-lg border border-slate-200 shadow-sm">
    <table class="w-full text-sm">
      <tr>
        <th class="thead text-left">Rank</th>
        <th class="thead text-left">Team</th>
        <th class="thead text-right">Days</th>
        <th class="thead text-right"><?= $gproj->get_scaled_unit_name() ?></th>
        <th class="thead text-right">Yesterday</th>
      </tr>
      <?php
      $totalwork = 0;
      $yestwork = 0;
      for ($i = 0; $i < count($neighbors); $i++) {
        $tmpStats = $neighbors[$i]->stats;
      ?>
        <tr class="border-b border-slate-100 last:border-0 <?=$i % 2 == 0 ? 'bg-white' : 'bg-slate-50'?>">
        <?php
        $totalwork += $tmpStats->work_total;
        $yestwork += $tmpStats->work_today;
        ?>
          <td class="py-1.5 px-3 text-left whitespace-nowrap"><?= $tmpStats->overall_rank . " " . html_rank_arrow($tmpStats->overall_rank_previous - $tmpStats->overall_rank) ?></td>
          <td class="py-1.5 px-3 text-left">
              <a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="tmsummary.php?project_id=<?= $project_id ?>&amp;team=<?= $neighbors[$i]->id ?>"><?= safe_display($neighbors[$i]->name) ?></a>
          </td>
          <td class="py-1.5 px-3 text-right tabular-nums"><?= number_style_convert($tmpStats->days_working) ?></td>
          <td class="py-1.5 px-3 text-right tabular-nums"><?= number_style_convert($tmpStats->work_total * $gproj->get_scale()) ?></td>
          <td class="py-1.5 px-3 text-right tabular-nums"><?= number_style_convert($tmpStats->work_today * $gproj->get_scale()) ?></td>
        </tr>
      <?php
      }
      ?>
      <tr>
        <td class="tfoot text-right" colspan="3">Total</td>
        <td class="tfoot text-right"><?= number_style_convert($totalwork * $gproj->get_scale()) ?></td>
        <td class="tfoot text-right"><?= number_style_convert($yestwork * $gproj->get_scale()) ?></td>
      </tr>
    </table>
  </div>
    <p class="mt-6 text-center">
      <a class="inline-block rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-500" href="/participant/pjointeam.php?team=<?=$tm?>">I want to join this team!</a>
    </p>

    <div class="mx-auto mt-8 max-w-md rounded-lg border border-slate-200 bg-slate-50 p-4 text-left">
      <div class="mb-3 text-xs font-semibold uppercase tracking-wide text-slate-400">Team Coordinator</div>

      <p class="mb-2 text-sm text-slate-600">Edit this team's information. We'll email a login link to the coordinator.</p>
      <a class="inline-block rounded bg-slate-800 px-3 py-1 text-sm font-medium text-white hover:bg-slate-700" href="tmedit.php?team=<?=$team->id?>">Edit this team</a>
    </div>
  </div>

<?php include "../templates/footer.php"; ?>
