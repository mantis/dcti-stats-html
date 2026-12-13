<?php
/**
 * Lifetime totals of a project from daily_summary (see ProjectStats::load_totals()). Both are NULL if the
 * project has no rows.
 */
final class ProjectTotalsRow
{
    public ?string $tot_units = null;
    public ?string $time_working = null;
}
