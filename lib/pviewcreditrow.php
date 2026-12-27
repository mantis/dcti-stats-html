<?php

/** Row shape for the /secure overview pages. */
final class PviewCreditRow
{
    public int $project_id = 0;
    public ?string $project = null;
    public int $team_id = 0;
    public ?string $name = null;
    public string $first_date = '';
    public string $last_date = '';
    public string $work_total = '';
}
