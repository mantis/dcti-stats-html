<?php
//
// participant_login() (etc/psecure.php) logs the user in from an emailed link (?t=).
// Input may come from the url, http headers, or a client cookie

include "../etc/global.php";
$app = App::boot();
$gdb = $app->db;
$gproj = $app->project;
$id = $app->id;

require_once __DIR__ . "/../etc/psecure.php";
$gpart = participant_login();
$id = $gpart->id;

// Form posts back to this page; saved fields are re-read below so the page shows the new values.
$saveError = null;
$friendIds = [];
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['dem_yob']) && $app->readonly_pedit == 0) {
  $listas = (int) App::request_string('listas', 'post');
  if ($gpart->listmode <= 2 && $listas <= 2)
    $gpart->listmode = $listas;
  $gpart->nonprofit = (int) App::request_string('nonprofit', 'post');
  $gpart->dem_yob = (int) App::request_string('dem_yob', 'post');
  $gpart->dem_heard = (int) App::request_string('dem_heard', 'post');
  $gpart->dem_gender = stripslashes(App::request_string('dem_gender', 'post'));
  $gpart->dem_motivation = (int) App::request_string('dem_motivation', 'post');
  $gpart->dem_country = stripslashes(App::request_string('dem_country', 'post'));
  $gpart->contact_name = stripslashes(App::request_string('contact_name', 'post'));
  $gpart->contact_phone = stripslashes(App::request_string('contact_phone', 'post'));
  $gpart->motto = stripslashes(App::request_string('motto', 'post'));
  foreach (range('a', 'e') as $letter) {
    $friendIds[] = (int) App::request_string('friend_' . $letter, 'post');
  }

  $saveError = $app->participants->save($gpart, $friendIds);
}

$app->title = 'Participant Edit';
$nonprofit = $gpart->nonprofit;

$team = $app->participants->getTeamId($gpart->id);
$teamname = "Not a team member";
if( $team > 0 ) {
	$teamname = "Invalid team";
        $teamptr = $app->teams->find($team);
        if($teamptr !== null && $teamptr->id > 0)
          $teamname = $teamptr->name;
        $teamptr = null;
}

$npresult = $gdb->query("select * from STATS_nonprofit order by nonprofit");
$npoptions = '<option value="0">None Selected</option>';
while ($npdata = $gdb->fetch_object($npresult)) {
    $npbuf = DBValue::integer($npdata->nonprofit);
    $sel = ($npbuf == $nonprofit) ? ' selected' : '';
    $npoptions .= "<option value=\"$npbuf\"$sel>" . safe_display(DBValue::text($npdata->name)) . "</option>";
}

$countryresult = $gdb->query("select * from STATS_country order by country");
$mycountry = $gpart->dem_country ?? '';

$countryoptions = '<option value="">None Selected</option>';
while ($country = $gdb->fetch_object($countryresult)) {
    $countryCode = DBValue::text($country->code);
    $sel = ($countryCode == $mycountry) ? ' selected' : '';
    $countryoptions .= "<option value=\"$countryCode\"$sel>" . safe_display(DBValue::text($country->country)) . "</option>";
}

// Shared field styling, used inline below and in $lmlist's <select>.
$field_cls = "w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500";
$label_cls = "block text-sm font-medium text-slate-700 mb-1";

$sel_obscure = '';
$sel_realname = '';

$lmlist = '';
$lmmore = '';
if($gpart->listmode <= 2) {
	switch ($gpart->listmode) {
		case 0:
			$sel_obscure = 'selected';
			break;
		case 1:
			$sel_obscure = 'selected';
			break;
		case 2:
			$sel_realname = 'selected';
			break;
	}
	$lmlist = "
          <select name=\"listas\" class=\"$field_cls\">
          <option value=\"1\" $sel_obscure>List me as 'Participant $id'.</option>
          <option value=\"2\" $sel_realname>List me using my real name.</option>
          </select>";
} else { // @TODO any code about list_mode from here on should never get reached as psecure should block it...
	switch ($gpart->listmode) {
		case 8:
		case 18:
			$lmlist = 'This participant is a known hacker.';
			break;
		case 9:
		case 19:
			$lmlist = 'This participant is a known spammer.';
			break;
		case 11:
			$lmlist = 'This participant is a team address.';
			break;
	}
	if ($gpart->listmode >= 10) {
		$lmmore = "This participant will not be ranked or listed.";
	}
}

$hsel_dunno = '';
$hsel_friend = '';
$hsel_banner = '';
$hsel_link = '';
$hsel_sig = '';
$hsel_press = '';
$hsel_promo = '';

