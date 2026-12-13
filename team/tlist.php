<?php
# vi: ts=2 sw=2 tw=120 syntax=php

// Variables Passed in url:
//   low == lowest rank used
//   limit == how many lines to return
//   source == "y" for yesterday, all other values ignored.

include "../etc/global.php";

$app = App::boot();
$gdb = $app->db;
$gproj = $app->project;
$project_id = $app->project_id;
$source = $app->source;
$myname = $app->myname;
$lo = $app->paging->lo;
$hi = $app->paging->hi;
$limit = $app->paging->limit;
$prev_lo = $app->paging->prev_lo;
$next_lo = $app->paging->next_lo;

if ("$source" == "y") {
  $app->title = "Team Listing by Yesterday's Rank: $lo to $hi";
} else {
  $source = "o";
  $app->title = "Team Listing by Overall Rank: $lo to $hi";
}

$app->lastupdate = $app->last_update('t');

include "../templates/header.php";

// Get the results
#$team = new Team($gdb, $gproj);
$result =& Team::get_ranked_list($source, $lo, $limit, $rows, $gdb, $gproj);

// Figure out what navagation buttons we should have
if ( $lo > $rows ) {
 $btn_back = "<a href=\"$myname?project_id=$project_id&amp;low=$prev_lo&amp;limit=$limit&amp;source=$source\">Back $limit</a>";
} else if ( $lo > 1 and $lo < $limit ) {
 $btn_back = "<a href=\"$myname?project_id=$project_id&amp;low=1&amp;limit=$limit&amp;source=$source\">Back " . ($lo-1) ."</a>";
} else {
 $btn_back = "&nbsp;";
}

if ( $rows >= $limit ) {
 $btn_fwd = "<a href=\"$myname?project_id=$project_id&amp;low=$next_lo&amp;limit=$limit&amp;source=$source\">Next $limit</a>";
} else {
 $btn_fwd = "&nbsp;";
}

?>
  <div class="overflow-hidden rounded-lg border border-slate-200 shadow-sm">
   <table class="w-full text-sm dt">
    <thead>
    <tr>
       <td class="tfoot text-left"><?=$btn_back?></td>
       <td colspan="6" class="tfoot">&nbsp;</td>
       <td class="tfoot text-right"><?=$btn_fwd?></td>
    </tr>
    <tr>
      <th class="thead text-left">Rank</th>
      <th class="thead text-left">Team</th>
      <th class="thead text-right">First Unit</th>
      <th class="thead text-right">Last Unit</th>
      <th class="thead text-right">Days</th>
      <th class="thead text-right">Current Members</th>
      <th class="thead text-right"><?=$gproj->get_scaled_unit_name()?> Overall</th>
      <th class="thead text-right"><?=$gproj->get_scaled_unit_name()?> Yesterday</th>
    </tr>
    </thead>
    <?php
    $totalblocks=0;
    $totalblocksy=0;

    $cnt = count($result);
    for ($i = 0; $i < $cnt; $i++) {
      $teamTmp =& $result[$i];
      $statsTmp =& $teamTmp->get_current_stats();

      $totalblocks += (float) $statsTmp->get_stats_item('work_total') * $gproj->get_scale();
      $totalblocksy += (float) $statsTmp->get_stats_item('work_today') * $gproj->get_scale();
      $decimal_places=0;
      $first = $statsTmp->get_stats_item('first_date');
      $last = $statsTmp->get_stats_item('last_date');

      $teamid = $teamTmp->get_id();
      ?>
      <tr>
        <td class="whitespace-nowrap"><?=$statsTmp->get_stats_item('rank')?><?=html_rank_arrow($statsTmp->get_stats_item('rank_change'))?></td>
        <td><a href="tmsummary.php?project_id=<?=$project_id?>&amp;team=<?=$teamid?>"><?= safe_display($teamTmp->get_name()) ?></a></td>
        <td class="n"><?=$first?></td>
        <td class="n"><?=$last?></td>
        <td class="n"><?=number_format($statsTmp->get_stats_item('days_working'), 0)?></td>
        <td class="n"><?=number_format($statsTmp->get_stats_item('members_current'), 0)?></td>
        <td class="n"><?=number_format( (float) $statsTmp->get_stats_item('work_total') * $gproj->get_scale(), 0)?></td>
        <td class="n"><?=number_format( (float) $statsTmp->get_stats_item('work_today') * $gproj->get_scale(), 0)?></td>
      </tr>
      <?php
      unset($teamTmp);
      unset($statsTmp);
    }
    ?>
    <tr>
      <td class="tfoot text-left"><?php echo "$lo-$hi"?></td>
      <td class="tfoot text-right" colspan="5">Total</td>
      <td class="tfoot text-right"><?=number_format($totalblocks)?></td>
      <td class="tfoot text-right"><?=number_format($totalblocksy)?></td>
    </tr>
    <tr>
      <td class="tfoot text-left"><?=$btn_back?></td>
      <td colspan="6" class="tfoot">&nbsp;</td>
      <td class="tfoot text-right"><?=$btn_fwd?></td>
    </tr>
   </table>
  </div>
<?php include "../templates/footer.php";?>
