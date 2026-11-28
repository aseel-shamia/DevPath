<?php
/**
 * Project (Entity class)
 * A practical project that a student can choose and work on.
 */
require_once __DIR__ . '/../data/Database.php';

class Project
{
    public int $id;
    public string $title;
    public string $description;
    public string $level;
    public string $technologies;
    public int $stepsCount;

    /** Returns all projects. */
    public static function findAll(): array
    {
        $rows = Database::getConnection()->query('SELECT * FROM projects ORDER BY id')->fetchAll();
        return array_map([self::class, 'fromRow'], $rows);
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
        return $p;
    }
}
