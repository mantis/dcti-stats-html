<?php 
// vi: ts=4 sw=4 tw=120 syntax=php

/**
 * @param int|float $num
 * @return string 's' unless $num is 1 or -1
 */
function plural($num)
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
function safe_display($string)
{
    return stripslashes(htmlspecialchars($string));
} 

/**
 * @param int $change  rank change; positive is up.
 * @return string an arrow with the amount, or '' for no change.
 */
function html_rank_arrow($change)
{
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
        $number = number_format($number, $decimal_places, ".", ",");
    } 
    if ($number_style == "EU") {
        $number = number_format($number, $decimal_places, ".", ".");
    } 
    return $number;
} 

/**
 * @param string $to_address
 * @param string $from_address
 * @param string $subject
 * @param string $message
 * @return int 1 if anything was written to sendmail, else 0.
 */
function send_mail($to_address, $from_address, $subject, $message)
{
    $path_to_sendmail = "/usr/sbin/sendmail";
    $fp = popen("$path_to_sendmail -t -f $from_address", "w");
    $num = fputs($fp, "To: $to_address\n");
    $num += fputs($fp, "From: $from_address\n");
    $num += fputs($fp, "X-Errors-To: passmail@distributed.net\n");
    $num += fputs($fp, "X-Distributed: Join the cows!  http://www.distributed.net/ ]:8)\n");
    $num += fputs($fp, "X-Mailer: distributed.net stats password mailer 1.0\n");
    $num += fputs($fp, "Subject: $subject\n\n");
    $num += fputs($fp, "$message");
    pclose($fp);
    if ($num > 0) {
        return 1;
    } else {
        return 0;
    } 
} 

?>
