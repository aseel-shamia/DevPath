<?php
/**
 * Internship (Entity class)
 * An internship or training opportunity.
 */
require_once __DIR__ . '/../data/Database.php';

class Internship
{
    public ?int $id = null;
    public string $title = '';
    public string $company = '';
    public string $field = '';
    public string $workType = '';
    public string $city = '';
    public bool $paid = false;
    public string $deadline = '';
    public string $applyLink = '';
    public string $description = '';

    /** Open opportunities (deadline not passed) that match the filters: field, work_type, q. */
    public static function findOpen(array $filters = [], bool $includeClosed = false): array
    {
        $sql = 'SELECT * FROM internships WHERE 1 = 1';
        $params = [];
        if (!$includeClosed) {
            $sql .= ' AND deadline >= ?';
            $params[] = date('Y-m-d');
        }
        foreach (['field' => 'field', 'work_type' => 'work_type'] as $key => $col) {
            if (!empty($filters[$key])) {
                $sql .= " AND $col = ?";
                $params[] = $filters[$key];
            }
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (title LIKE ? OR company LIKE ? OR description LIKE ?)';
            array_push($params, '%' . $filters['q'] . '%', '%' . $filters['q'] . '%', '%' . $filters['q'] . '%');
        }
        $stmt = Database::getConnection()->prepare($sql . ' ORDER BY deadline');
        $stmt->execute($params);
        return array_map([self::class, 'fromRow'], $stmt->fetchAll());
    }

    public static function findById(int $id): ?Internship
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM internships WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    public static function fields(): array
    {
        return Database::getConnection()->query('SELECT DISTINCT field FROM internships ORDER BY field')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function save(): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('INSERT INTO internships (title, company, field, work_type, city, paid, deadline, apply_link, description)
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$this->title, $this->company, $this->field, $this->workType, $this->city, (int) $this->paid,
                        $this->deadline, $this->applyLink, $this->description]);
        $this->id = (int) $db->lastInsertId();
    }

    public static function delete(int $id): void
    {
        $stmt = Database::getConnection()->prepare('DELETE FROM internships WHERE id = ?');
        $stmt->execute([$id]);
    }

    private static function fromRow(array $row): Internship
    {
        $i = new Internship();
        $i->id = (int) $row['id'];
        $i->title = $row['title'];
        $i->company = $row['company'];
        $i->field = $row['field'];
        $i->workType = $row['work_type'];
        $i->city = $row['city'];
        $i->paid = (bool) $row['paid'];
        $i->deadline = $row['deadline'];
        $i->applyLink = $row['apply_link'];
        $i->description = $row['description'];
        return $i;
    }
}
