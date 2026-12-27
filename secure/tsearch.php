<?php
// Variables Passed in url:
//   st == Search Term

include "../etc/global.php";

$app = App::boot();
$gproj = $app->project;
$id = $app->id;
$st = trim(App::request_string('st', 'get'));
$app->title = "Team Search: [".safe_display($st)."]";

$app->lastupdate = $app->last_update('t');

if (!is_numeric($st) && strlen($st) < 3) {
  include "etc/header.php";
  ?>
  <div class="mx-auto max-w-3xl px-4 py-6">
    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
      <div class="font-semibold">There was an error processing your request</div>
      <p class="mt-1">Search text must be at least 3 characters.</p>
    </div>
  </div>
  <?php
  include "etc/footer.php";
  exit;
}

if (is_numeric($st)) {
  $team = $app->teams->find((int)$st);
  $result = $team !== null && $team->id === (int)$st ? [$team] : [];
} else {
  $result = $app->teamStats->searchAll($st, 50);
}
$rows = count($result);

if ($rows == 1) {
  // Only one hit, jump straight to the team summary
  $id = $result[0]->id;
  header("Location: tview.php?team=$id");
  exit;
}

include "etc/header.php";
?>
  <div class="mx-auto max-w-3xl px-4 py-6">
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
      <table class="w-full text-sm">
        <tr>
          <th class="thead w-32 text-left">Team ID</th>
          <th class="thead text-left">Team Name</th>
          <th class="thead text-right">Members (now / ever)</th>
        </tr>
<?php if ($rows <= 0) { ?>
        <tr><td colspan="3" class="px-3 py-4 text-center text-slate-500">No Matching Records Found</td></tr>
<?php } ?>
<?php for ($i = 0; $i < $rows; $i++) {
  $id = $result[$i]->id;
  $href = "tview.php?team=$id";
?>
        <tr class="border-b border-slate-100 last:border-0 <?php echo $i % 2 == 0 ? 'bg-white' : 'bg-slate-50'; ?>">
          <td class="px-3 py-1.5 text-left tabular-nums"><a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="<?php echo $href; ?>"><?php echo $id; ?></a></td>
          <td class="px-3 py-1.5 text-left"><a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="<?php echo $href; ?>"><?php echo safe_display($result[$i]->name); ?></a></td>
          <td class="px-3 py-1.5 text-right tabular-nums"><?php echo ($result[$i]->stats->members_current ?? 0) . ' / ' . ($result[$i]->stats->members_overall ?? 0); ?></td>
        </tr>
<?php } ?>
      </table>
    </div>
    <p class="mt-3 text-sm text-slate-500">Only the first 50 results are returned.</p>
  </div>
<?php include "etc/footer.php"; ?>
