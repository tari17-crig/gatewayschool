<?php

/**
 * Ernest Gateway Education Services - Modern Admin Dashboard
 * Version 2.2.0 (2026 UI/UX Redesign)
 */

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/models/SiteContent.php';
require_once __DIR__ . '/models/InquiryManager.php';

$contentModel = new SiteContent();
$inquiryModel = new InquiryManager();

$siteData    = $contentModel->get();
$admissions  = $inquiryModel->getAdmissions();
$contacts    = $inquiryModel->getContacts();
$subscribers = $inquiryModel->getSubscribers();

$totalAdmissions  = count($admissions);
$totalContacts    = count($contacts);
$totalSubscribers = count($subscribers);
$lastUpdated      = !empty($siteData['last_updated']) ? date('M j, Y - g:i A', strtotime($siteData['last_updated'])) : 'Just now';

// Calculate greeting based on server time
$hour = (int)date('G');
if ($hour < 12) {
    $greeting = 'Good morning';
} elseif ($hour < 18) {
    $greeting = 'Good afternoon';
} else {
    $greeting = 'Good evening';
}

$pageTitle = 'Dashboard Overview';
$activeTab = 'dashboard';

require_once __DIR__ . '/includes/header.php';
?>

<!-- Modern Welcome Hero Banner -->
<div class="admin-card" style="background: linear-gradient(135deg, #051a0c 0%, #0a2f16 45%, #047857 100%); color: #ffffff; padding: 32px; margin-bottom: 28px; border: 1px solid rgba(52, 211, 153, 0.25); box-shadow: 0 12px 32px rgba(5, 26, 12, 0.25); position: relative; overflow: hidden;">
    <!-- Subtle background accent rings -->
    <div style="position: absolute; right: -50px; top: -50px; width: 220px; height: 220px; border-radius: 50%; background: radial-gradient(circle, rgba(52, 211, 153, 0.18) 0%, transparent 70%); pointer-events: none;"></div>
    
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px; position: relative; z-index: 2;">
        <div>
            <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 255, 255, 0.12); padding: 4px 12px; border-radius: var(--radius-full); font-size: 0.78rem; font-weight: 700; color: #a7f3d0; margin-bottom: 10px; border: 1px solid rgba(255,255,255,0.15);">
                <i class="fa-solid fa-calendar-day"></i>
                <span><?= date('l, F j, Y') ?></span>
            </div>
            <h2 style="font-size: 1.65rem; font-weight: 800; letter-spacing: -0.4px; margin-bottom: 6px;">
                <?= $greeting ?>, <?= htmlspecialchars($currentUser['name'] ?? 'Admin') ?>!
            </h2>
            <p style="color: #d1fae5; font-size: 0.94rem; max-width: 650px; line-height: 1.5;">
                Welcome to your command center. Monitor student applications, parent inquiries, newsletter subscriptions, and update live website content in real time.
            </p>
        </div>
        <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 10px;">
            <span style="display: inline-flex; align-items: center; gap: 8px; background: rgba(0,0,0,0.25); border: 1px solid rgba(255,255,255,0.15); padding: 8px 16px; border-radius: var(--radius-full); font-size: 0.82rem; color: #e2f4e8;">
                <i class="fa-solid fa-clock-rotate-left" style="color: #34d399;"></i>
                Content Sync: <?= $lastUpdated ?>
            </span>
            <div style="display: flex; gap: 10px;">
                <a href="../index.html" target="_blank" class="btn btn-sm" style="background: rgba(255,255,255,0.92); color: var(--primary-dark); font-weight: 700; border-radius: var(--radius-sm);">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                    <span>Preview Site</span>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modern KPI Stat Cards Grid -->
