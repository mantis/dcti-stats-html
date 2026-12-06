<?php
// vi: ts=2 sw=2 tw=120 syntax=php
// $Id: psummary.php,v 1.74 2008/05/02 17:50:15 jlawson Exp $
// Variables Passed in url:
// id == Participant ID

include '../etc/global.inc';
include '../etc/modules.inc';
include '../etc/project.inc';
include '../etc/projectstats.php';
include '../etc/markup.inc';
include '../etc/participant.php';

function par_list($par, $stats, $proj_scale, $highlight = false)
{
    global $gproj;
    ?>
    <tr<?=$highlight ? ' class="bg-amber-50"' : ''?>>
      <td class="whitespace-nowrap"><?php echo $stats->get_stats_item("overall_rank") . html_rank_arrow($stats->get_stats_item("overall_change")) ?></td>
      <td><a href="psummary.php?project_id=<?=$gproj->get_id()?>&amp;id=<?=(int) $par->get_id()?>"><?=safe_display($par->get_display_name())?></a></td>
      <td class="n"><?php echo number_style_convert($stats->get_stats_item("days_working"));?></td>
      <td class="n"><?php echo number_style_convert($stats->get_stats_item("work_total") * $proj_scale) ?></td>
      <td class="n"><?php echo number_style_convert($stats->get_stats_item("work_today") * $proj_scale) ?></td>
    </tr>
    <?php
}

// Get overall project stats for various reasons
$gprojstats = $gproj->get_current_stats();

// Get the participant's record from STATS_Participant and store it in $person
$gpart = new Participant($gdb, $gproj, $id);
if($gpart->get_id() == 0) {
    $title = "Participant Summary - Error occured ";
    include "../templates/header.inc";
    include "../templates/error.inc";
    include "../templates/footer.inc";
    exit();
}

// Is this person retired?
if($gpart -> get_retire_to() > 0) {
    header("Location: psummary.php?project_id=$project_id&id=".$gpart -> get_retire_to());
    exit();
}

$gpartstats = $gpart->get_current_stats();  // shared with get_neighbors(), so email_rank is read once

$title = "Participant Summary for " . safe_display($gpart -> get_display_name());

$lastupdate = last_update('e');

// Data only changes when the nightly stats run finishes, so let browsers and crawlers revalidate cheaply.
$etag = '"' . md5($project_id . '-' . $id . '-' . $lastupdate . '-' . filemtime(__FILE__)
    . '-' . filemtime(__DIR__ . '/../templates/phistory.inc') . '-' . filemtime(__DIR__ . '/../templates/header.inc')) . '"';
header('ETag: ' . $etag);
header('Cache-Control: public, max-age=0, must-revalidate');
if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim($_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
    while (ob_get_level()) ob_end_clean();
    http_response_code(304);
    exit;
}
include "../templates/header.inc";

// Get the participant's best day, store result in $best_day
/* removed for now - killing sybase
$qs = "p_phistory @project_id = $project_id, @id = $id, @sort_field = 'WORK_UNITS', @sort_dir = 'desc'";
sybase_query("set rowcount 0");
$result = sybase_query($qs);
$best_day = sybase_fetch_object($result);
$best_day_units = (float) $best_day->WORK_UNITS;
$best_rate = number_format((($best_day_units*$constant_keys_in_one_block)/(86400))/1000,0);
*/

