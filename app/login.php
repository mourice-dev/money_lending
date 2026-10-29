<?php
/**
 * User Login Page
 * Authenticates against `money_lending_db.users`
 * Features lockout protection, password hash verification & upgrade, and demo accounts.
 */
require_once __DIR__ . '/auth.php';

// If already authenticated, go to dashboard
if (Auth::check()) {
    header('Location: dashboard.php');
    exit;
}

$error = Auth::getFlash('error');
$success = Auth::getFlash('success');
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $emailInput = trim($_POST['email'] ?? '');
    $passwordInput = $_POST['password'] ?? '';

    $um = new userModel();
    $authResult = $um->authenticate($emailInput, $passwordInput);

    if ($authResult['status'] === 'success') {
        Auth::login($authResult['user'], $authResult['customer'] ?? null);
        
        $redirect = !empty($_GET['redirect']) ? urldecode($_GET['redirect']) : 'dashboard.php';
        header("Location: {$redirect}");
        exit;
    } else {
        $error = $authResult['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | Money Lending Portal</title>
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
            <a href="signup.php" class="folk-nav-pill">Create account →</a>
        </nav>
    </header>

    <!-- Centered Login Box -->
    <main class="folk-center-wrapper login-page">
        <div class="login-content">
        <h1 class="folk-heading">Sign in to your account</h1>
        <p class="folk-subtitle">Sign in to your administrator or staff account.</p>

        <?php if ($error): ?>
            <div class="folk-alert folk-alert-error">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="folk-alert folk-alert-success">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="login.php<?= !empty($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>" class="folk-form" id="loginForm">
            <!-- Email -->
            <div class="folk-field">
                <label for="email" class="folk-label">Email Address</label>
                <input type="email" name="email" id="email" class="folk-input" value="<?= htmlspecialchars($emailInput) ?>" placeholder="user@example.com" required autofocus />
            </div>

            <!-- Password -->
            <div class="folk-field">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <label for="password" class="folk-label">Password</label>
                    <span style="font-size: 11px; color: var(--text-muted);">Protected by BCRYPT</span>
                </div>
                <input type="password" name="password" id="password" class="folk-input" placeholder="••••••••" required />
            </div>

            <!-- Submit -->
            <input type="submit" name="login" value="Sign in to portal" class="btn-folk-submit" />
        </form>

        <p style="text-align: center; margin-top: 20px; font-size: 13px; color: var(--text-secondary);">
            Don't have an account? <a href="signup.php" style="color: var(--text-primary); font-weight: 600; text-decoration: underline;">Sign up now</a>
        </p>
        </div>
        <section class="login-visual">
            <img src="https://dgikh81ssvyrj.cloudfront.net/media/images/BRAC_KGL_5.format-jpeg.width-1174.avifquality-50.jpg" alt="A Kigali shop owner inside her business">
            <div class="login-visual-copy"><span class="visual-eyebrow">MONEY LENDING SYSTEM</span><h2>Clear decisions. Stronger communities.</h2><p>Secure access for the people helping local businesses move forward.</p></div>
            <span class="photo-credit">A neighborhood shop in Kigali · BRAC Rwanda</span>
        </section>
    </main>

    <!-- Footer -->
    <footer class="folk-footer">
        <p class="folk-terms">
            Money Lending System · Connected to <strong>money_lending_db.users</strong>
        </p>
    </footer>

</body>
</html>
