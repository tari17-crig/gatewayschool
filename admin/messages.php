<?php

/**
 * Ernest Gateway Education Services - Contact Form Inquiries Manager
 * Version 2.2.0 (2026 UI/UX Redesign)
 */

require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/models/InquiryManager.php';

$inquiryModel = new InquiryManager();
$message = '';
$error = '';

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
              || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

    if (!$auth->validateCsrfToken($_POST['csrf_token'] ?? '')) {
        if ($isAjax) {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Security validation failed (CSRF token mismatch).']);
            exit;
        }
        $error = 'Security validation failed (CSRF token mismatch).';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'update_status') {
            $id = $_POST['id'] ?? '';
            $newStatus = trim($_POST['status'] ?? 'read');
            $updated = $inquiryModel->updateContactStatus($id, $newStatus);
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => $updated,
                    'id' => $id,
                    'status' => $newStatus,
                    'message' => $updated ? 'Message status updated to ' . ucfirst($newStatus) . '.' : 'Failed to update message status.'
                ]);
                exit;
            }
            if ($updated) {
                $message = 'Message status updated to ' . ucfirst($newStatus) . '.';
            }
        }
    }
}

$filters = [
    'search' => $_GET['search'] ?? '',
    'status' => $_GET['status'] ?? ''
];

$contacts = $inquiryModel->getContacts($filters);

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $headers = [
        'id'              => 'Inquiry ID',
        'name'            => 'Name',
        'email'           => 'Email',
        'phone'           => 'Phone',
        'subject'         => 'Subject',
        'message'         => 'Message Body',
        'status'          => 'Status',
        'submission_date' => 'Submission Date'
    ];
    $csv = $inquiryModel->exportToCsv($contacts, $headers);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=gateway_contact_messages_' . date('Y-m-d') . '.csv');
    echo "\xEF\xBB\xBF";
    echo $csv;
    exit();
}

