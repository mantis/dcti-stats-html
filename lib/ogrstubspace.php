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
