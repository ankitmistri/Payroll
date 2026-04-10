<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin','hr','accounts']);
ensure_payroll_support_columns();
$month = (int)($_GET['month'] ?? date('n'));
$year = (int)($_GET['year'] ?? date('Y'));
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=payroll-report-' . $month . '-' . $year . '.csv');
$output = fopen('php://output', 'w');
fputcsv($output, ['Employee Code','Name','State','Gross','Earned Wages','PF','ESI','PT','TDS','Net']);
$stmt = $pdo->prepare('SELECT p.*, e.employee_code, e.full_name, e.work_state FROM payroll p JOIN employees e ON e.id=p.employee_id WHERE p.payroll_month=? AND p.payroll_year=? ORDER BY e.full_name');
$stmt->execute([$month,$year]);
foreach ($stmt as $r) {
    fputcsv($output, [$r['employee_code'],$r['full_name'],$r['work_state'],$r['gross_salary'],$r['earned_wages'],$r['pf_deduction'],$r['esi_deduction'],$r['pt_deduction'],$r['tds_deduction'],$r['net_salary']]);
}
fclose($output);
?>
