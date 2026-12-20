<?php

/**
 * Handles the errors and warnings reported by PHP with exception of:
 * E_ERROR, E_PARSE, E_CORE_*, or E_COMPILE_*.
 *
 * @version 1.0
 */
class ErrorHandler {
    private static ?self $instance = null;

    public static function get(): self
    {
        return self::$instance ??= new self();
    }

    public function handleException(Throwable $e): never
    {
        global $debug;
        $msg = get_class($e) . ': ' . $e->getMessage();
        if (!empty($debug)) {
            $msg .= "\n" . $e->getTraceAsString();
        }
        $this->halt_error('STATS ERROR', $msg, $e->getFile(), $e->getLine());
    }

    /** @var array<string, string> */
    var array $error_types = array(
        'WARNING' => 'STATS WARNING',
        'NOTICE' => 'STATS NOTICE',
        'ERROR' => 'STATS ERROR',
        'DEBUG' => 'DEBUG',
    );

    /** @var bool */
    var bool $verbose = false;
    /** @var string|null */
    var ?string $proceed_url = null;
    /** @var bool */
    var bool $_previous_errors = false;

    /**
     * Construct a new error handler.
     *
     * @param bool $verbose  show file, line and stack trace on errors.
     * @param string|null $proceed_url  URL for the "Proceed" link, or null for none.
     */
    function __construct(bool $verbose = false, ?string $proceed_url = null) {
        $this->verbose = $verbose;
        $this->proceed_url = $proceed_url;
    }

    /**
     * The error handler callback function.
     *
     * @param int $errno - the error number.
     * @param string $errstr - the error message.
     * @param string $errfile - the file in which the error occurred.
     * @param int $errline - the line number in which the error occurred.
     * @param array<string, mixed>|null $errcontext - the context in which the error occurred (array).
     * @return bool false for suppressed errors (falls through to PHP's handler), true otherwise.
     */
    function error_handler(int $errno, string $errstr, string $errfile, int $errline, ?array $errcontext = null) {
        # Check if error reporting is turned off.
        # (PHP 8: @ no longer sets error_reporting() to 0, so test the bitmask.)
        if (!(error_reporting() & $errno)) {
            return false;
        }

        switch ($errno) {
            case E_USER_WARNING:
            case E_WARNING:
                $this->inline_error($this->error_types['WARNING'], $errstr, $errfile, $errline, $errcontext);
                break;
            case E_NOTICE:
                $this->inline_error($this->error_types['NOTICE'], $errstr, $errfile, $errline, $errcontext);
                break;
            case E_USER_ERROR:
                $this->halt_error($this->error_types['ERROR'], $errstr, $errfile, $errline, $errcontext);
            case E_USER_NOTICE:
                # Used for debugging.
                $this->inline_error($this->error_types['DEBUG'], $errstr, $errfile, $errline, $errcontext);
                break;
            case E_RECOVERABLE_ERROR:
                $this->halt_error($this->error_types['ERROR'], $errstr, $errfile, $errline, $errcontext);
            default: # E_DEPRECATED, E_USER_DEPRECATED, ...
                $this->inline_error($this->error_types['NOTICE'], $errstr, $errfile, $errline, $errcontext);
                break;
        }

        $this->_previous_errors = true;
        return true;
    }

    /**
     * Displays an inline error message and continues processing.
     *
     * @param string $errtype - the error type as string.
     * @param string $errstr - the error message.
     * @param string $errfile - the file in which the error occurred.
     * @param int $errline - the line number in which the error occurred.
     * @param array<string, mixed>|null $errcontext - the context in which the error occurred (array).
     * @return void
     */
    function inline_error(string $errtype, string $errstr, string $errfile, int $errline, ?array $errcontext = null): void
    {
        global $debug;

        echo '<p style="color: red;">' . $errtype . ': ' . nl2br(htmlentities($errstr)) . '</p>';
        if ($this->verbose || (isset($debug) && $debug)) { # verbose output
            echo '<p style="color: red;">In file <b>' . htmlentities($errfile) . '</b> at line <b>' . $errline . '</b></p>';
        }
    }

    /**
     * Displays an error and halts processing (never returns).
     *
     * @param string $errtype - the error type as string.
     * @param string $errstr - the error message.
     * @param string $errfile - the file in which the error occurred.
     * @param int $errline - the line number in which the error occurred.
     * @param array<string, mixed>|null $errcontext - the context in which the error occurred (array).
     * @return never
     */
    function halt_error(string $errtype, string $errstr, string $errfile, int $errline, ?array $errcontext = null): never {
        global $debug;

        // Keep (and flush) whatever has already been buffered - typically
        // the page's header/nav/stylesheet - instead of discarding it, so
        // a fatal error mid-page still renders inside the normal layout
        // rather than as a bare, unstyled fragment. Many fatal errors
        // (eg. a DB connection failure) happen before header.inc has run
        // at all though, so there may be no <head>/stylesheet buffered
        // yet - detect that and provide a minimal styled document of our
        // own in that case.
        $output_buffer = ob_get_contents();
        $has_layout = $output_buffer !== false && str_contains($output_buffer, '<body');

        if (ob_get_length()) {
            ob_end_flush();
        }

        if (!$has_layout) {
            ?>
<!DOCTYPE html>
<html lang="en">
 <head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>stats.distributed.net - error</title>
  <link rel="stylesheet" type="text/css" href="/css/default.css" />
 </head>
 <body class="bg-slate-50 text-slate-900 antialiased">
  <main class="flex min-h-screen items-center justify-center px-4 py-6">
            <?php
        }
        ?>
        <div class="mx-auto max-w-md rounded-lg border border-red-200 bg-red-50 p-6 text-center shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wide text-red-700"><?php echo htmlentities($errtype); ?></p>
            <p class="mt-2 text-sm text-slate-700"><?php echo nl2br(htmlentities($errstr)); ?></p>
            <?php if ($this->proceed_url === null) { ?>
            <p class="mt-4 text-sm text-slate-500">There was an error processing your request.</p>
            <?php } else { ?>
            <p class="mt-4"><a class="text-sm font-medium text-indigo-600 hover:text-indigo-500" href="<?php echo htmlentities($this->proceed_url); ?>">Proceed</a></p>
            <?php } ?>
            <?php if ($this->verbose || (isset($debug) && $debug)) { # verbose output ?>
            <div class="mt-4 border-t border-red-200 pt-4 text-left text-xs text-slate-600">
                <p>Full path: <?php echo htmlentities($errfile); ?></p>
                <p>Line: <?php echo $errline; ?></p>
                <?php $this->print_context($errcontext); ?>
                <?php $this->print_stack_trace(2); ?>
            </div>
            <?php } ?>
        </div>
        <?php
        if (!$has_layout) {
            ?>
  </main>
 </body>
</html>
            <?php
        }

        exit();
    }

