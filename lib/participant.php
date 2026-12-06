<?php
// vi: expandtab sw=4 ts=4 tw=128


/**
 * A participant (an email address) in the stats system.
 *
 * Member variables should not be accessed directly; use the public
 * methods, as internals can change at any time.
 */
class Participant {
    /** @var DB database connection */
    var $_db;
    /** @var Project the current project */
    var $_project;
    /** @var object|null row from stats_participant */
    var $_state;
    /** @var Participant[]|string[]|null friends: objects once loaded, ids after set_friends() */
    var $_friends;
    /** @var bool true once the participant has logged in (see check_password(), authorize()) */
    var $_authed = false;
    /** @var Participant[]|null participants ranked just around this one, loaded on demand */
    var $_neighbors;
    /** @var ParticipantStats|null current stats, loaded on demand */
    var $_stats;

    /**
     * Returns the team this participant is currently on.
     *
     * @return int the team ID, or 0 if not on a team.
     */
    function get_team_id()
    {
        $qs  = 'SELECT team_id, last_date FROM team_joins' .
          ' WHERE id = $1 ORDER BY join_date DESC LIMIT 1;';
        $res = $this->_db->query_bound_first($qs, array((int)$this->_state->id) );
        if($res == FALSE)
            return 0;
        else if(is_null($res->last_date))
            return $res->team_id;
        else
            return 0;
    }

    /**
     * Moves this participant to a team. Requires the participant to be authorized.
     *
     * @param int $team_id  the team to join.
     * @return bool true on success, or if already on that team; false if not authorized, invalid, or the query failed.
     */
    function join_team($team_id)
    {
        $team_id = (int) $team_id;
        // Only call team join if they are not already on this team
        if($team_id == $this->get_team_id()) return true;

        if(!$this->_authed)
            return false;

        if($team_id < 0)
            return false;

        $qs = 'SELECT p_teamjoin($1, $2);';
        $res = $this->_db->query_bound($qs, array( (int)$this->get_id(), (int)$team_id ) );
        if($res == FALSE)
            return false;
        else
            return true;
    }

    /**
     * @return int the participant ID.
     */
    function get_id()
    {
        return $this -> _state -> id;
    }

    /**
     * The email address of this participant.
     *
     * @return string
     */
    function get_email()
    {
        return $this -> _state -> email;
    }
    /**
     * Sets the email address (not saved by save(); no validation yet).
     *
     * @param string $value  the new email address.
     * @return void
     */
    function set_email($value)
    {
        $this -> _state -> email = stripslashes($value);
    }

    /**
     * The password of this participant.
     *
     * @return string
     */
    function get_password()
    {
        return $this -> _state -> password;
    }

    /**
     * Sets the password (saved by save()).
     *
     * @param string $value  the new password.
     * @return void
     */
    function set_password($value)
    {
        $this -> _state -> password = stripslashes($value);
    }

    /**
     * Checks a password and, if it matches, marks this participant as authorized.
     *
     * Fails for retired participants and for listmode above 7. Triggers an error if no password is set.
     *
     * @param string $pass  the password to check (truncated to MAX_PASS_LEN).
     * @return bool true if the password is correct and login is allowed.
     */
    function check_password($pass)
    {
        $pass = substr($pass,0,MAX_PASS_LEN);

        if ($this->get_password() == "") {
            //auth fail - no pass set -> mail pass to user
            trigger_error("No Password Set for account");
            return false;
        }

        if ( $this -> get_password() == $pass ) {
            if ($this->get_retire_to() > 0) {
                return false;
            }
            if ($this->get_list_mode() > 7) {
                return false;
            }
            $this ->_authed = true;
            return true;
        } else {
            return false;
        }
    }

    /**
     * @return bool true if this participant has logged in.
     */
    function is_authed()
    {
        return $this->_authed;
    }

    /**
     * Marks this participant as logged in. The caller must have verified the login first (see psecure.inc).
     *
     * @return void
     */
    function authorize()
    {
        $this->_authed = true;
    }

    /**
     * The list mode of this participant (controls how their name is shown publicly).
     *
     * @return int
     */
    function get_list_mode()
    {
        return $this -> _state -> listmode;
    }

