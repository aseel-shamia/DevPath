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

    /** Adds a new step at the end of the project. */
    public static function add(int $projectId, string $title, string $details): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT COALESCE(MAX(step_order), 0) + 1 FROM project_steps WHERE project_id = ?');
        $stmt->execute([$projectId]);
        $order = (int) $stmt->fetchColumn();
        $stmt = $db->prepare('INSERT INTO project_steps (project_id, step_order, title, details) VALUES (?, ?, ?, ?)');
        $stmt->execute([$projectId, $order, $title, $details]);
    }

    public static function delete(int $stepId): void
    {
        $db = Database::getConnection();
        $db->prepare('DELETE FROM student_steps WHERE step_id = ?')->execute([$stepId]);
        $db->prepare('DELETE FROM project_steps WHERE id = ?')->execute([$stepId]);
    }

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
