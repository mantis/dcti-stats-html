<?php

final class OGRStubspaceRepository
{
    public function __construct(private readonly DB $db, private readonly Project $project) {}

    private const string SELECT = <<<'SQL'
        SELECT os.project_id, os.stubspace_id, os.name, os.total_stubs, oss.stats_date,
               COALESCE(oss.stubs_done, 0) AS stubs_done,
               COALESCE(oss.stubs_verified, 0) AS stubs_verified,
               COALESCE(oss.stub_delta, 0) AS stub_delta,
               oss.delta_3day_average, oss.delta_7day_average,
               oss.delta_14day_average, oss.delta_30day_average
          FROM ogr_stubspace os
        SQL;

    /** @return list<OGRStubspace> */
    public function current(): array
    {
        $sql = self::SELECT . <<<'SQL'

            LEFT JOIN LATERAL (
                SELECT * FROM ogr_stubspace_stats
                 WHERE project_id = os.project_id AND stubspace_id = os.stubspace_id
                 ORDER BY stats_date DESC LIMIT 1
            ) oss ON true
            WHERE os.project_id = $1
            ORDER BY os.stubspace_id
            SQL;
        return $this->fetch($sql, [$this->project->id]);
    }

    /** @return list<OGRStubspace> */
    public function history(int $start, int $end, ?int $stubspaceId = null): array
    {
        $sql = self::SELECT . <<<'SQL'

            INNER JOIN ogr_stubspace_stats oss
                ON os.project_id = oss.project_id AND os.stubspace_id = oss.stubspace_id
            WHERE os.project_id = $1 AND oss.stats_date BETWEEN $2 AND $3
            SQL;
        $params = [$this->project->id, date('Y-m-d', $start), date('Y-m-d', $end)];
        if ($stubspaceId !== null) {
            $sql .= ' AND os.stubspace_id = $4';
            $params[] = $stubspaceId;
        }
        return $this->fetch($sql . ' ORDER BY oss.stats_date, os.stubspace_id', $params);
    }

    /**
     * @param list<int|string> $params
     * @return list<OGRStubspace>
     */
    private function fetch(string $sql, array $params): array
    {
        $query = $this->db->query_bound($sql, $params);
        $rows = [];
        while ($row = $this->db->fetch_object($query, OGRStubspace::class)) {
            $rows[] = $row;
        }
        return $rows;
    }
}
