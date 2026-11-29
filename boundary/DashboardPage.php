<?php
/**
 * DashboardPage (Boundary class)
 * The student's home page: points, badges, courses and projects in progress, and suggestions.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/CourseManager.php';
require_once __DIR__ . '/../control/ProjectManager.php';
require_once __DIR__ . '/../control/RewardManager.php';

class DashboardPage
{
    public function handle(): void
    {
        $s = Page::requireStudent();
        $courses = (new CourseManager())->getMyCourses($s);
        $projects = (new ProjectManager())->getMyProjects($s);
        $rewards = new RewardManager();
        $points = $rewards->getPoints($s);
        $badges = $rewards->getBadges($s);

        Page::header('Dashboard', 'dashboard');
        echo '<h1>Hi, ' . Page::e(explode(' ', $s->fullName)[0]) . ' 👋</h1>';
        echo '<p class="muted">' . Page::e($s->major) . ' &middot; Level: <b>' . Page::e($s->skillLevel) . '</b></p>';
        if ($s->quizScore === null) {
            echo '<div class="alert info">Not sure about your level? <a href="index.php?page=quiz"><b>Take the 2-minute placement quiz</b></a> and we will set it for you.</div>';
        }
        $doneCourses = count(array_filter($courses, fn($c) => $c['completed_at']));
        $doneProjects = count(array_filter($projects, fn($p) => $p['status'] === 'Completed'));
        echo '<div class="stats">';
        foreach ([[$points, 'Points'], [count($courses), 'Courses'], [$doneCourses, 'Certificates'],
                  [count($projects), 'Projects'], [$doneProjects, 'Projects done']] as [$n, $label]) {
            echo '<div class="stat"><b>' . $n . '</b><span>' . $label . '</span></div>';
        }
        echo '</div>';

        echo '<div class="two">';
        echo '<section class="card"><h2>Continue learning</h2>';
        if (!$courses) {
            echo '<p class="muted">You have no courses yet.</p><a class="btn small" href="index.php?page=courses">Browse courses</a>';
        }
        foreach ($courses as $c) {
            $pct = $c['total'] ? (int) round($c['done'] * 100 / $c['total']) : 0;
            echo '<div class="row-item"><a href="index.php?page=course&id=' . (int) $c['id'] . '"><b>' . Page::e($c['title']) . '</b></a>';
            echo Page::bar($pct) . '<small class="muted">' . (int) $c['done'] . ' of ' . (int) $c['total'] . ' lessons &middot; ' . $pct . '%'
                . ($c['certificate_code'] ? ' &middot; <a href="index.php?page=certificate&code=' . Page::e($c['certificate_code']) . '">🎓 Certificate</a>' : '') . '</small></div>';
        }
        echo '</section>';

        echo '<section class="card"><h2>My projects</h2>';
        if (!$projects) {
            echo '<p class="muted">You have no projects yet.</p><a class="btn small" href="index.php?page=projects">Choose a project</a>';
        }
        foreach ($projects as $p) {
            $pct = $p['total_steps'] ? (int) round($p['done_steps'] * 100 / $p['total_steps']) : 0;
            echo '<div class="row-item"><a href="index.php?page=progress&project=' . (int) $p['project_id'] . '"><b>' . Page::e($p['title']) . '</b></a>';
            echo Page::bar($pct) . '<small class="muted">' . (int) $p['done_steps'] . ' of ' . (int) $p['total_steps'] . ' steps &middot; ' . Page::e($p['status']) . '</small></div>';
        }
        echo '</section></div>';

        echo '<section class="card"><h2>Badges</h2><div class="badges">';
        if (!$badges) {
            echo '<p class="muted">Finish a lesson or a project step to earn your first badge.</p>';
        }
        foreach ($badges as [$icon, $name, $desc]) {
            echo '<div class="badge" title="' . Page::e($desc) . '"><span>' . $icon . '</span>' . Page::e($name) . '</div>';
        }
        echo '</div></section>';
        Page::footer();
    }
}
