<?php
// ************ OGR Status                           ***
// ************ Filename: ogr_status.php             ***

// ************ Setup any USE statements and initialize variables
include "../etc/global.php";

$app = App::boot();
include "../etc/markup.php";

$stubspaceList = $app->ogrStubspaces->current();
$totalStubs = 0;
$stubsDone = 0;
$stubsVerified = 0;
$stubDelta = 0;
$delta3Day = 0;
$delta7Day = 0;
$delta14Day = 0;
$delta30Day = 0;

$app->lastupdate = '';
foreach ($stubspaceList as $stubspace) {
  if ($app->lastupdate === '' && $stubspace->stats_date !== null) {
    $app->lastupdate = $stubspace->reportDate();
  }
  $totalStubs += $stubspace->total_stubs;
  $stubsDone += $stubspace->stubs_done;
  $stubsVerified += $stubspace->stubs_verified;
  $stubDelta += $stubspace->stub_delta;
  $delta3Day += (float)$stubspace->delta_3day_average;
  $delta7Day += (float)$stubspace->delta_7day_average;
  $delta14Day += (float)$stubspace->delta_14day_average;
  $delta30Day += (float)$stubspace->delta_30day_average;
}

$stubsLeft = 2 * $totalStubs - $stubsDone - $stubsVerified;
$totPctComp = $totalStubs > 0 ? round(($stubsDone + $stubsVerified) / (2*$totalStubs), 4) * 100 : 0;
if($totPctComp == 100 && $stubsLeft != 0)
{
  $totPctComp = 99.99;
}

$app->title = "Stubspace Status";
#$app->lastupdate = $app->last_update('e');

$app->project_filter = array(25, 26, 27, 28);

include "../templates/header.php";

$nextRowClass = "row2";

/**
 * The date a count of remaining stubs runs out at a daily rate, as "dd-Mon-YYYY".
 *
 * @param string|null $lastupdate  the date of the latest stats.
 * @param int|float $stubsLeft  stubs still to do.
 * @param int|float $delta  stubs done per day.
 * @return string
 */
function ogr_end_date($lastupdate, $stubsLeft, $delta): string
{
  return date('d-M-Y', (int)strtotime($lastupdate ?? '') + (int)(round($stubsLeft / $delta, 0) * 86400));
}
?>
<h3 align="center">Status Overview</h3>
<table align="center" border="0" cellspacing="0" cellpadding="0">
<tr>
  <td style="width: 150px; font-weight: bold">Total Stubs:</td>
  <td style="width: 150px; text-align: right;"><?=number_style_convert($totalStubs)?></td>
</tr>
<tr>
  <td style="width: 150px; font-weight: bold">Stubs Done:</td>
  <td style="width: 150px; text-align: right;"><?=number_style_convert($stubsDone)?></td>
</tr>
<tr>
  <td style="width: 150px; font-weight: bold">Stubs Verified:</td>
  <td style="width: 150px; text-align: right;"><?=number_style_convert($stubsVerified)?></td>
</tr>
<tr>
  <td style="width: 150px; font-weight: bold">Stubs Yesterday:</td>
  <td style="width: 150px; text-align: right;"><?=number_style_convert($stubDelta)?></td>
</tr>
<tr>
  <td style="width: 150px; font-weight: bold">% Complete:</td>
  <td style="width: 150px; text-align: right;"><?=$totPctComp?>%</td>
</tr>
</table>
<br />
<h3 align="center">Projected Completion Times</h3>
<table align="center" border="1" cellspacing="0" cellpadding="2" class="tborder">
<tr>
  <th class="thead">&nbsp;</th>
  <th class="thead">Daily Stubs</th>
  <th class="thead">Projected End Date</th>
</tr>
<?php
if($stubDelta > 0) {
  $endDate = ogr_end_date($app->lastupdate, $stubsLeft, $stubDelta);
?>
<tr class="<?=$nextRowClass?>">
  <td class="thead">1 Day Average</td>
  <td align="right"><?=number_style_convert($stubDelta)?></td>
  <td align="center"><?=$endDate?></td>
</tr>
<?php
  $nextRowClass = "row1";
}

if($delta3Day > 0) {
?>
<tr class="<?=$nextRowClass?>">
  <td class="thead">3 Day Average</td>
  <td align="right"><?=number_style_convert($delta3Day)?></td>
  <td align="center"><?=ogr_end_date($app->lastupdate, $stubsLeft, $delta3Day)?></td>
</tr>
<?php
  $nextRowClass = ($nextRowClass == "row1")?"row2":"row1";
}

if($delta7Day > 0) {
?>
<tr class="<?=$nextRowClass?>">
  <td class="thead">7 Day Average</td>
  <td align="right"><?=number_style_convert($delta7Day)?></td>
  <td align="center"><?=ogr_end_date($app->lastupdate, $stubsLeft, $delta7Day)?></td>
</tr>
<?php
  $nextRowClass = ($nextRowClass == "row1")?"row2":"row1";
}

if($delta14Day > 0) {
?>
<tr class="<?=$nextRowClass?>">
  <td class="thead">14 Day Average</td>
  <td align="right"><?=number_style_convert($delta14Day)?></td>
  <td align="center"><?=ogr_end_date($app->lastupdate, $stubsLeft, $delta14Day)?></td>
</tr>
<?php
  $nextRowClass = ($nextRowClass == "row1")?"row2":"row1";
}

if($delta30Day > 0) {
?>
<tr class="<?=$nextRowClass?>">
  <td class="thead">30 Day Average</td>
  <td align="right"><?=number_style_convert($delta30Day)?></td>
  <td align="center"><?=ogr_end_date($app->lastupdate, $stubsLeft, $delta30Day)?></td>
</tr>
<?php
}
?>
</table>
<br />
<h3 align="center">Detailed Stubspace Status</h3>
<table border="1" cellspacing="0" cellpadding="2" width="800" align="center" class="tborder">
<tr>
  <th rowspan="2" class="thead">Name</th>
  <th colspan="5" class="thead">Stubs</th>
  <th rowspan="2" class="thead" colspan="2">% Complete</th>
</tr>
<tr>
  <th class="thead">Total</th>
  <th class="thead">Done</th>
  <th class="thead">Verified</th>
  <th class="thead">Yesterday</th>
  <th class="thead">Remaining</th>
</tr>
<?php
foreach ($stubspaceList as $i => $stubspace) {
  $statsClass = ($i % 2 == 0) ? "row2" : "row1";
  $pctComplete = $stubspace->completionFraction();
  $barLength = round(150 * $pctComplete, 0);
  $stubsLeft = $stubspace->total_stubs * 2 - $stubspace->stubs_done - $stubspace->stubs_verified;
  if($pctComplete == 1 && $stubsLeft > 0)
  {
    $pctComplete = .9999;
  }
?>
<tr class="<?=$statsClass?>">
  <td><?=safe_display($stubspace->name)?></td>
  <td align="right"><?=number_style_convert($stubspace->total_stubs)?></td>
  <td align="right"><?=number_style_convert($stubspace->stubs_done)?></td>
  <td align="right"><?=number_style_convert($stubspace->stubs_verified)?></td>
  <td align="right"><?=number_style_convert($stubspace->stub_delta)?></td>
  <td align="right"><?=number_style_convert($stubsLeft)?></td>
  <td align="right"><?=$pctComplete * 100?>%</td>
  <td width="152"><img src="/images/bar.jpg" height="15" width="<?=$barLength?>" alt="<?=$pctComplete?>" /></td>
</tr>
<?php
}
echo "</table>\n";
echo "<br /><br />";

include "../templates/footer.php";

?>
