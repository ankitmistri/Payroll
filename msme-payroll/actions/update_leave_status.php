<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin', 'hr']);

$leaveId = (int)($_POST['leave_id'] ?? 0);
$status = trim($_POST['status'] ?? '');
$allowed = ['Approved', 'Rejected', 'Pending'];

if ($leaveId <= 0 || !in_array($status, $allowed, true)) {
    flash('error', 'Invalid leave action.');
    header('Location: ../admin/holidays.php?tab=requests');
    exit;
}

$stmt = $pdo->prepare('UPDATE leaves SET status=? WHERE id=?');
$stmt->execute([$status, $leaveId]);

flash('success', 'Leave request updated.');
header('Location: ../admin/holidays.php?tab=requests');
exit;
?>
