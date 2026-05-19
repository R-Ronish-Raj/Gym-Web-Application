<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/attendance.php';
requireScannerLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Invalid request'], 405);
}
if (!verifyCSRF($_POST['csrf_token'] ?? '')) {
    jsonResponse(['success' => false, 'error' => 'Security check failed'], 403);
}

$qrText = $_POST['qr_text'] ?? '';
jsonResponse(scanMemberAttendance($qrText));
