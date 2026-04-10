<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin','hr']);

$departmentName = trim((string)($_POST['department_name'] ?? ''));
if ($departmentName === '') {
    flash('error', 'Department name is required.');
    header('Location: ../admin/employees.php?tab=departments');
    exit;
}

$stmt = $pdo->prepare('INSERT INTO departments (department_name) VALUES (?)');
$stmt->execute([$departmentName]);

flash('success', 'Department created.');
header('Location: ../admin/employees.php?tab=departments');
?>
