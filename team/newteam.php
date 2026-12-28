<?php
// Team creation. ?step=1 notice, 2 how it works, 3 the form, 4 saves the team (the form's target).
// The user must be logged in (emailed link, ?t=) and not already be in a team. The new team
// uses their email as the coordinator email, and they join it on creation.

include "../etc/global.php";
require_once __DIR__ . "/../etc/psecure.php";

/** @return string a form field from the POST body, or '' if absent. */
function get_param(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

$app = App::boot();
$step = is_numeric($_GET['step'] ?? null) ? (int)$_GET['step'] : 1;
if ($step < 1 || $step > 4) $step = 1;
$app->title = $step === 4 ? "Adding Team data to stats..." : "New Team Creation - Information";
$app->lastupdate = $app->last_update('t');

if ($app->readonly_tmedit != 0 || $app->readonly_pedit != 0) {
    $app->abort('Team Creation Disabled', 'The site is currently read-only while we do some work on the server, so changes to teams and participants are blocked. Check back soon, and thanks for your patience.');
}

$gpart = participant_login();
$tok = urlencode($app->token);

$currentTeamId = $app->participants->getTeamId($gpart->id);
if ($currentTeamId > 0) {
    $currentTeam = $app->teams->find($currentTeamId);
    $teamLabel = $currentTeam === null ? "team #$currentTeamId" : safe_display($currentTeam->name);
    $app->abort('You are already in a team', "You are a member of $teamLabel. Leave your team before creating a new one: <a href=\"/participant/pedit.php?t=$tok\">edit your participant settings</a>.");
}

$field_cls = "w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500";
$label_cls = "block text-sm font-medium text-slate-700 mb-1";
include "../templates/header.php";

if ($step === 1) {
?>
<div class="mx-auto max-w-2xl text-center">
  <h1 class="phead mb-4">Team Registration Center</h1>
  <p class="mb-6 text-sm italic text-slate-600">Notice: It is very important that you read and understand the following before continuing.</p>

  <div class="mx-auto max-w-xl overflow-hidden rounded-lg border border-slate-200 bg-white p-6 text-left shadow-sm">
    <ul class="list-disc space-y-3 pl-5 text-sm text-slate-700">
      <li>It is quite likely that you do not need to register a team. Unless you are the official coordinator of a group of participants, you do not need to create a team.</li>
      <li>If you are working alone, under your own email, you do not need to create a team.</li>
      <li>If you are a member of a large team, but cannot find your team listed, you should probably not be creating a team. Only your team coordinator needs to perform this step. If your team is not listed, contact your coordinator and make sure your team is added properly.</li>
      <li>If you have not even looked to see if your team exists, you should <strong>not</strong> be creating a team. The stats system will allow similar teams to be created, so if you create a team that is redundant, your effort will become split. You have been warned.</li>
      <li>If there are other, existing teams that are similar to the team you are thinking about adding, perhaps you should reconsider your plans.</li>
    </ul>
  </div>

  <p class="mt-6">
    <a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="newteam.php?step=2&amp;t=<?=$tok?>">OK, OK, I still think that I'm doing the right thing</a>
  </p>
</div>
<?php
} elseif ($step === 2) {
?>
<div class="mx-auto max-w-2xl text-center">
  <p class="mb-6 text-sm italic text-slate-600">How does all this work?</p>

  <div class="mx-auto max-w-xl overflow-hidden rounded-lg border border-slate-200 bg-white p-6 text-left shadow-sm">
    <ul class="list-disc space-y-3 pl-5 text-sm text-slate-700">
      <li>The first step to creating a team is for you (the team coordinator) to register the team with the stats server. It is at this point that you will enter a brief description of the team, set the pointer to your team logo, enter your own personal email, and make any team configuration decisions as allowed. Congratulations! You are exactly where you need to be to do this.</li>
      <li>After your team is registered, your team will show up on the team selection lists based on the team category you have chosen.</li>
      <li>A password will be given to you for use in maintaining your team and updating your configuration.</li>
      <li>Each of the members of your team will need to have their own password assigned. They will do this by viewing their own personal statistics page (<a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="/participant/psummary.php?id=1">example</a>) and choosing the link at the bottom of the page. With this password, they will be able to choose which team they are a member of.</li>
      <li>As each member "joins" your team, your team will be credited for any blocks they have completed which are not credited to any other team. This means that participants who are already members of a team who switch to your team will NOT bring their blocks with them.</li>
      <li>Again, only "virgin" blocks from a new participant who is not a member of a team will be credited to your team. And, of course, any blocks completed in the future, for so long as that member is configured as a member of your team.</li>
    </ul>
  </div>

  <p class="mt-6">
    <a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="newteam.php?step=3&amp;t=<?=$tok?>">OK, Already! I've been waiting <i>months</i>. Let's get on with it!</a>
  </p>
</div>
<?php
} elseif ($step === 3) {
?>
<div class="mx-auto max-w-2xl text-center">
  <p class="mb-6 text-sm italic text-slate-600">What else do I need to know?</p>

  <div class="mx-auto max-w-xl overflow-hidden rounded-lg border border-slate-200 bg-white p-6 text-left shadow-sm">
    <ul class="list-disc space-y-3 pl-5 text-sm text-slate-700">
      <li>Below is a very condensed version of the information that you may configure for your team. This is the minimum you must provide to register your team.</li>
      <li>Your team will NOT be listed until after the next database update takes place. This could be anywhere from one minute to one day from now. Please be patient.</li>
      <li>Oh yeah. It'd be sorta nice if you like, recruited folks and stuff.</li>
    </ul>
  </div>

  <h2 class="phead mt-8 mb-4 text-lg">Team Information</h2>
  <form action="newteam.php?step=4" method="post" class="mx-auto max-w-xl space-y-4 overflow-hidden rounded-lg border border-slate-200 bg-white p-6 text-left shadow-sm">
    <input type="hidden" name="t" value="<?=safe_display($app->token)?>">
    <div>
      <label class="<?=$label_cls?>" for="name">Full Team Name</label>
      <input id="name" name="name" type="text" value="" size="50" maxlength="64" class="<?=$field_cls?>">
    </div>
    <div>
      <label class="<?=$label_cls?>" for="contactname">Coordinator Name (You)</label>
      <input id="contactname" name="contactname" type="text" value="<?=safe_display($gpart->contact_name)?>" size="50" maxlength="64" class="<?=$field_cls?>">
    </div>
    <div>
      <label class="<?=$label_cls?>" for="contactemail">Coordinator Email Address (Yours)</label>
      <input id="contactemail" name="contactemail" type="text" value="<?=safe_display($gpart->email)?>" size="50" maxlength="64" class="<?=$field_cls?>">
    </div>
    <div class="text-center">
      <input type="submit" value="This is exciting! When do I get my password?" class="cursor-pointer rounded bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-500">
    </div>
  </form>
</div>
<?php
} else {

  // Create the team object to save the information
  $newteam = new Team();
  $newteam->name = stripslashes(trim(get_param('name')));
  $newteam->contactname = stripslashes(trim(get_param('contactname')));
  $newteam->contactemail = stripslashes(trim(get_param('contactemail')));

  // Build a random password
  $passstring = "0Aa1Bb2Cc3Dd4Ee5Ff6Gg7Hh8Ii9JjKkLlMmNnOoPpQqRrSsTtUuVvWwXxYyZz";
  $password = "";
  for($i = 0; $i < 8; $i++)
  {
    $password .= substr($passstring, rand(0,strlen($passstring)-1), 1);
  }
  $newteam->set_password($password);

  $retVal = $app->teams->save($newteam);
  if($retVal != "")
  {
    // validation error
    ?>
    <div class="mx-auto max-w-md rounded-lg border border-red-200 bg-red-50 p-4 text-center text-sm text-red-700">
      <h2 class="mb-2 text-base font-semibold">Validation errors occurred</h2>
      <p><?=nl2br(safe_display($retVal))?></p>
      <p class="mt-3"><a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="javascript:history.back()">Go back and correct the problem</a></p>
    </div>
    <?php
    include "../templates/footer.php";
    exit(0);
  }

  if (!$app->participants->joinTeam($gpart, $newteam->id)) {
    $app->abort('Team created, but joining failed', "Team #{$newteam->id} was created, but we could not add you to it. Join it from <a href=\"/participant/pjointeam.php?team={$newteam->id}\">the join page</a>.");
  }

  $password = $newteam->get_password();
  $teamnum = $newteam->id;
?>
  <div class="mx-auto max-w-xl text-center">
    <h1 class="phead mb-6">Saving your new team&hellip;</h1>

    <div class="mx-auto grid max-w-md gap-4">
      <div class="rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Team number</p>
        <p class="mt-1 text-2xl font-bold tabular-nums text-red-700"><?=$teamnum?></p>
      </div>
    </div>

    <p class="mx-auto mt-6 max-w-md text-sm text-slate-600">
      You have been joined to your new team. It will show up in the stats after the next stats run.
    </p>

    <div class="mx-auto mt-6 max-w-md space-y-4 text-left text-sm">
      <div>
        <p class="text-slate-700">To edit your team information, use this page and enter the coordinator's email. We'll email you a login link:</p>
        <a class="break-all text-indigo-600 hover:text-indigo-800 hover:underline" href="tmedit.php?team=<?=$teamnum?>">https://stats.distributed.net/team/tmedit.php?team=<?=$teamnum?></a>
      </div>
    </div>
  </div>
<?php
}
include "../templates/footer.php";
