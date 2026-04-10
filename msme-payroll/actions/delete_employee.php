<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin','hr']);

$employeeId = (int)($_POST['id'] ?? 0);
if ($employeeId <= 0) {
    flash('error', 'Invalid employee selected for deletion.');
    header('Location: ../admin/employees.php?tab=employees');
    exit;
}

$employeeStmt = $pdo->prepare('SELECT full_name FROM employees WHERE id=? LIMIT 1');
$employeeStmt->execute([$employeeId]);
$employee = $employeeStmt->fetch();

if (!$employee) {
    flash('error', 'Employee not found.');
    header('Location: ../admin/employees.php?tab=employees');
    exit;
}

$deleteStmt = $pdo->prepare('DELETE FROM employees WHERE id=?');
$deleteStmt->execute([$employeeId]);

flash('success', 'Employee deleted: ' . $employee['full_name']);
header('Location: ../admin/employees.php?tab=employees');
?>