    /**
     * Sets the list mode (saved by save()).
     *
     * @param int $value  the new list mode.
     * @return void
     */
    function set_list_mode($value)
    {
        $this -> _state -> listmode = $this->_db->prepare_int($value);
    }

    /**
     * The non-profit this participant voted for.
     *
     * @return int
     */
    function get_non_profit()
    {
        return $this -> _state -> nonprofit;
    }
    /**
     * Sets the non-profit vote (saved by save()).
     *
     * @param int $value  the non-profit ID.
     * @return void
     */
    function set_non_profit($value)
    {
        $this -> _state -> nonprofit = $this->_db->prepare_int($value);
    }


    /**
     * The ID of the participant this record was retired into, or 0 if not retired.
     *
     * @return int
     */
    function get_retire_to()
    {
        return $this -> _state -> retire_to;
    }

    /**
     * Retires this participant's record into another participant. Requires authorization.
     *
     * @param int $value  the ID of the participant to retire to.
     * @return bool true on success, false if not authorized, invalid, or the query failed.
     */
    function retire($value)
    {
	if ($this->_authed != true)
            return false;
	if (!is_numeric($value))
	    return false;
	if ($value <= 0)
	    return false;
        if ( $this ->_state->id > 0 ) {
            $qs = 'select p_retire($1, $2)';
	    $res = $this->_db->query_bound($qs, array( (int)$this->_state->id, (int)$value ));
            if($res == FALSE) {
		return false;
            } else {
                return true;
            }
        } else {
            return false;
        }
    }

    /**
     * The friends of this participant (up to 6).
     *
     * Loaded on demand, then cached.
     *
     * @param int $index  which friend to return, or -1 for all.
     * @return Participant[]|Participant|null all friends, one friend, or null if $index is out of range.
     */
    function get_friends($index = -1)
    {
        if($this->_friends == null)
            $this->_friends =& $this->load_friend_data();

        if($index == -1)
            return $this->_friends;
        else if($index >= 0 && $index < count($this->_friends))
            return $this->_friends[$index];
        else
            return null;
    }

    /**
     * Replaces the friends with a list of IDs (saved by save()).
     *
     * Note: this replaces the friend objects with an array of ID strings.
     *
     * @param string $value  comma-separated participant IDs.
     * @return void
     */
    function set_friends($value)
    {
      $this->_friends = explode(",", $value);
    }

    /**
     * Writes the friends list set by set_friends() to the database. Called by save().
     *
     * @return string|bool "" if there was nothing to save, true on success, false on a query failure.
     */
    function save_friends()
    {
        // If friends is not yet set, then don't try to save it
        if($this->_friends == null)
            return "";

        // If the first item in the friends array is an object, don't save
        // since this means that set_friends was never called, so no change could be made
        if(is_object($this->_friends[0]))
            return "";

        // This routine saves current friend data to the database
        $qs = 'DELETE FROM stats_participant_friend WHERE id = $1;';
        $res = $this->_db->query_bound($qs, array( (int)$this->_state->id ));
        if($res == FALSE)
            return false;

        foreach($this->_friends as $friend)
        {
            $friend = (int) $friend;
            if($friend > 0)
            {
                $qs  = 'INSERT INTO stats_participant_friend (id, friend) VALUES ($1, $2)';
                $res = $this->_db->query_bound($qs, array( (int)$this->_state->id, (int)$friend ));
                if($res == FALSE)
                    return false;
           }
        }
        return true;
    }

