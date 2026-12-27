<?php
// Read-only participant overview: projects worked, team history, work per team.
// Variables passed in url: id == participant id

include "../etc/global.php";

$app = App::boot();
$gdb = $app->db;

$gpart = $app->participants->find((int)$app->id, true);
if ($gpart === null) {
	$app->abort('Not Found', 'No participant found with that ID!', 404);
}
$id = (int)$gpart->id;
$app->title = 'Participant View';

$projects = $gdb->query_bound_all_as('SELECT r.project_id, p.name, r.first_date, r.last_date, r.overall_rank, r.work_total
	FROM email_rank r LEFT JOIN projects p USING (project_id)
	WHERE r.id = $1 ORDER BY r.project_id', [$id], PviewProjectRow::class);

$joins = $gdb->query_bound_all_as('SELECT j.team_id, t.name, j.join_date, j.last_date
	FROM team_joins j LEFT JOIN stats_team t ON t.team = j.team_id
	WHERE j.id = $1 ORDER BY j.join_date DESC', [$id], PviewJoinRow::class);

$credit = $gdb->query_bound_all_as('SELECT m.project_id, p.name AS project, m.team_id, t.name, m.first_date, m.last_date, m.work_total
	FROM team_members m LEFT JOIN projects p USING (project_id) LEFT JOIN stats_team t ON t.team = m.team_id
	WHERE m.id = $1 ORDER BY m.project_id, m.first_date', [$id], PviewCreditRow::class);

$recent = $gdb->query_bound_all_as('SELECT p.project_id, p.name, c.date, c.work_units, c.team_id, t.name AS team_name, l.latest
	FROM projects p
	CROSS JOIN LATERAL (SELECT max(date) AS latest FROM email_contrib WHERE project_id = p.project_id) l
	JOIN email_contrib c ON c.project_id = p.project_id AND c.id = $1 AND c.date > l.latest - 14
	LEFT JOIN stats_team t ON t.team = c.team_id
	WHERE p.status = \'O\' ORDER BY p.project_id, c.date DESC', [$id], PviewRecentRow::class);
$active = $gdb->query_bound_all_as('SELECT p.project_id, p.name, l.latest
	FROM projects p CROSS JOIN LATERAL (SELECT max(date) AS latest FROM email_contrib WHERE project_id = p.project_id) l
	WHERE p.status = \'O\' ORDER BY p.project_id', [], PviewActiveRow::class);
$recent_by = [];
foreach ($recent as $r) {
	$recent_by[$r->project_id][] = $r;
}

$th = 'px-3 py-1.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600';
$td = 'px-3 py-1.5 text-sm';
$box = 'mb-6 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm';

function team_link(int $id, ?string $name): string
{
	return '<a class="text-indigo-600 hover:underline" href="tview.php?team=' . $id . '">'
		. $id . ': ' . safe_display($name ?? '(deleted)') . '</a>';
}

include "etc/header.php";
?>
<div class="mx-auto max-w-4xl px-4 py-6">
  <p class="mb-1 text-center text-sm text-slate-600">
    <?=safe_display($gpart->email)?> (id <?=$id?>, listmode <?=(int)$gpart->listmode?>)
    &middot; <a class="text-indigo-600 hover:underline" href="pedit.php?id=<?=$id?>">Edit</a>
  </p>

  <section class="<?=$box?> mt-4">
    <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Projects worked</div>
    <table class="w-full"><thead><tr>
      <th class="<?=$th?>">Project</th><th class="<?=$th?>">First</th><th class="<?=$th?>">Last</th>
      <th class="<?=$th?>">Overall rank</th><th class="<?=$th?>">Work total</th>
    </tr></thead><tbody>
<?php if (!$projects) { ?><tr><td class="<?=$td?>" colspan="5">No work recorded</td></tr><?php } ?>
<?php foreach ($projects as $r) { ?>
      <tr class="border-t border-slate-100">
        <td class="<?=$td?>"><?=safe_display($r->name ?? "project {$r->project_id}")?></td>
        <td class="<?=$td?>"><?=$r->first_date?></td><td class="<?=$td?>"><?=$r->last_date?></td>
        <td class="<?=$td?>"><?=(int)$r->overall_rank?></td><td class="<?=$td?>"><?=safe_display($r->work_total)?></td>
      </tr>
<?php } ?>
    </tbody></table>
  </section>

  <section class="<?=$box?>">
    <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Recent work (last 14 days, active projects)</div>
<?php foreach ($active as $p) { $days = $recent_by[$p->project_id] ?? []; ?>
    <div class="border-t border-slate-100 px-4 py-2 text-sm font-medium">
      <?=safe_display($p->name)?> <span class="font-normal text-slate-500">&middot; 14 days to <?=$p->latest ?? 'n/a'?></span>
    </div>
<?php if (!$days) { ?>
    <p class="px-4 pb-2 text-sm text-slate-500">No work in this period</p>
<?php } else { ?>
    <table class="w-full"><thead><tr>
      <th class="<?=$th?>">Date</th><th class="<?=$th?>">Work</th><th class="<?=$th?>">Team</th>
    </tr></thead><tbody>
<?php foreach ($days as $r) { ?>
      <tr class="border-t border-slate-100">
        <td class="<?=$td?>"><?=$r->date?></td>
        <td class="<?=$td?>"><?=safe_display($r->work_units)?></td>
        <td class="<?=$td?>"><?=$r->team_id ? team_link((int)$r->team_id, $r->team_name) : '<em>none</em>'?></td>
      </tr>
<?php } ?>
    </tbody></table>
<?php } } ?>
  </section>

  <section class="<?=$box?>">
    <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Team history (joins)</div>
    <table class="w-full"><thead><tr>
      <th class="<?=$th?>">Team</th><th class="<?=$th?>">Joined</th><th class="<?=$th?>">Left</th>
    </tr></thead><tbody>
<?php if (!$joins) { ?><tr><td class="<?=$td?>" colspan="3">Never joined a team</td></tr><?php } ?>
<?php foreach ($joins as $r) { ?>
      <tr class="border-t border-slate-100">
        <td class="<?=$td?>"><?=team_link((int)$r->team_id, $r->name)?></td>
        <td class="<?=$td?>"><?=$r->join_date?></td>
        <td class="<?=$td?>"><?=$r->last_date ?? '<em>current</em>'?></td>
      </tr>
<?php } ?>
    </tbody></table>
  </section>

  <section class="<?=$box?>">
    <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Work credited to teams</div>
    <table class="w-full"><thead><tr>
      <th class="<?=$th?>">Project</th><th class="<?=$th?>">Team</th><th class="<?=$th?>">First</th>
      <th class="<?=$th?>">Last</th><th class="<?=$th?>">Work total</th>
    </tr></thead><tbody>
<?php if (!$credit) { ?><tr><td class="<?=$td?>" colspan="5">No team work</td></tr><?php } ?>
<?php foreach ($credit as $r) { ?>
      <tr class="border-t border-slate-100">
        <td class="<?=$td?>"><?=safe_display($r->project ?? "project {$r->project_id}")?></td>
        <td class="<?=$td?>"><?=team_link((int)$r->team_id, $r->name)?></td>
        <td class="<?=$td?>"><?=$r->first_date?></td><td class="<?=$td?>"><?=$r->last_date?></td>
        <td class="<?=$td?>"><?=safe_display($r->work_total)?></td>
      </tr>
<?php } ?>
    </tbody></table>
  </section>
</div>
<?php include "etc/footer.php"; ?>