switch ($gpart->dem_heard) {
	case 0:
		$hsel_dunno="selected";
		break;
	case 1:
		$hsel_friend="selected";
		break;
	case 2:
		$hsel_banner="selected";
		break;
	case 3:
		$hsel_link="selected";
		break;
	case 4:
		$hsel_sig="selected";
		break;
	case 5:
		$hsel_press="selected";
		break;
	case 99:
		$hsel_promo="selected";
		break;
}

$gsel_male = '';
$gsel_female = '';
switch ($gpart->dem_gender ?? '') {
	case "M":
		$gsel_male="selected";
		break;
	case "F":
		$gsel_female="selected";
		break;
}

$msel_dunno='';
$msel_cool='';
$msel_politic='';
$msel_cash='';
$msel_cow='';
$msel_sex='';
$msel_stats='';

switch ($gpart->dem_motivation) {
	case 0:
		$msel_dunno="selected";
		break;
	case 1:
		$msel_cool="selected";
		break;
	case 2:
		$msel_politic="selected";
		break;
	case 3:
		$msel_cash="selected";
		break;
	case 4:
		$msel_stats="selected";
		break;
	case 5:
		$msel_cow="selected";
		break;
	case 6:
		$msel_sex="selected";
		break;
}

include "../templates/header.php";
$app->display_last_update();

?>
  <div class="mx-auto max-w-2xl">
    <h1 class="phead mb-1">Participant Configuration</h1>
    <p class="mb-6 text-center text-sm text-slate-600"><?=safe_display($gpart->email)?></p>

