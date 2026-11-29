<?php
/**
 * InternshipsPage (Boundary class)
 * Shows open internship and training opportunities with filters.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/InternshipManager.php';

class InternshipsPage
{
    public function handle(): void
    {
        Page::requireStudent();
        $manager = new InternshipManager();
        $f = [
            'q'         => trim($_GET['q'] ?? ''),
            'field'     => in_array($_GET['field'] ?? '', $manager->getFields(), true) ? $_GET['field'] : '',
            'work_type' => in_array($_GET['work_type'] ?? '', InternshipManager::WORK_TYPES, true) ? $_GET['work_type'] : '',
        ];
        $items = $manager->getInternships($f);
        Page::header('Internships', 'internships');
        echo '<h1>Internships &amp; training</h1><p class="muted">Open opportunities for IT students. Apply before the deadline.</p>';
        echo '<form class="filters" method="get"><input type="hidden" name="page" value="internships">';
        echo '<input name="q" placeholder="Search" value="' . Page::e($f['q']) . '">';
        echo '<select name="field">' . Page::options($manager->getFields(), $f['field'], 'All fields') . '</select>';
        echo '<select name="work_type">' . Page::options(InternshipManager::WORK_TYPES, $f['work_type'], 'Any type') . '</select>';
        echo '<button class="btn small" type="submit">Filter</button></form>';
        if (!$items) {
            echo '<p class="muted">No opportunities right now.</p>';
        }
        foreach ($items as $i) {
            $days = (int) ceil((strtotime($i->deadline) - strtotime(date('Y-m-d'))) / 86400);
            echo '<details class="card internship"><summary><div><b>' . Page::e($i->title) . '</b><br><span class="muted small">'
                . Page::e($i->company) . ' &middot; ' . Page::e($i->city) . '</span></div><div class="tags">';
            echo '<span class="tag">' . Page::e($i->field) . '</span><span class="tag">' . Page::e($i->workType) . '</span>';
            echo '<span class="tag ' . ($i->paid ? 'ok' : '') . '">' . ($i->paid ? 'Paid' : 'Unpaid') . '</span>';
            echo '<span class="tag warn">' . ($days === 0 ? 'Last day' : $days . ' days left') . '</span></div></summary>';
            echo '<p>' . Page::e($i->description) . '</p><p class="small">Deadline: <b>' . Page::e($i->deadline) . '</b></p>';
            echo '<a class="btn small" href="' . Page::e($i->applyLink) . '" target="_blank" rel="noopener">Apply</a></details>';
        }
        Page::footer();
    }
}
