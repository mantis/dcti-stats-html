<!DOCTYPE HTML PUBLIC "-//W3C//DTD HTML 4.0 Transitional//EN"
        "http://www.w3.org/TR/REC-html40/loose.dtd">
<?php

  // psecure.inc will obtain $id and $pass from the user.
  // Input may come from the url, http headers, or a client cookie

  include "../etc/global.php";
  $app = App::boot();
  $pass = $app->pass;
  $id = $app->id;

if (is_int($_REQUEST['id']))
        $id = $_REQUEST['id'];

$gpart = $app->participants->find($id, true);
if ($gpart === null) {
        $app->abort('Not Found', 'No participant found with that ID!');
}
  $gpart->authorize();
  $dem_yob = (int) $_POST['dem_yob'];
  $dem_heard = (int) $_POST['dem_heard'];
  $dem_motivation = (int) $_POST['dem_motivation'];
  $dem_gender = $_POST['dem_gender'];
  $dem_country = $_POST['dem_country'];

  $friend_a = (int) $_POST['friend_a'];
  $friend_b = (int) $_POST['friend_b'];
  $friend_c = (int) $_POST['friend_c'];
  $friend_d = (int) $_POST['friend_d'];
  $friend_e = (int) $_POST['friend_e'];

  $nonprofit = (int) $_POST['nonprofit'];

  $contact_name = $_POST['contact_name'];
  $contact_phone = $_POST['contact_phone'];
  $motto = $_POST['motto'];

  $listas = (int) $_POST['listas'];
  
  $password = $_POST['password'];
  
if ($app->readonly_secure == 0) {
  // Update main participant info
  $gpart->listmode = $listas;
  $gpart->nonprofit = $nonprofit;
  $gpart->dem_yob = $dem_yob;
  $gpart->dem_heard = $dem_heard;
  $gpart->dem_gender = stripslashes($dem_gender);
  $gpart->dem_motivation = $dem_motivation;
  $gpart->dem_country = stripslashes($dem_country);
  $gpart->contact_name = stripslashes($contact_name);
  $gpart->contact_phone = stripslashes($contact_phone);
  $gpart->motto = stripslashes($motto);
  $gpart->set_password($password);

  // Update friend info
  $friendIds = array_map('intval', [$friend_a, $friend_b, $friend_c, $friend_d, $friend_e]);

  // Save the object
  $result = $app->participants->save($gpart, $friendIds);
  if($result != "")
  {
	trigger_error("There was an error saving participant information: $result");
    exit(0);
  }
?>
<html>
 <head>
  <title>Updating <?=$gpart->email?> data</title>
 <?php if($debug <= 0){?><meta http-equiv="refresh" content="1; URL=pedit.php?id=<?=$gpart->id?>"><?php }?>
 </head>
 <body>
  <div style="text-align: center">
   <h2>Saved. <a href="pedit.php?id=<?=$gpart->id?>">Back to participant</a></h2>
  </div>
 </body>
</html>
<?php } else {
 $app->abort('Cannot update participant: site is read-only', 'The site is currently read-only while we do some work on the server, so changes to teams and participants are blocked. Check back soon, and thanks for your patience.');
}
