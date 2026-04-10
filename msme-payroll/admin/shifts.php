<?php
require_once __DIR__ . '/../includes/layout_top.php';
require_role(['admin','hr']);
$pdo->exec("
    CREATE TABLE IF NOT EXISTS employee_shift_assignments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        day_of_week TINYINT NOT NULL,
        assignment_code VARCHAR(50) NOT NULL,
        shift_id INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_emp_day (employee_id, day_of_week),
        CONSTRAINT fk_shift_assign_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
        CONSTRAINT fk_shift_assign_shift FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE SET NULL
    )
");
$shifts = $pdo->query('SELECT * FROM shifts ORDER BY id')->fetchAll();
$activeTab = $_GET['tab'] ?? 'shifts';
$allowedTabs = ['shifts', 'assignment', 'weekoff', 'roster'];
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'shifts';
}
$days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$branches = $pdo->query("SELECT DISTINCT work_state FROM employees WHERE status='Active' AND work_state IS NOT NULL AND work_state <> '' ORDER BY work_state")->fetchAll(PDO::FETCH_COLUMN);
$selectedBranch = $_GET['branch'] ?? ($branches[0] ?? '');
$shiftMap = [];
foreach ($shifts as $shift) {
    $shiftMap[(int)$shift['id']] = $shift;
}

function assignment_label(?array $shift, string $assignmentCode): string {
    $map = [
        'open_shift' => 'Open Shift',
        'week_off' => 'Week Off',
        'week_off_1' => 'Week Off on 1st day of the month',
        'week_off_2' => 'Week Off on 2nd day of the month',
        'week_off_3' => 'Week Off on 3rd day of the month',
        'week_off_4' => 'Week Off on 4th day of the month',
        'week_off_5' => 'Week Off on 5th day of the month',
    ];
    if ($assignmentCode === 'shift' && $shift) {
        return $shift['shift_name'];
    }
    return $map[$assignmentCode] ?? 'Default Shift';
}

