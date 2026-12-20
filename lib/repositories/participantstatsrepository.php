<?php

final class ParticipantStatsRepository
{
    public function __construct(
        private readonly DB $db,
        private readonly Project $project
    ) {}

    public function getStats(int $id): ParticipantStats
    {
        $sql = 'SELECT last_date + 1 - first_date AS days_working,
                       day_rank, overall_rank, work_today, work_total,
                       overall_rank_previous - overall_rank AS overall_change,
                       day_rank_previous - day_rank AS day_change,
                       first_date, last_date
                FROM email_rank
                WHERE id = $1 AND project_id = $2';

        $row = $this->db->query_bound_first($sql, [$id, $this->project->id]);
        return new ParticipantStats($this, $id, $row ?: null);
    }

    /** @return list<object{stats_date: string, work_units: int|float}> Daily totals including participants retired into this ID. */
    public function history(int $id, int $lastdays = -1): array
    {
        $sql = <<<'SQL'
            SELECT to_char(ec.date, 'dd-Mon-yyyy') AS stats_date,
                   SUM(ec.work_units) AS work_units
            FROM email_contrib ec
            JOIN stats_participant sp ON sp.id = ec.id
            WHERE ec.project_id = $1 AND (sp.id = $2 OR sp.retire_to = $2)
            GROUP BY ec.date
            ORDER BY ec.date DESC
            SQL;
        $params = [$this->project->id, $id];
        if ($lastdays > 0) {
            $sql .= ' LIMIT $3';
            $params[] = $lastdays;
        }

        $rows = $this->db->fetch_paged_result($this->db->query_bound($sql, $params));
        $history = [];
        foreach ($rows as $row) {
            $history[] = (object) [
                'stats_date' => DBValue::text($row->stats_date),
                'work_units' => DBValue::number($row->work_units),
            ];
        }
        return $history;
    }

    /**
     * Returns a page of participants ranked by overall or yesterday's work.
     *
     * "Yesterday" lists skip participants who did no work yesterday.
     *
     * @param string $source  'y' for yesterday's rank, anything else for overall rank.
     * @param int $start  the first rank to return.
     * @param int $limit  the number of participants to return.
     * @return Participant[] each with its stats loaded.
     */
    public function getRankedList(string $source, int $start, int $limit): array
    {
        if ($source == 'y') {
            $rank_field = 'day_rank';
            $work_field = 'work_today';
        } else {
            $rank_field = 'overall_rank';
            $work_field = 'work_total';
        }

        $qs  = "SELECT r.id, to_char(r.first_date, 'dd-Mon-YYYY') as first_date, to_char(r.last_date, 'dd-Mon-YYYY') as last_date,";
        $qs .= "                r.$work_field as blocks, last_date - first_date + 1 AS days_working,";
        $qs .= "                r.$rank_field as rank, r." . $rank_field . "_previous - r.$rank_field as change,";
        $qs .= "                p.email, p.listmode, p.contact_name";
        $qs .= "        FROM email_rank r, stats_participant p";
        $qs .= "        WHERE r.$rank_field BETWEEN $1 AND $2";
        $qs .= "            AND r.project_id = $3";
        $qs .= "            AND p.listmode < 10";
        $qs .= "            AND r.id = p.id";
        // Everyone idle yesterday shares one tied day rank; they do not belong in a "yesterday" list.
        if ($source == 'y') $qs .= "            AND r.work_today > 0";
        $qs .= "        ORDER BY r.$rank_field, r.$work_field DESC LIMIT 100";

        $result = $this->db->query_bound($qs, [$start, $start + $limit, $this->project->id]);
        return $this->participantsFromRows($this->db->fetch_paged_result($result, 0, $limit));
    }

    /**
     * Searches participants by email address (substring match).
     *
     * @param string $sstr  the search text.
     * @param int $limit  the maximum number of results.
     * @return Participant[] best overall rank first, each with its stats loaded.
     */
    public function search(string $sstr, int $limit): array
    {
        $sstr = strtolower(trim($sstr));

        $qs  = "SELECT p.*,r.*, to_char(first_date, 'dd-Mon-YYYY') as first_date,";
        $qs .= "                 to_char(last_date, 'dd-Mon-YYYY') as last_date,";
        $qs .= '                 work_total, work_today,';
        $qs .= '                 last_date - first_date +1 AS days_working,';
        $qs .= '                 overall_rank_previous - overall_rank AS rank_change';
        $qs .= '        FROM email_rank r,stats_participant p';
        $qs .= '        WHERE p.id = r.id';
        $qs .= '            AND lower(email) like $1';
        $qs .= '            AND listmode <= 10';
        $qs .= '            AND project_id = $2';
        $qs .= '        ORDER BY overall_rank ASC';
        $qs .= '         LIMIT $3';

        $result = $this->db->query_bound($qs, ["%$sstr%", $this->project->id, $limit]);
        return $this->participantsFromRows($this->db->fetch_paged_result($result, 1, $limit));
    }

