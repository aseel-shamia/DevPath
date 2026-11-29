<?php
/**
 * AdminCoursesPage (Boundary class)
 * The admin adds, edits and deletes courses and their YouTube lessons.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/CourseManager.php';

class AdminCoursesPage
{
    public function handle(): void
    {
        Page::requireAdmin();
        $m = new CourseManager();
        $editId = (int) ($_GET['edit'] ?? 0);
        $errors = [];
        if ($editId && $m->getCourse($editId, true) === null) {      // wrong course id in the link
            Page::go('index.php?page=admin_courses');
        }
        if (Page::isPost()) {
            $action = $_POST['action'] ?? '';
            if (in_array($action, ['update_course', 'add_lesson', 'delete_lesson'], true) && !$editId) {
                Page::go('index.php?page=admin_courses');
            }
            if ($action === 'add_course') {
                $errors = $m->saveCourse($_POST);
                if (!$errors) Page::go('index.php?page=admin_courses', 'The course was added. Click "Edit" to add its lessons.');
            } elseif ($action === 'update_course') {
                $errors = $m->saveCourse($_POST, $editId);
                if (!$errors) Page::go('index.php?page=admin_courses&edit=' . $editId, 'The course was saved.');
            } elseif ($action === 'delete_course') {
                $m->deleteCourse((int) $_POST['id']);
                Page::go('index.php?page=admin_courses', 'The course was deleted.');
            } elseif ($action === 'add_lesson') {
                $errors = $m->addLesson($editId, $_POST);
                if (!$errors) Page::go('index.php?page=admin_courses&edit=' . $editId, 'The lesson was added.');
            } elseif ($action === 'delete_lesson') {
                $m->deleteLesson((int) $_POST['lesson_id']);
                Page::go('index.php?page=admin_courses&edit=' . $editId, 'The lesson was deleted.');
            }
        }
        $course = $editId ? $m->getCourse($editId, true) : null;
        Page::header('Manage courses', 'admin_courses');
        Page::messages($errors);
        if ($course) {
            $this->editView($m, $course);
        } else {
            $this->listView();
        }
        Page::footer();
    }

    private function courseForm(?Course $c, string $action): void
    {
        $v = fn($k, $d) => Page::e($_POST[$k] ?? $d);
        echo '<form method="post" class="grid-form">' . Page::csrfField() . '<input type="hidden" name="action" value="' . $action . '">';
        echo '<label>Title<input name="title" value="' . $v('title', $c->title ?? '') . '" required></label>';
        echo '<label>Category<input name="category" placeholder="Web" value="' . $v('category', $c->category ?? '') . '" required></label>';
        echo '<label>Level<select name="level">' . Page::options(AccountManager::LEVELS, $_POST['level'] ?? ($c->level ?? '')) . '</select></label>';
        echo '<label>Price in $ (0 = free)<input type="number" step="0.01" min="0" name="price" value="' . $v('price', $c ? $c->price : '0') . '"></label>';
        echo '<label>Instructor / channel<input name="instructor" value="' . $v('instructor', $c->instructor ?? '') . '"></label>';
        echo '<label class="check-label"><input type="checkbox" name="published" value="1"' . (($c === null || $c->published) ? ' checked' : '') . '> Published (students can see it)</label>';
        echo '<label class="full">Description<textarea name="description" rows="3" required>' . $v('description', $c->description ?? '') . '</textarea></label>';
        echo '<button class="btn small" type="submit">' . ($c ? 'Save course' : 'Add course') . '</button></form>';
    }

    private function listView(): void
    {
        echo '<h1>Courses</h1><section class="card"><div class="table-wrap"><table><tr><th>Title</th><th>Level</th><th>Category</th><th>Price</th><th>Lessons</th><th>Status</th><th></th></tr>';
        foreach (Course::search(['all' => true]) as $c) {
            echo '<tr><td>' . Page::e($c->title) . '</td><td>' . Page::e($c->level) . '</td><td>' . Page::e($c->category) . '</td><td>' . Page::price($c->price)
                . '</td><td>' . $c->lessonsCount . '</td><td>' . ($c->published ? '<span class="tag ok">Published</span>' : '<span class="tag">Hidden</span>') . '</td>';
            echo '<td class="actions"><a class="btn small ghost" href="index.php?page=admin_courses&edit=' . $c->id . '">Edit</a>';
            echo '<form method="post" onsubmit="return confirm(\'Delete this course?\')">' . Page::csrfField()
                . '<input type="hidden" name="action" value="delete_course"><input type="hidden" name="id" value="' . $c->id . '">'
                . '<button class="btn small danger" type="submit">Delete</button></form></td></tr>';
        }
        echo '</table></div></section><section class="card"><h2>Add a course</h2>';
        $this->courseForm(null, 'add_course');
        echo '</section>';
    }

    private function editView(CourseManager $m, Course $c): void
    {
        echo '<p><a href="index.php?page=admin_courses">&larr; All courses</a></p><h1>Edit: ' . Page::e($c->title) . '</h1>';
        echo '<section class="card">';
        $this->courseForm($c, 'update_course');
        echo '</section><section class="card"><h2>Lessons</h2><div class="table-wrap"><table><tr><th>#</th><th>Title</th><th>Video</th><th>Minutes</th><th></th></tr>';
        foreach ($m->getLessons($c->id) as $l) {
            echo '<tr><td>' . $l->order . '</td><td>' . Page::e($l->title) . '</td><td><a href="https://youtu.be/' . Page::e($l->youtubeId) . '?t=' . $l->startSec
                . '" target="_blank" rel="noopener">' . Page::e($l->youtubeId) . '</a></td><td>' . $l->minutes() . '</td>';
            echo '<td><form method="post">' . Page::csrfField() . '<input type="hidden" name="action" value="delete_lesson">'
                . '<input type="hidden" name="lesson_id" value="' . $l->id . '"><button class="btn small danger" type="submit">Delete</button></form></td></tr>';
        }
        echo '</table></div><h3>Add a lesson</h3><form method="post" class="grid-form">' . Page::csrfField() . '<input type="hidden" name="action" value="add_lesson">';
        echo '<label>Lesson title<input name="title" value="' . Page::e($_POST['title'] ?? '') . '" required></label>';
        echo '<label>YouTube link<input name="youtube" placeholder="https://www.youtube.com/watch?v=..." value="' . Page::e($_POST['youtube'] ?? '') . '" required></label>';
        echo '<label>Start minute<input type="number" step="0.1" min="0" name="start_min" value="' . Page::e($_POST['start_min'] ?? '0') . '"></label>';
        echo '<label>End minute (0 = till the end)<input type="number" step="0.1" min="0" name="end_min" value="' . Page::e($_POST['end_min'] ?? '0') . '"></label>';
        echo '<button class="btn small" type="submit">Add lesson</button></form></section>';
    }
}
