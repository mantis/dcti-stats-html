<?php
// Stats for an OGR stubspace (see ogrstubspace.php).
/**
 * Stats for one OGR stubspace on one date.
 *
 * Member variables should not be accessed directly; use the public
 * methods, as internals can change at any time.
 */
class OGRStubspaceStats {
    /** @var DB database connection */
    var DB $_db;
    /** @var Project the current project */
    var Project $_project;
    /** @var int|null unused */
    var ?int $_stubspace_id;
    /** @var OGRStubspaceStatsRow row from ogr_stubspace_stats (empty if none was loaded) */
    var OGRStubspaceStatsRow $_state;

    /** @return int the project ID. */
    function get_project_id(): int
    {
      return $this->_state->project_id;
    }

    /** @return int the stubspace ID. */
    function get_stubspace_id(): int
    {
      return $this->_state->stubspace_id;
    }

    /** @return string the date these stats are for. */
    function get_stats_date(): string
    {
      return $this->_state->stats_date;
    }

    /** @return int stubs completed. */
    function get_stubs_done(): int
    {
      return (int)$this->_state->stubs_done;
    }

    /** @return int stubs verified. */
    function get_stubs_verified(): int
    {
      return (int)$this->_state->stubs_verified;
    }

    /** @return int change in stubs done since the previous day. */
    function get_stub_delta(): int
    {
      return (int)$this->_state->stub_delta;
    }

    /** @return float average daily delta over 3 days. */
    function get_3day_avg_delta()
    {
      return (float)($this->_state->delta_3day_average ?? 0);
    }

    /** @return float average daily delta over 7 days. */
    function get_7day_avg_delta()
    {
      return (float)($this->_state->delta_7day_average ?? 0);
    }

    /** @return float average daily delta over 14 days. */
    function get_14day_avg_delta()
    {
      return (float)($this->_state->delta_14day_average ?? 0);
    }

    /** @return float average daily delta over 30 days. */
    function get_30day_avg_delta()
    {
      return (float)($this->_state->delta_30day_average ?? 0);
    }

    /**
     * Creates a stats object, loading it if $id is positive.
     *
     * @param DB $dbPtr  the database connection to use.
     * @param Project $prjPtr  the current project.
     * @param int $id  stubspace ID to load; omit to create an empty object (see explode()).
     * @param int $date  stats date to load; if not positive, the latest stats are loaded.
     */
    function __construct($dbPtr, $prjPtr, $id = -1, $date = -1)
    {
        $this->_db =& $dbPtr;
        $this->_project =& $prjPtr;
        $this->_state = new OGRStubspaceStatsRow();
        if($id > 0)
        {
            if($date > 0)
            {
                $this->load($id, $date);
            }
            else
            {
                $this->load_current($id);
            }
        }
    }

    /**
     * Loads the stats of one stubspace for a given date.
     *
     * @param int $id  the stubspace ID.
     * @param string|int $date  the stats date to load.
     * @return void
     */
    function load($id, $date)
    {
        $qs =  "SELECT project_id, stubspace_id, stats_date, ";
        $qs .= "       stubs_done, stubs_verified, stub_delta, ";
        $qs .= "       delta_3day_average, delta_7day_average, ";
        $qs .= "       delta_14day_average, delta_30day_average ";
        $qs .= "  FROM ogr_stubspace_stats ";
        $qs .= " WHERE project_id = $1 AND stubspace_id = $2 ";
        $qs .= "   AND stats_date = $3; ";

        $this->_state = $this->_db->query_bound_first_as($qs, array(
								$this->_project->get_id(),
								$id,
								$date
							    ), OGRStubspaceStatsRow::class) ?: new OGRStubspaceStatsRow();
    }

    /**
     * Loads the most recent stats of one stubspace.
     *
     * @param int $id  the stubspace ID.
     * @return void
     */
    function load_current($id)
    {
        $qs =  "SELECT project_id, stubspace_id, stats_date, ";
        $qs .= "       stubs_done, stubs_verified, stub_delta, ";
        $qs .= "       delta_3day_average, delta_7day_average, ";
        $qs .= "       delta_14day_average, delta_30day_average ";
        $qs .= "  FROM ogr_stubspace_stats ";
        $qs .= " WHERE project_id = $1 AND stubspace_id = $2 ";
        $qs .= " ORDER BY stats_date DESC LIMIT 1; ";

        $this->_state = $this->_db->query_bound_first_as($qs, array(
								$this->_project->get_id(),
								$id
							    ), OGRStubspaceStatsRow::class) ?: new OGRStubspaceStatsRow();
    }

    /**
     * Returns the most recent stats rows for a stubspace, newest first.
     *
     * Not tied to this object's state: pass the database and project explicitly.
     *
     * @param DB $dbPtr  the database to read from.
     * @param Project $prjPtr  the project the stubspace belongs to.
     * @param int $stubspace_id  the stubspace ID.
     * @param int $lastX  the maximum number of days to return.
     * @return OGRStubspaceStats[]
     */
    function &get_stats_history($dbPtr, $prjPtr, $stubspace_id, $lastX)
    {
        $qs =  "SELECT project_id, stubspace_id, stats_date, ";
        $qs .= "       stubs_done, stubs_verified, stub_delta, ";
        $qs .= "       delta_3day_average, delta_7day_average, ";
        $qs .= "       delta_14day_average, delta_30day_average ";
        $qs .= "  FROM ogr_stubspace_stats ";
        $qs .= " WHERE project_id = $1 AND stubspace_id = $2 ";
        $qs .= " ORDER BY stats_date DESC LIMIT $3";

        $queryData = $dbPtr->query_bound($qs, array(
						$prjPtr->get_id(),
						$stubspace_id,
						$lastX
					));
        $results =& $dbPtr->fetch_paged_result($queryData);
        $cnt = count($results);
        $retVal = array();
        for($i = 0; $i < $cnt; $i++)
        {
            $tmp = new OGRStubspaceStats($dbPtr, $prjPtr);
            $tmp->explode($results[$i]);
            $retVal[] = $tmp;
            unset($tmp);
        }

        return $retVal;
    }


    /**
     * Fills this object from a database row you already have, avoiding another query.
     *
     * @param \stdClass $stats  an ogr_stubspace_stats row.
     * @return void
     */
    function explode(stdClass $stats): void
    {
      $this->_state = OGRStubspaceStatsRow::fromObject($stats);
    }
}
