<?php

final class ProjectRepository
{
    public function __construct(private readonly DB $db) {}

    public function find(int $id): ?Project
    {
        if ($id <= 0) {
            return null;
        }

        $qs = "SELECT * FROM projects WHERE project_id = " . $this->db->prepare_int($id);
        return $this->db->query_first_as($qs, Project::class) ?: null;
    }
}
