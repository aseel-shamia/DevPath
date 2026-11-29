<?php
/**
 * ProfilePage (Boundary class)
 * Edit profile (name, major, level, bio, GitHub, skills) and change password.
 */
require_once __DIR__ . '/Page.php';

class ProfilePage
{
    public function handle(): void
    {
        $student = Page::requireStudent();
        $manager = new AccountManager();
        $errors = [];
        $form = $_POST['form'] ?? '';
        if (Page::isPost()) {
            if ($form === 'profile') {
                $errors = $manager->updateProfile($student, $_POST);
                if (!$errors) Page::go('index.php?page=profile', 'Your profile was saved.');
            } elseif ($form === 'password') {
                $errors = $manager->changePassword($student, $_POST['current'] ?? '', $_POST['new'] ?? '', $_POST['confirm'] ?? '');
                if (!$errors) Page::go('index.php?page=profile', 'Your password was changed.');
            }
        }
        $v = fn($k, $default) => Page::e($form === 'profile' ? ($_POST[$k] ?? '') : $default);
        Page::header('Profile', 'profile');
        echo '<h1>My profile</h1>';
        Page::messages($errors);
        echo '<div class="two"><section class="card"><h2>Profile</h2><form method="post" action="index.php?page=profile">' . Page::csrfField();
        echo '<input type="hidden" name="form" value="profile">';
        echo '<label>Full name<input name="full_name" value="' . $v('full_name', $student->fullName) . '" required></label>';
        echo '<label>Email<input value="' . Page::e($student->email) . '" disabled></label>';
        echo '<label>Major<input name="major" value="' . $v('major', $student->major) . '" required></label>';
        echo '<label>Skill level<select name="skill_level">' . Page::options(AccountManager::LEVELS, $form === 'profile' ? ($_POST['skill_level'] ?? '') : $student->skillLevel) . '</select></label>';
        echo '<label>GitHub username<input name="github" placeholder="e.g. aseel-shamia" value="' . $v('github', $student->github) . '"></label>';
        echo '<label>Skills (comma separated)<input name="skills" placeholder="HTML, CSS, Java" value="' . $v('skills', $student->skills) . '"></label>';
        echo '<label>Short bio<textarea name="bio" rows="3" maxlength="300">' . $v('bio', $student->bio) . '</textarea></label>';
        echo '<button class="btn" type="submit">Save profile</button></form></section>';

        echo '<section class="card"><h2>Change password</h2><form method="post" action="index.php?page=profile">' . Page::csrfField();
        echo '<input type="hidden" name="form" value="password">';
        echo '<label>Current password<input type="password" name="current" required></label>';
        echo '<label>New password<input type="password" name="new" minlength="8" required></label>';
        echo '<label>Confirm new password<input type="password" name="confirm" minlength="8" required></label>';
        echo '<button class="btn" type="submit">Change password</button></form>';
        echo '<hr><p class="small">Placement quiz: ' . ($student->quizScore === null ? 'not taken yet' : '<b>' . $student->quizScore . '/8</b>')
            . ' &middot; <a href="index.php?page=quiz">' . ($student->quizScore === null ? 'Take it' : 'Retake') . '</a></p>';
        echo '<p class="small">Public portfolio: <a href="index.php?page=portfolio&id=' . $student->id . '">index.php?page=portfolio&amp;id=' . $student->id . '</a></p>';
        echo '</section></div>';
        Page::footer();
    }
}
