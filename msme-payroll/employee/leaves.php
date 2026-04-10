<?php
require_once __DIR__ . '/../includes/layout_top.php';
require_login();

$employeeId = (int)($_SESSION['user']['employee_id'] ?? 0);
if (!$employeeId) {
    echo '<div class="card"><h2>Leave self-service unavailable for this account.</h2></div>';
    require __DIR__ . '/../includes/layout_bottom.php';
    exit;
}

ensure_leave_support_tables();

$activeTab = $_GET['tab'] ?? 'apply';
$allowedTabs = ['apply', 'pending', 'history', 'balances', 'calendar'];
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'apply';
}

$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('n'));
$month = max(1, min(12, $month));

$employeeStmt = $pdo->prepare('SELECT * FROM employees WHERE id=?');
$employeeStmt->execute([$employeeId]);
$employee = $employeeStmt->fetch();

$leaveTypes = get_leave_types();
$balances = get_employee_leave_balances($employeeId, $year);

$leaveStmt = $pdo->prepare('SELECT * FROM leaves WHERE employee_id=? ORDER BY from_date DESC, id DESC');
$leaveStmt->execute([$employeeId]);
$leaveRows = $leaveStmt->fetchAll();

$pendingRows = array_values(array_filter($leaveRows, fn($row) => $row['status'] === 'Pending'));
$historyRows = array_values(array_filter($leaveRows, fn($row) => $row['status'] !== 'Pending'));

$monthStart = new DateTime(sprintf('%04d-%02d-01', $year, $month));
$calendarStart = clone $monthStart;
$calendarStart->modify('Sunday this week');
$calendarEnd = clone $calendarStart;
$calendarEnd->modify('+41 days');

$calendarMap = [];
foreach ($leaveRows as $row) {
    $from = new DateTime($row['from_date']);
    $to = new DateTime($row['to_date']);
    while ($from <= $to) {
        $calendarMap[$from->format('Y-m-d')][] = $row;
        $from->modify('+1 day');
    }
}
?>
<div class="card module-header">
    <div class="section-head">
        <div>
            <p class="eyebrow">Leave desk</p>
            <h2>Leave <?= e($activeTab === 'balances' ? 'Balances' : ($activeTab === 'calendar' ? 'Calendar' : 'Apply')) ?></h2>
            <div class="kpi-note">Apply for leave, track balances, and review your leave history from one self-service module.</div>
        </div>
        <div class="actions-row">
            <a class="btn" href="?tab=apply">Apply</a>
            <a class="btn btn-ghost" href="?tab=balances&year=<?= e((string)$year) ?>">Balances</a>
            <a class="btn btn-ghost" href="?tab=calendar&year=<?= e((string)$year) ?>&month=<?= e((string)$month) ?>">Calendar</a>
        </div>
    </div>
    <div class="module-tabs">
        <a class="<?= $activeTab === 'apply' ? 'active' : '' ?>" href="?tab=apply">Apply</a>
        <a class="<?= $activeTab === 'pending' ? 'active' : '' ?>" href="?tab=pending">Pending</a>
        <a class="<?= $activeTab === 'history' ? 'active' : '' ?>" href="?tab=history">History</a>
        <a class="<?= $activeTab === 'balances' ? 'active' : '' ?>" href="?tab=balances&year=<?= e((string)$year) ?>">Leave Balances</a>
        <a class="<?= $activeTab === 'calendar' ? 'active' : '' ?>" href="?tab=calendar&year=<?= e((string)$year) ?>&month=<?= e((string)$month) ?>">Leave Calendar</a>
    </div>
</div>

<?php if ($activeTab === 'apply'): ?>
<div class="grid grid-2" style="margin-top:18px;">
    <div class="card leave-sidebar-card">
        <h3>Leave Types</h3>
        <div class="feature-list">
            <?php foreach ($leaveTypes as $type): ?>
            <div class="feature-row">
                <strong><?= e($type['leave_name']) ?></strong>
                <div class="kpi-note">Granted <?= e((string)$type['granted_days']) ?> days</div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="card">
        <div class="section-head section-head-tight">
            <div>
                <h3>Applying for Leave</h3>
                <div class="kpi-note">Choose a leave type, select the date range, and submit the request for admin review.</div>
            </div>
        </div>
        <form action="../actions/apply_leave.php" method="post" class="form-grid">
            <input type="hidden" name="employee_id" value="<?= e((string)$employeeId) ?>">
            <div><label>Leave type</label><select name="leave_type"><?php foreach ($leaveTypes as $type): ?><option value="<?= e($type['leave_name']) ?>"><?= e($type['leave_name']) ?></option><?php endforeach; ?></select></div>
            <div><label>From date</label><input type="date" name="from_date" required></div>
            <div><label>To date</label><input type="date" name="to_date" required></div>
            <div style="grid-column:1/-1;"><label>Reason</label><textarea name="reason" placeholder="Add leave reason"></textarea></div>
            <div style="grid-column:1/-1;"><button type="submit">Submit Leave Request</button></div>
        </form>
    </div>