    /**
     * Loads this participant's friends with their stats, best overall rank first.
     *
     * @return Participant[]
     */
    function &load_friend_data()
    {
        $qs  = 'SELECT p.*, r.*, r.last_date - r.first_date + 1 AS days_working,';
        $qs .= '                r.overall_rank_previous - r.overall_rank as overall_change,';
        $qs .= '                r.day_rank_previous - r.day_rank as day_change';
        $qs .= '            FROM stats_participant_friend pf, email_rank r, stats_participant p';
        $qs .= '        WHERE pf.id = $1' ;
        $qs .= '          AND p.listmode < 10 AND r.project_id = $2';
        $qs .= '          AND pf.friend = r.id';
        $qs .= '          AND pf.friend = p.id';
        $qs .= '        ORDER BY r.overall_rank ASC, r.work_total ASC';

        $queryData = $this->_db->query_bound($qs, array( (int)$this->get_id(),
                                                         (int)$this->_project->get_id() ));
        $total = $this->_db->num_rows($queryData);
        $result =& $this->_db->fetch_paged_result($queryData);
        $cnt = count($result);
	$retVal = [];
        for($i = 0; $i < $cnt; $i++) {
            $partTmp = new Participant($this->_db, $this->_project);
            $statsTmp = new ParticipantStats($this->_db, $this->_project);
            $statsTmp->explode($result[$i]);
            $partTmp->explode($result[$i], $statsTmp);
            $retVal[] = $partTmp;
            unset($partTmp);
            unset($statsTmp);
        }

        return $retVal;
    }

    /**
     * The participants ranked just above and below this one (up to 3 each side), including this one.
     *
     * Loaded on demand, then cached.
     *
     * @param int $index  which neighbor to return, or -1 for all.
     * @return Participant[]|Participant
     */
    function get_neighbors($index = -1)
    {
        if($this->_neighbors == null)
            $this->_neighbors =& $this->load_neighbor_data();

        if($index == -1)
            return $this->_neighbors;
        else
            return $this -> _neighbors[$index];
    }

    /**
     * Loads the neighbors with their stats, ordered by overall rank.
     *
     * @return Participant[]
     */
    function &load_neighbor_data()
    {
        $mystats = $this->get_current_stats();
        $baserank = $mystats->get_stats_item("overall_rank");
        $qs  = 'SELECT *, last_date - first_date + 1 AS days_working,';
        $qs .= '              overall_rank_previous - overall_rank as overall_change,';
        $qs .= '              day_rank_previous - day_rank as day_change';
        $qs .= '         FROM (';
        $qs .= '                SELECT *';
        $qs .= '                    FROM (SELECT *';
        $qs .= '                                FROM email_rank r, stats_participant p';
        $qs .= '                                WHERE r.overall_rank >= ($1 -3)';
        $qs .= '                                    AND r.overall_rank <= ($1 +3)';
        $qs .= '                                    AND p.listmode < 10 AND r.project_id = $2';
        $qs .= '                                    AND r.id = p.id';
        $qs .= '                                LIMIT 7';
        $qs .= '                            ) a';
        $qs .= '                UNION';
        $qs .= '                SELECT *';
        $qs .= '                    FROM email_rank r, stats_participant p';
        $qs .= '                    WHERE p.id = $3';
        $qs .= '                        AND p.listmode < 10 AND r.project_id = $2';
        $qs .= '                        AND r.id = p.id';
        $qs .= '              ) a';
        $qs .= '        ORDER BY overall_rank ASC, work_total ASC';

        $queryData = $this->_db->query_bound($qs, array( (int)$baserank, 
                                                         (int)$this->_project->get_id(),
                                                         (int)$this->_state->id
                                                     ));
        $total = $this->_db->num_rows($queryData);
        $result =& $this->_db->fetch_paged_result($queryData);
        $cnt = count($result);
        $retVal = [];
        for($i = 0; $i < $cnt; $i++) {
            $partTmp = new Participant($this->_db, $this->_project);
            $statsTmp = new ParticipantStats($this->_db, $this->_project);
            $statsTmp->explode($result[$i]);
            $partTmp->explode($result[$i], $statsTmp);
            $retVal[] = $partTmp;
            unset($partTmp);
            unset($statsTmp);
        }

        return $retVal;
    }

    /**
     * Demographic: year of birth.
     *
     * @return int
     */
    function get_dem_yob()
    {
        return $this -> _state -> dem_yob;
    }

    /**
     * Sets the year of birth (saved by save()).
     *
     * @param int $value  the new value.
     * @return void
     */
    function set_dem_yob($value)
    {
        $this -> _state -> dem_yob = $this->_db->prepare_int($value);
    }

    /**
     * Demographic: how the participant learned about distributed.net
     *
     * @return int
     */
    function get_dem_heard()
    {
        return $this -> _state -> dem_heard;
    }

