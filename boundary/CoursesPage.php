<?php
/**
 * CoursesPage (Boundary class)
 * The course catalog with search and filters (level, category, free / paid).
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/CourseManager.php';

class CoursesPage
{
    public function handle(): void
    {
        $manager = new CourseManager();
        $f = [
            'q'        => trim($_GET['q'] ?? ''),
            'level'    => in_array($_GET['level'] ?? '', AccountManager::LEVELS, true) ? $_GET['level'] : '',
            'category' => in_array($_GET['category'] ?? '', Course::categories(), true) ? $_GET['category'] : '',
            'price'    => in_array($_GET['price'] ?? '', ['free', 'paid'], true) ? $_GET['price'] : '',
        ];
        $courses = $manager->getCatalog($f);
        $student = (new AccountManager())->currentStudent();

        Page::header('Courses', 'courses');
        echo '<h1>Video courses</h1><p class="muted">Learn step by step with video lessons, then get a certificate.</p>';
        echo '<form class="filters" method="get"><input type="hidden" name="page" value="courses">';
        echo '<input name="q" placeholder="Search courses" value="' . Page::e($f['q']) . '">';
        echo '<select name="level">' . Page::options(AccountManager::LEVELS, $f['level'], 'All levels') . '</select>';
        echo '<select name="category">' . Page::options(Course::categories(), $f['category'], 'All categories') . '</select>';
        echo '<select name="price">' . Page::options(['free' => 'Free', 'paid' => 'Paid'], $f['price'], 'Free & paid') . '</select>';
        echo '<button class="btn small" type="submit">Filter</button></form>';

        if (!$courses) {
            echo '<p class="muted">No courses found.</p>';
        }
        echo '<div class="grid">';
        foreach ($courses as $c) {
            $enrolled = $student && $manager->isEnrolled($student, $c->id);
            echo '<a class="card course" href="index.php?page=course&id=' . $c->id . '">';
            echo '<div class="thumb" style="background-image:url(https://i.ytimg.com/vi/' . Page::e($c->thumbnail) . '/hqdefault.jpg)">';
            echo '<span class="price ' . ($c->isFree() ? 'free' : '') . '">' . Page::price($c->price) . '</span></div>';
            echo '<span class="level ' . strtolower($c->level) . '">' . Page::e($c->level) . '</span> <span class="tag">' . Page::e($c->category) . '</span>';
            echo '<h3>' . Page::e($c->title) . '</h3><p class="muted small">' . Page::e($c->description) . '</p>';
            echo '<p class="small">' . $c->lessonsCount . ' lessons &middot; by ' . Page::e($c->instructor)
                . ($enrolled ? ' &middot; <b class="ok-text">Enrolled</b>' : '') . '</p></a>';
        }
        echo '</div>';
        Page::footer();
    }
}