    /**
     * Prints the context contained in the variable.
     *
     * @param array<array-key, mixed>|null $errcontext Nested context values.
     * @return void
     */
    function print_context(?array $errcontext): void {
        if ($errcontext == null) return;
        ?>
        <table>
            <tr><th>Variable</th><th>Value</th><th>Type</th></tr>
            <?php
            # print normal variables
            foreach ($errcontext as $var => $val) {
                if (is_scalar($val) || $val === null) {
                    echo '<tr><td>' . htmlentities((string)$var) . '</td><td>' . htmlentities((string)$val) . '</td><td>' . gettype($val) . '</td></tr>';
                }
            }
            # print arrays
            foreach ($errcontext as $var => $val) {
                if (is_array($val) && ($var != 'GLOBALS')) {
                    echo '<tr><td colspan="3" align="left"><br /><b>' . htmlentities((string)$var) . '</b></td></tr>';
                    echo '<tr><td colspan="3">';
                    $this->print_context($val);
                    echo '</td></tr>';
                }
            }
            ?>
        </table>
        <?php
    }

    /**
     * Prints a stack trace to the current point in the code.
     *
     * @param int $unshift - the amount of frames to unshift from the stack trace.
     * @return void
     */
    function print_stack_trace(int $unshift = 1): void
    {
        $stack = debug_backtrace();

        while ($unshift-- > 0) {
            array_shift($stack);
        }

        ?>
        <center>
            <table>
                <tr><th>Filename</th><th>Line</th><th>Function</th><th>Args</th></tr>
                <?php
                foreach ($stack as $frame) {
                    echo '<tr>';
                    echo '<td>' . htmlentities($frame['file'] ?? '<php core>') . '</td><td>' . ($frame['line'] ?? '') . '</td><td>' . $frame['function'] . '</td>';
                    $args = array();
                    if (isset($frame['args'])) {
                        foreach($frame['args'] as $value) {
                            $args[] = $this->build_parameter_string($value);
                        }
                    }
                    echo '<td>( ' . htmlentities(implode(', ', $args)) . ' )</td></tr>';
                }
                ?>
            </table>
        </center>
        <?php
    }

    /**
     * Build a parameter list recursively.
     *
     * @param mixed $param - any type of variable.
     * @return string the parameter list.
     */
    function build_parameter_string($param) {
        if (is_array($param)) {
            $results = array();
            foreach ($param as $key => $value) {
                $results[] = '[' . $this->build_parameter_string($key) . '] => ' . $this->build_parameter_string($value);
            }
            return '{ ' . implode(', ', $results) . ' }';
        } else if (is_bool($param)) {
            if ($param) {
                return 'true';
            } else {
                return 'false';
            }
        } else if (is_float($param) || is_int($param)) {
            return (string)$param;
        } else if (is_null($param)) {
            return 'null';
        } else if (is_object($param)) {
            $results = array();
            $class_name = get_class($param);
            $inst_vars = get_object_vars($param);
            foreach ($inst_vars as $name => $value) {
                $results[] = '[' . $name . '] => ' . $this->build_parameter_string($value);
            }
            return 'Object <' . $class_name . '> ( ' . implode(', ', $results) . ' )';
        } else if (is_string($param)) {
            return "'" . $param . "'";
        }
        return gettype($param); # resource, etc.
    }

    /**
     * Returns whether an error or warning has already occurred.
     *
     * @return bool true if an error or warning has occurred, false otherwise.
     */
    function error_handled() {
        return $this->_previous_errors;
    }
}

# construct and register the handlers.
$g_error_handler = ErrorHandler::get();
set_error_handler(array($g_error_handler, 'error_handler'));

# Uncaught exceptions / Errors (TypeError, DivisionByZeroError, ...).
set_exception_handler([$g_error_handler, 'handleException']);

# Fatal errors (parse/compile/out-of-memory) bypass both handlers above.
register_shutdown_function(function () use ($g_error_handler) {
    $e = error_get_last();
    if ($e && ($e['type'] & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR))) {
        $g_error_handler->halt_error('STATS ERROR', $e['message'], $e['file'], $e['line']);
    }
});

?>
