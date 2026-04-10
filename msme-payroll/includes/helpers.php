<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/db.php';

function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
}

function require_role(array $roles): void {
    require_login();
    if (!in_array($_SESSION['user']['role'], $roles, true)) {
        http_response_code(403);
        exit('Access denied');
    }
}

function flash(string $key, ?string $message = null) {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return;
    }
    if (!empty($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

function setting(string $key, $default = null) {
    global $pdo;
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM company_settings');
        foreach ($stmt as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settings[$key] ?? $default;
}

function money($amount): string {
    return '₹' . number_format((float) $amount, 2);
}

function month_name($month): string {
    return date('F', mktime(0, 0, 0, (int) $month, 1));
}

function calculate_pt(string $state, float $gross): float {
    $rules = [
        'Maharashtra' => $gross >= 10000 ? 200 : 0,
        'Karnataka' => $gross >= 15000 ? 200 : 0,
        'West Bengal' => $gross >= 10000 ? 110 : 0,
        'Tamil Nadu' => $gross >= 12500 ? 208 : 0,
        'Delhi' => 0,
        'Gujarat' => $gross >= 12000 ? 200 : 0,
    ];
    return $rules[$state] ?? 0;
}

function calculate_tds_monthly(float $annualTaxableIncome): float {
    $tax = 0;
    if ($annualTaxableIncome <= 300000) {
        $tax = 0;
    } elseif ($annualTaxableIncome <= 600000) {
        $tax = ($annualTaxableIncome - 300000) * 0.05;
    } elseif ($annualTaxableIncome <= 900000) {
        $tax = 15000 + (($annualTaxableIncome - 600000) * 0.10);
    } elseif ($annualTaxableIncome <= 1200000) {
        $tax = 45000 + (($annualTaxableIncome - 900000) * 0.15);
    } elseif ($annualTaxableIncome <= 1500000) {
        $tax = 90000 + (($annualTaxableIncome - 1200000) * 0.20);
    } else {
        $tax = 150000 + (($annualTaxableIncome - 1500000) * 0.30);
    }
    $tax *= 1.04;
    return $tax / 12;
}

function send_payslip_notification(array $employee, string $subject, string $message): void {
    $log = '[' . date('Y-m-d H:i:s') . '] ' . $employee['email'] . ' | ' . $subject . ' | ' . $message . PHP_EOL;
    file_put_contents(__DIR__ . '/../storage/logs/notifications.log', $log, FILE_APPEND);
}

function ensure_leave_support_tables(): void {
    global $pdo;
    static $ready = false;
    if ($ready) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS leave_types (
            id INT AUTO_INCREMENT PRIMARY KEY,
            leave_code VARCHAR(40) NOT NULL UNIQUE,
            leave_name VARCHAR(100) NOT NULL,
            granted_days DECIMAL(6,2) DEFAULT 0,
            color_hex VARCHAR(20) DEFAULT '#1787dc',
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $count = (int)$pdo->query("SELECT COUNT(*) FROM leave_types")->fetchColumn();
    if ($count === 0) {
        $stmt = $pdo->prepare("INSERT INTO leave_types (leave_code, leave_name, granted_days, color_hex) VALUES (?,?,?,?)");
        $defaults = [
            ['restricted_holiday', 'Restricted Holiday', 1, '#a855f7'],
            ['casual_leave', 'Casual Leave', 7, '#1787dc'],
            ['leave_without_pay', 'Leave Without Pay', 0, '#ef4444'],
            ['privilege_leave', 'Privilege Leave', 6, '#14a05a'],
            ['comp_off', 'Compensatory Off', 0, '#f59e0b'],
            ['sick_leave', 'Sick Leave', 7, '#0ea5e9'],
            ['wedding_leave', 'Wedding Leave', 0, '#ec4899'],
        ];
        foreach ($defaults as $row) {
            $stmt->execute($row);
        }
    }

    $ready = true;
}

function ensure_payroll_support_columns(): void {
    global $pdo;
    static $ready = false;
    if ($ready) {
        return;
    }

    $columnStmt = $pdo->query("SHOW COLUMNS FROM payroll LIKE 'earned_wages'");
    $hasEarnedWages = (bool)$columnStmt->fetch();

    if (!$hasEarnedWages) {
        $pdo->exec("ALTER TABLE payroll ADD COLUMN earned_wages DECIMAL(12,2) DEFAULT 0 AFTER gross_salary");
        $pdo->exec("UPDATE payroll SET earned_wages = GREATEST(gross_salary - lop_deduction, 0)");
    }

    $ready = true;
}

function ensure_employee_catalog_tables(): void {
    global $pdo;
    static $ready = false;
    if ($ready) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS designations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            designation_name VARCHAR(100) NOT NULL UNIQUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
    ");

    $designationSeed = $pdo->query("
        SELECT DISTINCT TRIM(designation) AS designation_name
        FROM employees
        WHERE designation IS NOT NULL AND TRIM(designation) <> ''
    ")->fetchAll(PDO::FETCH_COLUMN);

    if ($designationSeed) {
        $insertDesignation = $pdo->prepare("INSERT IGNORE INTO designations (designation_name) VALUES (?)");
        foreach ($designationSeed as $designationName) {
            $insertDesignation->execute([$designationName]);
        }
    }

    $ready = true;
}

function get_leave_types(): array {
    global $pdo;
    ensure_leave_support_tables();
    return $pdo->query("SELECT * FROM leave_types WHERE is_active=1 ORDER BY id")->fetchAll();
}

function get_leave_type_map(): array {
    $map = [];
    foreach (get_leave_types() as $type) {
        $map[$type['leave_name']] = $type;
        $map[$type['leave_code']] = $type;
    }
    return $map;
}

function get_employee_leave_balances(int $employeeId, int $year): array {
    global $pdo;
    $types = get_leave_types();
    $balances = [];

    $stmt = $pdo->prepare("
        SELECT leave_type, COALESCE(SUM(total_days),0) AS used_days
        FROM leaves
        WHERE employee_id=? AND status='Approved' AND YEAR(from_date)=?
        GROUP BY leave_type
    ");
    $stmt->execute([$employeeId, $year]);
    $used = [];
    foreach ($stmt as $row) {
        $used[$row['leave_type']] = (float)$row['used_days'];
    }

    foreach ($types as $type) {
        $granted = (float)$type['granted_days'];
        $consumed = (float)($used[$type['leave_name']] ?? $used[$type['leave_code']] ?? 0);
        $balances[] = [
            'leave_code' => $type['leave_code'],
            'leave_name' => $type['leave_name'],
            'granted_days' => $granted,
            'consumed_days' => $consumed,
            'balance_days' => $granted - $consumed,
            'color_hex' => $type['color_hex'],
        ];
    }

    return $balances;
}
?>
