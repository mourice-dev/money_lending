<?php
/**
 * All Users Directory & Authentication State
 * Displays every user in `money_lending_db.users` with their roles, sign-up date, and last login timestamps.
 */
require_once __DIR__ . '/auth.php';

Auth::requireLogin();
if (!Auth::hasRole('SUPER_ADMIN')) {
    http_response_code(403);
    exit('Access denied. Super admin privileges are required.');
}

$um = new userModel();
$currentUser = Auth::user();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Handle status toggling only through a CSRF-protected request from a super admin.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user']) && Auth::hasRole('SUPER_ADMIN')) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        Auth::setFlash('error', 'The user status form expired. Refresh and try again.');
        header('Location: users.php');
        exit;
    }
    $targetUserId = (int)$_POST['toggle_user'];
    if ($targetUserId === (int)$currentUser->user_id) {
        Auth::setFlash('error', 'You cannot deactivate your own administrator account.');
        header('Location: users.php');
        exit;
    }
    $um->toggleActiveStatus($targetUserId);
    Auth::setFlash('success', "User #{$targetUserId} status updated.");
    header('Location: users.php');
    exit;
}

$users = $um->getAllWithRoles();
$totalUsers = count($users);
$flashSuccess = Auth::getFlash('success');

// Helper for role badge CSS class
function getRoleBadgeClass($role) {
    switch (strtoupper($role)) {
        case 'SUPER_ADMIN': return 'badge-role-admin';
        case 'MANAGER': return 'badge-role-manager';
        case 'ACCOUNTANT': return 'badge-role-accountant';
        case 'RECOVERY_OFFICER': return 'badge-role-recovery';
        case 'CUSTOMER': return 'badge-role-customer';
        default: return '';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Directory | Money Lending Portal</title>
    <!-- Inter Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Clean Minimalist Stylesheet -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Top Header -->
    <header class="folk-header">
        <a href="dashboard.php" class="folk-brand">
            <svg class="folk-logo-icon" viewBox="0 0 32 32" fill="none">
                <rect x="3" y="3" width="26" height="26" rx="8" stroke="#111827" stroke-width="2.2"/>
                <circle cx="16" cy="13" r="4.5" stroke="#111827" stroke-width="2.2"/>
                <path d="M8.5 24C8.5 20.41 11.41 17.5 15 17.5H17C20.59 17.5 23.5 20.41 23.5 24" stroke="#111827" stroke-width="2.2" stroke-linecap="round"/>
            </svg>
            <span class="folk-brand-name">Money Lending System</span>
        </a>

        <nav class="folk-nav-links">
            <a href="dashboard.php" class="folk-nav-link">Dashboard</a>
            <a href="users.php" class="folk-nav-link active">All Users</a>
            <a href="viewCustomers.php" class="folk-nav-link">Borrowers</a>
            <a href="signup.php" class="folk-nav-pill">+ Register user</a>

            <!-- User Profile Dropdown Pill -->
            <div style="display: flex; align-items: center; gap: 8px; margin-left: 8px; padding-left: 12px; border-left: 1px solid var(--border-light);">
                <div class="contact-avatar" style="width: 28px; height: 28px; font-size: 11px;">
                    <?= strtoupper(substr($currentUser->full_name ?? 'U', 0, 2)) ?>
                </div>
                <div style="display: flex; flex-direction: column;">
                    <span style="font-size: 12px; font-weight: 600;"><?= htmlspecialchars($currentUser->full_name) ?></span>
                    <span style="font-size: 10px; color: var(--text-muted);"><?= htmlspecialchars($currentUser->role_name ?? '') ?></span>
                </div>
                <a href="logout.php" title="Sign out" style="color: var(--text-muted); text-decoration: none; font-size: 12px; margin-left: 6px; padding: 4px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                </a>
            </div>
        </nav>
    </header>

    <!-- Main Directory Content -->
    <main class="folk-directory-wrapper">
        <?php if ($flashSuccess): ?>
            <div class="folk-alert folk-alert-success" style="margin-bottom: 20px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span><?= htmlspecialchars($flashSuccess) ?></span>
            </div>
        <?php endif; ?>

        <div class="directory-header-row">
            <div class="directory-title-wrap">
                <h2>All Users &amp; Login State <span class="count-tag"><?= $totalUsers ?></span></h2>
            </div>

            <div class="directory-controls">
                <div class="search-input-wrap">
                    <svg class="search-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input type="text" id="userSearch" placeholder="Search by name, role, email, phone..." oninput="filterUsers(this.value)">
                </div>

                <a href="signup.php" class="btn-folk-submit" style="display: inline-flex; align-items: center; justify-content: center; height: 38px; padding: 0 16px; width: auto; margin-top: 0; text-decoration: none;">
                    + New User
                </a>
            </div>
        </div>

        <!-- Table Card -->
        <div class="folk-table-card">
            <table class="folk-table" id="usersTable">
                <thead>
                    <tr>
                        <th>User Account</th>
                        <th>Assigned Role</th>
                        <th>Contact Phone</th>
                        <th>Sign Up Date</th>
                        <th>Last Login</th>
                        <th>Security / Lock Status</th>
                        <th>Status / Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 48px 20px; color: var(--text-secondary);">
                            <p style="font-size: 15px; font-weight: 500; margin-bottom: 8px;">No users found</p>
                            <a href="signup.php" class="btn-folk-submit" style="display: inline-flex; align-items: center; justify-content: center; width: auto; padding: 0 18px; text-decoration: none;">
                                + Create first user
                            </a>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($users as $u): 
                            $uid = $u->user_id;
                            $name = $u->full_name;
                            $email = $u->email;
                            $phone = $u->phone_number;
                            $role = $u->role_name;
                            $desc = $u->role_description;
                            $signUpDate = $u->created_at ? date('M d, Y', strtotime($u->created_at)) : '—';
                            $lastLogin = $u->last_login_at ? date('M d, Y H:i', strtotime($u->last_login_at)) : 'Never';
                            $isActive = (int)$u->is_active === 1;
                            $failedAttempts = (int)($u->failed_attempts ?? 0);
                            $lockedUntil = $u->locked_until;
                            $isLocked = !empty($lockedUntil) && (strtotime($lockedUntil) > time());
                            $initials = strtoupper(substr($name ?: 'U', 0, 2));
                        ?>
                        <tr class="user-row">
                            <td>
                                <div class="contact-cell">
                                    <div class="contact-avatar"><?= htmlspecialchars($initials) ?></div>
                                    <div>
                                        <div class="contact-name"><?= htmlspecialchars($name) ?></div>
                                        <div class="contact-id"><?= htmlspecialchars($email) ?> · #<?= $uid ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge-role <?= getRoleBadgeClass($role) ?>"><?= htmlspecialchars($role) ?></span>
                            </td>
                            <td>
                                <span style="font-weight: 500; color: var(--text-primary);"><?= htmlspecialchars($phone ?: '—') ?></span>
                            </td>
                            <td>
                                <span style="font-size: 12px; color: var(--text-secondary);"><?= htmlspecialchars($signUpDate) ?></span>
                            </td>
                            <td>
                                <span style="font-size: 12px; font-family: monospace; color: <?= ($lastLogin !== 'Never') ? '#047857' : 'var(--text-muted)' ?>;">
                                    <?= htmlspecialchars($lastLogin) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($isLocked): ?>
                                    <span class="badge-status badge-rejected" title="Locked until <?= $lockedUntil ?>">Locked (<?= $failedAttempts ?> fails)</span>
                                <?php elseif ($failedAttempts > 0): ?>
                                    <span class="badge-status badge-pending"><?= $failedAttempts ?> failed try</span>
                                <?php else: ?>
                                    <span style="font-size: 12px; color: #047857;">✓ Normal</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <?php if ($isActive): ?>
                                        <span class="badge-status badge-verified">Active</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-rejected">Disabled</span>
                                    <?php endif; ?>

                                    <?php if ($uid !== (int)$currentUser->user_id): ?><form method="post" style="display:inline"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><button type="submit" name="toggle_user" value="<?= (int)$uid ?>" class="btn-status-toggle <?= $isActive ? 'active' : 'inactive' ?>"><?= $isActive ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Footer -->
    <footer class="folk-footer">
        <p class="folk-terms">
            Money Lending System · Connected to <strong>money_lending_db.users</strong> · <a href="dashboard.php">Return to Dashboard</a>
        </p>
    </footer>

    <script>
        function filterUsers(term) {
            const query = term.toLowerCase().trim();
            const rows = document.querySelectorAll('.user-row');
            rows.forEach(r => {
                const match = r.textContent.toLowerCase().includes(query);
                r.style.display = match ? '' : 'none';
            });
        }
    </script>
</body>
</html>
