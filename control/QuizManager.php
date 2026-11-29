<?php
/**
 * QuizManager (Control class)
 * Controls the "Take Placement Quiz" use case: grades the answers and sets the student's level.
 */
require_once __DIR__ . '/../entity/Student.php';

class QuizManager
{
    /** Each question: [question, [options], index of the correct option]. */
    public const QUESTIONS = [
        ['What does HTML stand for?', ['Hyper Text Markup Language', 'High Tech Modern Language', 'Home Tool Markup Language'], 0],
        ['Which symbol starts a single-line comment in Java, JavaScript and PHP?', ['#!', '//', '<!--'], 1],
        ['What is the value of x after: x = 5; x = x + 3;', ['5', '3', '8'], 2],
        ['Which loop is best when you know how many times to repeat?', ['for loop', 'if statement', 'switch'], 0],
        ['In OOP, what is an object?', ['A type of loop', 'An instance of a class', 'A database table'], 1],
        ['Which SQL command reads data from a table?', ['SELECT', 'INSERT', 'DELETE'], 0],
        ['What does Git help you with?', ['Designing logos', 'Tracking versions of your code', 'Speeding up the internet'], 1],
        ['What is the time complexity of binary search on a sorted array?', ['O(n)', 'O(n log n)', 'O(log n)'], 2],
    ];

    /** Grades the answers. Returns [score, level]. */
    public function grade(array $answers): array
    {
        $score = 0;
        foreach (self::QUESTIONS as $i => [, , $correct]) {
            if (isset($answers[$i]) && (int) $answers[$i] === $correct) {
                $score++;
            }
        }
        $level = $score <= 3 ? 'Beginner' : ($score <= 6 ? 'Intermediate' : 'Advanced');
        return [$score, $level];
    }

    /** Saves the score and the new level of the student. */
    public function saveResult(Student $student, int $score, string $level): void
    {
        $student->quizScore = $score;
        $student->skillLevel = $level;
        $student->update();
    }
}
