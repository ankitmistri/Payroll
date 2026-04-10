<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin','hr']);
ensure_employee_catalog_tables();
$sql = 'INSERT INTO employees (employee_code,full_name,email,phone,department_id,designation,joining_date,work_state,basic_salary,hra,conveyance,medical_allowance,special_allowance,other_allowance,monthly_bonus,role) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
$stmt = $pdo->prepare($sql);
$stmt->execute([
    $_POST['employee_code'], $_POST['full_name'], $_POST['email'], $_POST['phone'], $_POST['department_id'] ?: null, $_POST['designation'] ?: null,
    $_POST['joining_date'], $_POST['work_state'], $_POST['basic_salary'], $_POST['hra'], $_POST['conveyance'], $_POST['medical_allowance'],
    $_POST['special_allowance'], $_POST['other_allowance'], $_POST['monthly_bonus'], $_POST['role']
]);
$employeeId = $pdo->lastInsertId();
$user = $pdo->prepare('INSERT INTO users (employee_id,username,password_hash,role,name) VALUES (?,?,?,?,?)');
$user->execute([$employeeId, $_POST['employee_code'], password_hash($_POST['default_password'], PASSWORD_DEFAULT), $_POST['role'], $_POST['full_name']]);
flash('success', 'Employee and login account created.');
header('Location: ../admin/employees.php');
?>
