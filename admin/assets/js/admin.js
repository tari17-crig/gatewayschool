/**
 * Ernest Gateway Education Services - Modern Admin Panel JavaScript
 * Version 2.2.0 (2026 UI/UX Redesign)
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Mobile Sidebar & Backdrop Toggle
    setupSidebarToggle();

    // 2. Auto-dismiss Alert Banners
    setupAutoDismissAlerts();

    // 3. Modern AJAX Image Uploads & Drag-and-Drop
    setupImageUploaders();

    // 4. Instant Live Client-Side Table Filtering
    setupLiveTableSearch();

    // 5. Password Visibility Toggles
    setupPasswordToggles();

    // 6. Keyboard Shortcuts (Escape to close modals, etc.)
    setupKeyboardShortcuts();

    // 7. Clipboard Copy Helper
    setupClipboardCopy();
});

/**
 * Mobile Sidebar Drawer & Backdrop Controller
 */
function setupSidebarToggle() {
    const toggleBtn = document.getElementById('menuToggleBtn');
    const sidebar = document.getElementById('adminSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');

    function openSidebar() {
        if (sidebar) sidebar.classList.add('show');
        if (backdrop) backdrop.classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        if (sidebar) sidebar.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
        document.body.style.overflow = '';
    }

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            if (sidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    // Auto-close when clicking links in mobile view
    const navLinks = sidebar ? sidebar.querySelectorAll('.sidebar-menu a') : [];
    navLinks.forEach(link => {
        link.addEventListener('click', function () {
            if (window.innerWidth <= 1024) {
                closeSidebar();
            }
        });
    });

    window.addEventListener('resize', function () {
        if (window.innerWidth > 1024) {
            closeSidebar();
        }
    });
}

/**
 * Auto-dismiss alerts with smooth slide & fade animation
 */
function setupAutoDismissAlerts() {
    const alerts = document.querySelectorAll('.alert-auto-dismiss');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-8px)';
            setTimeout(() => alert.remove(), 400);
        }, 4500);
    });
}

/**
 * Modern AJAX File Uploads with Drag & Drop
 */
function setupImageUploaders() {
    const fileInputs = document.querySelectorAll('input[type="file"][data-target-url]');
    
    fileInputs.forEach(input => {
        const wrapper = input.closest('.image-upload-wrapper');
        const targetInputId = input.dataset.targetUrl;
        const previewId = input.dataset.preview;
        const targetInput = document.getElementById(targetInputId);
        const previewImg = previewId ? document.getElementById(previewId) : null;

        // Standard Change Listener
        input.addEventListener('change', function () {
            if (this.files && this.files.length > 0) {
                uploadSingleFile(this.files[0], targetInput, previewImg);
            }
        });

        // Drag & Drop onto Wrapper
        if (wrapper) {
            ['dragenter', 'dragover'].forEach(eventName => {
                wrapper.addEventListener(eventName, function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    wrapper.style.borderColor = 'var(--primary-light)';
                    wrapper.style.backgroundColor = 'var(--primary-tint)';
                });
            });

            ['dragleave', 'drop'].forEach(eventName => {
                wrapper.addEventListener(eventName, function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    wrapper.style.borderColor = '';
                    wrapper.style.backgroundColor = '';
                });
            });

            wrapper.addEventListener('drop', function (e) {
                const dt = e.dataTransfer;
                if (dt && dt.files && dt.files.length > 0) {
                    uploadSingleFile(dt.files[0], targetInput, previewImg);
                }
            });
        }
    });
}

/**
 * Execute AJAX image upload
 */
async function uploadSingleFile(file, targetInput, previewImg) {
    if (!file.type.match('image.*')) {
        showToast('Please select a valid image file (PNG, JPG, WebP, GIF)', 'danger');
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        showToast('File size must be under 5MB', 'warning');
        return;
    }

    const formData = new FormData();
    formData.append('image', file);

    showToast('Uploading image...', 'info');

    try {
        const res = await fetch('upload.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success && data.url) {
            if (targetInput) targetInput.value = data.url;
            if (previewImg) previewImg.src = '../' + data.url;
            showToast('Image uploaded successfully!', 'success');
        } else {
            showToast(data.error || 'Upload failed. Please check server permissions.', 'danger');
        }
    } catch (err) {
        showToast('Upload network error occurred', 'danger');
        console.error(err);
    }
}

/**
 * Real-time Instant Filter for Tables
 */
