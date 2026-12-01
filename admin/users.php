<?php
require_once '../includes/config.php';
require_once 'includes/auth.php';

if (!isAdminLoggedIn()) {
    header('Location: login.php');
    exit;
}

$pdo = getDBConnection();
$isFullAdmin = hasAdminRole('admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Management - Krosskhana Admin</title>
    <link rel="icon" type="image/png" href="../assets/logos/Krosskhana-05.png">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/notifications.css">
    <script src="assets/toast-notifications.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        poppins: ['Poppins', 'sans-serif'],
                        orbitron: ['Orbitron', 'monospace'],
                    }
                }
            }
        }
    </script>
    <style>
        @font-face {
            font-family: 'Orbitron';
            src: url('../assets/fonts/Orbitron-VariableFont_wght.ttf') format('truetype');
            font-weight: 100 900;
            font-style: normal;
        }
    </style>
</head>
<body class="bg-gradient-to-br from-gray-900 via-black to-gray-900 min-h-screen font-poppins">
<?php $pageTitle = 'Admin Team & Invitations'; ?>
<?php include 'includes/sidebar.php'; ?>

    <div id="toast-container" class="toast-container"></div>

    <!-- Stats Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white/90 backdrop-blur-xl shadow-2xl rounded-2xl border border-gray-200/50 p-5 flex items-center">
            <div class="w-10 h-10 bg-gradient-to-r from-gray-700 to-gray-900 rounded-lg flex items-center justify-center text-white mr-4">
                <i class="fas fa-user-shield"></i>
            </div>
            <div>
                <div class="text-sm text-gray-600 font-medium">Total Admins</div>
                <div id="stat-total" class="text-2xl font-bold text-gray-900">0</div>
            </div>
        </div>
        <div class="bg-white/90 backdrop-blur-xl shadow-2xl rounded-2xl border border-gray-200/50 p-5 flex items-center">
            <div class="w-10 h-10 bg-gradient-to-r from-emerald-600 to-emerald-700 rounded-lg flex items-center justify-center text-white mr-4">
                <i class="fas fa-check-circle"></i>
            </div>
            <div>
                <div class="text-sm text-gray-600 font-medium">Active</div>
                <div id="stat-active" class="text-2xl font-bold text-gray-900">0</div>
            </div>
        </div>
        <div class="bg-white/90 backdrop-blur-xl shadow-2xl rounded-2xl border border-gray-200/50 p-5 flex items-center">
            <div class="w-10 h-10 bg-gradient-to-r from-amber-500 to-amber-600 rounded-lg flex items-center justify-center text-white mr-4">
                <i class="fas fa-envelope-open-text"></i>
            </div>
            <div>
                <div class="text-sm text-gray-600 font-medium">Pending Invites</div>
                <div id="stat-pending" class="text-2xl font-bold text-gray-900">0</div>
            </div>
        </div>
    </div>

    <?php if ($isFullAdmin): ?>
    <!-- Invite New Admin Form -->
    <div class="bg-white/90 backdrop-blur-xl shadow-2xl rounded-2xl border border-gray-200/50 mb-6 p-6">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between mb-4">
            <div>
                <h3 class="text-lg font-bold text-gray-900 font-orbitron">Invite New Admin</h3>
                <p class="text-sm text-gray-600">Enter their email to send an invitation link to set up their profile and password.</p>
            </div>
        </div>

        <form id="invite-admin-form" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
            <div class="md:col-span-4">
                <label for="invite-email" class="block text-sm font-medium text-gray-700 mb-1">Email Address *</label>
                <input type="email" id="invite-email" name="email" required placeholder="newadmin@krosskhana.org"
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-600 focus:border-transparent text-gray-900">
            </div>
            <div class="md:col-span-3">
                <label for="invite-name" class="block text-sm font-medium text-gray-700 mb-1">Full Name (Optional)</label>
                <input type="text" id="invite-name" name="full_name" placeholder="e.g. Alex Obi"
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-600 focus:border-transparent text-gray-900">
            </div>
            <div class="md:col-span-2">
                <label for="invite-role" class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                <select id="invite-role" name="role" class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-gray-600 focus:border-transparent text-gray-900 bg-white">
                    <option value="admin">Admin</option>
                    <option value="moderator">Moderator</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <button type="submit" id="invite-submit-btn" class="w-full bg-gradient-to-r from-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white px-4 py-2.5 rounded-lg text-sm font-semibold transition-all shadow-lg flex items-center justify-center gap-2">
                    <i class="fas fa-paper-plane"></i>
                    <span>Send Invitation</span>
                </button>
            </div>
        </form>

        <!-- Copyable Invite Link Banner -->
        <div id="invite-link-banner" class="hidden mt-4 p-4 rounded-xl bg-gray-50 border border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0 flex-1">
                <p id="invite-link-status" class="text-sm font-semibold text-gray-900"></p>
                <p id="invite-link-url" class="text-xs text-gray-600 truncate mt-0.5"></p>
            </div>
            <button type="button" onclick="copyInviteLink()" class="px-3.5 py-2 bg-gray-800 hover:bg-black text-white rounded-lg text-xs font-semibold shrink-0">
                <i class="fas fa-copy mr-1.5"></i>Copy Setup Link
            </button>
        </div>
    </div>
    <?php endif; ?>

    <!-- Admins List Table -->
    <div class="bg-white/90 backdrop-blur-xl shadow-2xl rounded-2xl border border-gray-200/50 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200/50 flex items-center justify-between">
            <h3 class="text-lg font-bold text-gray-900 font-orbitron">Admin Accounts</h3>
            <button type="button" onclick="loadAdmins()" class="text-xs text-gray-600 hover:text-gray-900 font-medium">
                <i class="fas fa-sync-alt mr-1"></i>Refresh
            </button>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Admin</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Last Login</th>
                        <?php if ($isFullAdmin): ?>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody id="admins-table-body" class="bg-white divide-y divide-gray-200">
                    <tr>
                        <td colspan="<?php echo $isFullAdmin ? 6 : 5; ?>" class="px-6 py-10 text-center text-gray-500">
                            <i class="fas fa-spinner fa-spin mr-2"></i>Loading admin accounts...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        const IS_FULL_ADMIN = <?php echo $isFullAdmin ? 'true' : 'false'; ?>;
        let lastInviteUrl = '';

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function loadAdmins() {
            fetch('api/users.php')
                .then(r => r.json())
                .then(data => {
                    if (data.status !== 'success') {
                        showToast(data.message || 'Failed to load admins', 'error');
                        return;
                    }
                    document.getElementById('stat-total').textContent = data.stats.total || 0;
                    document.getElementById('stat-active').textContent = data.stats.active || 0;
                    document.getElementById('stat-pending').textContent = data.stats.pending || 0;
                    renderAdminsTable(data.data || [], data.current_admin_id || 0);
                })
                .catch(() => showToast('Error loading admin accounts', 'error'));
        }

        function renderAdminsTable(users, currentAdminId) {
            const tbody = document.getElementById('admins-table-body');
            if (!users.length) {
                tbody.innerHTML = `<tr><td colspan="${IS_FULL_ADMIN ? 6 : 5}" class="px-6 py-10 text-center text-gray-500">No admin accounts found.</td></tr>`;
                return;
            }

            tbody.innerHTML = users.map(u => {
                const isSelf = Number(u.id) === Number(currentAdminId);
                const isPending = u.invite_status === 'pending';
                const isActive = Number(u.is_active) === 1;

                const statusBadge = isPending
                    ? '<span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">Pending Invite</span>'
                    : (isActive
                        ? '<span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800">Active</span>'
                        : '<span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Disabled</span>');

                const displayName = u.full_name ? escapeHtml(u.full_name) : (isPending ? '<span class="italic text-gray-400">Awaiting profile setup</span>' : escapeHtml(u.username));
                const subLabel = isPending ? 'Invite pending' : '@' + escapeHtml(u.username);
                const lastLogin = u.last_login ? new Date(u.last_login).toLocaleString() : 'Never';

                let actionsHtml = '';
                if (IS_FULL_ADMIN) {
                    if (isSelf) {
                        actionsHtml = '<span class="text-xs text-gray-400 italic">Current session</span>';
                    } else if (isPending) {
                        actionsHtml = `
                            <button onclick="resendInvite(${u.id})" class="text-amber-600 hover:text-amber-800 mr-3 font-medium text-xs"><i class="fas fa-redo mr-1"></i>Resend</button>
                            <button onclick="deleteAdmin(${u.id}, '${escapeHtml(u.email)}')" class="text-red-600 hover:text-red-800 font-medium text-xs"><i class="fas fa-trash mr-1"></i>Revoke</button>
                        `;
                    } else {
                        actionsHtml = `
                            <button onclick="toggleStatus(${u.id}, ${isActive ? 0 : 1})" class="text-gray-600 hover:text-gray-900 mr-3 font-medium text-xs">${isActive ? 'Disable' : 'Activate'}</button>
                            <button onclick="deleteAdmin(${u.id}, '${escapeHtml(u.email)}')" class="text-red-600 hover:text-red-800 font-medium text-xs">Delete</button>
                        `;
                    }
                }

                return `
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-semibold text-gray-900">${displayName} ${isSelf ? '<span class="text-xs text-gray-500">(You)</span>' : ''}</div>
                            <div class="text-xs text-gray-500">${subLabel}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">${escapeHtml(u.email)}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800 capitalize">${escapeHtml(u.role)}</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">${statusBadge}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">${escapeHtml(lastLogin)}</td>
                        ${IS_FULL_ADMIN ? `<td class="px-6 py-4 whitespace-nowrap text-sm">${actionsHtml}</td>` : ''}
                    </tr>
                `;
            }).join('');
        }

        function showInviteBanner(message, url) {
            lastInviteUrl = url || '';
            const banner = document.getElementById('invite-link-banner');
            if (!banner || !lastInviteUrl) return;
            document.getElementById('invite-link-status').textContent = message;
            document.getElementById('invite-link-url').textContent = lastInviteUrl;
            banner.classList.remove('hidden');
        }

        function copyInviteLink() {
            if (!lastInviteUrl) return;
            navigator.clipboard.writeText(lastInviteUrl).then(() => {
                showToast('Setup link copied to clipboard!', 'success');
            });
        }

        function resendInvite(id) {
            fetch('api/users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'resend_invite', id })
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast(data.message, data.email_sent ? 'success' : 'warning');
                    showInviteBanner(data.message, data.invite_url);
                    loadAdmins();
                } else {
                    showToast(data.message || 'Failed to resend invitation', 'error');
                }
            })
            .catch(() => showToast('Error resending invitation', 'error'));
        }

        function toggleStatus(id, is_active) {
            fetch('api/users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'toggle_status', id, is_active })
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast(data.message, 'success');
                    loadAdmins();
                } else {
                    showToast(data.message || 'Failed to update status', 'error');
                }
            })
            .catch(() => showToast('Error updating status', 'error'));
        }

        function deleteAdmin(id, email) {
            if (!confirm(`Remove admin account (${email})? This cannot be undone.`)) return;
            fetch('api/users.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'delete', id })
            })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast(data.message, 'success');
                    loadAdmins();
                } else {
                    showToast(data.message || 'Failed to remove admin', 'error');
                }
            })
            .catch(() => showToast('Error removing admin', 'error'));
        }

        document.addEventListener('DOMContentLoaded', function() {
            loadAdmins();

            const form = document.getElementById('invite-admin-form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const btn = document.getElementById('invite-submit-btn');
                    const orig = btn.innerHTML;
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i><span>Sending...</span>';

                    const payload = {
                        action: 'invite',
                        email: document.getElementById('invite-email').value.trim(),
                        full_name: document.getElementById('invite-name').value.trim(),
                        role: document.getElementById('invite-role').value
                    };

                    fetch('api/users.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showToast(data.message, data.email_sent ? 'success' : 'warning');
                            showInviteBanner(data.message, data.invite_url);
                            form.reset();
                            loadAdmins();
                        } else {
                            showToast(data.message || 'Failed to send invitation', 'error');
                        }
                    })
                    .catch(() => showToast('Error sending invitation', 'error'))
                    .finally(() => {
                        btn.disabled = false;
                        btn.innerHTML = orig;
                    });
                });
            }
        });
    </script>
    </div>

    <script src="includes/sidebar.js"></script>
</body>
</html>
