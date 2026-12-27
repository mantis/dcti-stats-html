<?php

final class TeamStatsRepository
{
    public function __construct(
        private readonly DB $db,
        private readonly Project $project
    ) {}

    public function getStats(int $id): TeamStats
    {
        $qs  = 'SELECT first_date, last_date';
        $qs .= "        , day_rank, day_rank_previous";
        $qs .= "        , overall_rank, overall_rank_previous";
        $qs .= "        , members_today, members_overall, members_current";
        $qs .= "        , work_today, work_total";
        $qs .= '        , last_date::DATE - first_date::DATE + 1 AS days_working ';
        $qs .= '    FROM team_rank ';
        $qs .= '    WHERE team_id = ' . $this->db->prepare_int($id);
        $qs .= '        AND project_id = '. $this->db->prepare_int($this->project->id);

        return new TeamStats($this->db->query_first($qs) ?: null);
    }

    /** @return Team[] */
    public function getNeighbors(int $rank): array
    {
        $sql = "SELECT r.overall_rank, r.overall_rank_previous, t.team, t.name, last_date - first_date AS days_working, work_total, work_today";
        $sql .= "    FROM stats_team t, team_rank r WHERE team = team_id AND overall_rank >= ($1 -5)";
        $sql .= "        AND overall_rank <= ($1 +5)";
        $sql .= "        AND project_id = $2";
        $sql .= "        AND listmode <= 9 ORDER BY overall_rank ASC ";

        $queryData = $this->db->query_bound($sql, array(
            $rank,
            $this->project->id
        ));

        $result = $this->db->fetch_paged_result($queryData);
        return $this->teamsFromRows($result);
    }

    /** @return Team[] Neighbours including membership counts and daily ranks. */
    public function getNeighborsFull(int $rank): array
    {
        $sql = "SELECT r.overall_rank, r.overall_rank_previous, t.team, t.name, last_date - first_date AS days_working, work_total ";
        $sql .= "	, t.showmembers, r.last_date, r.members_overall, r.members_current, r.members_today, r.work_today ";
        $sql .= "    , r.day_rank, r.day_rank_previous ";
        $sql .= "    FROM stats_team t, team_rank r WHERE team = team_id AND overall_rank >= ($1 -5)";
        $sql .= "        AND overall_rank <= ($1 +5)";
        $sql .= "        AND project_id = $2";
        $sql .= "        AND listmode <= 9 ORDER BY overall_rank ASC ";

        $queryData = $this->db->query_bound($sql, array(
            $rank,
            $this->project->id
        ));

        $result = $this->db->fetch_paged_result($queryData);
        return $this->teamsFromRows($result);
    }

    public function getBoincStats(): PgSql\Result
    {
        $sql = "SELECT r.overall_rank, r.overall_rank_previous, t.team, t.name, t.logo, t.description, t.contactname, last_date - first_date +1 AS days_working, work_total ";
        $sql .= "	, t.showmembers, r.last_date, r.members_overall, r.members_current, r.members_today, r.work_today ";
        $sql .= "    , r.day_rank, r.day_rank_previous ";
        $sql .= "    FROM stats_team t, team_rank r ";
        $sql .= "    WHERE t.team = r.team_id AND project_id = $1 ";
        $sql .= "        AND listmode <= 9 ";
        $sql .= "    ORDER BY overall_rank ASC ";

        return $this->db->query_bound($sql, array(
            $this->project->id
        ));
    }

    /**
     * @param-out int $total
     * @return Team[]
     */
    public function getRankedList(string $source, int $start, int $limit, ?int &$total): array
    {
        if ($source == 'y') {
            $qs = "SELECT st.*, name, to_char(first_date, 'dd-Mon-YYYY') AS first_date, to_char(last_date, 'dd-Mon-YYYY') AS last_date,
                           work_total, work_today, members_current, day_rank as rank,
                           last_date::DATE - first_date::DATE + 1 as days_working,
                           day_rank_previous - day_rank as rank_change
                      FROM stats_team st INNER JOIN team_rank tr ON st.team = tr.team_id
                     WHERE st.listmode <= 9
                       AND day_rank <= " . ($start + $limit - 1) . "
                       AND day_rank >= $start
                       AND work_today > 0
                       AND tr.project_id = " . $this->project->id . "
                     ORDER BY day_rank ASC, work_total DESC LIMIT 100;";
        } else {
            $qs = "SELECT st.*, name, to_char(first_date, 'dd-Mon-YYYY') AS first_date, to_char(last_date, 'dd-Mon-YYYY') AS last_date,
                           work_total, work_today, members_current, overall_rank as rank,
                           last_date::DATE - first_date::DATE + 1 as days_working,
                           overall_rank_previous - overall_rank as rank_change
                      FROM stats_team st INNER JOIN team_rank tr ON st.team = tr.team_id
                     WHERE st.listmode <= 9
                       AND overall_rank <= " . ($start + $limit - 1) . "
                       AND overall_rank >= $start
                       AND tr.project_id = " . $this->project->id . "
                     ORDER BY overall_rank ASC, work_total DESC LIMIT 100;";
        }

        $queryData = $this->db->query($qs);
        $total = $this->db->num_rows($queryData);
        $result = $this->db->fetch_paged_result($queryData, 0, $limit);
        return $this->teamsFromRows($result);
    }

    /** @return Team[] */
    public function search(string $sstr, int $limit): array
    {
        $sstr = strtolower(trim($sstr));

        // The query to run...
        $qs = "SELECT st.*, to_char(first_date, 'dd-Mon-YYYY') as first_date,
                         to_char(last_date, 'dd-Mon-YYYY') as last_date,
                         work_total, work_today, members_current, overall_rank,
                         last_date::DATE - first_date::DATE +1 AS days_working,
                         overall_rank_previous - overall_rank AS rank_change
                    FROM team_rank tr INNER JOIN stats_team st ON tr.team_id = st.team
                   WHERE (lower(name) like $2 OR CAST(st.team as varchar) like $2)
                     AND listmode <= 9
                     AND project_id = $1
                   ORDER BY overall_rank ASC
                   LIMIT $limit";

        // Actually run the query...
        $queryData = $this->db->query_bound($qs, array($this->project->id, "%$sstr%"));
        $result = $this->db->fetch_paged_result($queryData, 1, $limit);
        return $this->teamsFromRows($result);
    }

    /**
     * Admin search: every team in stats_team by name, regardless of listmode or ranked work.
     * members_current / members_overall come from team_joins (all projects), so teams with no work still have counts.
     *
     * @return Team[]
     */
    public function searchAll(string $sstr, int $limit): array
    {
        $qs = "SELECT st.*, coalesce(j.current, 0) AS members_current, coalesce(j.ever, 0) AS members_overall
                 FROM stats_team st
                 LEFT JOIN (SELECT team_id, count(*) FILTER (WHERE last_date IS NULL) AS current, count(DISTINCT id) AS ever
                              FROM team_joins GROUP BY team_id) j ON j.team_id = st.team
                WHERE lower(st.name) LIKE $1 ORDER BY lower(st.name) LIMIT $limit";
        $queryData = $this->db->query_bound($qs, array('%' . strtolower(trim($sstr)) . '%'));
        return $this->teamsFromRows($this->db->fetch_paged_result($queryData, 1, $limit));
    }

    /**
     * @param stdClass[] $rows
     * @return Team[]
     */
    private function teamsFromRows(array $rows): array
    {
        return array_map(Team::fromObject(...), $rows);
    }
}
