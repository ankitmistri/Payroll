<?php
require_once __DIR__ . '/../includes/layout_top.php';
require_role(['admin','hr']);

ensure_leave_support_tables();

$activeTab = $_GET['tab'] ?? 'requests';
$allowedTabs = ['requests', 'calendar', 'balances'];
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'requests';
}

$year = (int)($_GET['year'] ?? date('Y'));
$holidays = $pdo->query('SELECT * FROM holidays ORDER BY holiday_date')->fetchAll();
$leaveRequests = $pdo->query("
    SELECT l.*, e.employee_code, e.full_name, d.department_name
    FROM leaves l
    JOIN employees e ON e.id = l.employee_id
    LEFT JOIN departments d ON d.id = e.department_id
    ORDER BY FIELD(l.status,'Pending','Approved','Rejected'), l.from_date DESC, l.id DESC
")->fetchAll();

$employeeBalances = [];
$employees = $pdo->query("SELECT id, employee_code, full_name FROM employees WHERE status='Active' ORDER BY full_name")->fetchAll();
foreach ($employees as $employee) {
    $employeeBalances[] = [
        'employee' => $employee,
        'balances' => get_employee_leave_balances((int)$employee['id'], $year),
    ];
}
?>
<div class="card module-header">
    <div class="section-head">
        <div>
            <p class="eyebrow">Leave administration</p>
            <h2>Leaves & Holidays</h2>
            <div class="kpi-note">Review requests, maintain the company leave calendar, and check employee leave balances.</div>
        </div>
        <div class="actions-row">
            <a class="btn" href="?tab=requests">Pending Requests</a>
            <a class="btn btn-ghost" href="?tab=calendar">Holiday Calendar</a>
            <a class="btn btn-ghost" href="?tab=balances&year=<?= e((string)$year) ?>">Leave Balances</a>
        </div>
    </div>
    <div class="module-tabs">
        <a class="<?= $activeTab === 'requests' ? 'active' : '' ?>" href="?tab=requests">Leave Requests</a>
        <a class="<?= $activeTab === 'calendar' ? 'active' : '' ?>" href="?tab=calendar">Holiday Calendar</a>
        <a class="<?= $activeTab === 'balances' ? 'active' : '' ?>" href="?tab=balances&year=<?= e((string)$year) ?>">Leave Balances</a>
    </div>
</div>

<?php if ($activeTab === 'requests'): ?>
<div class="table-wrap" style="margin-top:18px;">
    <h3>Employee Leave Requests</h3>
    <table>
        <tr><th>Employee</th><th>Department</th><th>Leave Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th><th>Action</th></tr>
        <?php foreach($leaveRequests as $row): ?>
        <tr>
            <td><?= e($row['employee_code']) ?> - <?= e($row['full_name']) ?></td>
            <td><?= e($row['department_name'] ?: 'Unassigned') ?></td>
            <td><?= e($row['leave_type']) ?></td>
            <td><?= e($row['from_date']) ?></td>
            <td><?= e($row['to_date']) ?></td>
            <td><?= e($row['total_days']) ?></td>
            <td><span class="status-pill <?= strtolower($row['status']) === 'approved' ? 'checked-in' : (strtolower($row['status']) === 'rejected' ? 'rejected' : 'pending') ?>"><?= e($row['status']) ?></span></td>
            <td>
                <div class="actions-row">
                    <form action="../actions/update_leave_status.php" method="post">
                        <input type="hidden" name="leave_id" value="<?= e((string)$row['id']) ?>">
                        <input type="hidden" name="status" value="Approved">
                        <button type="submit" class="btn btn-sm">Approve</button>
                    </form>
                    <form action="../actions/update_leave_status.php" method="post">
                        <input type="hidden" name="leave_id" value="<?= e((string)$row['id']) ?>">
                        <input type="hidden" name="status" value="Rejected">
                        <button type="submit" class="btn btn-ghost btn-sm">Reject</button>
                    </form>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php elseif ($activeTab === 'calendar'): ?>
<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <h2>Holiday calendar</h2>
        <form action="../actions/save_holiday.php" method="post" class="grid">
            <div><label>Holiday Name</label><input name="holiday_name" required></div>
            <div><label>Date</label><input type="date" name="holiday_date" required></div>
            <div><label>Type</label><select name="holiday_type"><option>National</option><option>Festival</option><option>Company</option></select></div>
            <button type="submit">Add Holiday</button>
        </form>
    </div>
    <div class="table-wrap">
        <h3>Upcoming holidays</h3>
        <table><tr><th>Date</th><th>Name</th><th>Type</th></tr><?php foreach($holidays as $h): ?><tr><td><?= e($h['holiday_date']) ?></td><td><?= e($h['holiday_name']) ?></td><td><?= e($h['holiday_type']) ?></td></tr><?php endforeach; ?></table>
    </div>
</div>
<?php else: ?>
<div class="section-head" style="margin-top:18px;">
    <div><h3>Employee Leave Balances</h3></div>
    <div class="actions-row">
        <a class="btn btn-ghost" href="?tab=balances&year=<?= e((string)($year - 1)) ?>"><?= e((string)($year - 1)) ?></a>
        <span class="page-chip"><?= e((string)$year) ?></span>
        <a class="btn btn-ghost" href="?tab=balances&year=<?= e((string)($year + 1)) ?>"><?= e((string)($year + 1)) ?></a>
    </div>
</div>
<div class="table-wrap">
    <table>
        <tr><th>Employee</th><th>Leave Type</th><th>Granted</th><th>Consumed</th><th>Balance</th></tr>
        <?php foreach ($employeeBalances as $row): ?>
            <?php foreach ($row['balances'] as $balance): ?>
            <tr>
                <td><?= e($row['employee']['employee_code']) ?> - <?= e($row['employee']['full_name']) ?></td>
                <td><?= e($balance['leave_name']) ?></td>
                <td><?= e((string)$balance['granted_days']) ?></td>
                <td><?= e((string)$balance['consumed_days']) ?></td>
                <td><?= e((string)$balance['balance_days']) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
