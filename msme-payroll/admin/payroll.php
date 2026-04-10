<?php
require_once __DIR__ . '/../includes/layout_top.php';
require_role(['admin','hr','accounts']);
ensure_payroll_support_columns();
$records = $pdo->query('SELECT p.*, e.employee_code, e.full_name FROM payroll p JOIN employees e ON e.id=p.employee_id ORDER BY p.id DESC LIMIT 50')->fetchAll();
?>
<div class="card">
    <h2>Payroll processing</h2>
    <form action="../actions/run_payroll.php" method="post" class="form-grid">
        <div><label>Month</label><select name="month"><?php for($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m==date('n')?'selected':'' ?>><?= month_name($m) ?></option><?php endfor; ?></select></div>
        <div><label>Year</label><input type="number" name="year" value="<?= date('Y') ?>"></div>
        <div><label>Payroll Basis</label><input type="text" value="Calendar Days" readonly></div>
        <div style="grid-column:1/-1;"><button type="submit">Generate Payroll</button></div>
    </form>
</div>
<div class="table-wrap" style="margin-top:18px;">
    <div class="actions-row"><h3 style="margin-right:auto;">Recent payroll</h3><a class="btn btn-ghost" href="reports.php">Export Excel</a></div>
    <table id="payroll-table">
        <tr><th>Employee</th><th>Period</th><th>Paid Days</th><th>Earned Wages</th><th>OT Pay</th><th>Bonus</th><th>PT</th><th>TDS</th><th>Net</th><th>Actions</th></tr>
        <?php foreach($records as $r): ?>
        <tr>
            <td><?= e($r['employee_code']) ?> - <?= e($r['full_name']) ?></td>
            <td><?= e(month_name($r['payroll_month'])) ?> <?= e($r['payroll_year']) ?></td>
            <td><?= e($r['paid_days']) ?>/<?= e($r['total_days']) ?></td>
            <td><?= money($r['earned_wages']) ?></td>
            <td><?= money($r['overtime_pay']) ?></td>
            <td><?= money($r['bonus_amount']) ?></td>
            <td><?= money($r['pt_deduction']) ?></td>
            <td><?= money($r['tds_deduction']) ?></td>
            <td><?= money($r['net_salary']) ?></td>
            <td><div class="actions-row"><a class="btn btn-ghost" href="../employee/payslip.php?id=<?= $r['id'] ?>">View</a><a class="btn" href="../employee/payslip.php?id=<?= $r['id'] ?>&pdf=1">PDF</a></div></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
