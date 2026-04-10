<?php
require_once __DIR__ . '/../includes/helpers.php';
require_login();
ensure_payroll_support_columns();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT p.*, e.*, d.department_name FROM payroll p JOIN employees e ON e.id=p.employee_id LEFT JOIN departments d ON d.id=e.department_id WHERE p.id=?');
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { exit('Payslip not found'); }
if ($_SESSION['user']['role'] === 'employee' && (int)$_SESSION['user']['employee_id'] !== (int)$row['employee_id']) { exit('Access denied'); }
if (isset($_GET['pdf'])) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="payslip-' . $row['employee_code'] . '-' . $row['payroll_month'] . '-' . $row['payroll_year'] . '.html"');
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Payslip</title><link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css"></head><body>
<div class="payslip">
    <div class="payslip-header">
        <div><h2 style="margin:0;"><?= e(COMPANY_NAME) ?></h2><div class="small">Salary Slip - <?= e(month_name($row['payroll_month'])) ?> <?= e($row['payroll_year']) ?></div></div>
        <div class="actions-row no-print"><button onclick="window.print()">Print / Save PDF</button><a class="btn btn-ghost" href="dashboard.php">Back</a></div>
    </div>
    <div class="grid grid-2">
        <div class="card"><h3>Employee details</h3><p><b><?= e($row['full_name']) ?></b><br><?= e($row['employee_code']) ?><br><?= e($row['department_name']) ?> / <?= e($row['designation']) ?><br><?= e($row['work_state']) ?></p></div>
        <div class="card"><h3>Attendance summary</h3><p>Total Days: <?= e($row['total_days']) ?><br>Paid Days: <?= e($row['paid_days']) ?><br>Payroll Basis: Calendar Days<br>Overtime Hours: <?= e($row['overtime_hours']) ?></p></div>
    </div>
    <div class="grid grid-2" style="margin-top:16px;">
        <div class="table-wrap"><h3>Earnings</h3><table>
            <tr><td>Basic</td><td><?= money($row['basic']) ?></td></tr>
            <tr><td>HRA</td><td><?= money($row['hra']) ?></td></tr>
            <tr><td>Conveyance</td><td><?= money($row['conveyance']) ?></td></tr>
            <tr><td>Medical</td><td><?= money($row['medical']) ?></td></tr>
            <tr><td>Special Allowance</td><td><?= money($row['special_allowance']) ?></td></tr>
            <tr><td>Other Allowance</td><td><?= money($row['other_allowance']) ?></td></tr>
            <tr><td>Bonus / Incentive</td><td><?= money($row['bonus_amount']) ?></td></tr>
            <tr><td>Overtime Pay</td><td><?= money($row['overtime_pay']) ?></td></tr>
            <tr><th>Gross Salary</th><th><?= money($row['gross_salary']) ?></th></tr>
            <tr><th>Earned Wages</th><th><?= money($row['earned_wages']) ?></th></tr>
        </table></div>
        <div class="table-wrap"><h3>Deductions</h3><table>
            <tr><td>PF</td><td><?= money($row['pf_deduction']) ?></td></tr>
            <tr><td>ESI</td><td><?= money($row['esi_deduction']) ?></td></tr>
            <tr><td>Professional Tax</td><td><?= money($row['pt_deduction']) ?></td></tr>
            <tr><td>TDS</td><td><?= money($row['tds_deduction']) ?></td></tr>
            <tr><td>Loss of Pay</td><td><?= money($row['lop_deduction']) ?></td></tr>
            <tr><th>Total Deductions</th><th><?= money($row['total_deduction']) ?></th></tr>
            <tr><th>Net Salary</th><th><?= money($row['net_salary']) ?></th></tr>
        </table></div>
    </div>
    <p class="small" style="margin-top:18px;">PDF export in this starter project is browser-native: use Print / Save PDF. The download button serves a printable HTML file that opens cleanly in browsers and can be saved as PDF.</p>
</div>
</body></html>
