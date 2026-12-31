<?php

/**
 * Ernest Gateway Education Services - Hero Slider Manager
 * Version 2.2.0 (2026 UI/UX Redesign)
 */

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/models/SiteContent.php';

$contentModel = new SiteContent();
$message = '';
$error = '';

// Handle actions: add, update, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed (CSRF token mismatch).';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save_all') {
            // Update all existing slides in batch
            $titles      = $_POST['slide_title'] ?? [];
            $subtitles   = $_POST['slide_subtitle'] ?? [];
            $images      = $_POST['slide_image'] ?? [];
            $buttonTexts = $_POST['slide_btn_text'] ?? [];
            $buttonLinks = $_POST['slide_btn_link'] ?? [];
            $ids         = $_POST['slide_id'] ?? [];

            $slides = [];
            foreach ($ids as $index => $id) {
                $slides[] = [
                    'id'          => (int)$id,
                    'title'       => trim($titles[$index] ?? ''),
                    'subtitle'    => trim($subtitles[$index] ?? ''),
                    'image'       => trim($images[$index] ?? 'assets/images/real.jpg'),
                    'button_text' => trim($buttonTexts[$index] ?? 'Learn More'),
                    'button_link' => trim($buttonLinks[$index] ?? 'aboutus.html')
                ];
            }

            if ($contentModel->setList('hero_slides', $slides)) {
                $message = 'Hero slides updated successfully!';
            } else {
                $error = 'Failed to save slides.';
            }

        } elseif ($action === 'add') {
            $newSlide = [
                'title'       => trim($_POST['title'] ?? 'New Slide Title'),
                'subtitle'    => trim($_POST['subtitle'] ?? 'Describe your school achievements or programs'),
                'image'       => trim($_POST['image'] ?? 'assets/images/real.jpg'),
                'button_text' => trim($_POST['button_text'] ?? 'Enroll Now'),
                'button_link' => trim($_POST['button_link'] ?? 'addmission.html')
            ];

            $contentModel->addListItem('hero_slides', $newSlide);
            $message = 'New hero slide added successfully!';

        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $contentModel->deleteListItem('hero_slides', $id);
                $message = 'Hero slide deleted successfully!';
            }
        }
    }
}

$siteData = $contentModel->get();
$slides   = $siteData['hero_slides'] ?? [];

$pageTitle = 'Hero & Slideshow';
$activeTab = 'hero';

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
        <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.3px;">Homepage Slideshow</h2>
        <p style="color: var(--text-muted); font-size: 0.88rem;">Manage high-impact hero banners appearing at the very top of the homepage</p>
    </div>
    <button type="button" class="btn btn-accent" onclick="openModal('addSlideModal')">
        <i class="fa-solid fa-plus"></i>
        <span>Add New Slide</span>
    </button>
</div>

