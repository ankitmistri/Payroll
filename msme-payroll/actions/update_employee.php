<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin','hr']);
ensure_employee_catalog_tables();

$employeeId = (int)($_POST['id'] ?? 0);
if ($employeeId <= 0) {
    flash('error', 'Invalid employee selected for update.');
    header('Location: ../admin/employees.php');
    exit;
}

$existingEmployee = $pdo->prepare('SELECT * FROM employees WHERE id=? LIMIT 1');
$existingEmployee->execute([$employeeId]);
$employee = $existingEmployee->fetch();

if (!$employee) {
    flash('error', 'Employee not found.');
    header('Location: ../admin/employees.php');
    exit;
}

$stmt = $pdo->prepare('
    UPDATE employees
    SET employee_code=?, full_name=?, email=?, phone=?, department_id=?, designation=?, joining_date=?, work_state=?, basic_salary=?, hra=?, conveyance=?, medical_allowance=?, special_allowance=?, other_allowance=?, monthly_bonus=?, role=?, status=?
    WHERE id=?
');
$stmt->execute([
    $_POST['employee_code'],
    $_POST['full_name'],
    $_POST['email'],
    $_POST['phone'],
    $_POST['department_id'] ?: null,
    $_POST['designation'] ?: null,
    $_POST['joining_date'] ?: null,
    $_POST['work_state'],
    $_POST['basic_salary'],
    $_POST['hra'],
    $_POST['conveyance'],
    $_POST['medical_allowance'],
    $_POST['special_allowance'],
    $_POST['other_allowance'],
    $_POST['monthly_bonus'],
    $_POST['role'],
    $_POST['status'],
    $employeeId
]);

$userStmt = $pdo->prepare('UPDATE users SET username=?, role=?, name=? WHERE employee_id=?');
$userStmt->execute([
    $_POST['employee_code'],
    $_POST['role'],
    $_POST['full_name'],
    $employeeId
]);

flash('success', 'Employee details updated.');
header('Location: ../admin/employees.php?tab=employees');
?>
