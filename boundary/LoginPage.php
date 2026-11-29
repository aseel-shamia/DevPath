<?php
/**
 * LoginPage (Boundary class)
 * Shows the log in form (students and admins) and sends the data to AccountManager.
 */
require_once __DIR__ . '/Page.php';

class LoginPage
{
    public function handle(): void
    {
        $manager = new AccountManager();
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Page::checkCsrf()) {
                $errors[] = 'Session expired, please try again.';
            } else {
                $role = $manager->login($_POST['email'] ?? '', $_POST['password'] ?? '');
                if ($role === 'student') {
                    Page::go('index.php?page=dashboard');
                } elseif ($role === 'admin') {
                    Page::go('index.php?page=admin');
                }
                $errors[] = $manager->lastError;
            }
        }
        Page::header('Log in', 'login');
        echo '<section class="card form"><h1>Welcome back</h1><p class="muted">Log in to continue learning.</p>';
        Page::messages($errors);
        echo '<form method="post" action="index.php?page=login">' . Page::csrfField();
        echo '<label>Email<input type="email" name="email" value="' . Page::e($_POST['email'] ?? '') . '" required></label>';
        echo '<label>Password<input type="password" name="password" required></label>';
        echo '<button class="btn" type="submit">Log in</button></form>';
        echo '<p class="muted center">New to DevPath? <a href="index.php?page=register">Create an account</a></p></section>';
        Page::footer();
    }
}
