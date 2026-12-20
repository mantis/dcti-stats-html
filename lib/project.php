<?php

/** Project metadata. Defaults keep pages usable when no project record exists. */
final class Project
{
    public private(set) string $status = '';

    public private(set) int $project_id = 0;
    public private(set) ?string $start_date = null;
    public private(set) ?string $end_date = null;
    public private(set) ?string $due_date = null;
    public private(set) string $project_type = '';
    public private(set) string $name = '';
    /** numeric(16,2), kept as the string Postgres sends */
    public private(set) string $prize = '0';
    public private(set) string $description = '';
    public private(set) string $dist_unit_qty = '';
    public private(set) string $dist_unit_name = '';
    public private(set) string $work_unit_qty = '0';
    public private(set) string $work_unit_disp_multiplier = '0';
    public private(set) string $work_unit_disp_divisor = '1';
    public private(set) string $work_unit_import_multiplier = '';
    public private(set) string $unscaled_work_unit_name = '';
    public private(set) string $scaled_work_unit_name = '';
    public private(set) string $logfile_prefix = '';
    public private(set) string $sponsor_url = '';
    public private(set) string $sponsor_name = '';
    public private(set) string $logo_url = '';
    public private(set) string $created = '';
    public private(set) string $updated = '';

    public int $id { get => $this->project_id; }
    public string $type { get => $this->project_type; }
    public float $total_units { get => (float)$this->work_unit_qty; }
    public string $scaled_unit_name { get => $this->scaled_work_unit_name; }
    public string $unscaled_unit_name { get => $this->unscaled_work_unit_name; }
    public float $scale {
        get => (float)$this->work_unit_disp_multiplier / (float)$this->work_unit_disp_divisor;
    }

    public function __construct(?int $fallbackId = null)
    {
        if ($fallbackId !== null) {
            $this->project_id = $fallbackId;
        }
    }
}
