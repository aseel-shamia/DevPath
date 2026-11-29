<?php
/**
 * AdminStudentsPage (Boundary class)
 * The admin sees the list of students and their activity.
 */
require_once __DIR__ . '/Page.php';

class AdminStudentsPage
{
    public function handle(): void
    {
        Page::requireAdmin();
        $rows = Student::findAllWithStats();
        Page::header('Students', 'admin_students');
        echo '<h1>Students (' . count($rows) . ')</h1><section class="card"><div class="table-wrap"><table>';
        echo '<tr><th>Name</th><th>Email</th><th>Major</th><th>Level</th><th>Courses</th><th>Projects</th><th>Joined</th><th></th></tr>';
        foreach ($rows as $r) {
            echo '<tr><td>' . Page::e($r['full_name']) . '</td><td>' . Page::e($r['email']) . '</td><td>' . Page::e($r['major']) . '</td><td>' . Page::e($r['skill_level'])
                . '</td><td>' . (int) $r['courses'] . '</td><td>' . (int) $r['projects'] . '</td><td>' . Page::e(substr($r['created_at'], 0, 10))
                . '</td><td><a href="index.php?page=portfolio&id=' . (int) $r['id'] . '">Portfolio</a></td></tr>';
        }
        echo '</table></div></section>';
        Page::footer();
    }
}
