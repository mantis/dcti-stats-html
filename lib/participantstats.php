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
        $this->overall_rank = $row->overall_rank ?? null;
        $this->overall_rank_previous = $row->overall_rank_previous ?? null;
        $this->overall_change = $row->overall_change ?? null;
        $this->day_rank = $row->day_rank ?? null;
        $this->day_rank_previous = $row->day_rank_previous ?? null;
        $this->day_change = $row->day_change ?? null;
        $this->days_working = $row->days_working ?? null;
        $this->first_date = $row->first_date ?? null;
        $this->last_date = $row->last_date ?? null;
        $this->work_total = $row->work_total ?? null;
        $this->work_today = $row->work_today ?? null;
        $this->rank = $row->rank ?? null;
        $this->change = $row->change ?? null;
        $this->rank_change = $row->rank_change ?? null;
        $this->blocks = $row->blocks ?? null;
    }

    /**
     * Returns this participant's daily work, newest first, including any records retired into it.
     *
     * @param int $lastdays  the maximum number of days to return; -1 for all.
     * @return object[] rows with stats_date (dd-Mon-yyyy) and work_units (unscaled).
     */
    public function get_stats_history(int $lastdays = -1): array
    {
        return $this->repository->history($this->id, $lastdays);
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
