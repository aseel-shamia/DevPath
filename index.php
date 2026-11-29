<?php
/**
 * index.php - the entry point of DevPath.
 * Reads ?page= from the URL and opens the matching boundary page.
 * No framework is used; every class is written from scratch.
 */
session_start();
foreach (glob(__DIR__ . '/boundary/*.php') as $file) {
    require_once $file;
}

$page = $_GET['page'] ?? '';
$account = new AccountManager();

// The home page depends on who is logged in
if ($page === '') {
    $page = $account->currentStudent() ? 'dashboard' : ($account->currentAdmin() ? 'admin' : 'courses');
}

$routes = [
    'register'          => fn() => (new RegisterPage())->handle(),
    'login'             => fn() => (new LoginPage())->handle(),
    'dashboard'         => fn() => (new DashboardPage())->handle(),
    'projects'          => fn() => (new ProjectsPage())->handle(),
    'progress'          => fn() => (new ProgressPage())->handle(),
    'courses'           => fn() => (new CoursesPage())->handle(),
    'course'            => fn() => (new CoursePage())->handle(),
    'checkout'          => fn() => (new CheckoutPage())->handle(),
    'lesson'            => fn() => (new LessonPage())->handle(),
    'certificate'       => fn() => (new CertificatePage())->handle(),
    'verify'            => fn() => (new CertificatePage())->verify(),
    'quiz'              => fn() => (new QuizPage())->handle(),
    'profile'           => fn() => (new ProfilePage())->handle(),
    'portfolio'         => fn() => (new PortfolioPage())->handle(),
    'internships'       => fn() => (new InternshipsPage())->handle(),
    'admin'             => fn() => (new AdminDashboardPage())->handle(),
    'admin_courses'     => fn() => (new AdminCoursesPage())->handle(),
    'admin_projects'    => fn() => (new AdminProjectsPage())->handle(),
    'admin_internships' => fn() => (new AdminInternshipsPage())->handle(),
    'admin_students'    => fn() => (new AdminStudentsPage())->handle(),
    'logout'            => function () use ($account) {
        $account->logout();
        header('Location: index.php?page=login');
    },
];

if (isset($routes[$page])) {
    $routes[$page]();
} else {
    http_response_code(404);
    Page::header('Page not found');
    echo '<section class="card form center"><h1>404</h1><p>This page does not exist.</p><a class="btn small" href="index.php">Go home</a></section>';
    Page::footer();
}
