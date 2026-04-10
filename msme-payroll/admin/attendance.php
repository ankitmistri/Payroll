<?php
require_once __DIR__ . '/../includes/layout_top.php';
require_role(['admin','hr']);
$date = $_GET['date'] ?? date('Y-m-d');
$employees = $pdo->query("SELECT id, employee_code, full_name FROM employees WHERE status='Active' ORDER BY full_name")->fetchAll();
$stmt = $pdo->prepare('SELECT * FROM attendance WHERE attendance_date=?');
$stmt->execute([$date]);
$existing = [];
foreach ($stmt as $row) { $existing[$row['employee_id']] = $row; }
$attendanceStatuses = ['Present', 'Absent', 'Half Day', 'Leave'];
$monthStart = date('Y-m-01', strtotime($date));
$monthEnd = date('Y-m-t', strtotime($date));
$weekdays = [
    '1' => 'Mon',
    '2' => 'Tue',
    '3' => 'Wed',
    '4' => 'Thu',
    '5' => 'Fri',
    '6' => 'Sat',
    '0' => 'Sun',
];
?>
<div class="card module-header">
    <div class="section-head">
        <div>
            <p class="eyebrow">Attendance operations</p>
            <h2>Daily attendance</h2>
            <div class="kpi-note">Select employees, apply attendance values in bulk, then save the final sheet for <?= e(date('d M, Y', strtotime($date))) ?>.</div>
        </div>
        <form method="get" class="actions-row no-print">
            <input type="date" name="date" value="<?= e($date) ?>">
            <button type="submit">Load</button>
        </form>
    </div>
