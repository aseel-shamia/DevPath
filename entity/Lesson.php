<?php
/**
 * Lesson (Entity class)
 * One video lesson of a course. It plays a YouTube video from start_sec to end_sec.
 */
require_once __DIR__ . '/../data/Database.php';

class Lesson
{
    public ?int $id = null;
    public int $courseId = 0;
    public int $order = 0;
    public string $title = '';
    public string $youtubeId = '';
    public int $startSec = 0;
    public int $endSec = 0;

    /** Length of the lesson in minutes. */
    public function minutes(): int
    {
        return $this->endSec > $this->startSec ? (int) ceil(($this->endSec - $this->startSec) / 60) : 0;
    }

    public static function findByCourse(int $courseId): array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM lessons WHERE course_id = ? ORDER BY lesson_order');
        $stmt->execute([$courseId]);
        return array_map([self::class, 'fromRow'], $stmt->fetchAll());
    }

    public static function findById(int $id): ?Lesson
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM lessons WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Adds the lesson at the end of the course. */
    public function save(): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('SELECT COALESCE(MAX(lesson_order), 0) + 1 FROM lessons WHERE course_id = ?');
        $stmt->execute([$this->courseId]);
        $this->order = (int) $stmt->fetchColumn();
        $stmt = $db->prepare('INSERT INTO lessons (course_id, lesson_order, title, youtube_id, start_sec, end_sec)
                              VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$this->courseId, $this->order, $this->title, $this->youtubeId, $this->startSec, $this->endSec]);
        $this->id = (int) $db->lastInsertId();
    }

    public static function delete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM lessons WHERE id = ?');
        $stmt->execute([$id]);
    }

    private static function fromRow(array $row): Lesson
    {
        $l = new Lesson();
        $l->id = (int) $row['id'];
        $l->courseId = (int) $row['course_id'];
        $l->order = (int) $row['lesson_order'];
        $l->title = $row['title'];
        $l->youtubeId = $row['youtube_id'];
        $l->startSec = (int) $row['start_sec'];
        $l->endSec = (int) $row['end_sec'];
        return $l;
    }
}