</div>
<?php elseif ($activeTab === 'pending'): ?>
<div class="table-wrap" style="margin-top:18px;">
    <h3>Pending Requests</h3>
    <table>
        <tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Reason</th><th>Status</th></tr>
        <?php foreach ($pendingRows as $row): ?>
        <tr>
            <td><?= e($row['leave_type']) ?></td>
            <td><?= e($row['from_date']) ?></td>
            <td><?= e($row['to_date']) ?></td>
            <td><?= e($row['total_days']) ?></td>
            <td><?= e($row['reason']) ?></td>
            <td><span class="status-pill pending"><?= e($row['status']) ?></span></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php elseif ($activeTab === 'history'): ?>
<div class="table-wrap" style="margin-top:18px;">
    <h3>Leave History</h3>
    <table>
        <tr><th>Type</th><th>From</th><th>To</th><th>Days</th><th>Status</th><th>Reason</th></tr>
        <?php foreach ($historyRows as $row): ?>
        <tr>
            <td><?= e($row['leave_type']) ?></td>
            <td><?= e($row['from_date']) ?></td>
            <td><?= e($row['to_date']) ?></td>
            <td><?= e($row['total_days']) ?></td>
            <td><span class="status-pill <?= strtolower($row['status']) === 'approved' ? 'checked-in' : 'rejected' ?>"><?= e($row['status']) ?></span></td>
            <td><?= e($row['reason']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php elseif ($activeTab === 'balances'): ?>
<div class="section-head" style="margin-top:18px;">
    <div><h3>Leave Balances</h3></div>
    <div class="actions-row">
        <a class="btn btn-ghost" href="?tab=balances&year=<?= e((string)($year - 1)) ?>"><?= e((string)($year - 1)) ?></a>
        <span class="page-chip"><?= e((string)$year) ?></span>
        <a class="btn btn-ghost" href="?tab=balances&year=<?= e((string)($year + 1)) ?>"><?= e((string)($year + 1)) ?></a>
    </div>
</div>
<div class="grid grid-3">
    <?php foreach ($balances as $balance): ?>
    <div class="card leave-balance-card">
        <div class="leave-balance-head">
            <span><?= e($balance['leave_name']) ?></span>
            <span>Granted: <?= e((string)$balance['granted_days']) ?></span>
        </div>
        <div class="leave-balance-value"><?= e(rtrim(rtrim(number_format($balance['balance_days'], 2, '.', ''), '0'), '.')) ?></div>
        <div class="kpi-note">Balance</div>
        <div class="leave-balance-progress">
            <span style="width: <?= e((string)min(100, $balance['granted_days'] > 0 ? ($balance['consumed_days'] / $balance['granted_days']) * 100 : 0)) ?>%"></span>
        </div>
        <div class="kpi-note"><?= e((string)$balance['consumed_days']) ?> of <?= e((string)$balance['granted_days']) ?> consumed</div>
    </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <div class="calendar-nav">
            <a href="?tab=calendar&year=<?= e((string)($month === 1 ? $year - 1 : $year)) ?>&month=<?= e((string)($month === 1 ? 12 : $month - 1)) ?>">Prev</a>
            <strong><?= e($monthStart->format('F Y')) ?></strong>
            <a href="?tab=calendar&year=<?= e((string)($month === 12 ? $year + 1 : $year)) ?>&month=<?= e((string)($month === 12 ? 1 : $month + 1)) ?>">Next</a>
        </div>
        <div class="leave-calendar-grid">
            <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $label): ?>
            <div class="calendar-head"><?= e($label) ?></div>
            <?php endforeach; ?>
            <?php
            $cursor = clone $calendarStart;
            while ($cursor <= $calendarEnd):
                $key = $cursor->format('Y-m-d');
                $entries = $calendarMap[$key] ?? [];
                $isCurrentMonth = (int)$cursor->format('n') === $month;
            ?>
            <div class="calendar-cell <?= $isCurrentMonth ? '' : 'is-muted' ?>">
                <div class="calendar-date"><?= e($cursor->format('d')) ?></div>
                <?php foreach ($entries as $entry): ?>
                <div class="calendar-event <?= strtolower($entry['status']) === 'approved' ? 'approved' : 'pending' ?>"><?= e($entry['leave_type']) ?></div>
                <?php endforeach; ?>
            </div>
            <?php $cursor->modify('+1 day'); endwhile; ?>
        </div>
    </div>
    <div class="table-wrap">
        <h3>Leave Transactions</h3>
        <table>
            <tr><th>Type</th><th>Days</th><th>From-To</th><th>Status</th></tr>
            <?php foreach ($leaveRows as $row): ?>
            <tr>
                <td><?= e($row['leave_type']) ?></td>
                <td><?= e($row['total_days']) ?></td>
                <td><?= e($row['from_date']) ?> to <?= e($row['to_date']) ?></td>
                <td><span class="status-pill <?= strtolower($row['status']) === 'approved' ? 'checked-in' : (strtolower($row['status']) === 'rejected' ? 'rejected' : 'pending') ?>"><?= e($row['status']) ?></span></td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
