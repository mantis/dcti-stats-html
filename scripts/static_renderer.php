<?php

/** Render a page in a fresh PHP process, keeping diagnostics out of the cache. */
function render_static_page(string $url): ?string
{
    static $needsPgsql = null;
    if (!is_bool($needsPgsql)) {
        // A parent started with -d extension=pgsql may have a different module list.
        $needsPgsql = false;
        if (extension_loaded('pgsql')) {
            $modules = shell_exec(escapeshellarg(PHP_BINARY) . ' -m');
            $needsPgsql = is_string($modules) && !preg_match('/^pgsql\r?$/m', $modules);
        }
    }

    $command = $needsPgsql ? [PHP_BINARY, '-d', 'extension=pgsql'] : [PHP_BINARY];
    $command[] = dirname(__DIR__) . '/static.php';
    $command[] = "--run=$url";
    // A separate file keeps diagnostics out of HTML without blocking on a full stderr pipe.
    $errors = tmpfile();
    if ($errors === false) {
        throw new RuntimeException('Cannot open a temporary file for renderer diagnostics.');
    }
    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => $errors], $pipes);
    if (!is_resource($process)) {
        fclose($errors);
        fwrite(STDERR, "Cannot start renderer for $url\n");
        return null;
    }

    $out = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $status = proc_close($process);
    rewind($errors);
    $diagnostics = stream_get_contents($errors, 500);
    fclose($errors);
    if ($status !== 0 || $diagnostics !== '' || $out === false || $out === ''
        || preg_match('/^\s*(PHP )?(Fatal error|Warning|Parse error)|STATS (WARNING|ERROR)/m', $out)) {
        fwrite(STDERR, "FAILED $url\n" . ($diagnostics ?: substr((string)$out, 0, 500)) . "\n");
        return null;
    }
    return $out;
}
