<?php
require_once __DIR__ . '/../includes/layout_top.php';
require_role(['admin','hr','accounts']);

function dashboard_icon(string $name): string {
    $icons = [
        'employees' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16.5 11a3.5 3.5 0 1 0-3.5-3.5 3.5 3.5 0 0 0 3.5 3.5ZM7.5 12a2.5 2.5 0 1 0-2.5-2.5A2.5 2.5 0 0 0 7.5 12Zm0 1.5C5 13.5 3 15 3 17v1h9v-1c0-2-2-3.5-4.5-3.5Zm9 0c-2.66 0-4.5 1.57-4.5 3.5v1H21v-1c0-1.93-1.84-3.5-4.5-3.5Z"/></svg>',
        'working' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11a3 3 0 1 0-3-3 3 3 0 0 0 3 3Zm6 2v-1a3 3 0 1 0-3 3h1"/><path d="M4 19c0-2.21 2.24-4 5-4s5 1.79 5 4"/><path d="M19 13v6m3-3h-6"/></svg>',
        'break' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
        'timeoff' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18c4.5-4.5 7.5-7 12-7-1 5-3.5 8-8 10"/><path d="M6 18c-.5-3 1.5-6 5-7"/><path d="M8 13 5 9m9 2 1-5"/></svg>',
        'biometric' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a5 5 0 0 0-5 5v2m10-2a5 5 0 0 0-10 0"/><path d="M7 12v1m3-4v7m4-6v8m3-6v2M6 18a6 6 0 0 0 12 0"/></svg>',
        'calendar' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>',
        'empty' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h16v9a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2Z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/><path d="M12 12v3"/></svg>',
    ];
    return $icons[$name] ?? '';
}

$selectedDate = $_GET['date'] ?? date('Y-m-d');
$selectedDateObj = DateTime::createFromFormat('Y-m-d', $selectedDate);
if (!$selectedDateObj || $selectedDateObj->format('Y-m-d') !== $selectedDate) {
    $selectedDate = date('Y-m-d');
    $selectedDateObj = DateTime::createFromFormat('Y-m-d', $selectedDate);
}
$selectedView = $_GET['view'] ?? 'all';
$allowedViews = ['all', 'checked-in', 'not-in-yet', 'time-off'];
if (!in_array($selectedView, $allowedViews, true)) {
    $selectedView = 'all';
}

