<?php
require_once __DIR__ . '/../includes/layout_top.php';
require_role(['admin','hr','accounts']);
ensure_payroll_support_columns();
$month = $_GET['month'] ?? date('n');
$year = $_GET['year'] ?? date('Y');
$stmt = $pdo->prepare('SELECT p.*, e.employee_code, e.full_name, e.work_state FROM payroll p JOIN employees e ON e.id=p.employee_id WHERE p.payroll_month=? AND p.payroll_year=? ORDER BY e.full_name');
$stmt->execute([$month,$year]);
$rows = $stmt->fetchAll();
?>
<div class="card">
    <h2>Excel / CSV reports</h2>
    <form method="get" class="actions-row">
        <select name="month"><?php for($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $m==$month?'selected':'' ?>><?= month_name($m) ?></option><?php endfor; ?></select>
        <input type="number" name="year" value="<?= e($year) ?>">
        <button>Load</button>
        <a class="btn btn-ghost" href="../exports/payroll_excel.php?month=<?= e($month) ?>&year=<?= e($year) ?>">Download CSV for Excel</a>
        <button type="button" class="btn btn-ghost" onclick="exportTableToCSV('report-table','payroll-report-<?= e($month) ?>-<?= e($year) ?>.csv')">Quick CSV</button>
    </form>
</div>
<div class="table-wrap" style="margin-top:18px;">
    <table id="report-table">
        <tr><th>Code</th><th>Name</th><th>State</th><th>Gross</th><th>Earned Wages</th><th>PF</th><th>ESI</th><th>PT</th><th>TDS</th><th>Net</th></tr>
        <?php foreach($rows as $r): ?><tr><td><?= e($r['employee_code']) ?></td><td><?= e($r['full_name']) ?></td><td><?= e($r['work_state']) ?></td><td><?= money($r['gross_salary']) ?></td><td><?= money($r['earned_wages']) ?></td><td><?= money($r['pf_deduction']) ?></td><td><?= money($r['esi_deduction']) ?></td><td><?= money($r['pt_deduction']) ?></td><td><?= money($r['tds_deduction']) ?></td><td><?= money($r['net_salary']) ?></td></tr><?php endforeach; ?>
    </table>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
