<?php
/**
 * Customer Registration View
 * Connects to `money_lending_db`
 */
require_once(__DIR__ . '/config/database.php');
require_once(__DIR__ . '/models/baseModel.php');

$officers = [];
$usersList = [];
try {
    $db = new PDO("mysql:host=localhost;dbname=money_lending_db", "root", "", [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $officers = $db->query("SELECT user_id, full_name, email FROM users WHERE is_active = 1 ORDER BY full_name ASC")->fetchAll(PDO::FETCH_OBJ);
    $usersList = $db->query("SELECT user_id, full_name, email FROM users ORDER BY full_name ASC")->fetchAll(PDO::FETCH_OBJ);
} catch (Exception $e) {
    // Database connection fallback
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Registration | Money Lending Portal</title>
    <!-- Inter Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Clean Minimalist Stylesheet -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- Top Header Navigation -->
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
            <a href="viewCustomers.php" class="folk-nav-link">Borrowers</a>
            <a href="registerCustomer.php" class="folk-nav-pill active">+ Add borrower</a>
        </nav>
    </header>

    <!-- Centered Form Container -->
    <main class="folk-center-wrapper">
        <h1 class="folk-heading">Register Customer</h1>
        <p class="folk-subtitle">Create a verified borrower profile for <code>money_lending_db</code></p>

        <!-- Form submitting to customers.php -->
        <form method="post" action="customers.php" id="customerRegistration" class="folk-form">
            <!-- Full Name -->
            <div class="folk-field">
                <label for="full_name" class="folk-label">Full Name</label>
                <input type="text" name="full_name" id="full_name" class="folk-input" placeholder="e.g. Jean Damascene Bizimana" required />
            </div>

            <!-- National ID & Phone -->
            <div class="folk-form-row">
                <div class="folk-field">
                    <label for="national_id_number" class="folk-label">National ID Number (16 Digits)</label>
                    <input type="text" name="national_id_number" id="national_id_number" class="folk-input" placeholder="1199580045678912" maxlength="16" minlength="16" required />
                </div>
                <div class="folk-field">
                    <label for="phone_number" class="folk-label">Phone Number</label>
                    <input type="tel" name="phone_number" id="phone_number" class="folk-input" placeholder="0788123456" required />
                </div>
            </div>

            <!-- Email & Monthly Income -->
            <div class="folk-form-row">
                <div class="folk-field">
                    <label for="email" class="folk-label">Email Address</label>
                    <input type="email" name="email" id="email" class="folk-input" placeholder="borrower@example.com" />
                </div>
                <div class="folk-field">
                    <label for="monthly_income_rwf" class="folk-label">Monthly Income (RWF)</label>
                    <input type="number" step="1000" min="0" name="monthly_income_rwf" id="monthly_income_rwf" class="folk-input" placeholder="e.g. 450000" required />
                </div>
            </div>

            <!-- KYC Status & Registered By -->
            <div class="folk-form-row">
                <div class="folk-field">
                    <label for="kyc_status" class="folk-label">KYC Verification Status</label>
                    <select name="kyc_status" id="kyc_status" class="folk-input">
                        <option value="PENDING" selected>PENDING (Under review)</option>
                        <option value="VERIFIED">VERIFIED (Approved)</option>
                        <option value="REJECTED">REJECTED</option>
                    </select>
                </div>
                <div class="folk-field">
                    <label for="registered_by" class="folk-label">Registered By (Loan Officer)</label>
                    <select name="registered_by" id="registered_by" class="folk-input">
                        <option value="">-- Select Officer (Optional) --</option>
                        <?php foreach ($officers as $officer): ?>
                            <option value="<?= htmlspecialchars($officer->user_id) ?>">
                                <?= htmlspecialchars($officer->full_name) ?> (ID: <?= htmlspecialchars($officer->user_id) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- Optional Linked User ID -->
            <div class="folk-field">
                <label for="user_id" class="folk-label">Link User Account (Optional)</label>
                <select name="user_id" id="user_id" class="folk-input">
                    <option value="">-- No User Account Linked --</option>
                    <?php foreach ($usersList as $u): ?>
                        <option value="<?= htmlspecialchars($u->user_id) ?>">
                            <?= htmlspecialchars($u->full_name) ?> &lt;<?= htmlspecialchars($u->email) ?>&gt;
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Physical Address -->
            <div class="folk-field">
                <label for="physical_address" class="folk-label">Physical Address</label>
                <textarea name="physical_address" id="physical_address" class="folk-input" rows="3" placeholder="e.g. KG 17 Ave, Gasabo, Kigali" required></textarea>
            </div>

            <!-- Submit Button (name="register") -->
            <input type="submit" name="register" id="registerBtn" value="Submit customer registration" class="btn-folk-submit" />
        </form>
    </main>

    <!-- Minimal Footer -->
    <footer class="folk-footer">
        <p class="folk-terms">
            Money Lending System · Connected to <strong>money_lending_db</strong>
        </p>
    </footer>
</body>
</html>