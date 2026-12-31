<?php
/**
 * Ernest Gateway Education Services - Modern Admin Layout Header
 * Version 2.2.0 (2026 UI/UX Redesign)
 */

if (!isset($pageTitle)) {
    $pageTitle = 'Dashboard';
}
if (!isset($activeTab)) {
    $activeTab = 'dashboard';
}

$userName = htmlspecialchars($currentUser['name'] ?? 'Admin');
$userRole = htmlspecialchars($currentUser['role'] ?? 'Administrator');
$userInitial = strtoupper(substr($userName, 0, 1));

// Safely obtain inquiry badges if model is accessible
$pendingAdmissionsBadge = 0;
$unreadMessagesBadge = 0;
try {
    if (!class_exists('InquiryManager')) {
        $inquiryPath = dirname(__DIR__) . '/models/InquiryManager.php';
        if (file_exists($inquiryPath)) {
            require_once $inquiryPath;
        }
    }
    if (class_exists('InquiryManager')) {
        $navInquiryManager = new InquiryManager();
        $pendingAdmissionsBadge = count($navInquiryManager->getAdmissions(['status' => 'pending']));
        $unreadMessagesBadge = count($navInquiryManager->getContacts(['status' => 'unread']));
    }
} catch (\Throwable $e) {
    // Graceful fallback without badges
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> | Ernest Gateway Admin</title>
    <link rel="icon" type="image/png" href="../assets/images/logo-emblem.png">
    
    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Modern Admin Stylesheet -->
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body>
    <div class="admin-wrapper">
        <!-- Mobile Sidebar Backdrop -->
        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <!-- Sidebar Navigation -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="sidebar-header">
                <img src="../assets/images/LOGOO2.png" alt="Ernest Gateway Logo" class="sidebar-logo">
                <div class="sidebar-brand">
                    Ernest Gateway
                    <span>Admin Portal v2.2</span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section-title">Overview</div>
                <ul class="sidebar-menu">
                    <li class="<?= $activeTab === 'dashboard' ? 'active' : '' ?>">
                        <a href="index.php">
                            <i class="fa-solid fa-chart-pie"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                </ul>

                <div class="nav-section-title">Website Content</div>
                <ul class="sidebar-menu">
                    <li class="<?= $activeTab === 'general' ? 'active' : '' ?>">
                        <a href="general.php">
                            <i class="fa-solid fa-sliders"></i>
                            <span>General & Contact Info</span>
                        </a>
                    </li>
                    <li class="<?= $activeTab === 'hero' ? 'active' : '' ?>">
                        <a href="hero.php">
                            <i class="fa-solid fa-images"></i>
                            <span>Hero & Slideshow</span>
                        </a>
                    </li>
                    <li class="<?= $activeTab === 'about' ? 'active' : '' ?>">
                        <a href="about.php">
                            <i class="fa-solid fa-landmark"></i>
                            <span>About Us & Vision</span>
                        </a>
                    </li>
                    <li class="<?= $activeTab === 'team' ? 'active' : '' ?>">
                        <a href="team.php">
                            <i class="fa-solid fa-user-tie"></i>
                            <span>Staff & Leadership</span>
                        </a>
                    </li>
                    <li class="<?= $activeTab === 'services' ? 'active' : '' ?>">
                        <a href="services.php">
                            <i class="fa-solid fa-cubes"></i>
                            <span>Services & Facilities</span>
                        </a>
                    </li>
                    <li class="<?= $activeTab === 'testimonials' ? 'active' : '' ?>">
                        <a href="testimonials.php">
                            <i class="fa-solid fa-quote-left"></i>
                            <span>Testimonials</span>
                        </a>
                    </li>
                </ul>

                <div class="nav-section-title">Website Submissions</div>
                <ul class="sidebar-menu">
                    <li class="<?= $activeTab === 'admissions' ? 'active' : '' ?>">
                        <a href="admissions.php">
                            <i class="fa-solid fa-user-graduate"></i>
                            <span>Admissions</span>
                            <?php if ($pendingAdmissionsBadge > 0): ?>
                                <span class="nav-badge badge-amber" title="<?= $pendingAdmissionsBadge ?> pending"><?= $pendingAdmissionsBadge ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="<?= $activeTab === 'messages' ? 'active' : '' ?>">
                        <a href="messages.php">
                            <i class="fa-solid fa-inbox"></i>
                            <span>Contact Inquiries</span>
                            <?php if ($unreadMessagesBadge > 0): ?>
                                <span class="nav-badge badge-amber" id="unreadMessagesNavBadge" title="<?= $unreadMessagesBadge ?> unread"><?= $unreadMessagesBadge ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="<?= $activeTab === 'subscribers' ? 'active' : '' ?>">
                        <a href="subscribers.php">
                            <i class="fa-solid fa-paper-plane"></i>
                            <span>Newsletter</span>
                        </a>
                    </li>
                </ul>

                <div class="nav-section-title">System & Security</div>
                <ul class="sidebar-menu">
                    <li class="<?= $activeTab === 'settings' ? 'active' : '' ?>">
                        <a href="settings.php">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>Security & Account</span>
                        </a>
                    </li>
                    <li>
                        <a href="logout.php" onclick="return confirm('Are you sure you want to sign out?');">
                            <i class="fa-solid fa-arrow-right-from-bracket"></i>
                            <span>Sign Out</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="sidebar-footer">
                <div class="admin-user-info">
                    <div class="user-avatar" title="<?= $userName ?>"><?= $userInitial ?></div>
                    <div class="user-meta">
                        <div class="user-name"><?= $userName ?></div>
                        <div class="user-role"><?= $userRole ?></div>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <div class="admin-main">
            <!-- Header Bar -->
            <header class="admin-header">
                <div class="header-left">
                    <button class="menu-toggle-btn" id="menuToggleBtn" aria-label="Toggle Navigation">
                        <i class="fa-solid fa-bars"></i>
                    </button>
                    <div class="header-title">
                        <h1><?= htmlspecialchars($pageTitle) ?></h1>
                        <p>Ernest Gateway Education Services Management</p>
                    </div>
                </div>

                <div class="header-right">
                    <div class="system-status-indicator" title="All portal services are active and running">
                        <span class="system-status-dot"></span>
                        <span>System Online</span>
                    </div>
                    <a href="../index.html" target="_blank" class="header-btn" title="View live website in a new tab">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        <span>Live Site</span>
                    </a>
                    <a href="logout.php" class="header-btn" title="Log out" onclick="return confirm('Are you sure you want to sign out?');">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <span>Sign Out</span>
                    </a>
                </div>
            </header>

            <!-- Page Body Container -->
            <div class="admin-body">
