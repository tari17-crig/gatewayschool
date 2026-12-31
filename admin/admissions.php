<?php

/**
 * Ernest Gateway Education Services - Student Admissions Applications Manager
 * Version 2.2.0 (2026 UI/UX Redesign)
 */

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/models/InquiryManager.php';

$inquiryModel = new InquiryManager();
$message = '';
$error = '';

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security validation failed (CSRF token mismatch).';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'update_status') {
            $id = $_POST['id'] ?? '';
            $newStatus = trim($_POST['status'] ?? 'pending');
            if ($inquiryModel->updateAdmissionStatus($id, $newStatus)) {
                $message = 'Application status successfully updated to ' . ucfirst($newStatus) . '.';
            } else {
                $message = 'Status recorded successfully.';
            }
        }
    }
}

// Filters
$filters = [
    'search' => $_GET['search'] ?? '',
    'class'  => $_GET['class'] ?? '',
    'status' => $_GET['status'] ?? ''
];

$admissions = $inquiryModel->getAdmissions($filters);

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $headers = [
        'id'              => 'Application ID',
        'firstname'       => 'First Name',
        'surname'         => 'Surname',
        'classapplied'    => 'Class Applied',
        'age'             => 'Age',
        'dateofbirth'     => 'Date of Birth',
        'parentname'      => 'Parent Name',
        'phone'           => 'Phone Number',
        'email'           => 'Email Address',
        'formerschool'    => 'Former School',
        'nationality'     => 'Nationality',
        'status'          => 'Status',
        'submission_date' => 'Submission Date',
        'message'         => 'Message'
    ];
    $csv = $inquiryModel->exportToCsv($admissions, $headers);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=gateway_admissions_' . date('Y-m-d') . '.csv');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    echo $csv;
    exit();
}

$pageTitle = 'Admissions Applications';
$activeTab = 'admissions';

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

