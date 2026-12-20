<?php
# vi: ts=2 sw=2 tw=120
# $Id: tsearch.php,v 1.19 2004/07/19 06:26:00 jlawson Exp $

// Variables Passed in url:
//   st == Search Term

include "../etc/global.php";

$app = App::boot();
$gproj = $app->project;
$project_id = $app->project_id;
$id = $app->id;
$st = $app->st;

$app->title = "Team Search: [".safe_display($st)."]";

if (is_numeric($st)) {
  $team = $app->teams->find((int)$st);
  $result = $team !== null && $team->id === (int)$st ? [$team] : [];
} else {
  $result = $app->teamStats->search($st, 50);
}
$rows = count($result);

if($rows == 1) {
  # Only one hit, let's jump straight to tmsummary
  $team = $result[0];
  $id = $team->id;
  header("Location: tmsummary.php?project_id=$project_id&team=$id");
  exit;
}

$app->lastupdate = $app->last_update('t');

include "../templates/header.php";

?>
  <div class="overflow-hidden rounded-lg border border-slate-200 shadow-sm">
   <table class="w-full text-sm dt">
    <thead><tr>
      <th class="thead text-left">Rank</th>
      <th class="thead text-left">Team</th>
      <th class="thead text-right">First Unit</th>
      <th class="thead text-right">Last Unit</th>
      <th class="thead text-right">Days</th>
      <th class="thead text-right">Current Members</th>
      <th class="thead text-right"><?=$gproj->get_scaled_unit_name()?> Overall</th>
      <th class="thead text-right"><?=$gproj->get_scaled_unit_name()?> Yesterday</th>
    </tr></thead>
    <?php

    $totalblocks = 0;
    $totalblocksy = 0;
    if($rows <= 0)
    {
      echo "<tr><td class=\"py-4 px-3 text-center text-slate-500\" colspan=\"8\">No Matching Records Found</td></tr>\n";
    }
    for ($i = 0; $i < $rows; $i++) {
      $teamTmp =& $result[$i];
      $statsTmp = $teamTmp->stats;
      $members = number_format($statsTmp->members_current);
      $teamid = $teamTmp->id;
      $totalblocks += (float) $statsTmp->work_total * $gproj->get_scale();
      $totalblocksy += (float) $statsTmp->work_today * $gproj->get_scale();

    ?>
    <tr>
      <td class="whitespace-nowrap"><?= $statsTmp->overall_rank . html_rank_arrow($statsTmp->rank_change)?></td>
      <td><a href="tmsummary.php?project_id=<?=$project_id?>&team=<?=$teamid?>"><?=safe_display($teamTmp->name)?></a></td>
      <td class="n"><?= $statsTmp->first_date?></td>
      <td class="n"><?= $statsTmp->last_date?></td>
      <td class="n"><?= number_format($statsTmp->days_working)?></td>
      <td class="n"><?=$members?></td>
      <td class="n"><?=number_format( (float) $statsTmp->work_total * $gproj->get_scale())?></td>
      <td class="n"><?=number_format( (float) $statsTmp->work_today * $gproj->get_scale())?></td>
    </tr>
    <?php
    }
    ?>
    <tr>
      <td class="tfoot text-left"><?=$rows?></td>
      <td class="tfoot text-right" colspan="5">Total</td>
      <td class="tfoot text-right"><?=number_format($totalblocks, 0)?></td>
      <td class="tfoot text-right"><?=number_format($totalblocksy, 0)?></td>
    </tr>
   </table>
  </div>
<?php include "../templates/footer.php";?>
