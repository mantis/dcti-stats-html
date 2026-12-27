<?php

/** Row shape for the /secure overview pages. */
final class TviewProjectRow
{
    public int $project_id = 0;
    public ?string $name = null;
    public string $first_date = '';
    public string $last_date = '';
    public int $overall_rank = 0;
    public int $members_overall = 0;
    public int $members_current = 0;
    public string $work_total = '';
}