?>
  <div class="text-center">
    <h1 class="phead mb-4"><?=safe_display($gpart->get_display_name())?>'s stats</h1>

    <?php if($gpart -> get_motto() <> '') { ?>
      <p class="italic text-slate-600 mb-4"><?=markup_to_html($gpart->get_motto())?></p>
    <?php } ?>

    <?php if (!$gpartstats -> are_stats_loaded()) { ?>
    <div class="mx-auto max-w-md rounded-lg border border-slate-200 bg-white p-6 text-sm text-slate-600 shadow-sm">
      This participant hasn't submitted any work yet, so there are no stats to show.
    </div>
    <?php } else { ?>
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
      <table class="w-full text-sm">
        <tr class="border-b border-slate-200">
          <td class="py-2 px-3"></td>
          <td class="phead2 py-2 px-3 text-center">Overall</td>
          <td class="phead2 py-2 px-3 text-center">Yesterday</td>
        </tr>
        <tr class="border-b border-slate-100">
          <td class="phead2 py-1.5 px-3 text-left">Rank:</td>
          <td class="py-1.5 px-3 text-right tabular-nums whitespace-nowrap">
            <?php
            echo $gpartstats->get_stats_item('overall_rank') . html_rank_arrow($gpartstats -> get_stats_item('overall_change'));
            ?>
          </td>
          <td class="py-1.5 px-3 text-right tabular-nums whitespace-nowrap">
            <?php
            echo $gpartstats->get_stats_item('day_rank') . html_rank_arrow($gpartstats -> get_stats_item('day_change'));
            ?>
          </td>
        </tr>
        <tr class="border-b border-slate-100">
          <td class="phead2 py-1.5 px-3 text-left">Percentile:</td>
          <td class="py-1.5 px-3 text-right tabular-nums">
            <?php
            echo number_style_convert( 100 * (1 - ($gpartstats->get_stats_item('overall_rank') / $gprojstats->get_total_emails())), 2 );
            ?>
          </td>
          <td class="py-1.5 px-3 text-right tabular-nums">
            <?php
            echo number_style_convert( 100 * (1 - ($gpartstats->get_stats_item('day_rank') / $gprojstats->get_stats_item('participants'))), 2 ) ;
            ?>
          </td>
        </tr>
        <tr class="border-b border-slate-100">
          <td class="phead2 py-1.5 px-3 text-left"><?=$gproj->get_scaled_unit_name()?>:</td>
          <td class="py-1.5 px-3 text-right tabular-nums"><?=number_style_convert($gpartstats->get_stats_item('work_total') * $gproj->get_scale()) ?></td>
          <td class="py-1.5 px-3 text-right tabular-nums"><?=number_style_convert($gpartstats->get_stats_item('work_today') * $gproj->get_scale())?></td>
        </tr>
        <tr class="border-b border-slate-100">
          <td class="phead2 py-1.5 px-3 text-left"><?=$gproj->get_scaled_unit_name()?>/sec:</td>
          <td class="py-1.5 px-3 text-right tabular-nums">
            <?php if ($gpartstats->get_stats_item('days_working') > 0) {
                 echo number_style_convert($gpartstats->get_stats_item('work_total') * $gproj->get_scale() / (86400 * $gpartstats->get_stats_item('days_working')), 3);
               }
             ?>
          </td>
          <td class="py-1.5 px-3 text-right tabular-nums">
            <?php echo number_style_convert($gpartstats -> get_stats_item('work_today') * $gproj -> get_scale() / 86400, 3);
            ?>
          </td>
        </tr>
        <tr class="border-b border-slate-100">
          <td class="phead2 py-1.5 px-3 text-left"><?=$gproj -> get_unscaled_unit_name()?>:</td>
          <td class="py-1.5 px-3 text-right tabular-nums"><?=number_style_convert($gpartstats -> get_stats_item('work_total')) ?></td>
          <td class="py-1.5 px-3 text-right tabular-nums"><?php echo number_style_convert($gpartstats -> get_stats_item('work_today')) ?></td>
        </tr>
        <tr class="border-b border-slate-100">
          <td class="phead2 py-1.5 px-3 text-left"><?=$gproj -> get_unscaled_unit_name()?>/sec:</td>
          <td class="py-1.5 px-3 text-right tabular-nums">
            <?php if ($gpartstats->get_stats_item('days_working') > 0) {
                echo number_style_convert($gpartstats->get_stats_item('work_total') / (86400 * $gpartstats->get_stats_item('days_working')), 0);
            }
            ?>
          </td>
          <td class="py-1.5 px-3 text-right tabular-nums">
            <?php echo number_style_convert($gpartstats -> get_stats_item('work_today') / 86400, 0);
            ?>
          </td>
        </tr>
        <tr>
          <td class="phead2 py-1.5 px-3 text-left">Time Working:</td>
          <td class="py-1.5 px-3 text-right tabular-nums" colspan="2">
            <?php echo number_format($gpartstats -> get_stats_item('days_working')) . " day" . plural($gpartstats -> get_stats_item('days_working'));
            ?>
          </td>
        </tr>
      </table>
    </div>
        <?php if (($gproj -> get_type() == 'RC5' or $gproj -> get_type() == 'R72') && ($gpartstats -> get_stats_item('work_today') > 0)) {
            $odds = number_format($gprojstats->get_stats_item('work_units') / $gpartstats -> get_stats_item('work_today'));
            ?>
            <div class="mt-4">
              <div class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-center">
                <div class="text-lg font-bold text-indigo-700">1 in <?=$odds?></div>
                <div class="text-xs text-slate-600">odds this participant finds the key before anyone else does</div>
              </div>
            </div>
        <?php } ?>
    <p>

<?php
/*
  $pct_of_best = (float) $rs_rank->TODAY * $gproj->get_scale() / $best_day_units;
  if($pct_of_best == 1) {
?>
  <br>
  Yesterday was this participant's best day ever!
  </p>
<?php
  } elseif ( $best_day_units > 0 ) {
?>
  </p>
  <p>
  This is  <?php echo number_format($pct_of_best*100,0)?>  % of this participant's best day ever, which was
  <br>
   <?php echo sybase_date_format_long($best_day->DATE)?> when <?php echo number_format($best_day->WORK_UNITS,0)?>
   units were completed.
<?php if ($gproj->get_total_units() > 0 ) { ?>
were completed at a rate of <?=$best_rate?> Kkeys/sec.
<?php } ?>
  </p><!-- Thanks, Havard! -->
<?php
  }
*/
?>
    <?php ob_start(); ?>
<?php
$numfriends = count($gpart->get_friends());
if($numfriends >= 1) {
    // Friends plus this participant, best first.
    $cards = array(array($gpart, $gpartstats, true));
    for ($i = 0; $i < $numfriends; $i++) {
        $par = $gpart->get_friends($i);
        $cards[] = array($par, $par->get_current_stats(), false);
    }
    usort($cards, function ($x, $y) { return $y[1]->get_stats_item('work_total') <=> $x[1]->get_stats_item('work_total'); });
    $unit = $gproj->get_scaled_unit_name();
    ?>
    <div class="overflow-hidden rounded-lg border border-slate-200 shadow-sm">
      <div class="phead2 bg-slate-100 py-2 text-center">Friends</div>
      <div class="grid grid-cols-2 gap-3 bg-white p-3 sm:grid-cols-3 lg:grid-cols-6">
<?php foreach ($cards as $c) { ?>
        <div class="rounded-lg border p-3 text-sm <?=$c[2] ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-slate-50'?>">
          <div class="text-xs text-slate-500">Rank <?=$c[1]->get_stats_item('overall_rank') . html_rank_arrow($c[1]->get_stats_item('overall_change'))?></div>
          <?php if ($c[2]) { ?><div class="truncate font-medium"><?=safe_display($c[0]->get_display_name())?></div>
          <?php } else { ?><a class="block truncate font-medium" href="psummary.php?project_id=<?=$gproj->get_id()?>&amp;id=<?=(int) $c[0]->get_id()?>"><?=safe_display($c[0]->get_display_name())?></a><?php } ?>
          <div class="mt-1 tabular-nums"><?=number_style_convert($c[1]->get_stats_item('work_total') * $gproj->get_scale())?></div>
          <div class="text-xs text-slate-500"><?=$unit?> overall</div>
          <div class="mt-1 tabular-nums"><?=number_style_convert($c[1]->get_stats_item('work_today') * $gproj->get_scale())?></div>
          <div class="text-xs text-slate-500">yesterday</div>
        </div>
<?php } ?>
      </div>
    </div>
    <?php
}
?>
    <?php $friends_html = ob_get_clean(); ?>
    <?php
    $history = $gpartstats -> get_stats_history();
    include "../templates/phistory.inc";
    ?>
    <details class="mt-4 overflow-hidden rounded-lg border border-slate-200 bg-white text-left shadow-sm">
      <summary class="cursor-pointer p-4 font-medium">Neighbors</summary>
      <table class="dt w-full text-left text-sm">
        <thead><tr>
          <th class="thead text-left">Rank</th>
          <th class="thead text-left">Participant</th>
          <th class="thead text-right">Days</th>
          <th class="thead text-right">Overall <?=$gproj->get_scaled_unit_name()?></th>
          <th class="thead text-right">Yesterday <?=$gproj->get_scaled_unit_name()?></th>
        </tr></thead>
        <tbody>
        <?php
        foreach ($gpart->get_neighbors() as $nb) {
            par_list($nb, $nb->get_current_stats(), $gproj->get_scale(), $nb->get_id() == $gpart->get_id());
        }
        ?>
        </tbody>
      </table>
    </details>
    <?php } ?>
    <p class="mt-6">
    <form action="ppass.php" method="post">
        <div>
            <input type="hidden" name="project_id" value="<?=$gproj->get_id()?>">
            <input type="hidden" name="id" value="<?=$id?>">
            <input class="rounded bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700 cursor-pointer" type="submit" value="Please email me my password.">
        </div>
    </form>
    </p>
<?php
include "../templates/footer.inc";
?>
