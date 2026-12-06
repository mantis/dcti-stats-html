<?php
// ==========================================
// This file contains the classes which
// represent ogr project stats in the
// system.  It abstracts the concept of ogr
// stubspaces and their stats into objects.
// ==========================================
/**
 * An OGR stubspace: one named slice of an OGR project's search space.
 *
 * Member variables should not be accessed directly; use the public
 * methods, as internals can change at any time.
 */
class OGRStubspace
{
    /** @var DBClass database connection */
    var $_db;
    /** @var ProjectClass the current project */
    var $_project;
    /** @var object|null row from ogr_stubspace (project_id, stubspace_id, name, total_stubs) */
    var $_state;
    /** @var OGRStubspaceStats|null cached current stats, loaded on demand */
    var $_stats;

    /**
     * Creates a stubspace object, loading it from the database if $id is positive.
     *
     * @param DBClass $dbPtr  the database connection to use.
     * @param ProjectClass $prjPtr  the current project.
     * @param int $id  the ID of the stubspace to load; omit to create an empty object (see explode()).
     */
    function __construct($dbPtr, $prjPtr, $id = -1)
    {
        $this -> _db = $dbPtr;
        $this -> _project = $prjPtr;

        $id = (int)$id;
        if($id > 0)
        {
			$this -> load($id);
		}
    }
     
    /**
     * @return int the project ID.
     */
    function get_project_id()
    {
        return $this -> _state -> project_id;
    }

    /**
     * @return int the stubspace ID.
     */
    function get_stubspace_id()
    {
        return $this -> _state -> stubspace_id;
    }
   
    /**
     * @return string the stubspace name.
     */
    function get_name()
    {
        return $this -> _state -> name;
    }

    /**
     * @return int|string the total number of stubs in this stubspace (as returned by the database).
     */
    function get_total_stubs()
    {
        return $this -> _state -> total_stubs;
    }

    /**
     * Loads the given stubspace of the current project from the database into this object.
     *
     * @param int $id  the ID of the stubspace to load.
     * @return void
     */
    function load($id)
    {
        $qs = 'SELECT project_id, stubspace_id, name, total_stubs FROM ogr_stubspace WHERE project_id = $1 AND stubspace_id = $2';
        $this -> _state = $this -> _db -> query_bound_first ($qs, array( $this->_project->get_id(), $id ));
    }       
    
    /**
     * Returns the latest stats for this stubspace.
     *
     * Loaded on demand: queried on first call, then cached.
     *
     * @return OGRStubspaceStats
     */
    function &get_current_stats()
    {
        if($this->_stats == null)
        {
            $this->_stats = new OGRStubspaceStats($this->_db, $this->_project, $this->get_stubspace_id());
        }
        return $this->_stats;
    }
    
    /**
     * Returns every stubspace of a project, ordered by stubspace ID.
     *
     * Static: always pass both arguments. The null defaults fall back to
     * $this, which does not exist in a static call.
     *
     * @param ProjectClass $prjPtr  the project to list stubspaces for.
     * @param DBClass $dbPtr  the database to read from.
     * @return OGRStubspace[] empty if the query fails.
     */
    public static function &get_stubspace_list($prjPtr = null, $dbPtr = null)
    {
      if($prjPtr == null)
      {
        $prjPtr = $this->_project;
      }
      if($dbPtr == null)
      {
        $dbPtr = $this->_db;
      }
      
      $qs = "SELECT project_id, stubspace_id, name, total_stubs FROM ogr_stubspace WHERE project_id = $1 ORDER BY stubspace_id ASC";
      $result = array();
      
      $query = $dbPtr->query_bound($qs, array( $prjPtr->get_id() ));
      if(!$query)
      {
        return $result;
      }
      
      $dbResults =& $dbPtr->fetch_paged_result($query);
      $dbCount = count($dbResults);
      for($i = 0; $i < $dbCount; $i++)
      {
        $newResult = new OGRStubspace($dbPtr, $prjPtr);
        $newResult->explode($dbResults[$i]);
        $result[] = $newResult;
        unset($newResult);
      }
      return $result;
    }

    /**
     * Fills this object from a database row you already have, avoiding another query.
     *
     * @param object $obj  an ogr_stubspace row (project_id, stubspace_id, name, total_stubs).
     * @param OGRStubspaceStats|null $stats  optional pre-loaded current stats.
     * @return void
     */
    function explode($obj, $stats = null)
    {
        $this->_state =& $obj;
        $this->_stats =& $stats;
    }
}

/**
 * Stats for one OGR stubspace on one date.
 *
 * Member variables should not be accessed directly; use the public
 * methods, as internals can change at any time.
 */
class OGRStubspaceStats {
    /** @var DBClass database connection */
    var $_db;
    /** @var ProjectClass the current project */
    var $_project;
    /** @var int|null unused */
    var $_stubspace_id;
    /** @var object|null row from ogr_stubspace_stats */
    var $_state;

    /** @return int the project ID. */
    function get_project_id()
    {
      return $this->_state->project_id;
    }

    /** @return int the stubspace ID. */
    function get_stubspace_id()
    {
      return $this->_state->stubspace_id;
    }

    /** @return string the date these stats are for. */
    function get_stats_date()
    {
      return $this->_state->stats_date;
    }

    /** @return int stubs completed. */
    function get_stubs_done()
    {
      return $this->_state->stubs_done;
    }

    /** @return int stubs verified. */
    function get_stubs_verified()
    {
      return $this->_state->stubs_verified;
    }

    /** @return int change in stubs done since the previous day. */
    function get_stub_delta()
    {
      return $this->_state->stub_delta;
    }

    /** @return float average daily delta over 3 days. */
    function get_3day_avg_delta()
    {
      return $this->_state->delta_3day_average;
    }

    /** @return float average daily delta over 7 days. */
    function get_7day_avg_delta()
    {
      return $this->_state->delta_7day_average;
    }

    /** @return float average daily delta over 14 days. */
    function get_14day_avg_delta()
    {
      return $this->_state->delta_14day_average;
    }

    /** @return float average daily delta over 30 days. */
    function get_30day_avg_delta()
    {
      return $this->_state->delta_30day_average;
    }

    /**
     * Creates a stats object, loading it if $id is positive.
     *
     * @param DBClass $dbPtr  the database connection to use.
     * @param ProjectClass $prjPtr  the current project.
     * @param int $id  stubspace ID to load; omit to create an empty object (see explode()).
     * @param int $date  stats date to load; if not positive, the latest stats are loaded.
     */
    function __construct($dbPtr, $prjPtr, $id = -1, $date = -1)
    {
        $this->_db =& $dbPtr;
        $this->_project =& $prjPtr;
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

        $this->_state = $this->_db->query_bound_first($qs, array(
								$this->_project->get_id(),
								$id,
								$date
							    ));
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

        $this->_state = $this->_db->query_bound_first($qs, array(
								$this->_project->get_id(),
								$id
							    ));
    }

    /**
     * Returns the most recent stats rows for a stubspace, newest first.
     *
     * Not tied to this object's state: pass the database and project explicitly.
     *
     * @param DBClass $dbPtr  the database to read from.
     * @param ProjectClass $prjPtr  the project the stubspace belongs to.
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
     * @param object $stats  an ogr_stubspace_stats row.
     * @return void
     */
    function explode($stats)
    {
      $this->_state =& $stats;
    }
}

?>
