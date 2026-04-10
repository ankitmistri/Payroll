<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin','hr']);
if (!is_uploaded_file($_FILES['csv']['tmp_name'])) { flash('error','No file uploaded.'); header('Location: ../admin/biometric_import.php'); exit; }
$handle = fopen($_FILES['csv']['tmp_name'], 'r');
$header = fgetcsv($handle);
while (($data = fgetcsv($handle)) !== false) {
    $row = array_combine($header, $data);
    $empStmt = $pdo->prepare('SELECT id FROM employees WHERE employee_code=? LIMIT 1');
    $empStmt->execute([$row['employee_code']]);
    $empId = $empStmt->fetchColumn();
    if (!$empId) { continue; }
    $stmt = $pdo->prepare('INSERT INTO attendance (employee_id,attendance_date,status,in_time,out_time,overtime_hours,shift_id) VALUES (?,?,?,?,?,?,1) ON DUPLICATE KEY UPDATE status=VALUES(status), in_time=VALUES(in_time), out_time=VALUES(out_time), overtime_hours=VALUES(overtime_hours)');
    $stmt->execute([$empId,$row['attendance_date'],$row['status'],$row['in_time'],$row['out_time'],$row['overtime_hours'] ?? 0]);
}
fclose($handle);
flash('success','Biometric CSV imported successfully.');
header('Location: ../admin/biometric_import.php');
?>
