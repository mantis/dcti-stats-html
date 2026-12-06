<?php
/**
 * A team in the stats system.
 *
 * Team objects can be edited and saved back to the database (see save()).
 * Member variables should not be accessed directly; use the public
 * methods, as internals can change at any time.
 */
class Team
{
    /** @var DB database connection */
    var $_db;
    /** @var Project the current project */
    var $_project;
    /** @var object|false row from stats_team, or defaults for a new team */
    var $_state;
    /** @var bool true once the team captain has logged in (see authorize()) */
    var $_authed;
    /** @var bool|null true if load() found a different team ID than requested (the ID was an old one) */
    var $_IDMismatch;
    /** @var TeamStats|null current stats, loaded on demand */
    var $_stats;
   
    /**
     * The team ID.
     * @return int
     */
    function get_id() { return $this->_state->team; }
    
    /**
     * Whether the team was found under a different ID than requested (the old ID was remapped).
     * @return bool|null
     */
	  function get_id_mismatch() { return $this->_IDMismatch; }

    /**
     * The team captain's name.
     * @return string
     */
	  function get_contact_name() { return $this->_state->contactname; }

    /**
     * Sets the team captain's name (saved by save()).
     * @param string $value  the new name.
     * @return void
     */
    function set_contact_name($value) {
      //print("Got contact name: $value<br>");
      $this->_state->contactname = stripslashes(trim($value));
      //print('Result: ' . $this->_state->contactname . '<br>');
    }

    /**
     * The team captain's email address.
     * @return string
     */
	  function get_contact_email() { return $this->_state->contactemail; }

    /**
     * Sets the team captain's email address (saved by save()).
     * @param string $value  the new address.
     * @return void
     */
	  function set_contact_email($value) { $this->_state->contactemail = stripslashes(trim($value)); }

    /**
     * The team password.
     * @return string
     */
    function get_password() { return $this->_state->password; }

    /**
     * Sets the team password (saved by save()).
     * @param string $value  the new password.
     * @return void
     */
	  function set_password($value) { $this->_state->password = stripslashes(trim($value)); }

    /**
     * The team list mode (above 9 hides the team from public lists).
     * @return int
     */
	  function get_listmode() { return $this->_state->listmode; }

    /**
     * Sets the list mode (saved by save()).
     * @param int $value  the new list mode.
     * @return void
     */
    function set_listmode($value) { $this->_state->listmode = (int)$value; }

    /**
     * The team name.
     * @return string
     */
	 function get_name() { return $this->_state->name; }
     /**
      * Sets the team name (saved by save()).
      * @param string $value  the new name.
      * @return void
      */
	 function set_name($value) { $this->_state->name = stripslashes(trim($value)); }

     /**
      * The team's web site URL.
      * @return string
      */
	 function get_url() { return $this->_state->url; }
     /**
      * Sets the team's web site URL (saved by save()).
      * @param string $value  the new URL.
      * @return string the value as stored.
      */
	 function set_url($value) { return $this->_state->url = stripslashes(trim($value)); }

     /**
      * The URL of the team's logo.
      * @return string
      */
	 function get_logo() { return $this->_state->logo; }
     /**
      * Sets the team's logo URL (saved by save()).
      * @param string $value  the new URL.
      * @return void
      */
	 function set_logo($value) { $this->_state->logo = stripslashes(trim($value)); }

     /**
      * The team description, in UBBCode.
      * @return string
      */
	 function get_description() { return $this->_state->description; }
     /**
      * Sets the team description (saved by save()).
      * @param string $value  the new description, in UBBCode.
      * @return void
      */
	 function set_description($value) { $this->_state->description = stripslashes(trim($value)); }

     /**
      * Who may see the member list: "YES", "NO", or "PAS" (members with the show password).
      * @return string
      */
	 function get_show_members() { return $this->_state->showmembers; }
     /**
      * Sets who may see the member list (saved by save()).
      * @param string $value  "YES", "NO" or "PAS".
      * @return void
      */
	 function set_show_members($value) { $this->_state->showmembers = stripslashes(trim($value)); }

