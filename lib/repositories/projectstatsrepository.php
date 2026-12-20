<?php

final class ProjectStatsRepository
{
    /** @var array<int, ProjectStats|null> */
    private array $latest = [];
    /** @var array<int, ProjectTotalsRow> */
    private array $totals = [];

    public function __construct(private readonly DB $db) {}

    public function getStats(int $id): ?ProjectStats
    {
        if (array_key_exists($id, $this->latest)) {
            return $this->latest[$id];
        }

        $qs = "SELECT *
                FROM daily_summary NOLOCK
                WHERE project_id = " . $this->db->prepare_int($id) . "
                ORDER BY date desc
                LIMIT 1";
        $row = $this->db->query_first($qs);
        return $this->latest[$id] = $row ? new ProjectStats($row) : null;
    }

    public function getTotals(int $id): ProjectTotalsRow
    {
        if (isset($this->totals[$id])) {
            return $this->totals[$id];
        }

        $qs  = "SELECT SUM(work_units) AS tot_units, MAX(date)+1-MIN(date) AS time_working";
        $qs .= "       FROM daily_summary";
        $qs .= "        WHERE project_id=" . $this->db->prepare_int($id);
        return $this->totals[$id] = $this->db->query_first_as($qs, ProjectTotalsRow::class)
            ?: new ProjectTotalsRow();
    }

    public function countParticipants(int $id): int
    {
        $qs = "select count(*) from Email_Rank where PROJECT_ID=" . $this->db->prepare_int($id);
        return (int)$this->db->query_value($qs);
    }

    public function countTeams(int $id): int
    {
        $qs = "select count(*) from Team_Rank where PROJECT_ID=" . $this->db->prepare_int($id);
        return (int)$this->db->query_value($qs);
    }

    /** @return list<CountryStats> */
    public function countries(Project $project, bool $yesterday): array
    {
        $sql = <<<'SQL'
            SELECT c.code, c.country, count(*) AS recs,
                   coalesce(sum(r.work_total), 0) * $2::numeric AS units_total,
                   coalesce(sum(r.work_today), 0) * $2::numeric AS units_today
              FROM stats_participant p
              JOIN stats_country c ON c.code = p.dem_country
              JOIN email_rank r ON r.id = p.id
             WHERE p.retire_to IS NULL AND r.project_id = $1
             GROUP BY c.code, c.country
            SQL;
        $sql .= $yesterday ? ' ORDER BY units_today DESC' : ' ORDER BY units_total DESC';
        $result = $this->db->query_bound($sql, [$project->id, $project->scale]);
        $rows = [];
        while ($row = $this->db->fetch_object($result, CountryStats::class)) {
            $rows[] = $row;
        }
        return $rows;
    }

    /** @return list<NonprofitVotes> Highest vote count first. */
    public function nonprofitVotes(int $projectId): array
    {
        $sql = <<<'SQL'
            SELECT m.nonprofit, m.people, m.votes, n.name, n.url, n.comments
              FROM (
                  SELECT p.nonprofit, count(*) AS people, coalesce(sum(r.work_total), 0) AS votes
                    FROM stats_participant p
                    JOIN email_rank r ON r.id = p.id
                   WHERE r.project_id = $1
                   GROUP BY p.nonprofit
              ) m
              JOIN stats_nonprofit n ON n.nonprofit = m.nonprofit
             ORDER BY m.votes DESC
            SQL;
        $result = $this->db->query_bound($sql, [$projectId]);
        $rows = [];
        while ($row = $this->db->fetch_object($result, NonprofitVotes::class)) {
            $rows[] = $row;
        }
        return $rows;
    }

    /** @return array<int, array{lastupdate: string, age: int}> Latest run by project ID. */
    public function lastRuns(): array
    {
        $result = $this->db->query(
            "SELECT project_id, TO_CHAR(MAX(last_date), 'dd-Mon-YYYY') AS lastupdate,
                    CURRENT_DATE - MAX(last_date) AS age
               FROM Email_Rank_Last_Update GROUP BY project_id"
        );
        $runs = [];
        while ($row = $this->db->fetch_object($result)) {
            if ($row->lastupdate !== null) {
                $runs[DBValue::integer($row->project_id)] = [
                    'lastupdate' => DBValue::text($row->lastupdate),
                    'age' => DBValue::integer($row->age),
                ];
            }
        }
        return $runs;
    }

    /** Return null when the caller wants to keep the existing banner date. */
    public function lastUpdate(int $id, string $type): ?string
    {
        $table = match ($type) {
            'e'  => 'Email_Rank_Last_Update',
            't'  => 'team_rank_last_update',
            'ec', 'm' => 'Email_Contrib_Last_Update',
            'pc' => 'Platform_Contrib_Last_Update',
            default => null,
        };
        if ($table === null) {
            return null;
        }
        $qs = "SELECT to_char(last_date, 'dd-Mon-YYYY') FROM $table WHERE project_id = $1";
        $date = $this->db->query_bound_value($qs, array($id));
        return $date ?? "some day, not too long ago";
    }

    /** @return Generator<int, stdClass> Oldest first. */
    public function dailyTotals(int $project_id): Generator
    {
        $qs = "SELECT	to_char(date, 'YYYY-MM-DD') AS date, work_units, participants, teams
	FROM	Daily_Summary
	WHERE	PROJECT_ID = $project_id
	ORDER BY	DATE";
        $result = $this->db->query($qs);

        while ($row = $this->db->fetch_object($result)) {
            yield $row;
        }
    }

    /** @return Generator<int, array<int|string, mixed>> Newest first. */
    public function rateHistory(int $project_id, int $days): Generator
    {
        $query_id = $this->db->query_bound(
            "SELECT date, work_units FROM daily_summary WHERE project_id = $1 ORDER BY date DESC LIMIT $2",
            array($project_id, $days)
        );
        while ($result = $this->db->fetch_array($query_id)) {
            yield $result;
        }
    }

    /** @return Generator<int, array<int|string, mixed>> Newest first. */
    public function participationHistory(int $project_id, int $days): Generator
    {
        $query_id = $this->db->query_bound(
            "SELECT date, participants, teams FROM daily_summary WHERE project_id = $1 ORDER BY date DESC LIMIT $2",
            array($project_id, $days)
        );
        while ($result = $this->db->fetch_array($query_id)) {
            yield $result;
        }
    }
}
