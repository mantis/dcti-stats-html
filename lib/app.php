<?php
/**
 * The per-request context of a stats page: the database, the current project and the request values every page
 * reads (project_id, team, id, source, ...), plus the values a page hands to templates/header.php and footer.php.
 *
 * Pages start with `$app = App::boot();`. Anything that runs later (templates, helper functions) calls App::get().
 * This replaces the plain variables (`$gdb`, `$gproj`, `$project_id`, ...) that etc/project.php used to define.
 */
final class App
{
    private static ?App $instance = null;

    /** Projects that can be switched to from the sidebar (id => label). */
    private const array PROJECT_LIST = array(
        3   => 'RC5-56',
        5   => 'RC5-64',
        205 => 'RC5-64 (all)',
        8   => 'RC5-72',
        24  => 'OGR-24',
        25  => 'OGR-25',
        26  => 'OGR-26',
        27  => 'OGR-27',
        28  => 'OGR-28',
    );

    /** Projects whose keyspace has been fully searched (or otherwise retired). Not derivable from the stats DB. */
    private const array PROJECTS_COMPLETED = array(3, 5, 205, 24, 25, 26, 27, 28);

    public DB $db;
    public Project $project;

    public private(set) ProjectRepository $projects {
        get => $this->projects ??= new ProjectRepository($this->db);
    }

    public private(set) ProjectStatsRepository $projectStats {
        get => $this->projectStats ??= new ProjectStatsRepository($this->db);
    }

    public private(set) PlatformStatsRepository $platformStats {
        get => $this->platformStats ??= new PlatformStatsRepository($this->db, $this->project);
    }

    public private(set) ParticipantRepository $participants {
        get => $this->participants ??= new ParticipantRepository($this->db);
    }

    public private(set) ParticipantStatsRepository $participantStats {
        get => $this->participantStats ??= new ParticipantStatsRepository(
            $this->db, $this->project
        );
    }

    public private(set) OGRStubspaceRepository $ogrStubspaces {
        get => $this->ogrStubspaces ??= new OGRStubspaceRepository($this->db, $this->project);
    }

    public private(set) OGRCompletionRepository $ogrCompletion {
        get => $this->ogrCompletion ??= new OGRCompletionRepository(new DB('dbname=ogr'));
    }

    public private(set) TeamRepository $teams {
        get => $this->teams ??= new TeamRepository($this->db);
    }

    public private(set) TeamStatsRepository $teamStats {
        get => $this->teamStats ??= new TeamStatsRepository($this->db, $this->project);
    }

    /** @var Paging ?low= and ?limit= */
    public Paging $paging;

    /** @var int the project to show (?project_id=, else the page's default, else 8) */
    public int $project_id;
    /** @var int the team to show (?team=, else 1) */
    public int $team_id;
    /** @var int ?id= (a participant or other ID), else 1 */
    public int $id;
    /** @var string ?st=, trimmed: search text */
    public string $st;
    /** @var string ?view=, else "c" */
    public string $view;
    /** @var string ?pass=, else "" */
    public string $pass;
    /** @var string 'y' (yesterday) or 'o' (overall) from ?source= */
    public string $source;
    /** @var string this page's URL path */
    public string $myname;

    /** @var string page title, shown by templates/header.php */
    public string $title = '';
    /** @var string|null the "data shown reflects..." date, shown by templates/footer.php (null = no banner) */
    public ?string $lastupdate = null;
    /** @var string the emailed login token (?t=) once psecure.php / tmsecure.php has logged the user in */
    public string $token = '';
    /** @var int non-zero blocks changes to participants (etc/config.inc) */
    public int $readonly_pedit = 0;
    /** @var int non-zero blocks retiring (etc/config.inc) */
    public int $readonly_pretire = 0;
    /** @var int non-zero blocks changes to teams (etc/config.inc) */
    public int $readonly_tmedit = 0;
    /** @var int non-zero takes /secure offline (etc/config.inc) */
    public int $readonly_secure = 0;
    /** @var bool show the query log (from $debug in etc/config.inc) */
    public bool $debug = false;
    /** @var bool the home page: the sidebar shows no project selected */
    public bool $no_project = false;
    /** @var list<int>|null limit the sidebar project switcher to these project IDs (null = all) */
    public ?array $project_filter = null;

    private function __construct()
    {
    }

