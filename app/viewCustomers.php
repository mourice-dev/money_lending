<?php
/**
 * Customer Directory - View all registered customers
 * Sourced from `money_lending_db.customers`
 */
require_once __DIR__ . '/auth.php';

Auth::requireLogin();
if (!Auth::hasRole('SUPER_ADMIN')) {
    http_response_code(403);
    exit('Access denied. Customer records are available to super admins only.');
}

require_once(__DIR__ . '/config/database.php');
require_once(__DIR__ . '/models/baseModel.php');
require_once(__DIR__ . '/models/customerModel.php');

$cm = new customerModel();
$customers = $cm->getAll();

if (!is_array($customers)) {
    $customers = [];
}
$totalCount = count($customers);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Directory | Money Lending Portal</title>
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
            <a href="users.php" class="folk-nav-link">All Users</a>
            <a href="viewCustomers.php" class="folk-nav-link active">Borrowers</a>
            <a href="registerCustomer.php" class="folk-nav-pill">+ Add borrower</a>
        </nav>
    </header>

    <!-- Main Directory Content -->
    <main class="folk-directory-wrapper">
        <div class="directory-header-row">
            <div class="directory-title-wrap">
                <h2>All Customers <span class="count-tag"><?= $totalCount ?></span></h2>
            </div>

            <div class="directory-controls">
                <div class="search-input-wrap">
                    <svg class="search-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                    <input type="text" id="searchInput" placeholder="Search by name, ID, phone, status..." oninput="filterCustomers(this.value)">
                </div>

                <a href="registerCustomer.php" class="btn-folk-submit" style="display: inline-flex; align-items: center; justify-content: center; height: 38px; padding: 0 16px; width: auto; margin-top: 0; text-decoration: none;">
                    + New customer
                </a>
            </div>
        </div>

        <!-- Table Card -->
        <div class="folk-table-card">
            <table class="folk-table" id="customersTable">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>National ID</th>
                        <th>Contact</th>
                        <th>Physical Address</th>
                        <th>Monthly Income</th>
                        <th>KYC Status</th>
                        <th>Registered</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 48px 20px; color: var(--text-secondary);">
                            <p style="font-size: 15px; font-weight: 500; margin-bottom: 8px;">No customers found</p>
                            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 16px;">Get started by registering your first borrower profile.</p>
                            <a href="registerCustomer.php" class="btn-folk-submit" style="display: inline-flex; align-items: center; justify-content: center; width: auto; padding: 0 18px; text-decoration: none;">
                                + Register customer
                            </a>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $c): 
                            $id = is_object($c) ? ($c->customer_id ?? '') : ($c['customer_id'] ?? '');
                            $name = is_object($c) ? ($c->full_name ?? '') : ($c['full_name'] ?? '');
                            $nid = is_object($c) ? ($c->national_id_number ?? '') : ($c['national_id_number'] ?? '');
                            $phone = is_object($c) ? ($c->phone_number ?? '') : ($c['phone_number'] ?? '');
                            $email = is_object($c) ? ($c->email ?? '') : ($c['email'] ?? '');
                            $address = is_object($c) ? ($c->physical_address ?? '') : ($c['physical_address'] ?? '');
                            $income = is_object($c) ? ($c->monthly_income_rwf ?? 0) : ($c['monthly_income_rwf'] ?? 0);
                            $kyc = strtoupper(is_object($c) ? ($c->kyc_status ?? 'PENDING') : ($c['kyc_status'] ?? 'PENDING'));
                            $createdAt = is_object($c) ? ($c->created_at ?? '') : ($c['created_at'] ?? '');
                            $dateFormatted = $createdAt ? date('M d, Y', strtotime($createdAt)) : '—';
                            $initials = strtoupper(substr($name ?: 'C', 0, 2));

                            $badgeClass = 'badge-pending';
                            if ($kyc === 'VERIFIED') $badgeClass = 'badge-verified';
                            if ($kyc === 'REJECTED') $badgeClass = 'badge-rejected';
                        ?>
                        <tr class="customer-row">
                            <td>
                                <div class="contact-cell">
                                    <div class="contact-avatar"><?= htmlspecialchars($initials) ?></div>
                                    <div>
                                        <div class="contact-name"><?= htmlspecialchars($name) ?></div>
                                        <div class="contact-id">ID #<?= htmlspecialchars($id) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="nid-code"><?= htmlspecialchars($nid ?: '—') ?></span>
                            </td>
                            <td>
                                <div style="display: flex; flex-direction: column; gap: 2px;">
                                    <span style="color: var(--text-primary); font-weight: 500;"><?= htmlspecialchars($phone ?: '—') ?></span>
                                    <?php if ($email): ?>
                                    <span style="color: var(--text-muted); font-size: 11px;"><?= htmlspecialchars($email) ?></span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span style="color: var(--text-secondary); max-width: 180px; display: inline-block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?= htmlspecialchars($address) ?>">
                                    <?= htmlspecialchars($address ?: '—') ?>
                                </span>
                            </td>
                            <td>
                                <span class="currency-cell">RWF <?= number_format((float)$income, 2) ?></span>
                            </td>
                            <td>
                                <span class="badge-status <?= $badgeClass ?>"><?= htmlspecialchars($kyc) ?></span>
                            </td>
                            <td>
                                <span style="color: var(--text-muted); font-size: 12px;"><?= htmlspecialchars($dateFormatted) ?></span>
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
            Money Lending System · Connected to <strong>money_lending_db</strong> · <a href="registerCustomer.php">New registration</a>
        </p>
    </footer>

    <script>
        function filterCustomers(term) {
            const query = term.toLowerCase().trim();
            const rows = document.querySelectorAll('.customer-row');
            rows.forEach(r => {
                const match = r.textContent.toLowerCase().includes(query);
                r.style.display = match ? '' : 'none';
            });
        }
    </script>
</body>
</html>
