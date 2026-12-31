<?php

/**
 * Ernest Gateway Education Services - Services & Facilities Manager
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
            $titles = $_POST['service_title'] ?? [];
            $descs  = $_POST['service_desc'] ?? [];
            $images = $_POST['service_image'] ?? [];
            $icons  = $_POST['service_icon'] ?? [];
            $ids    = $_POST['service_id'] ?? [];

            $services = [];
            foreach ($ids as $index => $id) {
                $services[] = [
                    'id'          => (int)$id,
                    'title'       => trim($titles[$index] ?? ''),
                    'description' => trim($descs[$index] ?? ''),
                    'image'       => trim($images[$index] ?? 'assets/images/2222.jpg'),
                    'icon'        => trim($icons[$index] ?? 'fas fa-graduation-cap')
                ];
            }

            if ($contentModel->setList('services', $services)) {
                $message = 'Services and facilities updated successfully!';
            } else {
                $error = 'Failed to update services.';
            }

        } elseif ($action === 'add') {
            $newService = [
                'title'       => trim($_POST['title'] ?? ''),
                'description' => trim($_POST['description'] ?? ''),
                'image'       => trim($_POST['image'] ?? 'assets/images/2222.jpg'),
                'icon'        => trim($_POST['icon'] ?? 'fas fa-graduation-cap')
            ];

            if (empty($newService['title'])) {
                $error = 'Please provide a title for the service.';
            } else {
                $contentModel->addListItem('services', $newService);
                $message = 'New service added successfully!';
            }

        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $contentModel->deleteListItem('services', $id);
                $message = 'Service removed successfully!';
            }
        }
    }
}

$siteData = $contentModel->get();
$services = $siteData['services'] ?? [];

$pageTitle = 'Services & Facilities';
$activeTab = 'services';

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
        <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.3px;">School Services & Facilities</h2>
        <p style="color: var(--text-muted); font-size: 0.88rem;">Manage academic offerings, extracurriculars, transport, sports, and campus facilities</p>
    </div>
    <button type="button" class="btn btn-accent" onclick="openModal('addServiceModal')">
        <i class="fa-solid fa-plus"></i>
        <span>Add Service</span>
    </button>
</div>

<form action="services.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="save_all">

    <?php if (empty($services)): ?>
        <div class="admin-card" style="padding: 56px 24px; text-align: center;">
            <i class="fa-solid fa-cubes" style="font-size: 2.8rem; color: #cbd5e1; margin-bottom: 14px;"></i>
            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin-bottom: 6px;">No Services or Facilities Listed</h3>
            <p style="color: var(--text-muted); margin-bottom: 20px; font-size: 0.88rem;">Add your school facilities like libraries, computer labs, sports grounds, and school transport.</p>
            <button type="button" class="btn btn-primary" onclick="openModal('addServiceModal')">
                <i class="fa-solid fa-plus"></i>
                <span>Add First Service</span>
            </button>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <?php foreach ($services as $idx => $svc): ?>
                <?php 
                    $svcId = htmlspecialchars($svc['id'] ?? ($idx + 1));
                    $imgUrl = htmlspecialchars($svc['image'] ?? 'assets/images/2222.jpg');
                    $iconClass = htmlspecialchars($svc['icon'] ?? 'fas fa-graduation-cap');
                ?>
                <div class="admin-card">
                    <div class="card-header" style="background-color: #fafbfc;">
                        <div class="card-title">
                            <span style="background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: #fff; width: 28px; height: 28px; border-radius: var(--radius-xs); display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 700;">
                                <?= $idx + 1 ?>
                            </span>
                            <i class="<?= $iconClass ?>" style="color: var(--primary); font-size: 1.1rem; margin-left: 4px;"></i>
                            <span><?= htmlspecialchars($svc['title'] ?? 'Service') ?></span>
                        </div>
                        <button type="button" class="btn btn-danger btn-sm" onclick="confirmDeleteService(<?= $svcId ?>)">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Remove</span>
                        </button>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="service_id[]" value="<?= $svcId ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Service Title <span class="required">*</span></label>
                                <input type="text" name="service_title[]" class="form-control" required value="<?= htmlspecialchars($svc['title'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label">FontAwesome Icon Class</label>
                                <input type="text" name="service_icon[]" class="form-control" placeholder="e.g. fas fa-book-reader" value="<?= $iconClass ?>">
                                <div class="form-hint">Preview: <i class="<?= $iconClass ?>" style="color: var(--primary);"></i> <code><?= $iconClass ?></code></div>
                            </div>

                            <div class="form-group full-width">
                                <label class="form-label">Description</label>
                                <textarea name="service_desc[]" class="form-control" rows="2"><?= htmlspecialchars($svc['description'] ?? '') ?></textarea>
                            </div>

                            <div class="form-group full-width">
                                <label class="form-label">Service Image</label>
                                <div class="image-upload-wrapper">
                                    <img src="../<?= $imgUrl ?>" id="preview_svc_<?= $idx ?>" class="image-preview-box" alt="Service Preview" onerror="this.src='../assets/images/2222.jpg'">
                                    <div style="flex: 1;">
                                        <input type="text" name="service_image[]" id="input_svc_img_<?= $idx ?>" class="form-control" value="<?= $imgUrl ?>" style="margin-bottom: 8px;">
                                        <input type="file" accept="image/*" data-target-url="input_svc_img_<?= $idx ?>" data-preview="preview_svc_<?= $idx ?>">
                                        <div class="form-hint">Upload facility photo or provide relative path e.g. <code>assets/images/2222.jpg</code></div>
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
                    <span>Save Services Updates</span>
                </button>
            </div>
        </div>
    <?php endif; ?>
</form>

<!-- Add Service Modal -->
<div class="modal-overlay" id="addServiceModal">
    <div class="modal-card">
        <div class="modal-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-cubes" style="color: var(--primary); font-size: 1.25rem;"></i>
                <h3 class="modal-title">Add New Service / Facility</h3>
            </div>
            <button type="button" class="modal-close" onclick="closeModal('addServiceModal')">&times;</button>
        </div>
        <form action="services.php" method="POST">
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label class="form-label">Service Title <span class="required">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Modern Science & ICT Laboratories" required>
                </div>

                <div class="form-group">
                    <label class="form-label">FontAwesome Icon</label>
                    <input type="text" name="icon" class="form-control" value="fas fa-flask" placeholder="e.g. fas fa-graduation-cap or fas fa-bus">
                </div>

                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Explain what makes this service unique for students..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Image Path or Upload</label>
                    <div class="image-upload-wrapper">
                        <img src="../assets/images/2222.jpg" id="preview_modal_svc" class="image-preview-box" alt="Preview">
                        <div style="flex: 1;">
                            <input type="text" name="image" id="input_modal_svc_img" class="form-control" value="assets/images/2222.jpg" style="margin-bottom: 6px;">
                            <input type="file" accept="image/*" data-target-url="input_modal_svc_img" data-preview="preview_modal_svc">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addServiceModal')">Cancel</button>
                <button type="submit" class="btn btn-accent">
                    <i class="fa-solid fa-plus"></i>
                    <span>Add Service</span>
                </button>
            </div>
        </form>
    </div>
</div>

<form id="deleteServiceForm" action="services.php" method="POST" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteServiceId" value="0">
</form>

<script>
function confirmDeleteService(id) {
    if (confirm('Are you sure you want to delete this service?')) {
        document.getElementById('deleteServiceId').value = id;
        document.getElementById('deleteServiceForm').submit();
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
