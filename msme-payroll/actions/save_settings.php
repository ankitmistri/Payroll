<?php
require_once __DIR__ . '/../includes/helpers.php';
require_role(['admin']);
$stmt = $pdo->prepare('UPDATE company_settings SET setting_value=? WHERE setting_key=?');
foreach ($_POST['settings'] as $key => $value) {
    $stmt->execute([$value, $key]);
}
flash('success','Settings updated.');
header('Location: ../admin/settings.php');
?>
