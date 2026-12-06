<?php
/**
 * The stats of one team in one project (ranks, member counts, work totals).
 *
 * Member variables should not be accessed directly; use the public
 * methods, as internals can change at any time.
 */
class TeamStats
{
    /** @var DB database connection */
    var $_db;
    /** @var Project the project these stats belong to */
    var $_project;
    /** @var object|false|null row from team_rank */
    var $_state;

    /**
     * Creates a stats object, loading the team's stats if $team_id is given.
     *
     * @param DB $dbPtr  the database connection to use.
     * @param Project $prjPtr  the project to read stats for.
     * @param int $team_id  the team ID, or -1 to create an empty object (see explode()).
     * @param string|int $stats_date  the date to load, or -1 for the latest.
     */
    function __construct(&$dbPtr, &$prjPtr, $team_id = -1, $stats_date = -1)
    {
        $this->_db =& $dbPtr;
        $this->_project =& $prjPtr;

        if($team_id != -1)
            $this->load($team_id, $stats_date);
    }

    /**
     * Loads a team's stats from team_rank.
     *
     * @param int $id  the team ID.
     * @param string|int $date  the date to load, or -1 for the latest.
     *                          @todo Dated loads are broken: the query uses "+" instead of "." to join strings.
     * @return void
     */
    function load($id, $date)
    {
        $qs  = 'SELECT first_date, last_date';
        $qs .= "        , day_rank, day_rank_previous";
        $qs .= "        , overall_rank, overall_rank_previous";
        $qs .= "        , members_today, members_overall, members_current";
        $qs .= "        , work_today, work_total";
        $qs .= '        , last_date::DATE - first_date::DATE + 1 AS days_working ';
        $qs .= '    FROM team_rank ';
        $qs .= '    WHERE team_id = ' . $this->_db->prepare_int($id);
        $qs .= '        AND project_id = '. $this->_db->prepare_int($this->_project->get_id());
        if($date == -1)
        {
            $qs .= "        AND last_date = (SELECT MAX(last_date) FROM team_rank t2 WHERE t2.team_id = team_rank.team_id AND t2.project_id = team_rank.project_id)";
        }
        else
        {
            $qs .= "        AND last_date = '" + $date + "'::DATE";
        }

        $this->_state = $this->_db->query_first($qs);
    }

    /**
     * Returns one stats column by name.
     *
     * Available names: first_date, last_date, day_rank, day_rank_previous, overall_rank,
     * overall_rank_previous, members_today, members_overall, members_current, work_today,
     * work_total, days_working. A row filled by explode() may carry other columns.
     *
     * @param string $name  the column name.
     * @return mixed
     */
    function get_stats_item($name)
    {
        return $this->_state->{$name};
    }

    /**
     * Would return the names get_stats_item() accepts.
     *
     * @todo not implemented: does nothing.
     * @return string[]
     */
    function get_stats_items()
    {
    }

    /**
     * Fills this object from a database row you already have, avoiding another query.
     *
     * Used when loading lists and neighbors.
     *
     * @param object $obj  a team_rank row, possibly joined with stats_team.
     * @return void
     */
    function explode(&$obj)
    {
        $this->_state =& $obj;
    }

}
?>
