<?php
// Participant history: summary cards, chart and monthly table (server-rendered), plus the daily table (built by JS).
// Shared by participant/psummary.php. Expects $history (newest-first rows with stats_date + work_units, from
// ParticipantStats::get_stats_history()), $gproj and $project_id/$id.
// Optional: $friends_html, the Friends box from psummary.php, printed between the chart and the Monthly history block.
//
// Scripters: the same data is available as JSON at /json/phistory.php (project_id and id parameters).

$ph_days = array();   // oldest first: [Y-m-d, units]
foreach (array_reverse($history) as $r) {
    $ph_days[] = array(gmdate('Y-m-d', strtotime($r->stats_date . ' UTC')), round((float) $r->work_units * $gproj->get_scale()));
}
$ph_unit = safe_display($gproj->get_scaled_unit_name());
?>
    <div id="history" class="mt-4 space-y-4 text-left">
<?php if (count($ph_days) == 0) { ?>
      <p class="text-center text-sm text-slate-600">No work history yet.</p>
    </div>
<?php } else {
    $ph_n = count($ph_days);
    $ph_last = strtotime($ph_days[$ph_n - 1][0] . ' UTC');
    $ph_total = 0; $ph_peak = $ph_days[0]; $ph_cur = 0; $ph_prev = 0; $ph_months = array();
    foreach ($ph_days as $d) {
        $ph_total += $d[1];
        if ($d[1] > $ph_peak[1]) $ph_peak = $d;
        $age = (int) round(($ph_last - strtotime($d[0] . ' UTC')) / 86400);
        if ($age < 30) $ph_cur += $d[1]; elseif ($age < 60) $ph_prev += $d[1];
        $m = substr($d[0], 0, 7);
        if (!isset($ph_months[$m])) $ph_months[$m] = array(0, 0);
        $ph_months[$m][0]++; $ph_months[$m][1] += $d[1];
    }
    $ph_chg = $ph_prev ? ($ph_cur / $ph_prev - 1) * 100 : null;
    $ph_fmt = function ($n) { return number_format(round($n)); };
    $ph_lbl = function ($ymd) { return gmdate('M j, Y', strtotime($ymd . ' UTC')); };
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
        <div id="ph-chart" class="w-full text-sm text-slate-500"></div>
        <p id="ph-note" class="text-xs text-slate-600"></p>
        <noscript><p class="text-xs text-slate-500">The chart needs JavaScript; the monthly table below has the same data.</p></noscript>
      </section>

<?=$friends_html ?? ''?>
      <details class="rounded-lg border border-slate-200 bg-white shadow-sm">
        <summary class="cursor-pointer p-4 font-medium">Monthly history</summary>
        <div class="max-h-96 overflow-auto px-4 pb-4">
          <table class="dt w-full text-sm">
            <thead><tr class="sticky top-0 bg-white text-slate-600"><th class="py-1 text-left font-medium">Month</th><th class="py-1 text-right font-medium">Days active</th><th class="py-1 text-right font-medium"><?=$ph_unit?></th><th class="py-1 text-right font-medium">Avg per active day</th></tr></thead>
            <tbody>
<?php foreach (array_reverse($ph_months, true) as $m => $v) { ?>
              <tr><td><?=gmdate('M Y', strtotime($m . '-01 UTC'))?></td><td class="n"><?=$v[0]?></td><td class="n"><?=$ph_fmt($v[1])?></td><td class="n"><?=$ph_fmt($v[1] / $v[0])?></td></tr>
<?php } ?>
            </tbody>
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

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/uplot@1/dist/uPlot.min.css">
    <script src="https://cdn.jsdelivr.net/npm/uplot@1/dist/uPlot.iife.min.js"></script>
    <script>
    (function () {
      var START = <?=json_encode($ph_days[0][0])?>, GAPS = <?=json_encode($ph_gaps)?>, VALS = <?=json_encode($ph_vals)?>;
      var UNIT = <?=json_encode(html_entity_decode($ph_unit))?>;
      var DAY = 864e5;
      var MON = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
      var BAR = '#2f6fab', AVG = '#c0561a', GRID = '#ddd', MUTED = '#777';
      var $ = function (id) { return document.getElementById(id); };
      var fmt = function (n) { return Math.round(n).toLocaleString('en-US'); };
      var toD = function (s) { return new Date(s + 'T00:00:00Z'); };
      var iso = function (d) { return d.toISOString().slice(0, 10); };
      var label = function (d) { return MON[d.getUTCMonth()] + ' ' + d.getUTCDate() + ', ' + d.getUTCFullYear(); };
      function short(v) {
        if (v >= 1e9) return +(v / 1e9).toFixed(1) + 'G';
        if (v >= 1e6) return +(v / 1e6).toFixed(1) + 'M';
        if (v >= 1e3) return +(v / 1e3).toFixed(1) + 'K';
        return String(v);
      }

      // Rebuild [date, units] pairs from the compact gaps.
      var DAILY = [], t = toD(START).getTime();
      GAPS.forEach(function (g, i) { t += g * DAY; DAILY.push([iso(new Date(t)), VALS[i]]); });

      var byDate = {}, peak = DAILY[0];
      DAILY.forEach(function (r) { byDate[r[0]] = r[1]; if (r[1] > peak[1]) peak = r; });
      var last = toD(DAILY[DAILY.length - 1][0]), first = toD(DAILY[0][0]);

      // Last 90 calendar days; days without work are null.
      var RECENT = [], avg7 = [];
      for (var i = 89; i >= 0; i--) {
        var d = new Date(last - i * DAY);
        RECENT.push({d: d, v: byDate[iso(d)] || null});
      }
      RECENT.forEach(function (o) {
        var s = 0;
        for (var k = 0; k < 7; k++) s += byDate[iso(new Date(o.d - k * DAY))] || 0;
        avg7.push(s / 7);
      });

      // One entry per calendar month, first to last.
      var MONTHS = [], mIdx = {};
      for (var y = first.getUTCFullYear(), m = first.getUTCMonth(); y < last.getUTCFullYear() || (y === last.getUTCFullYear() && m <= last.getUTCMonth()); ) {
        var key = y + '-' + ('0' + (m + 1)).slice(-2);
        mIdx[key] = MONTHS.push({y: y, m: m, key: key, v: 0, days: 0}) - 1;
        if (++m === 12) { m = 0; y++; }
      }
      DAILY.forEach(function (r) { var o = MONTHS[mIdx[r[0].slice(0, 7)]]; o.v += r[1]; o.days++; });

      // Daily table, newest first (built here, not in the HTML, to keep the page small)
      var maxDay = peak[1] || 1;
      $('ph-days').innerHTML = DAILY.slice().reverse().map(function (r) {
        return '<tr><td>' + r[0] + '</td><td class="n">' + fmt(r[1]) + '</td><td><div class="h-2 rounded-full bg-indigo-600" style="width:' +
          (Math.floor(r[1] / maxDay * 200) + 1) + 'px"></div></td></tr>';
      }).join('');

      // Chart (uPlot; hover values come from its built-in legend)
      var chartEl = $('ph-chart'), plot = null, state = {view: 'recent', log: true};
      var ts = function (d) { return d.getTime() / 1000; };
      var axis = {stroke: MUTED, grid: {stroke: GRID, width: 1}, ticks: {stroke: GRID, width: 1}};
      var yAxis = {stroke: MUTED, grid: {stroke: GRID, width: 1}, ticks: {stroke: GRID, width: 1}, size: 60,
        values: function (u, vals) { return vals.map(function (v) { return v == null ? null : short(v); }); }};

      function draw() {
        if (plot) plot.destroy();
        var recent = state.view === 'recent', log = !recent && state.log;
        var items = recent ? RECENT : MONTHS;
        // Log scale cannot plot zero, so empty periods stay null.
        var xs = items.map(function (o) { return recent ? ts(o.d) : Date.UTC(o.y, o.m, 1) / 1000; });
        var ys = items.map(function (o) { return o.v || null; });
        var bars = {paths: uPlot.paths.bars({size: [recent ? 0.8 : 0.9, 100]}), points: {show: false}};
        var series = [{label: 'Date', value: function (u, v) {
          if (v == null) return '--';
          var d = new Date(v * 1000);
          return recent ? label(d) : MON[d.getUTCMonth()] + ' ' + d.getUTCFullYear();
        }}, {label: UNIT + (recent ? ' per day' : ' per month'), stroke: BAR, fill: BAR, width: 0,
          value: function (u, v) { return v == null ? 'none' : fmt(v); }}];
        series[1].paths = bars.paths; series[1].points = bars.points;
        var data = [xs, ys];
        if (recent) {
          series.push({label: '7-day avg', stroke: AVG, width: 2, points: {show: false}, value: function (u, v) { return v == null ? '' : fmt(v); }});
          data.push(avg7);
        }
        plot = new uPlot({
          width: chartEl.clientWidth,
          height: chartEl.clientWidth < 520 ? 240 : 300,
          series: series,
          axes: [axis, log ? Object.assign({}, yAxis, {splits: function (u, i, min, max) {
            var s = []; for (var p = 1; p <= max; p *= 10) s.push(p); return s; }}) : yAxis],
          scales: {x: {time: true}, y: log ? {distr: 3, log: 10, range: function (u, min, max) { return [1, Math.pow(10, Math.ceil(Math.log10(max)))]; }} : {range: function (u, min, max) { return [0, max * 1.05]; }}},
          cursor: {points: {show: false}},
        }, data, chartEl);
        $('ph-note').textContent = recent
          ? 'Each bar is one UTC day. Days with no work are left empty.'
          : log ? 'Each gridline is 10× the one below, so small early months and large recent ones both show. Months with no work are left empty.'
                : 'Linear scale shows true proportions; small early months may be too small to see.';
      }

      function press(id, on) { $(id).setAttribute('aria-pressed', on); }
      function setView(v) { state.view = v; press('ph-v-recent', v === 'recent'); press('ph-v-all', v === 'all'); $('ph-scale').hidden = v === 'recent'; draw(); }
      function setScale(l) { state.log = l; press('ph-s-log', l); press('ph-s-lin', !l); draw(); }
      $('ph-v-recent').onclick = function () { setView('recent'); };
      $('ph-v-all').onclick = function () { setView('all'); };
      $('ph-s-log').onclick = function () { setScale(true); };
      $('ph-s-lin').onclick = function () { setScale(false); };
      new ResizeObserver(function () { if (plot) plot.setSize({width: chartEl.clientWidth, height: plot.height}); }).observe(chartEl);
      draw();
    })();
    </script>
<?php } ?>
