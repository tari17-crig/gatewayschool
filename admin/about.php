<?php

/**
 * Ernest Gateway Education Services - About Us & Vision Manager
 * Version 2.2.0 (2026 UI/UX Redesign)
 */

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/models/SiteContent.php';

$contentModel = new SiteContent();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed (CSRF token mismatch).';
    } else {
        $aboutData = [
            'founding_year' => trim($_POST['founding_year'] ?? '2011'),
            'story_intro'   => trim($_POST['story_intro'] ?? ''),
            'story_body'    => trim($_POST['story_body'] ?? ''),
            'vision'        => trim($_POST['vision'] ?? ''),
            'mission'       => trim($_POST['mission'] ?? ''),
            'holistic_text' => trim($_POST['holistic_text'] ?? ''),
            'stats'         => [
                'years'     => trim($_POST['stat_years'] ?? '15+'),
                'students'  => trim($_POST['stat_students'] ?? '1,200+'),
                'teachers'  => trim($_POST['stat_teachers'] ?? '85+'),
                'pass_rate' => trim($_POST['stat_pass_rate'] ?? '99.8%')
            ]
        ];

        if ($contentModel->updateSection('about', $aboutData)) {
            $message = 'About Us information and school story updated successfully!';
        } else {
            $error = 'Failed to save About Us information.';
        }
    }
}

$siteData = $contentModel->get();
$about    = $siteData['about'] ?? [];
$stats    = $about['stats'] ?? [];

$pageTitle = 'About Us & Vision';
$activeTab = 'about';

require_once __DIR__ . '/includes/header.php';
?>

<?php if (!empty($message)): ?>
    <div class="alert alert-success alert-auto-dismiss">
        <i class="fa-solid fa-circle-check"></i>
        <span><?= htmlspecialchars($message) ?></span>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span><?= htmlspecialchars($error) ?></span>
    </div>
<?php endif; ?>

<form action="about.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

    <!-- Key Statistics -->
    <div class="admin-card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-chart-line" style="color: var(--primary);"></i>
                    Key Performance Metrics & Stats
                </div>
                <div class="card-subtitle">Numerical highlights displayed across the homepage and about page</div>
            </div>
        </div>
        <div class="card-body">
            <div class="form-grid-3">
                <div class="form-group">
                    <label class="form-label">Years of Educational Service</label>
                    <input type="text" name="stat_years" class="form-control" placeholder="e.g. 15+" value="<?= htmlspecialchars($stats['years'] ?? '15+') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Enrolled Students</label>
                    <input type="text" name="stat_students" class="form-control" placeholder="e.g. 1,200+" value="<?= htmlspecialchars($stats['students'] ?? '1,200+') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Qualified Teachers & Staff</label>
                    <input type="text" name="stat_teachers" class="form-control" placeholder="e.g. 85+" value="<?= htmlspecialchars($stats['teachers'] ?? '85+') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Academic Pass Rate</label>
                    <input type="text" name="stat_pass_rate" class="form-control" placeholder="e.g. 99.8%" value="<?= htmlspecialchars($stats['pass_rate'] ?? '99.8%') ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- School Story & History -->
    <div class="admin-card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-book-open" style="color: var(--primary);"></i>
                    Our Story & History
                </div>
                <div class="card-subtitle">The founding background and growth of Ernest Gateway Education Services</div>
            </div>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Founding Year</label>
                    <input type="text" name="founding_year" class="form-control" value="<?= htmlspecialchars($about['founding_year'] ?? '2011') ?>">
                </div>

                <div class="form-group full-width">
                    <label class="form-label">Homepage Story Summary</label>
                    <textarea name="story_intro" class="form-control" rows="3"><?= htmlspecialchars($about['story_intro'] ?? '') ?></textarea>
                    <div class="form-hint">Shown in the About section on the main homepage</div>
                </div>

                <div class="form-group full-width">
                    <label class="form-label">Full School Story (About Us Page)</label>
                    <textarea name="story_body" class="form-control" rows="5"><?= htmlspecialchars($about['story_body'] ?? '') ?></textarea>
                    <div class="form-hint">Detailed narrative shown on aboutus.html</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Vision, Mission & Philosophy -->
    <div class="admin-card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-compass" style="color: var(--primary);"></i>
                    Vision, Mission & Holistic Education
                </div>
                <div class="card-subtitle">Guiding principles and pedagogical approach</div>
            </div>
        </div>
        <div class="card-body">
            <div class="form-group">
                <label class="form-label">Our Vision</label>
                <textarea name="vision" class="form-control" rows="3"><?= htmlspecialchars($about['vision'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Our Mission</label>
                <textarea name="mission" class="form-control" rows="3"><?= htmlspecialchars($about['mission'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-label">Holistic Education Philosophy</label>
                <textarea name="holistic_text" class="form-control" rows="3"><?= htmlspecialchars($about['holistic_text'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Save About Us Content</span>
            </button>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
