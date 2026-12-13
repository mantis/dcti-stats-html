<?php
/**
 * One row of ogr_stubspace_stats, with real types (see DB::query_first_as()). Counts are numeric columns,
 * kept as the strings Postgres sends.
 */
final class OGRStubspaceStatsRow
{
    use RowFromObject;

    public int $project_id = 0;
    public int $stubspace_id = 0;
    public string $stats_date = '';
    public string $stubs_done = '0';
    public string $stubs_verified = '0';
    public string $stub_delta = '0';
    public ?string $delta_3day_average = null;
    public ?string $delta_7day_average = null;
    public ?string $delta_14day_average = null;
    public ?string $delta_30day_average = null;
}
