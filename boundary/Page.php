<?php
/**
 * Page (Boundary helper)
 * Prints the common HTML header (with the menu of the user's role), the footer and messages,
 * and protects pages that need a logged-in student or admin.
 */
require_once __DIR__ . '/../control/AccountManager.php';

class Page
{
    /** Escapes text before printing it in HTML (protects from XSS). */
    public static function e($text): string
    {
        return htmlspecialchars((string) ($text ?? ''), ENT_QUOTES, 'UTF-8');
    }

    /** Returns a token that is checked on every form (protects from CSRF). */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['csrf'];
    }

    public static function csrfField(): string
    {
        return '<input type="hidden" name="csrf" value="' . self::csrfToken() . '">';
    }

    public static function checkCsrf(): bool
    {
        return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']);
    }

    public static function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST' && self::checkCsrf();
    }

    /** Redirects to another page and stops. */
    public static function go(string $url, string $flash = ''): void
    {
        if ($flash !== '') {
            $_SESSION['flash'] = $flash;
        }
        header('Location: ' . $url);
        exit;
    }

    /** Only logged-in students can continue; others go to the log in page. */
    public static function requireStudent(): Student
    {
        $student = (new AccountManager())->currentStudent();
        if ($student === null) {
            self::go('index.php?page=login');
        }
        return $student;
    }

    /** Only logged-in admins can continue. */
    public static function requireAdmin(): Admin
    {
        $admin = (new AccountManager())->currentAdmin();
        if ($admin === null) {
            self::go('index.php?page=login');
        }
        return $admin;
    }

    public static function header(string $title, string $active = ''): void
    {
        $acc = new AccountManager();
        $student = $acc->currentStudent();
        $admin = $student ? null : $acc->currentAdmin();
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<title>' . self::e($title) . ' | DevPath</title>';
        echo '<link rel="stylesheet" href="assets/style.css"></head><body>';
        echo '<header class="top"><a class="logo" href="index.php">Dev<span>Path</span></a>';
        echo '<input type="checkbox" id="menu"><label for="menu" class="burger">&#9776;</label><nav>';
        if ($student) {
            $links = ['dashboard' => 'Dashboard', 'courses' => 'Courses', 'projects' => 'Projects',
                      'internships' => 'Internships', 'portfolio' => 'Portfolio', 'profile' => 'Profile'];
        } elseif ($admin) {
            $links = ['admin' => 'Admin', 'admin_courses' => 'Courses', 'admin_projects' => 'Projects',
                      'admin_internships' => 'Internships', 'admin_students' => 'Students'];
        } else {
            $links = ['courses' => 'Courses', 'verify' => 'Verify certificate', 'login' => 'Log in'];
        }
        foreach ($links as $page => $label) {
            echo '<a href="index.php?page=' . $page . '"' . ($page === $active ? ' class="active"' : '') . '>' . $label . '</a>';
        }
        if ($student || $admin) {
            echo '<a href="index.php?page=logout" class="muted">Log out</a>';
        } else {
            echo '<a class="btn small" href="index.php?page=register">Register</a>';
        }
        echo '</nav></header><main>';
        if (!empty($_SESSION['flash'])) {
            echo '<div class="alert success">' . self::e($_SESSION['flash']) . '</div>';
            unset($_SESSION['flash']);
        }
    }

    public static function footer(): void
    {
        echo '</main><footer>DevPath &copy; 2026 - Student Projects and Training Platform</footer></body></html>';
    }

    /** Prints a list of error messages or one success message. */
    public static function messages(array $errors = [], string $success = ''): void
    {
        if (!empty($errors)) {
            echo '<div class="alert error"><ul>';
            foreach ($errors as $err) {
                echo '<li>' . self::e($err) . '</li>';
            }
            echo '</ul></div>';
        }
        if ($success !== '') {
            echo '<div class="alert success">' . self::e($success) . '</div>';
        }
    }

    /** Builds <option> tags. */
    public static function options(array $values, string $selected, string $emptyLabel = ''): string
    {
        $html = $emptyLabel !== '' ? '<option value="">' . self::e($emptyLabel) . '</option>' : '';
        foreach ($values as $value => $label) {
            $value = is_int($value) ? $label : $value;
            $html .= '<option value="' . self::e($value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>' . self::e($label) . '</option>';
        }
        return $html;
    }

    /** A progress bar. */
    public static function bar(int $percent, bool $mini = false): string
    {
        return '<div class="bar' . ($mini ? ' mini' : '') . '"><div style="width:' . max(0, min(100, $percent)) . '%"></div></div>';
    }

    public static function price(float $price): string
    {
        return $price <= 0 ? 'Free' : '$' . number_format($price, 2);
    }
}
