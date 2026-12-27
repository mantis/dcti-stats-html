<?php
// Read-only team overview: details, status flags, per-project totals, joined members.
// Variables passed in url: team == team id

include "../etc/global.php";

$app = App::boot();
$gdb = $app->db;

$tid = (int)App::request_string('team', 'get');
$team = $tid > 0 ? $app->teams->find($tid) : null;
if ($team === null) {
	$app->abort('Not Found', 'No team found with that ID!', 404);
}
$tid = (int)$team->id;
$app->title = 'Team View';

$blocked = $gdb->query_bound_value('SELECT block_date FROM stats_team_blocked WHERE team_id = $1', [$tid]);
$redirect = $gdb->query_bound_value('SELECT new_id FROM new_team_id WHERE old_id = $1', [$tid]);
$redirected_from = $gdb->query_bound_value('SELECT old_id FROM new_team_id WHERE new_id = $1', [$tid]);
$contrib = (int)$gdb->query_bound_value('SELECT count(*) FROM email_contrib WHERE team_id = $1', [$tid]);
$joined_now = (int)$gdb->query_bound_value('SELECT count(*) FROM team_joins WHERE team_id = $1 AND last_date IS NULL', [$tid]);
$joined_ever = (int)$gdb->query_bound_value('SELECT count(DISTINCT id) FROM team_joins WHERE team_id = $1', [$tid]);