     /**
      * The password that unlocks the member list when show members is "PAS".
      * @return string
      */
	 function get_show_password() { return $this->_state->showpassword; }
     /**
      * Sets the member list password (saved by save()).
      * @param string $value  the new password (max 16 characters).
      * @return void
      */
	 function set_show_password($value) { $this->_state->showpassword = stripslashes(trim($value)); }

    /**
    * Creates a team object, loading it if $team_id is given.
    *
    * With no ID, the object is a new team with default values.
    *
    * @param DB $dbPtr  the database connection to use.
    * @param Project $prjPtr  the current project.
    * @param int $team_id  the team to load, or -1 for a new team.
    */
    function __construct(&$dbPtr, &$prjPtr, $team_id = -1)
	 {
	    $this->_db =& $dbPtr;
	    $this->_project =& $prjPtr;
            $this->_authed = false;
            $team_id = (int) $team_id;

	    if($team_id != -1)
	    {
	      $this->load($team_id);
	    }
            else
            {
              // Initialize the object with reasonable defaults for non-required fields
              $this->_state = new stdClass();
              $this->_state->team = 0;
              $this->_state->listmode = 0;
              $this->_state->showmembers = "YES";
              $this->_state->showpassword = "";
              $this->_state->logo = "";
              $this->_state->url = "";
              $this->_state->description = "";
            }
	 }

    /**
     * Loads a team into this object.
     *
     * IDs above MAX_OLD_TEAM_ID are looked up through new_team_id first; see get_id_mismatch().
     *
     * @param int $team_id  the team ID.
     * @return void
     */
    function load($team_id)
      {
        if($team_id > MAX_OLD_TEAM_ID)
          {
            $this->_state = $this->_db->query_first("SELECT stats_team.* FROM stats_team INNER JOIN new_team_id ON stats_team.team = new_team_id.new_id WHERE new_team_id.old_id = $team_id");
          }
        else
          {
            $this->_state = FALSE;
          }
        
        if($this->_state == FALSE)
          {
            $this->_state = $this->_db->query_first("SELECT * FROM stats_team WHERE team = $team_id");
          }
        
        if($this->get_id() != $team_id)
          $this->_IDMismatch = true;
        else
          $this->_IDMismatch = false;
      }

         /**
          * Inserts or updates this team (an ID of 0 inserts), then refreshes the object from the saved row.
          *
          * @return string "" on success, otherwise the validation or save error message.
          */
         function save() {
           $chkValid = $this->is_valid();
           if($chkValid != "")
           {
             return $chkValid;
           }

           // Otherwise, the object must be valid to save, so let's do it
           if($this->_state->team != 0)
           {
             // Update
             $sql = "UPDATE stats_team " .
                    "   SET name = $1," .
                    "       \"password\" = $2," .
                    "       url = $3," .
                    "       contactname = $4," .
                    "       contactemail = $5," .
                    "       logo = $6," .
                    "       showmembers = $7," .
                    "       showpassword = $8," .
                    "       listmode = $9," .
                    "       description = $10" .
                    " WHERE team = $11" .
                    " RETURNING *";
           }
           else
           {
             // Insert
             $sql = "INSERT INTO stats_team " .
                    " (name, password, url, contactname, contactemail, logo, showmembers, showpassword, listmode) " .
                    "VALUES" .
                    " ($1, $2, $3, $4, $5, $6, $7, $8, $9)" .
                    " RETURNING *";
           }

           // Execute the SQL statement
           $params = array(
                           $this->_state->name,          #1
                           $this->_state->password,      #2
                           $this->_state->url,           #3
                           $this->_state->contactname,   #4
                           $this->_state->contactemail,  #5
                           $this->_state->logo,          #6
                           $this->_state->showmembers,   #7
                           $this->_state->showpassword,  #8
                           (int)$this->_state->listmode  #9
                           );
           if($this->_state->team != 0)
           {
		// For updates, we need two additional values.
		array_push($params,
                           $this->_state->description,   #10
                           (int)$this->_state->team      #11
			   );
	   }

           $retVal = $this->_db->query_bound_first($sql, $params);

           if($retVal == FALSE)
           {
             return "Error Saving Team Data";
           }
           else
           {
             // Reset the state to that returned from the query
             $this->_state = $retVal;
           }

           return "";
         }

