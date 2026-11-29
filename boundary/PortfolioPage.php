<?php
/**
 * PortfolioPage (Boundary class)
 * The public portfolio of a student: profile, badges, completed projects with GitHub links, certificates.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/PortfolioManager.php';

class PortfolioPage
{
    public function handle(): void
    {
        $current = (new AccountManager())->currentStudent();
        $id = (int) ($_GET['id'] ?? ($current ? $current->id : 0));
        $data = (new PortfolioManager())->getPortfolio($id);
        if ($data === null) {
            Page::go('index.php');
        }
        $s = $data['student'];
        $isMine = $current && $current->id === $s->id;
        Page::header($s->fullName . ' - Portfolio', $isMine ? 'portfolio' : '');
        if ($isMine) {
            echo '<div class="alert info">This is your public portfolio. Share this link with companies: <b>index.php?page=portfolio&amp;id=' . $s->id . '</b> &middot; <a href="index.php?page=profile">Edit profile</a></div>';
        }
        echo '<section class="card profile-head"><div class="avatar">' . Page::e(mb_strtoupper(mb_substr($s->fullName, 0, 1))) . '</div><div>';
        echo '<h1>' . Page::e($s->fullName) . '</h1><p class="muted">' . Page::e($s->major) . ' &middot; ' . Page::e($s->skillLevel) . ' &middot; ' . $data['points'] . ' points</p>';
        if ($s->bio) echo '<p>' . Page::e($s->bio) . '</p>';
        if ($s->skills) {
            foreach (explode(',', $s->skills) as $skill) echo '<span class="tag">' . Page::e(trim($skill)) . '</span> ';
        }
        if ($s->github) echo '<p class="small"><a href="https://github.com/' . Page::e($s->github) . '" target="_blank" rel="noopener">github.com/' . Page::e($s->github) . '</a></p>';
        echo '</div></section>';

        if ($data['badges']) {
            echo '<div class="badges">';
            foreach ($data['badges'] as [$icon, $name, $desc]) echo '<div class="badge" title="' . Page::e($desc) . '"><span>' . $icon . '</span>' . Page::e($name) . '</div>';
            echo '</div>';
        }

        echo '<h2 class="sub">Projects</h2>';
        $shown = array_filter($data['projects'], fn($p) => $p['status'] === 'Completed' || $p['github_link']);
        if (!$shown) echo '<p class="muted">No finished projects yet.</p>';
        echo '<div class="grid">';
        foreach ($shown as $p) {
            echo '<article class="card project"><span class="tag ' . ($p['status'] === 'Completed' ? 'ok' : '') . '">' . Page::e($p['status']) . '</span>';
            echo '<h3>' . Page::e($p['title']) . '</h3><p class="muted small">' . Page::e($p['technologies']) . ' &middot; ' . Page::e($p['level']) . '</p>';
            if ($p['github_link']) echo '<a class="btn small ghost" href="' . Page::e($p['github_link']) . '" target="_blank" rel="noopener">View code on GitHub</a>';
            echo '</article>';
        }
        echo '</div>';

        echo '<h2 class="sub">Certificates</h2>';
        if (!$data['certificates']) echo '<p class="muted">No certificates yet.</p>';
        echo '<div class="grid">';
        foreach ($data['certificates'] as $c) {
            echo '<a class="card project" href="index.php?page=certificate&code=' . Page::e($c['certificate_code']) . '">🎓 <h3>' . Page::e($c['title']) . '</h3>';
            echo '<p class="muted small">Completed ' . Page::e(substr($c['completed_at'], 0, 10)) . ' &middot; ID ' . Page::e($c['certificate_code']) . '</p></a>';
        }
        echo '</div>';
        Page::footer();
    }
}
