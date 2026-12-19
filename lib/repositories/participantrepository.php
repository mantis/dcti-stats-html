<?php

final class ParticipantRepository
{
    public function __construct(private readonly DB $db) {}

    public function find(int $id, bool $include_banned = false): ?Participant
    {
        if ($id <= 0) return null;
        return $this->findOne('id = $1', $id, $include_banned);
    }

    public function findByEmail(string $email, bool $include_banned = false): ?Participant
    {
        return $this->findOne('lower(email) = lower($1)', $email, $include_banned);
    }

    private function findOne(string $condition, int|string $value, bool $include_banned): ?Participant
    {
        $sql = 'SELECT * FROM stats_participant WHERE ' . $condition;
        if (!$include_banned) {
            $sql .= ' AND listmode < 10';
        }

        $row = $this->db->query_bound_first_as($sql, [$value], ParticipantRow::class);
        return $row === false ? null : new Participant($row, $this);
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
    private function replaceFriends(int $id, array $friendIds): void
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

    public function retire(int $id, int $destinationId): void
    {
        $this->db->query_bound('select p_retire($1, $2)', [$id, $destinationId]);
    }

    /**
     * @param int[]|null $friendIds Leave friends unchanged when null.
     * @return ParticipantRow|null The refreshed row, or null if it could not be retrieved.
     */
    public function save(ParticipantRow $row, ?array $friendIds = null): ?ParticipantRow
    {
        $this->db->query('BEGIN;');
        try {
            $updated = $this->updateProfile($row);
            if ($updated !== false && $friendIds !== null) {
                $this->replaceFriends($row->id, $friendIds);
            }
            $this->db->query($updated === false ? 'ROLLBACK;' : 'COMMIT;');
            return $updated === false ? null : $updated;
        } catch (Throwable $error) {
            $this->db->query('ROLLBACK;');
            throw $error;
        }
    }

    private function updateProfile(ParticipantRow $row): ParticipantRow|false
    {
        $qs  = 'UPDATE stats_participant ' .
          '          SET password = $1, ' .
          '              listmode = $2, ' .
          '              dem_yob = $3, ' .
          '              dem_heard = $4, ' .
          '              dem_motivation = $5, '.
          '              dem_gender = $6, ' .
          '              dem_country = $7, ' .
          '              contact_name = $8, ' .
          '              contact_phone = $9, ' .
          '              motto = $10, ' .
          '              nonprofit = $11 ' .
          '              WHERE id = $12;';

        $params = array( $row->password,
                         $row->listmode,
                         $row->dem_yob,
                         $row->dem_heard,
                         $row->dem_motivation,
                         (trim($row->dem_gender ?? '') == "" ? NULL : $row->dem_gender),
                         (trim($row->dem_country ?? '') == "" ? NULL : $row->dem_country),
                         $row->contact_name,
                         $row->contact_phone,
                         $row->motto,
                         $row->nonprofit,
                         $row->id
                         );
        $this->db->query_bound($qs, $params);

        $qs = 'SELECT * FROM stats_participant WHERE id = $1;';
        return $this->db->query_bound_first_as($qs, array( $row->id ), ParticipantRow::class);
    }
}
