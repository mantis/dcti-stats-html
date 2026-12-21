<?php
// vi: ts=2 sw=2 tw=120 syntax=php
// Keyrate history, rendered client-side with uPlot from our own
// daily_summary data (json/rate_history_data.php). Used to embed a fixed
// set of pre-rendered PNGs from an external server (bovine.statsdev...)
// for a handful of hardcoded project ids; now works for any project with
// daily_summary history.

include "etc/global.php";
$app = App::boot();
$gproj = $app->project;
$project_id = $app->project_id;

$app->title = "Keyrate History";

include "templates/header.php";
?>

<div class="mx-auto max-w-4xl">
  <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
    <div class="flex flex-wrap gap-2" id="keyrate-ranges">
      <button type="button" class="keyrate-range-btn rounded border border-indigo-200 bg-indigo-50 px-3 py-1 text-sm font-medium text-indigo-700 hover:bg-indigo-100" data-days="7">1 Week</button>
      <button type="button" class="keyrate-range-btn rounded border border-indigo-200 bg-indigo-50 px-3 py-1 text-sm font-medium text-indigo-700 hover:bg-indigo-100" data-days="30">1 Month</button>
      <button type="button" class="keyrate-range-btn rounded border border-indigo-200 bg-indigo-50 px-3 py-1 text-sm font-medium text-indigo-700 hover:bg-indigo-100" data-days="365">1 Year</button>
      <button type="button" class="keyrate-range-btn rounded border border-indigo-200 bg-indigo-50 px-3 py-1 text-sm font-medium text-indigo-700 hover:bg-indigo-100" data-days="1095">3 Years</button>
      <button type="button" class="keyrate-range-btn rounded border border-indigo-200 bg-indigo-50 px-3 py-1 text-sm font-medium text-indigo-700 hover:bg-indigo-100" data-days="3650">10 Years</button>
    </div>
    <div id="keyrate-chart" data-chart="keyrate" data-project-id="<?=$project_id?>" data-unit="<?=htmlspecialchars($gproj->scaled_unit_name)?>" class="mt-4 h-96 w-full text-sm text-slate-500">Loading chart&hellip;</div>
    <noscript>
      <p class="mt-4 text-sm text-slate-600">This chart needs JavaScript. The underlying data is available as JSON at
        <a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="/json/rate_history_data.php?project_id=<?=$project_id?>&amp;days=365">/json/rate_history_data.php?project_id=<?=$project_id?>&amp;days=365</a>.
      </p>
    </noscript>
  </div>
</div>

<?php require_once __DIR__ . '/templates/uplot.php'; ?>
<?php include "templates/footer.php"; ?>
