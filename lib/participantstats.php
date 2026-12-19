<?php
/**
 * The stats of one participant in one project (ranks, work totals, history).
 *
 * Member variables should not be accessed directly; use the public
 * methods, as internals can change at any time.
 */
class ParticipantStats {
    public function __construct(
        private readonly ParticipantStatsRepository $repository,
        private readonly int $id,
        private readonly ?stdClass $row
    ) {}

    /**
     * Returns this participant's daily work, newest first, including any records retired into it.
     *
     * @param int $lastdays  the maximum number of days to return; -1 for all.
     * @return object[] rows with stats_date (dd-Mon-yyyy) and work_units (unscaled).
     */
    function get_stats_history(int $lastdays = -1): ?array
    {
        return $this->repository->history($this->id, $lastdays);
    }

    /**
     * Returns whether this participant has stats (they have submitted work).
     *
     * @return bool false if no stats row was loaded.
     */
    function are_stats_loaded(): bool
    {
        return $this->row !== null;
    }

    /**
     * Returns one stats column by name.
     *
     * Available names depend on how the object was loaded. For current stats:
     * days_working, day_rank, overall_rank, work_today, work_total, overall_change,
     * day_change, first_date, last_date.
     *
     * @param string $name  the column name.
     * @return mixed the value (null if the name is not in the loaded row).
     */
    function get_stats_item(string $name)
    {
        return $this->row->{$name} ?? null;
    }
}
