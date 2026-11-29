<?php
/**
 * index.php - the entry point of DevPath.
 * Reads ?page= from the URL and opens the matching boundary page.
 * No framework is used; every class is written from scratch.
 */
session_start();

require_once __DIR__ . '/boundary/RegisterPage.php';
require_once __DIR__ . '/boundary/LoginPage.php';
require_once __DIR__ . '/boundary/ProjectsPage.php';
require_once __DIR__ . '/boundary/ProgressPage.php';

$page = $_GET['page'] ?? 'login';

switch ($page) {
    case 'register':
        (new RegisterPage())->handle();
        break;
    case 'projects':
        (new ProjectsPage())->handle();
        break;
    case 'progress':
        (new ProgressPage())->handle();
        break;
    case 'logout':
        (new AccountManager())->logout();
        header('Location: index.php?page=login');
        break;
    default:
        (new LoginPage())->handle();
}
