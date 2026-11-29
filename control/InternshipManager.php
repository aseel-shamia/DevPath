<?php
/**
 * InternshipManager (Control class)
 * Controls View Internships and the admin's Manage Internships.
 */
require_once __DIR__ . '/../entity/Internship.php';

class InternshipManager
{
    public const WORK_TYPES = ['Remote', 'On-site', 'Hybrid'];

    public function getInternships(array $filters): array
    {
        return Internship::findOpen($filters);
    }

    public function getAll(): array
    {
        return Internship::findOpen([], true);
    }

    public function getDetails(int $id): ?Internship
    {
        return Internship::findById($id);
    }

    public function getFields(): array
    {
        return Internship::fields();
    }

    public function addInternship(array $in): array
    {
        $errors = [];
        foreach (['title' => 'title', 'company' => 'company', 'field' => 'field', 'city' => 'city', 'description' => 'description'] as $k => $label) {
            if (trim($in[$k] ?? '') === '') $errors[] = "Please write the $label.";
        }
        if (!in_array($in['work_type'] ?? '', self::WORK_TYPES, true)) $errors[] = 'Please choose the work type.';
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $in['deadline'] ?? '')) $errors[] = 'Please choose the deadline.';
        if (!filter_var($in['apply_link'] ?? '', FILTER_VALIDATE_URL)) $errors[] = 'Please write a valid apply link (https://...).';
        if ($errors) return $errors;
        $i = new Internship();
        $i->title = trim($in['title']);
        $i->company = trim($in['company']);
        $i->field = trim($in['field']);
        $i->workType = $in['work_type'];
        $i->city = trim($in['city']);
        $i->paid = !empty($in['paid']);
        $i->deadline = $in['deadline'];
        $i->applyLink = $in['apply_link'];
        $i->description = trim($in['description']);
        $i->save();
        return [];
    }

    public function deleteInternship(int $id): void
    {
        Internship::delete($id);
    }
}
