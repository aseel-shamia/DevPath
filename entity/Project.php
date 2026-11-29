<?php
/**
 * Project (Entity class)
 * A practical project that a student can choose and work on.
 */
require_once __DIR__ . '/../data/Database.php';

class Project
{
    public ?int $id = null;
    public string $title = '';
    public string $description = '';
    public string $level = '';
    public string $technologies = '';
    public int $stepsCount = 0;
    public string $category = 'Web';

    /** Returns all projects. */
    public static function findAll(): array
    {
        $rows = Database::getConnection()->query('SELECT * FROM projects ORDER BY id')->fetchAll();
        return array_map([self::class, 'fromRow'], $rows);
    }

    /** Searches projects by words and/or level. */
    public static function search(string $q = '', string $level = ''): array
    {
        $sql = 'SELECT * FROM projects WHERE 1 = 1';
        $params = [];
        if ($q !== '') {
            $sql .= ' AND (title LIKE ? OR description LIKE ? OR technologies LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        if ($level !== '') {
            $sql .= ' AND level = ?';
            $params[] = $level;
        }
        $stmt = Database::getConnection()->prepare($sql . ' ORDER BY id');
        $stmt->execute($params);
        return array_map([self::class, 'fromRow'], $stmt->fetchAll());
    }

    /** Saves a new project. */
    public function save(): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('INSERT INTO projects (title, description, level, technologies, steps_count, category)
                              VALUES (?, ?, ?, ?, 0, ?)');
        $stmt->execute([$this->title, $this->description, $this->level, $this->technologies, $this->category]);
        $this->id = (int) $db->lastInsertId();
    }

    /** Deletes a project with its steps and the students' progress. */
    public static function delete(int $id): void
    {
        $db = Database::getConnection();
        $db->prepare('DELETE FROM student_steps WHERE step_id IN (SELECT id FROM project_steps WHERE project_id = ?)')->execute([$id]);
        $db->prepare('DELETE FROM project_steps WHERE project_id = ?')->execute([$id]);
        $db->prepare('DELETE FROM student_projects WHERE project_id = ?')->execute([$id]);
        $db->prepare('DELETE FROM projects WHERE id = ?')->execute([$id]);
    }

    /** Keeps steps_count equal to the real number of steps. */
    public static function refreshStepsCount(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE projects SET steps_count = (SELECT COUNT(*) FROM project_steps WHERE project_id = ?) WHERE id = ?');
        $stmt->execute([$id, $id]);
    }

    /** Returns the projects of one level (Beginner, Intermediate or Advanced). */
    public static function findByLevel(string $level): array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM projects WHERE level = ? ORDER BY id');
        $stmt->execute([$level]);
        return array_map([self::class, 'fromRow'], $stmt->fetchAll());
    }

    /** Finds one project by id. */
    public static function findById(int $id): ?Project
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM projects WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    private static function fromRow(array $row): Project
    {
        $p = new Project();
        $p->id = (int) $row['id'];
        $p->title = $row['title'];
        $p->description = $row['description'];
        $p->level = $row['level'];
        $p->technologies = $row['technologies'];
        $p->stepsCount = (int) $row['steps_count'];
        $p->category = $row['category'] ?? 'Web';
        return $p;
    }
}
