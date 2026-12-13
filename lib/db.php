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

    /** @var \PgSql\Connection|null null until connected */
    var $_link_id = null;
    /** @var \PgSql\Result|null result of the last query, null before any */
    var $_query_id = null;

    /** @var bool */
    var $_connected = false;
    /** @var list<array{string, bool, float, int}> each query run: sql, ok, seconds, rows affected */
    var $_queries_array = array();

    /**
     * Constructor
     *
     * @param string $conn_string the pgsql connection string.
     * @throws Exception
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
     * @throws Exception
     * @access private
     */
    function _connect()
      {
        if($this -> _link_id === null) {
          $link = @pg_pconnect($this -> _conn_string);
          if($link === false || pg_connection_status($link) == PGSQL_CONNECTION_BAD) {
            throw new Exception("Connection to Database Failed");
          }
          $this -> _link_id = $link;
          $this->_connected = true;
          pg_query($link, 'SET STATEMENT_TIMEOUT=30000');
        }
      }

    /**
     * The open connection (it is opened by the constructor, which throws if it cannot).
     *
     * @return \PgSql\Connection
     * @throws Exception
     */
    function _link()
      {
        if($this -> _link_id === null) {
          throw new Exception("Not connected to Database");
        }
        return $this -> _link_id;
      }

    /**
     * Makes $query_id the current result (if one is given) and returns it.
     *
     * @param \PgSql\Result|null $query_id a result
     * @return \PgSql\Result
     * @throws Exception
     */
    function _result($query_id = null)
      {
        if($query_id instanceof \PgSql\Result) {
          $this -> _query_id = $query_id;
        }
        if($this -> _query_id === null) {
          throw new Exception("Invalid Query ID");
        }
        return $this -> _query_id;
      }

    /**
     * Return last error message.
     *
     * @return string|false the last message reported by the server, or false if not connected
     * @access public
     */
    function get_last_error()
      {
        if ($this -> _link_id !== null) {
          return pg_last_error($this -> _link_id);
        }
        return false;
      }

    /**
     * Get Queries
     * Returns array of queries that have been run
     *
     * @return list<array{string, bool, float, int}> query array
     * @access public
     */
    function get_queries(): array
    {
        return $this->_queries_array;
    }

    /**
     * Run Query
     *
     * @param string $p_query Query string to execute
     * @return \PgSql\Result the result; a failure raises E_USER_ERROR, which halts
     * @throws Exception
     * @access public
     */
    function query($p_query)
      {
        $t0 = microtime(true);
        $result = @pg_query ($this -> _link(), $p_query);
        if($result === false) {
          array_push ( $this->_queries_array, array($p_query,false,microtime(true)-$t0,0) );
          trigger_error("DB Query Failed",E_USER_ERROR);
        }
        $this -> _query_id = $result;
        array_push ( $this->_queries_array, array($p_query,true,microtime(true)-$t0,pg_affected_rows($result)) );
        return $result;
      }

    /**
     * Run Bound Query
     *
     * @param string $p_query Query string to execute
     * @param list<mixed> $arr_parms Query Parameters
     * @return \PgSql\Result the result; a failure raises E_USER_ERROR, which halts
     * @throws Exception
     * @access public
     */
    function query_bound(string $p_query, array $arr_parms): \PgSql\Result
    {
        $t0 = microtime(true);
        $result = @pg_query_params($this -> _link(), $p_query, $arr_parms);
        if($result === false) {
          array_push ( $this->_queries_array, array($p_query,false,microtime(true)-$t0,0) );
          trigger_error("DB Query Failed",E_USER_ERROR);
        }
        $this -> _query_id = $result;
        array_push ( $this->_queries_array, array($p_query,true,microtime(true)-$t0,pg_affected_rows($result)) );
        return $result;
      }

    /**
     * Fetch result as an array
     *
     * @param null $query_id the result to read, or -1 / null for the last query.
     * @return array<int|string, mixed>|false false when there are no more rows.
     * @throws Exception
     */
    function fetch_array($query_id = null)
      {
        return pg_fetch_array($this -> _result($query_id));
      }

    /**
     * Fetch result as an object
     *
     * @param int $query_id the result to read, or -1 / null for the last query.
     * @return stdClass|false false when there are no more rows.
     * @throws Exception
     */
    function fetch_object($query_id = -1)
      {
        $row = pg_fetch_assoc($this -> _result($query_id));
        return $row === false ? false : (object)$row;
      }

    /**
     * fetch_paged_result
     *
     * @param \PgSql\Result|int|null $query_id  the result to read.
     * @param int $start  1-based first row to return, or -1 for the start.
     * @param int $limit  most rows to return, or -1 for all.
     * @return \stdClass[]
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
     * @param int $query_id the result to free, or -1 / null for the last query.
     * @return bool
     * @throws Exception
     */
    function free_result($query_id = -1)
      {
        return @pg_free_result($this -> _result($query_id));
      }

    /**
     * Executes a query and returns an object.
     * Useful if you are expecting a single row to be returned so you
     * don't have to loop
     *
     * @param string $query_string  the SQL to run.
     * @return \stdClass|false the first row, or false if there is none.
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
     * Runs a query and returns the first column of its first row (a count, a sum, ...).
     *
     * @param string $query_string  the SQL to run.
     * @return string|null the value as Postgres sends it, or null for SQL NULL or no row.
     */
    function query_value($query_string)
      {
        $query_id = $this -> query($query_string);
        $value = pg_fetch_result($query_id, 0, 0);
        $this -> free_result($query_id);
        return $value === false ? null : $value;
      }

    /**
     * Like query_value(), for a query with $1, $2... placeholders.
     *
     * @param string $query_string  the SQL to run.
     * @param list<mixed> $arr_parms  the placeholder values.
     * @return string|null the first column of the first row, or null for SQL NULL or no row.
     */
    function query_bound_value($query_string, $arr_parms)
      {
        $query_id = $this -> query_bound($query_string, $arr_parms);
        $value = pg_fetch_result($query_id, 0, 0);
        $this -> free_result($query_id);
        return $value === false ? null : $value;
      }

    /**
     * Runs a query and returns its first row as an instance of $class (typed properties, one per column).
     * Postgres sends strings; PHP coerces them to the property types. A NULL in a non-nullable property throws.
     *
     * @template T of object
     * @param string $query_string  the SQL to run.
     * @param class-string<T> $class  the row class, eg. ProjectRow::class.
     * @return T|false the first row, or false if there is none.
     */
    function query_first_as($query_string, $class)
      {
        $query_id = $this -> query($query_string);
        $row = pg_fetch_object($query_id, null, $class);
        $this -> free_result($query_id);
        return $row instanceof $class ? $row : false;
      }

    /**
     * Like query_first_as(), for a query with $1, $2... placeholders.
     *
     * @template T of object
     * @param string $query_string  the SQL to run.
     * @param list<mixed> $arr_parms  the placeholder values.
     * @param class-string<T> $class  the row class.
     * @return T|false the first row, or false if there is none.
     */
    function query_bound_first_as($query_string, $arr_parms, $class)
      {
        $query_id = $this -> query_bound($query_string, $arr_parms);
        $row = pg_fetch_object($query_id, null, $class);
        $this -> free_result($query_id);
        return $row instanceof $class ? $row : false;
      }

    /**
     * Executes a query and returns an object.
     * Useful if you are expecting a single row to be returned so you
     * don't have to loop
     *
     * @param string $query_string  the SQL to run, with $1, $2... placeholders.
     * @param list<mixed> $arr_parms  the placeholder values.
     * @return \stdClass|false the first row, or false if there is none.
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
     * @param int $pos the row to move to.
     * @param int $query_id the result, or -1 / null for the last query.
     * @return bool
     * @throws Exception
     */
    function data_seek($pos = 1, $query_id = -1)
      {
        // goes to row $pos
        return pg_result_seek ($this -> _result($query_id), $pos);
      }


    /**
     * if you want the num rows returned
     *
     * @param int $query_id the result, or -1 / null for the last query.
     * @return int
     * @throws Exception
     */
    function num_rows($query_id = -1): int
    {
        // returns number of rows in query
        return pg_num_rows($this -> _result($query_id));
      }

    /**
     * close the database connection.
     *
     * @return bool
     * @throws Exception
     */
    function close(): bool
    {
        return pg_close($this -> _link());
      }


    /**
     * @param int $integer
     * @return int
     */
    function prepare_int($integer): int
    {
        return $integer;
    }

    /**
     * @param string $string
     * @return string
     */
    function prepare_string($string): string
    {
        return $string;
    }

}
