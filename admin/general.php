<?php

/**
 * Ernest Gateway Education Services - General Information & Settings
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
        $generalData = [
            'school_name'      => trim($_POST['school_name'] ?? 'Ernest Gateway Education Services'),
            'motto'            => trim($_POST['motto'] ?? ''),
            'tagline'          => trim($_POST['tagline'] ?? ''),
            'phone_primary'    => trim($_POST['phone_primary'] ?? ''),
            'phone_secondary'  => trim($_POST['phone_secondary'] ?? ''),
            'phone_tertiary'   => trim($_POST['phone_tertiary'] ?? ''),
            'email_primary'    => trim($_POST['email_primary'] ?? ''),
            'email_secondary'  => trim($_POST['email_secondary'] ?? ''),
            'address_physical' => trim($_POST['address_physical'] ?? ''),
            'address_postal'   => trim($_POST['address_postal'] ?? ''),
            'working_hours'    => trim($_POST['working_hours'] ?? ''),
            'copyright_text'   => trim($_POST['copyright_text'] ?? '')
        ];

        $socialData = [
            'facebook'  => trim($_POST['facebook'] ?? ''),
            'twitter'   => trim($_POST['twitter'] ?? ''),
            'instagram' => trim($_POST['instagram'] ?? ''),
            'linkedin'  => trim($_POST['linkedin'] ?? ''),
            'whatsapp'  => trim($_POST['whatsapp'] ?? '')
        ];

        $announcementData = [
            'enabled' => !empty($_POST['announcement_enabled']),
            'badge'   => trim($_POST['announcement_badge'] ?? 'Notice'),
            'text'    => trim($_POST['announcement_text'] ?? ''),
            'link'    => trim($_POST['announcement_link'] ?? '')
        ];

        $saved1 = $contentModel->updateSection('general', $generalData);
        $saved2 = $contentModel->updateSection('social', $socialData);
        $saved3 = $contentModel->updateSection('announcement', $announcementData);

        if ($saved1 && $saved2 && $saved3) {
            $message = 'General information and settings updated successfully! Live website has been refreshed.';
        } else {
            $error = 'Failed to save settings. Please verify write permissions on the data folder.';
        }
    }
}

$siteData     = $contentModel->get();
$general      = $siteData['general'] ?? [];
$social       = $siteData['social'] ?? [];
$announcement = $siteData['announcement'] ?? [];

$pageTitle = 'General & Contact Info';
$activeTab = 'general';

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

<form action="general.php" method="POST">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

    <!-- Top Announcement Bar Notice Settings -->
    <div class="admin-card" id="announcement">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-bullhorn" style="color: var(--accent-gold);"></i>
                    Top Announcement & Alert Banner
                </div>
                <div class="card-subtitle">Display a top banner on the live website for announcements, admissions, or alerts</div>
            </div>
            <div>
                <label style="display: inline-flex; align-items: center; gap: 10px; cursor: pointer; font-weight: 700; background: var(--bg-subtle); padding: 8px 16px; border-radius: var(--radius-full); border: 1px solid var(--border-color);">
                    <input type="checkbox" name="announcement_enabled" value="1" <?= !empty($announcement['enabled']) ? 'checked' : '' ?> style="width: 18px; height: 18px;">
                    <span>Enable Announcement Banner</span>
                </label>
            </div>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="announcement_badge">Badge Tag</label>
                    <input type="text" id="announcement_badge" name="announcement_badge" class="form-control" placeholder="e.g. Admissions Open or Alert" value="<?= htmlspecialchars($announcement['badge'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="announcement_link">Action Link URL</label>
                    <input type="text" id="announcement_link" name="announcement_link" class="form-control" placeholder="e.g. addmission.html or https://..." value="<?= htmlspecialchars($announcement['link'] ?? '') ?>">
                </div>

                <div class="form-group full-width">
                    <label class="form-label" for="announcement_text">Banner Text Message</label>
                    <input type="text" id="announcement_text" name="announcement_text" class="form-control" placeholder="e.g. Applications for the 2026/2027 academic year are now ongoing!" value="<?= htmlspecialchars($announcement['text'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- School Identity & Branding -->
    <div class="admin-card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-school" style="color: var(--primary);"></i>
                    School Identity & Branding
                </div>
                <div class="card-subtitle">Basic school naming, motto, and copyright details</div>
            </div>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="school_name">Institution Name <span class="required">*</span></label>
                    <input type="text" id="school_name" name="school_name" class="form-control" required value="<?= htmlspecialchars($general['school_name'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="motto">School Motto</label>
                    <input type="text" id="motto" name="motto" class="form-control" value="<?= htmlspecialchars($general['motto'] ?? '') ?>">
                    <div class="form-hint">Displayed across homepage, about us, and banners</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="tagline">Tagline / Mission Hook</label>
                    <input type="text" id="tagline" name="tagline" class="form-control" value="<?= htmlspecialchars($general['tagline'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="copyright_text">Footer Copyright Notice</label>
                    <input type="text" id="copyright_text" name="copyright_text" class="form-control" value="<?= htmlspecialchars($general['copyright_text'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Contact Numbers & Emails -->
    <div class="admin-card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-address-book" style="color: var(--primary);"></i>
                    Contact Phone Numbers & Emails
                </div>
                <div class="card-subtitle">These are displayed on the header top bar, contact page, and footer</div>
            </div>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="phone_primary">Primary Phone Number <span class="required">*</span></label>
                    <input type="text" id="phone_primary" name="phone_primary" class="form-control" required value="<?= htmlspecialchars($general['phone_primary'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone_secondary">Secondary Phone Number</label>
                    <input type="text" id="phone_secondary" name="phone_secondary" class="form-control" value="<?= htmlspecialchars($general['phone_secondary'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="phone_tertiary">Tertiary / Alternative Phone</label>
                    <input type="text" id="phone_tertiary" name="phone_tertiary" class="form-control" value="<?= htmlspecialchars($general['phone_tertiary'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email_primary">Primary Email Address <span class="required">*</span></label>
                    <input type="email" id="email_primary" name="email_primary" class="form-control" required value="<?= htmlspecialchars($general['email_primary'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="email_secondary">Secondary Email Address</label>
                    <input type="email" id="email_secondary" name="email_secondary" class="form-control" value="<?= htmlspecialchars($general['email_secondary'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="working_hours">Office / Operating Hours</label>
                    <input type="text" id="working_hours" name="working_hours" class="form-control" value="<?= htmlspecialchars($general['working_hours'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Campus Location & Postal Address -->
    <div class="admin-card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-location-dot" style="color: var(--primary);"></i>
                    Campus Location & Postal Address
                </div>
                <div class="card-subtitle">Address information shown in header, contact page, and footer</div>
            </div>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="address_physical">Physical Campus Location</label>
                    <input type="text" id="address_physical" name="address_physical" class="form-control" value="<?= htmlspecialchars($general['address_physical'] ?? '') ?>">
                    <div class="form-hint">e.g. Kawuku-Bwerenga, Entebbe, Uganda</div>
                </div>

                <div class="form-group">
                    <label class="form-label" for="address_postal">Postal Box / Plot Details</label>
                    <input type="text" id="address_postal" name="address_postal" class="form-control" value="<?= htmlspecialchars($general['address_postal'] ?? '') ?>">
                    <div class="form-hint">e.g. Entebbe Katabi, plot 198, P.O.BOX 700285 Entebbe, UG</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Social Media Accounts -->
    <div class="admin-card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-share-nodes" style="color: var(--primary);"></i>
                    Social Media Profiles
                </div>
                <div class="card-subtitle">Direct links to the school's social networks</div>
            </div>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label" for="facebook">
                        <i class="fa-brands fa-facebook" style="color: #1877f2; margin-right: 4px;"></i>
                        Facebook URL
                    </label>
                    <input type="url" id="facebook" name="facebook" class="form-control" placeholder="https://facebook.com/..." value="<?= htmlspecialchars($social['facebook'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="twitter">
                        <i class="fa-brands fa-x-twitter" style="color: #0f172a; margin-right: 4px;"></i>
                        Twitter / X URL
                    </label>
                    <input type="url" id="twitter" name="twitter" class="form-control" placeholder="https://twitter.com/..." value="<?= htmlspecialchars($social['twitter'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="instagram">
                        <i class="fa-brands fa-instagram" style="color: #e4405f; margin-right: 4px;"></i>
                        Instagram URL
                    </label>
                    <input type="url" id="instagram" name="instagram" class="form-control" placeholder="https://instagram.com/..." value="<?= htmlspecialchars($social['instagram'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="linkedin">
                        <i class="fa-brands fa-linkedin" style="color: #0a66c2; margin-right: 4px;"></i>
                        LinkedIn URL
                    </label>
                    <input type="url" id="linkedin" name="linkedin" class="form-control" placeholder="https://linkedin.com/..." value="<?= htmlspecialchars($social['linkedin'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label class="form-label" for="whatsapp">
                        <i class="fa-brands fa-whatsapp" style="color: #25d366; margin-right: 4px;"></i>
                        WhatsApp Phone or Link
                    </label>
                    <input type="text" id="whatsapp" name="whatsapp" class="form-control" placeholder="e.g. +256709801722" value="<?= htmlspecialchars($social['whatsapp'] ?? '') ?>">
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Save All General Information</span>
            </button>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
