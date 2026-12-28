<?php

use PgSql\Connection;
use PgSql\Result;

/**
 * Handles the DB abstraction layer for pgsql
 *
 * @version 1.0
 */
class DB
{
    /**
     * Database name to connect to.
     *
     * @var string
     */
    var string $_conn_string;

    /** @var Connection|null null until connected */
    var ?Connection $_link_id = null;
    /** @var Result|null result of the last query, null before any */
    var ?Result $_query_id = null;

    /** @var bool */
    var bool $_connected = false;
    /** @var list<array{string, bool, float, int}> each query run: sql, ok, seconds, rows affected */
    var array $_queries_array = array();

    /**
     * Constructor
     *
     * @param string $conn_string the pgsql connection string.
     * @throws Exception
     */
    function __construct(string $conn_string)
    {
        $this->_conn_string = $conn_string;
        $this->_connect();
    }

    /**
     * Connect to the database
     *
     * @return void
     * @throws Exception
     * @access private
     */
    function _connect(): void
    {
        if ($this->_link_id === null) {
            $link = @pg_pconnect($this->_conn_string);
            if ($link === false || pg_connection_status($link) == PGSQL_CONNECTION_BAD) {
                throw new Exception("Connection to Database Failed");
            }
            $this->_link_id = $link;
            $this->_connected = true;
            pg_query($link, 'SET STATEMENT_TIMEOUT=30000');
        }
    }

    /**
     * The open connection (it is opened by the constructor, which throws if it cannot).
     *
     * @return Connection
     * @throws Exception
     */
    function _link(): Connection
    {
        if ($this->_link_id === null) {
            throw new Exception("Not connected to Database");
        }
        return $this->_link_id;
    }

    /**
     * Makes $query_id the current result (if one is given) and returns it.
     *
     * @param Result $query_id a result
     * @return Result
     * @throws Exception
     */
    function _result(Result $query_id)
    {
        $this->_query_id = $query_id;
        return $this->_query_id;
    }

