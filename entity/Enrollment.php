<?php
/**
 * Enrollment (Entity class)
 * Links a student with a course: payment, finished lessons, completion and certificate.
 */
require_once __DIR__ . '/../data/Database.php';

class Enrollment
{
    public static function add(int $studentId, int $courseId, float $paid, string $coupon): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO enrollments (student_id, course_id, paid_amount, coupon, enrolled_at) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$studentId, $courseId, $paid, $coupon, date('Y-m-d H:i:s')]);
    }

    public static function find(int $studentId, int $courseId): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM enrollments WHERE student_id = ? AND course_id = ?');
        $stmt->execute([$studentId, $courseId]);
        return $stmt->fetch() ?: null;
    }

    /** Courses of the student with the number of lessons and finished lessons. */
    public static function findByStudent(int $studentId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT c.id, c.title, c.level, c.category, e.enrolled_at, e.completed_at, e.certificate_code,
                    (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS total,
                    (SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id = lp.lesson_id
                      WHERE lp.student_id = e.student_id AND l.course_id = c.id) AS done
             FROM enrollments e JOIN courses c ON c.id = e.course_id
             WHERE e.student_id = ? ORDER BY e.enrolled_at DESC');
        $stmt->execute([$studentId]);
        return $stmt->fetchAll();
    }

    public static function markLesson(int $studentId, int $lessonId, bool $done): void
    {
        $db = Database::getConnection();
        if ($done) {
            $stmt = $db->prepare('INSERT OR IGNORE INTO lesson_progress (student_id, lesson_id, done_at) VALUES (?, ?, ?)');
            $stmt->execute([$studentId, $lessonId, date('Y-m-d H:i:s')]);
        } else {
            $stmt = $db->prepare('DELETE FROM lesson_progress WHERE student_id = ? AND lesson_id = ?');
            $stmt->execute([$studentId, $lessonId]);
        }
    }

    public static function doneLessonIds(int $studentId, int $courseId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT lp.lesson_id FROM lesson_progress lp JOIN lessons l ON l.id = lp.lesson_id
             WHERE lp.student_id = ? AND l.course_id = ?');
        $stmt->execute([$studentId, $courseId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Saves that the course is completed and gives it a certificate code. */
    public static function complete(int $studentId, int $courseId): string
    {
        $row = self::find($studentId, $courseId);
        if ($row && $row['certificate_code']) {
            return $row['certificate_code'];
        }
        $code = strtoupper(substr(bin2hex(random_bytes(8)), 0, 10));
        $stmt = Database::getConnection()->prepare(
            'UPDATE enrollments SET completed_at = ?, certificate_code = ? WHERE student_id = ? AND course_id = ?');
        $stmt->execute([date('Y-m-d H:i:s'), $code, $studentId, $courseId]);
        return $code;
    }

    /** Finds a certificate by its code (for the public verify page). */
    public static function findByCertificate(string $code): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT e.*, s.full_name, c.title, c.instructor,
                    (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lessons
             FROM enrollments e JOIN students s ON s.id = e.student_id JOIN courses c ON c.id = e.course_id
             WHERE e.certificate_code = ?');
        $stmt->execute([strtoupper(trim($code))]);
        return $stmt->fetch() ?: null;
    }

    /** Numbers for the admin dashboard. */
    public static function stats(): array
    {
        $db = Database::getConnection();
        return [
            'enrollments'  => (int) $db->query('SELECT COUNT(*) FROM enrollments')->fetchColumn(),
            'certificates' => (int) $db->query('SELECT COUNT(*) FROM enrollments WHERE certificate_code IS NOT NULL')->fetchColumn(),
            'revenue'      => (float) $db->query('SELECT COALESCE(SUM(paid_amount), 0) FROM enrollments')->fetchColumn(),
            'lessons_done' => (int) $db->query('SELECT COUNT(*) FROM lesson_progress')->fetchColumn(),
            'top' => $db->query('SELECT c.title, COUNT(e.student_id) AS students FROM courses c
                                 LEFT JOIN enrollments e ON e.course_id = c.id GROUP BY c.id
                                 ORDER BY students DESC, c.title LIMIT 5')->fetchAll(),
        ];
    }
}
