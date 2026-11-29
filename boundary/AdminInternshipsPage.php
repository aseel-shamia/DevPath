<?php
/**
 * AdminInternshipsPage (Boundary class)
 * The admin adds and deletes internship opportunities.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/InternshipManager.php';

class AdminInternshipsPage
{
    public function handle(): void
    {
        Page::requireAdmin();
        $m = new InternshipManager();
        $errors = [];
        if (Page::isPost()) {
            if (($_POST['action'] ?? '') === 'add') {
                $errors = $m->addInternship($_POST);
                if (!$errors) Page::go('index.php?page=admin_internships', 'The opportunity was added.');
            } elseif (($_POST['action'] ?? '') === 'delete') {
                $m->deleteInternship((int) $_POST['id']);
                Page::go('index.php?page=admin_internships', 'The opportunity was deleted.');
            }
        }
        Page::header('Manage internships', 'admin_internships');
        Page::messages($errors);
        echo '<h1>Internships</h1><section class="card"><div class="table-wrap"><table><tr><th>Title</th><th>Company</th><th>Field</th><th>Type</th><th>Deadline</th><th></th></tr>';
        foreach ($m->getAll() as $i) {
            $closed = $i->deadline < date('Y-m-d');
            echo '<tr><td>' . Page::e($i->title) . '</td><td>' . Page::e($i->company) . '</td><td>' . Page::e($i->field) . '</td><td>' . Page::e($i->workType)
                . '</td><td>' . Page::e($i->deadline) . ($closed ? ' <span class="tag">Closed</span>' : '') . '</td>';
            echo '<td><form method="post">' . Page::csrfField() . '<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . $i->id
                . '"><button class="btn small danger" type="submit">Delete</button></form></td></tr>';
        }
        $v = fn($k) => Page::e($_POST[$k] ?? '');
        echo '</table></div></section><section class="card"><h2>Add an opportunity</h2><form method="post" class="grid-form">' . Page::csrfField();
        echo '<input type="hidden" name="action" value="add">';
        echo '<label>Title<input name="title" value="' . $v('title') . '" required></label>';
        echo '<label>Company<input name="company" value="' . $v('company') . '" required></label>';
        echo '<label>Field<input name="field" placeholder="Web, Mobile, Design..." value="' . $v('field') . '" required></label>';
        echo '<label>Work type<select name="work_type">' . Page::options(InternshipManager::WORK_TYPES, $_POST['work_type'] ?? '') . '</select></label>';
        echo '<label>City<input name="city" value="' . $v('city') . '" required></label>';
        echo '<label>Deadline<input type="date" name="deadline" value="' . $v('deadline') . '" required></label>';
        echo '<label>Apply link<input type="url" name="apply_link" placeholder="https://..." value="' . $v('apply_link') . '" required></label>';
        echo '<label class="check-label"><input type="checkbox" name="paid" value="1"> Paid internship</label>';
        echo '<label class="full">Description<textarea name="description" rows="2" required>' . $v('description') . '</textarea></label>';
        echo '<button class="btn small" type="submit">Add</button></form></section>';
        Page::footer();
    }
}
