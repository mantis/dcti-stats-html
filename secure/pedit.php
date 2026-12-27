<?php
//
// psecure.inc will obtain $id and $pass from the user.
// Input may come from the url, http headers, or a client cookie
  
include "../etc/global.php";
$app = App::boot();
$gdb = $app->db;
$gproj = $app->project;
$pass = $app->pass;
$id = $app->id;


if (is_int($_REQUEST['id']))
	$id = $_REQUEST['id'];

$gpart = $app->participants->find($id, true);
if ($gpart === null) {
	$app->abort('Not Found', 'No participant found with that ID!', 404);
}

$app->title = 'Participant Edit';  
// @todo - nonprofit + global vars?
$nonprofit = $gpart->nonprofit;
$password = $gpart->get_password();

$team = $app->participants->getTeamId($gpart->id);
// get a team object or is that pointless for id/name?
$teamname = "Not a team member";
if( $team > 0 ) {
	$teamname = "Invalid team";
        $teamptr = $app->teams->find($team);
        if($teamptr !== null && $teamptr->id > 0)
          $teamname = $teamptr->name;
        $teamptr = null;
}

$qs = "select * from STATS_nonprofit order by nonprofit";
$npresult =  $gdb->query($qs);
$nonprofits = $gdb->num_rows($npresult);
  
$npoptions = "<option value=\"0\">None Selected</option>";
for( $i = 0; $i < $nonprofits; $i++) {
	$gdb->data_seek($npresult, $i);
	$npdata = $gdb->fetch_object($npresult);
    if ($npdata === false) break;
	$npbuf = DBValue::integer($npdata->nonprofit);
	if( $npbuf == $nonprofit) {
		$selstring = "selected";
	} else {
		$selstring = "";
	}
	$npoptions .= "
	<option value=\"$npbuf\" $selstring>".safe_display(DBValue::text($npdata->name))."</option>";
}
  
$qs = "select * from STATS_country order by country";
$countryresult = $gdb->query($qs);
$countries = $gdb->num_rows($countryresult);

$countryoptions = "<option value=\"\">None Selected</option>";
for( $i = 0; $i < $countries; $i++) {
	$gdb->data_seek($countryresult, $i);
	$country = $gdb->fetch_object($countryresult);
    if ($country === false) break;
    $countryCode = DBValue::text($country->code);
	if( $countryCode == ($gpart->dem_country ?? '') ) {
		$selstring = "selected";
	} else {
		$selstring = "";
	}
	$countryoptions .= "
		<option value=\"$countryCode\" $selstring>".safe_display(DBValue::text($country->country))."</option>";
}

$sel_obscure = '';
$sel_realname = '';
$sel_hackershow = '';
$sel_spammershow = '';
$sel_invisible = '';
$sel_team = '';
$sel_hacker = '';
$sel_spammer = '';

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
	case 8:
		$sel_hackershow = 'selected';
		break;
	case 9:
		$sel_spammershow = 'selected';
		break;
	case 10:
		$sel_invisible = 'selected';
		break;
	case 11:
		$sel_team = 'selected';
		break;
	case 18:
		$sel_hacker = 'selected';
		break;
	case 19:
		$sel_spammer = 'selected';
		break;
}
// Shared field styling, used inline below and in $lmlist's <select>.
$field_cls = "w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500";
$label_cls = "block text-sm font-medium text-slate-700 mb-1";

$lmlist = "
         <select id=\"listas\" name=\"listas\" class=\"$field_cls\">
         <option value=\"1\" $sel_obscure>List me as 'Participant $id'.</option>
         <option value=\"2\" $sel_realname>List me using my real name.</option>
	 <option value=\"8\" $sel_hackershow>HACKER, But show them.</option>
         <option value=\"9\" $sel_spammershow>SPAMMER, But show them.</option>
         <option value=\"10\" $sel_invisible>Invisible, do not show.</option>
         <option value=\"11\" $sel_team>Team address, do not rank.</option>
         <option value=\"18\" $sel_hacker>HACKER, Do not show.</option>
         <option value=\"19\" $sel_spammer>SPAMMER, Do not show.</option>
         </select>";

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

include "etc/header.php";
$app->display_last_update();

$email = safe_display($gpart->email);
?>
  <div class="mx-auto max-w-2xl px-4 py-6">
    <h1 class="phead mb-1">Participant Configuration</h1>
    <p class="mb-6 text-center text-sm text-slate-600"><?php echo $email; ?> &middot; <a class="text-indigo-600 hover:underline" href="pview.php?id=<?php echo (int)$gpart->id; ?>">View history</a></p>

