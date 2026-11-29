<?php
/**
 * ProjectStep (Entity class)
 * One step in the roadmap of a project.
 */
require_once __DIR__ . '/../data/Database.php';

class ProjectStep
{
    public int $id;
    public int $projectId;
    public int $order;
    public string $title;
    public string $details;

    /** Returns the steps of one project, in order. */
    public static function findByProject(int $projectId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM project_steps WHERE project_id = ? ORDER BY step_order');
        $stmt->execute([$projectId]);
        $steps = [];
        foreach ($stmt->fetchAll() as $row) {
            $s = new ProjectStep();
            $s->id = (int) $row['id'];
            $s->projectId = (int) $row['project_id'];
            $s->order = (int) $row['step_order'];
            $s->title = $row['title'];
            $s->details = $row['details'];
            $steps[] = $s;
        }
        return $steps;
    }
}
