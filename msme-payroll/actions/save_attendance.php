<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin','hr']);
$date = $_POST['attendance_date'] ?? date('Y-m-d');
$clientTodayDate = $_POST['client_today_date'] ?? date('Y-m-d');
$clientCurrentTime = $_POST['client_current_time'] ?? date('H:i');
$bulkStartDate = $_POST['bulk_start_date'] ?? $date;
$bulkEndDate = $_POST['bulk_end_date'] ?? $date;
$bulkWeekdays = array_values(array_unique(array_map('strval', $_POST['bulk_weekdays'] ?? ['0','1','2','3','4','5','6'])));
$selectedEmployeeIds = array_map('intval', $_POST['selected_employee_ids'] ?? []);
$statuses = $_POST['status'] ?? [];
if ($statuses === []) {
    flash('error', 'No attendance rows were submitted.');
    header('Location: ../admin/attendance.php?date=' . urlencode($date));
    exit;
}

$startDateTime = DateTime::createFromFormat('Y-m-d', $bulkStartDate) ?: DateTime::createFromFormat('Y-m-d', $date);
$endDateTime = DateTime::createFromFormat('Y-m-d', $bulkEndDate) ?: DateTime::createFromFormat('Y-m-d', $date);

if ($startDateTime > $endDateTime) {
    [$startDateTime, $endDateTime] = [$endDateTime, $startDateTime];
}

$attendanceDates = [];
$dateCursor = clone $startDateTime;
while ($dateCursor <= $endDateTime) {
    if (in_array($dateCursor->format('w'), $bulkWeekdays, true)) {
        $attendanceDates[] = $dateCursor->format('Y-m-d');
    }
    $dateCursor->modify('+1 day');
}

if ($attendanceDates === []) {
    flash('error', 'Select at least one day of the week for the chosen date range.');
    header('Location: ../admin/attendance.php?date=' . urlencode($date));
    exit;
}

$isMultiDayRange = count($attendanceDates) > 1 || $attendanceDates[0] !== $date;
$targetEmployeeIds = $isMultiDayRange && $selectedEmployeeIds !== []
    ? array_values(array_intersect(array_map('intval', array_keys($statuses)), $selectedEmployeeIds))
    : array_map('intval', array_keys($statuses));

if ($isMultiDayRange && $targetEmployeeIds === []) {
    flash('error', 'Select at least one employee before saving attendance for multiple days.');
    header('Location: ../admin/attendance.php?date=' . urlencode($date));
    exit;
}

$stmt = $pdo->prepare('INSERT INTO attendance (employee_id,attendance_date,status,in_time,out_time,overtime_hours,shift_id) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status=VALUES(status), in_time=VALUES(in_time), out_time=VALUES(out_time), overtime_hours=VALUES(overtime_hours), shift_id=VALUES(shift_id)');

foreach ($targetEmployeeIds as $employeeId) {
    $status = $statuses[$employeeId] ?? null;
    if ($status === null) {
        continue;
    }

    $inTime = $_POST['in_time'][$employeeId] ?: null;
    $outTime = $_POST['out_time'][$employeeId] ?: null;

    foreach ($attendanceDates as $attendanceDate) {
        if ($attendanceDate === $clientTodayDate) {
            if (($inTime !== null && $inTime > $clientCurrentTime) || ($outTime !== null && $outTime > $clientCurrentTime)) {
                flash('error', 'For today, future in/out punch times cannot be saved.');
                header('Location: ../admin/attendance.php?date=' . urlencode($date));
                exit;
            }
        }

        $stmt->execute([
            $employeeId,
            $attendanceDate,
            $status,
            $inTime,
            $outTime,
            $_POST['overtime_hours'][$employeeId] ?: 0,
            $_POST['shift_id'][$employeeId] ?: 1
        ]);
    }
}

$successMessage = count($attendanceDates) > 1
    ? 'Attendance saved for ' . count($targetEmployeeIds) . ' employee(s) across ' . count($attendanceDates) . ' day(s).'
    : 'Attendance saved.';
flash('success', $successMessage);
header('Location: ../admin/attendance.php?date=' . urlencode($date));
?>