         /**
          * Checks the team against the business rules (required fields, lengths, unique name, show members).
          *
          * A team that already exists must be authorized first.
          *
          * @return string "" if valid, otherwise one message per problem, each ending in a newline.
          */
         function is_valid()
         {
           // The Rules:
           //  password - required, max(8)
           //  name - required, unique, max(64)
           //  url - optional, max(128)
           //  contactname - required, max(64)
           //  contactemail - required, max(64)
           //  logo - optional, max(128)
           //  showmembers - optional, one of {'YES','NO','PAS'}
           //  showpassword - optional, max(16)
           //  description - optional

           // Setup the return value
           $retVal = "";

           if($this->_authed != true && $this->get_id() > 0)
           {
             $retVal = "You must be authenticated to edit team information.";
             return $retVal;
           }

           // Required Fields
           if($this->_state->password == '' ||
              $this->_state->password == null ||
              strlen($this->_state->password) != MAX_PASS_LEN)
           {
             $retVal .= "Password must be " . MAX_PASS_LEN . " characters in length\n";
           }

           if($this->_state->name == '' ||
              $this->_state->name == null ||
              strlen($this->_state->name) > 64)
           {
             $retVal .= "Team name is required and must be no longer than 64 characters.\n";
           }

           if($this->_state->contactname == '' ||
              $this->_state->contactname == null ||
              strlen($this->_state->contactname) > 64)
           {
             $retVal .= "Contact name is required and must be no longer than 64 characters.\n";
           }

           if($this->_state->contactemail == '' ||
              $this->_state->contactemail == null ||
              strlen($this->_state->contactemail) > 64)
           {
             $retVal .= "Contact email is required and must be no longer than 64 characters.\n";
           }

           // Uniqueness
           if($retVal == "")
           {
             $sql = 'SELECT * FROM stats_team WHERE team != $1 AND lower(name) = $2::char(64)';
             $queryData = $this->_db->query_bound_first($sql, array((int) $this->_state->team, strtolower($this->_state->name)));

             if($queryData != FALSE)
             {
               $retVal .= "Team name must be unique\n";
             }
           }

           // Non-required fields
           if(strlen($this->_state->url) > 128)
           {
             $retVal .= "URL must be no longer than 128 characters\n";
           }

           if(strlen($this->_state->logo) > 128)
           {
             $retVal .= "Logo URL must be no longer than 128 characters\n";
           }

           if($this->_state->showmembers != "YES" &&
              $this->_state->showmembers != "NO" &&
              $this->_state->showmembers != "PAS")
           {
             $retVal .= "Show Members must be one of [\"YES\",\"NO\",\"PAS\"]\n";
           }

           if($this->_state->showmembers == "PAS" &&
              ($this->_state->showpassword == '' ||
               $this->_state->showpassword == null ||
               strlen($this->_state->showpassword) > 16))
           {
             $retVal .= "Member access password is required and must be no longer than 16 characters.\n";
           }

           return $retVal;
         }

         /**
          * Marks the team as authenticated; the caller must have verified a login first. Allows editing.
          *
          * @return void
          */
         function authorize()
         {
           $this->_authed = true;
         }

         /**
          * Returns the teams ranked within 5 places of this team, including this team.
          *
          * Each has the basic rank and work stats loaded.
          *
          * @return Team[]
          */
         function &get_neighbors()
         {
           $this->get_current_stats();
           $sql = "SELECT r.overall_rank, r.overall_rank_previous, t.team, t.name, last_date - first_date AS days_working, work_total, work_today";
           $sql .= "    FROM stats_team t, team_rank r WHERE team = team_id AND overall_rank >= ($1 -5)";
           $sql .= "        AND overall_rank <= ($1 +5)";
           $sql .= "        AND project_id = $2";
           //$sql .= " AND team_id != $3";
           $sql .= "        AND listmode <= 9 ORDER BY overall_rank ASC ";

           $queryData = $this->_db->query_bound($sql, array(
                                                                (int)$this->_stats->get_stats_item('overall_rank'),
                                                                $this->_project->get_id()
                                                            ) );

           $result = $this->_db->fetch_paged_result($queryData);
           $cnt = count($result);
           $retVal = [];
           for($i = 0; $i < $cnt; $i++)
           {
             $teamTmp = new Team($this->_db, $this->_project);
             $statsTmp = new TeamStats($this->_db, $this->_project);
             $statsTmp->explode($result[$i]);
             $teamTmp->explode($result[$i], $statsTmp);
             $retVal[] = $teamTmp;
           }

           return $retVal;
         }

