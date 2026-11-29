<?php
/**
 * AccountManager (Control class)
 * Controls Register, Log In, Log Out, Edit Profile and Change Password.
 */
require_once __DIR__ . '/../entity/Student.php';
require_once __DIR__ . '/../entity/Admin.php';
require_once __DIR__ . '/../entity/LoginAttempt.php';

class AccountManager
{
    public const LEVELS = ['Beginner', 'Intermediate', 'Advanced'];

    /** Message to show when the last log in failed. */
    public string $lastError = '';

    /**
     * Registers a new student.
     * Returns an array of error messages (empty array = success).
     */
    public function register(array $input): array
    {
        $name     = trim($input['full_name'] ?? '');
        $email    = strtolower(trim($input['email'] ?? ''));
        $password = $input['password'] ?? '';
        $confirm  = $input['confirm_password'] ?? '';
        $major    = trim($input['major'] ?? '');
        $level    = $input['skill_level'] ?? '';

        // 1. Validate the data entered by the student
        $errors = [];
        if (strlen($name) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }
        $errors = array_merge($errors, $this->checkPassword($password, $confirm));
        if ($major === '') {
            $errors[] = 'Please enter your major.';
        }
        if (!in_array($level, self::LEVELS, true)) {
            $errors[] = 'Please choose your skill level.';
        }
        // 2. The email must not be used by another account
        if (empty($errors) && (Student::findByEmail($email) !== null || Admin::findByEmail($email) !== null)) {
            $errors[] = 'This email is already registered. Please log in.';
        }
        if (!empty($errors)) {
            return $errors;
        }

        // 3. Create the student and save it (the password is stored hashed)
        $student = new Student();
        $student->fullName = $name;
        $student->email = $email;
        $student->passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $student->major = $major;
        $student->skillLevel = $level;
        $student->save();
        return [];
    }

    /** Password rules: 8+ characters, at least one letter and one number, and it must match the confirmation. */
    private function checkPassword(string $password, string $confirm): array
    {
        $errors = [];
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must contain letters and numbers.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Password and confirm password do not match.';
        }
        return $errors;
    }

    /**
     * Checks the email and password of a student or an admin.
     * Returns 'student', 'admin' or null. After 5 wrong tries the account is blocked for 10 minutes.
     */
    public function login(string $email, string $password): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'local';
        // 1. Stop password guessing
        if (LoginAttempt::recentFailures($email, $ip) >= LoginAttempt::MAX_TRIES) {
            $this->lastError = 'Too many wrong attempts. Please try again after 10 minutes.';
            return null;
        }
        // 2. Look for a student, then for an admin, and verify the password
        $student = Student::findByEmail(trim($email));
        $admin = $student === null ? Admin::findByEmail($email) : null;
        $user = $student ?? $admin;
        if ($user === null || !password_verify($password, $user->passwordHash)) {
            LoginAttempt::record($email, $ip);
            $left = LoginAttempt::MAX_TRIES - LoginAttempt::recentFailures($email, $ip);
            $this->lastError = 'Wrong email or password.' . ($left > 0 ? " ($left " . ($left === 1 ? "try" : "tries") . " left)" : '');
            return null;
        }
        // 3. Start the session
        LoginAttempt::clear($email, $ip);
        session_regenerate_id(true);           // new session id after login
        if ($student !== null) {
            $_SESSION['student_id'] = $student->id;
            return 'student';
        }
        $_SESSION['admin_id'] = $admin->id;
        return 'admin';
    }

    /** Ends the session of the current user. */
    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    /** Returns the logged-in student, or null if nobody is logged in. */
    public function currentStudent(): ?Student
    {
        return isset($_SESSION['student_id']) ? Student::findById((int) $_SESSION['student_id']) : null;
    }

    /** Returns the logged-in admin, or null. */
    public function currentAdmin(): ?Admin
    {
        return isset($_SESSION['admin_id']) ? Admin::findById((int) $_SESSION['admin_id']) : null;
    }

    /** Saves the profile changes. Returns the error messages. */
    public function updateProfile(Student $student, array $input): array
    {
        $errors = [];
        $name = trim($input['full_name'] ?? '');
        $github = trim($input['github'] ?? '');
        if (strlen($name) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }
        if (trim($input['major'] ?? '') === '') {
            $errors[] = 'Please enter your major.';
        }
        if (!in_array($input['skill_level'] ?? '', self::LEVELS, true)) {
            $errors[] = 'Please choose your skill level.';
        }
        if ($github !== '' && !preg_match('/^[A-Za-z0-9-]{1,39}$/', $github)) {
            $errors[] = 'GitHub username can only have letters, numbers and dashes.';
        }
        if (strlen($input['bio'] ?? '') > 300) {
            $errors[] = 'Bio must be 300 characters or less.';
        }
        if (!empty($errors)) {
            return $errors;
        }
        $student->fullName = $name;
        $student->major = trim($input['major']);
        $student->skillLevel = $input['skill_level'];
        $student->github = $github;
        $student->bio = trim($input['bio'] ?? '');
        $student->skills = implode(', ', array_filter(array_map('trim', explode(',', $input['skills'] ?? ''))));
        $student->update();
        return [];
    }

    /** Changes the password after checking the current one. */
    public function changePassword(Student $student, string $current, string $new, string $confirm): array
    {
        if (!password_verify($current, $student->passwordHash)) {
            return ['The current password is wrong.'];
        }
        $errors = $this->checkPassword($new, $confirm);
        if (empty($errors)) {
            $student->updatePassword(password_hash($new, PASSWORD_DEFAULT));
        }
        return $errors;
    }
}