function setupLiveTableSearch() {
    const searchInputs = document.querySelectorAll('input[name="search"]');
    
    searchInputs.forEach(input => {
        const table = document.querySelector('.admin-table');
        if (!table) return;

        input.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            const rows = table.querySelectorAll('tbody tr');
            let visibleCount = 0;

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Handle empty state message dynamically
            let emptyMsg = table.parentElement.querySelector('.live-search-empty');
            if (visibleCount === 0 && query !== '') {
                if (!emptyMsg) {
                    emptyMsg = document.createElement('div');
                    emptyMsg.className = 'live-search-empty';
                    emptyMsg.style.padding = '32px';
                    emptyMsg.style.textAlign = 'center';
                    emptyMsg.style.color = 'var(--text-muted)';
                    emptyMsg.innerHTML = `<i class="fa-solid fa-magnifying-glass" style="font-size: 1.5rem; margin-bottom: 8px; opacity: 0.5;"></i><p>No matching records found for "${escapeHtml(query)}"</p>`;
                    table.parentElement.appendChild(emptyMsg);
                }
            } else if (emptyMsg) {
                emptyMsg.remove();
            }
        });
    });
}

/**
 * Password Visibility Toggles
 */
function setupPasswordToggles() {
    const toggleBtns = document.querySelectorAll('.password-toggle, #togglePasswordBtn');
    toggleBtns.forEach(btn => {
        btn.addEventListener('click', function () {
            const wrap = this.closest('.password-wrap') || this.parentElement;
            const input = wrap ? wrap.querySelector('input[type="password"], input[type="text"]') : null;
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            const icon = this.querySelector('i');
            if (icon) {
                icon.className = isPassword ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
            } else {
                this.textContent = isPassword ? 'Hide' : 'Show';
            }
        });
    });
}

/**
 * Displays modern stacked toast notification
 */
function showToast(message, type = 'info') {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = 'toast';

    let iconClass = 'fa-solid fa-circle-info';
    let borderColor = 'var(--info)';

    if (type === 'success') {
        iconClass = 'fa-solid fa-circle-check';
        borderColor = 'var(--success)';
        toast.style.borderLeft = `4px solid ${borderColor}`;
    } else if (type === 'danger') {
        iconClass = 'fa-solid fa-circle-xmark';
        borderColor = 'var(--danger)';
        toast.style.borderLeft = `4px solid ${borderColor}`;
    } else if (type === 'warning') {
        iconClass = 'fa-solid fa-triangle-exclamation';
        borderColor = 'var(--warning)';
        toast.style.borderLeft = `4px solid ${borderColor}`;
    } else {
        toast.style.borderLeft = `4px solid ${borderColor}`;
    }

    toast.innerHTML = `
        <i class="${iconClass}" style="color: ${borderColor};"></i>
        <span>${escapeHtml(message)}</span>
    `;

    // Click to dismiss
    toast.style.cursor = 'pointer';
    toast.addEventListener('click', () => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 250);
    });

    container.appendChild(toast);

    setTimeout(() => {
        if (toast.parentElement) {
            toast.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateX(100%)';
            setTimeout(() => toast.remove(), 300);
        }
    }, 4200);
}

/**
 * Opens a modal by ID
 */
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
        
        // Auto-focus first input in modal if available
        const firstInput = modal.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 150);
        }
    }
}

/**
 * Closes a modal by ID
 */
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    }
}

/**
 * Global Keyboard Shortcuts & Backdrop Clicks
 */
function setupKeyboardShortcuts() {
    // Esc key closes modals & mobile sidebar
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const activeModal = document.querySelector('.modal-overlay.active');
            if (activeModal) {
                closeModal(activeModal.id);
            }
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (sidebar && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
                if (backdrop) backdrop.classList.remove('show');
                document.body.style.overflow = '';
            }
        }
    });

    // Close modal when clicking directly on overlay backdrop
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('modal-overlay')) {
            closeModal(e.target.id);
        }
    });
}

/**
 * Clipboard Copy Utility for quick actions
 */
function setupClipboardCopy() {
    document.addEventListener('click', function (e) {
        const copyTrigger = e.target.closest('[data-copy]');
        if (copyTrigger) {
            const text = copyTrigger.getAttribute('data-copy');
            if (navigator.clipboard && text) {
                navigator.clipboard.writeText(text).then(() => {
                    showToast(`Copied to clipboard: ${text}`, 'success');
                }).catch(() => {
                    showToast('Failed to copy to clipboard', 'warning');
                });
            }
        }
    });
}

/**
 * Escape HTML utility
 */
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.innerText = text;
    return div.innerHTML;
}
