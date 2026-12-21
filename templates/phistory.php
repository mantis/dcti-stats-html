<?php

/** @param list<object{stats_date: string, work_units: int|float}> $history Newest first. */
function render_participant_history(App $app, array $history, string $friends_html): void
{
$ph_days = array();   // oldest first: [Y-m-d, units]
foreach (array_reverse($history) as $r) {
    $ph_days[] = array(gmdate('Y-m-d', strtotime($r->stats_date . ' UTC') ?: 0), round((float) $r->work_units * $app->project->scale));
}
$ph_unit = safe_display($app->project->scaled_unit_name);
?>
    <div id="history" class="mt-4 space-y-4 text-left">
<?php if (count($ph_days) == 0) { ?>
      <p class="text-center text-sm text-slate-600">No work history yet.</p>
    </div>
<?php } else {
    $ph_n = count($ph_days);
    $ph_last = strtotime($ph_days[$ph_n - 1][0] . ' UTC');
    $ph_total = 0; $ph_peak = $ph_days[0]; $ph_cur = 0; $ph_prev = 0;
    foreach ($ph_days as $d) {
        $ph_total += $d[1];
        if ($d[1] > $ph_peak[1]) $ph_peak = $d;
        $age = (int) round(($ph_last - strtotime($d[0] . ' UTC')) / 86400);
        if ($age < 30) $ph_cur += $d[1]; elseif ($age < 60) $ph_prev += $d[1];
    }
    $ph_chg = $ph_prev ? ($ph_cur / $ph_prev - 1) * 100 : null;
    $ph_fmt = static function (float $n): string { return number_format(round($n)); };
    $ph_lbl = static function (string $ymd): string { return gmdate('M j, Y', strtotime($ymd . ' UTC') ?: 0); };
    $ph_cards = array(
        array('Latest day', $ph_fmt($ph_days[$ph_n - 1][1]), $ph_lbl($ph_days[$ph_n - 1][0])),
        array('30-day average', $ph_fmt($ph_cur / 30), $ph_chg === null ? 'no prior 30 days' : ($ph_chg >= 0 ? '+' : '') . number_format($ph_chg, 1) . '% vs prior 30'),
        array('Best day', $ph_fmt($ph_peak[1]), $ph_lbl($ph_peak[0])),
        array('All-time total', $ph_fmt($ph_total), $ph_n . ' days with work'),
    );
    // JS gets day gaps + values rather than a date string per day.
    $ph_gaps = array(); $prev = null;
    foreach ($ph_days as $d) { $t = (int) (strtotime($d[0] . ' UTC') / 86400); $ph_gaps[] = $prev === null ? 0 : $t - $prev; $prev = $t; }
    $ph_vals = array_column($ph_days, 1);
?>
      <section class="grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-slate-300 bg-slate-300 sm:grid-cols-4">
<?php foreach ($ph_cards as $c) { ?>
        <div class="flex min-w-0 flex-col bg-white px-3 py-3"><span class="text-xs text-slate-600"><?=$c[0]?></span><span class="text-xl font-medium tabular-nums"><?=$c[1]?></span><span class="text-xs text-slate-500"><?=$c[2]?></span></div>
<?php } ?>
      </section>

      <section class="space-y-3 rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div class="inline-flex overflow-hidden rounded-md border border-slate-300 text-sm" role="group" aria-label="View">
            <button type="button" id="ph-v-recent" aria-pressed="true" class="px-3 py-1.5 text-slate-600 aria-pressed:bg-slate-100 aria-pressed:font-medium aria-pressed:text-slate-900">Last 90 days</button>
            <button type="button" id="ph-v-all" aria-pressed="false" class="border-l border-slate-300 px-3 py-1.5 text-slate-600 aria-pressed:bg-slate-100 aria-pressed:font-medium aria-pressed:text-slate-900">All time, by month</button>
          </div>
          <div id="ph-scale" hidden class="inline-flex overflow-hidden rounded-md border border-slate-300 text-sm" role="group" aria-label="Scale">
            <button type="button" id="ph-s-log" aria-pressed="true" class="px-3 py-1.5 text-slate-600 aria-pressed:bg-slate-100 aria-pressed:font-medium aria-pressed:text-slate-900">Log scale</button>
            <button type="button" id="ph-s-lin" aria-pressed="false" class="border-l border-slate-300 px-3 py-1.5 text-slate-600 aria-pressed:bg-slate-100 aria-pressed:font-medium aria-pressed:text-slate-900">Linear</button>
          </div>
        </div>
        <div id="ph-chart" data-chart="history" data-unit="<?=$ph_unit?>"
             data-start="<?=$ph_days[0][0]?>"
             data-gaps="<?=htmlspecialchars(json_encode($ph_gaps, JSON_THROW_ON_ERROR))?>"
             data-values="<?=htmlspecialchars(json_encode($ph_vals, JSON_THROW_ON_ERROR))?>" class="w-full text-sm text-slate-500"></div>
        <p id="ph-note" class="text-xs text-slate-600"></p>
        <noscript><p class="text-xs text-slate-500">The chart and the history tables need JavaScript.</p></noscript>
      </section>

<?=$friends_html?>
      <details class="rounded-lg border border-slate-200 bg-white shadow-sm">
        <summary class="cursor-pointer p-4 font-medium">Monthly history</summary>
        <div class="max-h-96 overflow-auto px-4 pb-4">
          <table class="dt w-full text-sm">
            <thead><tr class="sticky top-0 bg-white text-slate-600"><th class="py-1 text-left font-medium">Month</th><th class="py-1 text-right font-medium">Days active</th><th class="py-1 text-right font-medium"><?=$ph_unit?></th><th class="py-1 text-right font-medium">Avg per active day</th></tr></thead>
            <tbody id="ph-months"></tbody>
          </table>
        </div>
      </details>

      <details class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <summary class="cursor-pointer p-4 font-medium">Daily history</summary>
        <table class="dt w-full text-sm">
          <thead><tr><th class="thead text-left">Date</th><th class="thead text-right"><?=$ph_unit?></th><th class="thead"></th></tr></thead>
          <tbody id="ph-days"></tbody>
        </table>
      </details>
    </div>

    <?php require_once __DIR__ . '/uplot.php'; ?>
<?php } }
