<?php
/**
 * ProjectsPage (Boundary class)
 * Shows the recommended projects and lets the student choose one.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/AccountManager.php';
require_once __DIR__ . '/../control/ProjectManager.php';

class ProjectsPage
{
    public function handle(): void
    {
        $student = (new AccountManager())->currentStudent();
        if ($student === null) {                 // only logged-in students can see this page
            header('Location: index.php?page=login');
            exit;
        }
        $manager = new ProjectManager();
        $message = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Page::checkCsrf()) {
            $message = $manager->chooseProject($student, (int) ($_POST['project_id'] ?? 0));
        }

        Page::header('Projects', $student->fullName);
        echo '<h1>Recommended for you</h1>';
        echo '<p class="muted">Projects for your level: <b>' . Page::e($student->skillLevel) . '</b> &middot; Major: '
            . Page::e($student->major) . '</p>';
        Page::messages([], $message);

        $mine = $manager->getMyProjects($student);
        if (!empty($mine)) {
            echo '<section class="card"><h2>My projects</h2><p class="muted small">Click a project to open its steps.</p>';
            echo '<table><tr><th>Project</th><th>Level</th><th>Progress</th><th>Status</th><th>Chosen on</th></tr>';
            foreach ($mine as $row) {
                $total = (int) $row['total_steps'];
                $pct = $total > 0 ? (int) round($row['done_steps'] * 100 / $total) : 0;
                $tagClass = $row['status'] === 'Completed' ? 'tag ok' : 'tag';
                echo '<tr><td><a href="index.php?page=progress&project=' . (int) $row['project_id'] . '">' . Page::e($row['title']) . '</a></td>'
                    . '<td>' . Page::e($row['level']) . '</td>'
                    . '<td><div class="bar mini"><div style="width:' . $pct . '%"></div></div> ' . $pct . '%</td>'
                    . '<td><span class="' . $tagClass . '">' . Page::e($row['status']) . '</span></td>'
                    . '<td>' . Page::e(substr($row['chosen_at'], 0, 10)) . '</td></tr>';
            }
            echo '</table></section>';
        }

        $this->grid($manager->getRecommendedProjects($student));
        echo '<h2 class="sub">Other projects</h2>';
        $this->grid($manager->getOtherProjects($student));
        Page::footer();
    }

    /** Prints projects as cards, each with a "Choose" button. */
    private function grid(array $projects): void
    {
        echo '<div class="grid">';
        foreach ($projects as $p) {
            echo '<article class="card project"><span class="level ' . strtolower($p->level) . '">' . Page::e($p->level) . '</span>';
            echo '<h3>' . Page::e($p->title) . '</h3><p>' . Page::e($p->description) . '</p>';
            echo '<p class="muted small">' . Page::e($p->technologies) . ' &middot; ' . $p->stepsCount . ' steps</p>';
            echo '<form method="post" action="index.php?page=projects">';
            echo '<input type="hidden" name="csrf" value="' . Page::csrfToken() . '">';
            echo '<input type="hidden" name="project_id" value="' . $p->id . '">';
            echo '<button class="btn small" type="submit">Choose project</button></form></article>';
        }
        echo '</div>';
    }
}
