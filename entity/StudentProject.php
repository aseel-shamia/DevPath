<?php
/**
 * StudentProject (Entity class)
 * Links a student with a project he/she chose, with its status.
 */
require_once __DIR__ . '/../data/Database.php';

class StudentProject
{
    /** Saves that the student chose this project. */
    public static function add(int $studentId, int $projectId): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO student_projects (student_id, project_id, status, chosen_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$studentId, $projectId, 'In Progress', date('Y-m-d H:i:s')]);
    }

    /** Checks if the student already chose this project. */
    public static function exists(int $studentId, int $projectId): bool
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT 1 FROM student_projects WHERE student_id = ? AND project_id = ?');
        $stmt->execute([$studentId, $projectId]);
        return (bool) $stmt->fetchColumn();
    }

    /** Returns the projects chosen by the student with their status. */
    public static function findByStudent(int $studentId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT p.title, p.level, sp.status, sp.chosen_at
             FROM student_projects sp JOIN projects p ON p.id = sp.project_id
             WHERE sp.student_id = ? ORDER BY sp.chosen_at DESC');
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }
}
