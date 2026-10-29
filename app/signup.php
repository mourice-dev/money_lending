<?php
/**
 * User Sign Up Page
 * Creates user records in `money_lending_db.users`
 * Links customer profiles in `customers` when Customer role is selected.
 */
require_once __DIR__ . '/auth.php';

$um = new userModel();
$type = $_POST['account_type'] ?? $_GET['type'] ?? '';
$error = '';
$success = '';

$formData = [
    'full_name' => '',
    'email' => '',
    'phone_number' => '',
    'role_id' => 5,
    'company_name' => '',
    'registration_number' => '', 'contact_email' => '', 'contact_phone' => '', 'website' => '', 'description' => '',
    'national_id_number' => '',
    'monthly_income_rwf' => '',
    'physical_address' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['signup'])) {
    $formData['full_name'] = trim($_POST['full_name'] ?? '');
    $formData['email'] = trim($_POST['email'] ?? '');
    $formData['phone_number'] = trim($_POST['phone_number'] ?? '');
    $type = $_POST['account_type'] ?? 'customer';
    $formData['company_name'] = trim($_POST['company_name'] ?? '');
    $formData['registration_number'] = trim($_POST['registration_number'] ?? '');
    $formData['contact_email'] = trim($_POST['contact_email'] ?? '');
    $formData['contact_phone'] = trim($_POST['contact_phone'] ?? '');
    $formData['website'] = trim($_POST['website'] ?? '');
    $formData['description'] = trim($_POST['description'] ?? '');
    $formData['national_id_number'] = trim($_POST['national_id_number'] ?? '');
    $formData['monthly_income_rwf'] = $_POST['monthly_income_rwf'] ?? '';
    $formData['physical_address'] = trim($_POST['physical_address'] ?? '');

    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if ($password !== $confirmPassword) {
        $error = 'Passwords do not match. Please verify both fields.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } else {
        if ($type === 'company') {
            $regResult = $um->registerCompany(array_merge($formData, ['password' => $password]));
        } else {
            if ($formData['national_id_number'] === '' || $formData['physical_address'] === '') {
                $regResult = ['status' => 'error', 'message' => 'National ID and physical address are required for customer registration.'];
            } else {
                $regResult = $um->register(array_merge($formData, ['role_id' => 5, 'password' => $password]));
            }
        }

        if ($regResult['status'] === 'success') {
            if ($type === 'company') {
                Auth::setFlash('success', 'Company registration submitted. A super admin must approve it before you can sign in.');
                header('Location: login.php');
                exit;
            }
            // Customer registration signs in as a customer.
            $loginAuth = $um->authenticate($formData['email'], $password);
            if ($loginAuth['status'] === 'success') {
                Auth::login($loginAuth['user'], $loginAuth['customer'] ?? null);
                Auth::setFlash('success', 'Welcome! Your account was created successfully.');
                header('Location: dashboard.php');
                exit;
            } else {
                Auth::setFlash('success', 'Account created! Please sign in with your credentials.');
                header('Location: login.php');
                exit;
            }
        } else {
            $error = $regResult['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Money Lending Portal</title>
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
            <a href="login.php" class="admin-nav-icon" aria-label="Administrator sign in" title="Administrator sign in">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 20 6v5c0 5-3.4 8.4-8 10-4.6-1.6-8-5-8-10V6l8-3Z"/><path d="M9.5 11.5V10a2.5 2.5 0 0 1 5 0v1.5M9 11.5h6v5H9z"/></svg>
            </a>
        </nav>
    </header>

    <!-- Centered Sign-Up Box -->
    <main class="folk-center-wrapper signup-page">
        <section class="signup-visual">
            <img src="https://dgikh81ssvyrj.cloudfront.net/media/images/BRAC_KGL_5.format-jpeg.width-1174.avifquality-50.jpg" alt="A shopkeeper in Kigali standing in her neighborhood business">
            <div class="signup-visual-copy"><span class="visual-eyebrow">GROW WITH CONFIDENCE</span><h2>Good businesses deserve room to grow.</h2><p>Simple, clear finance tools for the people building Rwanda’s next chapter.</p></div>
            <span class="photo-credit">A neighborhood shop in Kigali · BRAC Rwanda</span>
        </section>
        <div class="signup-content">
        <h1 class="folk-heading"><?= !$type ? 'Make room for what’s next' : ($type === 'company' ? 'Register your company' : 'Create a customer account') ?></h1>
        <p class="folk-subtitle">Select the account path that matches what you need to do.</p>

        <?php if (!$type): ?>
        <div class="signup-options">
            <a class="signup-option" href="signup.php?type=company"><strong>Register a company</strong><span>Submit your company and administrator details for super admin approval.</span><b>Start company registration →</b></a>
            <a class="signup-option" href="signup.php?type=customer"><strong>Register as a customer</strong><span>Create a borrower profile and access your customer dashboard.</span><b>Create customer account →</b></a>
        </div>
        <?php else: ?>
        <p class="folk-subtitle"><a href="signup.php">← Back to account options</a></p>

        <?php if ($error): ?>
            <div class="folk-alert folk-alert-error">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="signup.php" class="folk-form" id="signupForm">
            <input type="hidden" name="account_type" value="<?= htmlspecialchars($type === 'company' ? 'company' : 'customer') ?>">
            <?php if ($type === 'company'): ?>
            <div class="folk-field"><label for="company_name" class="folk-label">Company name</label><input required type="text" name="company_name" id="company_name" class="folk-input" value="<?= htmlspecialchars($formData['company_name']) ?>" placeholder="e.g. Umucyo Finance Ltd"></div>
            <div class="folk-form-row"><div class="folk-field"><label for="registration_number" class="folk-label">Business registration number</label><input required name="registration_number" id="registration_number" class="folk-input" value="<?= htmlspecialchars($formData['registration_number']) ?>"></div><div class="folk-field"><label for="contact_email" class="folk-label">Public contact email</label><input required type="email" name="contact_email" id="contact_email" class="folk-input" value="<?= htmlspecialchars($formData['contact_email']) ?>"></div></div>
            <div class="folk-form-row"><div class="folk-field"><label for="contact_phone" class="folk-label">Public contact phone</label><input required type="tel" name="contact_phone" id="contact_phone" class="folk-input" value="<?= htmlspecialchars($formData['contact_phone']) ?>"></div><div class="folk-field"><label for="website" class="folk-label">Website (optional)</label><input type="url" name="website" id="website" class="folk-input" placeholder="https://" value="<?= htmlspecialchars($formData['website']) ?>"></div></div>
            <div class="folk-field"><label for="physical_address" class="folk-label">Business address</label><input required name="physical_address" id="physical_address" class="folk-input" placeholder="District, Kigali" value="<?= htmlspecialchars($formData['physical_address']) ?>"></div>
            <div class="folk-field"><label for="description" class="folk-label">About your lending company</label><textarea name="description" id="description" class="folk-input" rows="3" placeholder="Who you serve and the financing you provide"><?= htmlspecialchars($formData['description']) ?></textarea></div>
            <?php endif; ?>
            <!-- Full Name -->
            <div class="folk-field">
                <label for="full_name" class="folk-label">Full Name</label>
                <input type="text" name="full_name" id="full_name" class="folk-input" value="<?= htmlspecialchars($formData['full_name']) ?>" placeholder="e.g. Jean Damascene Bizimana" required />
            </div>

            <!-- Email & Phone -->
            <div class="folk-form-row">
                <div class="folk-field">
                    <label for="email" class="folk-label">Email Address</label>
                    <input type="email" name="email" id="email" class="folk-input" value="<?= htmlspecialchars($formData['email']) ?>" placeholder="user@example.com" required />
                </div>
                <div class="folk-field">
                    <label for="phone_number" class="folk-label">Phone Number</label>
                    <input type="tel" name="phone_number" id="phone_number" class="folk-input" value="<?= htmlspecialchars($formData['phone_number']) ?>" placeholder="0788123456" required />
                </div>
            </div>

            <!-- Extra Borrower Details (Toggled if Role == 5 CUSTOMER) -->
            <?php if ($type === 'customer'): ?><div id="customerSection" style="background: #f9fafb; border: 1px solid var(--border-light); border-radius: 8px; padding: 14px; margin-bottom: 16px;">
                <div style="font-size: 12px; font-weight: 600; color: var(--text-primary); margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                    <span>Borrower Profile Information</span>
                    <span style="font-size: 10px; color: var(--text-muted); font-weight: normal;">(Auto-linked in customers table)</span>
                </div>
                <div class="folk-form-row">
                    <div class="folk-field">
                        <label for="national_id_number" class="folk-label">National ID Number (16 digits)</label>
                        <input required type="text" name="national_id_number" id="national_id_number" class="folk-input" maxlength="16" placeholder="1199580045678912" value="<?= htmlspecialchars($formData['national_id_number']) ?>" />
                    </div>
                    <div class="folk-field">
                        <label for="monthly_income_rwf" class="folk-label">Monthly Income (RWF)</label>
                        <input type="number" step="1000" name="monthly_income_rwf" id="monthly_income_rwf" class="folk-input" placeholder="e.g. 500000" value="<?= htmlspecialchars($formData['monthly_income_rwf']) ?>" />
                    </div>
                </div>
                <div class="folk-field" style="margin-bottom: 0;">
                    <label for="physical_address" class="folk-label">Physical Address</label>
                    <input required type="text" name="physical_address" id="physical_address" class="folk-input" placeholder="e.g. Gasabo, Kigali" value="<?= htmlspecialchars($formData['physical_address']) ?>" />
                </div>
            </div><?php endif; ?>

            <!-- Passwords -->
            <div class="folk-form-row">
                <div class="folk-field">
                    <label for="password" class="folk-label">Password</label>
                    <input type="password" name="password" id="password" class="folk-input" placeholder="Min. 6 characters" minlength="6" required />
                </div>
                <div class="folk-field">
                    <label for="confirm_password" class="folk-label">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="folk-input" placeholder="Confirm password" minlength="6" required />
                </div>
            </div>

            <!-- Submit -->
            <input type="submit" name="signup" value="<?= $type === 'company' ? 'Submit for super admin approval' : 'Create customer account' ?>" class="btn-folk-submit" />
        </form>

        <p style="text-align: center; margin-top: 18px; font-size: 13px; color: var(--text-secondary);">
            Already have an account? <a href="login.php" style="color: var(--text-primary); font-weight: 600; text-decoration: underline;">Sign in here</a>
        </p>
        <?php endif; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="folk-footer">
        <p class="folk-terms">
            Money Lending System · Connected to <strong>money_lending_db</strong>
        </p>
    </footer>

</body>
</html>
