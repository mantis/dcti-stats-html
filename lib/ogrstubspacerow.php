<?php
/**
 * One row of ogr_stubspace, with real types (see DB::query_first_as()).
 */
final class OGRStubspaceRow
{
    use RowFromObject;

    public int $project_id = 0;
    public int $stubspace_id = 0;
    public string $name = '';
    /** numeric, kept as the string Postgres sends */
    public string $total_stubs = '0';
}
