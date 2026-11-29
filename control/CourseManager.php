<?php
/**
 * CourseManager (Control class)
 * Controls Browse Courses, Enroll in Course (free / paid), Watch Lesson and Get Certificate,
 * and the admin's Manage Courses.
 */
require_once __DIR__ . '/../entity/Course.php';
require_once __DIR__ . '/../entity/Lesson.php';
require_once __DIR__ . '/../entity/Enrollment.php';
require_once __DIR__ . '/../entity/Coupon.php';

class CourseManager
{
    public function getCatalog(array $filters): array
    {
        return Course::search($filters);
    }

    public function getCourse(int $id, bool $includeHidden = false): ?Course
    {
        $c = Course::findById($id);
        return ($c && ($c->published || $includeHidden)) ? $c : null;
    }

    public function getLessons(int $courseId): array
    {
        return Lesson::findByCourse($courseId);
    }

    public function isEnrolled(Student $s, int $courseId): bool
    {
        return Enrollment::find($s->id, $courseId) !== null;
    }

    /** Price after the coupon. Returns [final price, discount %, error message]. */
    public function applyCoupon(Course $course, string $code): array
    {
        if (trim($code) === '') {
            return [$course->price, 0, ''];
        }
        $discount = Coupon::discount($code);
        if ($discount === null) {
            return [$course->price, 0, 'This coupon code is not valid.'];
        }
        return [round($course->price * (100 - $discount) / 100, 2), $discount, ''];
    }

    /**
     * Enrolls the student. A free course is enrolled directly; a paid course needs the demo payment
     * to be confirmed ($confirmPayment = true). Returns an error message or '' on success.
     */
    public function enroll(Student $s, Course $course, string $coupon = '', bool $confirmPayment = false): string
    {
        if ($this->isEnrolled($s, $course->id)) {
            return 'You are already enrolled in this course.';
        }
        [$price, , $error] = $this->applyCoupon($course, $coupon);
        if ($error !== '') {
            return $error;
        }
        if ($price > 0 && !$confirmPayment) {
            return 'Please confirm the payment to enroll.';
        }
        Enrollment::add($s->id, $course->id, $price, strtoupper(trim($coupon)));
        return '';
    }

    /** Returns the lesson if the student is allowed to watch it (enrolled), otherwise null. */
    public function getLessonForStudent(Student $s, int $lessonId): ?Lesson
    {
        $lesson = Lesson::findById($lessonId);
        return ($lesson && $this->isEnrolled($s, $lesson->courseId)) ? $lesson : null;
    }

    public function getDoneLessons(Student $s, int $courseId): array
    {
        return Enrollment::doneLessonIds($s->id, $courseId);
    }

    /** Course progress in percent. */
    public function getProgress(Student $s, int $courseId): int
    {
        $total = count(Lesson::findByCourse($courseId));
        return $total ? (int) round(count($this->getDoneLessons($s, $courseId)) * 100 / $total) : 0;
    }

    /**
     * Marks a lesson as watched (or not). When all lessons are watched the course is completed
     * and a certificate code is created. Returns the certificate code or ''.
     */
    public function completeLesson(Student $s, Lesson $lesson, bool $done): string
    {
        Enrollment::markLesson($s->id, $lesson->id, $done);
        if ($this->getProgress($s, $lesson->courseId) === 100) {
            return Enrollment::complete($s->id, $lesson->courseId);
        }
        return '';
    }

    public function getMyCourses(Student $s): array
    {
        return Enrollment::findByStudent($s->id);
    }

    public function getCertificate(string $code): ?array
    {
        return Enrollment::findByCertificate($code);
    }

    // ---------------------------------------------------------------- admin

    /** Adds or updates a course. Returns the errors. */
    public function saveCourse(array $in, ?int $id = null): array
    {
        $errors = [];
        if (strlen(trim($in['title'] ?? '')) < 3) $errors[] = 'Title must be at least 3 characters.';
        if (trim($in['description'] ?? '') === '') $errors[] = 'Please write a description.';
        if (trim($in['category'] ?? '') === '') $errors[] = 'Please write a category.';
        if (!in_array($in['level'] ?? '', AccountManager::LEVELS, true)) $errors[] = 'Please choose a level.';
        if (!is_numeric($in['price'] ?? '') || (float) $in['price'] < 0) $errors[] = 'Price must be 0 or more.';
        if ($errors) return $errors;
        $c = $id ? Course::findById($id) : new Course();
        $c->title = trim($in['title']);
        $c->description = trim($in['description']);
        $c->category = trim($in['category']);
        $c->level = $in['level'];
        $c->instructor = trim($in['instructor'] ?? '') ?: 'DevPath';
        $c->price = round((float) $in['price'], 2);
        $c->published = !empty($in['published']);
        $c->save();
        return [];
    }

    public function deleteCourse(int $id): void
    {
        Course::delete($id);
    }

    /** Reads the video id from a YouTube link (watch?v=, youtu.be/, embed/) or a plain id. */
    public static function youtubeId(string $url): ?string
    {
        $url = trim($url);
        if (preg_match('~^[A-Za-z0-9_-]{11}$~', $url)) return $url;
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) return $m[1];
        return null;
    }

    /** Adds a lesson from a YouTube link with optional start and end minutes. */
    public function addLesson(int $courseId, array $in): array
    {
        $errors = [];
        $video = self::youtubeId($in['youtube'] ?? '');
        $start = (int) round(((float) ($in['start_min'] ?? 0)) * 60);
        $end = (int) round(((float) ($in['end_min'] ?? 0)) * 60);
        if (strlen(trim($in['title'] ?? '')) < 2) $errors[] = 'Please write the lesson title.';
        if ($video === null) $errors[] = 'Please paste a valid YouTube link.';
        if ($end !== 0 && $end <= $start) $errors[] = 'End minute must be after the start minute.';
        if ($errors) return $errors;
        $l = new Lesson();
        $l->courseId = $courseId;
        $l->title = trim($in['title']);
        $l->youtubeId = $video;
        $l->startSec = $start;
        $l->endSec = $end;
        $l->save();
        return [];
    }

    public function deleteLesson(int $lessonId): void
    {
        Lesson::delete($lessonId);
    }

    public function getStats(): array
    {
        return Enrollment::stats();
    }
}
