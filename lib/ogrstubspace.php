<?php

/** One stubspace at a point in time. A missing latest report contributes no work. */
final class OGRStubspace
{
    public int $project_id;
    public int $stubspace_id;
    public string $name;
    public int $total_stubs;
    public ?string $stats_date;
    public int $stubs_done;
    public int $stubs_verified;
    public int $stub_delta;

    // Keep PostgreSQL's decimal formatting for the downloadable reports.
    public ?string $delta_3day_average;
    public ?string $delta_7day_average;
    public ?string $delta_14day_average;
    public ?string $delta_30day_average;

    public function completionFraction(): float
    {
        return $this->total_stubs > 0
            ? round(($this->stubs_done + $this->stubs_verified) / (2 * $this->total_stubs), 4)
            : 0.0;
    }

    public function reportDate(): string
    {
        return $this->stats_date === null ? '' : (new DateTimeImmutable($this->stats_date))->format('d-M-Y');
    }
}
