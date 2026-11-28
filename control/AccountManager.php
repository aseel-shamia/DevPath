<?php
/**
 * AccountManager (Control class)
 * Controls the steps of the "Register" and "Log In" use cases.
 */
require_once __DIR__ . '/../entity/Student.php';

class AccountManager
{
    public const LEVELS = ['Beginner', 'Intermediate', 'Advanced'];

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
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Password and confirm password do not match.';
        }
        if ($major === '') {
            $errors[] = 'Please enter your major.';
        }
        if (!in_array($level, self::LEVELS, true)) {
            $errors[] = 'Please choose your skill level.';
        }
        // 2. The email must not be used by another account
        if (empty($errors) && Student::findByEmail($email) !== null) {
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

    /**
     * Checks the email and password.
     * Returns the Student when they are correct, otherwise null.
     */
    public function login(string $email, string $password): ?Student
    {
        $student = Student::findByEmail(trim($email));
        if ($student === null || !password_verify($password, $student->passwordHash)) {
            return null;
        }
        session_regenerate_id(true);           // new session id after login
        $_SESSION['student_id'] = $student->id;
        return $student;
    }

    /** Ends the session of the current student. */
    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
    }

    /** Returns the logged-in student, or null if nobody is logged in. */
    public function currentStudent(): ?Student
    {
        if (!isset($_SESSION['student_id'])) {
            return null;
        }
        return Student::findById((int) $_SESSION['student_id']);
    }
}