<div class="stats-grid">
    <!-- Admissions Stat -->
    <div class="stat-card">
        <div class="stat-details">
            <h3>Admissions</h3>
            <div class="stat-number"><?= number_format($totalAdmissions) ?></div>
            <div class="stat-sub">
                <a href="admissions.php">
                    <span>Manage applications</span>
                    <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i>
                </a>
            </div>
        </div>
        <div class="stat-icon icon-blue">
            <i class="fa-solid fa-user-graduate"></i>
        </div>
    </div>

    <!-- Contact Messages Stat -->
    <div class="stat-card">
        <div class="stat-details">
            <h3>Contact Inquiries</h3>
            <div class="stat-number"><?= number_format($totalContacts) ?></div>
            <div class="stat-sub">
                <a href="messages.php">
                    <span>Review messages</span>
                    <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i>
                </a>
            </div>
        </div>
        <div class="stat-icon icon-emerald">
            <i class="fa-solid fa-inbox"></i>
        </div>
    </div>

    <!-- Subscribers Stat -->
    <div class="stat-card">
        <div class="stat-details">
            <h3>Subscribers</h3>
            <div class="stat-number"><?= number_format($totalSubscribers) ?></div>
            <div class="stat-sub">
                <a href="subscribers.php">
                    <span>Manage mailing list</span>
                    <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i>
                </a>
            </div>
        </div>
        <div class="stat-icon icon-purple">
            <i class="fa-solid fa-paper-plane"></i>
        </div>
    </div>

    <!-- Active Notice Banner Stat -->
    <div class="stat-card">
        <div class="stat-details">
            <h3>Active Notice Banner</h3>
            <div class="stat-number" style="font-size: 1.45rem; font-weight: 800; color: <?= !empty($siteData['announcement']['enabled']) ? 'var(--primary)' : 'var(--text-muted)' ?>;">
                <?= !empty($siteData['announcement']['enabled']) ? '<span style="color: #10b981;"><i class="fa-solid fa-circle-check" style="font-size: 1.15rem; margin-right: 4px;"></i> Active</span>' : '<span style="color: #64748b;"><i class="fa-solid fa-circle-pause" style="font-size: 1.15rem; margin-right: 4px;"></i> Disabled</span>' ?>
            </div>
            <div class="stat-sub">
                <a href="general.php#announcement">
                    <span>Configure banner</span>
                    <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i>
                </a>
            </div>
        </div>
        <div class="stat-icon icon-amber">
            <i class="fa-solid fa-bullhorn"></i>
        </div>
    </div>
</div>

<!-- Quick Website Information Management Shortcuts -->
<div class="admin-card">
    <div class="card-header">
        <div>
            <div class="card-title">
                <i class="fa-solid fa-cubes-stacked" style="color: var(--primary);"></i>
                Website Content Management Modules
            </div>
            <div class="card-subtitle">Click any module to update that section of the public website in real time</div>
        </div>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 18px;">
            <!-- General Info -->
            <a href="general.php" class="item-card" style="text-decoration: none; color: inherit; padding: 20px;">
                <div style="display: flex; align-items: flex-start; gap: 14px;">
                    <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: #ecfdf5; color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                        <i class="fa-solid fa-sliders"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.96rem; font-weight: 700; color: var(--text-main); margin-bottom: 4px;">General & Contact Info</h4>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4;">Phones, emails, campus location, motto & hours</p>
                    </div>
                </div>
            </a>

            <!-- Hero Slideshow -->
            <a href="hero.php" class="item-card" style="text-decoration: none; color: inherit; padding: 20px;">
                <div style="display: flex; align-items: flex-start; gap: 14px;">
                    <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: #f0fdfa; color: #0d9488; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                        <i class="fa-solid fa-images"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.96rem; font-weight: 700; color: var(--text-main); margin-bottom: 4px;">Hero Banner & Slides</h4>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4;">Headlines, slideshow imagery, and enrollment CTAs</p>
                    </div>
                </div>
            </a>

            <!-- About Us -->
            <a href="about.php" class="item-card" style="text-decoration: none; color: inherit; padding: 20px;">
                <div style="display: flex; align-items: flex-start; gap: 14px;">
                    <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                        <i class="fa-solid fa-landmark"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.96rem; font-weight: 700; color: var(--text-main); margin-bottom: 4px;">About Us & Mission</h4>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4;">Founding story, vision, holistic philosophy & metrics</p>
                    </div>
                </div>
            </a>

            <!-- Administrators & Staff -->
            <a href="team.php" class="item-card" style="text-decoration: none; color: inherit; padding: 20px;">
                <div style="display: flex; align-items: flex-start; gap: 14px;">
                    <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                        <i class="fa-solid fa-user-tie"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.96rem; font-weight: 700; color: var(--text-main); margin-bottom: 4px;">Administrators & Staff</h4>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4;">Headmaster, deputies, teaching staff bios & photos</p>
                    </div>
                </div>
            </a>

            <!-- Services & Facilities -->
            <a href="services.php" class="item-card" style="text-decoration: none; color: inherit; padding: 20px;">
                <div style="display: flex; align-items: flex-start; gap: 14px;">
                    <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: #fffbeb; color: #d97706; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                        <i class="fa-solid fa-cubes"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.96rem; font-weight: 700; color: var(--text-main); margin-bottom: 4px;">Services & Facilities</h4>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4;">Library, transport, sports, science labs & meals</p>
                    </div>
                </div>
            </a>

            <!-- Testimonials -->
            <a href="testimonials.php" class="item-card" style="text-decoration: none; color: inherit; padding: 20px;">
                <div style="display: flex; align-items: flex-start; gap: 14px;">
                    <div style="width: 44px; height: 44px; border-radius: var(--radius-md); background: #fdf2f8; color: #db2777; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                        <i class="fa-solid fa-comments"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 0.96rem; font-weight: 700; color: var(--text-main); margin-bottom: 4px;">Parent Testimonials</h4>
                        <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.4;">Verified reviews, ratings, and student success quotes</p>
                    </div>
                </div>
            </a>
        </div>
    </div>
