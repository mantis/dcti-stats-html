<?php

/** Row shape for the /secure overview pages. */
final class TviewMemberRow
{
    public int $id = 0;
    public ?string $email = null;
    public string $join_date = '';
    public ?string $last_date = null;
    public int $leave_team_id = 0;
    public ?string $leave_name = null;
}
