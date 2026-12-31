<?php

/**
 * Ernest Gateway Education Services - Admin Security & Account Settings
 * Version 2.2.0 (2026 UI/UX Redesign)
 */

require_once __DIR__ . '/includes/auth_check.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed (CSRF token mismatch).';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'update_profile') {
            $name     = trim($_POST['name'] ?? '');
            $email    = trim($_POST['email'] ?? '');
            $username = trim($_POST['username'] ?? '');

            $result = $auth->updateProfile((int)$currentUser['id'], $name, $email, $username);
            if ($result['success']) {
                $message = $result['message'];
                $currentUser = $auth->user(); // refresh
            } else {
                $error = $result['error'];
            }

        } elseif ($action === 'change_password') {
            $currentPassword = $_POST['current_password'] ?? '';
            $newPassword     = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';

            if (empty($currentPassword) || empty($newPassword)) {
                $error = 'Please fill in both current and new password.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'New password and confirmation do not match.';
            } else {
                $result = $auth->changePassword((int)$currentUser['id'], $currentPassword, $newPassword);
                if ($result['success']) {
                    $message = $result['message'];
                } else {
                    $error = $result['error'];
                }
            }
        }
    }
}

$pageTitle = 'Security & Account';
$activeTab = 'settings';

$uploadDir = dirname(__DIR__) . '/assets/images/uploads';
$isUploadWritable = is_writable($uploadDir) || (!file_exists($uploadDir) && is_writable(dirname($uploadDir)));
$isDataWritable   = is_writable(dirname(__DIR__) . '/data');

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

<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 28px; margin-bottom: 28px;">
    <!-- Profile Settings -->
    <div class="admin-card" style="margin-bottom: 0;">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-user-gear" style="color: var(--primary);"></i>
                    Administrator Profile
                </div>
                <div class="card-subtitle">Manage your personal display name and login username</div>
            </div>
        </div>
        <form action="settings.php" method="POST">
            <div class="card-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" value="update_profile">

                <div class="form-group">
                    <label class="form-label" for="name">Display Name <span class="required">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" required value="<?= htmlspecialchars($currentUser['name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="username">Login Username <span class="required">*</span></label>
                    <input type="text" id="username" name="username" class="form-control" required value="<?= htmlspecialchars($currentUser['username'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email">Admin Email Address <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" required value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>">
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-user-check"></i>
                    <span>Update Profile</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Password Change -->
    <div class="admin-card" style="margin-bottom: 0;">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-shield-halved" style="color: var(--accent);"></i>
                    Change Security Password
                </div>
                <div class="card-subtitle">Keep your administrative portal account secure</div>
            </div>
        </div>
        <form action="settings.php" method="POST">
            <div class="card-body">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label class="form-label" for="current_password">Current Password <span class="required">*</span></label>
                    <input type="password" id="current_password" name="current_password" class="form-control" placeholder="••••••••••••" required>
                </div>

                <div class="form-group">
                    <label class="form-label" for="new_password">New Password <span class="required">*</span></label>
                    <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Minimum 8 characters" required minlength="8">
                </div>

                <div class="form-group">
                    <label class="form-label" for="confirm_password">Confirm New Password <span class="required">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Repeat new password" required minlength="8">
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-accent">
                    <i class="fa-solid fa-key"></i>
                    <span>Change Password</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- System Status & Diagnostics -->
<div class="admin-card">
    <div class="card-header">
        <div>
            <div class="card-title">
                <i class="fa-solid fa-server" style="color: var(--primary);"></i>
                System & Storage Diagnostics
            </div>
            <div class="card-subtitle">Environment configurations and write permissions</div>
        </div>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 18px;">
            <div style="padding: 18px; border-radius: var(--radius-md); background: #f8fafc; border: 1.5px solid var(--border-color);">
                <div style="font-size: 0.74rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700; letter-spacing: 0.5px;">Data Directory</div>
                <div style="font-size: 1.1rem; font-weight: 800; margin-top: 6px; display: flex; align-items: center; gap: 8px; color: <?= $isDataWritable ? 'var(--success)' : 'var(--danger)' ?>;">
                    <i class="fa-solid <?= $isDataWritable ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
                    <span><?= $isDataWritable ? 'Writable (OK)' : 'Not Writable' ?></span>
                </div>
                <small style="color: var(--text-muted); display: block; margin-top: 6px;"><code>data/</code> local JSON storage</small>
            </div>

            <div style="padding: 18px; border-radius: var(--radius-md); background: #f8fafc; border: 1.5px solid var(--border-color);">
                <div style="font-size: 0.74rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700; letter-spacing: 0.5px;">Image Uploads Directory</div>
                <div style="font-size: 1.1rem; font-weight: 800; margin-top: 6px; display: flex; align-items: center; gap: 8px; color: <?= $isUploadWritable ? 'var(--success)' : 'var(--danger)' ?>;">
                    <i class="fa-solid <?= $isUploadWritable ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
                    <span><?= $isUploadWritable ? 'Writable (OK)' : 'Not Writable' ?></span>
                </div>
                <small style="color: var(--text-muted); display: block; margin-top: 6px;"><code>assets/images/uploads/</code></small>
            </div>

            <div style="padding: 18px; border-radius: var(--radius-md); background: #f8fafc; border: 1.5px solid var(--border-color);">
                <div style="font-size: 0.74rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700; letter-spacing: 0.5px;">PHP Engine Version</div>
                <div style="font-size: 1.1rem; font-weight: 800; margin-top: 6px; display: flex; align-items: center; gap: 8px; color: var(--primary);">
                    <i class="fa-brands fa-php" style="font-size: 1.35rem;"></i>
                    <span><?= phpversion() ?></span>
                </div>
                <small style="color: var(--text-muted); display: block; margin-top: 6px;">cURL, OpenSSL & JSON enabled</small>
            </div>

            <div style="padding: 18px; border-radius: var(--radius-md); background: #f8fafc; border: 1.5px solid var(--border-color);">
                <div style="font-size: 0.74rem; text-transform: uppercase; color: var(--text-muted); font-weight: 700; letter-spacing: 0.5px;">Supabase Cloud API</div>
                <div style="font-size: 1.1rem; font-weight: 800; margin-top: 6px; display: flex; align-items: center; gap: 8px; color: <?= defined('SUPABASE_URL') ? 'var(--success)' : 'var(--warning)' ?>;">
                    <i class="fa-solid <?= defined('SUPABASE_URL') ? 'fa-cloud' : 'fa-database' ?>"></i>
                    <span><?= defined('SUPABASE_URL') ? 'Cloud Connected' : 'Standalone Local' ?></span>
                </div>
                <small style="color: var(--text-muted); display: block; margin-top: 6px;"><?= defined('SUPABASE_URL') ? 'PostgREST cloud sync enabled' : 'Operating with local JSON storage' ?></small>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
