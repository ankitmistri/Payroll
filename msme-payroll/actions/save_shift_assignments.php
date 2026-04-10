<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin', 'hr']);

$pdo->exec("
    CREATE TABLE IF NOT EXISTS employee_shift_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        day_of_week TINYINT NOT NULL,
        assignment_code VARCHAR(50) NOT NULL,
        shift_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_emp_day (employee_id, day_of_week),
        CONSTRAINT fk_shift_assign_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
        CONSTRAINT fk_shift_assign_shift FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE SET NULL
    )
");

$branch = trim($_POST['branch'] ?? '');
$assignments = $_POST['assignments'] ?? [];

if ($branch === '') {
    flash('error', 'Please choose a branch before saving assignments.');
    header('Location: ../admin/shifts.php?tab=assignment');
    exit;
}

$employeeStmt = $pdo->prepare("SELECT id FROM employees WHERE status='Active' AND work_state=?");
$employeeStmt->execute([$branch]);
$employeeIds = $employeeStmt->fetchAll(PDO::FETCH_COLUMN);

if (!$employeeIds) {
    flash('error', 'No employees found for the selected branch.');
    header('Location: ../admin/shifts.php?tab=assignment&branch=' . urlencode($branch));
    exit;
}

$validShiftIds = $pdo->query("SELECT id FROM shifts")->fetchAll(PDO::FETCH_COLUMN);
$validShiftIds = array_map('intval', $validShiftIds);
$validCodes = ['open_shift', 'week_off', 'week_off_1', 'week_off_2', 'week_off_3', 'week_off_4', 'week_off_5'];

$upsert = $pdo->prepare("
    INSERT INTO employee_shift_assignments (employee_id, day_of_week, assignment_code, shift_id)
    VALUES (?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE assignment_code=VALUES(assignment_code), shift_id=VALUES(shift_id)
");

$pdo->beginTransaction();

try {
    foreach ($employeeIds as $employeeId) {
        for ($day = 0; $day < 7; $day++) {
            $value = trim($assignments[$employeeId][$day] ?? '');

            if ($value === '') {
                $pdo->prepare("DELETE FROM employee_shift_assignments WHERE employee_id=? AND day_of_week=?")->execute([$employeeId, $day]);
                continue;
            }

            $assignmentCode = $value;
            $shiftId = null;

            if (str_starts_with($value, 'shift:')) {
                $shiftId = (int)substr($value, 6);
                if (!in_array($shiftId, $validShiftIds, true)) {
                    continue;
                }
                $assignmentCode = 'shift';
            } elseif (!in_array($value, $validCodes, true)) {
                continue;
            }

            $upsert->execute([$employeeId, $day, $assignmentCode, $shiftId]);
        }
    }

    $pdo->commit();
    flash('success', 'Shift assignment spreadsheet saved.');
} catch (Throwable $e) {
    $pdo->rollBack();
    flash('error', 'Unable to save shift assignments.');
}

header('Location: ../admin/shifts.php?tab=assignment&branch=' . urlencode($branch));
exit;
?>
