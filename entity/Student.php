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
    public string $bio = '';
    public string $github = '';
    public string $skills = '';
    public ?int $quizScore = null;
    public string $createdAt = '';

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

    /** Saves the changes of the profile (name, major, level, bio, GitHub, skills, quiz score). */
    public function update(): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE students SET full_name = ?, major = ?, skill_level = ?, bio = ?, github = ?, skills = ?, quiz_score = ?
             WHERE id = ?');
        $stmt->execute([$this->fullName, $this->major, $this->skillLevel, $this->bio, $this->github,
                        $this->skills, $this->quizScore, $this->id]);
    }

    /** Saves a new password hash. */
    public function updatePassword(string $hash): void
    {
        $this->passwordHash = $hash;
        $stmt = Database::getConnection()->prepare('UPDATE students SET password_hash = ? WHERE id = ?');
        $stmt->execute([$hash, $this->id]);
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

    /** Returns all students with the number of their courses and projects (for the admin). */
    public static function findAllWithStats(): array
    {
        return Database::getConnection()->query(
            'SELECT s.id, s.full_name, s.email, s.major, s.skill_level, s.created_at,
                    (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id) AS courses,
                    (SELECT COUNT(*) FROM student_projects sp WHERE sp.student_id = s.id) AS projects
             FROM students s ORDER BY s.created_at DESC')->fetchAll();
    }

    public static function count(): int
    {
        return (int) Database::getConnection()->query('SELECT COUNT(*) FROM students')->fetchColumn();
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
        $s->bio = $row['bio'] ?? '';
        $s->github = $row['github'] ?? '';
        $s->skills = $row['skills'] ?? '';
        $s->quizScore = isset($row['quiz_score']) ? (int) $row['quiz_score'] : null;
        $s->createdAt = $row['created_at'];
        return $s;
    }
}
