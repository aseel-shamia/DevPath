<?php
/**
 * AdminDashboardPage (Boundary class)
 * The admin's home page with the main numbers of the platform.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/CourseManager.php';
require_once __DIR__ . '/../control/ProjectManager.php';

class AdminDashboardPage
{
    public function handle(): void
    {
        $admin = Page::requireAdmin();
        $stats = (new CourseManager())->getStats();
        Page::header('Admin', 'admin');
        echo '<h1>Admin dashboard</h1><p class="muted">Welcome, ' . Page::e($admin->name) . '.</p>';
        echo '<div class="stats">';
        $cards = [[Student::count(), 'Students'], [count(Course::search(['all' => true])), 'Courses'],
                  [count((new ProjectManager())->getAllProjects()), 'Projects'], [$stats['enrollments'], 'Enrollments'],
                  [$stats['lessons_done'], 'Lessons watched'], [$stats['certificates'], 'Certificates'],
                  ['$' . number_format($stats['revenue'], 2), 'Revenue (demo)']];
        foreach ($cards as [$n, $label]) {
            echo '<div class="stat"><b>' . Page::e($n) . '</b><span>' . $label . '</span></div>';
        }
        echo '</div><section class="card"><h2>Most popular courses</h2><table><tr><th>Course</th><th>Students</th></tr>';
        foreach ($stats['top'] as $row) {
            echo '<tr><td>' . Page::e($row['title']) . '</td><td>' . (int) $row['students'] . '</td></tr>';
        }
        echo '</table></section>';
        echo '<div class="quick"><a class="btn small" href="index.php?page=admin_courses">Manage courses</a> '
            . '<a class="btn small" href="index.php?page=admin_projects">Manage projects</a> '
            . '<a class="btn small" href="index.php?page=admin_internships">Manage internships</a> '
            . '<a class="btn small ghost" href="index.php?page=admin_students">Students</a></div>';
        Page::footer();
    }
}
