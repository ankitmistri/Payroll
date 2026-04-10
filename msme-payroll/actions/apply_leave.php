<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();
ensure_leave_support_tables();

$employeeId = (int)($_POST['employee_id'] ?? 0);
$fromDate = trim($_POST['from_date'] ?? '');
$toDate = trim($_POST['to_date'] ?? '');
$leaveType = trim($_POST['leave_type'] ?? '');
$reason = trim($_POST['reason'] ?? '');

if ($employeeId <= 0 || $fromDate === '' || $toDate === '' || $leaveType === '') {
    flash('error', 'Please complete all required leave details.');
    header('Location: ../employee/leaves.php?tab=apply');
    exit;
}

if (($_SESSION['user']['role'] === 'employee') && (int)($_SESSION['user']['employee_id'] ?? 0) !== $employeeId) {
    http_response_code(403);
    exit('Access denied');
}

$typeMap = get_leave_type_map();
if (!isset($typeMap[$leaveType])) {
    flash('error', 'Invalid leave type selected.');
    header('Location: ../employee/leaves.php?tab=apply');
    exit;
}

$from = new DateTime($fromDate);
$to = new DateTime($toDate);
if ($from > $to) {
    flash('error', 'To date must be after or equal to from date.');
    header('Location: ../employee/leaves.php?tab=apply');
    exit;
}

$days = $from->diff($to)->days + 1;
$stmt = $pdo->prepare('INSERT INTO leaves (employee_id,leave_type,from_date,to_date,total_days,reason,status) VALUES (?,?,?,?,?,? ,"Pending")');
$stmt->execute([$employeeId, $typeMap[$leaveType]['leave_name'], $fromDate, $toDate, $days, $reason]);
flash('success','Leave submitted.');
header('Location: ../employee/leaves.php?tab=pending');
exit;
?>
