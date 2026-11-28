<?php
/**
 * ProjectManager (Control class)
 * Controls the steps of the "Choose Project" use case.
 */
require_once __DIR__ . '/../entity/Project.php';
require_once __DIR__ . '/../entity/StudentProject.php';

class ProjectManager
{
    /** Returns the projects that match the student's skill level. */
    public function getRecommendedProjects(Student $student): array
    {
        return Project::findByLevel($student->skillLevel);
    }

    /** Returns the other projects (different level) so the student can still browse them. */
    public function getOtherProjects(Student $student): array
    {
        return array_values(array_filter(Project::findAll(),
            fn(Project $p) => $p->level !== $student->skillLevel));
    }

    /**
     * Saves the project chosen by the student.
     * Returns a message to show to the student.
     */
    public function chooseProject(Student $student, int $projectId): string
    {
        $project = Project::findById($projectId);
        if ($project === null) {
            return 'Project not found.';
        }
        if (StudentProject::exists($student->id, $projectId)) {
            return 'You already chose "' . $project->title . '".';
        }
        StudentProject::add($student->id, $projectId);
        return '"' . $project->title . '" was added to your projects. Good luck!';
    }

    /** Returns the projects the student already chose. */
    public function getMyProjects(Student $student): array
    {
        return StudentProject::findByStudent($student->id);
    }
}