$employeesStmt = $pdo->prepare("
    SELECT
        e.id,
        e.employee_code,
        e.full_name,
        e.designation,
        d.department_name,
        s.shift_name,
        a.status AS attendance_status,
        a.in_time,
        a.out_time,
        a.shift_id,
        EXISTS(
            SELECT 1
            FROM leaves l
            WHERE l.employee_id = e.id
              AND l.status = 'Approved'
              AND ? BETWEEN l.from_date AND l.to_date
        ) AS is_on_leave
    FROM employees e
    LEFT JOIN departments d ON d.id = e.department_id
    LEFT JOIN attendance a ON a.employee_id = e.id AND a.attendance_date = ?
    LEFT JOIN shifts s ON s.id = COALESCE(a.shift_id, 1)
    WHERE e.status = 'Active'
    ORDER BY e.full_name
");
$employeesStmt->execute([$selectedDate, $selectedDate]);
$employeeRows = $employeesStmt->fetchAll();

$attendanceGroups = [
    'all' => [],
    'checked-in' => [],
    'not-in-yet' => [],
    'time-off' => [],
];

foreach ($employeeRows as $row) {
    $isTimeOff = (int)$row['is_on_leave'] === 1 || ($row['attendance_status'] === 'Leave');
    $isCheckedIn = in_array($row['attendance_status'], ['Present', 'Half Day'], true);
    $statusKey = $isTimeOff ? 'time-off' : ($isCheckedIn ? 'checked-in' : 'not-in-yet');
    $row['dashboard_status'] = $statusKey;
    $attendanceGroups['all'][] = $row;
    $attendanceGroups[$statusKey][] = $row;
}

$employeeCount = count($attendanceGroups['all']);
$presentToday = count($attendanceGroups['checked-in']);
$approvedTimeOff = count($attendanceGroups['time-off']);
$notCheckedIn = count($attendanceGroups['not-in-yet']);
$onBreak = 0;
$pendingLeavesStmt = $pdo->query("SELECT COUNT(*) FROM leaves WHERE status='Pending'");
$pendingLeaves = (int)$pendingLeavesStmt->fetchColumn();
$thisMonth = $selectedDateObj->format('m');
$thisYear = $selectedDateObj->format('Y');
$processed = (int)$pdo->query("SELECT COUNT(*) FROM payroll WHERE payroll_month='$thisMonth' AND payroll_year='$thisYear'")->fetchColumn();
$salaryOut = (float)$pdo->query("SELECT COALESCE(SUM(net_salary),0) FROM payroll WHERE payroll_month='$thisMonth' AND payroll_year='$thisYear'")->fetchColumn();
ensure_payroll_support_columns();
$latestPayroll = $pdo->query("SELECT p.*, e.employee_code, e.full_name FROM payroll p JOIN employees e ON e.id=p.employee_id ORDER BY p.id DESC LIMIT 6")->fetchAll();
$visibleRows = $attendanceGroups[$selectedView];

$summaryCards = [
    ['view' => 'all', 'label' => 'Total Employees', 'count' => $employeeCount, 'icon' => 'employees', 'tone' => 'blue'],
    ['view' => 'checked-in', 'label' => 'Currently Working', 'count' => $presentToday, 'icon' => 'working', 'tone' => 'green'],
    ['view' => 'break', 'label' => 'On Break', 'count' => $onBreak, 'icon' => 'break', 'tone' => 'orange', 'disabled' => true],
    ['view' => 'time-off', 'label' => 'Time Off', 'count' => $approvedTimeOff, 'icon' => 'timeoff', 'tone' => 'purple'],
];

$attendanceViews = [
    ['key' => 'all', 'label' => 'All', 'count' => $employeeCount],
    ['key' => 'checked-in', 'label' => 'Checked In', 'count' => $presentToday],
    ['key' => 'not-in-yet', 'label' => 'Not In Yet', 'count' => $notCheckedIn],
    ['key' => 'time-off', 'label' => 'Time Off', 'count' => $approvedTimeOff],
];
?>
<section class="dashboard-intro card">
    <div class="dashboard-intro-copy">
        <p class="eyebrow">Operations overview</p>
        <h2>Workforce dashboard</h2>
        <p class="kpi-note">Track attendance, payroll movement, pending approvals, and the latest payout activity from one organized workspace.</p>
    </div>
    <div class="dashboard-intro-meta">
        <div class="dashboard-meta-card">
            <span>Selected date</span>
            <strong><?= e(date('d M, Y', strtotime($selectedDate))) ?></strong>
        </div>
        <div class="dashboard-meta-card">
            <span>Payroll month</span>
            <strong><?= e(month_name($thisMonth)) ?> <?= e($thisYear) ?></strong>
        </div>
    </div>
</section>

<div class="dashboard-kpis">
    <?php foreach ($summaryCards as $card): ?>
        <?php $isLink = empty($card['disabled']); ?>
        <<?= $isLink ? 'a' : 'div' ?>
            class="summary-card icon-<?= e($card['tone']) ?> <?= ($selectedView === $card['view']) ? 'active' : '' ?> <?= !$isLink ? 'is-disabled' : '' ?>"
            <?php if ($isLink): ?>href="?date=<?= e($selectedDate) ?>&view=<?= e($card['view']) ?>"<?php endif; ?>
        >
            <div class="summary-icon"><?= dashboard_icon($card['icon']) ?></div>
            <div>
                <div class="summary-label"><?= e($card['label']) ?></div>
                <div class="summary-value"><?= e($card['count']) ?></div>
            </div>
        </<?= $isLink ? 'a' : 'div' ?>>
    <?php endforeach; ?>
</div>

<section class="attendance-shell">
    <div class="attendance-header">
        <div>
            <p class="eyebrow">Attendance desk</p>
            <h3>Quick Attendance Summary</h3>
            <div class="kpi-note">Switch dates, filter active employees, and jump into attendance updates when needed.</div>
        </div>
        <div class="attendance-toolbar">
            <form method="get" class="date-control">
                <input type="hidden" name="view" value="<?= e($selectedView) ?>">
                <label class="date-picker">
                    <span class="date-icon"><?= dashboard_icon('calendar') ?></span>
                    <input type="date" name="date" value="<?= e($selectedDate) ?>" onchange="this.form.submit()">
                </label>
            </form>
            <div class="toolbar-actions">
                <a class="btn btn-ghost btn-sm" href="attendance.php?date=<?= e($selectedDate) ?>">Update Attendance</a>
                <a class="btn btn-ghost btn-sm" href="biometric_import.php">Import Biometric</a>
            </div>
        </div>
    </div>
    <div class="attendance-tabs">
        <?php foreach ($attendanceViews as $view): ?>
        <a class="<?= $selectedView === $view['key'] ? 'active' : '' ?>" href="?date=<?= e($selectedDate) ?>&view=<?= e($view['key']) ?>">
            <?= e($view['label']) ?>
            <span><?= e($view['count']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
    <div class="attendance-stats">
        <a class="attendance-mini primary <?= $selectedView === 'checked-in' ? 'active' : '' ?>" href="?date=<?= e($selectedDate) ?>&view=checked-in">
            <div class="dot"></div>
            <strong><?= e($presentToday) ?></strong>
            <span>Checked In</span>
        </a>
        <a class="attendance-mini <?= $selectedView === 'not-in-yet' ? 'active' : '' ?>" href="?date=<?= e($selectedDate) ?>&view=not-in-yet">
            <div class="dot red"></div>
            <strong><?= e($notCheckedIn) ?></strong>
            <span>Not in Yet</span>
        </a>
        <a class="attendance-mini <?= $selectedView === 'time-off' ? 'active' : '' ?>" href="?date=<?= e($selectedDate) ?>&view=time-off">
            <div class="dot purple"></div>
            <strong><?= e($approvedTimeOff) ?></strong>
            <span>Time Off</span>
        </a>
    </div>
    <div class="attendance-results">
        <?php if ($visibleRows): ?>
        <div class="table-wrap table-wrap-tight">
            <table>
                <tr><th>Employee</th><th>Department</th><th>Shift</th><th>Status</th><th>In Time</th><th>Out Time</th><th>Action</th></tr>
                <?php foreach ($visibleRows as $row): ?>
                <tr>
                    <td><?= e($row['employee_code']) ?> - <?= e($row['full_name']) ?><div class="small"><?= e($row['designation'] ?: 'Team Member') ?></div></td>
                    <td><?= e($row['department_name'] ?: 'Unassigned') ?></td>
                    <td><?= e($row['shift_name'] ?: 'General') ?></td>
                    <td><span class="status-pill <?= e($row['dashboard_status']) ?>"><?= e(ucwords(str_replace('-', ' ', $row['dashboard_status']))) ?></span></td>
                    <td><?= e($row['in_time'] ? date('h:i A', strtotime($row['in_time'])) : '--') ?></td>
                    <td><?= e($row['out_time'] ? date('h:i A', strtotime($row['out_time'])) : '--') ?></td>
                    <td><a class="btn btn-ghost btn-sm" href="attendance.php?date=<?= e($selectedDate) ?>">Update</a></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
        <?php else: ?>
        <div class="attendance-empty">
            <div class="empty-icon"><?= dashboard_icon('empty') ?></div>
            <p>No employees found for this filter on <?= e(date('d M, Y', strtotime($selectedDate))) ?>.</p>
        </div>
        <?php endif; ?>
    </div>
</section>

<div class="dashboard-lower-grid">
    <div class="card dashboard-actions-card">
        <div class="section-head section-head-tight">
            <div>
                <h3>Quick actions</h3>
                <div class="kpi-note">Go straight to common payroll and attendance workflows.</div>
            </div>
        </div>
        <div class="dashboard-action-grid">
            <a class="dashboard-action-tile" href="employees.php">
                <strong>Employees</strong>
                <span>Manage employee records and org data.</span>
            </a>
            <a class="dashboard-action-tile" href="attendance.php?date=<?= e($selectedDate) ?>">
                <strong>Attendance</strong>
                <span>Review and update the day-wise attendance sheet.</span>
            </a>
            <a class="dashboard-action-tile" href="biometric_import.php">
                <strong>Biometric Import</strong>
                <span>Upload punch files and sync attendance quickly.</span>
            </a>
            <a class="dashboard-action-tile" href="payroll.php">
                <strong>Run Payroll</strong>
                <span>Generate salary records for the active month.</span>
            </a>
            <a class="dashboard-action-tile" href="reports.php">
                <strong>Reports</strong>
                <span>Open exports, payroll reports, and payout views.</span>
            </a>
        </div>
    </div>

    <div class="dashboard-side-stack">
        <div class="card">
        <div class="section-head section-head-tight">
            <div>
                <h3>Payroll snapshot</h3>
                <div class="kpi-note">A compact view of current month payroll movement.</div>
            </div>
        </div>
        <div class="feature-list">
            <div class="feature-row">
                <strong>Processed this month</strong>
                <div class="kpi-note"><?= e($processed) ?> payroll records</div>
            </div>
            <div class="feature-row">
                <strong>Total payout</strong>
                <div class="kpi-note"><?= money($salaryOut) ?></div>
            </div>
            <div class="feature-row">
                <strong>Pending leaves</strong>
                <div class="kpi-note"><?= e($pendingLeaves) ?> approvals waiting</div>
            </div>
        </div>
    </div>
        <div class="card">
            <div class="section-head section-head-tight">
                <div>
                    <h3>Payroll month status</h3>
                    <div class="kpi-note">Stay aligned on payout health for <?= e(month_name($thisMonth)) ?> <?= e($thisYear) ?>.</div>
                </div>
            </div>
            <div class="feature-list">
                <div class="feature-row">
                    <strong>Employees covered</strong>
                    <div class="kpi-note"><?= e($processed) ?> processed of <?= e($employeeCount) ?> active employees</div>
                </div>
                <div class="feature-row">
                    <strong>Attendance base</strong>
                    <div class="kpi-note"><?= e($presentToday) ?> checked in, <?= e($approvedTimeOff) ?> on approved time off today</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="table-wrap dashboard-payroll-table" style="margin-top:18px;">
    <div class="section-head">
        <div>
            <p class="eyebrow">Recent activity</p>
            <h3>Latest payroll records</h3>
        </div>
        <a class="btn btn-ghost btn-sm" href="reports.php">Open Reports</a>
    </div>
    <table>
        <tr><th>Employee</th><th>Month</th><th>Gross</th><th>Earned Wages</th><th>Deductions</th><th>Net</th><th>Action</th></tr>
        <?php foreach ($latestPayroll as $row): ?>
        <tr>
            <td><?= e($row['employee_code']) ?> - <?= e($row['full_name']) ?></td>
            <td><?= e(month_name($row['payroll_month'])) ?> <?= e($row['payroll_year']) ?></td>
            <td><?= money($row['gross_salary']) ?></td>
            <td><?= money($row['earned_wages']) ?></td>
            <td><?= money($row['total_deduction']) ?></td>
            <td><?= money($row['net_salary']) ?></td>
            <td><a class="btn btn-ghost btn-sm" href="../employee/payslip.php?id=<?= e($row['id']) ?>">View Payslip</a></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
