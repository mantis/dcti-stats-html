<?php

/** Phase completion data lives in the separate ogr database. */
final class OGRCompletionRepository
{
    public function __construct(private readonly DB $db) {}

    public function latestPercentage(int $projectId): ?float
    {
        $row = $this->db->query_bound_first(
            'SELECT tot_pct FROM recent_complete WHERE project_id = $1', [$projectId]
        );
        return $row === false ? null : (float)DBValue::number($row->tot_pct);
    }

    /** @return list<array{date: string, count: float, pass1: float, pass2: float}> */
    public function history(int $projectId, int $days): array
    {
        $query = $this->db->query_bound(
            'SELECT rundate, count, pass1, pass2 FROM ogr_complete WHERE project_id = $1 ORDER BY rundate DESC LIMIT $2',
            [$projectId, $days]
        );
        $rows = [];
        while ($row = $this->db->fetch_object($query)) {
            $rows[] = [
                'date' => DBValue::text($row->rundate),
                'count' => (float)DBValue::number($row->count),
                'pass1' => (float)DBValue::number($row->pass1),
                'pass2' => (float)DBValue::number($row->pass2),
            ];
        }
        return array_reverse($rows);
    }
}
