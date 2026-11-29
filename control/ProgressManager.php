<?php
/**
 * ProgressManager (Control class)
 * Controls the steps of the "Track Progress" use case.
 */
require_once __DIR__ . '/../entity/Project.php';
require_once __DIR__ . '/../entity/ProjectStep.php';
require_once __DIR__ . '/../entity/StudentProject.php';

class ProgressManager
{
    /** Returns the steps of a project the student chose (null if he/she did not choose it). */
    public function getSteps(Student $student, int $projectId): ?array
    {
        if (!StudentProject::exists($student->id, $projectId)) {
            return null;
        }
        return ProjectStep::findByProject($projectId);
    }

    /** Returns the ids of the finished steps. */
    public function getDoneSteps(Student $student, int $projectId): array
    {
        return StudentProject::doneStepIds($student->id, $projectId);
    }

    /**
     * Marks a step as done or not done, updates the status of the project
     * and returns the new progress percentage.
     */
    public function completeStep(Student $student, int $projectId, int $stepId, bool $done): int
    {
        // 1. The step must belong to a project the student chose
        $steps = $this->getSteps($student, $projectId) ?? [];
        $stepIds = array_map(fn(ProjectStep $s) => $s->id, $steps);
        if (!in_array($stepId, $stepIds, true)) {
            return $this->getProgress($student, $projectId);
        }
        // 2. Save the change and get the new progress
        $progress = StudentProject::updateProgress($student->id, $projectId, $stepId, $done);
        // 3. When all steps are done the project becomes Completed
        StudentProject::setStatus($student->id, $projectId, $progress === 100 ? 'Completed' : 'In Progress');
        return $progress;
    }

    /** Returns the progress (0 - 100) of the student in a project. */
    public function getProgress(Student $student, int $projectId): int
    {
        return StudentProject::getProgress($student->id, $projectId);
    }
}
