<?php
require_once __DIR__ . '/../includes/helpers.php';
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

$stmt = $pdo->prepare('SELECT u.*, e.full_name AS employee_name FROM users u LEFT JOIN employees e ON e.id=u.employee_id WHERE u.username=? LIMIT 1');
$stmt->execute([$username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    flash('error', 'Invalid credentials');
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

$_SESSION['user'] = [
    'id' => $user['id'],
    'role' => $user['role'],
    'name' => $user['name'] ?: ($user['employee_name'] ?: $user['username']),
    'employee_id' => $user['employee_id']
];

if ($user['role'] === 'employee') {
    header('Location: ' . APP_URL . '/employee/dashboard.php');
} else {
    header('Location: ' . APP_URL . '/admin/dashboard.php');
}
exit;
?>
