<?php
/**
 * The stats of one participant in one project (ranks, work totals, history).
 *
 * Member variables should not be accessed directly; use the public
 * methods, as internals can change at any time.
 */
class ParticipantStats {
    /** @var int the participant ID (-1 if none) */
    var $_id;
    /** @var DB database connection */
    var $_db;
    /** @var Project the project these stats belong to */
    var $_project;
    /** @var string|null unused */
    var $statsdate;
    /** @var object|false row from email_rank, or false if not loaded */
    var $_state;
    /** @var object[]|null daily work rows cached by get_stats_history() */
    var $_history;
    /** @var mixed|null unused */
    var $rs_rank;

    /**
     * Creates a stats object, loading the participant's current stats if $id is given.
     *
     * @param DB $dbPtr  the database connection to use.
     * @param Project $project  the project to read stats for.
     * @param int $id  the participant ID, or -1 to create an empty object (see explode()).
     * @param int $date  ignored: only current stats can be loaded.
     */
    function __construct(&$dbPtr, &$project, $id = -1, $date = -1)
    {
        $this -> _db =& $dbPtr;
        $this -> _project =& $project;
        $this -> _id = $id;
        $this -> _state = false;

        if ($id != -1) {
            $this -> load($id, $project, $date);
        }
    }

    /**
     * Loads a participant's current ranks and work totals from email_rank.
     *
     * @param int $id  the participant ID.
     * @param Project $project  the project to load for.
     * @param int $date  ignored: dated stats are not implemented.
     * @return bool true if a row was found.
     */
    function load($id, &$project, $date)
    {
        $qs  = "SELECT last_date + 1 - first_date as Days_Working,";
        $qs .= "                day_rank, overall_rank,";
        $qs .= "                work_today, work_total,";
        $qs .= "                overall_rank_previous-overall_rank as overall_change,";
        $qs .= "                day_rank_previous-day_rank as day_change, ";
	$qs .= "		first_date, last_date ";
        $qs .= "        FROM email_rank ";
        $qs .= "        WHERE id = " . $this->_db->prepare_int($id);
        $qs .= "            AND project_id = " . $this->_db->prepare_int($project->get_id());
        if ($date != -1) {
            // do..
        }

        $this -> _state = $this -> _db -> query_first ($qs);
        return $this -> are_stats_loaded();
    }

    /**
     * Would load historical stats.
     *
     * @todo not implemented: does nothing. Use get_stats_history() instead.
     * @param int $id  the participant ID.
     * @param Project $project  the project to load for.
     * @param string $start  the date to start from.
     * @param int $days_back  how many days back to retrieve.
     * @return void
     */
    function loadHistorical($id, $project, $start, $days_back)
    {
    }

    /**
     * Returns this participant's daily work, newest first, including any records retired into it.
     *
     * The result is also cached in $_history.
     *
     * @param int $lastdays  the maximum number of days to return; -1 for all.
     * @return object[] rows with stats_date (dd-Mon-yyyy) and work_units (unscaled).
     */
    function get_stats_history($lastdays = -1)
    {
        $qs  = "SELECT to_char(date, 'dd-Mon-yyyy') as stats_date,";
        $qs .= "              SUM(work_units) as work_units";
        $qs .= "       FROM email_contrib ec, stats_participant sp";
        $qs .= "       WHERE ec.project_id=" . $this->_db->prepare_int($this->_project->get_id());
        $qs .= "         AND (sp.id=".$this->_id." or sp.retire_to=" . $this->_db->prepare_int($this->_id).")";
        $qs .= "         AND ec.id=sp.id";
        $qs .= "       GROUP BY date";
        $qs .= "       ORDER BY date DESC";
        if ($lastdays > 0) {
            $qs .= " LIMIT " . $this->_db->prepare_int($lastdays);
        }
        $dbstatshist = $this->_db->query($qs);
        $this->_history = $this->_db->fetch_paged_result($dbstatshist);
        return $this->_history;
    }

    /**
     * Returns whether this participant has stats (they have submitted work).
     *
     * @return bool false if no stats row was loaded.
     */
    function are_stats_loaded() {
        return !($this -> _state === false);
    }

    /**
     * Returns one stats column by name.
     *
     * Available names depend on how the object was loaded. After load():
     * days_working, day_rank, overall_rank, work_today, work_total, overall_change,
     * day_change, first_date, last_date.
     *
     * @param string $name  the column name.
     * @return mixed the value (null if the name is not in the loaded row).
     */
    function get_stats_item($name)
    {
        return $this -> _state -> {$name};
    }

    /**
     * Would return the names get_stats_item() accepts.
     *
     * @todo not implemented: does nothing.
     * @return string[]
     */
    function getStatsItems()
    {
    }

    /**
     * Fills this object from a database row you already have, avoiding another query.
     *
     * Used when loading lists, friends and neighbors.
     *
     * @param object $obj  a row with the stats columns (see get_stats_item()).
     * @return void
     */
    function explode(&$obj)
    {
        $this->_state =& $obj;
    }
}

?>
