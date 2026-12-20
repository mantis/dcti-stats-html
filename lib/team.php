<?php

final class Team
{
    private int $team = 0;
    public int $listmode = 0;
    private ?string $password = null;
    public ?string $created = null;
    public string $name = '';
    public ?string $url = '';
    public ?string $contactname = null;
    public ?string $contactemail = null;
    public ?string $logo = '';
    public ?string $showmembers = 'YES';
    private ?string $showpassword = '';
    public ?string $description = '';

    public int $id { get => $this->team; }
    private bool $authenticated = false;

    private const array COLUMNS = [
        'team', 'listmode', 'password', 'created', 'name', 'url', 'contactname',
        'contactemail', 'logo', 'showmembers', 'showpassword', 'description',
    ];

    /** List queries always include stats. Standalone profile lookups do not. */
    public function requireStats(): TeamStats
    {
        return $this->stats ?? throw new LogicException('Expected a ranked team.');
    }

    public function __construct(public readonly ?TeamStats $stats = null) {}

    public static function fromObject(stdClass $row): self
    {
        $team = new self(new TeamStats($row));
        $team->team = DBValue::integer($row->team);
        $team->listmode = isset($row->listmode) ? DBValue::integer($row->listmode) : 0;
        $team->password = isset($row->password) ? DBValue::text($row->password) : null;
        $team->created = isset($row->created) ? DBValue::text($row->created) : null;
        $team->name = isset($row->name) ? DBValue::text($row->name) : '';
        $team->url = isset($row->url) ? DBValue::text($row->url) : null;
        $team->contactname = isset($row->contactname) ? DBValue::text($row->contactname) : null;
        $team->contactemail = isset($row->contactemail) ? DBValue::text($row->contactemail) : null;
        $team->logo = isset($row->logo) ? DBValue::text($row->logo) : null;
        $team->showmembers = isset($row->showmembers) ? DBValue::text($row->showmembers) : null;
        $team->showpassword = isset($row->showpassword) ? DBValue::text($row->showpassword) : null;
        $team->description = isset($row->description) ? DBValue::text($row->description) : null;
        return $team;
    }

    public function refreshFrom(self $saved): void
    {
        if ($this->id !== 0 && $this->id !== $saved->id) {
            throw new InvalidArgumentException('Team IDs do not match.');
        }
        foreach (self::COLUMNS as $column) {
            $this->$column = $saved->$column;
        }
    }

    public function authorize(): void
    {
        $this->authenticated = true;
    }

    public function get_password(): string
    {
        return $this->password ?? '';
    }

    public function set_password(string $value): void
    {
        $this->password = stripslashes(trim($value));
    }

    public function get_show_password(): ?string
    {
        return $this->showpassword;
    }

    public function set_show_password(string $value): void
    {
        $this->showpassword = stripslashes(trim($value));
    }

    public function is_valid(): string
    {
        $retVal = "";

        if (!$this->authenticated && $this->id > 0) {
            $retVal = "You must be authenticated to edit team information.";
            return $retVal;
        }

        // Required Fields
        if ($this->password == '' ||
            strlen($this->password ?? '') != MAX_PASS_LEN) {
            $retVal .= "Password must be " . MAX_PASS_LEN . " characters in length\n";
        }

        if ($this->name == '' ||
            strlen($this->name) > 64) {
            $retVal .= "Team name is required and must be no longer than 64 characters.\n";
        }

        if ($this->contactname == '' ||
            strlen($this->contactname ?? '') > 64) {
            $retVal .= "Contact name is required and must be no longer than 64 characters.\n";
        }

        if ($this->contactemail == '' ||
            strlen($this->contactemail ?? '') > 64) {
            $retVal .= "Contact email is required and must be no longer than 64 characters.\n";
        }

        // Non-required fields
        if (strlen($this->url ?? '') > 128) {
            $retVal .= "URL must be no longer than 128 characters\n";
        }

        if (strlen($this->logo ?? '') > 128) {
            $retVal .= "Logo URL must be no longer than 128 characters\n";
        }

        if ($this->showmembers != "YES" &&
            $this->showmembers != "NO" &&
            $this->showmembers != "PAS") {
            $retVal .= "Show Members must be one of [\"YES\",\"NO\",\"PAS\"]\n";
        }

        if ($this->showmembers == "PAS" &&
            ($this->showpassword == '' ||
                strlen($this->showpassword ?? '') > 16)) {
            $retVal .= "Member access password is required and must be no longer than 16 characters.\n";
        }

        return $retVal;
    }
}