if ($activeTab === 'assignment' && isset($_GET['export']) && $selectedBranch !== '') {
    $exportStmt = $pdo->prepare("
        SELECT e.id, e.employee_code, e.full_name, e.designation, d.department_name
        FROM employees e
        LEFT JOIN departments d ON d.id = e.department_id
        WHERE e.status='Active' AND e.work_state=?
        ORDER BY e.full_name
    ");
    $exportStmt->execute([$selectedBranch]);
    $exportEmployees = $exportStmt->fetchAll();

    $assignmentStmt = $pdo->prepare("
        SELECT employee_id, day_of_week, assignment_code, shift_id
        FROM employee_shift_assignments esa
        JOIN employees e ON e.id = esa.employee_id
        WHERE e.work_state=?
    ");
    $assignmentStmt->execute([$selectedBranch]);
    $assignmentMap = [];
    foreach ($assignmentStmt as $row) {
        $assignmentMap[$row['employee_id']][$row['day_of_week']] = $row;
    }

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="shift-assignment-' . preg_replace('/[^a-z0-9]+/i', '-', strtolower($selectedBranch)) . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Code', 'Name', 'Department', 'Designation', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']);
    foreach ($exportEmployees as $employee) {
        $row = [$employee['employee_code'], $employee['full_name'], $employee['department_name'], $employee['designation']];
        for ($day = 0; $day < 7; $day++) {
            $assignment = $assignmentMap[$employee['id']][$day] ?? null;
            $shift = ($assignment && !empty($assignment['shift_id'])) ? ($shiftMap[(int)$assignment['shift_id']] ?? null) : null;
            $row[] = $assignment ? assignment_label($shift, $assignment['assignment_code']) : 'Default Shift';
        }
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}
?>
<div class="card module-header">
    <div class="section-head">
        <div>
            <p class="eyebrow">Shift planner</p>
            <h2>Shifts (<?= e((string)count($shifts)) ?>)</h2>
            <div class="kpi-note">Organize weekly working hours, keep default shift coverage clear, and maintain scheduling in one place.</div>
        </div>
        <div class="actions-row">
            <a class="btn" href="?tab=assignment">Assign Shift</a>
            <a class="btn" href="?tab=weekoff">Set Working Hours</a>
            <a class="btn" href="#create-shift-form">Create Shift</a>
        </div>
    </div>
    <div class="module-tabs">
        <a class="<?= $activeTab === 'shifts' ? 'active' : '' ?>" href="?tab=shifts">Shifts</a>
        <a class="<?= $activeTab === 'assignment' ? 'active' : '' ?>" href="?tab=assignment">Shift Assignment</a>
        <a class="<?= $activeTab === 'weekoff' ? 'active' : '' ?>" href="?tab=weekoff">Week Off</a>
        <a class="<?= $activeTab === 'roster' ? 'active' : '' ?>" href="?tab=roster">Roster</a>
    </div>
</div>

<?php if ($activeTab === 'shifts'): ?>
<div class="table-wrap" style="margin-top:18px;">
    <div class="shift-table-shell">
        <table class="shift-admin-table">
            <tr>
                <th><span class="sortable">Shift Name</span></th>
                <?php foreach ($days as $day): ?>
                <th><?= e($day) ?></th>
                <?php endforeach; ?>
            </tr>
            <?php foreach ($shifts as $index => $shift): ?>
            <tr>
                <td>
                    <?= e($shift['shift_name']) ?>
                    <?php if ($index === 0): ?>
                    <div><span class="soft-badge">Default</span></div>
                    <?php endif; ?>
                </td>
                <?php foreach ($days as $day): ?>
                <td>
                    <?php if (stripos($shift['shift_name'], 'open') !== false): ?>
                    N/A
                    <?php else: ?>
                    <?= e(date('h:i A', strtotime($shift['start_time']))) ?> - <?= e(date('h:i A', strtotime($shift['end_time']))) ?>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
    <div class="shift-footer-bar">
        <div class="kpi-note">Showing 1 to <?= e((string)count($shifts)) ?> of <?= e((string)count($shifts)) ?> Results</div>
        <div class="shift-pagination">
            <span class="page-chip">10 / Page</span>
            <span class="page-nav disabled">Previous</span>
            <span class="page-number active">1</span>
            <span class="page-nav disabled">Next</span>
        </div>
    </div>
</div>

<div class="card" id="create-shift-form" style="margin-top:18px;">
    <div class="section-head section-head-tight">
        <div>
            <h3>Create Shift</h3>
            <div class="kpi-note">Add a new shift template that can later be used in attendance and roster planning.</div>
        </div>
    </div>
    <form action="../actions/save_shift.php" method="post" class="form-grid">
        <div><label>Shift Name</label><input name="shift_name" required></div>
        <div><label>Start Time</label><input type="time" name="start_time" required></div>
        <div><label>End Time</label><input type="time" name="end_time" required></div>
        <div><label>Hours / Day</label><input type="number" step="0.25" name="hours_per_day" value="8"></div>
        <div style="grid-column:1/-1;"><button type="submit">Save Shift</button></div>
    </form>
</div>
<?php elseif ($activeTab === 'assignment'): ?>
<?php
    $employeeRows = [];
    $assignmentRows = [];
    if ($selectedBranch !== '') {
        $employeeStmt = $pdo->prepare("
            SELECT e.id, e.employee_code, e.full_name, e.designation, d.department_name
            FROM employees e
            LEFT JOIN departments d ON d.id = e.department_id
            WHERE e.status='Active' AND e.work_state=?
            ORDER BY e.full_name
        ");
        $employeeStmt->execute([$selectedBranch]);
        $employeeRows = $employeeStmt->fetchAll();

        $assignmentStmt = $pdo->prepare("
            SELECT employee_id, day_of_week, assignment_code, shift_id
            FROM employee_shift_assignments esa
            JOIN employees e ON e.id = esa.employee_id
            WHERE e.work_state=?
        ");
        $assignmentStmt->execute([$selectedBranch]);
        foreach ($assignmentStmt as $assignmentRow) {
            $assignmentRows[$assignmentRow['employee_id']][$assignmentRow['day_of_week']] = $assignmentRow;
        }
    }
    $optionMap = [
        'open_shift' => 'Open Shift',
        'week_off' => 'Week Off',
        'week_off_1' => 'Week Off on 1st day of the month',
        'week_off_2' => 'Week Off on 2nd day of the month',
        'week_off_3' => 'Week Off on 3rd day of the month',
        'week_off_4' => 'Week Off on 4th day of the month',
        'week_off_5' => 'Week Off on 5th day of the month',
    ];
?>
<div class="card" style="margin-top:18px;">
    <div class="section-head section-head-tight">
        <div>
            <h3>Shift Assignment Spreadsheet</h3>
        </div>
    </div>
    <form method="get" class="spreadsheet-toolbar">
        <input type="hidden" name="tab" value="assignment">
        <div class="toolbar-field">
            <label>Choose Branch</label>
            <select name="branch">
                <?php foreach ($branches as $branch): ?>
                <option value="<?= e($branch) ?>" <?= $selectedBranch === $branch ? 'selected' : '' ?>><?= e($branch) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn">Search</button>
        <div class="toolbar-actions">
            <button type="submit" form="shift-assignment-form" class="btn btn-ghost">Save</button>
            <a class="btn btn-ghost" href="?tab=assignment&branch=<?= e(urlencode($selectedBranch)) ?>&export=1">Export To Excel</a>
            <button type="button" class="btn btn-ghost fullscreen-toggle" data-fullscreen-target="assignment-sheet">Enter Fullscreen</button>
        </div>
    </form>
</div>

<form id="shift-assignment-form" action="../actions/save_shift_assignments.php" method="post">
    <input type="hidden" name="branch" value="<?= e($selectedBranch) ?>">
    <div class="table-wrap" style="margin-top:18px;" id="assignment-sheet">
        <div class="shift-table-shell">
            <table class="shift-admin-table assignment-grid">
                <tr>
                    <th><span class="sortable">Code</span></th>
                    <th><span class="sortable">Name</span></th>
                    <th><span class="sortable">Department</span></th>
                    <th><span class="sortable">Designation</span></th>
                    <?php foreach ($days as $day): ?>
                    <th><?= e($day) ?></th>
                    <?php endforeach; ?>
                </tr>
                <?php foreach ($employeeRows as $employee): ?>
                <tr>
                    <td><?= e($employee['employee_code']) ?></td>
                    <td><?= e($employee['full_name']) ?></td>
                    <td><?= e($employee['department_name'] ?: 'Unassigned') ?></td>
                    <td><?= e($employee['designation'] ?: 'Unassigned') ?></td>
                    <?php for ($day = 0; $day < 7; $day++): ?>
                        <?php
                        $savedAssignment = $assignmentRows[$employee['id']][$day] ?? null;
                        $selectedValue = 'shift:1';
                        if ($savedAssignment) {
                            $selectedValue = $savedAssignment['assignment_code'] === 'shift'
                                ? 'shift:' . (int)$savedAssignment['shift_id']
                                : $savedAssignment['assignment_code'];
                        }
                        ?>
                    <td>
                        <select name="assignments[<?= e((string)$employee['id']) ?>][<?= e((string)$day) ?>]" class="shift-cell-select">
                            <?php foreach ($shifts as $shift): ?>
                            <option value="shift:<?= e((string)$shift['id']) ?>" <?= $selectedValue === 'shift:' . (int)$shift['id'] ? 'selected' : '' ?>><?= e($shift['shift_name']) ?></option>
                            <?php endforeach; ?>
                            <?php foreach ($optionMap as $value => $label): ?>
                            <option value="<?= e($value) ?>" <?= $selectedValue === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <?php endfor; ?>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>
</form>
<?php elseif ($activeTab === 'weekoff'): ?>
<?php
    $weekOffSummary = ['week_off' => 0, 'week_off_1' => 0, 'week_off_2' => 0, 'week_off_3' => 0, 'week_off_4' => 0, 'week_off_5' => 0];
    $summaryStmt = $pdo->query("SELECT assignment_code, COUNT(*) AS total FROM employee_shift_assignments WHERE assignment_code LIKE 'week_off%' GROUP BY assignment_code");
    foreach ($summaryStmt as $summaryRow) {
        $weekOffSummary[$summaryRow['assignment_code']] = (int)$summaryRow['total'];
    }
?>
<div class="grid grid-3" style="margin-top:18px;">
    <div class="card list-card"><p class="eyebrow">Week Off</p><h3>Standard Week Off</h3><div class="stat" style="font-size:1.8rem;"><?= e((string)$weekOffSummary['week_off']) ?></div><div class="kpi-note">Employees with a normal recurring week off in the spreadsheet.</div></div>
    <div class="card list-card"><p class="eyebrow">Monthly Pattern</p><h3>1st / 2nd / 3rd</h3><div class="stat" style="font-size:1.8rem;"><?= e((string)($weekOffSummary['week_off_1'] + $weekOffSummary['week_off_2'] + $weekOffSummary['week_off_3'])) ?></div><div class="kpi-note">Employees assigned to first, second or third monthly week-off rules.</div></div>
    <div class="card list-card"><p class="eyebrow">Monthly Pattern</p><h3>4th / 5th</h3><div class="stat" style="font-size:1.8rem;"><?= e((string)($weekOffSummary['week_off_4'] + $weekOffSummary['week_off_5'])) ?></div><div class="kpi-note">Employees assigned to fourth or fifth monthly week-off rules.</div></div>
</div>
<div class="card" style="margin-top:18px;">
    <h3>Week Off Works From Shift Assignment</h3>
    <div class="kpi-note">Open the <a href="?tab=assignment&branch=<?= e(urlencode($selectedBranch)) ?>">Shift Assignment Spreadsheet</a> and choose `Week Off`, `Open Shift`, or one of the monthly week-off rules in any day column. Saving there updates this summary and your roster setup.</div>
</div>
<?php else: ?>
<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <h3>Roster Planning</h3>
        <div class="kpi-note">Build daily assignments using the shift templates created here, then apply them through attendance operations.</div>
        <div class="feature-list" style="margin-top:14px;">
            <div class="feature-row"><strong>Template-led planning</strong><div class="kpi-note">Start with shift templates, then align employees in attendance.</div></div>
            <div class="feature-row"><strong>Biometric-friendly</strong><div class="kpi-note">Import attendance punches later without losing the intended shift structure.</div></div>
        </div>
    </div>
    <div class="card">
        <h3>Shift Summary</h3>
        <table>
            <tr><th>Shift</th><th>Hours / Day</th></tr>
            <?php foreach($shifts as $s): ?><tr><td><?= e($s['shift_name']) ?></td><td><?= e($s['hours_per_day']) ?></td></tr><?php endforeach; ?>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
