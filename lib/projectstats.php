<?php
/**
 * Overall stats for a project: latest daily totals, ranked emails and teams, lifetime work.
 *
 * Member variables should not be accessed directly; use the public
 * methods, as internals can change at any time.
 */
class ProjectStats {
    /** @var int the project ID */
    var $_id;
    /** @var \stdClass|null latest row from daily_summary */
    var $_state;
    /** @var string|null days between first and last daily_summary rows, loaded on demand */
    var $_time_working;
    /** @var string|null total work units over all days, loaded on demand (null = not loaded yet) */
    var $_tot_units = null;
    /** @var string|null unused */
    var $StatsDate;
    /** @var DB database connection */
    var $_db;

    /**
     * Counts the participants ranked in the project.
     *
     * @return int
     */
    function get_total_emails(): int
    {
        $qs = "select count(*) from Email_Rank where PROJECT_ID=" . $this->_db->prepare_int($this->_id);
        return (int)$this -> _db -> query_value ($qs);
    }

    /**
     * Counts the teams ranked in the project.
     *
     * @return int
     */
    function get_total_teams(): int
    {
        $qs = "select count(*) from Team_Rank where PROJECT_ID=" . $this->_db->prepare_int($this->_id);
        return (int)$this -> _db -> query_value ($qs);
    }

    /**
     * Loads the project's lifetime totals from daily_summary once; only a few pages need them.
     *
     * @return void
     */
    private function load_totals(): void
    {
        if ($this->_tot_units !== null) return;
        $qs  = "SELECT SUM(work_units) AS tot_units, MAX(date)+1-MIN(date) AS time_working";
        $qs .= "       FROM daily_summary";
        $qs .= "        WHERE project_id=" . $this->_db->prepare_int($this->_id);
        $row = $this -> _db -> query_first_as ($qs, ProjectTotalsRow::class);
        $this -> _tot_units = $row ? $row->tot_units : null;
        $this -> _time_working = $row ? $row->time_working : null;
    }

    /**
     * @return string|null the number of days between the first and last day with stats, null if there are none.
     */
    function get_time_working()
    {
        $this->load_totals();
        return $this-> _time_working;
    }

    /**
     * @return string|null the total work units over all days (unscaled), null if there are none.
     */
    function get_tot_units()
    {
        $this->load_totals();
        return $this -> _tot_units;
    }

    /**
     * Creates a project stats object and loads the latest daily stats.
     *
     * @param DB $dbPtr  the database connection to use.
     * @param int $project  the project ID.
     */
    function __construct(DB $dbPtr, int $project)
    {
        $this->_db = $dbPtr;
        $this->_id = $project;
        $this->LoadCurrent($project);
    }

    /**
     * Loads the latest row from daily_summary into this object.
     *
     * @param int $id  ignored: the project ID given to the constructor is used.
     * @return void
     */
    function loadCurrent(int $id): void
    {
        // Get the latest record from Daily_Summary, store in $yest_totals
        $qs = "SELECT *
                FROM daily_summary NOLOCK
                WHERE project_id = " . $this->_db->prepare_int($this->_id) . "
                ORDER BY date desc
                LIMIT 1";
        $this->_state = $this->_db->query_first($qs) ?: null;
    }

    /**
     * Returns one column of the latest daily_summary row by name (e.g. work_units).
     *
     * @param string $name  the column name.
     * @return mixed
     */
    function get_stats_item($name)
    {
        return $this -> _state -> {$name} ?? null;
    }

    /**
     * Would fill this object from a database row you already have.
     *
     * @todo not implemented: does nothing.
     * @param object $parStatsInfo  a daily_summary row.
     * @return void
     */
    function explode($parStatsInfo)
    {
    }
}

