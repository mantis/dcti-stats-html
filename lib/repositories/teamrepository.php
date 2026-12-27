<?php

final class TeamRepository
{
    public function __construct(private readonly DB $db) {}

    /** Resolve old IDs first. Compare the returned ID with the requested ID for an exact match. */
    public function find(int $team_id): ?Team
    {
        $row = false;
        if ($team_id > MAX_OLD_TEAM_ID)
            $row = $this->db->query_first_as("SELECT stats_team.* FROM stats_team INNER JOIN new_team_id ON stats_team.team = new_team_id.new_id WHERE new_team_id.old_id = $team_id", Team::class);

        if (!$row)
            $row = $this->db->query_first_as("SELECT * FROM stats_team WHERE team = $team_id", Team::class);
        return $row ?: null;
    }

    /** Return an empty string on success, or the validation or persistence error. */
    public function save(Team $team): string
    {
        $error = $team->is_valid();
        if ($error !== '') {
            return $error;
        }

        $sql = 'SELECT * FROM stats_team WHERE team != $1 AND lower(name) = $2::char(64)';
        $queryData = $this->db->query_bound_first($sql, array($team->id, strtolower($team->name)));
        if ($queryData !== false) {
            return "Team name must be unique\n";
        }

        if ($team->id != 0) {
            // Update
            $sql = "UPDATE stats_team " .
                "   SET name = $1," .
                "       \"password\" = $2," .
                "       url = $3," .
                "       contactname = $4," .
                "       contactemail = $5," .
                "       logo = $6," .
                "       showmembers = $7," .
                "       showpassword = $8," .
                "       listmode = $9," .
                "       description = $10" .
                " WHERE team = $11" .
                " RETURNING *";
        } else {
            // Insert
            $sql = "INSERT INTO stats_team " .
                " (name, password, url, contactname, contactemail, logo, showmembers, showpassword, listmode, created) " .
                "VALUES" .
                " ($1, $2, $3, $4, $5, $6, $7, $8, $9, now())" .
                " RETURNING *";
        }

        $params = [
            $team->name,
            $team->get_password(),
            $team->url,
            $team->contactname,
            $team->contactemail,
            $team->logo,
            $team->showmembers,
            $team->get_show_password(),
            $team->listmode,
        ];
        if ($team->id !== 0) {
            $params[] = $team->description;
            $params[] = $team->id;
        }

        $retVal = $this->db->query_bound_first_as($sql, $params, Team::class);

        if ($retVal === false) {
            return "Error Saving Team Data";
        }
        $team->refreshFrom($retVal);
        return '';
    }
}
