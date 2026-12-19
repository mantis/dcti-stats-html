<?php
// vi: expandtab sw=4 ts=4 tw=128


/**
 * A participant (an email address) in the stats system.
 *
 * Member variables should not be accessed directly; use the public
 * methods, as internals can change at any time.
 */
class Participant {
    public function __construct(
        private ParticipantRow $_state,
        private readonly ParticipantRepository $participants,
        public readonly ?ParticipantStats $stats = null
    ) {}

    /** @var int[]|null Pending replacements, or null for an unchanged list. */
    private ?array $friendIds = null;
    /** @var bool true once the participant has logged in (see check_password(), authorize()) */
    private bool $_authed = false;

    /**
     * Returns the team this participant is currently on.
     *
     * @return int the team ID, or 0 if not on a team.
     */
    function get_team_id(): int
    {
        return $this->participants->getTeamId($this->get_id());
    }

    /**
     * Moves this participant to a team. Requires the participant to be authorized.
     *
     * @param int $team_id  the team to join.
     * @return bool true on success, or if already on that team; false if not authorized, invalid, or the query failed.
     */
    function join_team(int $team_id): bool
    {
        // Only call team join if they are not already on this team
        if($team_id == $this->get_team_id()) return true;

        if(!$this->_authed)
            return false;

        if($team_id < 0)
            return false;

        $this->participants->joinTeam($this->get_id(), $team_id);
        return true;
    }

    /**
     * @return int the participant ID.
     */
    function get_id(): int
    {
        return $this -> _state -> id;
    }

    /**
     * The email address of this participant.
     *
     * @return string
     */
    function get_email(): string
    {
        return $this -> _state -> email;
    }
    /**
     * Sets the email address (not saved by save(); no validation yet).
     *
     * @param string $value  the new email address.
     * @return void
     */
    function set_email(string $value): void
    {
        $this -> _state -> email = stripslashes($value);
    }

    /**
     * The password of this participant.
     *
     * @return string
     */
    function get_password(): string
    {
        return $this -> _state -> password;
    }

    /**
     * Sets the password (saved by save()).
     *
     * @param string $value  the new password.
     * @return void
     */
    function set_password(string $value): void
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
    function check_password(string $pass): bool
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
    function is_authed(): bool
    {
        return $this->_authed;
    }

    /**
     * Marks this participant as logged in. The caller must have verified the login first (see psecure.inc).
     *
     * @return void
     */
    function authorize(): void
    {
        $this->_authed = true;
    }

    /**
     * The list mode of this participant (controls how their name is shown publicly).
     *
     * @return int
     */
    function get_list_mode(): int
    {
        return $this -> _state -> listmode;
    }

    /**
     * Sets the list mode (saved by save()).
     *
     * @param int $value  the new list mode.
     * @return void
     */
    function set_list_mode(int $value): void
    {
        $this -> _state -> listmode = $value;
    }

    /**
     * The non-profit this participant voted for.
     *
     * @return int
     */
    function get_non_profit(): int
    {
        return $this -> _state -> nonprofit;
    }
    /**
     * Sets the non-profit vote (saved by save()).
     *
     * @param int $value  the non-profit ID.
     * @return void
     */
    function set_non_profit(int $value): void
    {
        $this -> _state -> nonprofit = $value;
    }


    /**
     * The ID of the participant this record was retired into, or 0 if not retired.
     *
     * @return int
     */
    function get_retire_to(): int
    {
        return $this -> _state -> retire_to ?? 0;
    }

    /**
     * Retires this participant's record into another participant. Requires authorization.
     *
     * @param int|string $value  the ID of the participant to retire to (may be raw user input).
     * @return bool true on success, false if not authorized, invalid, or the query failed.
     */
    function retire($value)
    {
        if (!$this->_authed || !is_numeric($value) || $value <= 0 || $this->get_id() <= 0) {
            return false;
        }

        $this->participants->retire($this->get_id(), (int)$value);
        return true;
    }

