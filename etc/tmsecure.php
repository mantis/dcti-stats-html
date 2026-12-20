<?php
// Team login via emailed "magic link" to the team's contact email. See magic.php for how tokens work.
//
// Needs ?team=N (via App::boot()'s team_id). On success sets $gteam (authorised Team) and $token.
// Otherwise renders the login form and exits.

include_once "magic.php";

// The signed "email" is prefixed so a team token can never pass as a participant token (or vice versa).
/**
 * @param Team $team
 * @param int|string $expiry  Unix time the link stops working (a string when parsed from a token).
 * @return string the HMAC for the link.
 */
function team_magic_sign($team, $expiry)
{
	return magic_sign($team->id, $expiry, 'team:' . ($team->contactemail ?? ''));
}

// Returns the authorised Team for a token, or null if it is bad, expired or not for team $tm.
/**
 * @param string $token
 * @param int $tm  the team ID.
 * @param TeamRepository $teams
 * @return Team|null
 */
function team_magic_verify($token, $tm, TeamRepository $teams)
{
	$bits = magic_parse($token);
	if (!$bits || (int)$bits[0] != $tm) return null;

	$team = $teams->find($tm);
	if ($team === null || $team->id != $tm || ($team->contactemail ?? '') == "") return null;
	if (!hash_equals(team_magic_sign($team, $bits[1]), $bits[2])) return null;

	$team->authorize();
	return $team;
}

// Emails a login link for team $tm if $email is its contact email. Says nothing either way.
/**
 * @param string $email
 * @param int $tm  the team ID.
 * @param TeamRepository $teams
 * @return void
 */
function team_magic_send($email, $tm, TeamRepository $teams)
{
	if (!preg_match('/^[^@\s]+@[^@\s]+$/', $email)) return;

	$team = $teams->find($tm);
	if ($team === null || $team->id != $tm || strtolower(($team->contactemail ?? '')) != strtolower($email)) return;

	$expiry = time() + MAGIC_TTL;
	magic_mail(($team->contactemail ?? ''), $team->id . '.' . $expiry . '.' . team_magic_sign($team, $expiry));
}

/**
 * Logs the team coordinator in from an emailed link (?t=), or renders the login form and exits.
 * Sets App::get()->token to the link token.
 *
 * @return Team the authorised team.
 */
function team_login()
{
	$app = App::get();
	$token = $_REQUEST['t'] ?? '';
	if (!is_string($token)) $token = '';
	$app->token = $token;
	$gteam = $token != '' ? team_magic_verify($token, $app->team_id, $app->teams) : null;

	if (!$gteam) {
		$hint = "Enter the team coordinator's email address and we'll email you a link. No password needed.";
		if (isset($_POST['login_email']) && is_string($_POST['login_email'])) {
			team_magic_send(trim($_POST['login_email']), $app->team_id, $app->teams);
			render_login_form("If that is the coordinator's address for this team, a login link is on its way. Check your email.", false, $hint);
		}
		render_login_form($token != '' ? "That login link is invalid or has expired. Enter the coordinator's email for a new one." : '', true, $hint);
	}

	// Logged in. Keep the token out of Referer headers and caches.
	header("Referrer-Policy: no-referrer");
	header("Cache-Control: private, no-store");
	return $gteam;
}
