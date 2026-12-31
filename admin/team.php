<?php

/**
 * Ernest Gateway Education Services - Staff & Leadership Team Manager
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
            $names  = $_POST['admin_name'] ?? [];
            $titles = $_POST['admin_title'] ?? [];
            $images = $_POST['admin_image'] ?? [];
            $bios   = $_POST['admin_bio'] ?? [];
            $ids    = $_POST['admin_id'] ?? [];

            $team = [];
            foreach ($ids as $index => $id) {
                $team[] = [
                    'id'    => (int)$id,
                    'name'  => trim($names[$index] ?? ''),
                    'title' => trim($titles[$index] ?? ''),
                    'image' => trim($images[$index] ?? 'assets/images/hm.jpg'),
                    'bio'   => trim($bios[$index] ?? '')
                ];
            }

            if ($contentModel->setList('administrators', $team)) {
                $message = 'Leadership team updated successfully!';
            } else {
                $error = 'Failed to update leadership team.';
            }

        } elseif ($action === 'add') {
            $newMember = [
                'name'  => trim($_POST['name'] ?? ''),
                'title' => trim($_POST['title'] ?? ''),
                'image' => trim($_POST['image'] ?? 'assets/images/hm.jpg'),
                'bio'   => trim($_POST['bio'] ?? '')
            ];

            if (empty($newMember['name']) || empty($newMember['title'])) {
                $error = 'Please provide both a name and designation title.';
            } else {
                $contentModel->addListItem('administrators', $newMember);
                $message = 'New administrator added successfully!';
            }

        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $contentModel->deleteListItem('administrators', $id);
                $message = 'Administrator removed successfully!';
            }
        }
    }
}

$siteData = $contentModel->get();
$team     = $siteData['administrators'] ?? [];

$pageTitle = 'Staff & Leadership';
$activeTab = 'team';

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
        <h2 style="font-size: 1.35rem; font-weight: 800; color: var(--text-main); letter-spacing: -0.3px;">School Leadership & Administration</h2>
        <p style="color: var(--text-muted); font-size: 0.88rem;">Manage school heads, directors, and administrative leadership profiles</p>
    </div>
    <button type="button" class="btn btn-accent" onclick="openModal('addAdminModal')">
        <i class="fa-solid fa-user-plus"></i>
        <span>Add Administrator</span>
    </button>
</div>

<form action="team.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="save_all">

    <?php if (empty($team)): ?>
        <div class="admin-card" style="padding: 56px 24px; text-align: center;">
            <i class="fa-solid fa-user-tie" style="font-size: 2.8rem; color: #cbd5e1; margin-bottom: 14px;"></i>
            <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin-bottom: 6px;">No Administrators Listed</h3>
            <p style="color: var(--text-muted); margin-bottom: 20px; font-size: 0.88rem;">Add your school principal, headteacher, or directors to feature on the website.</p>
            <button type="button" class="btn btn-primary" onclick="openModal('addAdminModal')">
                <i class="fa-solid fa-user-plus"></i>
                <span>Add First Leader</span>
            </button>
        </div>
    <?php else: ?>
        <div style="display: flex; flex-direction: column; gap: 24px;">
            <?php foreach ($team as $idx => $admin): ?>
                <?php 
                    $adminId = htmlspecialchars($admin['id'] ?? ($idx + 1));
                    $imgUrl = htmlspecialchars($admin['image'] ?? 'assets/images/hm.jpg');
                ?>
                <div class="admin-card">
                    <div class="card-header" style="background-color: #fafbfc;">
                        <div class="card-title">
                            <span style="background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); color: #fff; width: 28px; height: 28px; border-radius: var(--radius-xs); display: inline-flex; align-items: center; justify-content: center; font-size: 0.85rem; font-weight: 700;">
                                <?= $idx + 1 ?>
                            </span>
                            <span><?= htmlspecialchars($admin['name'] ?? 'Administrator') ?></span>
                            <span class="badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 0.75rem;">
                                <?= htmlspecialchars($admin['title'] ?? 'Staff') ?>
                            </span>
                        </div>
                        <button type="button" class="btn btn-danger btn-sm" onclick="confirmDeleteAdmin(<?= $adminId ?>)">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Remove</span>
                        </button>
                    </div>
                    <div class="card-body">
                        <input type="hidden" name="admin_id[]" value="<?= $adminId ?>">

                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Full Name <span class="required">*</span></label>
                                <input type="text" name="admin_name[]" class="form-control" required value="<?= htmlspecialchars($admin['name'] ?? '') ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Position / Designation <span class="required">*</span></label>
                                <input type="text" name="admin_title[]" class="form-control" required value="<?= htmlspecialchars($admin['title'] ?? '') ?>">
                            </div>

                            <div class="form-group full-width">
                                <label class="form-label">Professional Biography</label>
                                <textarea name="admin_bio[]" class="form-control" rows="2"><?= htmlspecialchars($admin['bio'] ?? '') ?></textarea>
                            </div>

                            <div class="form-group full-width">
                                <label class="form-label">Profile Photo</label>
                                <div class="image-upload-wrapper">
                                    <img src="../<?= $imgUrl ?>" id="preview_admin_<?= $idx ?>" class="image-preview-box" alt="Staff Preview" onerror="this.src='../assets/images/hm.jpg'">
                                    <div style="flex: 1;">
                                        <input type="text" name="admin_image[]" id="input_admin_img_<?= $idx ?>" class="form-control" value="<?= $imgUrl ?>" style="margin-bottom: 8px;">
                                        <input type="file" accept="image/*" data-target-url="input_admin_img_<?= $idx ?>" data-preview="preview_admin_<?= $idx ?>">
                                        <div class="form-hint">Upload a portrait photo or specify existing file e.g. <code>assets/images/hm.jpg</code></div>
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
                    <span>Save Administrators Updates</span>
                </button>
            </div>
        </div>
    <?php endif; ?>
</form>

<!-- Add Administrator Modal -->
<div class="modal-overlay" id="addAdminModal">
    <div class="modal-card">
        <div class="modal-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-user-tie" style="color: var(--primary); font-size: 1.25rem;"></i>
                <h3 class="modal-title">Add School Administrator</h3>
            </div>
            <button type="button" class="modal-close" onclick="closeModal('addAdminModal')">&times;</button>
        </div>
        <form action="team.php" method="POST">
            <div class="modal-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" value="add">

                <div class="form-group">
                    <label class="form-label">Full Name <span class="required">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Mr. Ssebagala Richard" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Position / Role <span class="required">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Head Teacher / Academic Dean" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Short Biography</label>
                    <textarea name="bio" class="form-control" rows="2" placeholder="Brief note on experience, qualifications or background..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Profile Photo</label>
                    <div class="image-upload-wrapper">
                        <img src="../assets/images/hm.jpg" id="preview_modal_admin" class="image-preview-box" alt="Preview">
                        <div style="flex: 1;">
                            <input type="text" name="image" id="input_modal_admin_img" class="form-control" value="assets/images/hm.jpg" style="margin-bottom: 6px;">
                            <input type="file" accept="image/*" data-target-url="input_modal_admin_img" data-preview="preview_modal_admin">
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addAdminModal')">Cancel</button>
                <button type="submit" class="btn btn-accent">
                    <i class="fa-solid fa-plus"></i>
                    <span>Add Administrator</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Hidden Delete Form -->
<form id="deleteAdminForm" action="team.php" method="POST" style="display: none;">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
    <input type="hidden" name="action" value="delete">
    <input type="hidden" name="id" id="deleteAdminId" value="0">
</form>

<script>
function confirmDeleteAdmin(id) {
    if (confirm('Are you sure you want to remove this administrator?')) {
        document.getElementById('deleteAdminId').value = id;
        document.getElementById('deleteAdminForm').submit();
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
