<?php
require_once __DIR__ . '/../includes/layout_top.php';
require_role(['admin']);
$settings = $pdo->query('SELECT * FROM company_settings ORDER BY setting_key')->fetchAll();
?>
<div class="card">
    <h2>Payroll settings</h2>
    <form action="../actions/save_settings.php" method="post" class="form-grid">
        <?php foreach($settings as $s): ?>
        <div>
            <label><?= e($s['setting_key']) ?></label>
            <input name="settings[<?= e($s['setting_key']) ?>]" value="<?= e($s['setting_value']) ?>">
        </div>
        <?php endforeach; ?>
        <div style="grid-column:1/-1;"><button type="submit">Save Settings</button></div>
    </form>
</div>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