<!-- Slides Editor Form -->
<form action="hero.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="save_all">

    <?php if (empty($slides)): ?>
        <div class="admin-card" style="padding: 56px 24px; text-align: center;">
            <i class="fa-solid fa-images" style="font-size: 2.8rem; color: #cbd5e1; margin-bottom: 14px;"></i>
            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin-bottom: 6px;">No Hero Slides Created</h3>
            <p style="color: var(--text-muted); margin-bottom: 20px; font-size: 0.88rem;">Create your first homepage slideshow banner to welcome parents and students.</p>
            <button type="button" class="btn btn-primary" onclick="openModal('addSlideModal')">
                <i class="fa-solid fa-plus"></i>
                <span>Create First Slide</span>
            </button>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <?php foreach ($slides as $idx => $slide): ?>
                <?php 
                    $slideId = htmlspecialchars($slide['id'] ?? ($idx + 1));
                    $imgUrl = htmlspecialchars($slide['image'] ?? 'assets/images/real.jpg');
                ?>
                <div class="admin-card">
                    <div class="card-header" style="background-color: #fafbfc;">
                        <div class="card-title">
                            <span style="background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: #fff; width: 28px; height: 28px; border-radius: var(--radius-xs); display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 700;">
                                <?= $idx + 1 ?>
                            </span>
                            <span>Slide #<?= $slideId ?> &bull; <?= htmlspecialchars($slide['title'] ?? 'Untitled Slide') ?></span>
                        </div>
                        <button type="button" class="btn btn-danger btn-sm" onclick="confirmDeleteSlide(<?= $slideId ?>)">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Delete</span>
                        </button>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="slide_id[]" value="<?= $slideId ?>">
                        
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label class="form-label">Slide Headline Title <span class="required">*</span></label>
                                <input type="text" name="slide_title[]" class="form-control" required value="<?= htmlspecialchars($slide['title'] ?? '') ?>">
                            </div>

                            <div class="form-group full-width">
                                <label class="form-label">Subtitle / Description</label>
                                <textarea name="slide_subtitle[]" class="form-control" rows="2"><?= htmlspecialchars($slide['subtitle'] ?? '') ?></textarea>
                            </div>

                            <div class="form-grid" style="grid-column: 1 / -1;">
                                <div class="form-group">
                                    <label class="form-label">Button Text</label>
                                    <input type="text" name="slide_btn_text[]" class="form-control" value="<?= htmlspecialchars($slide['button_text'] ?? 'Enroll Now') ?>">
                                </div>

                                <div class="form-group">
                                    <label class="form-label">Button Link URL</label>
                                    <input type="text" name="slide_btn_link[]" class="form-control" value="<?= htmlspecialchars($slide['button_link'] ?? 'addmission.html') ?>">
                                </div>
                            </div>

                            <div class="form-group full-width">
                                <label class="form-label">Slide Background Image</label>
                                <div class="image-upload-wrapper">
                                    <img src="../<?= $imgUrl ?>" id="preview_slide_<?= $idx ?>" class="image-preview-box" alt="Slide Preview" onerror="this.src='../assets/images/real.jpg'">
                                    <div style="flex: 1;">
                                        <input type="text" name="slide_image[]" id="input_slide_img_<?= $idx ?>" class="form-control" value="<?= $imgUrl ?>" style="margin-bottom: 8px;">
                                        <input type="file" accept="image/*" data-target-url="input_slide_img_<?= $idx ?>" data-preview="preview_slide_<?= $idx ?>">
                                        <div class="form-hint">Upload new image or provide relative path like <code>assets/images/real.jpg</code></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div style="text-align: right; margin-bottom: 30px;">
                <button type="submit" class="btn btn-primary" style="padding: 12px 28px;">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Save All Slides Changes</span>
                </button>
            </div>
        </div>
    <?php endif; ?>
</form>

<!-- Add Slide Modal -->
<div class="modal-overlay" id="addSlideModal">
    <div class="modal-card">
        <div class="modal-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-photo-film" style="color: var(--primary); font-size: 1.25rem;"></i>
                <h3 class="modal-title">Add New Hero Slide</h3>
            </div>
            <button type="button" class="modal-close" onclick="closeModal('addSlideModal')">&times;</button>
        </div>
        <form action="hero.php" method="POST">
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label class="form-label">Headline Title <span class="required">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Inspiring Future Leaders" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Subtitle / Hook</label>
                    <textarea name="subtitle" class="form-control" rows="2" placeholder="Brief supporting description..."></textarea>
                </div>

                <div class="form-grid">
                    <div class="form-group">
                        <label class="form-label">Button Text</label>
                        <input type="text" name="button_text" class="form-control" value="Enroll Now">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Button Link URL</label>
                        <input type="text" name="button_link" class="form-control" value="addmission.html">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Slide Image Path or Upload</label>
                    <div class="image-upload-wrapper">
                        <img src="../assets/images/real.jpg" id="preview_modal_slide" class="image-preview-box" alt="Preview">
                        <div style="flex: 1;">
                            <input type="text" name="image" id="input_modal_slide_img" class="form-control" value="assets/images/real.jpg" style="margin-bottom: 6px;">
                            <input type="file" accept="image/*" data-target-url="input_modal_slide_img" data-preview="preview_modal_slide">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addSlideModal')">Cancel</button>
                <button type="submit" class="btn btn-accent">
                    <i class="fa-solid fa-plus"></i>
                    <span>Create Slide</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Hidden Delete Form -->
<form id="deleteSlideForm" action="hero.php" method="POST" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteSlideId" value="0">
</form>

<script>
function confirmDeleteSlide(id) {
    if (confirm('Are you sure you want to delete this hero slide?')) {
        document.getElementById('deleteSlideId').value = id;
        document.getElementById('deleteSlideForm').submit();
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
