<?php
/**
 * ProjectsPage (Boundary class)
 * Shows the recommended projects (with search) and lets the student choose one.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/ProjectManager.php';

class ProjectsPage
{
    public function handle(): void
    {
        $student = Page::requireStudent();       // only logged-in students can see this page
        $manager = new ProjectManager();
        $message = '';
        if (Page::isPost()) {
            $message = $manager->chooseProject($student, (int) ($_POST['project_id'] ?? 0));
        }
        $q = trim($_GET['q'] ?? '');
        $level = in_array($_GET['level'] ?? '', AccountManager::LEVELS, true) ? $_GET['level'] : '';

        Page::header('Projects', 'projects');
        echo '<h1>Projects</h1>';
        echo '<p class="muted">Projects for your level: <b>' . Page::e($student->skillLevel) . '</b> &middot; Major: '
            . Page::e($student->major) . '</p>';
        Page::messages([], $message);

        $mine = $manager->getMyProjects($student);
        if (!empty($mine)) {
            echo '<section class="card"><h2>My projects</h2><p class="muted small">Click a project to open its steps.</p>';
            echo '<div class="table-wrap"><table><tr><th>Project</th><th>Level</th><th>Progress</th><th>Status</th><th>Chosen on</th></tr>';
            foreach ($mine as $row) {
                $total = (int) $row['total_steps'];
                $pct = $total > 0 ? (int) round($row['done_steps'] * 100 / $total) : 0;
                $tagClass = $row['status'] === 'Completed' ? 'tag ok' : 'tag';
                echo '<tr><td><a href="index.php?page=progress&project=' . (int) $row['project_id'] . '">' . Page::e($row['title']) . '</a></td>'
                    . '<td>' . Page::e($row['level']) . '</td>'
                    . '<td>' . Page::bar($pct, true) . ' ' . $pct . '%</td>'
                    . '<td><span class="' . $tagClass . '">' . Page::e($row['status']) . '</span></td>'
                    . '<td>' . Page::e(substr($row['chosen_at'], 0, 10)) . '</td></tr>';
            }
            echo '</table></div></section>';
        }

        echo '<form class="filters" method="get"><input type="hidden" name="page" value="projects">';
        echo '<input name="q" placeholder="Search projects (e.g. JavaScript)" value="' . Page::e($q) . '">';
        echo '<select name="level">' . Page::options(AccountManager::LEVELS, $level, 'All levels') . '</select>';
        echo '<button class="btn small" type="submit">Search</button></form>';

        if ($q !== '' || $level !== '') {
            echo '<h2 class="sub">Search results</h2>';
            $this->grid($manager->searchProjects($q, $level));
        } else {
            echo '<h2 class="sub">Recommended for you</h2>';
            $this->grid($manager->getRecommendedProjects($student));
            echo '<h2 class="sub">Other projects</h2>';
            $this->grid($manager->getOtherProjects($student));
        }
        Page::footer();
    }

    /** Prints projects as cards, each with a "Choose" button. */
    private function grid(array $projects): void
    {
        if (!$projects) {
            echo '<p class="muted">No projects found.</p>';
            return;
        }
        echo '<div class="grid">';
        foreach ($projects as $p) {
            echo '<article class="card project"><span class="level ' . strtolower($p->level) . '">' . Page::e($p->level) . '</span>';
            echo '<h3>' . Page::e($p->title) . '</h3><p>' . Page::e($p->description) . '</p>';
            echo '<p class="muted small">' . Page::e($p->technologies) . ' &middot; ' . $p->stepsCount . ' steps</p>';
            echo '<form method="post" action="index.php?page=projects">' . Page::csrfField();
            echo '<input type="hidden" name="project_id" value="' . $p->id . '">';
            echo '<button class="btn small" type="submit">Choose project</button></form></article>';
        }
        echo '</div>';
    }
}
