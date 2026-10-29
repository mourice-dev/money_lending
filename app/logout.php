<?php
/**
 * User Logout Handler
 */
require_once __DIR__ . '/auth.php';

Auth::logout();
Auth::setFlash('success', 'You have been successfully signed out.');
header('Location: login.php');
exit;
?>