         /**
          * Like get_neighbors(), but each team also has the member counts, day rank and show members setting loaded.
          *
          * @return Team[]
          */
         function &get_neighbors_full()
         {
           $this->get_current_stats();
           $sql = "SELECT r.overall_rank, r.overall_rank_previous, t.team, t.name, last_date - first_date AS days_working, work_total ";
	   $sql .= "	, t.showmembers, r.last_date, r.members_overall, r.members_current, r.members_today, r.work_today ";
	   $sql .= "    , r.day_rank, r.day_rank_previous ";
           $sql .= "    FROM stats_team t, team_rank r WHERE team = team_id AND overall_rank >= ($1 -5)";
           $sql .= "        AND overall_rank <= ($1 +5)";
           $sql .= "        AND project_id = $2";
           //$sql .= " AND team_id != $3";
           $sql .= "        AND listmode <= 9 ORDER BY overall_rank ASC ";

           $queryData = $this->_db->query_bound($sql, array(
                                                                (int)$this->_stats->get_stats_item('overall_rank'),
                                                                $this->_project->get_id()
                                                            ) );

           $result = $this->_db->fetch_paged_result($queryData);
           $cnt = count($result);
           $retVal = [];
           for($i = 0; $i < $cnt; $i++)
           {
             $teamTmp = new Team($this->_db, $this->_project);
             $statsTmp = new TeamStats($this->_db, $this->_project);
             $statsTmp->explode($result[$i]);
             $teamTmp->explode($result[$i], $statsTmp);
             $retVal[] = $teamTmp;
           }

           return $retVal;
         }

         /**
          * Returns the latest stats for this team.
          *
          * Loaded on demand: queried on first call, then cached.
          *
          * @return TeamStats
          */
         function &get_current_stats()
         {
           if($this->_stats == null)
           {
             $this->_stats = new TeamStats($this->_db, $this->_project, $this->get_id());
           }
           return $this->_stats;
         }


         /**
          * Runs the query for every publicly listed team ranked in the project, for the BOINC export.
          *
          * Returns the query handle, not rows.
          *
          * @return resource|object|false the query result to read rows from.
          */
         function get_current_stats_BOINC()
         {
           $sql = "SELECT r.overall_rank, r.overall_rank_previous, t.team, t.name, t.logo, t.description, t.contactname, last_date - first_date +1 AS days_working, work_total ";
	   $sql .= "	, t.showmembers, r.last_date, r.members_overall, r.members_current, r.members_today, r.work_today ";
	   $sql .= "    , r.day_rank, r.day_rank_previous ";
           $sql .= "    FROM stats_team t, team_rank r ";
           $sql .= "    WHERE t.team = r.team_id AND project_id = $1 ";
           $sql .= "        AND listmode <= 9 ";
	   $sql .= "    ORDER BY overall_rank ASC ";

           $queryData = $this->_db->query_bound($sql, array(
                                                                $this->_project->get_id()
                                                            ) );

           return $queryData;

         }

         /**
          * Would return historical stats for this team.
          *
          * @todo not implemented: does nothing.
          * @param string $start  the date to start from.
          * @param int $getDays  how many days back to retrieve.
          * @return TeamStats[]
          */
         function get_stats_history($start, $getDays) { }

