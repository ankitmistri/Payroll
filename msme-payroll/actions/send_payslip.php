<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT p.*, e.full_name, e.email, e.phone FROM payroll p JOIN employees e ON e.id=p.employee_id WHERE p.id=?');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { exit('Invalid payslip'); }
send_payslip_notification($row, 'Payslip sent', 'Payslip dispatch simulated via email/SMS log for ' . $row['full_name']);
flash('success', 'Payslip dispatch queued in notification log (email/SMS integration stub).');
header('Location: ../employee/dashboard.php');
?>
