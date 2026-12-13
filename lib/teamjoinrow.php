<?php
/**
 * The columns of team_joins that Participant::get_team_id() reads, with real types.
 */
final class TeamJoinRow
{
    public int $team_id = 0;
    public ?string $last_date = null;
}
