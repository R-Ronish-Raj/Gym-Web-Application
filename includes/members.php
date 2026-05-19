<?php
/**
 * SP Galaxy Gym - Member Functions
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/schema.php';
ensureGymSchema();

const MONTH_CODES = [
    1  => 'JY', 2  => 'FY', 3  => 'MH',
    4  => 'AL', 5  => 'MY', 6  => 'JE',
    7  => 'JY', 8  => 'AT', 9  => 'SR',
    10 => 'OR', 11 => 'NR', 12 => 'DR',
];

function generateMemberID(string $date): string {
    $ts        = strtotime($date);
    $month     = (int)date('n', $ts);
    $day       = str_pad(date('j', $ts), 2, '0', STR_PAD_LEFT);
    $year      = (int)date('Y', $ts);
    $yearCode  = $year >= 2100 ? (string)($year - 2000) : str_pad($year % 100, 2, '0', STR_PAD_LEFT);
    $monthCode = MONTH_CODES[$month];
    $base      = 'SP' . $monthCode . $day . $yearCode;

    // Ensure uniqueness
    $db   = Database::getInstance();
    $stmt = $db->prepare("SELECT COUNT(*) FROM members WHERE member_id LIKE ?");
    $stmt->execute([$base . '%']);
    $count = (int)$stmt->fetchColumn();

    return $count === 0 ? $base : $base . str_pad($count + 1, 2, '0', STR_PAD_LEFT);
}

function getAllMembers(string $search = '', string $searchBy = 'name', int $page = 1, int $perPage = 10): array {
    refreshFeeStatuses();
    refreshMemberStatuses();
    $db     = Database::getInstance();
    $offset = ($page - 1) * $perPage;
    $where  = '';
    $params = [];

    if ($search !== '') {
        $col   = in_array($searchBy, ['name', 'member_id', 'phone']) ? $searchBy : 'name';
        $where = "WHERE $col LIKE ?";
        $params[] = "%$search%";
    }

    $countStmt = $db->prepare("SELECT COUNT(*) FROM members $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $params[] = $perPage;
    $params[] = $offset;
    $stmt = $db->prepare("SELECT * FROM members $where ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->execute($params);

    return ['members' => $stmt->fetchAll(), 'total' => $total, 'pages' => ceil($total / $perPage)];
}

function getMemberById(int $id): ?array {
    refreshFeeStatuses();
    refreshMemberStatuses();
    $db   = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getMemberByMemberId(string $memberId): ?array {
    refreshFeeStatuses();
    refreshMemberStatuses();
    $db   = Database::getInstance();
    $stmt = $db->prepare("SELECT * FROM members WHERE member_id = ?");
    $stmt->execute([$memberId]);
    return $stmt->fetch() ?: null;
}

function addMember(array $data): array {
    $db = Database::getInstance();

    // Check duplicate member_id
    $check = $db->prepare("SELECT id FROM members WHERE member_id = ?");
    $check->execute([$data['member_id']]);
    if ($check->fetch()) {
        return ['success' => false, 'error' => 'Member ID already exists'];
    }

    $feePaidUntil = date('Y-m-d', strtotime($data['admission_date'] . ' +1 month'));

    $stmt = $db->prepare("
        INSERT INTO members (member_id, name, age, phone, email, photo, qr_code, admission_date, membership_plan, fee_status, fee_paid_until, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['member_id'],
        $data['name'],
        $data['age'],
        $data['phone'],
        $data['email'] ?? '',
        $data['photo'] ?? '',
        $data['qr_code'] ?? '',
        $data['admission_date'],
        $data['membership_plan'] ?? 'Basic',
        'paid',
        $feePaidUntil,
        $data['notes'] ?? '',
    ]);

    $newId = (int)$db->lastInsertId();
    recordFeePayment($newId, [
        'payment_type' => 'admission',
        'fee_status' => 'paid',
        'membership_plan' => $data['membership_plan'] ?? 'Basic',
        'paid_from' => $data['admission_date'],
        'paid_until' => $feePaidUntil,
        'recorded_by' => $_SESSION['admin_id'] ?? null,
        'notes' => 'Initial admission fee marked as paid',
    ]);

    return ['success' => true, 'id' => $newId];
}

function updateMember(int $id, array $data): array {
    $db = Database::getInstance();

    $fields = ['name', 'age', 'phone', 'email', 'admission_date', 'membership_plan', 'fee_status', 'fee_paid_until', 'notes'];
    $set    = [];
    $params = [];

    foreach ($fields as $f) {
        if (isset($data[$f])) {
            $set[]    = "$f = ?";
            $params[] = $data[$f];
        }
    }
    if (!empty($data['photo'])) { $set[] = 'photo = ?'; $params[] = $data['photo']; }
    if (!empty($data['qr_code'])) { $set[] = 'qr_code = ?'; $params[] = $data['qr_code']; }

    if (empty($set)) return ['success' => false, 'error' => 'No fields to update'];

    $params[] = $id;
    $stmt = $db->prepare("UPDATE members SET " . implode(', ', $set) . " WHERE id = ?");
    $stmt->execute($params);

    return ['success' => true];
}

function deleteMember(int $id): array {
    $db     = Database::getInstance();
    $member = getMemberById($id);
    if (!$member) return ['success' => false, 'error' => 'Member not found'];

    // Delete files
    foreach (['photo', 'qr_code'] as $field) {
        if (!empty($member[$field])) {
            $path = UPLOAD_PATH . $member[$field];
            if (file_exists($path)) @unlink($path);
        }
    }

    $stmt = $db->prepare("DELETE FROM members WHERE id = ?");
    $stmt->execute([$id]);

    return ['success' => true];
}

function getDashboardStats(): array {
    refreshFeeStatuses();
    refreshMemberStatuses();
    $db    = Database::getInstance();
    $today = date('Y-m-d');
    $month = date('Y-m');

    $total   = (int)$db->query("SELECT COUNT(*) FROM members")->fetchColumn();
    $todayC  = (int)$db->prepare("SELECT COUNT(*) FROM members WHERE admission_date = ?")->execute([$today]) ? 0 : 0;

    $t = $db->prepare("SELECT COUNT(*) FROM members WHERE admission_date = ?");
    $t->execute([$today]);
    $todayC = (int)$t->fetchColumn();

    $m = $db->prepare("SELECT COUNT(*) FROM members WHERE DATE_FORMAT(admission_date,'%Y-%m') = ?");
    $m->execute([$month]);
    $monthC = (int)$m->fetchColumn();

    $recent = $db->query("SELECT * FROM members ORDER BY created_at DESC LIMIT 5")->fetchAll();
    $active = (int)$db->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();

    return [
        'total'    => $total,
        'today'    => $todayC,
        'monthly'  => $monthC,
        'active'   => $active,
        'recent'   => $recent,
    ];
}

function refreshFeeStatuses(): void {
    static $refreshed = false;
    if ($refreshed) return;
    $refreshed = true;

    $db = Database::getInstance();
    $db->exec("
        UPDATE members
        SET fee_status = 'unpaid'
        WHERE fee_paid_until IS NOT NULL
          AND fee_paid_until < CURDATE()
          AND fee_status = 'paid'
    ");
}

function refreshMemberStatuses(): void {
    static $refreshed = false;
    if ($refreshed) return;
    $refreshed = true;

    $db = Database::getInstance();
    $db->exec("
        UPDATE members m
        LEFT JOIN (
            SELECT member_id, MAX(visit_date) AS last_scan_date
            FROM attendance_visits
            GROUP BY member_id
        ) latest ON latest.member_id = m.id
        SET m.status = CASE
            WHEN COALESCE(latest.last_scan_date, m.admission_date) < DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                THEN 'inactive'
            ELSE 'active'
        END
    ");
}

function updateMemberFeeStatus(int $id, string $status): array {
    $member = getMemberById($id);
    if (!$member) return ['success' => false, 'error' => 'Member not found'];
    if (!in_array($status, ['paid', 'unpaid'], true)) return ['success' => false, 'error' => 'Invalid fee status'];

    $db = Database::getInstance();
    if ($status === 'paid') {
        $baseDate = $member['fee_paid_until'] && $member['fee_paid_until'] >= date('Y-m-d')
            ? $member['fee_paid_until']
            : date('Y-m-d');
        $stmt = $db->prepare("UPDATE members SET fee_status = 'paid', fee_paid_until = DATE_ADD(?, INTERVAL 1 MONTH) WHERE id = ?");
        $stmt->execute([$baseDate, $id]);
        $paidUntil = date('Y-m-d', strtotime($baseDate . ' +1 month'));
        recordFeePayment($id, [
            'payment_type' => 'renewal',
            'fee_status' => 'paid',
            'membership_plan' => $member['membership_plan'] ?? '',
            'paid_from' => $baseDate,
            'paid_until' => $paidUntil,
            'recorded_by' => $_SESSION['admin_id'] ?? null,
            'notes' => 'Manual fee renewal',
        ]);
    } else {
        $stmt = $db->prepare("UPDATE members SET fee_status = 'unpaid' WHERE id = ?");
        $stmt->execute([$id]);
        recordFeePayment($id, [
            'payment_type' => 'manual_update',
            'fee_status' => 'unpaid',
            'membership_plan' => $member['membership_plan'] ?? '',
            'paid_from' => null,
            'paid_until' => $member['fee_paid_until'] ?? null,
            'recorded_by' => $_SESSION['admin_id'] ?? null,
            'notes' => 'Manual fee status changed to unpaid',
        ]);
    }

    return ['success' => true];
}

function getPlanPrice(string $planName): float {
    try {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT price FROM membership_plans WHERE plan_name = ? LIMIT 1");
        $stmt->execute([$planName]);
        $price = $stmt->fetchColumn();
        return $price !== false ? (float)$price : 0.0;
    } catch (Exception $e) {
        return 0.0;
    }
}

function recordFeePayment(int $memberId, array $data): void {
    $db = Database::getInstance();
    $plan = $data['membership_plan'] ?? '';
    $amount = isset($data['amount']) ? (float)$data['amount'] : getPlanPrice($plan);

    $stmt = $db->prepare("
        INSERT INTO fee_payments (
            member_id, payment_type, fee_status, membership_plan, amount,
            paid_from, paid_until, payment_date, recorded_by, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $memberId,
        $data['payment_type'] ?? 'renewal',
        $data['fee_status'],
        $plan,
        $amount,
        $data['paid_from'] ?? null,
        $data['paid_until'] ?? null,
        $data['payment_date'] ?? date('Y-m-d H:i:s'),
        $data['recorded_by'] ?? null,
        $data['notes'] ?? '',
    ]);
}

function getFeePaymentsForMember(int $memberId): array {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT fp.*, a.full_name AS recorded_by_name
        FROM fee_payments fp
        LEFT JOIN admins a ON a.id = fp.recorded_by
        WHERE fp.member_id = ?
        ORDER BY fp.payment_date DESC, fp.id DESC
    ");
    $stmt->execute([$memberId]);
    return $stmt->fetchAll();
}

function handlePhotoUpload(array $file, string $memberId): array {
    $allowed  = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxSize  = 5 * 1024 * 1024;

    if ($file['error'] !== UPLOAD_ERR_OK) return ['success' => false, 'error' => 'Upload error'];
    if (!in_array($file['type'], $allowed))  return ['success' => false, 'error' => 'Invalid file type'];
    if ($file['size'] > $maxSize)            return ['success' => false, 'error' => 'File too large (max 5MB)'];

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'photos/' . $memberId . '_' . time() . '.' . strtolower($ext);
    $dest     = UPLOAD_PATH . $filename;

    if (!is_dir(UPLOAD_PATH . 'photos')) mkdir(UPLOAD_PATH . 'photos', 0755, true);
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => true, 'path' => $filename];
    }
    return ['success' => false, 'error' => 'Could not save file'];
}

function saveQRCode(string $base64Data, string $memberId): array {
    $data = explode(',', $base64Data);
    if (count($data) < 2) return ['success' => false, 'error' => 'Invalid QR data'];

    $imageData = base64_decode($data[1]);
    if ($imageData === false) return ['success' => false, 'error' => 'Decode failed'];

    if (!is_dir(UPLOAD_PATH . 'qr')) mkdir(UPLOAD_PATH . 'qr', 0755, true);

    $filename = 'qr/' . $memberId . '_qr.png';
    $dest     = UPLOAD_PATH . $filename;

    if (file_put_contents($dest, $imageData) !== false) {
        return ['success' => true, 'path' => $filename];
    }
    return ['success' => false, 'error' => 'Could not save QR'];
}
