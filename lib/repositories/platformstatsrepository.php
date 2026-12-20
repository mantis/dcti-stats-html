<?php

final class PlatformStatsRepository
{
    public function __construct(private readonly DB $db, private readonly Project $project) {}

    /** @return list<PlatformStats> */
    public function summary(string $view, bool $yesterdayOnly): array
    {
        // Build the query from the view letters: one column (and sort key) per letter, in view order.
        //   c = CPU, o = OS, v = version (grouped); t = total work, y = yesterday's work (summed)
        $select = [];     // columns, then first/last date, then $names
        $names = [];   // display names/images for the grouped columns
        $joins = [];
        $groupBy = [];
        $orderBy = [];
        foreach (str_split($view) as $column) {
            switch ($column) {
                case 'c':
                    $select[] = 'p.CPU';
                    $groupBy[] = 'p.CPU';
                    $names[] = "min(coalesce(c.name, 'Unknown')) AS cpuname";
                    $names[] = "min(coalesce(c.image, 'unknown.gif')) AS cpuimage";
                    $joins[] = 'LEFT JOIN STATS_cpu c ON ( c.cpu = p.cpu )';
                    $orderBy[] = 'cpuname';
                    break;
                case 'o':
                    $select[] = 'p.OS';
                    $groupBy[] = 'p.OS';
                    $names[] = "min(coalesce(o.name, 'Unknown')) AS osname";
                    $names[] = "min(coalesce(o.image, 'unknown.gif')) AS osimage";
                    $joins[] = 'LEFT JOIN STATS_os o ON ( o.os = p.os )';
                    $orderBy[] = 'osname';
                    break;
                case 'v':
                    $select[] = 'p.ver';
                    $groupBy[] = 'p.ver';
                    $orderBy[] = 'p.ver';
                    break;
                case 'y':
                    $select[] = "sum(p.WORK_TODAY)* " . $this->project->scale . " as yesterday";
                    $orderBy[] = 'yesterday desc';
                    break;
                case 't':
                    $select[] = "sum(p.WORK_TOTAL)* " . $this->project->scale . " as total";
                    $orderBy[] = 'total desc';
                    break;
            }
        }
        $select[] = 'min(FIRST_DATE) as first';
        $select[] = 'max(LAST_DATE) as last';

        $sql = 'SELECT ' . implode(', ', array_merge($select, $names))
             . ' FROM Platform_Summary p' . ($joins ? ' ' . implode(' ', $joins) : '')
             . ' WHERE p.PROJECT_ID = $1' . ($yesterdayOnly ? ' and WORK_TODAY > 0' : '')
             . ($groupBy ? ' group by ' . implode(', ', $groupBy) : '')
             . ($orderBy ? ' order by ' . implode(', ', $orderBy) : '');
        $result = $this->db->query_bound($sql, [$this->project->id]);
        $rows = [];
        while ($row = $this->db->fetch_object($result, PlatformStats::class)) {
            $rows[] = $row;
        }
        return $rows;
    }
}
