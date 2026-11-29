<?php
/**
 * QuizPage (Boundary class)
 * The placement quiz: 8 questions that decide the student's level.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/QuizManager.php';

class QuizPage
{
    public function handle(): void
    {
        $student = Page::requireStudent();
        $manager = new QuizManager();
        $result = null;
        if (Page::isPost()) {
            [$score, $level] = $manager->grade($_POST['answer'] ?? []);
            $manager->saveResult($student, $score, $level);
            $result = [$score, $level];
        }
        Page::header('Placement quiz', 'dashboard');
        echo '<section class="card form wide"><h1>Placement quiz</h1>';
        if ($result) {
            [$score, $level] = $result;
            echo '<div class="alert success">You got <b>' . $score . ' / ' . count(QuizManager::QUESTIONS) . '</b>. Your level is now <b>' . $level . '</b>.</div>';
            echo '<p>We will recommend projects and courses for this level.</p>';
            echo '<a class="btn small" href="index.php?page=projects">See my projects</a> <a class="btn small ghost" href="index.php?page=courses&level=' . $level . '">See my courses</a>';
        } else {
            echo '<p class="muted">Answer 8 short questions. We use your score to choose your level (0-3 Beginner, 4-6 Intermediate, 7-8 Advanced).</p>';
            echo '<form method="post" action="index.php?page=quiz">' . Page::csrfField();
            foreach (QuizManager::QUESTIONS as $i => [$question, $options]) {
                echo '<fieldset><legend>' . ($i + 1) . '. ' . Page::e($question) . '</legend>';
                foreach ($options as $j => $opt) {
                    echo '<label class="choice"><input type="radio" name="answer[' . $i . ']" value="' . $j . '" required> ' . Page::e($opt) . '</label>';
                }
                echo '</fieldset>';
            }
            echo '<button class="btn" type="submit">See my level</button></form>';
        }
        echo '</section>';
        Page::footer();
    }
}