<?php if ($app->readonly_secure != 0) { ?>
    <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 p-4 text-center text-sm text-amber-800">
      <strong>Read only.</strong> The site is currently read-only, so changes are not possible at the moment.
    </div>
<?php } ?>
    <form action="pedit_save.php" method="post" class="space-y-6">
      <input name="id" type="hidden" value="<?php echo $gpart->id; ?>">
      <input name="project_id" type="hidden" value="<?php echo $gproj->id; ?>">

      <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Team &amp; Listing</div>
        <div class="space-y-4 p-4">
          <div>
            <span class="<?php echo $label_cls; ?>">Team</span>
            <p class="text-sm text-slate-600"><?php echo safe_display("$team: $teamname"); ?></p>
          </div>
          <div>
            <label class="<?php echo $label_cls; ?>" for="nonprofit">Non-Profit</label>
            <select id="nonprofit" name="nonprofit" class="<?php echo $field_cls; ?>">
              <?php echo $npoptions; ?>
            </select>
          </div>
          <div>
            <label class="<?php echo $label_cls; ?>" for="listas">List Mode</label>
            <?php echo $lmlist; ?>
          </div>
          <div>
            <label class="<?php echo $label_cls; ?>" for="password">Password</label>
            <input id="password" type="text" name="password" value="<?php echo safe_display($password); ?>" class="<?php echo $field_cls; ?>">
          </div>
        </div>
      </section>

      <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Motto</div>
        <div class="space-y-2 p-4">
          <textarea name="motto" rows="5" class="<?php echo $field_cls; ?>"><?php echo safe_display($gpart->motto); ?></textarea>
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
<?php $friends = $app->participantStats->getFriends($gpart->id);
foreach (range('a', 'e') as $f => $letter) { ?>
          <div>
            <label class="<?php echo $label_cls; ?>" for="friend_<?php echo $letter; ?>">Friend #<?php echo $f + 1; ?></label>
            <input id="friend_<?php echo $letter; ?>" name="friend_<?php echo $letter; ?>" value="<?php echo ($friends[$f]->id ?? ''); ?>" class="<?php echo $field_cls; ?>">
          </div>
<?php } ?>
        </div>
      </section>

      <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="phead2 bg-slate-100 px-4 py-2 text-sm">Contact Details</div>
        <div class="grid gap-4 p-4 sm:grid-cols-2">
          <div>
            <label class="<?php echo $label_cls; ?>" for="contact_name">Real Name</label>
            <input id="contact_name" name="contact_name" value="<?php echo safe_display($gpart->contact_name); ?>" class="<?php echo $field_cls; ?>">
          </div>
          <div>
            <label class="<?php echo $label_cls; ?>" for="contact_phone">Phone Number</label>
            <input id="contact_phone" name="contact_phone" value="<?php echo safe_display($gpart->contact_phone); ?>" class="<?php echo $field_cls; ?>">
          </div>
        </div>
      </section>

      <section class="overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
        <div class="phead2 bg-slate-100 px-4 py-2 text-sm">About You</div>
        <div class="grid gap-4 p-4 sm:grid-cols-2">
          <div>
            <label class="<?php echo $label_cls; ?>" for="dem_yob">Year you were born</label>
            <input id="dem_yob" name="dem_yob" value="<?php echo $gpart->dem_yob; ?>" size="4" class="<?php echo $field_cls; ?>">
          </div>
          <div>
            <label class="<?php echo $label_cls; ?>" for="dem_gender">Gender</label>
            <select id="dem_gender" name="dem_gender" class="<?php echo $field_cls; ?>">
              <option value="">Private</option>
              <option value="M" <?php echo $gsel_male; ?>>Male</option>
              <option value="F" <?php echo $gsel_female; ?>>Female</option>
            </select>
          </div>
          <div>
            <label class="<?php echo $label_cls; ?>" for="dem_country">Country</label>
            <select id="dem_country" name="dem_country" class="<?php echo $field_cls; ?>">
              <?php echo $countryoptions; ?>
            </select>
          </div>
          <div>
            <label class="<?php echo $label_cls; ?>" for="dem_heard">How did you hear about distributed.net?</label>
            <select id="dem_heard" name="dem_heard" class="<?php echo $field_cls; ?>">
              <option value="0" <?php echo $hsel_dunno; ?>>Who knows?  I've slept since then.</option>
              <option value="1" <?php echo $hsel_friend; ?>>A friend told me about it.</option>
              <option value="2" <?php echo $hsel_banner; ?>>I clicked on a banner.</option>
              <option value="3" <?php echo $hsel_link; ?>>I followed a link from someone's page.</option>
              <option value="4" <?php echo $hsel_sig; ?>>Saw it in someone's .signature file.</option>
              <option value="5" <?php echo $hsel_press; ?>>Read an article about it.</option>
              <option value="99" <?php echo $hsel_promo; ?>>None of the above, You need more options!</option>
            </select>
          </div>
          <div class="sm:col-span-2">
            <label class="<?php echo $label_cls; ?>" for="dem_motivation">Why?</label>
            <select id="dem_motivation" name="dem_motivation" class="<?php echo $field_cls; ?>">
              <option value="0" <?php echo $msel_dunno; ?>>Why not?</option>
              <option value="1" <?php echo $msel_cool; ?>>It's really cool!</option>
              <option value="2" <?php echo $msel_politic; ?>>To fight the man!  It's all about politics.</option>
              <option value="3" <?php echo $msel_cash; ?>>I need the money</option>
              <option value="4" <?php echo $msel_stats; ?>>I love stats.</option>
              <option value="5" <?php echo $msel_cow; ?>>The cow is soooooo cute.</option>
              <option value="6" <?php echo $msel_sex; ?>>To attract the opposite sex.</option>
            </select>
          </div>
        </div>
      </section>

<?php if ($app->readonly_secure == 0) { ?>
      <div class="text-center">
        <input value="Update Information" type="submit" class="cursor-pointer rounded-md bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-700">
      </div>
<?php } ?>
    </form>
  </div>
<?php
include('etc/footer.php');
?>
