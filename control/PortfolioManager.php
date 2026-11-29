<?php
/**
 * PortfolioManager (Control class)
 * Controls "View Portfolio": collects everything a student can show to companies.
 */
require_once __DIR__ . '/../entity/Student.php';
require_once __DIR__ . '/../entity/StudentProject.php';
require_once __DIR__ . '/../entity/Enrollment.php';
require_once __DIR__ . '/RewardManager.php';

class PortfolioManager
{
    /** Returns the public portfolio of a student, or null if the student does not exist. */
    public function getPortfolio(int $studentId): ?array
    {
        $student = Student::findById($studentId);
        if ($student === null) {
            return null;
        }
        $projects = StudentProject::findByStudent($studentId);
        $rewards = new RewardManager();
        return [
            'student'      => $student,
            'projects'     => $projects,
            'completed'    => array_values(array_filter($projects, fn($p) => $p['status'] === 'Completed')),
            'certificates' => array_values(array_filter(Enrollment::findByStudent($studentId), fn($c) => $c['certificate_code'])),
            'points'       => $rewards->getPoints($student),
            'badges'       => $rewards->getBadges($student),
        ];
    }
}
