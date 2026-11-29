<?php
/**
 * RegisterPage (Boundary class)
 * Shows the registration form and sends the data to AccountManager.
 */
require_once __DIR__ . '/Page.php';

class RegisterPage
{
    public function handle(): void
    {
        $manager = new AccountManager();
        $errors = [];
        $old = $_POST;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = Page::checkCsrf() ? $manager->register($_POST) : ['Session expired, please try again.'];
            if (empty($errors)) {
                Page::go('index.php?page=login', 'Your account was created. Log in, then take the placement quiz to check your level.');
            }
        }
        $this->show($errors, $old);
    }

    private function show(array $errors, array $old): void
    {
        Page::header('Register', 'register');
        $v = fn($k) => Page::e($old[$k] ?? '');
        echo '<section class="card form">';
        echo '<h1>Create your account</h1><p class="muted">Tell us your level and we will suggest projects for you.</p>';
        Page::messages($errors);
        echo '<form method="post" action="index.php?page=register">';
        echo Page::csrfField();
        echo '<label>Full name<input name="full_name" value="' . $v('full_name') . '" required></label>';
        echo '<label>Email<input type="email" name="email" value="' . $v('email') . '" required></label>';
        echo '<label>Major<input name="major" placeholder="e.g. Mobile Computing" value="' . $v('major') . '" required></label>';
        echo '<label>Skill level<select name="skill_level" required><option value="">-- choose --</option>';
        foreach (AccountManager::LEVELS as $level) {
            $sel = (($old['skill_level'] ?? '') === $level) ? ' selected' : '';
            echo '<option' . $sel . '>' . $level . '</option>';
        }
        echo '</select></label>';
        echo '<label>Password<input type="password" name="password" minlength="8" required><small class="muted">At least 8 characters with letters and numbers.</small></label>';
        echo '<label>Confirm password<input type="password" name="confirm_password" minlength="8" required></label>';
        echo '<button class="btn" type="submit">Register</button>';
        echo '</form><p class="muted center">Already have an account? <a href="index.php?page=login">Log in</a></p></section>';
        Page::footer();
    }
}
