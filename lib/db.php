<?php
/**
 * Handles the DB abstraction layer for pgsql
 *
 * @version 1.0
 */
class DB {
    /**
     * Database name to connect to.
     *
     * @var string
     */
    var $_conn_string;

    /** @var \PgSql\Connection|int 0 until connected */
    var $_link_id = 0;
    /** @var \PgSql\Result|int result of the last query, 0 before any */
    var $_query_id = 0;

    /** @var bool */
    var $_connected = false;
    /** @var list<array{string, bool, float, int}> each query run: sql, ok, seconds, rows affected */
    var $_queries_array = array();

    /**
     * Constructor
     *
     * @param string $conn_string  the pgsql connection string.
     */
    function __construct($conn_string)
    {
        $this -> _conn_string = $conn_string;
        $this -> _connect();
    }

    /**
     * Connect to the database
     *
     * @return void
     * @access private
     */
    function _connect()
      {
        if(0 == $this -> _link_id) {
          $this -> _link_id = @pg_pconnect($this -> _conn_string);
          if($this -> _link_id == false || pg_connection_status($this -> _link_id) == PGSQL_CONNECTION_BAD) {
            $this -> _error();
            throw new Exception("Connection to Database Failed");
          }
          $this->_connected = true;
          pg_query($this -> _link_id, 'SET STATEMENT_TIMEOUT=30000');
        }
      }
    
    /**
     * Return last error message.
     *
     * @return string|false the last message reported by the server, or false if not connected
     * @access public
     */
    function get_last_error()
      {
        if ($this -> _link_id) {
          return pg_last_error($this -> _link_id);
        }
        return false;
      }
    
    /**
     * Error hook (currently does nothing).
     *
     * @param string|null $p_query  the failed query, if any.
     * @return void
     */
    function _error( $p_query=null )
      {
        if ( null !== $p_query ) {
          //error_parameters( $this-> get_last_error(), $p_query );
        } else {
          //error_parameters( $this -> get_last_error() );
        }
      }

    /**
     * Get Queries
     * Returns array of queries that have been run
     *
     * @return list<array{string, bool, float, int}> query array
     * @access public
     */
    function get_queries() {
        return $this->_queries_array;
    }

    /**
     * Run Query
     *
     * @param string $p_query Query string to execute
     * @return \PgSql\Result|false the result; a failure raises E_USER_ERROR first
     * @access public
     */
    function query($p_query)
      {
        $t0 = microtime(true);
        $this -> _query_id = @pg_query ($this -> _link_id, $p_query);
        if(!$this -> _query_id) {
          $this -> _error ($p_query);
          array_push ( $this->_queries_array, array($p_query,false,microtime(true)-$t0,0) );
          trigger_error("DB Query Failed",E_USER_ERROR);
        }
        array_push ( $this->_queries_array, array($p_query,true,microtime(true)-$t0,pg_affected_rows($this->_query_id)) );
        return $this -> _query_id;
      }
    
    /**
     * Run Bound Query
     *
     * @param string $p_query Query string to execute
     * @param list<mixed> $arr_parms Query Parameters
     * @return \PgSql\Result|false the result; a failure raises E_USER_ERROR first
     * @access public
     */
    function query_bound($p_query, $arr_parms)
      {
        $t0 = microtime(true);
        // Check to see if query binding is implemented by extension, otherwise
        // emulate it
        if(in_array('pg_query_params', get_extension_funcs('pgsql')))
          {
            $this -> _query_id = @pg_query_params($this -> _link_id, $p_query, $arr_parms);
          }
        else
          {
            $lastoffset = 0;
            while (preg_match('/\$(\d+)/', $p_query, $matches, PREG_OFFSET_CAPTURE, $lastoffset)) {
              $i = (int)$matches[1][0];
              if ($i >= 1 && $i <= count($arr_parms)) {
                if (is_null($arr_parms[$i-1]))
                  $replace = 'NULL';
                else if(is_string($arr_parms[$i-1]))
                  $replace = "'" . pg_escape_string($arr_parms[$i-1]) . "'";
                else if(is_integer($arr_parms[$i-1]) || is_float($arr_parms[$i-1]))
                  $replace = (float)$arr_parms[$i-1];
                else {
                  echo("Invalid argument type passed to query_bound(): $i");
                  exit(1);
                }
                $p_query = substr($p_query, 0, $matches[1][1]-1) . $replace . substr($p_query, $matches[1][1] + strlen($matches[1][0]));
                $lastoffset = $matches[1][1] + strlen($replace);
              } else {
                $lastoffset = $matches[1][1] + strlen($matches[1][0]);
              }
            }
            $this -> _query_id = @pg_query($this -> _link_id, $p_query);
          }
        if(!$this -> _query_id) {
          array_push ( $this->_queries_array, array($p_query,false,microtime(true)-$t0,0) );
          $this -> _error ($p_query);
          trigger_error("DB Query Failed",E_USER_ERROR);
        }
        array_push ( $this->_queries_array, array($p_query,true,microtime(true)-$t0,pg_affected_rows($this->_query_id)) );
        return $this -> _query_id;
      }
    


