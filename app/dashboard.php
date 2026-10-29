<?php
/**
 * Master Role-Adaptive Dashboard
 * Tailored dashboards for every user role in `money_lending_db`:
 * 1. SUPER_ADMIN - Full system overview, users directory, and audit logs
 * 2. MANAGER - Loan applications review queue and portfolio status
 * 3. ACCOUNTANT - Cashflow, disbursements, and payment receipts
 * 4. RECOVERY_OFFICER - Overdue loans queue, aging buckets, and contact logs
 * 5. CUSTOMER - Borrower profile, loan balances, repayment schedule, and receipts
 */
require_once __DIR__ . '/auth.php';

// Require login
Auth::requireLogin();

$um = new userModel();
$currentUser = Auth::user();
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Company onboarding decisions are available only to super admins.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['company_decision']) && Auth::hasRole('SUPER_ADMIN')) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        Auth::setFlash('error', 'The review form expired. Refresh and try again.');
        header('Location: dashboard.php');
        exit;
    }
    $approved = $_POST['company_decision'] === 'approve';
    $ok = $um->decideCompany((int)($_POST['company_id'] ?? 0), $approved, (int)$currentUser->user_id);
    Auth::setFlash($ok ? 'success' : 'error', $ok ? ($approved ? 'Company approved. Its administrator can now sign in.' : 'Company registration rejected.') : 'That company request could not be updated.');
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['company_decision'])) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        Auth::setFlash('error', 'The form expired. Refresh and try again.');
        header('Location: dashboard.php'); exit;
    }
    $ok = false;
    $message = 'Your request could not be saved.';
    if (isset($_POST['submit_application']) && Auth::hasRole('CUSTOMER')) {
        $result = $um->submitLoanApplication((int)$currentUser->user_id, (int)($_POST['product_id'] ?? 0), (float)($_POST['amount_requested_rwf'] ?? 0), (int)($_POST['term_months'] ?? 0), $_POST['purpose'] ?? '');
        $ok = $result['status'] === 'success'; $message = $result['message'];
    } elseif (isset($_POST['update_customer_income']) && Auth::hasRole('CUSTOMER')) {
        $ok = $um->updateCustomerIncome((int)$currentUser->user_id, (float)($_POST['monthly_income_rwf'] ?? 0));
        $message = $ok ? 'Monthly income updated for lender qualification checks.' : 'Enter a monthly income greater than zero.';
    } elseif (isset($_POST['save_company_profile']) && Auth::hasRole('MANAGER')) {
        $ok = $um->updateCompanyProfile((int)$currentUser->user_id, $_POST);
        $message = $ok ? 'Company profile saved.' : 'Your approved company profile could not be updated.';
    } elseif (isset($_POST['create_loan_product']) && Auth::hasRole('MANAGER')) {
        $ok = $um->saveCompanyProduct((int)$currentUser->user_id, $_POST);
        $message = $ok ? 'Loan offer published.' : 'Check the offer details and try again.';
    } elseif (isset($_POST['review_application']) && Auth::hasRole('MANAGER')) {
        $ok = $um->decideCompanyApplication((int)$currentUser->user_id, (int)($_POST['application_id'] ?? 0), $_POST['review_application'], $_POST['manager_notes'] ?? '');
        $message = $ok ? 'Application decision saved.' : 'This application is no longer open or does not belong to your company.';
    }
    Auth::setFlash($ok ? 'success' : 'error', $message);
    header('Location: dashboard.php'); exit;
}

// Handle user activation toggle (SUPER_ADMIN feature)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_user']) && Auth::hasRole('SUPER_ADMIN')) {
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        Auth::setFlash('error', 'The user status form expired. Refresh and try again.');
        header('Location: dashboard.php');
        exit;
    }
    $targetUserId = (int)$_POST['toggle_user'];
    if ($targetUserId === (int)$currentUser->user_id) {
        Auth::setFlash('error', 'You cannot deactivate your own administrator account.');
        header('Location: dashboard.php');
        exit;
    }
    $um->toggleActiveStatus($targetUserId);
    Auth::setFlash('success', "User #{$targetUserId} status updated.");
    header('Location: dashboard.php');
    exit;
}

$activeRole = Auth::getActiveRole();
$dashboardData = $um->getDashboardStats($activeRole, $currentUser->user_id);
$pendingCompanies = $activeRole === 'SUPER_ADMIN' ? $um->getPendingCompanies() : [];
$companyTableUnavailable = $pendingCompanies === null;
if ($companyTableUnavailable) $pendingCompanies = [];

