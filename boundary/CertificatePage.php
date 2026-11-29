<?php
/**
 * CertificatePage (Boundary class)
 * Shows a printable certificate, and the public page that verifies a certificate code.
 */
require_once __DIR__ . '/Page.php';
require_once __DIR__ . '/../control/CourseManager.php';

class CertificatePage
{
    /** index.php?page=certificate&code=... */
    public function handle(): void
    {
        $cert = (new CourseManager())->getCertificate($_GET['code'] ?? '');
        if ($cert === null) {
            Page::go('index.php?page=verify');
        }
        Page::header('Certificate');
        echo '<div class="no-print center"><button class="btn small" onclick="window.print()">Print / Save as PDF</button></div>';
        echo '<div class="certificate"><p class="cert-brand">Dev<span>Path</span></p>';
        echo '<p class="cert-label">CERTIFICATE OF COMPLETION</p><p>This certifies that</p>';
        echo '<h1>' . Page::e($cert['full_name']) . '</h1><p>has successfully completed the course</p>';
        echo '<h2>' . Page::e($cert['title']) . '</h2>';
        echo '<p class="muted">' . (int) $cert['lessons'] . ' video lessons &middot; Completed on ' . Page::e(date('d F Y', strtotime($cert['completed_at']))) . '</p>';
        echo '<p class="cert-code">Certificate ID: <b>' . Page::e($cert['certificate_code']) . '</b><br>Verify at index.php?page=verify</p></div>';
        Page::footer();
    }

    /** index.php?page=verify - anyone (for example a company) can check a certificate code. */
    public function verify(): void
    {
        $code = trim($_GET['code'] ?? '');
        $cert = $code !== '' ? (new CourseManager())->getCertificate($code) : null;
        Page::header('Verify certificate', 'verify');
        echo '<section class="card form"><h1>Verify a certificate</h1><p class="muted">Enter the certificate ID to check that it is real.</p>';
        echo '<form method="get"><input type="hidden" name="page" value="verify">';
        echo '<label>Certificate ID<input name="code" value="' . Page::e($code) . '" required></label>';
        echo '<button class="btn" type="submit">Verify</button></form>';
        if ($code !== '') {
            if ($cert) {
                echo '<div class="alert success">&#10003; Valid certificate: <b>' . Page::e($cert['full_name']) . '</b> completed <b>'
                    . Page::e($cert['title']) . '</b> on ' . Page::e(substr($cert['completed_at'], 0, 10)) . '.</div>';
            } else {
                echo '<div class="alert error">No certificate has this ID.</div>';
            }
        }
        echo '</section>';
        Page::footer();
    }
}
