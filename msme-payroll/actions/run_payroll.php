<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin','hr','accounts']);
ensure_payroll_support_columns();
$month = (int)$_POST['month'];
$year = (int)$_POST['year'];
$totalDaysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);
$employees = $pdo->query("SELECT * FROM employees WHERE status='Active'")->fetchAll();
foreach ($employees as $emp) {
    $periodStart = sprintf('%04d-%02d-01', $year, $month);
    $periodEnd = sprintf('%04d-%02d-%02d', $year, $month, $totalDaysInMonth);

    $workDays = $totalDaysInMonth;

    $att = $pdo->prepare("SELECT 
        SUM(CASE WHEN status='Present' THEN 1 WHEN status='Half Day' THEN 0.5 WHEN status='Leave' THEN 1 ELSE 0 END) AS paid_days,
        SUM(CASE WHEN status='Absent' THEN 1 ELSE 0 END) AS absent_days,
        COALESCE(SUM(overtime_hours),0) AS overtime_hours
        FROM attendance WHERE employee_id=? AND attendance_date BETWEEN ? AND ?");
    $att->execute([$emp['id'], $periodStart, $periodEnd]);
    $attData = $att->fetch();

    $paidDays = (float)($attData['paid_days'] ?? 0);
    $absentDays = (float)($attData['absent_days'] ?? 0);
    $overtimeHours = (float)($attData['overtime_hours'] ?? 0);

    $basic = (float)$emp['basic_salary'];
    $hra = (float)$emp['hra'];
    $conveyance = (float)$emp['conveyance'];
    $medical = (float)$emp['medical_allowance'];
    $special = (float)$emp['special_allowance'];
    $other = (float)$emp['other_allowance'];
    $bonus = (float)$emp['monthly_bonus'];
    $hourlyRate = (($basic + $hra + $conveyance + $medical + $special + $other) / max($workDays,1)) / 8;
    $overtimePay = $overtimeHours * $hourlyRate * 1.5;

    $gross = $basic + $hra + $conveyance + $medical + $special + $other + $bonus + $overtimePay;
    $pfRate = (float)setting('pf_rate', 12) / 100;
    $esiThreshold = (float)setting('esi_threshold', 21000);
    $esiRate = (float)setting('esi_employee_rate', 0.75) / 100;
    $pf = $basic * $pfRate;
    $esi = $gross <= $esiThreshold ? $gross * $esiRate : 0;
    $pt = calculate_pt($emp['work_state'], $gross);
    $lop = ($gross / max($workDays,1)) * max($workDays - $paidDays, 0);
    $earnedWages = max($gross - $lop, 0);
    $annualTaxable = max(($gross * 12) - ((float)setting('standard_deduction', 50000)), 0);
    $tds = calculate_tds_monthly($annualTaxable);

    $totalDeduction = $pf + $esi + $pt + $tds + $lop;
    $net = $gross - $totalDeduction;

    $stmt = $pdo->prepare('INSERT INTO payroll (
        employee_id,payroll_month,payroll_year,total_days,present_days,paid_days,basic,hra,conveyance,medical,special_allowance,other_allowance,bonus_amount,overtime_hours,overtime_pay,gross_salary,earned_wages,pf_deduction,esi_deduction,pt_deduction,tds_deduction,lop_deduction,total_deduction,net_salary
    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE total_days=VALUES(total_days), present_days=VALUES(present_days), paid_days=VALUES(paid_days), basic=VALUES(basic), hra=VALUES(hra), conveyance=VALUES(conveyance), medical=VALUES(medical), special_allowance=VALUES(special_allowance), other_allowance=VALUES(other_allowance), bonus_amount=VALUES(bonus_amount), overtime_hours=VALUES(overtime_hours), overtime_pay=VALUES(overtime_pay), gross_salary=VALUES(gross_salary), earned_wages=VALUES(earned_wages), pf_deduction=VALUES(pf_deduction), esi_deduction=VALUES(esi_deduction), pt_deduction=VALUES(pt_deduction), tds_deduction=VALUES(tds_deduction), lop_deduction=VALUES(lop_deduction), total_deduction=VALUES(total_deduction), net_salary=VALUES(net_salary)');
    $stmt->execute([$emp['id'],$month,$year,$workDays,$paidDays,$paidDays,$basic,$hra,$conveyance,$medical,$special,$other,$bonus,$overtimeHours,$overtimePay,$gross,$earnedWages,$pf,$esi,$pt,$tds,$lop,$totalDeduction,$net]);

    send_payslip_notification($emp, 'Payslip generated', "Payslip for " . month_name($month) . " $year has been generated.");
}
flash('success', 'Payroll generated successfully for ' . month_name($month) . ' ' . $year . '.');
header('Location: ../admin/payroll.php');
?>
