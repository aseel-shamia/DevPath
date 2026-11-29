<?php
/**
 * ProgressPage (Boundary class)
 * Shows the roadmap steps of one chosen project and lets the student mark them as done.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/AccountManager.php';
require_once __DIR__ . '/../control/ProgressManager.php';

class ProgressPage
{
    public function handle(): void
    {
        $student = (new AccountManager())->currentStudent();
        if ($student === null) {
            header('Location: index.php?page=login');
            exit;
        }
        $projectId = (int) ($_GET['project'] ?? 0);
        $manager = new ProgressManager();
        $steps = $manager->getSteps($student, $projectId);
        if ($steps === null) {                  // the student did not choose this project
            header('Location: index.php?page=projects');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && Page::checkCsrf()) {
            $manager->completeStep($student, $projectId, (int) ($_POST['step_id'] ?? 0), ($_POST['done'] ?? '') === '1');
            header('Location: index.php?page=progress&project=' . $projectId);   // avoid sending the form twice
            exit;
        }

        $project = Project::findById($projectId);
        $progress = $manager->getProgress($student, $projectId);
        Page::header($project->title, $student->fullName);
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
        Page::footer();
    }

    /** Prints every step with a button to mark it done / not done. */
    private function showSteps(array $steps, array $doneIds, int $projectId): void
    {
        echo '<section class="card"><h2>Roadmap</h2><ol class="steps">';
        foreach ($steps as $step) {
            $done = in_array($step->id, $doneIds, true);
            echo '<li class="' . ($done ? 'done' : '') . '"><form method="post" action="index.php?page=progress&project=' . $projectId . '">';
            echo '<input type="hidden" name="csrf" value="' . Page::csrfToken() . '">';
            echo '<input type="hidden" name="step_id" value="' . $step->id . '">';
            echo '<input type="hidden" name="done" value="' . ($done ? '0' : '1') . '">';
            echo '<button class="check" type="submit" title="' . ($done ? 'Mark as not done' : 'Mark as done') . '">'
                . ($done ? '&#10003;' : '') . '</button></form>';
            echo '<div><b>' . $step->order . '. ' . Page::e($step->title) . '</b><p class="muted small">' . Page::e($step->details) . '</p></div></li>';
        }
        echo '</ol></section>';
    }
}
