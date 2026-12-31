<?php

/**
 * Ernest Gateway Education Services - Newsletter Subscribers Manager
 * Version 2.2.0 (2026 UI/UX Redesign)
 */

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/models/InquiryManager.php';

$inquiryModel = new InquiryManager();
$message = '';
$error = '';

$filters = [
    'search' => $_GET['search'] ?? ''
];

$subscribers = $inquiryModel->getSubscribers($filters);

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $headers = [
        'id'            => 'ID',
        'email'         => 'Subscriber Email',
        'status'        => 'Status',
        'subscribed_at' => 'Subscribed At',
        'ip_address'    => 'IP Address'
    ];
    $csv = $inquiryModel->exportToCsv($subscribers, $headers);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=gateway_newsletter_subscribers_' . date('Y-m-d') . '.csv');
    echo "\xEF\xBB\xBF";
    echo $csv;
    exit();
}

$pageTitle = 'Newsletter Subscribers';
$activeTab = 'subscribers';

require_once __DIR__ . '/includes/header.php';
?>

<div class="admin-card">
    <div class="card-header">
        <div>
            <div class="card-title">
                <i class="fa-solid fa-paper-plane" style="color: var(--primary);"></i>
                Newsletter Subscribers (<?= count($subscribers) ?>)
            </div>
            <div class="card-subtitle">Verified email addresses collected through website footer and newsletter widgets</div>
        </div>
        <div>
            <a href="subscribers.php?export=csv<?= !empty($filters['search']) ? '&search=' . urlencode($filters['search']) : '' ?>" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-file-csv" style="color: var(--primary);"></i>
                <span>Export Subscribers (CSV)</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div style="padding: 18px 24px; background: #fafbfc; border-bottom: 1px solid var(--border-color);">
        <form action="subscribers.php" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
            <div style="position: relative; flex: 1; min-width: 260px; max-width: 380px;">
                <input 
                    type="text" 
                    name="search" 
                    class="form-control" 
                    placeholder="Search by subscriber email..." 
                    value="<?= htmlspecialchars($filters['search']) ?>" 
                    style="padding-left: 38px;"
                >
                <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-subtle); font-size: 0.9rem;"></i>
            </div>

            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-filter"></i>
                <span>Search</span>
            </button>

            <?php if (!empty($filters['search'])): ?>
                <a href="subscribers.php" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-rotate-left"></i>
                    <span>Reset</span>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card-body" style="padding: 0;">
        <?php if (empty($subscribers)): ?>
            <div style="padding: 56px 24px; text-align: center; color: var(--text-muted);">
                <i class="fa-solid fa-envelope-circle-check" style="font-size: 2.4rem; margin-bottom: 12px; color: #cbd5e1;"></i>
                <p style="font-weight: 700; color: var(--text-main); font-size: 1.05rem; margin-bottom: 4px;">No Newsletter Subscribers</p>
                <p style="font-size: 0.86rem;">When visitors subscribe to newsletters on your website, they will appear here.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Subscriber Email</th>
                            <th>Status</th>
                            <th>Subscribed On</th>
                            <th>IP Address</th>
                            <th style="text-align: right;">Quick Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subscribers as $sub): 
                            $email = htmlspecialchars($sub['email'] ?? '');
                            $initial = strtoupper(substr($email, 0, 1) ?: 'N');
                        ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center;">
                                        <span class="table-avatar-chip" style="background: linear-gradient(135deg, #7c3aed 0%, #047857 100%);"><?= $initial ?></span>
                                        <div>
                                            <strong style="color: var(--text-main); font-size: 0.94rem;">
                                                <a href="mailto:<?= $email ?>"><?= $email ?></a>
                                            </strong>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-active">Subscribed</span>
                                </td>
                                <td>
                                    <small style="color: var(--text-muted); font-weight: 500;">
                                        <?= !empty($sub['subscribed_at']) ? date('M j, Y - g:i A', strtotime($sub['subscribed_at'])) : 'Recent' ?>
                                    </small>
                                </td>
                                <td>
                                    <small style="color: var(--text-muted); font-family: monospace; background: #f1f5f9; padding: 2px 6px; border-radius: var(--radius-xs); border: 1px solid #e2e8f0;"><?= htmlspecialchars($sub['ip_address'] ?? 'N/A') ?></small>
                                </td>
                                <td style="text-align: right;">
                                    <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= $email ?>" title="Copy email address">
                                        <i class="fa-solid fa-copy"></i>
                                        <span>Copy</span>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