    /**
     * Returns a page of a team's members, ordered by their work for the team.
     *
     * Only members with work in the chosen period are included.
     *
     * @param int $teamid  the team ID.
     * @param string $source  'y' for yesterday's work, anything else for overall.
     * @param int $start  the first row to return.
     * @param int $limit  the number of members to return.
     * @param-out int $total  [output] the number of members the query matched.
     * @return Participant[] each with its stats loaded.
     */
    public function getTeamList(int $teamid, string $source, int $start, int $limit, ?int &$total): array
    {
        if ($source == 'y') {
            $rank_field = 'day_rank';
            $field = 'work_today';
            $other_field = 'work_total';
        } else {
            $rank_field = 'overall_rank';
            $field = 'work_total';
            $other_field = 'work_today';
        }

        $qs  = "SELECT p.*, tm.work_total, tm.work_today, to_char(tm.first_date, 'dd-Mon-YYYY') AS first_date,";
        $qs .= "                 to_char(tm.last_date, 'dd-Mon-YYYY') AS last_date,";
        $qs .= "                 er.$rank_field as rank, (er.{$rank_field}_previous - er.$rank_field) as rank_change";
        $qs .= "        FROM team_members tm, stats_participant p, email_rank er";
        $qs .= "        WHERE tm.project_id = $1 ";
        $qs .= "            AND tm.team_id = $2 ";
        $qs .= "            AND tm.$field > 0";
        $qs .= "            AND p.id = tm.id";
        $qs .= "            AND tm.id = er.id";
        $qs .= "            AND tm.project_id = er.project_id";
        $qs .= "        ORDER BY tm.$field DESC, tm.$other_field DESC;";

        $result = $this->db->query_bound($qs, [$this->project->id, $teamid]);
        $total = $this->db->num_rows($result);
        return $this->participantsFromRows($this->db->fetch_paged_result($result, $start, $limit));
    }

    /** @return Participant[] Friends ranked in this project, best rank first. */
    public function getFriends(int $id): array
    {
        $sql = 'SELECT p.*, r.*, r.last_date - r.first_date + 1 AS days_working,
                       r.overall_rank_previous - r.overall_rank AS overall_change,
                       r.day_rank_previous - r.day_rank AS day_change
                FROM stats_participant_friend pf
                JOIN email_rank r ON r.id = pf.friend
                JOIN stats_participant p ON p.id = pf.friend
                WHERE pf.id = $1 AND r.project_id = $2 AND p.listmode < 10
                ORDER BY r.overall_rank, r.work_total';

        $result = $this->db->query_bound($sql, [$id, $this->project->id]);
        return $this->participantsFromRows($this->db->fetch_paged_result($result));
    }

    /** @return Participant[] Nearby ranks, including the participant even if ties fill the page. */
    public function getNeighbors(int $id, int $rank): array
    {
        $qs  = 'SELECT *, last_date - first_date + 1 AS days_working,';
        $qs .= '              overall_rank_previous - overall_rank as overall_change,';
        $qs .= '              day_rank_previous - day_rank as day_change';
        $qs .= '         FROM (';
        $qs .= '                SELECT *';
        $qs .= '                    FROM (SELECT *';
        $qs .= '                                FROM email_rank r, stats_participant p';
        $qs .= '                                WHERE r.overall_rank >= ($1 -3)';
        $qs .= '                                    AND r.overall_rank <= ($1 +3)';
        $qs .= '                                    AND p.listmode < 10 AND r.project_id = $2';
        $qs .= '                                    AND r.id = p.id';
        $qs .= '                                LIMIT 7';
        $qs .= '                            ) a';
        $qs .= '                UNION';
        $qs .= '                SELECT *';
        $qs .= '                    FROM email_rank r, stats_participant p';
        $qs .= '                    WHERE p.id = $3';
        $qs .= '                        AND p.listmode < 10 AND r.project_id = $2';
        $qs .= '                        AND r.id = p.id';
        $qs .= '              ) a';
        $qs .= '        ORDER BY overall_rank ASC, work_total ASC';

        $result = $this->db->query_bound($qs, [$rank, $this->project->id, $id]);
        return $this->participantsFromRows($this->db->fetch_paged_result($result));
    }

    /**
     * @param stdClass[] $rows
     * @return Participant[]
     */
    private function participantsFromRows(array $rows): array
    {
        $participants = [];
        foreach ($rows as $row) {
            $stats = new ParticipantStats($this, DBValue::integer($row->id), $row);
            $participants[] = Participant::fromObject($row, $stats);
        }
        return $participants;
    }
}
