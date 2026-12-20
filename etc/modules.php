<?php 
// vi: ts=4 sw=4 tw=120 syntax=php

/**
 * @param int|float $num
 * @return string 's' unless $num is 1 or -1
 */
function plural($num): string
{
	if (abs($num) > 1 or $num == 0) {
        return 's';
    } else {
        return '';
    } 
} 

/**
 * @param string $string
 * @return string
 */
function safe_display($string): string
{
    return stripslashes(htmlspecialchars($string));
} 

/**
 * @param int|null $change  rank change; positive is up.
 * @return string an arrow with the amount, or '' for no change.
 */
function html_rank_arrow($change)
{
    if ($change === null) return '';
    if ($change > 0) {
        return "<span style=\"color: #009900; white-space: nowrap\">(<img src=\"/images/up.gif\" alt=\"+\" style=\"display: inline; vertical-align: middle\">$change)</span>";
    } else {
        if ($change < 0) {
            $offset = - $change;
            return "<span style=\"color: #990000; white-space: nowrap\">(<img src=\"/images/down.gif\" alt=\"-\" style=\"display: inline; vertical-align: middle\">$offset)</span>";
        }
    }
    return '';
}

/**
 * @param int|float|string $number
 * @param int $decimal_places
 * @return int|float|string formatted per the global $number_style (US or EU), else unchanged.
 */
function number_style_convert($number, $decimal_places = 0)
{
    global $number_style;
    if ($number_style == "US") {
        $number = number_format((float)$number, $decimal_places, ".", ",");
    } 
    if ($number_style == "EU") {
        $number = number_format((float)$number, $decimal_places, ".", ".");
    } 
    return $number;
} 

/**
 * Sends a plain-text email through sendmail. Failures are logged with error_log().
 *
 * @param string $to_address
 * @param string $from_address
 * @param string $subject
 * @param string $message
 * @return bool true if sendmail started and exited with status 0.
 */
function send_mail($to_address, $from_address, $subject, $message): bool
{
    $path_to_sendmail = "/usr/sbin/sendmail";
    $fp = popen("$path_to_sendmail -t -f " . escapeshellarg($from_address), "w");
    if ($fp === false) {
        error_log("send_mail: could not start $path_to_sendmail (to $to_address)");
        return false;
    }
    fputs($fp, "To: $to_address\n");
    fputs($fp, "From: $from_address\n");
    fputs($fp, "X-Errors-To: passmail@distributed.net\n");
    fputs($fp, "X-Distributed: Join the cows!  https://www.distributed.net/ ]:8)\n");
    fputs($fp, "X-Mailer: distributed.net stats password mailer 1.0\n");
    fputs($fp, "Subject: $subject\n\n");
    fputs($fp, "$message");
    $status = pclose($fp);
    if ($status !== 0) {
        error_log("send_mail: sendmail exited with status $status (to $to_address)");
        return false;
    }
    return true;
}

