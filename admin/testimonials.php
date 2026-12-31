<?php

/**
 * Ernest Gateway Education Services - Testimonials Manager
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
        $action = $_POST['action'] ?? '';

        if ($action === 'save_all') {
            $names   = $_POST['testi_name'] ?? [];
            $roles   = $_POST['testi_role'] ?? [];
            $quotes  = $_POST['testi_quote'] ?? [];
            $ratings = $_POST['testi_rating'] ?? [];
            $ids     = $_POST['testi_id'] ?? [];

            $testimonials = [];
            foreach ($ids as $index => $id) {
                $testimonials[] = [
                    'id'     => (int)$id,
                    'name'   => trim($names[$index] ?? ''),
                    'role'   => trim($roles[$index] ?? 'Parent'),
                    'quote'  => trim($quotes[$index] ?? ''),
                    'rating' => min(5, max(1, (int)($ratings[$index] ?? 5)))
                ];
            }

            if ($contentModel->setList('testimonials', $testimonials)) {
                $message = 'Testimonials updated successfully!';
            } else {
                $error = 'Failed to update testimonials.';
            }

        } elseif ($action === 'add') {
            $newTestimonial = [
                'name'   => trim($_POST['name'] ?? ''),
                'role'   => trim($_POST['role'] ?? 'Parent'),
                'quote'  => trim($_POST['quote'] ?? ''),
                'rating' => min(5, max(1, (int)($_POST['rating'] ?? 5)))
            ];

            if (empty($newTestimonial['name']) || empty($newTestimonial['quote'])) {
                $error = 'Please provide both the person\'s name and their testimonial quote.';
            } else {
                $contentModel->addListItem('testimonials', $newTestimonial);
                $message = 'New testimonial added successfully!';
            }

        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $contentModel->deleteListItem('testimonials', $id);
                $message = 'Testimonial removed successfully!';
            }
        }
    }
}

$siteData     = $contentModel->get();
$testimonials = $siteData['testimonials'] ?? [];

$pageTitle = 'Testimonials';
$activeTab = 'testimonials';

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

<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 14px;">
    <div>
        <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.3px;">Parent & Student Testimonials</h2>
        <p style="color: var(--text-muted); font-size: 0.88rem;">Manage quotes, ratings, and endorsements featured on the homepage</p>
    </div>
    <button type="button" class="btn btn-accent" onclick="openModal('addTestimonialModal')">
        <i class="fa-solid fa-plus"></i>
        <span>Add Testimonial</span>
    </button>
</div>

<form action="testimonials.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="save_all">

    <?php if (empty($testimonials)): ?>
        <div class="admin-card" style="padding: 56px 24px; text-align: center;">
            <i class="fa-solid fa-quote-left" style="font-size: 2.8rem; color: #cbd5e1; margin-bottom: 14px;"></i>
            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin-bottom: 6px;">No Testimonials Listed</h3>
            <p style="color: var(--text-muted); margin-bottom: 20px; font-size: 0.88rem;">Add authentic feedback from parents, guardians, and students to build trust.</p>
            <button type="button" class="btn btn-primary" onclick="openModal('addTestimonialModal')">
                <i class="fa-solid fa-plus"></i>
                <span>Add First Testimonial</span>
            </button>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <?php foreach ($testimonials as $idx => $testi): ?>
                <?php 
                    $testiId = htmlspecialchars($testi['id'] ?? ($idx + 1)); 
                    $rating = (int)($testi['rating'] ?? 5);
                ?>
                <div class="admin-card">
                    <div class="card-header" style="background-color: #fafbfc;">
                        <div class="card-title">
                            <span style="background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: #fff; width: 28px; height: 28px; border-radius: var(--radius-xs); display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 700;">
                                <?= $idx + 1 ?>
                            </span>
                            <span><?= htmlspecialchars($testi['name'] ?? 'Testimonial') ?></span>
                            <span class="badge" style="background: #fdf2f8; color: #db2777; border: 1px solid #fbcfe8; font-size: 0.75rem;">
                                <?= htmlspecialchars($testi['role'] ?? 'Parent') ?>
                            </span>
                            <span style="color: #f59e0b; margin-left: 6px; font-size: 0.88rem;">
                                <?= str_repeat('★', $rating) ?>
                            </span>
                        </div>
                        <button type="button" class="btn btn-danger btn-sm" onclick="confirmDeleteTestimonial(<?= $testiId ?>)">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Remove</span>
                        </button>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="testi_id[]" value="<?= $testiId ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Person Name <span class="required">*</span></label>
                                <input type="text" name="testi_name[]" class="form-control" required value="<?= htmlspecialchars($testi['name'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Role / Affiliation</label>
                                <input type="text" name="testi_role[]" class="form-control" placeholder="e.g. Parent, Alumni, Student" value="<?= htmlspecialchars($testi['role'] ?? 'Parent') ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Rating (Stars: 1 - 5)</label>
                                <select name="testi_rating[]" class="form-control">
                                    <?php for ($r = 5; $r >= 1; $r--): ?>
                                        <option value="<?= $r ?>" <?= ($rating === $r) ? 'selected' : '' ?>>
                                             <?= str_repeat('★', $r) . ' (' . $r . ' stars)' ?>
                                        </option>
                                    <?php endfor; ?>
                                </select>
                            </div>

                            <div class="form-group full-width">
                                <label class="form-label">Testimonial Quote <span class="required">*</span></label>
                                <textarea name="testi_quote[]" class="form-control" rows="3" required><?= htmlspecialchars($testi['quote'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div style="text-align: right; margin-bottom: 30px;">
                <button type="submit" class="btn btn-primary" style="padding: 12px 28px;">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Save Testimonials Updates</span>
                </button>
            </div>
        </div>
    <?php endif; ?>
</form>

<!-- Add Testimonial Modal -->
<div class="modal-overlay" id="addTestimonialModal">
    <div class="modal-card">
        <div class="modal-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-quote-left" style="color: var(--primary); font-size: 1.25rem;"></i>
                <h3 class="modal-title">Add New Testimonial</h3>
            </div>
            <button type="button" class="modal-close" onclick="closeModal('addTestimonialModal')">&times;</button>
        </div>
        <form action="testimonials.php" method="POST">
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label class="form-label">Person Name <span class="required">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Mrs. Sarah Namutebi" required>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Role</label>
                        <input type="text" name="role" class="form-control" value="Parent" placeholder="Parent / Alumni / Student">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Rating</label>
                        <select name="rating" class="form-control">
                            <option value="5" selected>★★★★★ (5 stars)</option>
                            <option value="4">★★★★☆ (4 stars)</option>
                            <option value="3">★★★☆☆ (3 stars)</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Testimonial Quote <span class="required">*</span></label>
                    <textarea name="quote" class="form-control" rows="3" placeholder="Share their positive feedback..." required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addTestimonialModal')">Cancel</button>
                <button type="submit" class="btn btn-accent">
                    <i class="fa-solid fa-plus"></i>
                    <span>Add Testimonial</span>
                </button>
            </div>
        </form>
    </div>
</div>

<form id="deleteTestimonialForm" action="testimonials.php" method="POST" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteTestimonialId" value="0">
</form>

<script>
function confirmDeleteTestimonial(id) {
    if (confirm('Are you sure you want to delete this testimonial?')) {
        document.getElementById('deleteTestimonialId').value = id;
        document.getElementById('deleteTestimonialForm').submit();
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
