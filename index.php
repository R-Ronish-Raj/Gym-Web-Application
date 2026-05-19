<?php
// Redirect to admin dashboard or login
require_once __DIR__ . '/includes/auth.php';
startSecureSession();
if (isLoggedIn()) {
    header('Location: admin/dashboard.php');
} else {
    header('Location: auth/login.php');
}
exit;
