<?php
/**
 * Course (Entity class)
 * A video course made of lessons. A course can be free (price 0) or paid.
 */
require_once __DIR__ . '/../data/Database.php';

class Course
{
    public ?int $id = null;
    public string $title = '';
    public string $description = '';
    public string $category = '';
    public string $level = '';
    public string $instructor = '';
    public float $price = 0;
    public bool $published = true;
    public int $lessonsCount = 0;
    public string $thumbnail = '';      // YouTube id of the first lesson

    public function isFree(): bool
    {
        return $this->price <= 0;
    }

    /**
     * Returns the courses that match the filters.
     * $filters: q (search words), level, category, price ('free' / 'paid'), all (true = include hidden courses)
     */
    public static function search(array $filters = []): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lessons_count,
                       (SELECT youtube_id FROM lessons l WHERE l.course_id = c.id ORDER BY lesson_order LIMIT 1) AS thumb
                FROM courses c WHERE 1 = 1';
        $params = [];
        if (empty($filters['all'])) {
            $sql .= ' AND c.published = 1';
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (c.title LIKE ? OR c.description LIKE ?)';
            $params[] = '%' . $filters['q'] . '%';
            $params[] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['level'])) {
            $sql .= ' AND c.level = ?';
            $params[] = $filters['level'];
        }
        if (!empty($filters['category'])) {
            $sql .= ' AND c.category = ?';
            $params[] = $filters['category'];
        }
        if (($filters['price'] ?? '') === 'free') {
            $sql .= ' AND c.price <= 0';
        } elseif (($filters['price'] ?? '') === 'paid') {
            $sql .= ' AND c.price > 0';
        }
        $stmt = Database::getConnection()->prepare($sql . ' ORDER BY c.price, c.id');
        $stmt->execute($params);
        return array_map([self::class, 'fromRow'], $stmt->fetchAll());
    }

    public static function findById(int $id): ?Course
    {
        $found = array_values(array_filter(self::search(['all' => true]), fn(Course $c) => $c->id === $id));
        return $found[0] ?? null;
    }

    /** Returns the list of categories used by the courses. */
    public static function categories(): array
    {
        return Database::getConnection()->query('SELECT DISTINCT category FROM courses ORDER BY category')
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Inserts a new course or updates an existing one. */
    public function save(): void
    {
        $db = Database::getConnection();
        if ($this->id === null) {
            $stmt = $db->prepare('INSERT INTO courses (title, description, category, level, instructor, price, published, created_at)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$this->title, $this->description, $this->category, $this->level, $this->instructor,
                            $this->price, (int) $this->published, date('Y-m-d H:i:s')]);
            $this->id = (int) $db->lastInsertId();
        } else {
            $stmt = $db->prepare('UPDATE courses SET title = ?, description = ?, category = ?, level = ?, instructor = ?,
                                  price = ?, published = ? WHERE id = ?');
            $stmt->execute([$this->title, $this->description, $this->category, $this->level, $this->instructor,
                            $this->price, (int) $this->published, $this->id]);
        }
    }

    public static function delete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM courses WHERE id = ?');
        $stmt->execute([$id]);
    }

    private static function fromRow(array $row): Course
    {
        $c = new Course();
        $c->id = (int) $row['id'];
        $c->title = $row['title'];
        $c->description = $row['description'];
        $c->category = $row['category'];
        $c->level = $row['level'];
        $c->instructor = $row['instructor'];
        $c->price = (float) $row['price'];
        $c->published = (bool) $row['published'];
        $c->lessonsCount = (int) ($row['lessons_count'] ?? 0);
        $c->thumbnail = $row['thumb'] ?? '';
        return $c;
    }
}
