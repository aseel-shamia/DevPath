<?php
/**
 * Student (Entity class)
 * Holds the data of one student and saves / loads it from the database.
 */
require_once __DIR__ . '/../data/Database.php';

class Student
{
    public ?int $id = null;
    public string $fullName = '';
    public string $email = '';
    public string $passwordHash = '';
    public string $major = '';
    public string $skillLevel = '';

    /** Saves a new student in the database and stores the new id. */
    public function save(): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare('INSERT INTO students (full_name, email, password_hash, major, skill_level, created_at)
                              VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$this->fullName, $this->email, $this->passwordHash,
                        $this->major, $this->skillLevel, date('Y-m-d H:i:s')]);
        $this->id = (int) $db->lastInsertId();
    }

    /** Finds a student by email. Returns null if no student has this email. */
    public static function findByEmail(string $email): ?Student
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM students WHERE email = ?');
        $stmt->execute([strtolower($email)]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Finds a student by id. */
    public static function findById(int $id): ?Student
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM students WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? self::fromRow($row) : null;
    }

    /** Builds a Student object from a database row. */
    private static function fromRow(array $row): Student
    {
        $s = new Student();
        $s->id = (int) $row['id'];
        $s->fullName = $row['full_name'];
        $s->email = $row['email'];
        $s->passwordHash = $row['password_hash'];
        $s->major = $row['major'];
        $s->skillLevel = $row['skill_level'];
        return $s;
    }
}
