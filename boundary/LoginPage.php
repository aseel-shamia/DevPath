<?php
/**
 * LoginPage (Boundary class)
 * Shows the login form and sends the email and password to AccountManager.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/AccountManager.php';

class LoginPage
{
    public function handle(): void
    {
        $manager = new AccountManager();
        $errors = [];
        $success = $_SESSION['flash'] ?? '';
        unset($_SESSION['flash']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Page::checkCsrf()) {
                $errors[] = 'Session expired, please try again.';
            } elseif ($manager->login($_POST['email'] ?? '', $_POST['password'] ?? '') !== null) {
                header('Location: index.php?page=projects');
                exit;
            } else {
                $errors[] = 'Wrong email or password.';
            }
        }

        Page::header('Log in');
        echo '<section class="card form"><h1>Welcome back</h1><p class="muted">Log in to continue your projects.</p>';
        Page::messages($errors, $success);
        echo '<form method="post" action="index.php?page=login">';
        echo '<input type="hidden" name="csrf" value="' . Page::csrfToken() . '">';
        echo '<label>Email<input type="email" name="email" value="' . Page::e($_POST['email'] ?? '') . '" required></label>';
        echo '<label>Password<input type="password" name="password" required></label>';
        echo '<button class="btn" type="submit">Log in</button></form>';
        echo '<p class="muted center">New to DevPath? <a href="index.php?page=register">Create an account</a></p></section>';
        Page::footer();
    }
}
