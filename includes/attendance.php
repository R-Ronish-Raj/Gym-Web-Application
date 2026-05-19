<?php
/**
 * Attendance helpers for QR scanner and admin attendance page.
 */

require_once __DIR__ . '/members.php';

function markMissedAttendanceAbsent(string $date): void {
    if (date('H') < 22 || $date !== date('Y-m-d')) return;

    $db = Database::getInstance();
    $stmt = $db->prepare("
        INSERT INTO attendance (member_id, attendance_date, status)
        SELECT m.id, ?, 'absent'
        FROM members m
        LEFT JOIN attendance a ON a.member_id = m.id AND a.attendance_date = ?
        WHERE m.status = 'active' AND a.id IS NULL
    ");
    $stmt->execute([$date, $date]);
}

function getAttendanceForDate(string $date): array {
    markMissedAttendanceAbsent($date);

    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT
            m.id,
            m.member_id AS member_code,
            m.name,
            m.photo,
            a.in_time,
            a.out_time,
            COALESCE(a.status, 'pending') AS attendance_status,
            COUNT(av.id) AS visit_count,
            MIN(av.check_in_time) AS first_check_in,
            MAX(av.check_out_time) AS last_check_out,
            SUM(CASE WHEN av.status = 'open' THEN 1 ELSE 0 END) AS open_visits
        FROM members m
        LEFT JOIN attendance a ON a.member_id = m.id AND a.attendance_date = ?
        LEFT JOIN attendance_visits av ON av.member_id = m.id AND av.visit_date = ?
        WHERE m.status = 'active'
        GROUP BY m.id, m.member_id, m.name, m.photo, a.in_time, a.out_time, a.status
        ORDER BY m.name ASC
    ");
    $stmt->execute([$date, $date]);
    return $stmt->fetchAll();
}

function getAttendanceVisitsForDate(string $date): array {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT
            av.*,
            m.member_id AS member_code,
            m.name,
            m.photo
        FROM attendance_visits av
        INNER JOIN members m ON m.id = av.member_id
        WHERE av.visit_date = ?
        ORDER BY av.check_in_time DESC, av.id DESC
    ");
    $stmt->execute([$date]);
    return $stmt->fetchAll();
}

function getAttendanceVisitsByMemberForDate(string $date): array {
    $visits = getAttendanceVisitsForDate($date);
    $grouped = [];

    foreach ($visits as $visit) {
        $memberId = (int)$visit['member_id'];
        if (!isset($grouped[$memberId])) {
            $grouped[$memberId] = [];
        }
        $grouped[$memberId][] = $visit;
    }

    return $grouped;
}

function parseMemberCodeFromQr(string $qrText): string {
    $qrText = trim($qrText);
    if (preg_match('/(?:Member|User) ID:\s*([A-Za-z0-9]+)/i', $qrText, $m)) {
        return $m[1];
    }
    if (preg_match('/\bSP[A-Za-z0-9]+\b/', $qrText, $m)) {
        return $m[0];
    }
    return preg_replace('/[^A-Za-z0-9]/', '', $qrText);
}

function scanMemberAttendance(string $qrText): array {
    $memberCode = parseMemberCodeFromQr($qrText);
    if ($memberCode === '') return ['success' => false, 'error' => 'QR code is not a valid member QR.'];

    $member = getMemberByMemberId($memberCode);
    if (!$member) return ['success' => false, 'error' => 'Member not found for this QR code.'];

    $db    = Database::getInstance();
    $today = date('Y-m-d');
    $now   = date('Y-m-d H:i:s');
    $db->prepare("UPDATE members SET status = 'active' WHERE id = ?")->execute([$member['id']]);
    $member['status'] = 'active';

    $stmt = $db->prepare("
        SELECT *
        FROM attendance_visits
        WHERE member_id = ?
          AND visit_date = ?
          AND status = 'open'
        ORDER BY check_in_time DESC, id DESC
        LIMIT 1
    ");
    $stmt->execute([$member['id'], $today]);
    $openVisit = $stmt->fetch();

    if (!$openVisit) {
        $insert = $db->prepare("INSERT INTO attendance_visits (member_id, visit_date, check_in_time, status) VALUES (?, ?, ?, 'open')");
        $insert->execute([$member['id'], $today, $now]);
        syncDailyAttendance($member['id'], $today);
        return ['success' => true, 'type' => 'in', 'message' => 'Welcome, ' . $member['name'] . '!', 'member' => publicMemberPayload($member), 'time' => date('h:i A', strtotime($now))];
    }

    $update = $db->prepare("UPDATE attendance_visits SET check_out_time = ?, status = 'closed' WHERE id = ?");
    $update->execute([$now, $openVisit['id']]);
    syncDailyAttendance($member['id'], $openVisit['visit_date']);
    return ['success' => true, 'type' => 'out', 'message' => 'Thank you, ' . $member['name'] . '!', 'member' => publicMemberPayload($member), 'time' => date('h:i A', strtotime($now))];
}

function syncDailyAttendance(int $memberId, string $date): void {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT MIN(check_in_time) AS first_in, MAX(check_out_time) AS last_out
        FROM attendance_visits
        WHERE member_id = ? AND visit_date = ?
    ");
    $stmt->execute([$memberId, $date]);
    $summary = $stmt->fetch();
    if (!$summary || empty($summary['first_in'])) return;

    $upsert = $db->prepare("
        INSERT INTO attendance (member_id, attendance_date, in_time, out_time, status)
        VALUES (?, ?, ?, ?, 'present')
        ON DUPLICATE KEY UPDATE
            in_time = VALUES(in_time),
            out_time = VALUES(out_time),
            status = 'present'
    ");
    $upsert->execute([$memberId, $date, $summary['first_in'], $summary['last_out']]);
}

function publicMemberPayload(array $member): array {
    return [
        'id' => $member['member_id'],
        'name' => $member['name'],
        'photo' => !empty($member['photo']) ? UPLOAD_URL . $member['photo'] : '',
    ];
}
