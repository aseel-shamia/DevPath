<?php
/**
 * Page (Boundary helper)
 * Prints the common HTML header and footer of all pages.
 */
class Page
{
    /** Escapes text before printing it in HTML (protects from XSS). */
    public static function e(?string $text): string
    {
        return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
    }

    /** Returns a token that is checked on every form (protects from CSRF). */
    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['csrf'];
    }

    public static function checkCsrf(): bool
    {
        return isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf']);
    }

    public static function header(string $title, ?string $studentName = null): void
    {
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<title>' . self::e($title) . ' | DevPath</title>';
        echo '<link rel="stylesheet" href="assets/style.css"></head><body>';
        echo '<header class="top"><a class="logo" href="index.php">Dev<span>Path</span></a><nav>';
        if ($studentName !== null) {
            echo '<span class="hello">Hi, ' . self::e($studentName) . '</span>';
            echo '<a href="index.php?page=projects">Projects</a>';
            echo '<a href="index.php?page=logout">Log out</a>';
        } else {
            echo '<a href="index.php?page=login">Log in</a>';
            echo '<a class="btn small" href="index.php?page=register">Register</a>';
        }
        echo '</nav></header><main>';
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
}
