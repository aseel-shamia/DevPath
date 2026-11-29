<?php
/**
 * ProgressPage (Boundary class)
 * Shows the roadmap steps of one chosen project and lets the student mark them as done.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/ProjectManager.php';
require_once __DIR__ . '/../control/ProgressManager.php';

class ProgressPage
{
    public function handle(): void
    {
        $student = Page::requireStudent();
        $projectId = (int) ($_GET['project'] ?? 0);
        $manager = new ProgressManager();
        $steps = $manager->getSteps($student, $projectId);
        if ($steps === null) {                  // the student did not choose this project
            header('Location: index.php?page=projects');
            exit;
        }

        $errors = [];
        if (Page::isPost()) {
            if (isset($_POST['github_link'])) {           // the student submits the link of his/her solution
                $err = (new ProjectManager())->submitGithubLink($student, $projectId, $_POST['github_link']);
                if ($err === '') {
                    Page::go('index.php?page=progress&project=' . $projectId, 'Your GitHub link was saved. It appears in your portfolio.');
                }
                $errors[] = $err;
            } else {
                $manager->completeStep($student, $projectId, (int) ($_POST['step_id'] ?? 0), ($_POST['done'] ?? '') === '1');
                Page::go('index.php?page=progress&project=' . $projectId);   // avoid sending the form twice
            }
        }

        $project = Project::findById($projectId);
        $progress = $manager->getProgress($student, $projectId);
        Page::header($project->title, 'projects');
        Page::messages($errors);
        echo '<p><a href="index.php?page=projects">&larr; Back to my projects</a></p>';
        echo '<h1>' . Page::e($project->title) . '</h1>';
        echo '<p class="muted">' . Page::e($project->description) . '</p>';
        echo '<section class="card"><div class="progress-head"><b>Your progress</b><span>' . $progress . '%</span></div>';
        echo '<div class="bar"><div style="width:' . $progress . '%"></div></div>';
        if ($progress === 100) {
            echo '<div class="alert success">Well done! You completed this project. Add it to your portfolio.</div>';
        }
        echo '</section>';
        $this->showSteps($steps, $manager->getDoneSteps($student, $projectId), $projectId);
        $mine = array_values(array_filter(StudentProject::findByStudent($student->id), fn($r) => (int) $r['project_id'] === $projectId));
        $link = $mine[0]['github_link'] ?? '';
        echo '<section class="card"><h2>Your solution on GitHub</h2>';
        echo '<p class="muted small">Upload your work to GitHub and paste the link here. It will appear in your portfolio.</p>';
        echo '<form method="post" class="inline" action="index.php?page=progress&project=' . $projectId . '">' . Page::csrfField();
        echo '<input name="github_link" placeholder="https://github.com/your-name/project" value="' . Page::e($link) . '">';
        echo '<button class="btn small" type="submit">Save link</button></form></section>';
        Page::footer();
    }

    /** Prints every step with a button to mark it done / not done. */
    private function showSteps(array $steps, array $doneIds, int $projectId): void
    {
        echo '<section class="card"><h2>Roadmap</h2><ol class="steps">';
        foreach ($steps as $step) {
            $done = in_array($step->id, $doneIds, true);
            echo '<li class="' . ($done ? 'done' : '') . '"><form method="post" action="index.php?page=progress&project=' . $projectId . '">';
            echo Page::csrfField();
            echo '<input type="hidden" name="step_id" value="' . $step->id . '">';
            echo '<input type="hidden" name="done" value="' . ($done ? '0' : '1') . '">';
            echo '<button class="check" type="submit" title="' . ($done ? 'Mark as not done' : 'Mark as done') . '">'
                . ($done ? '&#10003;' : '') . '</button></form>';
            echo '<div><b>' . $step->order . '. ' . Page::e($step->title) . '</b><p class="muted small">' . Page::e($step->details) . '</p></div></li>';
        }
        echo '</ol></section>';
    }
}