         /**
          * Returns a page of publicly listed teams ranked by overall or yesterday's work.
          *
          * "Yesterday" lists skip teams with no work yesterday.
          *
          * @param string $source  'y' for yesterday's rank, anything else for overall rank.
          * @param int $start  the first rank to return.
          * @param int $limit  the number of teams to return.
          * @param int $total  [output] the number of rows the query matched.
          * @param DB $db  the database to read from.
          * @param Project $project  the project to rank within.
          * @return Team[] each with its stats loaded.
          */
         public static function &get_ranked_list($source = 'o', $start = 1, $limit = 100, &$total, &$db, &$project)
         {
           // First, we need to determine which query to run...
           if($source == 'y')
           {
             $qs = "SELECT st.*, name, to_char(first_date, 'dd-Mon-YYYY') AS first_date, to_char(last_date, 'dd-Mon-YYYY') AS last_date,
                           work_total, work_today, members_current, day_rank as rank,
                           last_date::DATE - first_date::DATE + 1 as days_working,
                           day_rank_previous - day_rank as rank_change
                      FROM stats_team st INNER JOIN team_rank tr ON st.team = tr.team_id
                     WHERE st.listmode <= 9
                       AND day_rank <= " . ($start + $limit -1) . "
                       AND day_rank >= $start
                       AND work_today > 0
                       AND tr.project_id = " . $project->get_id() . "
                     ORDER BY day_rank ASC, work_total DESC LIMIT 100;";
           }
           else
           {
             $qs = "SELECT st.*, name, to_char(first_date, 'dd-Mon-YYYY') AS first_date, to_char(last_date, 'dd-Mon-YYYY') AS last_date,
                           work_total, work_today, members_current, overall_rank as rank,
                           last_date::DATE - first_date::DATE + 1 as days_working,
                           overall_rank_previous - overall_rank as rank_change
                      FROM stats_team st INNER JOIN team_rank tr ON st.team = tr.team_id
                     WHERE st.listmode <= 9
                       AND overall_rank <= " . ($start + $limit -1) . "
                       AND overall_rank >= $start
                       AND tr.project_id = " . $project->get_id() . "
                     ORDER BY overall_rank ASC, work_total DESC LIMIT 100;";
           }

           $queryData = $db->query($qs);
           $total = $db->num_rows($queryData);
           $result =& $db->fetch_paged_result($queryData, 0, $limit);
           $cnt = count($result);
           $retVal = [];
           for($i = 0; $i < $cnt; $i++)
           {
             $teamTmp = new Team($db, $project);
             $statsTmp = new TeamStats($db, $project);
             $statsTmp->explode($result[$i]);
             $teamTmp->explode($result[$i], $statsTmp);
             $retVal[] = $teamTmp;
           }

           return $retVal;
         }

         /**
          * Searches publicly listed teams by name or team ID (substring match).
          *
          * @param string $sstr  the search text.
          * @param int $limit  the maximum number of results.
          * @param DB $db  the database to read from.
          * @param Project $project  the project to rank within.
          * @return Team[] best overall rank first, each with its stats loaded.
          */
         public static function &get_search_list($sstr, $limit = 50, &$db, &$project)
         {
           $sstr = strtolower( trim( $sstr ) );

           // The query to run...
           $qs = "SELECT st.*, to_char(first_date, 'dd-Mon-YYYY') as first_date,
                         to_char(last_date, 'dd-Mon-YYYY') as last_date,
                         work_total, work_today, members_current, overall_rank,
                         last_date::DATE - first_date::DATE +1 AS days_working,
                         overall_rank_previous - overall_rank AS rank_change
                    FROM team_rank tr INNER JOIN stats_team st ON tr.team_id = st.team
                   WHERE (lower(name) like $2 OR CAST(st.team as varchar) like $2)
                     AND listmode <= 9
                     AND project_id = $1
                   ORDER BY overall_rank ASC
                   LIMIT $limit";

           // Actually run the query...
           $queryData = $db->query_bound($qs, array( (int)$project->get_id(), 
                                                     "%$sstr%") );
           $total = $db->num_rows($queryData);
           $result =& $db->fetch_paged_result($queryData, 1, $limit);
           $cnt = count($result);
           $retVal = [];
           for($i = 0; $i < $cnt; $i++)
           {
             $teamTmp = new Team($db, $project);
             $statsTmp = new TeamStats($db, $project);
             $statsTmp->explode($result[$i]);
             $teamTmp->explode($result[$i], $statsTmp);
             $retVal[] = $teamTmp;
           }

           return $retVal;
         }

         /**
          * Fills this object from a database row you already have, avoiding another query.
          *
          * Used when loading lists and neighbors.
          *
          * @param object $obj  a stats_team row, possibly joined with team_rank.
          * @param TeamStats|null $stats  optional pre-loaded stats for this team.
          * @return void
          */
         function explode($obj, $stats = null) { $this->_state =& $obj; $this->_stats =& $stats; }
}
?>