    /**
     * Sets the how they heard about distributed.net (saved by save()).
     *
     * @param int $value  the new value.
     * @return void
     */
    function set_dem_heard($value)
    {
        $this -> _state -> dem_heard = $this->_db->prepare_int($value);
    }

    /**
     * Demographic: gender.
     *
     * @return string
     */
    function get_dem_gender()
    {
        return $this -> _state -> dem_gender;
    }

    /**
     * Sets the gender (saved by save()).
     *
     * @param string $value  the new value.
     * @return void
     */
    function set_dem_gender($value)
    {
        $this -> _state -> dem_gender = stripslashes($value);
    }

    /**
     * Demographic: motivation for running the distributed.net client.
     *
     * @return int
     */
    function get_dem_motivation()
    {
        return $this -> _state -> dem_motivation;
    }

    /**
     * Sets the motivation for running the client (saved by save()).
     *
     * @param int $value  the new value.
     * @return void
     */
    function set_dem_motivation($value)
    {
        $this -> _state -> dem_motivation = $this->_db->prepare_int($value);
    }

    /**
     * Demographic: country of origin.
     *
     * @return string
     */
    function get_dem_country()
    {
        return $this -> _state -> dem_country;
    }
    /**
     * Sets the country (saved by save()).
     *
     * @param string $value  the new value.
     * @return void
     */
    function set_dem_country($value)
    {
        $this -> _state -> dem_country = stripslashes($value);
    }

    /**
     * The contact name of this participant.
     *
     * @return string
     */
    function get_contact_name()
    {
        return $this -> _state -> contact_name;
    }

    /**
     * Sets the contact name (saved by save()).
     *
     * @param string $value  the new value.
     * @return void
     */
    function set_contact_name($value)
    {
        $this -> _state -> contact_name = stripslashes($value);
    }

    /**
     * The contact phone number of this participant.
     *
     * @return string
     */
    function get_contact_phone()
    {
        return $this -> _state -> contact_phone;
    }

    /**
     * Sets the contact phone (saved by save()).
     *
     * @param string $value  the new value.
     * @return void
     */
    function set_contact_phone($value)
    {
        $this -> _state -> contact_phone = stripslashes($value);
    }

    /**
     * The motto of this participant.
     *
     * @return string
     */
    function get_motto()
    {
        return $this -> _state -> motto;
    }

    /**
     * Sets the motto (saved by save()).
     *
     * @param string $value  the new value.
     * @return void
     */
    function set_motto($value)
    {
        $this -> _state -> motto = stripslashes($value);
    }

    /**
     * Date that this account was retired.
     *
     * @todo not implemented: $_retireDate is never set, and the method below has a typo ($this > _retireDate).
     * @return string|null
     */
    var $_retireDate;
    function getRetireDate()
    {
        return $this > _retireDate;
    }


    /**
     * Returns the name to show publicly for this participant, based on their list mode.
     *
     * Use safe_display() before outputting the value in HTML.
     *
     * @return string
     */
    function get_display_name()
    {
        return self::get_display_name_internal($this -> get_id(),
                                                  $this -> get_email(),
                                                  $this -> get_contact_name(),
                                                  $this -> _state -> listmode);
    }
	
	
    /**
     * Returns the name to show publicly for a participant, based on their list mode.
     *
     * Emails are never shown. Modes 0, 1, 8 and 9 show "Participant #id"; mode 2 shows the
     * contact name (or "Participant #id" if blank); anything else is reported as a record error.
     * Use safe_display() before outputting the value in HTML.
     *
     * @param int $id  the participant ID.
     * @param string $email  the participant's email (unused).
     * @param string $contact_name  the participant's contact name.
     * @param int $listmode  the participant's list mode.
     * @return string
     */
    public static function &get_display_name_internal($id, $email, $contact_name, $listmode) {
        // Emails are never shown publicly; modes 0, 8 and 9 fall back to the anonymous label.
        if ($listmode == 0 || $listmode == 1 || $listmode == 8 || $listmode == 9) {
            $listas = "Participant #" . number_style_convert($id);
        } else if ($listmode == 2) {
            if (trim($contact_name) == "")
                $listas = "Participant #" . number_style_convert($id);
            else
                $listas = $contact_name;
        } else {
            $listas = "Record error for #" . number_style_convert($id) . "!";
        }
        return $listas;
    }