$flashSuccess = Auth::getFlash('success');
$flashError = Auth::getFlash('error');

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
    <title><?= htmlspecialchars($activeRole) ?> Dashboard | Money Lending System</title>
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
            <div class="dashboard-nav-tree">
                <a href="dashboard.php" class="folk-nav-link active">Overview</a>
                <span class="dashboard-nav-parent">Manage</span>
                <?php if ($activeRole === 'SUPER_ADMIN'): ?><a href="dashboard.php#company-approvals" class="dashboard-nav-child">Company approvals <span class="nav-notification-count"><?= count($pendingCompanies) ?></span></a><a href="users.php" class="dashboard-nav-child">User accounts</a><a href="viewCustomers.php" class="dashboard-nav-child">Customer directory</a><a href="registerCustomer.php" class="dashboard-nav-child">Register customer</a><?php endif; ?>
                <?php if ($activeRole === 'MANAGER'): ?><a href="dashboard.php#company-offers" class="dashboard-nav-child">Company &amp; loan offers</a><a href="dashboard.php#company-applications" class="dashboard-nav-child">Applications</a><?php endif; ?>
                <?php if ($activeRole === 'CUSTOMER'): ?><a href="dashboard.php#lending-partners" class="dashboard-nav-child">Find a loan</a><a href="dashboard.php#my-loan-history" class="dashboard-nav-child">My applications</a><?php endif; ?>
            </div>
            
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

    <!-- Main Dashboard Container -->
    <main class="dashboard-wrapper">
        <!-- Notification Alerts -->
        <?php if ($flashSuccess): ?>
            <div class="folk-alert folk-alert-success">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span><?= htmlspecialchars($flashSuccess) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="folk-alert folk-alert-error">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span><?= htmlspecialchars($flashError) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($companyTableUnavailable): ?>
            <div class="folk-alert folk-alert-error"><span>Company approvals are unavailable because the company onboarding database migration has not been applied. Run <code>app/config/company_onboarding_migration.sql</code> against <code>money_lending_db</code>.</span></div>
        <?php endif; ?>
        <?php if ($activeRole === 'SUPER_ADMIN' && count($pendingCompanies) > 0): ?>
            <a class="company-notification" href="#company-approvals"><span class="notification-bell"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg><i></i></span><span><strong><?= count($pendingCompanies) ?> company registration<?= count($pendingCompanies) === 1 ? '' : 's' ?> need review</strong><small>Review company details and approve or decline access.</small></span><b>Review now →</b></a>
        <?php endif; ?>

        <section class="dashboard-section-heading"><div><h1><?= htmlspecialchars(ucwords(strtolower(str_replace('_', ' ', $activeRole)))) ?> dashboard</h1><p>Your account overview and assigned work.</p></div></section>

        <!-- KPI Grid: Dynamic Metrics for Active Role -->
        <div class="kpi-grid">
            <?php foreach ($dashboardData['kpis'] as $kpi): ?>
                <div class="kpi-card">
                    <div class="kpi-header">
                        <span class="kpi-label"><?= htmlspecialchars($kpi['label']) ?></span>
                        <span class="kpi-pill" style="border-left: 3px solid <?= $kpi['color'] ?? '#111827' ?>;">
                            <?= htmlspecialchars($kpi['badge'] ?? '') ?>
                        </span>
                    </div>
                    <div class="kpi-value"><?= htmlspecialchars($kpi['value']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($activeRole === 'SUPER_ADMIN'): ?>
        <section class="folk-table-card company-approval-card" id="company-approvals">
            <div class="section-header-row" style="padding: 16px 20px 8px;"><h2 class="section-title">Company approval queue <span class="count-tag"><?= count($pendingCompanies) ?></span></h2></div>
            <?php if (!$pendingCompanies): ?><p class="empty-state">No company registrations are waiting for review.</p><?php else: ?>
            <div class="approval-list"><?php foreach ($pendingCompanies as $company): ?><article class="approval-row"><div class="approval-details"><strong><?= htmlspecialchars($company->company_name) ?></strong><span><?= htmlspecialchars($company->owner_name) ?> · <?= htmlspecialchars($company->owner_email) ?></span><span>Reg. <?= htmlspecialchars($company->registration_number ?: 'Not supplied') ?> · <?= htmlspecialchars($company->contact_phone ?: 'No public phone') ?> · <?= htmlspecialchars($company->contact_email ?: 'No public email') ?></span><span><?= htmlspecialchars($company->physical_address ?: 'No business address') ?></span><small><?= htmlspecialchars($company->description ?: 'No company description') ?> · Submitted <?= htmlspecialchars(date('M d, Y', strtotime($company->created_at))) ?></small></div><div class="approval-actions"><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="company_id" value="<?= (int)$company->company_id ?>"><button class="btn-approve" name="company_decision" value="approve">Approve</button></form><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="company_id" value="<?= (int)$company->company_id ?>"><button class="btn-reject" name="company_decision" value="reject">Reject</button></form></div></article><?php endforeach; ?></div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <!-- ============================================== -->
        <!-- ROLE 1: SUPER_ADMIN VIEW                       -->
        <!-- ============================================== -->
        <?php if ($activeRole === 'SUPER_ADMIN'): ?>
            <details class="admin-tools-panel"><summary>System users and audit activity</summary>
            <div class="dashboard-columns">
                <!-- Left: Every User in System Table -->
                <div class="folk-table-card">
                    <div class="section-header-row" style="padding: 16px 20px 0;">
                        <h2 class="section-title">
                            <span>Every Registered User &amp; Login State</span>
                            <span class="count-tag"><?= count($dashboardData['users_list'] ?? []) ?></span>
                        </h2>
                        <a href="signup.php" class="btn-folk-submit" style="height: 32px; padding: 0 14px; font-size: 12px; margin-top: 0; text-decoration: none; width: auto;">
                            + Register user
                        </a>
                    </div>

                    <table class="folk-table" style="margin-top: 8px;">
                        <thead>
                            <tr>
                                <th>User Account</th>
                                <th>Role</th>
                                <th>Sign Up Date</th>
                                <th>Last Login</th>
                                <th>Account Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (($dashboardData['users_list'] ?? []) as $u): 
                                $uid = $u->user_id;
                                $uName = $u->full_name;
                                $uRole = $u->role_name;
                                $uEmail = $u->email;
                                $uCreated = $u->created_at ? date('M d, Y', strtotime($u->created_at)) : '—';
                                $uLastLogin = $u->last_login_at ? date('M d, Y H:i', strtotime($u->last_login_at)) : 'Never';
                                $isActive = (int)$u->is_active === 1;
                                $uInitials = strtoupper(substr($uName ?: 'U', 0, 2));
                            ?>
                            <tr>
                                <td>
                                    <div class="contact-cell">
                                        <div class="contact-avatar"><?= htmlspecialchars($uInitials) ?></div>
                                        <div>
                                            <div class="contact-name"><?= htmlspecialchars($uName) ?></div>
                                            <div class="contact-id"><?= htmlspecialchars($uEmail) ?> · #<?= $uid ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-role <?= getRoleBadgeClass($uRole) ?>"><?= htmlspecialchars($uRole) ?></span>
                                </td>
                                <td>
                                    <span style="font-size: 12px; color: var(--text-secondary);"><?= htmlspecialchars($uCreated) ?></span>
                                </td>
                                <td>
                                    <span style="font-size: 12px; font-family: monospace; color: <?= ($uLastLogin !== 'Never') ? '#047857' : 'var(--text-muted)' ?>;">
                                        <?= htmlspecialchars($uLastLogin) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($isActive): ?>
                                        <span class="badge-status badge-verified">Active</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-rejected">Deactivated</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($uid !== (int)$currentUser->user_id): ?><form method="post" style="display:inline"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><button type="submit" name="toggle_user" value="<?= (int)$uid ?>" class="btn-status-toggle <?= $isActive ? 'active' : 'inactive' ?>"><?= $isActive ? 'Deactivate' : 'Activate' ?></button></form><?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Right: Live System Audit Feed -->
                <div>
                    <div class="folk-table-card" style="padding: 18px;">
                        <div class="section-header-row">
                            <h2 class="section-title">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                                <span>Recent System Audit Trail</span>
                            </h2>
                        </div>
                        <p style="font-size: 11px; color: var(--text-muted); margin-bottom: 12px;">Live entries recorded in <code>money_lending_db.audit_logs</code></p>
                        
                        <ul class="audit-list">
                            <?php if (empty($dashboardData['audit_feed'])): ?>
                                <li style="font-size: 12px; color: var(--text-muted); text-align: center; padding: 20px 0;">No audit events logged yet.</li>
                            <?php else: ?>
                                <?php foreach ($dashboardData['audit_feed'] as $log): 
                                    $action = $log->action_performed;
                                    $badgeType = '';
                                    if (strpos($action, 'LOGIN') !== false) $badgeType = 'login';
                                    if (strpos($action, 'FAILED') !== false) $badgeType = 'failed';
                                    $timeFormatted = date('M d, H:i', strtotime($log->created_at));
                                ?>
                                <li class="audit-item">
                                    <div>
                                        <span class="audit-action-badge <?= $badgeType ?>"><?= htmlspecialchars($action) ?></span>
                                        <div style="font-weight: 500; color: var(--text-primary); margin-top: 2px;">
                                            <?= htmlspecialchars($log->full_name ?? 'System/Guest') ?>
                                        </div>
                                        <div style="font-size: 11px; color: var(--text-secondary); margin-top: 2px;">
                                            <?= htmlspecialchars($log->details ?? 'Action performed') ?>
                                        </div>
                                    </div>
                                    <div class="audit-meta">
                                        <?= htmlspecialchars($timeFormatted) ?><br>
                                        <span style="font-family: monospace; font-size: 10px;"><?= htmlspecialchars($log->ip_address ?? '') ?></span>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
            </div>
            </details>

        <!-- ============================================== -->
        <!-- ROLE 2: MANAGER VIEW                           -->
        <!-- ============================================== -->
        <?php elseif ($activeRole === 'MANAGER'): ?>
            <?php $company = $dashboardData['company'] ?? null; ?>
            <?php if (!$company || $company->approval_status !== 'APPROVED'): ?>
                <section class="company-status-card"><span class="company-status-icon">⌛</span><div><strong><?= $company ? 'Company review in progress' : 'Company setup needed' ?></strong><p><?= $company ? 'Your lending company will appear to borrowers after super admin approval.' : 'This account is not linked to a lending company. Contact the super admin to complete setup.' ?></p></div><span class="company-status-badge"><?= htmlspecialchars($company->approval_status ?? 'NOT LINKED') ?></span></section>
            <?php else: ?>
                <section class="company-summary-card"><div class="company-summary-main"><span class="company-kicker">LENDING COMPANY</span><h2><?= htmlspecialchars($company->company_name) ?></h2><p><?= htmlspecialchars($company->description ?: 'Add a short introduction so borrowers understand who you serve.') ?></p></div><div class="company-summary-meta"><span>Registration <strong><?= htmlspecialchars($company->registration_number ?: 'Add registration number') ?></strong></span><span>Contact <strong><?= htmlspecialchars($company->contact_phone ?: 'Add public phone') ?></strong></span><span>Address <strong><?= htmlspecialchars($company->physical_address ?: 'Add business address') ?></strong></span></div></section>
                <details class="company-manage-panel" id="company-offers"><summary>Company profile and loan offers</summary><div class="company-manage-grid">
                    <form method="post" class="company-form-card"><h3>Public company profile</h3><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><label>Company name<input class="folk-input" required name="company_name" value="<?= htmlspecialchars($company->company_name) ?>"></label><label>Registration number<input class="folk-input" name="registration_number" value="<?= htmlspecialchars($company->registration_number ?? '') ?>"></label><label>Public email<input class="folk-input" type="email" name="contact_email" value="<?= htmlspecialchars($company->contact_email ?? '') ?>"></label><label>Public phone<input class="folk-input" name="contact_phone" value="<?= htmlspecialchars($company->contact_phone ?? '') ?>"></label><label>Business address<input class="folk-input" name="physical_address" value="<?= htmlspecialchars($company->physical_address ?? '') ?>"></label><label>Website<input class="folk-input" name="website" value="<?= htmlspecialchars($company->website ?? '') ?>"></label><label>Company introduction<textarea class="folk-input" name="description" rows="3"><?= htmlspecialchars($company->description ?? '') ?></textarea></label><button class="btn-folk-submit" name="save_company_profile" value="1">Save company profile</button></form>
                    <form method="post" class="company-form-card"><h3>Publish a loan offer</h3><p class="form-hint">Borrowers will see these rates and terms before they apply.</p><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><label>Offer name<input class="folk-input" required name="product_name" placeholder="e.g. Small business loan"></label><label>What it is for<textarea class="folk-input" name="description" rows="2" placeholder="Loan purpose and intended customer"></textarea></label><label>Eligibility rules<textarea class="folk-input" name="eligibility_criteria" rows="2" placeholder="Who qualifies for this loan?"></textarea></label><label>Required documents<textarea class="folk-input" name="required_documents" rows="2" placeholder="For example: national ID, proof of income"></textarea></label><div class="folk-form-row"><label>Minimum (RWF)<input class="folk-input" type="number" min="1" required name="min_amount_rwf"></label><label>Maximum (RWF)<input class="folk-input" type="number" min="1" required name="max_amount_rwf"></label></div><div class="folk-form-row"><label>Interest rate (% per year)<input class="folk-input" type="number" min="0" step="0.01" required name="interest_rate_pct"></label><label>Penalty rate (%)<input class="folk-input" type="number" min="0" step="0.01" value="0" name="penalty_rate_pct"></label></div><div class="folk-form-row"><label>Typical term (months)<input class="folk-input" type="number" min="1" required name="default_term_months"></label><label>Maximum term (months)<input class="folk-input" type="number" min="1" required name="max_term_months"></label></div><div class="folk-form-row"><label>Minimum monthly income (RWF)<input class="folk-input" type="number" min="0" value="0" name="minimum_monthly_income_rwf"></label><label>Max monthly payment / income (%)<input class="folk-input" type="number" min="1" max="100" value="40" required name="max_installment_income_pct"></label></div><label class="check-row"><input type="checkbox" name="requires_collateral" value="1"> Collateral required</label><button class="btn-folk-submit" name="create_loan_product" value="1">Publish loan offer</button></form>
                </div><div class="company-offer-list"><h3>Your published offers</h3><?php if (empty($dashboardData['company_products'])): ?><p>No offers published. Add your first loan offer above.</p><?php else: ?><div class="company-offer-chips"><?php foreach ($dashboardData['company_products'] as $offer): ?><span><?= htmlspecialchars($offer->product_name) ?> · RWF <?= number_format((float)$offer->min_amount_rwf) ?>–<?= number_format((float)$offer->max_amount_rwf) ?> · <?= htmlspecialchars($offer->interest_rate_pct) ?>% per year interest</span><?php endforeach; ?></div><?php endif; ?></div></details>
            <?php endif; ?>
            <div class="folk-table-card" id="company-applications">
                <div class="section-header-row" style="padding: 16px 20px 0;">
                    <h2 class="section-title">
                        <span>Loan Applications Approval Pipeline</span>
                        <span class="count-tag"><?= count($dashboardData['applications'] ?? []) ?></span>
                    </h2>
                </div>

                <table class="folk-table" style="margin-top: 8px;">
                    <thead>
                        <tr>
                            <th>Application ID</th>
                            <th>Applicant</th>
                            <th>Loan Product</th>
                            <th>Amount Requested</th>
                            <th>Term</th>
                            <th>Submission Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dashboardData['applications'])): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 32px; color: var(--text-muted);">
                                    No loan applications in review at this time.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dashboardData['applications'] as $app): 
                                $appStatus = $app->status;
                                $badgeCls = 'badge-pending';
                                if ($appStatus === 'APPROVED') $badgeCls = 'badge-verified';
                                if ($appStatus === 'REJECTED') $badgeCls = 'badge-rejected';
                            ?>
                            <tr>
                                <td><span class="nid-code">#APP-<?= htmlspecialchars($app->application_id) ?></span></td>
                                <td>
                                    <strong><?= htmlspecialchars($app->customer_name) ?></strong><br>
                                    <span style="font-size: 11px; color: var(--text-muted);"><?= htmlspecialchars($app->phone_number) ?> · <?= htmlspecialchars($app->customer_email ?? '') ?></span><br>
                                    <span style="font-size: 10px; color: var(--text-muted);">ID <?= htmlspecialchars($app->national_id_number) ?> · Income RWF <?= number_format((float)$app->monthly_income_rwf) ?> · KYC <?= htmlspecialchars($app->kyc_status) ?></span>
                                </td>
                                <td><?= htmlspecialchars($app->product_name) ?><br><span class="app-purpose"><?= htmlspecialchars($app->purpose ?: 'No purpose added') ?></span></td>
                                <td><span class="currency-cell">RWF <?= number_format((float)$app->amount_requested_rwf, 2) ?></span></td>
                                <td><?= htmlspecialchars($app->term_months) ?> months</td>
                                <td><span style="font-size: 12px; color: var(--text-muted);"><?= date('M d, Y', strtotime($app->submission_date)) ?></span></td>
                                <td><span class="badge-status <?= $badgeCls ?>"><?= htmlspecialchars($appStatus) ?></span><?php if (in_array($appStatus, ['SUBMITTED', 'UNDER_REVIEW'], true)): ?><form method="post" class="application-review-form"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="application_id" value="<?= (int)$app->application_id ?>"><input name="manager_notes" placeholder="Decision note" aria-label="Decision note"><button name="review_application" value="approve">Approve</button><button name="review_application" value="reject">Decline</button></form><?php elseif (!empty($app->manager_notes)): ?><div class="app-purpose"><?= htmlspecialchars($app->manager_notes) ?></div><?php endif; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <!-- ============================================== -->
        <!-- ROLE 3: ACCOUNTANT VIEW                        -->
        <!-- ============================================== -->
        <?php elseif ($activeRole === 'ACCOUNTANT'): ?>
            <div class="folk-table-card">
                <div class="section-header-row" style="padding: 16px 20px 0;">
                    <h2 class="section-title">
                        <span>Recent Repayments &amp; Receipt Records</span>
                        <span class="count-tag"><?= count($dashboardData['recent_payments'] ?? []) ?></span>
                    </h2>
                </div>

                <table class="folk-table" style="margin-top: 8px;">
                    <thead>
                        <tr>
                            <th>Receipt Number</th>
                            <th>Customer</th>
                            <th>Amount Paid</th>
                            <th>Payment Method</th>
                            <th>Reference</th>
                            <th>Balance Remaining</th>
                            <th>Payment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($dashboardData['recent_payments'])): ?>
                            <tr>
                                <td colspan="7" style="text-align: center; padding: 32px; color: var(--text-muted);">
                                    No payment receipts recorded yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($dashboardData['recent_payments'] as $p): ?>
                            <tr>
                                <td><span class="nid-code"><?= htmlspecialchars($p->receipt_number) ?></span></td>
                                <td><strong><?= htmlspecialchars($p->customer_name) ?></strong></td>
                                <td><span class="currency-cell" style="color: #059669;">+ RWF <?= number_format((float)$p->amount_paid_rwf, 2) ?></span></td>
                                <td><span class="badge-status" style="background: #f3f4f6; color: #374151;"><?= htmlspecialchars($p->payment_method) ?></span></td>
                                <td><span style="font-size: 12px; font-family: monospace; color: var(--text-muted);"><?= htmlspecialchars($p->reference_code ?: '—') ?></span></td>
                                <td><span class="currency-cell">RWF <?= number_format((float)$p->balance_after_rwf, 2) ?></span></td>
                                <td><span style="font-size: 12px; color: var(--text-muted);"><?= date('M d, Y', strtotime($p->payment_date)) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        <!-- ============================================== -->
        <!-- ROLE 4: RECOVERY_OFFICER VIEW                  -->
        <!-- ============================================== -->
        <?php elseif ($activeRole === 'RECOVERY_OFFICER'): ?>
            <div class="dashboard-columns">
                <div class="folk-table-card">
                    <div class="section-header-row" style="padding: 16px 20px 0;">
                        <h2 class="section-title">
                            <span>Delinquent &amp; At-Risk Portfolio Queue</span>
                            <span class="count-tag"><?= count($dashboardData['aging_queue'] ?? []) ?></span>
                        </h2>
                    </div>

                    <table class="folk-table" style="margin-top: 8px;">
                        <thead>
                            <tr>
                                <th>Loan #</th>
                                <th>Borrower</th>
                                <th>Contact Phone</th>
                                <th>Outstanding Balance</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dashboardData['aging_queue'])): ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 32px; color: var(--text-muted);">
                                        No delinquent loans in queue. All loans current!
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dashboardData['aging_queue'] as $ln): ?>
                                <tr>
                                    <td><span class="nid-code">#LN-<?= htmlspecialchars($ln->loan_id) ?></span></td>
                                    <td><strong><?= htmlspecialchars($ln->full_name) ?></strong></td>
                                    <td><a href="tel:<?= htmlspecialchars($ln->phone_number) ?>" style="color: var(--text-primary); font-weight: 500;"><?= htmlspecialchars($ln->phone_number) ?></a></td>
                                    <td><span class="currency-cell" style="color: #dc2626;">RWF <?= number_format((float)$ln->outstanding_balance_rwf, 2) ?></span></td>
                                    <td><span class="badge-status badge-rejected"><?= htmlspecialchars($ln->status) ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Recovery Contacts Log -->
                <div class="folk-table-card" style="padding: 18px;">
                    <div class="section-header-row">
                        <h2 class="section-title">
                            <span>Borrower Contact History</span>
                        </h2>
                    </div>
                    <ul class="audit-list">
                        <?php if (empty($dashboardData['recovery_logs'])): ?>
                            <li style="font-size: 12px; color: var(--text-muted); text-align: center; padding: 20px 0;">No recovery contacts logged yet.</li>
                        <?php else: ?>
                            <?php foreach ($dashboardData['recovery_logs'] as $rLog): ?>
                            <li class="audit-item">
                                <div>
                                    <span class="audit-action-badge"><?= htmlspecialchars($rLog->contact_type) ?></span>
                                    <div style="font-size: 12px; color: var(--text-primary); margin-top: 2px;">
                                        <?= htmlspecialchars($rLog->summary_notes) ?>
                                    </div>
                                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">
                                        Officer: <?= htmlspecialchars($rLog->officer_name) ?>
                                    </div>
                                </div>
                                <div class="audit-meta">
                                    <?= date('M d', strtotime($rLog->logged_at)) ?>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

        <!-- ============================================== -->
        <!-- ROLE 5: CUSTOMER (BORROWER) VIEW               -->
        <!-- ============================================== -->
        <?php elseif ($activeRole === 'CUSTOMER'): 
            $cust = $dashboardData['customer_info'] ?? null;
        ?>
            <!-- Customer Profile Info Card -->
            <?php if ($cust): ?>
                <div style="background: #f9fafb; border: 1px solid var(--border-light); border-radius: 12px; padding: 18px 20px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px;">
                    <div>
                        <div style="font-size: 18px; font-weight: 700; color: var(--text-primary);"><?= htmlspecialchars($cust->full_name) ?></div>
                        <div style="font-size: 13px; color: var(--text-secondary); margin-top: 2px;">
                            National ID: <span class="nid-code"><?= htmlspecialchars($cust->national_id_number) ?></span> · Phone: <strong><?= htmlspecialchars($cust->phone_number) ?></strong> · Address: <?= htmlspecialchars($cust->physical_address) ?>
                        </div>
                    </div>
                    <div>
                        <?php 
                            $kycStatus = $cust->kyc_status;
                            $kycBadge = ($kycStatus === 'VERIFIED') ? 'badge-verified' : 'badge-pending';
                        ?>
                        <span class="badge-status <?= $kycBadge ?>" style="font-size: 12px; padding: 5px 12px;">KYC: <?= htmlspecialchars($kycStatus) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($cust): ?><form method="post" class="customer-income-update"><div><strong>Keep your income details current</strong><span>Lenders use this to check their published repayment-to-income rules.</span></div><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><label>Monthly income (RWF)<input class="folk-input" type="number" min="1" required name="monthly_income_rwf" value="<?= (float)$cust->monthly_income_rwf ?>"></label><button name="update_customer_income" value="1">Update income</button></form><?php endif; ?>

            <section class="borrower-marketplace" id="lending-partners">
                <?php $availableCompanyIds = array_unique(array_map(function ($item) { return (int)$item->lender_company_id; }, $dashboardData['available_products'] ?? [])); ?>
                <div class="marketplace-heading"><div><span class="company-kicker">LENDING PARTNERS</span><h2>Compare available loan offers</h2><p>Review the lender, rates, repayment terms, requirements, and contact details before applying.</p></div><div class="marketplace-count-group"><span class="marketplace-count"><?= count($availableCompanyIds) ?> approved lenders</span><span class="marketplace-count"><?= count(array_filter($dashboardData['available_products'] ?? [], function ($item) { return !empty($item->product_id); })) ?> active offers</span></div></div>
                <?php if (!$cust): ?><div class="folk-alert folk-alert-info">Your borrower profile is not linked to this login yet. Complete customer registration with your national ID before applying.</div><?php elseif (empty($dashboardData['available_products'])): ?><div class="empty-state">No approved lending companies are available yet. Check again later.</div><?php else: ?>
                <div class="lender-grid">
                    <?php foreach ($dashboardData['available_products'] as $offer): ?>
                    <article class="lender-card">
                        <div class="lender-card-top"><span class="lender-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10h18M5 10v9m4-9v9m6-9v9m4-9v9M3 20h18M12 3 3 8v2h18V8l-9-5Z"/></svg></span><span class="lender-verified">APPROVED LENDER</span></div>
                        <h3><?= htmlspecialchars($offer->company_name) ?></h3>
                        <p class="offer-name"><?= htmlspecialchars($offer->product_name ?: 'No active loan offer right now') ?></p>
                        <p class="offer-description"><?= htmlspecialchars($offer->description ?: $offer->company_description ?: 'Contact this lender for more details about this offer.') ?></p>
                        <?php if ($offer->product_id): ?><div class="offer-facts"><div><span>Loan range</span><strong>RWF <?= number_format((float)$offer->min_amount_rwf) ?> – <?= number_format((float)$offer->max_amount_rwf) ?></strong></div><div><span>Interest rate</span><strong><?= htmlspecialchars($offer->interest_rate_pct) ?>% per year</strong></div><div><span>Repayment term</span><strong><?= (int)$offer->default_term_months ?>–<?= (int)$offer->max_term_months ?> months</strong></div><div><span>Collateral</span><strong><?= (int)$offer->requires_collateral ? 'Required' : 'Not required' ?></strong></div></div><div class="loan-rules"><p><strong>Income qualification</strong> Minimum monthly income: RWF <?= number_format((float)$offer->minimum_monthly_income_rwf) ?> · Estimated monthly payback may not exceed <?= htmlspecialchars($offer->max_installment_income_pct) ?>% of income.</p><p><strong>Eligibility</strong> <?= htmlspecialchars($offer->eligibility_criteria ?: 'No extra criteria stated.') ?></p><p><strong>Documents</strong> <?= htmlspecialchars($offer->required_documents ?: 'Ask lender for required documents.') ?></p><p>Estimate uses the stated annual rate with equal monthly payments; the lender confirms the final schedule.</p></div><?php else: ?><p class="offer-description">This approved company has not published an active loan offer. Contact them directly to learn when lending opens.</p><?php endif; ?>
                        <div class="lender-contact"><span><?= htmlspecialchars($offer->contact_phone ?: 'Phone not provided') ?></span><span><?= htmlspecialchars($offer->contact_email ?: 'Email not provided') ?></span><span><?= htmlspecialchars($offer->physical_address ?: 'Address not provided') ?></span><?php if ($offer->website): ?><span><?= htmlspecialchars($offer->website) ?></span><?php endif; ?><?php if ($offer->registration_number): ?><span>Reg. <?= htmlspecialchars($offer->registration_number) ?></span><?php endif; ?></div>
                        <?php if ($cust && $offer->product_id): ?><form method="post" class="borrower-apply-form" data-rate="<?= (float)$offer->interest_rate_pct ?>" data-income="<?= (float)$cust->monthly_income_rwf ?>" data-min-income="<?= (float)$offer->minimum_monthly_income_rwf ?>" data-max-share="<?= (float)$offer->max_installment_income_pct ?>"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"><input type="hidden" name="product_id" value="<?= (int)$offer->product_id ?>"><h4>Apply for this offer</h4><div class="folk-form-row"><label>Amount (RWF)<input class="folk-input" type="number" min="<?= (int)$offer->min_amount_rwf ?>" max="<?= (int)$offer->max_amount_rwf ?>" required name="amount_requested_rwf" placeholder="<?= (int)$offer->min_amount_rwf ?> – <?= (int)$offer->max_amount_rwf ?>"></label><label>Term (months)<input class="folk-input" type="number" min="<?= (int)$offer->default_term_months ?>" max="<?= (int)$offer->max_term_months ?>" value="<?= (int)$offer->default_term_months ?>" required name="term_months"></label></div><label>What will the loan help you do?<textarea class="folk-input" name="purpose" rows="2" maxlength="255" placeholder="Briefly describe how you plan to use the funds"></textarea></label><output class="affordability-estimate">Enter an amount and term to estimate the monthly payback.</output><button class="btn-folk-submit" name="submit_application" value="1">Send loan application</button></form><?php endif; ?>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </section>

            <details class="borrower-history" id="my-loan-history"><summary>My loan applications and active loans</summary><div class="borrower-history-grid"><section><h3>Applications</h3><?php if (empty($dashboardData['my_applications'])): ?><p>No loan applications yet.</p><?php else: ?><?php foreach ($dashboardData['my_applications'] as $myApp): ?><div class="history-row"><strong><?= htmlspecialchars($myApp->company_name) ?> · <?= htmlspecialchars($myApp->product_name) ?></strong><span>RWF <?= number_format((float)$myApp->amount_requested_rwf) ?> for <?= (int)$myApp->term_months ?> months · <?= htmlspecialchars($myApp->status) ?></span></div><?php endforeach; ?><?php endif; ?></section><section><h3>Loans</h3><?php if (empty($dashboardData['my_loans'])): ?><p>No active loan accounts.</p><?php else: ?><?php foreach ($dashboardData['my_loans'] as $myLoan): ?><div class="history-row"><strong>Loan #<?= (int)$myLoan->loan_id ?> · <?= htmlspecialchars($myLoan->status) ?></strong><span>Balance RWF <?= number_format((float)$myLoan->outstanding_balance_rwf) ?> · <?= (int)$myLoan->term_months ?> months</span></div><?php endforeach; ?><?php endif; ?></section></div></details>

            <div class="dashboard-columns">
                <!-- Repayment Schedule -->
                <div class="folk-table-card">
                    <div class="section-header-row" style="padding: 16px 20px 0;">
                        <h2 class="section-title">
                            <span>My Repayment Schedule &amp; Due Dates</span>
                            <span class="count-tag"><?= count($dashboardData['schedules'] ?? []) ?></span>
                        </h2>
                    </div>

                    <table class="folk-table" style="margin-top: 8px;">
                        <thead>
                            <tr>
                                <th>Inst #</th>
                                <th>Due Date</th>
                                <th>Principal Due</th>
                                <th>Interest Due</th>
                                <th>Amount Paid</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($dashboardData['schedules'])): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 32px; color: var(--text-muted);">
                                        No upcoming installments scheduled.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dashboardData['schedules'] as $sch): 
                                    $sStatus = $sch->status;
                                    $sBadge = 'badge-pending';
                                    if ($sStatus === 'PAID') $sBadge = 'badge-verified';
                                    if ($sStatus === 'OVERDUE') $sBadge = 'badge-rejected';
                                ?>
                                <tr>
                                    <td><strong>#<?= htmlspecialchars($sch->installment_number) ?></strong></td>
                                    <td><span style="font-size: 12px; font-weight: 500;"><?= date('M d, Y', strtotime($sch->due_date)) ?></span></td>
                                    <td><span class="currency-cell">RWF <?= number_format((float)$sch->principal_due_rwf, 2) ?></span></td>
                                    <td><span class="currency-cell" style="color: var(--text-muted);">RWF <?= number_format((float)$sch->interest_due_rwf, 2) ?></span></td>
                                    <td><span class="currency-cell" style="color: #059669;">RWF <?= number_format((float)$sch->amount_paid_rwf, 2) ?></span></td>
                                    <td><span class="badge-status <?= $sBadge ?>"><?= htmlspecialchars($sStatus) ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Right: Receipts -->
                <div class="folk-table-card" style="padding: 18px;">
                    <div class="section-header-row">
                        <h2 class="section-title">
                            <span>My Payment Receipts</span>
                        </h2>
                    </div>
                    <ul class="audit-list">
                        <?php if (empty($dashboardData['my_receipts'])): ?>
                            <li style="font-size: 12px; color: var(--text-muted); text-align: center; padding: 20px 0;">No payment receipts yet.</li>
                        <?php else: ?>
                            <?php foreach ($dashboardData['my_receipts'] as $rcpt): ?>
                            <li class="audit-item">
                                <div>
                                    <span class="nid-code"><?= htmlspecialchars($rcpt->receipt_number) ?></span>
                                    <div style="font-weight: 600; color: #059669; margin-top: 4px;">
                                        RWF <?= number_format((float)$rcpt->amount_paid_rwf, 2) ?>
                                    </div>
                                    <div style="font-size: 11px; color: var(--text-muted);">
                                        Method: <?= htmlspecialchars($rcpt->payment_method) ?> · Ref: <?= htmlspecialchars($rcpt->reference_code) ?>
                                    </div>
                                </div>
                                <div class="audit-meta">
                                    <?= date('M d, Y', strtotime($rcpt->payment_date)) ?>
                                </div>
                            </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="folk-footer">
        <p class="folk-terms">
            Money Lending System · Connected to <strong>money_lending_db</strong> · Logged in as <strong><?= htmlspecialchars($currentUser->full_name) ?></strong> (<?= htmlspecialchars($currentUser->role_name ?? '') ?>) · <a href="logout.php">Sign out</a>
        </p>
    </footer>
    <script>
    document.querySelectorAll('.borrower-apply-form').forEach((form) => {
        const amountInput = form.querySelector('[name="amount_requested_rwf"]');
        const termInput = form.querySelector('[name="term_months"]');
        const estimate = form.querySelector('.affordability-estimate');
        const submit = form.querySelector('[name="submit_application"]');
        const income = Number(form.dataset.income || 0);
        const minimumIncome = Number(form.dataset.minIncome || 0);
        const maxShare = Number(form.dataset.maxShare || 40);
        const annualRate = Number(form.dataset.rate || 0);
        const updateEstimate = () => {
            const amount = Number(amountInput.value || 0);
            const months = Number(termInput.value || 0);
            if (!amount || !months || !income) {
                estimate.textContent = income ? 'Enter an amount and term to estimate the monthly payback.' : 'Add your monthly income to your profile to check eligibility.';
                submit.disabled = true;
                return;
            }
            const monthlyPayment = (amount * (1 + annualRate * months / 1200)) / months;
            const incomeShare = monthlyPayment / income * 100;
            const meetsRules = income >= minimumIncome && incomeShare <= maxShare;
            const qualification = income < minimumIncome ? 'Below the lender’s minimum income.' : (meetsRules ? 'Within the lender’s income limit.' : 'Above the lender’s income limit.');
            estimate.textContent = 'Estimated monthly payback: RWF ' + Math.round(monthlyPayment).toLocaleString() + ' · ' + incomeShare.toFixed(1) + '% of your income. ' + qualification;
            estimate.classList.toggle('is-eligible', meetsRules);
            estimate.classList.toggle('is-ineligible', !meetsRules);
            submit.disabled = !meetsRules;
        };
        amountInput.addEventListener('input', updateEstimate);
        termInput.addEventListener('input', updateEstimate);
        updateEstimate();
    });
    </script>
</body>
</html>
