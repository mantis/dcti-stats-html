<?php
/**
 * This class represents a project
 *
 * This class represents a project in the stats system.
 * Although PHP supports it, member variables should _not_
 * be accessed directly, please adhere to the published
 * public interface, as private methods and signatures
 * can change at any time.
 *
 * @access public
 */
class Project {
    /** @var DB database connection */
    var $_db;
    /** @var int the project ID (read only) */
    var $_id;
    /** @var object|null row from projects, or null for the "no project" (id 0) object */
    var $_state;
    /** @var string */
    var $_name;
    /** @var string */
    var $_type;
    /** @var float */
    var $_totalunits;
    /** @var float */
    var $_scale;
    /** @var string */
    var $_scaled_unit_name;
    /** @var string */
    var $_unscaled_unit_name;
    /** @var ProjectStats|null loaded on demand by get_current_stats() */
    var $_stats;

    /** @return int */
    function get_id()
    {
      return $this->_id;
    }
    /** @return string */
    function get_name()
    {
      return $this->_state->name;
    }

    /** @return float */
    function get_total_units()
    {
        return $this -> _totalunits;
    }
    /** @return string|int */
    function get_prize()
    {
        return $this -> _state -> prize ?? 0; // no state for the "no project" (id 0) object used by team pages
    }

    /** @return string */
    function get_scaled_unit_name()
    {
        return $this -> _scaled_unit_name;
    }

    /** @return string */
    function get_unscaled_unit_name()
    {
        return $this -> _unscaled_unit_name;
    }

    /** @return float */
    function get_scale()
    {
        return $this -> _scale;
    }

    /** @return string */
    function get_type()
    {
        return $this -> _type;
    }

    /**
     * Instantiates a new project object, and loads it with the specified project's information.
     *
     * @access public
     * @return void
     * @param DB $dbPtr  the database connection to use.
     * @param int $id  the ID of the project to load.
     */
    function __construct($dbPtr, $id)
    {
        $this -> _db = $dbPtr;
        $this -> _id = $id;
        if($id > 0)
            $this -> load($id);
    }

    /**
     * Loads the requested participant object using the current database connection
     *
     * @access public
     * @return bool true if the project was found.
     * @param int $id  the ID of the project to load.
     */
    function load($id)
    {
        $qs = "SELECT * FROM projects WHERE project_id = " . $this->_db->prepare_int($id);
        $prj_info = $this -> _db -> query_first($qs);
        if($prj_info == FALSE)
            return false;

        $this -> _name = $prj_info -> name;
        $this -> _type = $prj_info -> project_type;
        $this -> _totalunits = (float)$prj_info -> work_unit_qty;
        $this -> _scale = (float)$prj_info -> work_unit_disp_multiplier / $prj_info -> work_unit_disp_divisor;
        $this -> _scaled_unit_name = $prj_info -> scaled_work_unit_name;
        $this -> _unscaled_unit_name = $prj_info -> unscaled_work_unit_name;
        $this -> _state = $prj_info ;
        return true;
    }

    /** @return ProjectStats */
    function get_current_stats()
    {
        if($this -> _stats == null) {
            $this -> _stats = new ProjectStats($this -> _db, $this -> _id);
        }
        return $this -> _stats;
    }
}

?>
