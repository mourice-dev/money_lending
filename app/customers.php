<?php
/**
 * Customer Registration Handler & Feedback
 * Inserts into `money_lending_db.customers`
 */
require_once(__DIR__ . '/config/database.php');
require_once(__DIR__ . '/models/baseModel.php');
require_once(__DIR__ . '/models/customerModel.php');

if (!isset($_POST['register'])) {
    header('Location: viewCustomers.php');
    exit;
}

$fullName = trim($_POST['full_name'] ?? $_POST['name'] ?? '');
$nationalIdNumber = trim($_POST['national_id_number'] ?? $_POST['nid'] ?? '');
$phoneNumber = trim($_POST['phone_number'] ?? $_POST['phone'] ?? '');
$email = trim($_POST['email'] ?? '');
$physicalAddress = trim($_POST['physical_address'] ?? $_POST['pa'] ?? '');
$monthlyIncomeRwf = $_POST['monthly_income_rwf'] ?? 0;
$kycStatus = $_POST['kyc_status'] ?? 'PENDING';
$registeredBy = !empty($_POST['registered_by']) ? (int)$_POST['registered_by'] : null;
$userId = !empty($_POST['user_id']) ? (int)$_POST['user_id'] : null;

$cm = new customerModel(
    null,
    $userId,
    $nationalIdNumber,
    $fullName,
    $phoneNumber,
    $email,
    $physicalAddress,
    $monthlyIncomeRwf,
    $kycStatus,
    $registeredBy
);

$result = $cm->save();
$isSuccess = ($result["status"] === "success");
$assignedId = $result["message"] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isSuccess ? 'Registration Successful' : 'Registration Error' ?> | Money Lending Portal</title>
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
        <a href="registerCustomer.php" class="folk-brand">
            <svg class="folk-logo-icon" viewBox="0 0 32 32" fill="none">
                <rect x="3" y="3" width="26" height="26" rx="8" stroke="#111827" stroke-width="2.2"/>
                <circle cx="16" cy="13" r="4.5" stroke="#111827" stroke-width="2.2"/>
                <path d="M8.5 24C8.5 20.41 11.41 17.5 15 17.5H17C20.59 17.5 23.5 20.41 23.5 24" stroke="#111827" stroke-width="2.2" stroke-linecap="round"/>
            </svg>
            <span class="folk-brand-name">Money Lending System</span>
        </a>

        <nav class="folk-nav-links">
            <a href="registerCustomer.php" class="folk-nav-link">Register</a>
            <a href="viewCustomers.php" class="folk-nav-pill">All customers →</a>
        </nav>
    </header>

    <main class="folk-center-wrapper">
        <div style="width: 48px; height: 48px; border-radius: 50%; background: <?= $isSuccess ? '#ecfdf5' : '#fef2f2' ?>; color: <?= $isSuccess ? '#059669' : '#dc2626' ?>; display: inline-flex; align-items: center; justify-content: center; font-size: 22px; margin-bottom: 16px; border: 1px solid <?= $isSuccess ? '#a7f3d0' : '#fecaca' ?>;">
            <?= $isSuccess ? '✓' : '✕' ?>
        </div>

        <h1 class="folk-heading"><?= $isSuccess ? 'Customer registered' : 'Registration failed' ?></h1>
        <p class="folk-subtitle">
            <?= $isSuccess 
                ? 'The customer profile has been saved to <code>money_lending_db</code>.' 
                : 'An error occurred: ' . htmlspecialchars($result['message']) ?>
        </p>

        <?php if ($isSuccess): ?>
        <div style="background: #f9fafb; border: 1px solid var(--border-light); border-radius: 8px; padding: 16px; text-align: left; margin-bottom: 24px; font-size: 13px;">
            <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f3f4f6;">
                <span style="color: var(--text-secondary);">Customer ID</span>
                <span style="font-weight: 600; font-family: monospace;">#<?= htmlspecialchars($assignedId) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f3f4f6;">
                <span style="color: var(--text-secondary);">Full Name</span>
                <span style="font-weight: 600;"><?= htmlspecialchars($fullName) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f3f4f6;">
                <span style="color: var(--text-secondary);">National ID</span>
                <span style="font-weight: 600; font-family: monospace;"><?= htmlspecialchars($nationalIdNumber) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f3f4f6;">
                <span style="color: var(--text-secondary);">Phone</span>
                <span style="font-weight: 600;"><?= htmlspecialchars($phoneNumber) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f3f4f6;">
                <span style="color: var(--text-secondary);">Monthly Income</span>
                <span style="font-weight: 600; color: #047857;">RWF <?= number_format((float)$monthlyIncomeRwf, 2) ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 6px 0;">
                <span style="color: var(--text-secondary);">KYC Status</span>
                <?php
                    $badgeClass = 'badge-pending';
                    if ($kycStatus === 'VERIFIED') $badgeClass = 'badge-verified';
                    if ($kycStatus === 'REJECTED') $badgeClass = 'badge-rejected';
                ?>
                <span class="badge-status <?= $badgeClass ?>"><?= htmlspecialchars($kycStatus) ?></span>
            </div>
        </div>
        <?php endif; ?>

        <div style="display: flex; gap: 10px;">
            <a href="registerCustomer.php" style="flex: 1; height: 42px; display: inline-flex; align-items: center; justify-content: center; background: #ffffff; border: 1px solid var(--border-light); border-radius: 8px; font-size: 14px; font-weight: 500; color: var(--text-primary); text-decoration: none;">
                ← Register another
            </a>
            <a href="viewCustomers.php" class="btn-folk-submit" style="flex: 1; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; margin-top: 0;">
                View directory →
            </a>
        </div>
    </main>

    <footer class="folk-footer">
        <p class="folk-terms">
            Money Lending System · Connected to <strong>money_lending_db</strong>
        </p>
    </footer>
</body>
</html>