    /**
     * Creates a participant object, loading it from the database if $id is given.
     *
     * @param DB $dbPtr  the database connection to use.
     * @param Project $prjPtr  the current project.
     * @param int|string $id  a participant ID, an email address, or -1 for an empty object (see explode()).
     * @param bool $include_banned  also load participants with listmode >= 10.
     */
    function __construct($dbPtr, $prjPtr, $id = -1, $include_banned = false )
    {
        $this -> _db = $dbPtr;
        $this -> _project = $prjPtr;

        if(is_numeric($id))
        {
            $id = (int)$id;
            if($id > 0)
            {
                $this -> load($id, $include_banned);
            } else {
                // Load default values
            }
        }
        else
        {
            // Try to load by email
            $this->load_by_email(stripslashes($id), $include_banned);
        }
    }


    /**
     * Loads a participant by ID into this object.
     *
     * @param int $id  the participant ID.
     * @param bool $include_banned  also load participants with listmode >= 10.
     * @return void
     */
    function load($id, $include_banned = false)
    {
        if ($include_banned)
            $qs = 'SELECT * FROM stats_participant WHERE id = $1';
        else
            $qs = 'SELECT * FROM stats_participant WHERE id = $1 AND listmode < 10';
        $this -> _state = $this -> _db -> query_bound_first ($qs, array( $id ));
    }

    /**
     * Loads a participant by email address (case-insensitive) into this object.
     *
     * @param string $email  the email address.
     * @param bool $include_banned  also load participants with listmode >= 10.
     * @return void
     */
    function load_by_email($email, $include_banned = false)
    {
        if ($include_banned)
            $qs = 'SELECT * FROM stats_participant WHERE lower(email) = lower($1)';
        else
            $qs = 'SELECT * FROM stats_participant WHERE lower(email) = lower($1) AND listmode < 10';
        $this -> _state = $this -> _db -> query_bound_first ($qs, array( $email ));
    }

    /**
     * Saves this participant (and any friends set by set_friends()) in one transaction.
     *
     * Requires authorization. Afterwards the internal data is refreshed from the database.
     *
     * @return string|false "" on success, otherwise the error message(s); false if not authorized.
     */
    function save()
    {
        if(!$this->_authed) {
            trigger_error('You must be authorized to save participant data.');
            return false;
        }

        $chkResult = $this->is_valid();
        if($chkResult != '')
            return $chkResult;

        $qs = 'BEGIN;';
        $res = $this->_db->query($qs);
        if($res == FALSE)
            return "Error starting transaction for save\n";

        $qs  = 'UPDATE stats_participant ' .
          '          SET password = $1, ' .
          '              listmode = $2, ' .
          '              dem_yob = $3, ' .
          '              dem_heard = $4, ' .
          '              dem_motivation = $5, '.
          '              dem_gender = $6, ' .
          '              dem_country = $7, ' .
          '              contact_name = $8, ' .
          '              contact_phone = $9, ' .
          '              motto = $10, ' .
          '              nonprofit = $11 ' .
          '              WHERE id = $12;';

        $params = array( $this->_state->password,
                         (int)$this->_state->listmode,
                         (int)$this->_state->dem_yob,
                         (int)$this->_state->dem_heard,
                         (int)$this->_state->dem_motivation,
                         (trim($this->_state->dem_gender) == "" ? NULL : $this->_state->dem_gender),
                         (trim($this->_state->dem_country) == "" ? NULL : $this->_state->dem_country),
                         $this->_state->contact_name,
                         $this->_state->contact_phone,
                         $this->_state->motto,
                         $this->_state->nonprofit,
                         (int)$this->_state->id
                         );
        $res = $this->_db->query_bound($qs, $params);
        if($res == FALSE)
            $chkResult = "Error Updating Participant Record.$qs\n";

        $qs = 'SELECT * FROM stats_participant WHERE id = $1;';
        $res = $this->_db->query_bound_first($qs, array( (int)$this->_state->id ));
        if($res == FALSE)
            $chkResult = "Error retrieving updated participant record.\n";
        else
        $this->_state = $res;

        // If the _friends var is not an array, we can't save it
        if(is_array($this->_friends))
        {
            if(!$this->save_friends())
                $chkResult = "Error Saving Friend Information.\n";
            else
                $this->_friends = null; // reset the friends array, current is invalid
        }

        if($chkResult != "")
        {
            $res = $this->_db->query("ROLLBACK;");
            if($res == FALSE)
                $chkResult .= "Error rolling back transaction.\n";
        } else {
            $res = $this->_db->query("COMMIT;");
            if($res == FALSE)
                $chkResult = "Error committing transaction.\n";
        }

        return $chkResult;
    }