    /**
     * Return last error message.
     *
     * @return string|false the last message reported by the server, or false if not connected
     * @access public
     */
    function get_last_error(): false|string
    {
        if ($this->_link_id !== null) {
            return pg_last_error($this->_link_id);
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
     * @return Result the result; a failure raises E_USER_ERROR, which halts
     * @throws Exception
     * @access public
     */
    function query(string $p_query): Result
    {
        $t0 = microtime(true);
        $result = @pg_query($this->_link(), $p_query);
        if ($result === false) {
            $this->_queries_array[] = array($p_query, false, microtime(true) - $t0, 0);
            throw new Exception("DB Query Failed");
        }
        $this->_query_id = $result;
        $this->_queries_array[] = array($p_query, true, microtime(true) - $t0, pg_affected_rows($result));
        return $result;
    }

    /**
     * Run Bound Query
     *
     * @param string $p_query Query string to execute
     * @param list<mixed> $arr_parms Query Parameters
     * @return Result the result; a failure raises E_USER_ERROR, which halts
     * @throws Exception
     * @access public
     */
    function query_bound(string $p_query, array $arr_parms): Result
    {
        $t0 = microtime(true);
        $result = @pg_query_params($this->_link(), $p_query, $arr_parms);
        if ($result === false) {
            $this->_queries_array[] = array($p_query, false, microtime(true) - $t0, 0);
            throw new Exception("DB Query Failed");
        }
        $this->_query_id = $result;
        $this->_queries_array[] = array($p_query, true, microtime(true) - $t0, pg_affected_rows($result));
        return $result;
    }

    /**
     * Fetch result as an array
     *
     * @param Result $result the result to read
     * @return array<int|string, mixed>|false false when there are no more rows.
     * @throws Exception
     */
    function fetch_array(Result $result): array|false
    {
        return pg_fetch_array($result);
    }

    /**
     * Fetch result as an object
     *
     * @param Result $result
     * @template T of object = stdClass
     * @param class-string<T> $class
     * @return T|false false when there are no more rows.
     * @throws Exception
     */
    function fetch_object(Result $result, string $class = stdClass::class): object|false
    {
        $row = pg_fetch_object($result, null, $class);
        return $row instanceof $class ? $row : false;
    }

    /**
     * fetch_paged_result
     *
     * @param Result $query_id the result to read.
     * @param int $start 1-based first row to return, or -1 for the start.
     * @param int $limit most rows to return, or -1 for all.
     * @return stdClass[]
     * @throws Exception
     */
    function &fetch_paged_result(Result $query_id, int $start = -1, int $limit = -1): array
    {
        if ($start > 1) {
            $this->data_seek($query_id, $start - 1);
        }
        $ctr = 0;
        $result = array();
        while ($tmp = $this->fetch_object($query_id)) {
            $result[] = $tmp;
            $ctr++;
            if ($limit != -1 && $ctr >= $limit) break;
        }
        return $result;
    }

    /**
     * free result and releases the memory belonging to a previous
     * query (although PHP should do this automagically)
     *
     * @param Result $result the result to free, or -1 / null for the last query.
     * @return bool
     * @throws Exception
     */
    function free_result(Result $result): bool
    {
        return @pg_free_result($result);
    }

    /**
     * Executes a query and returns an object.
     * Useful if you are expecting a single row to be returned so you
     * don't have to loop
     *
     * @param string $query_string the SQL to run.
     * @return stdClass|false the first row, or false if there is none.
     * @throws Exception
     */
    function query_first(string $query_string)
    {
        // does a query and returns first row
        $query_id = $this->query($query_string);
        $returnobj = $this->fetch_object($query_id);
        $this->free_result($query_id);
        return $returnobj;
    }


    /**
     * Runs a query and returns the first column of its first row (a count, a sum, ...).
     *
     * @param string $query_string the SQL to run.
     * @return string|null the value as Postgres sends it, or null for SQL NULL or no row.
     * @throws Exception
     */
    function query_value(string $query_string): ?string
    {
        $query_id = $this->query($query_string);
        $value = pg_num_rows($query_id) > 0 ? pg_fetch_result($query_id, 0, 0) : false;
        $this->free_result($query_id);
        return $value === false ? null : $value;
    }

    /**
     * Like query_value(), for a query with $1, $2... placeholders.
     *
     * @param string $query_string the SQL to run.
     * @param list<mixed> $arr_parms the placeholder values.
     * @return string|null the first column of the first row, or null for SQL NULL or no row.
     * @throws Exception
     */
    function query_bound_value(string $query_string, array $arr_parms): ?string
    {
        $query_id = $this->query_bound($query_string, $arr_parms);
        $value = pg_num_rows($query_id) > 0 ? pg_fetch_result($query_id, 0, 0) : false;
        $this->free_result($query_id);
        return $value === false ? null : $value;
    }

    /**
     * Runs a query and returns its first row as an instance of $class (typed properties, one per column).
     * Postgres sends strings; PHP coerces them to the property types. A NULL in a non-nullable property throws.
     *
     * @template T of object
     * @param string $query_string the SQL to run.
     * @param class-string<T> $class the row class, eg. Project::class.
     * @return T|false the first row, or false if there is none.
     * @throws Exception
     */
    function query_first_as(string $query_string, string $class)
    {
        $query_id = $this->query($query_string);
        $row = pg_fetch_object($query_id, null, $class);
        $this->free_result($query_id);
        return $row instanceof $class ? $row : false;
    }

    /**
     * Like query_first_as(), for a query with $1, $2... placeholders.
     *
     * @template T of object
     * @param string $query_string the SQL to run.
     * @param list<mixed> $arr_parms the placeholder values.
     * @param class-string<T> $class the row class.
     * @return T|false the first row, or false if there is none.
     * @throws Exception
     */
    function query_bound_first_as(string $query_string, array $arr_parms, string $class)
    {
        $query_id = $this->query_bound($query_string, $arr_parms);
        $row = pg_fetch_object($query_id, null, $class);
        $this->free_result($query_id);
        return $row instanceof $class ? $row : false;
    }

    /**
     * Like query_bound_first_as(), but returns every row.
     *
     * @template T of object
     * @param string $query_string the SQL to run, with $1, $2... placeholders.
     * @param list<mixed> $arr_parms the placeholder values.
     * @param class-string<T> $class the row class.
     * @return list<T>
     * @throws Exception
     */
    function query_bound_all_as(string $query_string, array $arr_parms, string $class): array
    {
        $query_id = $this->query_bound($query_string, $arr_parms);
        $rows = [];
        while (($row = $this->fetch_object($query_id, $class)) !== false) {
            $rows[] = $row;
        }
        $this->free_result($query_id);
        return $rows;
    }

    /**
     * Executes a query and returns an object.
     * Useful if you are expecting a single row to be returned so you
     * don't have to loop
     *
     * @param string $query_string the SQL to run, with $1, $2... placeholders.
     * @param list<mixed> $arr_parms the placeholder values.
     * @return stdClass|false the first row, or false if there is none.
     * @throws Exception
     */
    function query_bound_first(string $query_string, array $arr_parms)
    {
        // does a query and returns first row
        $query_id = $this->query_bound($query_string, $arr_parms);
        $returnobj = $this->fetch_object($query_id);
        $this->free_result($query_id);
        return $returnobj;
    }

    /**
     * If you want to move around (generally don't use).
     *
     * @param Result $query_id the result, or -1 / null for the last query.
     * @param int $pos the row to move to.
     * @return bool
     * @throws Exception
     */
    function data_seek(Result $query_id, int $pos = 1 ): bool
    {
        // goes to row $pos
        return pg_result_seek($this->_result($query_id), $pos);
    }

    /**
     * if you want the num rows returned
     *
     * @param Result $query_id the result, or -1 / null for the last query.
     * @return int
     * @throws Exception
     */
    function num_rows(Result $query_id): int
    {
        // returns number of rows in query
        return pg_num_rows($this->_result($query_id));
    }

    /**
     * close the database connection.
     *
     * @return bool
     * @throws Exception
     */
    function close(): bool
    {
        return pg_close($this->_link());
    }

    /**
     * @param int $integer
     * @return int
     */
    function prepare_int(int $integer): int
    {
        return $integer;
    }
}
