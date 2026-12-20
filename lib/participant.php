<?php

final class Participant
{
    private bool $_authed = false;
    public readonly int $id;
    public int $listmode = 0;
    public int $nonprofit = 0;
    public ?int $retire_to = null;
    public ?string $retire_date = null;
    public ?string $created = null;
    public int $dem_yob = 0;
    public int $dem_heard = 0;
    public int $dem_motivation = 0;
    public ?string $dem_gender = null;
    public string $email = '';
    private string $password = '';
    public string $contact_name = '';
    public string $contact_phone = '';
    public string $motto = '';
    public ?string $dem_country = null;

    public string $display_name {
        get {
            // Emails are never shown publicly; modes 0, 1, 8 and 9 fall back to the anonymous label.
            if (in_array($this->listmode, [0, 1, 8, 9], true)) {
                return 'Participant #' . number_style_convert($this->id);
            }

            if ($this->listmode === 2) {
                return trim($this->contact_name) === ''
                    ? 'Participant #' . number_style_convert($this->id)
                    : $this->contact_name;
            }

            return 'Record error for #' . number_style_convert($this->id) . '!';
        }
    }

    // Only profile columns may be copied from joined results.
    private const PROFILE_COLUMNS = [
        'listmode', 'nonprofit', 'retire_to', 'retire_date', 'created',
        'dem_yob', 'dem_heard', 'dem_motivation', 'dem_gender', 'dem_country',
        'email', 'password', 'contact_name', 'contact_phone', 'motto',
    ];

    public function __construct(public readonly ?ParticipantStats $stats = null) {}

    /** Joined rows contain extra rank columns that belong to the stats object. */
    public static function fromObject(stdClass $row, ParticipantStats $stats): self
    {
        $participant = new self($stats);
        $participant->id = (int)$row->id;
        foreach (self::PROFILE_COLUMNS as $column) {
            if (property_exists($row, $column)) {
                $participant->$column = $row->$column;
            }
        }
        return $participant;
    }

    /** Refresh a committed profile without replacing its login state or project stats. */
    public function refreshFrom(self $updated): void
    {
        if ($updated->id !== $this->id) {
            throw new InvalidArgumentException('Participant IDs do not match.');
        }
        foreach (self::PROFILE_COLUMNS as $column) {
            $this->$column = $updated->$column;
        }
    }

    /**
     * The password of this participant.
     *
     * @return string
     */
    function get_password(): string
    {
        return $this->password;
    }

    /**
     * Sets the password.
     *
     * @param string $value  the new password.
     * @return void
     */
    function set_password(string $value): void
    {
        $this->password = stripslashes($value);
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

        if ($this->password == "") {
            //auth fail - no pass set -> mail pass to user
            trigger_error("No Password Set for account");
            return false;
        }

        if ( $this->password == $pass ) {
            if (($this->retire_to ?? 0) > 0) {
                return false;
            }
            if ($this->listmode > 7) {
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
     * Validates the participant profile before saving.
     *
     * @return string "" if valid, otherwise one message per problem, each ending in a newline.
     */
    function is_valid(): string
    {
        // @todo - Expand this to verify the validity of all fields
        $strResult = "";
        if($this->password == "")
            $strResult .= "You must specify a password.\n";
        if(strlen($this->password) != MAX_PASS_LEN)
            $strResult .= "Your password must be exactly 8 characters.\n";
        if($this->listmode == 2 && strlen(trim($this->contact_name)) <= 0)
            $strResult .= "Contact Name must be filled to use Real Name list mode.\n";
        if(strlen($this->contact_name) > 50)
            $strResult .= "Contact Name must be no more than 50 characters.\n";
        if($this->dem_gender != "M" &&
           $this->dem_gender != "F" &&
           trim($this->dem_gender ?? '') != "")
            $strResult .= "Invalid gender specification(".$this->dem_gender.").\n";
        if(strlen($this->dem_country ?? '') != 2 && $this->dem_country != "")
            $strResult .= "Invalid country selected.\n";
        if(strlen($this->contact_phone) > 20)
            $strResult .= "Contact Phone must be no more than 20 characters.\n";
        if(strlen($this->motto) > 255)
            $strResult .= "Motto must be no more than 255 characters.\n";

        return $strResult;
    }
}