</div>

<!-- Recent Admissions & Inquiries Grid -->
<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(420px, 1fr)); gap: 28px;">
    <!-- Recent Admissions -->
    <div class="admin-card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-user-graduate" style="color: var(--primary);"></i>
                    Recent Admissions
                </div>
                <div class="card-subtitle">Latest student applications submitted online</div>
            </div>
            <a href="admissions.php" class="btn btn-secondary btn-sm">
                <span>View All (<?= $totalAdmissions ?>)</span>
                <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i>
            </a>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($admissions)): ?>
                <div style="padding: 48px 24px; text-align: center; color: var(--text-muted);">
                    <i class="fa-solid fa-folder-open" style="font-size: 2.2rem; margin-bottom: 12px; color: #cbd5e1;"></i>
                    <p style="font-weight: 600; margin-bottom: 4px; color: var(--text-main);">No Admission Applications Yet</p>
                    <p style="font-size: 0.82rem;">Online applications submitted via addmission.html will appear here.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Class</th>
                                <th>Parent Contact</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($admissions, 0, 5) as $adm): 
                                $studentName = trim(($adm['firstname'] ?? '') . ' ' . ($adm['surname'] ?? ''));
                                $initial = strtoupper(substr($studentName, 0, 1) ?: 'S');
                            ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center;">
                                            <span class="table-avatar-chip"><?= $initial ?></span>
                                            <div>
                                                <strong style="color: var(--text-main);"><?= htmlspecialchars($studentName ?: 'Unnamed') ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-pending"><?= htmlspecialchars($adm['classapplied'] ?? 'N/A') ?></span></td>
                                    <td>
                                        <div style="font-size: 0.85rem; font-weight: 600;"><?= htmlspecialchars($adm['parentname'] ?? '') ?></div>
                                        <small style="color: var(--text-muted);"><?= htmlspecialchars($adm['phone'] ?? '') ?></small>
                                    </td>
                                    <td>
                                        <small style="color: var(--text-muted); font-weight: 500;">
                                            <?= !empty($adm['submission_date']) ? date('M j, Y', strtotime($adm['submission_date'])) : 'Recent' ?>
                                        </small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Contact Inquiries -->
    <div class="admin-card">
        <div class="card-header">
            <div>
                <div class="card-title">
                    <i class="fa-solid fa-inbox" style="color: var(--primary);"></i>
                    Recent Inquiries
                </div>
                <div class="card-subtitle">Latest messages from contact form</div>
            </div>
            <a href="messages.php" class="btn btn-secondary btn-sm">
                <span>View All (<?= $totalContacts ?>)</span>
                <i class="fa-solid fa-arrow-right" style="font-size: 0.75rem;"></i>
            </a>
        </div>
        <div class="card-body" style="padding: 0;">
            <?php if (empty($contacts)): ?>
                <div style="padding: 48px 24px; text-align: center; color: var(--text-muted);">
                    <i class="fa-solid fa-envelope-open" style="font-size: 2.2rem; margin-bottom: 12px; color: #cbd5e1;"></i>
                    <p style="font-weight: 600; margin-bottom: 4px; color: var(--text-main);">No Contact Inquiries Yet</p>
                    <p style="font-size: 0.82rem;">Messages sent through contactus.html will be listed here.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Sender</th>
                                <th>Subject</th>
                                <th>Email</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($contacts, 0, 5) as $msg): 
                                $senderName = trim($msg['name'] ?? 'Inquirer');
                                $initial = strtoupper(substr($senderName, 0, 1) ?: 'I');
                            ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center;">
                                            <span class="table-avatar-chip" style="background: linear-gradient(135deg, #0d9488 0%, #047857 100%);"><?= $initial ?></span>
                                            <div>
                                                <strong style="color: var(--text-main);"><?= htmlspecialchars($senderName) ?></strong>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span style="font-weight: 500;"><?= htmlspecialchars($msg['subject'] ?? 'General Inquiry') ?></span></td>
                                    <td><small style="color: var(--text-muted);"><?= htmlspecialchars($msg['email'] ?? '') ?></small></td>
                                    <td>
                                        <small style="color: var(--text-muted); font-weight: 500;">
                                            <?= !empty($msg['submission_date']) ? date('M j, Y', strtotime($msg['submission_date'])) : 'Recent' ?>
                                        </small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
