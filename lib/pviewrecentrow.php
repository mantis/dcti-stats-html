<?php

/** Row shape for the /secure overview pages. */
final class PviewRecentRow
{
    public int $project_id = 0;
    public string $name = '';
    public string $date = '';
    public string $work_units = '';
    public ?int $team_id = null;
    public ?string $team_name = null;
    public ?string $latest = null;
}
