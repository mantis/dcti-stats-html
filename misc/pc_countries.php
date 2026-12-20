<?php
 $outname = "countries";

 include "../etc/global.php";
 
 $app = App::boot();
 $gproj = $app->project;
 $project_id = $app->project_id;

 $app->display_last_update('e');
 $yesterday = $app->source === 'y';
 $country_rows = $app->projectStats->countries($gproj, $yesterday);

 // Top 10 countries by the metric this view is sorted on, plus an "Other"
 // bucket for the remainder - a bar chart doesn't read well much past that.
 $bar_top = array_slice($country_rows, 0, 10);
 $bar_other = 0;
 foreach (array_slice($country_rows, 10) as $row) {
   $bar_other += ($yesterday ? $row->units_today : $row->units_total);
 }
 // The first row is the largest individual value in the selected order.
 $largest = $yesterday ? ($bar_top[0]->units_today ?? 0) : ($bar_top[0]->units_total ?? 0);
 $bar_max = max($largest, $bar_other, 1);

 if (count($bar_top) > 0) {
?>
   <div class="mx-auto max-w-3xl overflow-hidden rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
    <div class="text-sm font-semibold text-slate-700">Top countries by <?=$gproj->scaled_unit_name?> (<?=$yesterday ? 'yesterday' : 'overall'?>)</div>
    <div class="bars">
<?php
   foreach ($bar_top as $row) {
     $flagcls = file_exists("../images/icons/flags/{$row->code}.gif") ? "flag-{$row->code}" : "";
     $value = $yesterday ? $row->units_today : $row->units_total;
     $pct = round(min(100, max(1, 100 * $value / $bar_max)), 1);
?>
     <div>
      <span><span class="flag <?=$flagcls?>" role="img" aria-label="<?=safe_display($row->code)?>"></span> <?=safe_display($row->country)?></span>
      <span><span style="width:<?=$pct?>%"></span></span>
      <span><?=number_style_convert($value)?></span>
     </div>
<?php
   }
   if ($bar_other > 0) {
     $pct = round(min(100, max(1, 100 * $bar_other / $bar_max)), 1);
?>
     <div class="o">
      <span>Other</span>
      <span><span style="width:<?=$pct?>%"></span></span>
      <span><?=number_style_convert($bar_other)?></span>
     </div>
<?php
   }
?>
    </div>
   </div>
<?php
 }

 print "
	 <div class=\"mx-auto mt-4 max-w-3xl overflow-hidden rounded-lg border border-slate-200 shadow-sm\">
	  <table class=\"w-full text-sm dt\">
	   <thead><tr>
            <th class=\"thead\" colspan=2>&nbsp;</th>";
 if ($yesterday) {
   print "
	    <th class=\"thead text-center\" colspan=2><a class=\"text-slate-100 hover:underline\" href=\"$outname.php?project_id=$project_id&source=o\">Overall</a></th>
	    <th class=\"thead text-center\" colspan=2>Yesterday</th>";
 } else {
   print "
	    <th class=\"thead text-center\" colspan=2>Overall</th>
	    <th class=\"thead text-center\" colspan=2><a class=\"text-slate-100 hover:underline\" href=\"$outname.php?project_id=$project_id&source=y\">Yesterday</a></th>";
 }
?>
           </tr>
	   <tr>
	    <th class="thead text-left">Nationality</th>
	    <th class="thead text-center">People</th>
	    <th class="thead text-center"><?=$gproj->scaled_unit_name?></th>
	    <th class="thead text-center"><?=$gproj->scaled_unit_name?>/Person</th>
	    <th class="thead text-center"><?=$gproj->scaled_unit_name?></th>
	    <th class="thead text-center"><?=$gproj->scaled_unit_name?>/Person</th>
	   </tr></thead>
<?php

 foreach ($country_rows as $row) {
   print "<tr>";
   $recs = $row->recs;
   $units_total = $row->units_total;
   $units_today = $row->units_today;
   $f_recs = number_style_convert($recs);
   $f_units_total = number_style_convert($units_total);
   $f_blockavg_total = number_style_convert($units_total/$recs);
   $f_units_today = number_style_convert($units_today);
   $f_blockavg_today = number_style_convert($units_today/$recs);
   $flagcls = file_exists("../images/icons/flags/{$row->code}.gif") ? "flag-{$row->code}" : "";
?>
	    <td><span class="inline-flex items-center gap-1.5"><span class="flag <?=$flagcls?>" role="img" aria-label="<?=safe_display($row->code)?>"></span> <?=safe_display($row->country)?></span></td>
	    <td class="n"><?=$f_recs?></td>
	    <td class="n"><?=$f_units_total?></td>
	    <td class="n"><?=$f_blockavg_total?></td>
	    <td class="n"><?=$f_units_today?></td>
	    <td class="n"><?=$f_blockavg_today?></td>
	   </tr>
<?php
 }
?>
	</table>
	</div>
	<p class="mx-auto mt-4 max-w-3xl text-xs text-slate-500">
	 Note: Nationalities listed on this page are only reflective of
	 those participants who have designated their nationality when
	 <a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="/participant/pedit.php">editing</a> their participant information.
	 No attempt has been made to derive nationalities from participant
	 email addresses.
	</p>

