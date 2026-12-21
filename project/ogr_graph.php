<?php
// vi: ts=2 sw=2 tw=120 syntax=php
// OGR Phase 1/2 completion history, rendered client-side with uPlot.
// Replaces the old jpgraph-generated static PNG (see git history for
// project/ogr_graph.php's jpgraph version and etc/jpgraph/, removed).
// Data comes from project/ogr_graph_data.php.

include "../etc/global.php";

$app = App::boot();
$project_id = $app->project_id;

$app->title = "OGR-$project_id Completion Statistics";

include "../templates/header.php";
?>

<div class="mx-auto max-w-3xl">
  <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
    <div id="ogr-graph" data-chart="ogr" data-project-id="<?=$project_id?>" class="h-80 w-full text-sm text-slate-500">Loading chart&hellip;</div>
    <noscript>
      <p class="text-sm text-slate-600">This chart needs JavaScript. The underlying data is available as JSON at
        <a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="ogr_graph_data.php?project_id=<?=$project_id?>">ogr_graph_data.php?project_id=<?=$project_id?></a>.
      </p>
    </noscript>
  </div>
</div>

<?php require_once __DIR__ . '/../templates/uplot.php'; ?>
<?php include "../templates/footer.php"; ?>
