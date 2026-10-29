<?php
/**
 * Authentication and Session Management Helper
 * Manages user authentication state, role verification, and demo role switching.
 */
if (session_status() === PHP_SESSION_NONE) {
    // Keep session files in the project runtime directory rather than XAMPP's
    // protected temp folder. This also keeps them outside the public app root.
    $sessionPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'sessions';
    if (!is_dir($sessionPath)) {
        mkdir($sessionPath, 0700, true);
    }
    if (is_dir($sessionPath) && is_writable($sessionPath)) {
        session_save_path($sessionPath);
    }
    session_start();
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/baseModel.php';
require_once __DIR__ . '/models/userModel.php';

class Auth {
    /**
     * Check if user is logged in
     */
    public static function check() {
        return isset($_SESSION['user']) && !empty($_SESSION['user']->user_id);
    }

    /**
     * Get logged-in user object
     */
    public static function user() {
        return $_SESSION['user'] ?? null;
    }

    /**
     * Get user ID
     */
    public static function id() {
        return $_SESSION['user']->user_id ?? null;
    }

    /** Get the role assigned to the authenticated account. */
    public static function getActiveRole() {
        return strtoupper($_SESSION['user']->role_name ?? 'GUEST');
    }

    /**
     * Set a preview role (for switching between all 5 role dashboards)
     */
    public static function setPreviewRole($role) {
        unset($_SESSION['preview_role']);
        return false;
    }

    /**
     * Reset preview role to original user's role
     */
    public static function resetPreviewRole() {
        unset($_SESSION['preview_role']);
    }

    /**
     * Require authentication; redirect to login if not logged in
     */
    public static function requireLogin() {
        if (!self::check()) {
            $redirect = urlencode($_SERVER['REQUEST_URI'] ?? 'dashboard.php');
            header("Location: login.php?redirect={$redirect}");
            exit;
        }
    }

    /**
     * Check if user has a specific role
     */
    public static function hasRole($roles) {
        if (!self::check()) return false;
        if (!is_array($roles)) $roles = [$roles];
        $currentRole = self::getActiveRole();
        foreach ($roles as $r) {
            if (strtoupper($r) === $currentRole) return true;
        }
        return false;
    }

    /**
     * Log user into session
     */
    public static function login($user, $customer = null) {
        if (isset($user->is_active) && (int)$user->is_active !== 1) {
            return false;
        }
        $_SESSION['user'] = $user;
        $_SESSION['customer'] = $customer;
        unset($_SESSION['preview_role']);
        return true;
    }

    /**
     * Log user out
     */
    public static function logout() {
        if (isset($_SESSION['user']->user_id)) {
            $um = new userModel();
            $um->logAudit($_SESSION['user']->user_id, 'LOGOUT', 'users', $_SESSION['user']->user_id, 'User signed out.');
        }
        unset($_SESSION['user']);
        unset($_SESSION['customer']);
        unset($_SESSION['preview_role']);
        session_regenerate_id(true);
    }

    /**
     * Flash notification message to session
     */
    public static function setFlash($type, $message) {
        $_SESSION['flash_' . $type] = $message;
    }

    /**
     * Get and clear flash message
     */
    public static function getFlash($type) {
        $key = 'flash_' . $type;
        if (isset($_SESSION[$key])) {
            $msg = $_SESSION[$key];
            unset($_SESSION[$key]);
            return $msg;
        }
        return null;
    }
}
?>
