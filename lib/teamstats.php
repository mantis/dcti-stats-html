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
        static $columns = array_column(
            (new ReflectionClass(self::class))->getProperties(ReflectionProperty::IS_PUBLIC),
            'name'
        );
        foreach ($columns as $column) {
            $this->$column = $row->$column ?? null;
        }
    }

    public function are_stats_loaded(): bool
    {
        return $this->loaded;
    }
}
