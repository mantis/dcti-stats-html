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
  $dem_yob = (int) App::request_string('dem_yob', 'post');
  $dem_heard = (int) App::request_string('dem_heard', 'post');
  $dem_motivation = (int) App::request_string('dem_motivation', 'post');
  $dem_gender = App::request_string('dem_gender', 'post');
  $dem_country = App::request_string('dem_country', 'post');

  $friend_a = (int) App::request_string('friend_a', 'post');
  $friend_b = (int) App::request_string('friend_b', 'post');
  $friend_c = (int) App::request_string('friend_c', 'post');
  $friend_d = (int) App::request_string('friend_d', 'post');
  $friend_e = (int) App::request_string('friend_e', 'post');

  $nonprofit = (int) App::request_string('nonprofit', 'post');

  $contact_name = App::request_string('contact_name', 'post');
  $contact_phone = App::request_string('contact_phone', 'post');
  $motto = App::request_string('motto', 'post');

  $listas = (int) App::request_string('listas', 'post');
  
  $password = App::request_string('password', 'post');
  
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
  $friendIds = [];
    foreach (range('a', 'e') as $letter) {
        $friendIds[] = (int) App::request_string('friend_' . $letter, 'post');
    }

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
 <?php if(!$app->debug){?><meta http-equiv="refresh" content="1; URL=pedit.php?id=<?=$gpart->id?>"><?php }?>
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
