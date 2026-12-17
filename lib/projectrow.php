<?php
/**
 * One row of the projects table, with real types. Built by DB::query_first_as(): Postgres sends strings,
 * PHP coerces them to these property types.
 */
final class ProjectRow
{
    /**
     * @var string
     */
    public string $status;

    /**
     * @var int
     */
    public int $project_id;
    public ?string $start_date;
    public ?string $end_date;
    public ?string $due_date;
    public string $project_type;
    public string $name;
    /** numeric(16,2), kept as the string Postgres sends */
    public string $prize;
    public string $description;
    public string $dist_unit_qty;
    public string $dist_unit_name;
    public string $work_unit_qty;
    public string $work_unit_disp_multiplier;
    public string $work_unit_disp_divisor;
    public string $work_unit_import_multiplier;
    public string $unscaled_work_unit_name;
    public string $scaled_work_unit_name;
    public string $logfile_prefix;
    public string $sponsor_url;
    public string $sponsor_name;
    public string $logo_url;
    public string $created;
    public string $updated;
}