    /**
     * Returns the request context or displays the error page and stops execution.
     * Subsequent calls return the same object.
     *
     * @param int|null $default_project the project when ?project_id= is absent (8 if null).
     * @return App
     */
    public static function boot(?int $default_project = null): self
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        try {
            return self::$instance = self::initialise($default_project);
        } catch (Throwable $e) {
            ErrorHandler::get()->handleException($e);
        }
    }

    /** @throws Exception */
    private static function initialise(?int $default_project): self
    {
        global $conn_string, $debug, $readonly_pedit, $readonly_pretire, $readonly_tmedit, $readonly_secure;
        if (!is_string($conn_string)) {
            trigger_error('App::boot() needs $conn_string from etc/config.inc', E_USER_ERROR);
        }

        ob_start();

        $app = new self();
        $app->myname = is_string($_SERVER['SCRIPT_NAME'] ?? null) ? $_SERVER['SCRIPT_NAME'] : '';

        $app->project_id = (int) self::request_string('project_id', 'request', (string)($default_project ?? 8));
        $app->source = (self::request_string('source', 'get') === 'y') ? 'y' : 'o';
        $app->id = (int) self::request_string('id', 'request', '1');
        $app->st = trim(self::request_string('st'));
        $app->view = self::request_string('view', 'request', 'c');
        $app->pass = self::request_string('pass');
        $app->team_id = (int) self::request_string('team', 'request', '1');

        $app->debug = (bool)$debug;
        $app->readonly_pedit = self::readOnlyFlag($readonly_pedit);
        $app->readonly_pretire = self::readOnlyFlag($readonly_pretire);
        $app->readonly_tmedit = self::readOnlyFlag($readonly_tmedit);
        $app->readonly_secure = self::readOnlyFlag($readonly_secure);
        $app->paging = Paging::fromRequest();
        $app->db = new DB($conn_string);
        $app->project = $app->projects->find($app->project_id) ?? new Project($app->project_id);

        return $app;
    }

    /**
     * The context created by boot().
     *
     * @return App
     * @throws Exception
     */
    public static function get(): self
    {
        if (self::$instance === null) {
            throw new Exception('App::get() called before App::boot()' );
        }
        return self::$instance;
    }

    private static function readOnlyFlag(mixed $value): int
    {
        if (!is_bool($value) && !is_numeric($value)) {
            throw new UnexpectedValueException('Invalid read-only setting in etc/config.inc');
        }
        return (int)$value;
    }

    /**
     * A request value as a string ('' or $default if absent or not a plain string).
     *
     * @param string $name
     * @param string $from  'get' or 'post' for that source only, otherwise $_REQUEST.
     * @param string $default
     * @return string
     */
    public static function request_string(string $name, string $from = 'request', string $default = ''): string
    {
        $src = match ($from) {
            'get' => $_GET,
            'post' => $_POST,
            default => $_REQUEST,
        };
        $value = $src[$name] ?? null;
        return is_string($value) ? $value : $default;
    }

    /**
     * The sidebar's switchable projects.
     *
     * @param list<int>|null $filter  only these project IDs, or null for all.
     * @return array<int, string> project ID => label
     */
    public static function project_options(?array $filter = null): array
    {
        $options = array();
        foreach (self::PROJECT_LIST as $pid => $label) {
            if ($filter !== null && !in_array($pid, $filter)) {
                continue;
            }
            $options[$pid] = $label;
        }
        return $options;
    }

    /**
     * Whether a project's keyspace has been fully searched (or it is otherwise retired).
     *
     * @param int $project_id
     * @return bool
     */
    public static function is_completed(int $project_id): bool
    {
        return in_array($project_id, self::PROJECTS_COMPLETED);
    }

    /**
     * The date a kind of data was last updated, as "dd-Mon-YYYY"; also sets $lastupdate (the footer banner).
     *
     * @param string $type  'e' email rank, 'ec' email contrib, 't' team rank, 'm' team members,
     *                      'pc' platform contrib, 'i' the value already set.
     * @return string
     */
    public function last_update(string $type): string
    {
        $date = $this->projectStats->lastUpdate($this->project_id, $type);
        if ($date === null) {
            return $this->lastupdate ?? '';
        }
        $this->lastupdate = $date;
        return $this->lastupdate;
    }

    /**
     * Sets $lastupdate (fetching it with last_update() when $type is given) for templates/footer.php.
     *
     * @param string|null $type
     * @return void
     */
    public function display_last_update(?string $type = null): void
    {
        if ($type !== null) {
            $this->last_update($type);
        }
    }

    /**
     * Render a complete page containing just a message, then end the request.
     *
     * @param string $title   page heading
     * @param string $message HTML (links allowed); never pass user input unescaped
     * @param int    $status  HTTP status code
     */
    public function abort(string $title, string $message, int $status = 200): never
    {
        http_response_code($status);
        $this->title = $title;
        include __DIR__ . '/../templates/header.php';
        echo '<div class="mx-auto max-w-md rounded-lg border border-slate-200 bg-white p-6 text-center shadow-sm">'
           . '<p class="phead mb-3">' . safe_display($title) . '</p>'
           . '<p class="text-sm text-slate-600">' . $message . '</p></div>';
        include __DIR__ . '/../templates/footer.php';
        exit;
    }
}