$projects = $gdb->query_bound_all_as('SELECT r.project_id, p.name, r.first_date, r.last_date, r.overall_rank,
		r.members_overall, r.members_current, r.work_total
	FROM team_rank r LEFT JOIN projects p USING (project_id)
	WHERE r.team_id = $1 ORDER BY r.project_id', [$tid], TviewProjectRow::class);

$show = App::request_string('show', 'get');
$cond = ['left' => 'AND j.last_date IS NOT NULL', 'all' => ''][$show] ?? 'AND j.last_date IS NULL';
$show = $show === 'left' || $show === 'all' ? $show : 'current';
$left_total = (int)$gdb->query_bound_value('SELECT count(*) FROM team_joins WHERE team_id = $1 AND last_date IS NOT NULL', [$tid]);
$total = ['current' => $joined_now, 'left' => $left_total, 'all' => $joined_now + $left_total][$show];
$per = 50;
$pages = max(1, intdiv($total + $per - 1, $per));
$page = min(max(1, (int)App::request_string('page', 'get')), $pages);

$members = $gdb->query_bound_all_as("SELECT j.id, p.email, j.join_date, j.last_date, j.leave_team_id, lt.name AS leave_name
	FROM team_joins j LEFT JOIN stats_participant p ON p.id = j.id
	LEFT JOIN stats_team lt ON lt.team = j.leave_team_id AND j.leave_team_id > 0
	WHERE j.team_id = \$1 $cond ORDER BY j.join_date DESC, j.id LIMIT $per OFFSET " . (($page - 1) * $per), [$tid], TviewMemberRow::class);

function mlink(int $tid, string $show, int $page): string
{
	return 'tview.php?team=' . $tid . '&show=' . $show . '&page=' . $page;
}

$empty = !$projects && $contrib === 0 && $joined_ever === 0 && !$redirect;

$th = 'px-3 py-1.5 text-left text-xs font-semibold uppercase tracking-wide text-slate-600';
$td = 'px-3 py-1.5 text-sm';
$box = 'mb-6 overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm';
$a = 'text-indigo-600 hover:underline';

include "etc/header.php";
?>
<div class="mx-auto max-w-4xl px-4 py-6">
  <p class="mb-1 text-center text-sm text-slate-600">
    <?=safe_display($team->name)?> (team <?=$tid?>)
    &middot; <a class="<?=$a?>" href="/team/tmsummary.php?team=<?=$tid?>">Public page</a>
  </p>

  <section class="<?=$box?> mt-4">
    <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Status</div>
    <ul class="space-y-1 p-4 text-sm">
      <li>Empty (no work, no joins, not a redirect): <strong><?=$empty ? 'YES' : 'no'?></strong></li>
      <li>Blocked: <?=$blocked ? 'since ' . safe_display($blocked) : 'no'?></li>
      <li>Redirects to: <?=$redirect ? '<a class="' . $a . '" href="tview.php?team=' . (int)$redirect . '">team ' . (int)$redirect . '</a>' : 'no'?></li>
      <li>Redirected from: <?=$redirected_from ? 'team ' . (int)$redirected_from : 'no'?></li>
      <li>Raw work rows (email_contrib): <?=$contrib?></li>
      <li>Members joined now / ever: <?=$joined_now?> / <?=$joined_ever?></li>
    </ul>
  </section>

  <section class="<?=$box?>">
    <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Projects</div>
    <table class="w-full"><thead><tr>
      <th class="<?=$th?>">Project</th><th class="<?=$th?>">First</th><th class="<?=$th?>">Last</th>
      <th class="<?=$th?>">Rank</th><th class="<?=$th?>">Members (ever / now)</th><th class="<?=$th?>">Work total</th>
    </tr></thead><tbody>
<?php if (!$projects) { ?><tr><td class="<?=$td?>" colspan="6">No ranked work</td></tr><?php } ?>
<?php foreach ($projects as $r) { ?>
      <tr class="border-t border-slate-100">
        <td class="<?=$td?>"><?=safe_display($r->name ?? "project {$r->project_id}")?></td>
        <td class="<?=$td?>"><?=$r->first_date?></td><td class="<?=$td?>"><?=$r->last_date?></td>
        <td class="<?=$td?>"><?=(int)$r->overall_rank?></td>
        <td class="<?=$td?>"><?=(int)$r->members_overall?> / <?=(int)$r->members_current?></td>
        <td class="<?=$td?>"><?=safe_display($r->work_total)?></td>
      </tr>
<?php } ?>
    </tbody></table>
  </section>

  <section class="<?=$box?>">
    <div class="phead2 bg-slate-100 px-4 py-2 text-sm flex flex-wrap justify-between gap-2">
      <span>Members (<?=$total?>)</span>
      <span>
<?php foreach (['current' => "Current ($joined_now)", 'left' => "Left ($left_total)", 'all' => 'All'] as $k => $label) { ?>
        <a class="<?=$a?><?=$k === $show ? ' font-bold' : ''?>" href="<?=mlink($tid, $k, 1)?>"><?=$label?></a>
<?php } ?>
      </span>
    </div>
    <table class="w-full"><thead><tr>
      <th class="<?=$th?>">Participant</th><th class="<?=$th?>">Email</th><th class="<?=$th?>">Joined</th>
      <th class="<?=$th?>">Left</th><th class="<?=$th?>">Left to</th>
    </tr></thead><tbody>
<?php if (!$members) { ?><tr><td class="<?=$td?>" colspan="5">No members</td></tr><?php } ?>
<?php foreach ($members as $r) { ?>
      <tr class="border-t border-slate-100">
        <td class="<?=$td?>"><a class="<?=$a?>" href="pview.php?id=<?=(int)$r->id?>"><?=(int)$r->id?></a></td>
        <td class="<?=$td?>"><?=safe_display($r->email ?? '')?></td>
        <td class="<?=$td?>"><?=$r->join_date?></td>
        <td class="<?=$td?>"><?=$r->last_date ?? '<em>current</em>'?></td>
        <td class="<?=$td?>"><?=(int)$r->leave_team_id > 0
            ? '<a class="' . $a . '" href="tview.php?team=' . (int)$r->leave_team_id . '">' . (int)$r->leave_team_id . ': ' . safe_display($r->leave_name ?? '(deleted)') . '</a>'
            : ($r->last_date === null ? '' : '<em>no team</em>')?></td>
      </tr>
<?php } ?>
    </tbody></table>
<?php if ($pages > 1) { ?>
    <div class="flex items-center justify-between border-t border-slate-100 px-4 py-2 text-sm">
      <span>Page <?=$page?> of <?=$pages?></span>
      <span class="space-x-3">
<?php if ($page > 1) { ?><a class="<?=$a?>" href="<?=mlink($tid, $show, 1)?>">&laquo; First</a> <a class="<?=$a?>" href="<?=mlink($tid, $show, $page - 1)?>">&lsaquo; Prev</a><?php } ?>
<?php if ($page < $pages) { ?><a class="<?=$a?>" href="<?=mlink($tid, $show, $page + 1)?>">Next &rsaquo;</a> <a class="<?=$a?>" href="<?=mlink($tid, $show, $pages)?>">Last &raquo;</a><?php } ?>
      </span>
    </div>
<?php } ?>
  </section>
</div>
<?php include "etc/footer.php"; ?>
