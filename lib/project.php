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
    /** @var ProjectRow|null row from projects, or null for the "no project" (id 0) object */
    var $_state;
    /** @var string */
    var $_name = '';
    /** @var string */
    var $_type = '';
    /** @var float */
    var $_totalunits = 0.0;
    /** @var float */
    var $_scale = 0.0;
    /** @var string */
    var $_scaled_unit_name = '';
    /** @var string */
    var $_unscaled_unit_name = '';
    /** @var ProjectStats|null loaded on demand by get_current_stats() */
    var $_stats;

    /** @return int */
    function get_id(): int
    {
      return $this->_id;
    }
    /** @return string */
    function get_name()
    {
      return $this->_name;
    }

    /** @return float */
    function get_total_units()
    {
        return $this -> _totalunits;
    }
    /** @return string|int */
    function get_prize()
    {
        return $this -> _state->prize ?? 0; // no state for the "no project" (id 0) object used by team pages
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
    function get_scale(): float
    {
        return $this -> _scale;
    }

    /** @return string */
    function get_type(): string
    {
        return $this -> _type;
    }

    /**
     * Instantiates a new project object, and loads it with the specified project's information.
     *
     * @access public
     * @param DB $dbPtr  the database connection to use.
     * @param int $id  the ID of the project to load.
     *@return void
     */
    function __construct(DB $dbPtr, int $id)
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
     * @param int $id  the ID of the project to load.
     *@return bool true if the project was found.
     */
    function load(int $id): bool
    {
        $qs = "SELECT * FROM projects WHERE project_id = " . $this->_db->prepare_int($id);
        $prj_info = $this -> _db -> query_first_as($qs, ProjectRow::class);
        if($prj_info === false)
            return false;

        $this -> _name = $prj_info -> name;
        $this -> _type = $prj_info -> project_type;
        $this -> _totalunits = (float)$prj_info -> work_unit_qty;
        $this -> _scale = (float)$prj_info -> work_unit_disp_multiplier / (float)$prj_info -> work_unit_disp_divisor;
        $this -> _scaled_unit_name = $prj_info -> scaled_work_unit_name;
        $this -> _unscaled_unit_name = $prj_info -> unscaled_work_unit_name;
        $this -> _state = $prj_info ;
        return true;
    }

    /** @return ProjectStats */
    function get_current_stats(): ProjectStats
    {
        if($this -> _stats == null) {
            $this -> _stats = new ProjectStats($this -> _db, $this -> _id);
        }
        return $this -> _stats;
    }
}

