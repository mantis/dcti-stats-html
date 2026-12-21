// Project charts share the same date axis and loading behaviour.
function axis(options = {}) {
  return { stroke: '#475569', grid: { stroke: '#e2e8f0' }, ...options };
}

function projectChart(container) {
  const { chart, projectId, unit } = container.dataset;
  const buttons = document.querySelectorAll('.' + chart + '-range-btn');
  let plot;
  let request;

  async function load(days) {
    request?.abort();
    const controller = request = new AbortController();
    const config = chartOptions(chart, unit);
    const query = new URLSearchParams({ project_id: projectId });
    if (days) query.set('days', days);

    try {
      const response = await fetch(config.endpoint + '?' + query, { signal: controller.signal });
      if (!response.ok) throw new Error('Chart request failed');
      const rows = await response.json();
      if (controller.signal.aborted) return;
      plot?.destroy();
      plot = null;
      if (!rows.length) {
        container.textContent = config.empty;
        return;
      }

      const dates = rows.map(row => Math.floor(Date.parse(row.date) / 1000));
      const values = config.values.map(value => rows.map(value));
      container.textContent = '';
      plot = new uPlot({
        width: container.clientWidth,
        height: 360,
        axes: [axis(), axis()],
        ...config.options,
      }, [dates, ...values], container);
    } catch (error) {
      if (controller.signal.aborted) return;
      plot?.destroy();
      plot = null;
      container.textContent = 'Unable to load chart data.';
    }
  }

  function select(days) {
    buttons.forEach(button => {
      const active = button.dataset.days === days;
      button.classList.toggle('bg-indigo-600', active);
      button.classList.toggle('text-white', active);
      button.classList.toggle('bg-indigo-50', !active);
      button.classList.toggle('text-indigo-700', !active);
      button.setAttribute('aria-pressed', String(active));
    });
    load(days);
  }

  buttons.forEach(button => button.addEventListener('click', () => select(button.dataset.days)));
  select(chart === 'ogr' ? null : '30');
}

function chartOptions(chart, unit) {
  switch (chart) {
    case 'keyrate':
      return {
        endpoint: '/json/rate_history_data.php',
        empty: 'No keyrate history available for this project.',
        values: [row => row.rate],
        options: {
          series: [{}, { label: unit + '/sec', stroke: '#4f46e5', width: 2 }],
        },
      };
    case 'participation':
      return {
        endpoint: '/json/participation_history_data.php',
        empty: 'No participation history available for this project.',
        values: [row => row.participants, row => row.teams],
        options: {
          scales: { teams: {} },
          series: [
            {},
            { label: 'Active participants', stroke: '#4f46e5', width: 2 },
            { label: 'Active teams', stroke: '#d97706', width: 2, scale: 'teams' },
          ],
          axes: [
            axis(),
            axis({ label: 'Participants' }),
            axis({ label: 'Teams', scale: 'teams', side: 1, grid: { show: false } }),
          ],
        },
      };
    case 'sparkline':
      return {
        endpoint: '/json/rate_history_data.php',
        empty: 'No recent history available.',
        values: [row => row.rate],
        options: {
          height: 64,
          cursor: { show: false },
          legend: { show: false },
          series: [{}, { stroke: '#4f46e5', width: 2, points: { show: false } }],
          axes: [{ show: false }, { show: false }],
          scales: { x: { time: true } },
        },
      };
    case 'ogr':
      return {
        endpoint: '/project/ogr_graph_data.php',
        empty: 'No completion history available for this project yet.',
        values: [
          row => row.pass1 / 1e6,
          row => row.pass2 / 1e6,
          row => row.count > 0 ? ((row.pass1 / row.count + row.pass2 / row.count) / 2) * 100 : 0,
        ],
        options: {
          height: 320,
          scales: { pct: { range: [0, 100] } },
          series: [
            {},
            { label: 'Pass 1 stubs (M)', stroke: '#4f46e5', width: 2 },
            { label: 'Pass 2 stubs (M)', stroke: '#dc2626', width: 2 },
            { label: '% complete', stroke: '#d97706', width: 2, scale: 'pct' },
          ],
          axes: [
            {},
            axis({ label: 'Stubs (millions)' }),
            axis({ label: '% complete', scale: 'pct', side: 1, grid: { show: false } }),
          ],
        },
      };
  }
}

function participantHistory(chartEl) {
  const { start: START, unit: UNIT } = chartEl.dataset;
  const GAPS = JSON.parse(chartEl.dataset.gaps);
  const VALS = JSON.parse(chartEl.dataset.values);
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

  // Monthly table, newest first; months with no work are skipped.
  $('ph-months').innerHTML = MONTHS.filter(function (o) { return o.days; }).reverse().map(function (o) {
    return '<tr><td>' + MON[o.m] + ' ' + o.y + '</td><td class="n">' + o.days + '</td><td class="n">' + fmt(o.v) +
      '</td><td class="n">' + fmt(o.v / o.days) + '</td></tr>';
  }).join('');

  // Daily table, newest first (built here, not in the HTML, to keep the page small)
  var maxDay = peak[1] || 1;
  $('ph-days').innerHTML = DAILY.slice().reverse().map(function (r) {
    return '<tr><td>' + r[0] + '</td><td class="n">' + fmt(r[1]) + '</td><td><div class="h-2 rounded-full bg-indigo-600" style="width:' +
      (Math.floor(r[1] / maxDay * 200) + 1) + 'px"></div></td></tr>';
  }).join('');

  // Chart (uPlot; hover values come from its built-in legend)
  var plot = null, state = {view: 'recent', log: true};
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
}

document.querySelectorAll('[data-chart]').forEach(container => {
  if (container.dataset.chart === 'history') {
    participantHistory(container);
  } else {
    projectChart(container);
  }
});
