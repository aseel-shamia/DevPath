<?php
/**
 * LessonPage (Boundary class)
 * Plays a video lesson, lets the student mark it as watched and move to the next lesson.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/CourseManager.php';

class LessonPage
{
    public function handle(): void
    {
        $student = Page::requireStudent();
        $manager = new CourseManager();
        $lesson = $manager->getLessonForStudent($student, (int) ($_GET['id'] ?? 0));
        if ($lesson === null) {                     // not enrolled or wrong lesson
            Page::go('index.php?page=courses', 'Please enroll in the course to watch its lessons.');
        }
        $lessons = $manager->getLessons($lesson->courseId);
        $ids = array_map(fn(Lesson $l) => $l->id, $lessons);
        $pos = array_search($lesson->id, $ids, true);
        $next = $lessons[$pos + 1] ?? null;
        $prev = $lessons[$pos - 1] ?? null;

        if (Page::isPost()) {
            $done = ($_POST['done'] ?? '') === '1';
            $code = $manager->completeLesson($student, $lesson, $done);
            if ($code !== '') {
                Page::go('index.php?page=certificate&code=' . $code, 'Congratulations! You finished the course and earned a certificate.');
            }
            Page::go('index.php?page=lesson&id=' . ($done && $next ? $next->id : $lesson->id));
        }
        $course = $manager->getCourse($lesson->courseId, true);
        $doneIds = $manager->getDoneLessons($student, $lesson->courseId);
        $isDone = in_array($lesson->id, $doneIds, true);
        $pct = $manager->getProgress($student, $lesson->courseId);

        Page::header($lesson->title, 'courses');
        echo '<p><a href="index.php?page=course&id=' . $course->id . '">&larr; ' . Page::e($course->title) . '</a></p>';
        echo '<div class="player-layout"><div>';
        $src = 'https://www.youtube-nocookie.com/embed/' . Page::e($lesson->youtubeId) . '?rel=0&start=' . $lesson->startSec
            . ($lesson->endSec ? '&end=' . $lesson->endSec : '');
        echo '<div class="player"><iframe src="' . $src . '" title="' . Page::e($lesson->title) . '" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe></div>';
        echo '<h1 class="lesson-title">' . $lesson->order . '. ' . Page::e($lesson->title) . '</h1>';
        echo '<p class="muted small">Video by ' . Page::e($course->instructor) . ' on YouTube &middot; ' . $lesson->minutes() . ' min</p>';
        echo '<div class="lesson-actions">';
        if ($prev) echo '<a class="btn small ghost" href="index.php?page=lesson&id=' . $prev->id . '">&larr; Previous</a>';
        echo '<form method="post" action="index.php?page=lesson&id=' . $lesson->id . '">' . Page::csrfField();
        echo '<input type="hidden" name="done" value="' . ($isDone ? '0' : '1') . '">';
        echo '<button class="btn small' . ($isDone ? ' ghost' : '') . '" type="submit">' . ($isDone ? '&#10003; Watched (undo)' : 'Mark as watched' . ($next ? ' & next' : '')) . '</button></form>';
        if ($next) echo '<a class="btn small ghost" href="index.php?page=lesson&id=' . $next->id . '">Next &rarr;</a>';
        echo '</div></div>';

        echo '<aside class="card"><b>Course progress: ' . $pct . '%</b>' . Page::bar($pct) . '<ol class="lessons compact">';
        foreach ($lessons as $l) {
            $d = in_array($l->id, $doneIds, true);
            echo '<li class="' . ($d ? 'done ' : '') . ($l->id === $lesson->id ? 'current' : '') . '"><span class="dot">' . ($d ? '&#10003;' : $l->order) . '</span>';
            echo '<a href="index.php?page=lesson&id=' . $l->id . '">' . Page::e($l->title) . '</a></li>';
        }
        echo '</ol></aside></div>';
        Page::footer();
    }
}