    /** Replace the friends on the next successful save. */
    public function set_friends(string $value): void
    {
        $this->friendIds = array_map('intval', explode(',', $value));
    }

    /**
     * Demographic: year of birth.
     *
     * @return int
     */
    function get_dem_yob(): int
    {
        return $this -> _state -> dem_yob;
    }

    /**
     * Sets the year of birth (saved by save()).
     *
     * @param int $value  the new value.
     * @return void
     */
    function set_dem_yob(int $value)
    {
        $this -> _state -> dem_yob = $value;
    }

    /**
     * Demographic: how the participant learned about distributed.net
     *
     * @return int
     */
    function get_dem_heard(): int
    {
        return $this -> _state -> dem_heard;
    }

    /**
     * Sets the how they heard about distributed.net (saved by save()).
     *
     * @param int $value  the new value.
     * @return void
     */
    function set_dem_heard(int $value): void
    {
        $this -> _state -> dem_heard = $value;
    }

    /**
     * Demographic: gender.
     *
     * @return string
     */
    function get_dem_gender(): string
    {
        return $this -> _state -> dem_gender ?? '';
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
    function get_dem_motivation(): int
    {
        return $this -> _state -> dem_motivation;
    }

    /**
     * Sets the motivation for running the client (saved by save()).
     *
     * @param int $value  the new value.
     * @return void
     */
    function set_dem_motivation(int $value): void
    {
        $this -> _state -> dem_motivation = $value;
    }

    /**
     * Demographic: country of origin.
     *
     * @return string
     */
    function get_dem_country(): string
    {
        return $this -> _state -> dem_country ?? '';
    }
    /**
     * Sets the country (saved by save()).
     *
     * @param string $value  the new value.
     * @return void
     */
    function set_dem_country(string $value): void
    {
        $this -> _state -> dem_country = stripslashes($value);
    }

    /**
     * The contact name of this participant.
     *
     * @return string
     */
    function get_contact_name(): string
    {
        return $this -> _state -> contact_name;
    }

    /**
     * Sets the contact name (saved by save()).
     *
     * @param string $value  the new value.
     * @return void
     */
    function set_contact_name(string $value): void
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
     * Returns the name to show publicly for a participant, based on their list mode.
     * *
     * * Emails are never shown. Modes 0, 1, 8 and 9 show "Participant #id"; mode 2 shows the
     * * contact name (or "Participant #id" if blank); anything else is reported as a record error.
     * * Use safe_display() before outputting the value in HTML.
     *
     * @return string
     */
    function get_display_name(): string
    {
        return $this->_state->display_name;
    }

    /**
     * Saves this participant (and any friends set by set_friends()) in one transaction.
     *
     * Requires authorization. Afterwards the internal data is refreshed from the database.
     *
     * @return string|false "" on success, otherwise the error message(s); false if not authorized.
     */
    function save(): false|string
    {
        if(!$this->_authed) {
            trigger_error('You must be authorized to save participant data.');
            return false;
        }

        $chkResult = $this->is_valid();
        if($chkResult != '')
            return $chkResult;

        $updated = $this->participants->save($this->_state, $this->friendIds);
        if ($updated === null) {
            return "Error retrieving updated participant record.\n";
        }

        $this->_state = $updated;
        $this->friendIds = null;
        return "";
    }

    /**
     * Validates the fields that save() writes.
     *
     * @return string "" if valid, otherwise one message per problem, each ending in a newline.
     */
    function is_valid(): string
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
           trim($this->_state->dem_gender ?? '') != "")
            $strResult .= "Invalid gender specification(".$this->_state->dem_gender.").\n";
        if(strlen($this->_state->dem_country ?? '') != 2 && $this->_state->dem_country != "")
            $strResult .= "Invalid country selected.\n";
        if(strlen($this->_state->contact_phone) > 20)
            $strResult .= "Contact Phone must be no more than 20 characters.\n";
        if(strlen($this->_state->motto) > 255)
            $strResult .= "Motto must be no more than 255 characters.\n";

        return $strResult;
    }
}