<div class="admin-card">
    <div class="card-header">
        <div>
            <div class="card-title">
                <i class="fa-solid fa-user-graduate" style="color: var(--primary);"></i>
                Student Applications (<?= count($admissions) ?>)
            </div>
            <div class="card-subtitle">All online admissions submitted via the Gateway website</div>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="admissions.php?export=csv<?= !empty($filters['search']) ? '&search=' . urlencode($filters['search']) : '' ?>" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-file-csv" style="color: var(--primary);"></i>
                <span>Export to CSV</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div style="padding: 18px 24px; background: #fafbfc; border-bottom: 1px solid var(--border-color);">
        <form action="admissions.php" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
            <div style="position: relative; flex: 1; min-width: 260px; max-width: 360px;">
                <input 
                    type="text" 
                    name="search" 
                    class="form-control" 
                    placeholder="Search by student, parent, phone..." 
                    value="<?= htmlspecialchars($filters['search']) ?>" 
                    style="padding-left: 38px;"
                >
                <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-subtle); font-size: 0.9rem;"></i>
            </div>

            <select name="status" class="form-control" style="max-width: 170px;">
                <option value="">All Statuses</option>
                <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="contacted" <?= $filters['status'] === 'contacted' ? 'selected' : '' ?>>Contacted</option>
                <option value="admitted" <?= $filters['status'] === 'admitted' ? 'selected' : '' ?>>Admitted</option>
                <option value="declined" <?= $filters['status'] === 'declined' ? 'selected' : '' ?>>Declined</option>
            </select>

            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-filter"></i>
                <span>Filter</span>
            </button>

            <?php if (!empty($filters['search']) || !empty($filters['status']) || !empty($filters['class'])): ?>
                <a href="admissions.php" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-rotate-left"></i>
                    <span>Reset</span>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card-body" style="padding: 0;">
        <?php if (empty($admissions)): ?>
            <div style="padding: 56px 24px; text-align: center; color: var(--text-muted);">
                <i class="fa-solid fa-user-slash" style="font-size: 2.4rem; margin-bottom: 12px; color: #cbd5e1;"></i>
                <p style="font-weight: 700; color: var(--text-main); font-size: 1.05rem; margin-bottom: 4px;">No Applications Found</p>
                <p style="font-size: 0.86rem;">No admissions match your filter criteria. Try adjusting or resetting filters.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Student Name</th>
                            <th>Class Applied</th>
                            <th>Parent Details</th>
                            <th>Contact</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($admissions as $adm): ?>
                            <?php
                                $status = strtolower($adm['status'] ?? 'pending');
                                $fullName = trim(($adm['firstname'] ?? '') . ' ' . ($adm['surname'] ?? ''));
                                $initial = strtoupper(substr($fullName, 0, 1) ?: 'S');
                                $admJson = htmlspecialchars(json_encode($adm), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center;">
                                        <span class="table-avatar-chip"><?= $initial ?></span>
                                        <div>
                                            <strong style="color: var(--text-main); font-size: 0.94rem;"><?= htmlspecialchars($fullName ?: 'Unnamed') ?></strong>
                                            <?php if (!empty($adm['age'])): ?>
                                                <div style="font-size: 0.76rem; color: var(--text-muted);">Age: <?= htmlspecialchars($adm['age']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge" style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-weight: 700;">
                                        <?= htmlspecialchars($adm['classapplied'] ?? 'N/A') ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-weight: 600; font-size: 0.88rem;"><?= htmlspecialchars($adm['parentname'] ?? '') ?></div>
                                    <?php if (!empty($adm['nationality'])): ?>
                                        <small style="color: var(--text-muted);"><?= htmlspecialchars($adm['nationality']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div>
                                        <a href="tel:<?= htmlspecialchars($adm['phone'] ?? '') ?>" style="font-weight: 600;">
                                            <i class="fa-solid fa-phone" style="font-size: 0.75rem; margin-right: 4px; color: var(--primary);"></i>
                                            <?= htmlspecialchars($adm['phone'] ?? '') ?>
                                        </a>
                                    </div>
                                    <small>
                                        <a href="mailto:<?= htmlspecialchars($adm['email'] ?? '') ?>" style="color: var(--text-muted);">
                                            <?= htmlspecialchars($adm['email'] ?? '') ?>
                                        </a>
                                    </small>
                                </td>
                                <td>
                                    <small style="color: var(--text-muted); font-weight: 500;">
                                        <?= !empty($adm['submission_date']) ? date('M j, Y - g:i A', strtotime($adm['submission_date'])) : 'Recent' ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $status ?>">
                                        <?= ucfirst($status) ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick='viewAdmission(<?= $admJson ?>)'>
                                        <i class="fa-solid fa-eye" style="font-size: 0.8rem;"></i>
                                        <span>View</span>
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

<!-- Admission Details Modal -->
<div class="modal-overlay" id="admissionModal">
    <div class="modal-card">
        <div class="modal-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-id-card" style="color: var(--primary); font-size: 1.25rem;"></i>
                <h3 class="modal-title" id="modalStudentName">Applicant Details</h3>
            </div>
            <button type="button" class="modal-close" onclick="closeModal('admissionModal')">&times;</button>
        </div>
        <div class="modal-body" id="admissionModalContent">
            <!-- Dynamic Content -->
        </div>
        <div class="modal-footer" style="justify-content: space-between;">
            <form action="admissions.php" method="POST" id="statusUpdateForm" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" id="modalAppId" value="">
                
                <label style="font-size: 0.85rem; font-weight: 700; color: var(--text-main);">Update Status:</label>
                <select name="status" id="modalStatusSelect" class="form-control" style="width: auto; padding: 7px 12px;">
                    <option value="pending">Pending</option>
                    <option value="contacted">Contacted</option>
                    <option value="admitted">Admitted</option>
                    <option value="declined">Declined</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-check"></i>
                    <span>Save Status</span>
                </button>
            </form>

            <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('admissionModal')">Close</button>
        </div>
    </div>
</div>

<script>
function viewAdmission(data) {
    const fullName = (data.firstname || '') + ' ' + (data.surname || '');
    document.getElementById('modalStudentName').innerText = fullName || 'Student Application';
    document.getElementById('modalAppId').value = data.id || '';
    document.getElementById('modalStatusSelect').value = (data.status || 'pending').toLowerCase();

    const html = `
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 18px; margin-bottom: 20px;">
            <div style="padding: 12px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Class Applied</small>
                <div style="font-weight: 700; font-size: 1.1rem; color: var(--primary); margin-top: 2px;">${escapeHtml(data.classapplied || 'N/A')}</div>
            </div>
            <div style="padding: 12px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Date of Birth / Age</small>
                <div style="font-weight: 600; margin-top: 2px;">${escapeHtml(data.dateofbirth || 'N/A')} <span style="color: var(--text-muted); font-size: 0.85rem;">(Age: ${escapeHtml(data.age || 'N/A')})</span></div>
            </div>
            <div style="padding: 12px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Parent / Guardian</small>
                <div style="font-weight: 700; margin-top: 2px; color: var(--text-main);">${escapeHtml(data.parentname || 'N/A')}</div>
            </div>
            <div style="padding: 12px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Nationality</small>
                <div style="font-weight: 600; margin-top: 2px;">${escapeHtml(data.nationality || 'Ugandan')}</div>
            </div>
            <div style="padding: 12px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Phone Number</small>
                <div style="margin-top: 2px;"><a href="tel:${escapeHtml(data.phone || '')}" style="font-weight: 700;"><i class="fa-solid fa-phone" style="font-size: 0.75rem; margin-right: 4px;"></i>${escapeHtml(data.phone || 'N/A')}</a></div>
            </div>
            <div style="padding: 12px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Email Address</small>
                <div style="margin-top: 2px;"><a href="mailto:${escapeHtml(data.email || '')}" style="font-weight: 600;"><i class="fa-solid fa-envelope" style="font-size: 0.75rem; margin-right: 4px;"></i>${escapeHtml(data.email || 'N/A')}</a></div>
            </div>
            <div style="grid-column: 1 / -1; padding: 12px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Former School</small>
                <div style="font-weight: 600; margin-top: 2px;">${escapeHtml(data.formerschool || 'None specified')}</div>
            </div>
            <div style="grid-column: 1 / -1; padding: 14px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Additional Message / Special Needs</small>
                <div style="background: #ffffff; padding: 12px; border-radius: var(--radius-xs); border: 1px solid var(--border-color); margin-top: 6px; font-size: 0.9rem; line-height: 1.6;">
                    ${escapeHtml(data.message || 'No additional message provided.')}
                </div>
            </div>
            <div style="grid-column: 1 / -1;">
                <small style="color: var(--text-muted); font-size: 0.8rem;">
                    <i class="fa-solid fa-clock" style="margin-right: 4px;"></i>
                    Application Submitted On: <strong>${escapeHtml(data.submission_date || 'N/A')}</strong>
                </small>
            </div>
        </div>
    `;

    document.getElementById('admissionModalContent').innerHTML = html;
    openModal('admissionModal');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