    /**
     * Validates the fields that save() writes.
     *
     * @return string "" if valid, otherwise one message per problem, each ending in a newline.
     */
    function is_valid()
    {
        // @todo - Expand this to verify the validity of all fields
        $strResult = "";
        if($this->_state->password == "")
            $strResult .= "You must specify a password.\n";
        if(strlen($this->_state->password) != MAX_PASS_LEN)
            $strResult .= "Your password must be exactly 8 characters.\n";
        if($this->_state->listmode == 2 && strlen(trim($this->_state->contact_name)) <= 0)
            $strResult .= "Contact Name must be filled to use Real Name list mode.\n";
        if(strlen($this->_state->contact_name) > 50)
            $strResult .= "Contact Name must be no more than 50 characters.\n";
        if($this->_state->dem_gender != "M" &&
           $this->_state->dem_gender != "F" &&
           trim($this->_state->dem_gender) != "" &&
           !is_null($this->_state->dem_gender))
            $strResult .= "Invalid gender specification(".$this->_state->dem_gender.").\n";
        if(strlen($this->_state->dem_country) != 2 && $this->_state->dem_country != "")
            $strResult .= "Invalid country selected.\n";
        if(strlen($this->_state->contact_phone) > 20)
            $strResult .= "Contact Phone must be no more than 20 characters.\n";
        if(strlen($this->_state->motto) > 255)
            $strResult .= "Motto must be no more than 255 characters.\n";

        return $strResult;
    }

    /**
     * Would delete this participant from the database.
     *
     * @todo not implemented: does nothing.
     * @return void
     */
    function delete()
    {

    }

    /**
     * Returns the latest stats for this participant.
     *
     * Loaded on demand: queried on first call, then cached.
     *
     * @return ParticipantStats
     */
    function &get_current_stats()
    {
        if($this->_stats == null)
        {
            $this->_stats = new ParticipantStats($this->_db, $this->_project, $this->get_id());
        }
        return $this->_stats;
    }

    /**
     * Would return historical stats for this participant.
     *
     * @todo not implemented: does nothing. Use ParticipantStats::get_stats_history() instead.
     * @param string $start  the date to start from.
     * @param int $getDays  how many days back to retrieve.
     * @return ParticipantStats[]
     */
    function getStatsHistory($start, $getDays)
    {
    }

