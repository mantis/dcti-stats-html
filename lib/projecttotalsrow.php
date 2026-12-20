<?php
/**
 * Lifetime totals of a project from daily_summary. Both are NULL if the
 * project has no rows.
 */
final class ProjectTotalsRow
{
    public int|float|null $tot_units = null;
    public ?int $time_working = null;
}
