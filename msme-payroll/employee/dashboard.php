<?php
require_once __DIR__ . '/../includes/layout_top.php';
require_login();
$employeeId = $_SESSION['user']['employee_id'] ?? 0;
if (!$employeeId) { echo '<div class="card"><h2>Self-service unavailable for this account.</h2></div>'; require __DIR__.'/../includes/layout_bottom.php'; exit; }
$stmt = $pdo->prepare('SELECT * FROM employees WHERE id=?');
$stmt->execute([$employeeId]);
$emp = $stmt->fetch();
$payslips = $pdo->prepare('SELECT * FROM payroll WHERE employee_id=? ORDER BY id DESC LIMIT 12');
$payslips->execute([$employeeId]);
$leaveRows = $pdo->prepare('SELECT * FROM leaves WHERE employee_id=? ORDER BY id DESC LIMIT 10');
$leaveRows->execute([$employeeId]);
$latestPayslip = $payslips->fetch();
$allPayslips = $latestPayslip ? array_merge([$latestPayslip], $payslips->fetchAll()) : [];
$leaveData = $leaveRows->fetchAll();
$approvedLeaves = array_reduce($leaveData, function ($carry, $row) {
    return $carry + ($row['status'] === 'Approved' ? 1 : 0);
}, 0);
?>
<section class="hero-panel">
    <div class="hero-grid">
        <div class="hero-content">
            <p class="eyebrow">My workspace</p>
            <h2><?= e($emp['full_name']) ?>, your payroll and leave updates are here.</h2>
            <p>View salary records, check your current payroll profile, and send leave requests from one calmer employee-facing experience.</p>
            <div class="hero-points">
                <span><?= e($emp['employee_code']) ?></span>
                <span><?= e($emp['designation'] ?: 'Employee') ?></span>
                <span><?= e($emp['work_state']) ?></span>
            </div>
            <div class="hero-actions">
                <?php if ($latestPayslip): ?>
                <a class="btn" href="payslip.php?id=<?= e($latestPayslip['id']) ?>">Open Latest Payslip</a>
                <?php endif; ?>
                <a class="btn btn-ghost" href="leaves.php?tab=apply">Apply Leave</a>
            </div>
        </div>
        <div class="hero-side">
            <div class="mini-stat"><span>Monthly bonus</span><strong><?= money($emp['monthly_bonus']) ?></strong></div>
            <div class="mini-stat"><span>Approved leaves</span><strong><?= e($approvedLeaves) ?></strong></div>
            <div class="mini-stat"><span>Last net salary</span><strong><?= $latestPayslip ? money($latestPayslip['net_salary']) : 'Pending' ?></strong></div>
        </div>
    </div>
</section>
<div class="grid grid-3">
    <div class="metric-card"><div class="metric-head"><div class="badge">Employee</div><div class="delta">Profile</div></div><div class="stat"><?= e($emp['employee_code']) ?></div><div class="kpi-note"><?= e($emp['full_name']) ?></div></div>
    <div class="metric-card"><div class="metric-head"><div class="badge">Monthly Bonus</div><div class="delta">Comp</div></div><div class="stat"><?= money($emp['monthly_bonus']) ?></div><div class="kpi-note">Configured recurring incentive amount.</div></div>
    <div class="metric-card"><div class="metric-head"><div class="badge">Work State</div><div class="delta">Tax</div></div><div class="stat" style="font-size:1.3rem;"><?= e($emp['work_state']) ?></div><div class="kpi-note">Used for state-wise payroll deductions.</div></div>
</div>
<div class="grid grid-2" style="margin-top:18px;">
    <div class="table-wrap">
        <div class="section-head">
            <div>
                <p class="eyebrow">Payroll history</p>
                <h3>My payslips</h3>
            </div>
        </div>
        <table><tr><th>Period</th><th>Net Salary</th><th>Actions</th></tr>
            <?php foreach($allPayslips as $p): ?><tr><td><?= e(month_name($p['payroll_month'])) ?> <?= e($p['payroll_year']) ?></td><td><?= money($p['net_salary']) ?></td><td><div class="actions-row"><a class="btn btn-ghost" href="payslip.php?id=<?= $p['id'] ?>">View</a><a class="btn" href="payslip.php?id=<?= $p['id'] ?>&pdf=1">PDF</a><a class="btn btn-ghost" href="../actions/send_payslip.php?id=<?= $p['id'] ?>">Send</a></div></td></tr><?php endforeach; ?>
        </table>
    </div>
    <div class="card" id="leave-form">
        <p class="eyebrow">Leave desk</p>
        <h3>Leave center</h3>
        <div class="feature-list">
            <div class="feature-row"><strong>Apply for leave</strong><div class="kpi-note"><a href="leaves.php?tab=apply">Open Leave Apply</a> to submit a fresh request.</div></div>
            <div class="feature-row"><strong>Check leave balances</strong><div class="kpi-note"><a href="leaves.php?tab=balances">Open Leave Balances</a> to review granted, consumed and remaining days.</div></div>
            <div class="feature-row"><strong>View leave calendar</strong><div class="kpi-note"><a href="leaves.php?tab=calendar">Open Leave Calendar</a> to see leave days month by month.</div></div>
        </div>
        <div class="table-wrap" style="margin-top:14px;">
            <table><tr><th>Period</th><th>Type</th><th>Status</th></tr><?php foreach($leaveData as $l): ?><tr><td><?= e($l['from_date']) ?> to <?= e($l['to_date']) ?></td><td><?= e($l['leave_type']) ?></td><td><span class="status-pill <?= strtolower(str_replace(' ', '-', $l['status'])) ?>"><?= e($l['status']) ?></span></td></tr><?php endforeach; ?></table>
        </div>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