    /**
     * Fetch result as an array
     *
     * @param \PgSql\Result|int|null $query_id  the result to read, or -1 / null for the last query.
     * @return array<int|string, mixed>|false false when there are no more rows.
     */
    function fetch_array($query_id = null)
      {
        if($query_id != -1)
          $this -> _query_id = $query_id;
        
        return pg_fetch_array($this -> _query_id);
      }
    
    /**
     * Fetch result as an object
     *
     * @param \PgSql\Result|int $query_id  the result to read, or -1 for the last query.
     * @return object|false false when there are no more rows.
     */
    function fetch_object($query_id = -1)
      {
        // retrieve row
        if($query_id != -1)
          $this -> _query_id = $query_id;
        
        return pg_fetch_object($this -> _query_id);
      }
    
    /**
     * fetch_paged_result
     *
     * @param \PgSql\Result|int $query_id  the result to read.
     * @param int $start  1-based first row to return, or -1 for the start.
     * @param int $limit  most rows to return, or -1 for all.
     * @return object[]
     */
    function &fetch_paged_result($query_id, $start = -1, $limit = -1)
      {
        if($start > 1)
          {
            $this->data_seek($start-1, $query_id);
          }
        $ctr = 0;
        $result = array();
        while($tmp = $this->fetch_object($query_id))
          {
            $result[] = $tmp;
            $ctr++;
            if($limit != -1 && $ctr >= $limit) break;
          }
        return $result;
      }
    
    /**
     * free result and releases the memory belonging to a previous
     * query (although PHP should do this automagically)
     *
     * @param \PgSql\Result|int $query_id  the result to free, or -1 for the last query.
     * @return bool
     */
    function free_result($query_id = -1)
      {
        // retrieve row
        if($query_id != -1) {
          $this -> _query_id = $query_id;
        }
        return @pg_free_result($this -> _query_id);
      }

    /**
     * Executes a query and returns an object.
     * Useful if you are expecting a single row to be returned so you
     * don't have to loop
     *
     * @param string $query_string  the SQL to run.
     * @return object|false the first row, or false if there is none.
     */
    function query_first($query_string)
      {
        // does a query and returns first row
        $query_id = $this -> query($query_string);
        $returnobj = $this -> fetch_object($query_id);
        $this -> free_result($query_id);
        return $returnobj;
      }


    /**
     * Executes a query and returns an object.
     * Useful if you are expecting a single row to be returned so you
     * don't have to loop
     *
     * @param string $query_string  the SQL to run, with $1, $2... placeholders.
     * @param list<mixed> $arr_parms  the placeholder values.
     * @return object|false the first row, or false if there is none.
     */
    function query_bound_first($query_string, $arr_parms)
      {
        // does a query and returns first row
        $query_id = $this -> query_bound($query_string, $arr_parms);
        $returnobj = $this -> fetch_object($query_id);
        $this -> free_result($query_id);
        return $returnobj;
      }

    /**
     * If you want to move around (generally don't use).
     *
     * @param int $pos  the row to move to.
     * @param \PgSql\Result|int $query_id  the result, or -1 for the last query.
     * @return bool
     */
    function data_seek($pos = 1, $query_id = -1)
      {
        // goes to row $pos
        if($query_id != -1) {
          $this -> _query_id = $query_id;
        }
        return pg_result_seek ($this -> _query_id, $pos);
      }

    
    /**
     * if you want the num rows returned
     *
     * @param \PgSql\Result|int $query_id  the result, or -1 for the last query.
     * @return int
     */
    function num_rows($query_id = -1)
      {
        // returns number of rows in query
        if($query_id != -1) {
          $this -> _query_id = $query_id;
        }
        return pg_num_rows($this -> _query_id);
      }

    /**
     * close the database connection.
     *
     * @return bool
     */
    function close()
      {
        return pg_close($this -> _link_id);
      }


    /**
     * @param int $integer
     * @return int
     */
    function prepare_int($integer)
    {
        return $integer;
    }

    /**
     * @param string $string
     * @return string
     */
    function prepare_string($string)
    {
        return $string;
    }

}

?>
