<?php
/**
 * ProjectManager (Control class)
 * Controls the steps of the "Choose Project" use case.
 */
require_once __DIR__ . '/../entity/Project.php';
require_once __DIR__ . '/../entity/StudentProject.php';
require_once __DIR__ . '/../entity/ProjectStep.php';

class ProjectManager
{
    /** Returns the projects that match the student's skill level. */
    public function getRecommendedProjects(Student $student): array
    {
        return Project::findByLevel($student->skillLevel);
    }

    /** Returns the other projects (different level) so the student can still browse them. */
    public function getOtherProjects(Student $student, string $q = '', string $level = ''): array
    {
        return array_values(array_filter(Project::search(trim($q), $level),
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

    /** Searches all projects (words and level). */
    public function searchProjects(string $q, string $level): array
    {
        return Project::search(trim($q), $level);
    }

    /** Saves the GitHub link of the student's solution. Returns an error message or ''. */
    public function submitGithubLink(Student $student, int $projectId, string $link): string
    {
        $link = trim($link);
        if (!StudentProject::exists($student->id, $projectId)) {
            return 'You did not choose this project.';
        }
        if ($link !== '' && !preg_match('~^https://(www\.)?github\.com/[A-Za-z0-9_.-]+(/[A-Za-z0-9_.-]+)*/?$~', $link)) {
            return 'Please write a valid GitHub link, e.g. https://github.com/name/project';
        }
        StudentProject::setGithubLink($student->id, $projectId, $link);
        return '';
    }

    // ---------------------------------------------------------------- admin (Manage Projects)

    public function getAllProjects(): array
    {
        return Project::findAll();
    }

    public function addProject(array $in): array
    {
        $errors = [];
        if (strlen(trim($in['title'] ?? '')) < 3) $errors[] = 'Title must be at least 3 characters.';
        if (trim($in['description'] ?? '') === '') $errors[] = 'Please write a description.';
        if (!in_array($in['level'] ?? '', AccountManager::LEVELS, true)) $errors[] = 'Please choose a level.';
        if (trim($in['technologies'] ?? '') === '') $errors[] = 'Please write the technologies.';
        if ($errors) return $errors;
        $p = new Project();
        $p->title = trim($in['title']);
        $p->description = trim($in['description']);
        $p->level = $in['level'];
        $p->technologies = trim($in['technologies']);
        $p->category = trim($in['category'] ?? '') ?: 'Web';
        $p->save();
        return [];
    }

    public function deleteProject(int $id): void
    {
        Project::delete($id);
    }

    public function addStep(int $projectId, string $title, string $details): array
    {
        if (strlen(trim($title)) < 2) return ['Please write the step title.'];
        ProjectStep::add($projectId, trim($title), trim($details));
        Project::refreshStepsCount($projectId);
        return [];
    }

    public function deleteStep(int $projectId, int $stepId): void
    {
        ProjectStep::delete($stepId);
        Project::refreshStepsCount($projectId);
    }

    /** Returns the projects the student already chose. */
    public function getMyProjects(Student $student): array
    {
        return StudentProject::findByStudent($student->id);
    }
}
