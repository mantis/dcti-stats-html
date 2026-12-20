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

        // Cache the public field names once per request. Joined rows also contain private state such as id.
        static $columns = array_column(
            new ReflectionClass(self::class)->getProperties(ReflectionProperty::IS_PUBLIC),
            'name'
        );
        foreach ($columns as $column) {
            $this->$column = $row->$column ?? null;
        }
    }

    /**
     * Returns this participant's daily work, newest first, including any records retired into it.
     *
     * @param int $last_days  the maximum number of days to return; -1 for all.
     * @return object[] rows with stats_date (dd-Mon-yyyy) and work_units (unscaled).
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
