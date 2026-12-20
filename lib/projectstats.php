<?php

/** The latest daily summary, which may be the final active day of a completed project. */
final readonly class ProjectStats
{
    public string $date;
    public int|float $work_units;
    public int $participants;
    public int $teams;
    public int $participants_new;
    public int $teams_new;

    public function __construct(stdClass $row)
    {
        $this->date = DBValue::text($row->date);
        $this->work_units = DBValue::number($row->work_units);
        $this->participants = DBValue::integer($row->participants);
        $this->teams = DBValue::integer($row->teams);
        $this->participants_new = isset($row->participants_new) ? DBValue::integer($row->participants_new) : 0;
        $this->teams_new = isset($row->teams_new) ? DBValue::integer($row->teams_new) : 0;
    }
}
