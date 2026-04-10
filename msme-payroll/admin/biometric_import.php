<?php require_once __DIR__ . '/../includes/layout_top.php'; require_role(['admin','hr']); ?>
<div class="grid grid-2">
    <div class="card">
        <h2>Biometric attendance import</h2>
        <p>Upload CSV exported from biometric device with columns: <b>employee_code, attendance_date, in_time, out_time, status, overtime_hours</b>.</p>
        <form action="../actions/import_biometric.php" method="post" enctype="multipart/form-data">
            <input type="file" name="csv" accept=".csv" required>
            <button type="submit">Import CSV</button>
        </form>
    </div>
    <div class="card">
        <h3>Template</h3>
<pre>employee_code,attendance_date,in_time,out_time,status,overtime_hours
EMP001,2026-04-01,09:12,18:44,Present,1.25</pre>
        <p class="kpi-note">This simulates biometric integration in a deployable MSME-friendly way and works with exported ZKTeco or similar device data after mapping columns.</p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
