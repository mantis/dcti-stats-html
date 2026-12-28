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
   <div class="mx-auto max-w-4xl text-left">

     <section class="mt-4">
       <h2 class="text-xl font-bold text-slate-900">Status overview</h2>
       <div class="mt-4 max-w-xs overflow-x-auto rounded-lg border border-slate-200 shadow-sm">
         <table class="w-full text-sm">
           <tbody>
<?php foreach (array(
    'Total stubs'     => number_style_convert($totalStubs),
    'Stubs done'      => number_style_convert($stubsDone),
    'Stubs verified'  => number_style_convert($stubsVerified),
    'Stubs yesterday' => number_style_convert($stubDelta),
    '% complete'      => $totPctComp . '%',
) as $label => $value) { ?>
             <tr class="border-b border-slate-100">
               <th scope="row" class="py-2 px-3 text-left font-medium text-slate-700"><?=$label?></th>
               <td class="py-2 px-3 text-right tabular-nums"><?=$value?></td>
             </tr>
<?php } ?>
           </tbody>
         </table>
       </div>
     </section>

     <section class="mt-14">
       <h2 class="text-xl font-bold text-slate-900">Projected completion times</h2>
       <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200 shadow-sm">
         <table class="w-full text-sm">
           <thead>
             <tr class="border-b border-slate-200 bg-slate-50 text-left text-xs font-medium uppercase tracking-wide text-slate-500">
               <th class="py-2 px-3">Based on</th>
               <th class="py-2 px-3 text-right">Daily stubs</th>
               <th class="py-2 px-3 text-right">Projected end date</th>
             </tr>
           </thead>
           <tbody>
<?php foreach (array(
    '1 day'          => $stubDelta,
    '3 day average'  => $delta3Day,
    '7 day average'  => $delta7Day,
    '14 day average' => $delta14Day,
    '30 day average' => $delta30Day,
) as $label => $delta) {
    if ($delta <= 0) continue; ?>
             <tr class="border-b border-slate-100">
               <th scope="row" class="py-2 px-3 text-left font-medium text-slate-700"><?=$label?></th>
               <td class="py-2 px-3 text-right tabular-nums"><?=number_style_convert($delta)?></td>
               <td class="py-2 px-3 text-right tabular-nums"><?=ogr_end_date($app->lastupdate, $stubsLeft, $delta)?></td>
             </tr>
<?php } ?>
           </tbody>
         </table>
       </div>
     </section>

     <section class="mt-14">
       <h2 class="text-xl font-bold text-slate-900">Stubspaces</h2>
       <div class="mt-4 overflow-x-auto rounded-lg border border-slate-200 shadow-sm">
         <table class="w-full min-w-[40rem] text-sm">
           <thead>
             <tr class="border-b border-slate-200 bg-slate-50 text-right text-xs font-medium uppercase tracking-wide text-slate-500">
               <th class="py-2 px-3 text-left">Name</th>
               <th class="py-2 px-3">Total</th>
               <th class="py-2 px-3">Done</th>
               <th class="py-2 px-3">Verified</th>
               <th class="py-2 px-3">Yesterday</th>
               <th class="py-2 px-3">Remaining</th>
               <th class="py-2 px-3">% complete</th>
             </tr>
           </thead>
           <tbody>
<?php
foreach ($stubspaceList as $stubspace) {
  $pctComplete = $stubspace->completionFraction();
  $remaining = $stubspace->total_stubs * 2 - $stubspace->stubs_done - $stubspace->stubs_verified;
  if($pctComplete == 1 && $remaining > 0)
  {
    $pctComplete = .9999;
  }
?>
             <tr class="border-b border-slate-100 text-right tabular-nums">
               <th scope="row" class="py-2 px-3 text-left font-medium text-slate-700"><?=safe_display($stubspace->name)?></th>
               <td class="py-2 px-3"><?=number_style_convert($stubspace->total_stubs)?></td>
               <td class="py-2 px-3"><?=number_style_convert($stubspace->stubs_done)?></td>
               <td class="py-2 px-3"><?=number_style_convert($stubspace->stubs_verified)?></td>
               <td class="py-2 px-3"><?=number_style_convert($stubspace->stub_delta)?></td>
               <td class="py-2 px-3"><?=number_style_convert($remaining)?></td>
               <td class="py-2 px-3">
                 <?=$pctComplete * 100?>%
                 <div class="mt-1 h-2.5 w-full rounded-full bg-slate-200"><div class="h-2.5 rounded-full bg-indigo-600" style="width: <?=min(100, max(0, $pctComplete * 100))?>%"></div></div>
               </td>
             </tr>
<?php } ?>
           </tbody>
         </table>
       </div>
     </section>

   </div>
<?php
include "../templates/footer.php";
