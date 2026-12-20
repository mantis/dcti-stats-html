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
