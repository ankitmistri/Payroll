<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin','hr']);
ensure_employee_catalog_tables();

$designationName = trim((string)($_POST['designation_name'] ?? ''));
if ($designationName === '') {
    flash('error', 'Designation name is required.');
    header('Location: ../admin/employees.php?tab=designations');
    exit;
}

$stmt = $pdo->prepare('INSERT IGNORE INTO designations (designation_name) VALUES (?)');
$stmt->execute([$designationName]);

flash('success', 'Designation created.');
header('Location: ../admin/employees.php?tab=designations');
?>