    /**
     * Returns a page of participants ranked by overall or yesterday's work.
     *
     * "Yesterday" lists skip participants who did no work yesterday.
     *
     * @param string $source  'y' for yesterday's rank, anything else for overall rank.
     * @param int $start  the first rank to return.
     * @param int $limit  the number of participants to return.
     * @param int $total  [output] the number of rows the query matched.
     * @param DB $db  the database to read from.
     * @param Project $project  the project to rank within.
     * @return Participant[] each with its stats loaded.
     */
    public static function &get_ranked_list($source = 'o', $start = 1, $limit = 100, &$total, &$db, &$project)
    {
        // First, we need to determine which query to run...
        if ($source == 'y') {
            $rank_field = 'day_rank';
            $work_field = 'work_today';
        } else {
            $rank_field = 'overall_rank';
            $work_field = 'work_total';
        }

        // Careful, the following query has some column names that
        // variable substitions and cannot be passed via query_bound.
        $qs  = "SELECT r.id, to_char(r.first_date, 'dd-Mon-YYYY') as first_date, to_char(r.last_date, 'dd-Mon-YYYY') as last_date,";
        $qs .= "                r.$work_field as blocks, last_date - first_date + 1 AS days_working,";
        $qs .= "                r.$rank_field as rank, r." . $rank_field . "_previous - r.$rank_field as change,";
        $qs .= "                p.email, p.listmode, p.contact_name";
        $qs .= "        FROM email_rank r, stats_participant p";
        $qs .= "        WHERE r.$rank_field BETWEEN $1 AND $2";
        $qs .= "            AND r.project_id = $3";
        $qs .= "            AND p.listmode < 10";
        $qs .= "            AND r.id = p.id";
        // Everyone idle yesterday shares one tied day rank; they do not belong in a "yesterday" list.
        if ($source == 'y') $qs .= "            AND r.work_today > 0";
        $qs .= "        ORDER BY r.$rank_field, r.$work_field DESC LIMIT 100";
        $queryData = $db->query_bound($qs, array( (int)$start,
                                                  (int)($start + $limit),
                                                  (int)$project->get_id()
                                                  ));
        $total = $db->num_rows($queryData);
        $result =& $db->fetch_paged_result($queryData, 0, $limit);
        $cnt = count($result);

	$retVal = [];

        for($i = 0; $i < $cnt; $i++) {
            $partTmp = new Participant($db, $project);
            $statsTmp = new ParticipantStats($db, $project);
            $statsTmp->explode($result[$i]);
            $partTmp->explode($result[$i], $statsTmp);
            $retVal[] = $partTmp;
            unset($partTmp);
            unset($statsTmp);
        }
        return $retVal;
    }

    /**
     * Searches participants by email address (substring match).
     *
     * @param string $sstr  the search text.
     * @param int $limit  the maximum number of results.
     * @param DB $db  the database to read from.
     * @param Project $project  the project whose stats to load.
     * @return Participant[] best overall rank first, each with its stats loaded.
     */
    public static function &get_search_list($sstr, $limit = 50, &$db, &$project)
    {
        $sstr = strtolower( trim( $sstr ) );

        // The query to run...
        $qs  = "SELECT p.*,r.*, to_char(first_date, 'dd-Mon-YYYY') as first_date,";
        $qs .= "                 to_char(last_date, 'dd-Mon-YYYY') as last_date,";
        $qs .= '                 work_total, work_today,';
        $qs .= '                 last_date - first_date +1 AS days_working,';
        $qs .= '                 overall_rank_previous - overall_rank AS rank_change';
        $qs .= '        FROM email_rank r,stats_participant p';
        $qs .= '        WHERE p.id = r.id';
        $qs .= '            AND lower(email) like $1';
        $qs .= '            AND listmode <= 10';
        $qs .= '            AND project_id = $2';
        $qs .= '        ORDER BY overall_rank ASC';
        $qs .= '         LIMIT $3';

        // Actually run the query...
        $queryData = $db->query_bound($qs, array( "%$sstr%", (int)$project->get_id(), (int)$limit ));
        $total = $db->num_rows($queryData);
        $result =& $db->fetch_paged_result($queryData, 1, $limit);
        $cnt = count($result);

	$retVal = [];

        for($i = 0; $i < $cnt; $i++)
        {
            $partTmp = new Participant($db, $project);
            $statsTmp = new ParticipantStats($db, $project);
            $statsTmp->explode($result[$i]);
            $partTmp->explode($result[$i], $statsTmp);
            $retVal[] = $partTmp;
            unset($partTmp);
            unset($statsTmp);
        }

        return $retVal;
    }

    /**
     * Searches participants by email address, returning bare rows without stats.
     *
     * @param string $sstr  the search text.
     * @param int $limit  the maximum number of results.
     * @param DB $db  the database to read from.
     * @return object[] rows with id, email (lower-cased), listmode, contact_name and display_name.
     */
    public static function &get_search_list_no_stats($sstr, $limit = 50, &$db)
    {
        $sstr = strtolower($sstr);

        // The query to run...
        $qs = 'SELECT id, lower(email) AS email, listmode, contact_name
                FROM stats_participant
                WHERE lower(email) like $1
                    AND listmode <= 10
                LIMIT $2';

        // Actually run the query...
        $queryData = $db->query_bound($qs, array( "%$sstr%", (int)$limit ));
        $total = $db->num_rows($queryData);
	$retVal = [];
        for($i = 0; $i < $total; $i++)
        {
            $obj = $db->fetch_object($queryData);
            $obj -> display_name = self::get_display_name_internal($obj -> id,
                                                                   $obj -> email,
                                                                   $obj -> contact_name,
                                                                   $obj -> listmode);
            $retVal[] = $obj;
        }

        return $retVal;
    }

