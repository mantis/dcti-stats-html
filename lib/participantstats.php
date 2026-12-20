<?php

/** Project statistics for one participant. Partial list queries leave unselected fields null. */
final readonly class ParticipantStats
{
    private bool $loaded;

    public ?int $overall_rank;
    public ?int $overall_rank_previous;
    public ?int $overall_change;
    public ?int $day_rank;
    public ?int $day_rank_previous;
    public ?int $day_change;
    public ?int $days_working;
    public ?string $first_date;
    public ?string $last_date;
    public int|float|null $work_total;
    public int|float|null $work_today;

    // Ranked lists, searches and team member queries use these aliases.
    public ?int $rank;
    public ?int $change;
    public ?int $rank_change;
    public int|float|null $blocks;

    public function __construct(
        private ParticipantStatsRepository $repository,
        private int $id,
        ?stdClass $row
    ) {
        $this->loaded = $row !== null;
        $this->overall_rank = isset($row->overall_rank) ? DBValue::integer($row->overall_rank) : null;
        $this->overall_rank_previous = isset($row->overall_rank_previous) ? DBValue::integer($row->overall_rank_previous) : null;
        $this->overall_change = isset($row->overall_change) ? DBValue::integer($row->overall_change) : null;
        $this->day_rank = isset($row->day_rank) ? DBValue::integer($row->day_rank) : null;
        $this->day_rank_previous = isset($row->day_rank_previous) ? DBValue::integer($row->day_rank_previous) : null;
        $this->day_change = isset($row->day_change) ? DBValue::integer($row->day_change) : null;
        $this->days_working = isset($row->days_working) ? DBValue::integer($row->days_working) : null;
        $this->first_date = isset($row->first_date) ? DBValue::text($row->first_date) : null;
        $this->last_date = isset($row->last_date) ? DBValue::text($row->last_date) : null;
        $this->work_total = isset($row->work_total) ? DBValue::number($row->work_total) : null;
        $this->work_today = isset($row->work_today) ? DBValue::number($row->work_today) : null;
        $this->rank = isset($row->rank) ? DBValue::integer($row->rank) : null;
        $this->change = isset($row->change) ? DBValue::integer($row->change) : null;
        $this->rank_change = isset($row->rank_change) ? DBValue::integer($row->rank_change) : null;
        $this->blocks = isset($row->blocks) ? DBValue::number($row->blocks) : null;
    }

    /**
     * Returns this participant's daily work, newest first, including any records retired into it.
     *
     * @param int $last_days  the maximum number of days to return; -1 for all.
     * @return list<object{stats_date: string, work_units: int|float}> rows with stats_date (dd-Mon-yyyy) and work_units (unscaled).
     */
    public function get_stats_history(int $last_days = -1): array
    {
        return $this->repository->history($this->id, $last_days);
    }

    /**
     * Returns whether this participant has stats (they have submitted work).
     *
     * @return bool false if no stats row was loaded.
     */
    public function are_stats_loaded(): bool
    {
        return $this->loaded;
    }
}