</div>
<div class="card" style="margin-top:18px;">
    <form action="../actions/save_attendance.php" method="post" id="attendance-form">
        <input type="hidden" name="attendance_date" value="<?= e($date) ?>">
        <input type="hidden" name="client_today_date" id="client-today-date" value="">
        <input type="hidden" name="client_current_time" id="client-current-time" value="">
        <input type="hidden" name="client_timezone" id="client-timezone" value="">
        <div class="attendance-bulk-panel">
            <div class="attendance-bulk-head">
                <div>
                    <h3>Bulk mark attendance</h3>
                    <p class="kpi-note">Choose employees with the checkboxes below. You can bulk-apply status, time, overtime, and shift values, then save them for one day or for a whole date range like the full month.</p>
                    <p class="kpi-note">You can save only `In` punch, only `Out` punch, or both. This helps when the day starts with an in-punch and the out-punch is added later.</p>
                </div>
                <div class="attendance-bulk-count"><span id="selected-count">0</span> selected</div>
            </div>
            <div class="attendance-range-panel">
                <div>
                    <label for="bulk-start-date">From Date</label>
                    <input type="date" id="bulk-start-date" name="bulk_start_date" value="<?= e($date) ?>">
                </div>
                <div>
                    <label for="bulk-end-date">To Date</label>
                    <input type="date" id="bulk-end-date" name="bulk_end_date" value="<?= e($date) ?>">
                </div>
                <div class="attendance-range-actions">
                    <label>&nbsp;</label>
                    <button type="button" class="btn btn-ghost btn-sm" id="use-current-month">Use Whole Month</button>
                </div>
            </div>
            <div class="attendance-weekday-row">
                <span class="attendance-weekday-label">Days To Apply</span>
                <?php foreach ($weekdays as $weekdayNumber => $weekdayLabel): ?>
                    <label class="attendance-day-chip">
                        <input type="checkbox" name="bulk_weekdays[]" value="<?= e($weekdayNumber) ?>" checked>
                        <span><?= e($weekdayLabel) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="attendance-bulk-grid">
                <div>
                    <label for="bulk-status">Bulk Status</label>
                    <select id="bulk-status">
                        <option value="">Do not change</option>
                        <?php foreach($attendanceStatuses as $st): ?>
                            <option value="<?= e($st) ?>"><?= e($st) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="bulk-in-time">Bulk In Time</label>
                    <input type="time" id="bulk-in-time">
                </div>
                <div>
                    <label for="bulk-out-time">Bulk Out Time</label>
                    <input type="time" id="bulk-out-time">
                </div>
                <div>
                    <label for="bulk-overtime-hours">Bulk OT Hours</label>
                    <input type="number" step="0.25" min="0" id="bulk-overtime-hours" placeholder="0">
                </div>
                <div>
                    <label for="bulk-shift-id">Bulk Shift</label>
                    <input type="number" min="1" id="bulk-shift-id" placeholder="1">
                </div>
            </div>
            <div class="attendance-bulk-actions">
                <label class="attendance-select-all">
                    <input type="checkbox" id="select-all-employees">
                    <span>Select all employees</span>
                </label>
                <button type="button" class="btn btn-ghost" id="apply-bulk-attendance">Apply To Selected</button>
                <button type="button" class="btn btn-ghost" id="clear-selection">Clear Selection</button>
            </div>
        </div>
        <div class="table-wrap" style="margin-top:14px;">
            <table class="attendance-admin-table">
                <tr><th class="checkbox-col">Pick</th><th>Employee</th><th>Status</th><th>In</th><th>Out</th><th>OT Hours</th><th>Shift</th></tr>
                <?php foreach($employees as $emp): $row=$existing[$emp['id']] ?? null; ?>
                <tr data-attendance-row>
                    <td class="checkbox-col"><input type="checkbox" class="attendance-checkbox" name="selected_employee_ids[]" value="<?= e((string)$emp['id']) ?>" data-employee-check></td>
                    <td><?= e($emp['employee_code']) ?> - <?= e($emp['full_name']) ?></td>
                    <td><select name="status[<?= $emp['id'] ?>]" data-field="status"><?php foreach($attendanceStatuses as $st): ?><option <?= (($row['status'] ?? 'Present')===$st)?'selected':'' ?>><?= e($st) ?></option><?php endforeach; ?></select></td>
                    <td><input type="time" name="in_time[<?= $emp['id'] ?>]" data-field="in_time" value="<?= e($row['in_time'] ?? '') ?>"></td>
                    <td><input type="time" name="out_time[<?= $emp['id'] ?>]" data-field="out_time" value="<?= e($row['out_time'] ?? '') ?>"></td>
                    <td><input type="number" step="0.25" min="0" name="overtime_hours[<?= $emp['id'] ?>]" data-field="overtime_hours" value="<?= e($row['overtime_hours'] ?? '0') ?>"></td>
                    <td><input type="number" min="1" name="shift_id[<?= $emp['id'] ?>]" data-field="shift_id" value="<?= e($row['shift_id'] ?? '1') ?>"></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <button type="submit" style="margin-top:14px;">Save Attendance</button>
    </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const attendanceDate = '<?= e($date) ?>';
    const rowChecks = Array.from(document.querySelectorAll('[data-employee-check]'));
    const selectAll = document.getElementById('select-all-employees');
    const selectedCount = document.getElementById('selected-count');
    const applyBulkButton = document.getElementById('apply-bulk-attendance');
    const clearSelectionButton = document.getElementById('clear-selection');
    const useCurrentMonthButton = document.getElementById('use-current-month');
    const bulkStatus = document.getElementById('bulk-status');
    const bulkInTime = document.getElementById('bulk-in-time');
    const bulkOutTime = document.getElementById('bulk-out-time');
    const bulkOtHours = document.getElementById('bulk-overtime-hours');
    const bulkShiftId = document.getElementById('bulk-shift-id');
    const bulkStartDate = document.getElementById('bulk-start-date');
    const bulkEndDate = document.getElementById('bulk-end-date');
    const attendanceForm = document.getElementById('attendance-form');
    const clientTodayDateField = document.getElementById('client-today-date');
    const clientCurrentTimeField = document.getElementById('client-current-time');
    const clientTimezoneField = document.getElementById('client-timezone');
    const timeFields = Array.from(document.querySelectorAll('[data-field="in_time"], [data-field="out_time"]'));

    function padTime(value) {
        return String(value).padStart(2, '0');
    }

    function getBrowserNow() {
        const now = new Date();
        return {
            todayDate: now.getFullYear() + '-' + padTime(now.getMonth() + 1) + '-' + padTime(now.getDate()),
            currentTime: padTime(now.getHours()) + ':' + padTime(now.getMinutes()),
            timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || ''
        };
    }

    function syncClientTimeContext() {
        const browserNow = getBrowserNow();
        clientTodayDateField.value = browserNow.todayDate;
        clientCurrentTimeField.value = browserNow.currentTime;
        clientTimezoneField.value = browserNow.timezone;

        timeFields.forEach(function (field) {
            if (attendanceDate === browserNow.todayDate) {
                field.max = browserNow.currentTime;
            } else {
                field.removeAttribute('max');
            }
        });
    }

    function hasFutureTimeValue(value) {
        syncClientTimeContext();
        return attendanceDate === clientTodayDateField.value && value && value > clientCurrentTimeField.value;
    }

    function syncSelectionState() {
        const selected = rowChecks.filter((checkbox) => checkbox.checked);
        selectedCount.textContent = String(selected.length);

        rowChecks.forEach(function (checkbox) {
            const row = checkbox.closest('[data-attendance-row]');
            if (row) {
                row.classList.toggle('is-selected', checkbox.checked);
            }
        });

        if (!selectAll) {
            return;
        }

        if (selected.length === 0) {
            selectAll.checked = false;
            selectAll.indeterminate = false;
        } else if (selected.length === rowChecks.length) {
            selectAll.checked = true;
            selectAll.indeterminate = false;
        } else {
            selectAll.checked = false;
            selectAll.indeterminate = true;
        }
    }

    rowChecks.forEach(function (checkbox) {
        checkbox.addEventListener('change', syncSelectionState);
    });

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            rowChecks.forEach(function (checkbox) {
                checkbox.checked = selectAll.checked;
            });
            syncSelectionState();
        });
    }

    if (clearSelectionButton) {
        clearSelectionButton.addEventListener('click', function () {
            rowChecks.forEach(function (checkbox) {
                checkbox.checked = false;
            });
            syncSelectionState();
        });
    }

    if (useCurrentMonthButton) {
        useCurrentMonthButton.addEventListener('click', function () {
            bulkStartDate.value = '<?= e($monthStart) ?>';
            bulkEndDate.value = '<?= e($monthEnd) ?>';
        });
    }

    if (applyBulkButton) {
        applyBulkButton.addEventListener('click', function () {
            const selectedRows = rowChecks
                .filter(function (checkbox) { return checkbox.checked; })
                .map(function (checkbox) { return checkbox.closest('[data-attendance-row]'); })
                .filter(Boolean);

            if (selectedRows.length === 0) {
                window.alert('Select at least one employee to apply bulk attendance.');
                return;
            }

            const hasBulkValues = Boolean(
                bulkStatus.value ||
                bulkInTime.value ||
                bulkOutTime.value ||
                bulkOtHours.value ||
                bulkShiftId.value
            );

            if (!hasBulkValues) {
                window.alert('Choose at least one bulk value before applying.');
                return;
            }

            if (hasFutureTimeValue(bulkInTime.value) || hasFutureTimeValue(bulkOutTime.value)) {
                window.alert('For today, future in/out punch times cannot be added.');
                return;
            }

            selectedRows.forEach(function (row) {
                const statusField = row.querySelector('[data-field="status"]');
                const inField = row.querySelector('[data-field="in_time"]');
                const outField = row.querySelector('[data-field="out_time"]');
                const otField = row.querySelector('[data-field="overtime_hours"]');
                const shiftField = row.querySelector('[data-field="shift_id"]');

                if (bulkStatus.value) {
                    statusField.value = bulkStatus.value;
                }
                if (bulkInTime.value) {
                    inField.value = bulkInTime.value;
                }
                if (bulkOutTime.value) {
                    outField.value = bulkOutTime.value;
                }
                if (bulkOtHours.value) {
                    otField.value = bulkOtHours.value;
                }
                if (bulkShiftId.value) {
                    shiftField.value = bulkShiftId.value;
                }

                if (bulkStatus.value === 'Absent' || bulkStatus.value === 'Leave') {
                    if (!bulkInTime.value) {
                        inField.value = '';
                    }
                    if (!bulkOutTime.value) {
                        outField.value = '';
                    }
                    if (!bulkOtHours.value) {
                        otField.value = '0';
                    }
                }
            });
        });
    }

    if (attendanceForm) {
        attendanceForm.addEventListener('submit', function (event) {
            syncClientTimeContext();
            const invalidTimeField = Array.from(document.querySelectorAll('[data-field="in_time"], [data-field="out_time"]'))
                .find(function (field) { return hasFutureTimeValue(field.value); });

            if (invalidTimeField) {
                event.preventDefault();
                window.alert('For today, future in/out punch times cannot be saved.');
                invalidTimeField.focus();
            }
        });
    }

    syncClientTimeContext();
    syncSelectionState();
});
</script>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
