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
        $this->date = $row->date;
        $this->work_units = $row->work_units;
        $this->participants = $row->participants;
        $this->teams = $row->teams;
        $this->participants_new = $row->participants_new ?? 0;
        $this->teams_new = $row->teams_new ?? 0;
    }
}