<?php if ($app->readonly_pedit != 0) { ?>
    <div class="mx-auto max-w-md rounded-lg border border-red-200 bg-red-50 p-4 text-center text-sm text-red-700">
      <strong>Read-only.</strong> The server is currently undergoing maintenance. As a result, you cannot currently edit your details. Sorry for any inconvenience.
    </div>
<?php } else { ?>
<?php if ($saveError === '') { ?>
    <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-center text-sm text-emerald-700" role="status">
      Your information has been saved.
      <a class="font-medium underline" href="psummary.php?project_id=<?=$gproj->id?>&amp;id=<?=(string)$gpart->id?>">Return to your participant summary</a>
    </div>
<?php } elseif ($saveError !== null) { ?>
    <div class="mb-6 rounded-lg border border-red-200 bg-red-50 p-3 text-center text-sm text-red-700" role="alert">
      <?=nl2br(htmlspecialchars(trim($saveError)))?>
    </div>
<?php } ?>
    <form action="pedit.php" method="post" class="space-y-6">
      <input name="id" type="hidden" value="<?=(string)$gpart->id?>">
      <input name="t" type="hidden" value="<?=safe_display($app->token)?>">
      <input name="project_id" type="hidden" value="<?=$gproj->id?>">

      <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Team &amp; Listing</div>
        <div class="space-y-4 p-4">
          <div>
            <span class="<?=$label_cls?>">Team</span>
            <p class="text-sm text-slate-600"><?=safe_display("$team: $teamname")?></p>
            <p class="mt-1 text-xs text-slate-500">
              To join a team, visit that team's stats summary page.
<?php if ($team != 0) { ?>
              If you do not wish to be on a team, click <a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="pjointeam.php?team=0&amp;t=<?=urlencode($app->token)?>">here</a>.
<?php } ?>
            </p>
          </div>
          <div>
            <label class="<?=$label_cls?>" for="nonprofit">Non-Profit</label>
            <select id="nonprofit" name="nonprofit" class="<?=$field_cls?>">
              <?=$npoptions?>
            </select>
          </div>
          <div>
            <span class="<?=$label_cls?>">List Mode</span>
            <?=$lmlist?>
<?php if ($lmmore != '') { ?>
            <p class="mt-1 text-xs text-slate-500"><?=safe_display($lmmore)?></p>
<?php } ?>
          </div>
        </div>
      </section>

      <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Motto</div>
        <div class="space-y-2 p-4">
          <textarea name="motto" rows="5" class="<?=$field_cls?>"><?=safe_display($gpart->motto)?></textarea>
          <ul class="list-disc space-y-0.5 pl-5 text-xs text-slate-500">
            <li>[B]bold text[/B]</li>
            <li>[I]italic text[/I]</li>
            <li>[BR] new line</li>
            <li>[URL=http://location/]description[/URL]</li>
            <li>[CENTER]center text[/CENTER]</li>
            <li>[IMG=http://location/image.gif]</li>
          </ul>
        </div>
      </section>

      <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Friends</div>
        <div class="grid grid-cols-2 gap-4 p-4 sm:grid-cols-3">
<?php if ($saveError === null || $saveError === '') {
    $friendIds = array_column($app->participantStats->getFriends($gpart->id), 'id');
}
foreach (range('a', 'e') as $f => $letter) { ?>
          <div>
            <label class="<?=$label_cls?>" for="friend_<?=$letter?>">Friend #<?=$f + 1?></label>
            <input id="friend_<?=$letter?>" name="friend_<?=$letter?>" value="<?=($friendIds[$f] ?? 0) ?: ''?>" class="<?=$field_cls?>">
          </div>
<?php } ?>
        </div>
      </section>

      <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Contact Details</div>
        <div class="grid gap-4 p-4 sm:grid-cols-2">
          <div>
            <label class="<?=$label_cls?>" for="contact_name">Real Name</label>
            <input id="contact_name" name="contact_name" value="<?=safe_display($gpart->contact_name)?>" class="<?=$field_cls?>">
          </div>
          <div>
            <label class="<?=$label_cls?>" for="contact_phone">Phone Number</label>
            <input id="contact_phone" name="contact_phone" value="<?=safe_display($gpart->contact_phone)?>" class="<?=$field_cls?>">
          </div>
        </div>
      </section>

      <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="phead2 bg-slate-100 px-4 py-2 text-sm">About You</div>
        <div class="grid gap-4 p-4 sm:grid-cols-2">
          <div>
            <label class="<?=$label_cls?>" for="dem_yob">Year you were born</label>
            <input id="dem_yob" name="dem_yob" value="<?=$gpart->dem_yob?>" size="4" class="<?=$field_cls?>">
          </div>
          <div>
            <label class="<?=$label_cls?>" for="dem_gender">Gender</label>
            <select id="dem_gender" name="dem_gender" class="<?=$field_cls?>">
              <option value="">Private</option>
              <option value="M" <?=$gsel_male?>>Male</option>
              <option value="F" <?=$gsel_female?>>Female</option>
            </select>
          </div>
          <div>
            <label class="<?=$label_cls?>" for="dem_country">Country</label>
            <select id="dem_country" name="dem_country" class="<?=$field_cls?>">
              <?=$countryoptions?>
            </select>
          </div>
          <div>
            <label class="<?=$label_cls?>" for="dem_heard">How did you hear about distributed.net?</label>
            <select id="dem_heard" name="dem_heard" class="<?=$field_cls?>">
              <option value="0" <?=$hsel_dunno?>>Who knows? I've slept since then.</option>
              <option value="1" <?=$hsel_friend?>>A friend told me about it.</option>
              <option value="2" <?=$hsel_banner?>>I clicked on a banner.</option>
              <option value="3" <?=$hsel_link?>>I followed a link from someone's page.</option>
              <option value="4" <?=$hsel_sig?>>Saw it in someone's .signature file.</option>
              <option value="5" <?=$hsel_press?>>Read an article about it.</option>
              <option value="99" <?=$hsel_promo?>>None of the above, you need more options!</option>
            </select>
          </div>
          <div class="sm:col-span-2">
            <label class="<?=$label_cls?>" for="dem_motivation">Why do you participate?</label>
            <select id="dem_motivation" name="dem_motivation" class="<?=$field_cls?>">
              <option value="0" <?=$msel_dunno?>>Why not?</option>
              <option value="1" <?=$msel_cool?>>It's really cool!</option>
              <option value="2" <?=$msel_politic?>>To fight the man! It's all about politics.</option>
              <option value="3" <?=$msel_cash?>>I need the money.</option>
              <option value="4" <?=$msel_stats?>>I love stats.</option>
              <option value="5" <?=$msel_cow?>>The cow is soooooo cute.</option>
              <option value="6" <?=$msel_sex?>>To attract the opposite sex.</option>
            </select>
          </div>
        </div>
      </section>

      <div class="text-center">
        <input type="submit" value="Update my information" class="cursor-pointer rounded bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-500">
      </div>
    </form>
<?php } ?>

    <div class="mx-auto mt-10 max-w-lg text-center text-sm text-slate-600">
      <p>If this address is no longer current/valid, you may &ldquo;retire&rdquo; its blocks into another email address. Before you can do this, you should update all of your clients to your new email address and wait for that new address to appear in the stats database.</p>
<?php if ($app->readonly_pretire == 0) { ?>
      <p class="mt-2"><a class="text-indigo-600 hover:text-indigo-800 hover:underline" href="pretire.php?t=<?=urlencode($app->token)?>">Retire this email address permanently</a></p>
<?php } else { ?>
      <p class="mt-2 text-slate-400">Retiring is temporarily unavailable.</p>
<?php } ?>
    </div>

    <div class="mx-auto mt-10 max-w-lg text-center">
      <h2 class="phead mb-2 text-lg">All information is completely confidential</h2>
      <p class="text-sm text-slate-600">Name and phone number are so we can reach you if your client finds the winning block. The other details just help us understand who's running the client and how to best attract new people.</p>
    </div>
  </div>
<?php
include "../templates/footer.php";
?>
