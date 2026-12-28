#!/bin/sh
# Kept so existing crontab entries work. The work is done by static.php.
# cron has a short PATH; php is in /usr/local/bin on FreeBSD.
PATH="$PATH:/usr/local/bin"
exec php "$(dirname "$0")/static.php" "$@"
