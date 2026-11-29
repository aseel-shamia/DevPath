<?php
/**
 * CoursePage (Boundary class)
 * Shows one course with its lessons. Free courses are enrolled with one click,
 * paid courses go to the checkout page.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/CourseManager.php';

class CoursePage
{
    public function handle(): void
    {
        $manager = new CourseManager();
        $course = $manager->getCourse((int) ($_GET['id'] ?? 0));
        if ($course === null) {
            Page::go('index.php?page=courses');
        }
        $student = (new AccountManager())->currentStudent();
        $errors = [];
        if (Page::isPost()) {
            $student = Page::requireStudent();
            if ($course->isFree()) {
                $err = $manager->enroll($student, $course);
                if ($err === '') {
                    $first = $manager->getLessons($course->id)[0] ?? null;
                    Page::go($first ? 'index.php?page=lesson&id=' . $first->id : 'index.php?page=course&id=' . $course->id,
                             'You are enrolled in "' . $course->title . '". Enjoy learning!');
                }
                $errors[] = $err;
            } else {
                Page::go('index.php?page=checkout&id=' . $course->id);
            }
        }
        $lessons = $manager->getLessons($course->id);
        $enrolled = $student && $manager->isEnrolled($student, $course->id);
        $done = $enrolled ? $manager->getDoneLessons($student, $course->id) : [];
        $minutes = array_sum(array_map(fn(Lesson $l) => $l->minutes(), $lessons));

        Page::header($course->title, 'courses');
        echo '<p><a href="index.php?page=courses">&larr; All courses</a></p>';
        Page::messages($errors);
        echo '<div class="course-head card"><div>';
        echo '<span class="level ' . strtolower($course->level) . '">' . Page::e($course->level) . '</span> <span class="tag">' . Page::e($course->category) . '</span>';
        echo '<h1>' . Page::e($course->title) . '</h1><p>' . Page::e($course->description) . '</p>';
        echo '<p class="muted small">' . count($lessons) . ' lessons &middot; about ' . round($minutes / 60, 1) . ' hours &middot; Video by '
            . Page::e($course->instructor) . ' &middot; Certificate when you finish</p>';
        if ($enrolled) {
            $pct = $manager->getProgress($student, $course->id);
            echo Page::bar($pct) . '<p class="small">Your progress: <b>' . $pct . '%</b></p>';
            $next = array_values(array_filter($lessons, fn(Lesson $l) => !in_array($l->id, $done, true)))[0] ?? $lessons[0] ?? null;
            if ($next) {
                echo '<a class="btn small" href="index.php?page=lesson&id=' . $next->id . '">' . ($pct ? 'Continue learning' : 'Start course') . '</a>';
            }
            $e = Enrollment::find($student->id, $course->id);
            if ($e && $e['certificate_code']) {
                echo ' <a class="btn small ghost" href="index.php?page=certificate&code=' . Page::e($e['certificate_code']) . '">🎓 View certificate</a>';
            }
        } else {
            echo '<p class="big-price">' . Page::price($course->price) . '</p>';
            if ($student) {
                echo '<form method="post" action="index.php?page=course&id=' . $course->id . '">' . Page::csrfField();
                echo '<button class="btn small" type="submit">' . ($course->isFree() ? 'Enroll for free' : 'Buy course') . '</button></form>';
            } else {
                echo '<a class="btn small" href="index.php?page=login">Log in to enroll</a>';
            }
        }
        echo '</div><div class="video-preview"><iframe src="https://www.youtube-nocookie.com/embed/' . Page::e($course->thumbnail)
            . '?rel=0" title="Course preview" allowfullscreen loading="lazy"></iframe></div></div>';

        echo '<section class="card"><h2>Lessons</h2><ol class="lessons">';
        foreach ($lessons as $l) {
            $isDone = in_array($l->id, $done, true);
            echo '<li class="' . ($isDone ? 'done' : '') . '"><span class="dot">' . ($isDone ? '&#10003;' : $l->order) . '</span>';
            echo $enrolled ? '<a href="index.php?page=lesson&id=' . $l->id . '">' . Page::e($l->title) . '</a>' : '<span>' . Page::e($l->title) . '</span> <span class="muted small">&#128274;</span>';
            echo '<span class="muted small right">' . $l->minutes() . ' min</span></li>';
        }
        echo '</ol></section>';
        Page::footer();
    }
}
