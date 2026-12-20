<?php
  // participant_login() (etc/psecure.php) logs the user in from an emailed link (?t=).
  // Input may come from the url, http headers, or a client cookie

  include "../etc/global.php";
  
  $app = App::boot();
  $gdb = $app->db;
  $gproj = $app->project;
  $tm = $app->team_id;
  $id = $app->id;
  require_once __DIR__ . "/../etc/psecure.php";
  $gpart = participant_login();
  $id = $gpart->id;

  if ($app->readonly_pedit != 0 || $app->readonly_tmedit != 0) {
    $app->abort('Cannot join team: site is read-only', 'The site is currently read-only while we do some work on the server, so changes to teams and participants are blocked. Check back soon, and thanks for your patience. <a href="/">Go somewhere else</a>.');
  } // if ($app->readonly_pedit != 0 || $app->readonly_tmedit != 0)
   

  $id = $gpart->id;
  $team = $tm+0;

  $oldteamid = $app->participants->getTeamId($gpart->id);
  if($oldteamid <= 0)
      $oldteamname = "No Team";
  else
  {
      $pteam = new Team($gdb, $gproj, $oldteamid);
      if($oldteamid != $pteam->get_id())
          $oldteamname = "Invalid Team";
      else
          $oldteamname = $pteam->get_name();
  }

  if( $team > 0 ) {
      //***BJG[12/16/2003]: Fix to take into account team renumbering
      $pteam = new Team($gdb, $gproj, $team);
      if($team != $pteam->get_id() && !$pteam->get_id_mismatch())
          $newteamname = "Invalid team";
      else
          $newteamname = $pteam->get_name();

      // reset the $team variable based on the newly loaded new team
      $team = $pteam->get_id();
      if( $pteam->get_listmode() > 0 ) {
          $app->title = "This team has been revoked";
          include "../templates/header.php";
          $app->display_last_update('t');
          print "<div style=\"text-align:center\">
                     <h2>This team has been revoked</h2>
                     <p>Team #$team ($newteamname) is no longer valid.</p>
                     <p><a href=\"/\">Oh well, I'll find another team...</a></p>
                 </div>
             </body>";
          exit;
      }
  }

  $result = $app->participants->joinTeam($gpart, $team);
  if(!$result)
  {
      $app->title = "Error joining team #$team";
      include "../templates/header.php";
      $app->display_last_update('t');
      print "<div style=\"text-align:center\">
             <!-- $oldteamid, $oldteamname, $team, $newteamname -->
                 <h2>There was an error when joining team</h2>
                 <p><a href=\"/\">Oh well, I'll try again later...</a></p>
             </div>
             </body>";
      exit;
   }

  $app->title = $gpart->email." has joined $newteamname";

  include "../templates/header.php";
  $app->display_last_update('t');

  print "<div style=\"text-align: center\">
          <h2>You have joined $newteamname</h2>
	  <table cellpadding=\"1\" cellspacing=\"1\" style=\"background-color: #dddddd; margin: auto;\">
	   <tr>
	    <td>Email Address:</td>
	    <td>" . $gpart->email . "</td>
	   </tr>
	   <tr>
	    <td>Participant Number:</td>
	    <td>$id</td>
	   </tr>
	   <tr>
	    <td>Old Team Affiliation</td>
	    <td>$oldteamid: $oldteamname</td>
	   </tr>
	   <tr>
	    <td>New Team Affiliation</td>
	    <td bgcolor=\"#ffdddd\"><strong>$team: $newteamname</strong></td>
	   </tr>
	  </table>
	  <p>
	   Any submitted blocks that have <strong>not</strong> been allocated to a team<br>
	   will be allocated to the team you have now selected during the next stats run.
	  </p>
	  <p>
	   Any submitted blocks that you have already allocated to a team<br>
	   will not be affected.  Only future blocks will go to the new team.
	  </p>
	  <p>
	   No changes will be visible until the next stats run.
	  </p>
	  <p>
	   You have until midnight UTC to change your mind without any problem.<br>
	   Team joins are tracked on a day-by-day basis, so only the last teamjoin<br>
	   on a given day will take effect. Once midnight rolls around though, your<br>
	   team selection for that day turns into a pumpkin, err, becomes permanent.
	  </p>
	  <p>
	   Stats runs typically occur daily at 00:00 UTC.
	  </p>
	  <p><a href=\"/\">Cool!  It's about damn time</a></p>
	 </div>
	</body>";
?>
</html>