    /**
     * Like get_search_list_no_stats(), but ignores list mode, so it also finds hidden and banned participants.
     *
     * @param string $sstr  the search text.
     * @param int $limit  the maximum number of results.
     * @param DB $db  the database to read from.
     * @return object[] rows with id and email (lower-cased).
     */
    public static function &get_search_list_no_stats_all($sstr, $limit = 50, &$db)
    {
        $sstr = strtolower($sstr);

        // The query to run...
        $qs = 'SELECT id, lower(email) AS email
                FROM stats_participant
                WHERE lower(email) like $1
                LIMIT $2';
        // Actually run the query...
        $queryData = $db->query_bound($qs, array( "%$sstr%", (int)$limit ));
        $total = $db->num_rows($queryData);
	$retVal = [];
        for($i = 0; $i < $total; $i++)
        {
            $retVal[] = $db->fetch_object($queryData);
        }

        return $retVal;
    }

    /**
     * Returns a page of a team's members, ordered by their work for the team.
     *
     * Only members with work in the chosen period are included.
     *
     * @param int $teamid  the team ID.
     * @param string $source  'y' for yesterday's work, anything else for overall.
     * @param int $start  the first row to return.
     * @param int $limit  the number of members to return.
     * @param int $total  [output] the number of members the query matched.
     * @param DB $db  the database to read from.
     * @param Project $project  the project to read stats for.
     * @return Participant[] each with its stats loaded.
     */
    public static function &get_team_list($teamid, $source = 'o', $start = 1, $limit = 100, &$total, &$db, &$project)
    {
        // First, we need to determine which query to run...
        if($source == 'y') {
            $rank_field = 'day_rank';
            $field = 'work_today';
            $other_field = 'work_total';
        } else {
            $rank_field = 'overall_rank';
            $field = 'work_total';
            $other_field = 'work_today';
        }

        // Careful, the following query has some column names that
        // variable substitions and cannot be passed via query_bound.
        $qs  = "SELECT p.*, tm.work_total, tm.work_today, to_char(tm.first_date, 'dd-Mon-YYYY') AS first_date,";
        $qs .= "                 to_char(tm.last_date, 'dd-Mon-YYYY') AS last_date,";
        $qs .= "                 er.$rank_field as rank, (er.${rank_field}_previous - er.$rank_field) as rank_change";
        $qs .= "        FROM team_members tm, stats_participant p, email_rank er";
        $qs .= "        WHERE tm.project_id = $1 ";
        $qs .= "            AND tm.team_id = $2 ";
        $qs .= "            AND tm.$field > 0";
        $qs .= "            AND p.id = tm.id";
        $qs .= "            AND tm.id = er.id";
        $qs .= "            AND tm.project_id = er.project_id";
        $qs .= "        ORDER BY tm.$field DESC, tm.$other_field DESC;";

        $queryData = $db->query_bound($qs, array( (int)$project->get_id(), (int)$teamid ));
        $total = $db->num_rows($queryData);
        $result =& $db->fetch_paged_result($queryData, $start, $limit);
        $cnt = count($result);
	$retVal = [];
        for($i = 0; $i < $cnt; $i++)
        {
            $parTmp = new Participant($db, $project);
            $statsTmp = new ParticipantStats($db, $project);
            $statsTmp->explode($result[$i]);
            $parTmp->explode($result[$i], $statsTmp);
            $retVal[] = $parTmp;
            unset($parTmp);
            unset($statsTmp);
        }

        return $retVal;
    }

    /**
     * Fills this object from a database row you already have, avoiding another query.
     *
     * Used when loading lists, friends and neighbors.
     *
     * @param object $obj  a stats_participant row, possibly joined with rank data.
     * @param ParticipantStats|null $stats  optional pre-loaded stats for this participant.
     * @return void
     */
    function explode($obj, $stats = null)
    {
        $this->_state =& $obj;
        $this->_stats =& $stats;
    }
}

?>
