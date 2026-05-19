<?php
/**
 * Lightweight schema upgrades for existing local installs.
 */

require_once __DIR__ . '/../config/database.php';

function tableExists(string $table): bool {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.TABLES
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
    ");
    $stmt->execute([$table]);
    return (int)$stmt->fetchColumn() > 0;
}

function columnExists(string $table, string $column): bool {
    $db = Database::getInstance();
    $stmt = $db->prepare("
        SELECT COUNT(*)
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
    ");
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function ensureGymSchema(): void {
    static $done = false;
    if ($done) return;
    $done = true;

    $db = Database::getInstance();

    if (!columnExists('members', 'fee_status')) {
        $db->exec("ALTER TABLE members ADD COLUMN fee_status ENUM('paid','unpaid') DEFAULT 'paid' AFTER status");
    }
    if (!columnExists('members', 'fee_paid_until')) {
        $db->exec("ALTER TABLE members ADD COLUMN fee_paid_until DATE NULL AFTER fee_status");
        $db->exec("UPDATE members SET fee_paid_until = DATE_ADD(admission_date, INTERVAL 1 MONTH) WHERE fee_paid_until IS NULL");
    }

    if (!tableExists('membership_plans')) {
        $db->exec("
            CREATE TABLE membership_plans (
                id INT AUTO_INCREMENT PRIMARY KEY,
                plan_name VARCHAR(50) NOT NULL,
                duration_months INT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                description TEXT,
                is_active BOOLEAN DEFAULT TRUE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ");
    }
    $planCount = (int)$db->query("SELECT COUNT(*) FROM membership_plans")->fetchColumn();
    if ($planCount === 0) {
        $db->exec("
            INSERT INTO membership_plans (plan_name, duration_months, price, description) VALUES
            ('Basic', 1, 999.00, 'Monthly access to all gym facilities'),
            ('Standard', 3, 2699.00, '3-month membership with 10% discount'),
            ('Premium', 6, 4999.00, '6-month membership with 17% discount'),
            ('Annual', 12, 8999.00, 'Full year membership with 25% discount')
        ");
    }

    if (!tableExists('attendance')) {
        $db->exec("
            CREATE TABLE attendance (
                id INT AUTO_INCREMENT PRIMARY KEY,
                member_id INT NOT NULL,
                attendance_date DATE NOT NULL,
                in_time DATETIME NULL,
                out_time DATETIME NULL,
                status ENUM('present','absent') DEFAULT 'present',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_member_day (member_id, attendance_date),
                INDEX idx_attendance_date (attendance_date),
                INDEX idx_attendance_status (status),
                FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");
    }

    if (!tableExists('attendance_visits')) {
        $db->exec("
            CREATE TABLE attendance_visits (
                id INT AUTO_INCREMENT PRIMARY KEY,
                member_id INT NOT NULL,
                visit_date DATE NOT NULL,
                check_in_time DATETIME NOT NULL,
                check_out_time DATETIME NULL,
                status ENUM('open','closed') DEFAULT 'open',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_visit_member_date (member_id, visit_date),
                INDEX idx_visit_date (visit_date),
                INDEX idx_visit_status (status),
                FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
            ) ENGINE=InnoDB
        ");
    }
    $db->exec("
        INSERT INTO attendance_visits (member_id, visit_date, check_in_time, check_out_time, status, created_at, updated_at)
        SELECT
            a.member_id,
            a.attendance_date,
            a.in_time,
            a.out_time,
            CASE WHEN a.out_time IS NULL THEN 'open' ELSE 'closed' END,
            a.created_at,
            a.updated_at
        FROM attendance a
        WHERE a.in_time IS NOT NULL
          AND NOT EXISTS (
              SELECT 1
              FROM attendance_visits av
              WHERE av.member_id = a.member_id
                AND av.visit_date = a.attendance_date
                AND av.check_in_time = a.in_time
          )
    ");

    if (!tableExists('fee_payments')) {
        $db->exec("
            CREATE TABLE fee_payments (
                id INT AUTO_INCREMENT PRIMARY KEY,
                member_id INT NOT NULL,
                payment_type ENUM('admission','renewal','manual_update') DEFAULT 'renewal',
                fee_status ENUM('paid','unpaid') NOT NULL,
                membership_plan VARCHAR(50),
                amount DECIMAL(10,2) DEFAULT 0.00,
                paid_from DATE NULL,
                paid_until DATE NULL,
                payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
                recorded_by INT NULL,
                notes TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_fee_member (member_id),
                INDEX idx_fee_payment_date (payment_date),
                INDEX idx_fee_status (fee_status),
                FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
                FOREIGN KEY (recorded_by) REFERENCES admins(id) ON DELETE SET NULL
            ) ENGINE=InnoDB
        ");
    }
    $db->exec("
        INSERT INTO fee_payments (
            member_id, payment_type, fee_status, membership_plan, amount,
            paid_from, paid_until, payment_date, notes
        )
        SELECT
            m.id,
            'admission',
            m.fee_status,
            m.membership_plan,
            COALESCE(mp.price, 0.00),
            m.admission_date,
            m.fee_paid_until,
            COALESCE(m.created_at, NOW()),
            'Backfilled from existing member record'
        FROM members m
        LEFT JOIN membership_plans mp ON mp.plan_name = m.membership_plan
        WHERE NOT EXISTS (
            SELECT 1 FROM fee_payments fp WHERE fp.member_id = m.id
        )
    ");

    if (!tableExists('scanner_users')) {
        $db->exec("
            CREATE TABLE scanner_users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                full_name VARCHAR(100),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB
        ");
    }

    $count = (int)$db->query("SELECT COUNT(*) FROM scanner_users")->fetchColumn();
    if ($count === 0) {
        $stmt = $db->prepare("INSERT INTO scanner_users (username, password, full_name) VALUES (?, ?, ?)");
        $stmt->execute(['scanner', password_hash('Scanner@123', PASSWORD_BCRYPT), 'Attendance Scanner']);
    }
}
