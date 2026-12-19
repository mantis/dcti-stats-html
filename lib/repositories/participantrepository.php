<?php

final class ParticipantRepository
{
    public function __construct(private readonly DB $db) {}

    public function find(int $id, bool $include_banned = false): ?ParticipantRow
    {
        return $this->findOne('id = $1', $id, $include_banned);
    }

    public function findByEmail(string $email, bool $include_banned = false): ?ParticipantRow
    {
        return $this->findOne('lower(email) = lower($1)', $email, $include_banned);
    }

    private function findOne(string $condition, int|string $value, bool $include_banned): ?ParticipantRow
    {
        $sql = 'SELECT * FROM stats_participant WHERE ' . $condition;
        if (!$include_banned) {
            $sql .= ' AND listmode < 10';
        }

        return $this->db->query_bound_first_as($sql, [$value], ParticipantRow::class) ?: null;
    }

    /** @return ParticipantRow[] */
    public function searchByEmail(string $sstr, int $limit): array
    {
        $sstr = strtolower($sstr);

        $qs = 'SELECT id, lower(email) AS email, listmode, contact_name
                FROM stats_participant
                WHERE lower(email) like $1
                    AND listmode <= 10
                LIMIT $2';

        $queryData = $this->db->query_bound($qs, array("%$sstr%", $limit));
        $retVal = [];
        while ($obj = $this->db->fetch_object($queryData, ParticipantRow::class)) {
            $retVal[] = $obj;
        }

        return $retVal;
    }

    /** @return stdClass[] */
    public function searchAllByEmail(string $sstr, int $limit): array
    {
        $sstr = strtolower($sstr);

        $qs = 'SELECT id, lower(email) AS email
                FROM stats_participant
                WHERE lower(email) like $1
                LIMIT $2';
        $queryData = $this->db->query_bound($qs, array( "%$sstr%", (int)$limit ));
        $retVal = [];
        while ($obj = $this->db->fetch_object($queryData)) {
            $retVal[] = $obj;
        }

        return $retVal;
    }

    public function getTeamId(int $id): int
    {
        $sql = 'SELECT team_id, last_date FROM team_joins WHERE id = $1 ORDER BY join_date DESC LIMIT 1';
        $join = $this->db->query_bound_first_as($sql, [$id], TeamJoinRow::class);
        return $join !== false && $join->last_date === null ? $join->team_id : 0;
    }

    public function joinTeam(int $id, int $teamId): void
    {
        $this->db->query_bound('SELECT p_teamjoin($1, $2)', [$id, $teamId]);
    }

    /**
     * Called within the participant save transaction.
     * @param int[] $friendIds
     */
    public function replaceFriends(int $id, array $friendIds): void
    {
        $this->db->query_bound('DELETE FROM stats_participant_friend WHERE id = $1', [$id]);
        foreach ($friendIds as $friendId) {
            if ($friendId > 0) {
                $this->db->query_bound(
                    'INSERT INTO stats_participant_friend (id, friend) VALUES ($1, $2)',
                    [$id, $friendId]
                );
            }
        }
    }
}
