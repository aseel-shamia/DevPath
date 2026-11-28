<?php
/**
 * Database (Data package)
 * Opens one connection to the SQLite database file and creates
 * the tables and sample projects the first time the app runs.
 * Author: Aseel Y Shamia - 220231691
 */
class Database
{
    private static ?PDO $connection = null;

    /** Returns the shared PDO connection (created only once). */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            $file = __DIR__ . '/devpath.sqlite';
            self::$connection = new PDO('sqlite:' . $file);
            self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::$connection->exec('PRAGMA foreign_keys = ON');
            self::createTables(self::$connection);
        }
        return self::$connection;
    }

    /** Creates the tables if they do not exist and adds sample projects. */
    private static function createTables(PDO $db): void
    {
        $db->exec('CREATE TABLE IF NOT EXISTS students (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            full_name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            major TEXT NOT NULL,
            skill_level TEXT NOT NULL,
            created_at TEXT NOT NULL
        )');

        $db->exec('CREATE TABLE IF NOT EXISTS projects (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT NOT NULL,
            level TEXT NOT NULL,
            technologies TEXT NOT NULL,
            steps_count INTEGER NOT NULL
        )');

        $db->exec('CREATE TABLE IF NOT EXISTS student_projects (
            student_id INTEGER NOT NULL REFERENCES students(id),
            project_id INTEGER NOT NULL REFERENCES projects(id),
            status TEXT NOT NULL DEFAULT "In Progress",
            chosen_at TEXT NOT NULL,
            PRIMARY KEY (student_id, project_id)
        )');

        $count = (int) $db->query('SELECT COUNT(*) FROM projects')->fetchColumn();
        if ($count === 0) {
            $sample = [
                ['Personal Portfolio Website', 'Build a responsive page that shows your skills and projects.', 'Beginner', 'HTML, CSS', 5],
                ['To-Do List App', 'Create a task list where users add, edit and delete tasks.', 'Beginner', 'HTML, CSS, JavaScript', 6],
                ['Student Grades Calculator', 'Read student marks and calculate averages and letter grades.', 'Beginner', 'Java', 4],
                ['Library Management System', 'Manage books, members and borrowing with a database.', 'Intermediate', 'PHP, SQL', 8],
                ['Weather App', 'Show the weather of any city using a public API.', 'Intermediate', 'JavaScript, API', 6],
                ['Online Store Backend', 'Build products, cart and orders logic with user accounts.', 'Advanced', 'PHP, SQL, REST', 10],
                ['Chat Application', 'Real-time chat between users with message history.', 'Advanced', 'JavaScript, WebSocket', 9],
            ];
            $stmt = $db->prepare('INSERT INTO projects (title, description, level, technologies, steps_count)
                                  VALUES (?, ?, ?, ?, ?)');
            foreach ($sample as $row) {
                $stmt->execute($row);
            }
        }
    }
}
