<?php
/**
 * RewardManager (Control class)
 * Calculates the student's points and badges from his/her activity (motivation / gamification).
 */
require_once __DIR__ . '/../entity/Enrollment.php';
require_once __DIR__ . '/../entity/StudentProject.php';

class RewardManager
{
    /** Points: 5 per lesson, 10 per project step, 50 per finished course, 30 per finished project. */
    public function getPoints(Student $s): int
    {
        $courses = Enrollment::findByStudent($s->id);
        $projects = StudentProject::findByStudent($s->id);
        $points = 0;
        foreach ($courses as $c) {
            $points += 5 * (int) $c['done'] + ($c['completed_at'] ? 50 : 0);
        }
        foreach ($projects as $p) {
            $points += 10 * (int) $p['done_steps'] + ($p['status'] === 'Completed' ? 30 : 0);
        }
        return $points;
    }

    /** Returns the badges the student earned: [icon, name, description]. */
    public function getBadges(Student $s): array
    {
        $courses = Enrollment::findByStudent($s->id);
        $projects = StudentProject::findByStudent($s->id);
        $lessons = array_sum(array_column($courses, 'done'));
        $steps = array_sum(array_column($projects, 'done_steps'));
        $doneCourses = count(array_filter($courses, fn($c) => $c['completed_at']));
        $doneProjects = count(array_filter($projects, fn($p) => $p['status'] === 'Completed'));
        $points = $this->getPoints($s);
        $all = [
            ['🚀', 'First Step', 'Finished the first project step', $steps >= 1],
            ['🎬', 'Learner', 'Watched the first lesson', $lessons >= 1],
            ['📚', 'Course Finisher', 'Completed a course', $doneCourses >= 1],
            ['🛠️', 'Builder', 'Completed a project', $doneProjects >= 1],
            ['🧭', 'Self-aware', 'Took the placement quiz', $s->quizScore !== null],
            ['⭐', '100 Points', 'Collected 100 points', $points >= 100],
            ['🏆', 'Pro', 'Completed 3 courses or projects', $doneCourses + $doneProjects >= 3],
        ];
        return array_values(array_filter($all, fn($b) => $b[3]));
    }
}
