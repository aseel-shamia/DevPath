<?php
/**
 * StudentProject (Entity class)
 * Links a student with a project he/she chose, with its status.
 */
require_once __DIR__ . '/../data/Database.php';
require_once __DIR__ . '/ProjectStep.php';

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

    /** Returns the projects chosen by the student with their status and progress. */
    public static function findByStudent(int $studentId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT p.id AS project_id, p.title, p.level, p.technologies, sp.status, sp.chosen_at, sp.github_link,
                    (SELECT COUNT(*) FROM project_steps ps WHERE ps.project_id = p.id) AS total_steps,
                    (SELECT COUNT(*) FROM student_steps ss JOIN project_steps ps ON ps.id = ss.step_id
                      WHERE ss.student_id = sp.student_id AND ps.project_id = p.id) AS done_steps
             FROM student_projects sp JOIN projects p ON p.id = sp.project_id
             WHERE sp.student_id = ? ORDER BY sp.chosen_at DESC');
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    /** Returns the ids of the steps the student finished in this project. */
    public static function doneStepIds(int $studentId, int $projectId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT ss.step_id FROM student_steps ss JOIN project_steps ps ON ps.id = ss.step_id
             WHERE ss.student_id = ? AND ps.project_id = ?');
        $stmt->execute([$studentId, $projectId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Marks a step as done (or not done) for the student,
     * then returns the new progress percentage of the project.
     */
    public static function updateProgress(int $studentId, int $projectId, int $stepId, bool $done): int
    {
        $db = Database::getConnection();
        if ($done) {
            $stmt = $db->prepare('INSERT OR IGNORE INTO student_steps (student_id, step_id, done_at) VALUES (?, ?, ?)');
            $stmt->execute([$studentId, $stepId, date('Y-m-d H:i:s')]);
        } else {
            $stmt = $db->prepare('DELETE FROM student_steps WHERE student_id = ? AND step_id = ?');
            $stmt->execute([$studentId, $stepId]);
        }
        return self::getProgress($studentId, $projectId);
    }

    /** Returns the progress (0 - 100) of the student in this project. */
    public static function getProgress(int $studentId, int $projectId): int
    {
        $total = count(ProjectStep::findByProject($projectId));
        if ($total === 0) {
            return 0;
        }
        $done = count(self::doneStepIds($studentId, $projectId));
        return (int) round($done * 100 / $total);
    }

    /** Saves the GitHub link of the student's work on this project. */
    public static function setGithubLink(int $studentId, int $projectId, string $link): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE student_projects SET github_link = ? WHERE student_id = ? AND project_id = ?');
        $stmt->execute([$link, $studentId, $projectId]);
    }

    /** Changes the status of the project (In Progress / Completed). */
    public static function setStatus(int $studentId, int $projectId, string $status): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE student_projects SET status = ? WHERE student_id = ? AND project_id = ?');
        $stmt->execute([$status, $studentId, $projectId]);
    }
}
