<?php
/**
 * public/index.php
 * Entry point for BigBrew Coffee Management System
 * Redirects logged-in users to appropriate dashboard (POS/Admin)
 * PHP version: 7.4+ (works on PHP 8+)
 */

// Enable error display for debugging (remove in production)
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();

// If user is logged in, redirect based on their role
if (isset($_SESSION['user'])) {
    $role = $_SESSION['user']['role'] ?? 'clerk';

    if ($role === 'admin') {
        header('Location: admin/dashboard.php');
        exit;
    } else {
        header('Location: pos.php');
        exit;
    }
}

// Not logged in → go to login page
header('Location: login.php');
exit;
