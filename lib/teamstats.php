<?php

/** A team rank row. Neighbour and list queries select different subsets of these fields. */
final readonly class TeamStats
{
    private bool $loaded;
    public ?string $first_date;
    public ?string $last_date;
    public ?int $day_rank;
    public ?int $day_rank_previous;
    public ?int $overall_rank;
    public ?int $overall_rank_previous;
    public ?int $members_today;
    public ?int $members_overall;
    public ?int $members_current;
    public int|float|null $work_today;
    public int|float|null $work_total;
    public ?int $days_working;
    public ?int $rank;
    public ?int $rank_change;

    public function __construct(?stdClass $row)
    {
        $this->loaded = $row !== null;
        $this->first_date = isset($row->first_date) ? DBValue::text($row->first_date) : null;
        $this->last_date = isset($row->last_date) ? DBValue::text($row->last_date) : null;
        $this->day_rank = isset($row->day_rank) ? DBValue::integer($row->day_rank) : null;
        $this->day_rank_previous = isset($row->day_rank_previous) ? DBValue::integer($row->day_rank_previous) : null;
        $this->overall_rank = isset($row->overall_rank) ? DBValue::integer($row->overall_rank) : null;
        $this->overall_rank_previous = isset($row->overall_rank_previous) ? DBValue::integer($row->overall_rank_previous) : null;
        $this->members_today = isset($row->members_today) ? DBValue::integer($row->members_today) : null;
        $this->members_overall = isset($row->members_overall) ? DBValue::integer($row->members_overall) : null;
        $this->members_current = isset($row->members_current) ? DBValue::integer($row->members_current) : null;
        $this->work_today = isset($row->work_today) ? DBValue::number($row->work_today) : null;
        $this->work_total = isset($row->work_total) ? DBValue::number($row->work_total) : null;
        $this->days_working = isset($row->days_working) ? DBValue::integer($row->days_working) : null;
        $this->rank = isset($row->rank) ? DBValue::integer($row->rank) : null;
        $this->rank_change = isset($row->rank_change) ? DBValue::integer($row->rank_change) : null;
    }

    public function are_stats_loaded(): bool
    {
        return $this->loaded;
    }
}
