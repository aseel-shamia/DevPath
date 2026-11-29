<?php
/**
 * AdminProjectsPage (Boundary class)
 * The admin adds and deletes projects and their roadmap steps.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/ProjectManager.php';

class AdminProjectsPage
{
    public function handle(): void
    {
        Page::requireAdmin();
        $m = new ProjectManager();
        $id = (int) ($_GET['id'] ?? 0);
        $errors = [];
        if ($id && Project::findById($id) === null) {                // wrong project id in the link
            Page::go('index.php?page=admin_projects');
        }
        if (Page::isPost()) {
            $action = $_POST['action'] ?? '';
            if (in_array($action, ['add_step', 'delete_step'], true) && !$id) {
                Page::go('index.php?page=admin_projects');
            }
            if ($action === 'add_project') {
                $errors = $m->addProject($_POST);
                if (!$errors) Page::go('index.php?page=admin_projects', 'The project was added. Open it to add its steps.');
            } elseif ($action === 'delete_project') {
                $m->deleteProject((int) $_POST['project_id']);
                Page::go('index.php?page=admin_projects', 'The project was deleted.');
            } elseif ($action === 'add_step') {
                $errors = $m->addStep($id, $_POST['title'] ?? '', $_POST['details'] ?? '');
                if (!$errors) Page::go('index.php?page=admin_projects&id=' . $id, 'The step was added.');
            } elseif ($action === 'delete_step') {
                $m->deleteStep($id, (int) $_POST['step_id']);
                Page::go('index.php?page=admin_projects&id=' . $id, 'The step was deleted.');
            }
        }
        $project = $id ? Project::findById($id) : null;
        Page::header('Manage projects', 'admin_projects');
        Page::messages($errors);
        if ($project) {
            echo '<p><a href="index.php?page=admin_projects">&larr; All projects</a></p><h1>' . Page::e($project->title) . '</h1>';
            echo '<section class="card"><h2>Roadmap steps</h2><ol class="steps">';
            foreach (ProjectStep::findByProject($project->id) as $s) {
                echo '<li><div class="grow"><b>' . $s->order . '. ' . Page::e($s->title) . '</b><p class="muted small">' . Page::e($s->details) . '</p></div>';
                echo '<form method="post">' . Page::csrfField() . '<input type="hidden" name="action" value="delete_step"><input type="hidden" name="step_id" value="' . $s->id
                    . '"><button class="btn small danger" type="submit">Delete</button></form></li>';
            }
            echo '</ol><h3>Add a step</h3><form method="post" class="grid-form">' . Page::csrfField() . '<input type="hidden" name="action" value="add_step">';
            echo '<label>Step title<input name="title" required></label><label>Details<input name="details"></label>';
            echo '<button class="btn small" type="submit">Add step</button></form></section>';
        } else {
            echo '<h1>Projects</h1><section class="card"><div class="table-wrap"><table><tr><th>Title</th><th>Level</th><th>Technologies</th><th>Steps</th><th></th></tr>';
            foreach ($m->getAllProjects() as $p) {
                echo '<tr><td>' . Page::e($p->title) . '</td><td>' . Page::e($p->level) . '</td><td>' . Page::e($p->technologies) . '</td><td>' . $p->stepsCount . '</td>';
                echo '<td class="actions"><a class="btn small ghost" href="index.php?page=admin_projects&id=' . $p->id . '">Steps</a>';
                echo '<form method="post" onsubmit="return confirm(\'Delete this project?\')">' . Page::csrfField() . '<input type="hidden" name="action" value="delete_project">'
                    . '<input type="hidden" name="project_id" value="' . $p->id . '"><button class="btn small danger" type="submit">Delete</button></form></td></tr>';
            }
            echo '</table></div></section><section class="card"><h2>Add a project</h2><form method="post" class="grid-form">' . Page::csrfField();
            echo '<input type="hidden" name="action" value="add_project">';
            echo '<label>Title<input name="title" value="' . Page::e($_POST['title'] ?? '') . '" required></label>';
            echo '<label>Level<select name="level">' . Page::options(AccountManager::LEVELS, $_POST['level'] ?? '') . '</select></label>';
            echo '<label>Technologies<input name="technologies" placeholder="HTML, CSS" value="' . Page::e($_POST['technologies'] ?? '') . '" required></label>';
            echo '<label>Category<input name="category" placeholder="Web" value="' . Page::e($_POST['category'] ?? '') . '"></label>';
            echo '<label class="full">Description<textarea name="description" rows="2" required>' . Page::e($_POST['description'] ?? '') . '</textarea></label>';
            echo '<button class="btn small" type="submit">Add project</button></form></section>';
        }
        Page::footer();
    }
}