$pageTitle = 'Contact Messages';
$activeTab = 'messages';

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
                <i class="fa-solid fa-inbox" style="color: var(--primary);"></i>
                Inquiries & Messages (<?= count($contacts) ?>)
            </div>
            <div class="card-subtitle">General messages and questions submitted through the public contact form</div>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="messages.php?export=csv<?= !empty($filters['search']) ? '&search=' . urlencode($filters['search']) : '' ?>" class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-file-csv" style="color: var(--primary);"></i>
                <span>Export to CSV</span>
            </a>
        </div>
    </div>

    <!-- Filter Bar -->
    <div style="padding: 18px 24px; background: #fafbfc; border-bottom: 1px solid var(--border-color);">
        <form action="messages.php" method="GET" style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
            <div style="position: relative; flex: 1; min-width: 260px; max-width: 380px;">
                <input 
                    type="text" 
                    name="search" 
                    class="form-control" 
                    placeholder="Search by sender, subject, email..." 
                    value="<?= htmlspecialchars($filters['search']) ?>" 
                    style="padding-left: 38px;"
                >
                <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-subtle); font-size: 0.9rem;"></i>
            </div>

            <select name="status" class="form-control" style="max-width: 170px;">
                <option value="">All Statuses</option>
                <option value="unread" <?= $filters['status'] === 'unread' ? 'selected' : '' ?>>Unread</option>
                <option value="read" <?= $filters['status'] === 'read' ? 'selected' : '' ?>>Read</option>
                <option value="replied" <?= $filters['status'] === 'replied' ? 'selected' : '' ?>>Replied</option>
            </select>

            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-filter"></i>
                <span>Filter</span>
            </button>

            <?php if (!empty($filters['search']) || !empty($filters['status'])): ?>
                <a href="messages.php" class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-rotate-left"></i>
                    <span>Reset</span>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card-body" style="padding: 0;">
        <?php if (empty($contacts)): ?>
            <div style="padding: 56px 24px; text-align: center; color: var(--text-muted);">
                <i class="fa-solid fa-envelope-open" style="font-size: 2.4rem; margin-bottom: 12px; color: #cbd5e1;"></i>
                <p style="font-weight: 700; color: var(--text-main); font-size: 1.05rem; margin-bottom: 4px;">No Inquiries Found</p>
                <p style="font-size: 0.86rem;">No contact inquiries match your filter criteria.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Sender</th>
                            <th>Subject</th>
                            <th>Contact</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($contacts as $msg): ?>
                            <?php
                                $status = strtolower($msg['status'] ?? 'unread');
                                $senderName = trim($msg['name'] ?? 'Inquirer');
                                $initial = strtoupper(substr($senderName, 0, 1) ?: 'I');
                                $msgJson = htmlspecialchars(json_encode($msg), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr>
                                <td>
                                    <div style="display: flex; align-items: center;">
                                        <span class="table-avatar-chip" style="background: linear-gradient(135deg, #0d9488 0%, #047857 100%);"><?= $initial ?></span>
                                        <div>
                                            <strong style="color: var(--text-main); font-size: 0.94rem;"><?= htmlspecialchars($senderName) ?></strong>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: var(--text-main);"><?= htmlspecialchars($msg['subject'] ?? 'General Inquiry') ?></div>
                                    <small style="color: var(--text-muted); display: block; max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 2px;">
                                        <?= htmlspecialchars(substr($msg['message'] ?? '', 0, 75)) ?>...
                                    </small>
                                </td>
                                <td>
                                    <div>
                                        <a href="mailto:<?= htmlspecialchars($msg['email'] ?? '') ?>" style="font-weight: 600;">
                                            <i class="fa-solid fa-envelope" style="font-size: 0.75rem; margin-right: 4px; color: var(--primary);"></i>
                                            <?= htmlspecialchars($msg['email'] ?? '') ?>
                                        </a>
                                    </div>
                                    <?php if (!empty($msg['phone'])): ?>
                                        <small><a href="tel:<?= htmlspecialchars($msg['phone']) ?>" style="color: var(--text-muted);"><?= htmlspecialchars($msg['phone']) ?></a></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small style="color: var(--text-muted); font-weight: 500;">
                                        <?= !empty($msg['submission_date']) ? date('M j, Y - g:i A', strtotime($msg['submission_date'])) : 'Recent' ?>
                                    </small>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $status ?>" id="msg-status-badge-<?= htmlspecialchars($msg['id'] ?? '') ?>">
                                        <?= ucfirst($status) ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-secondary btn-sm" onclick='viewMessage(<?= $msgJson ?>, this)'>
                                        <i class="fa-solid fa-envelope-open-text" style="font-size: 0.8rem;"></i>
                                        <span>Read</span>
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

<!-- Message Details Modal -->
<div class="modal-overlay" id="messageModal">
    <div class="modal-card">
        <div class="modal-header">
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fa-solid fa-envelope-open" style="color: var(--primary); font-size: 1.25rem;"></i>
                <h3 class="modal-title" id="modalSenderName">Inquiry Details</h3>
            </div>
            <button type="button" class="modal-close" onclick="closeModal('messageModal')">&times;</button>
        </div>
        <div class="modal-body" id="messageModalContent">
            <!-- Dynamic Content -->
        </div>
        <div class="modal-footer" style="justify-content: space-between;">
            <form action="messages.php" method="POST" id="statusMsgForm" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="id" id="modalMsgId" value="">
                
                <label style="font-size: 0.85rem; font-weight: 700; color: var(--text-main);">Update Status:</label>
                <select name="status" id="modalMsgStatusSelect" class="form-control" style="width: auto; padding: 7px 12px;">
                    <option value="unread">Unread</option>
                    <option value="read">Read</option>
                    <option value="replied">Replied</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="fa-solid fa-check"></i>
                    <span>Save</span>
                </button>
            </form>

            <div style="display: flex; gap: 10px;">
                <a href="#" id="modalReplyBtn" class="btn btn-accent btn-sm">
                    <i class="fa-solid fa-reply"></i>
                    <span>Reply via Email</span>
                </a>
                <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('messageModal')">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewMessage(data, btn) {
    document.getElementById('modalSenderName').innerText = (data.name || 'Contact Inquiry') + ' - Details';
    document.getElementById('modalMsgId').value = data.id || '';

    const currentStatus = String(data.status || 'unread').toLowerCase();

    // Automatically transition 'unread' -> 'read' upon pressing Read
    if (currentStatus === 'unread' && data.id) {
        document.getElementById('modalMsgStatusSelect').value = 'read';

        // 1. Immediately update table status badge
        const badge = document.getElementById('msg-status-badge-' + data.id);
        if (badge) {
            badge.className = 'badge badge-read';
            badge.textContent = 'Read';
        }

        // 2. Decrement sidebar unread counter badge if present
        const navBadge = document.getElementById('unreadMessagesNavBadge');
        if (navBadge) {
            let count = parseInt(navBadge.textContent, 10) || 0;
            count = Math.max(0, count - 1);
            if (count > 0) {
                navBadge.textContent = count;
                navBadge.title = count + ' unread';
            } else {
                navBadge.style.display = 'none';
            }
        }

        // 3. Persist status change to backend via AJAX
        const formData = new FormData();
        formData.append('csrf_token', <?= json_encode($csrfToken) ?>);
        formData.append('action', 'update_status');
        formData.append('id', data.id);
        formData.append('status', 'read');

        fetch('messages.php', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            },
            body: formData
        }).then(response => response.json())
          .then(res => {
              if (res.success) {
                  data.status = 'read';
              }
          })
          .catch(err => {
              console.warn('Auto-status update warning:', err);
          });
    } else {
        document.getElementById('modalMsgStatusSelect').value = currentStatus;
    }

    if (data.email) {
        document.getElementById('modalReplyBtn').href = 'mailto:' + encodeURIComponent(data.email) + '?subject=Re: ' + encodeURIComponent(data.subject || 'Inquiry regarding Ernest Gateway Education Services');
        document.getElementById('modalReplyBtn').style.display = 'inline-flex';
    } else {
        document.getElementById('modalReplyBtn').style.display = 'none';
    }

    const html = `
        <div style="display: flex; flex-direction: column; gap: 18px;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; padding: 14px; background: #f8fafc; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
                <div>
                    <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">From</small>
                    <div style="font-weight: 700; color: var(--text-main); margin-top: 2px;">${escapeHtml(data.name || 'Anonymous')}</div>
                </div>
                <div>
                    <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Subject</small>
                    <div style="font-weight: 700; color: var(--primary); margin-top: 2px;">${escapeHtml(data.subject || 'General Inquiry')}</div>
                </div>
                <div>
                    <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Email</small>
                    <div style="margin-top: 2px;"><a href="mailto:${escapeHtml(data.email || '')}" style="font-weight: 600;"><i class="fa-solid fa-envelope" style="font-size: 0.75rem; margin-right: 4px;"></i>${escapeHtml(data.email || 'None')}</a></div>
                </div>
                <div>
                    <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px;">Phone</small>
                    <div style="margin-top: 2px;">${data.phone ? `<a href="tel:${escapeHtml(data.phone)}" style="font-weight: 600;"><i class="fa-solid fa-phone" style="font-size: 0.75rem; margin-right: 4px;"></i>${escapeHtml(data.phone)}</a>` : '<span style="color: var(--text-muted);">None provided</span>'}</div>
                </div>
            </div>

            <div>
                <small style="color: var(--text-muted); text-transform: uppercase; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 6px;">Message Content</small>
                <div style="background: #ffffff; padding: 18px; border-radius: var(--radius-sm); border: 1.5px solid var(--border-color); line-height: 1.6; white-space: pre-wrap; font-size: 0.94rem; color: #1e293b;">${escapeHtml(data.message || '')}</div>
            </div>

            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 0.8rem; color: var(--text-muted);">
                <span><i class="fa-solid fa-clock" style="margin-right: 4px;"></i> Received: ${escapeHtml(data.submission_date || 'N/A')}</span>
                <span>ID: #${escapeHtml(data.id || 'N/A')}</span>
            </div>
        </div>
    `;

    document.getElementById('messageModalContent').innerHTML = html;
    openModal('messageModal');
}

// Modal status update form handler with AJAX
document.getElementById('statusMsgForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const form = this;
    const submitBtn = form.querySelector('button[type="submit"]');
    const origHtml = submitBtn ? submitBtn.innerHTML : '';
    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Saving...</span>';
    }

    const formData = new FormData(form);
    const msgId = formData.get('id');
    const newStatus = String(formData.get('status') || 'read').toLowerCase();

    fetch('messages.php', {
        method: 'POST',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        },
        body: formData
    }).then(r => r.json())
      .then(res => {
          if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.innerHTML = origHtml;
          }
          if (res.success) {
              const badge = document.getElementById('msg-status-badge-' + msgId);
              if (badge) {
                  badge.className = 'badge badge-' + newStatus;
                  badge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1);
              }
              closeModal('messageModal');
          } else {
              alert(res.error || 'Failed to update message status.');
          }
      })
      .catch(err => {
          // Fallback to standard form POST submission
          form.submit();
      });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
