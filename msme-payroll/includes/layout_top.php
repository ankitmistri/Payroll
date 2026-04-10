<?php require_once __DIR__ . '/helpers.php'; require_login(); ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="sidebar-open">
<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
function nav_active(string $path, string $currentPath): string {
    return str_contains($currentPath, $path) ? 'active' : '';
}
function ui_icon(string $name): string {
    $icons = [
        'dashboard' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11.5 12 5l8 6.5V20a1 1 0 0 1-1 1h-4.5v-5.5h-5V21H5a1 1 0 0 1-1-1z"/><path d="M9 21v-5.5h6V21" fill="none"/></svg>',
        'employees' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16.5 11a3.5 3.5 0 1 0-3.5-3.5 3.5 3.5 0 0 0 3.5 3.5ZM7.5 12a2.5 2.5 0 1 0-2.5-2.5A2.5 2.5 0 0 0 7.5 12Zm0 1.5C5 13.5 3 15 3 17v1h9v-1c0-2-2-3.5-4.5-3.5Zm9 0c-2.66 0-4.5 1.57-4.5 3.5v1H21v-1c0-1.93-1.84-3.5-4.5-3.5Z"/></svg>',
        'shifts' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 7V3m0 18v-4m9-5h-4M7 12H3m15.36 6.36-2.83-2.83M8.47 8.47 5.64 5.64m12.72 0-2.83 2.83M8.47 15.53l-2.83 2.83"/><circle cx="12" cy="12" r="4.5"/></svg>',
        'calendar' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>',
        'approval' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14l4-3 4 3 4-3 4 3V9z"/><path d="m9 10 2 2 4-4" fill="none"/></svg>',
        'payroll' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14.5 4a4.5 4.5 0 0 0 0 9H18m-3.5 7a4.5 4.5 0 0 1 0-9H19"/><path d="M8 4v16m0 0-3-3m3 3 3-3"/></svg>',
        'loan' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h12a2 2 0 0 1 2 2v8H6a2 2 0 0 1-2-2Z"/><path d="M18 10h2a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1h-2"/><path d="M8 12h4"/></svg>',
        'reports' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3h7l5 5v13a1 1 0 0 1-1 1H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v6h6M9 13h6M9 17h6"/></svg>',
        'settings' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 1.2 2.63 2.88.42-2.08 2.03.49 2.87L12 9.84 9.51 10.95 10 8.08 7.92 6.05l2.88-.42z"/><circle cx="12" cy="14" r="3.5"/><path d="M4 14h2m12 0h2M6.34 19.66l1.41-1.41m8.5-8.5 1.41-1.41M6.34 8.34l1.41 1.41m8.5 8.5 1.41 1.41"/></svg>',
        'portal' => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>',
        'logout' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17 15 12 10 7"/><path d="M15 12H3"/><path d="M13 4h5a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-5"/></svg>',
        'menu' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
        'chevron-right' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>',
    ];
    return $icons[$name] ?? '';
}
$navItems = [
    ['path' => '/admin/dashboard.php', 'href' => APP_URL . '/admin/dashboard.php', 'label' => 'Dashboard', 'icon' => 'dashboard'],
    ['path' => '/admin/employees.php', 'href' => APP_URL . '/admin/employees.php', 'label' => 'Employees', 'icon' => 'employees'],
    ['path' => '/admin/shifts.php', 'href' => APP_URL . '/admin/shifts.php', 'label' => 'Shift Planner', 'icon' => 'shifts'],
    ['path' => '/admin/holidays.php', 'href' => APP_URL . '/admin/holidays.php', 'label' => 'Leave Calendar', 'icon' => 'calendar'],
    ['path' => '/admin/attendance.php', 'href' => APP_URL . '/admin/attendance.php', 'label' => 'Attendance Desk', 'icon' => 'approval'],
    ['path' => '/admin/payroll.php', 'href' => APP_URL . '/admin/payroll.php', 'label' => 'Payroll Run', 'icon' => 'payroll', 'badge' => 'New'],
    ['path' => '/admin/biometric_import.php', 'href' => APP_URL . '/admin/biometric_import.php', 'label' => 'Biometric Import', 'icon' => 'loan'],
    ['path' => '/admin/reports.php', 'href' => APP_URL . '/admin/reports.php', 'label' => 'Reports', 'icon' => 'reports'],
    ['path' => '/admin/settings.php', 'href' => APP_URL . '/admin/settings.php', 'label' => 'Settings', 'icon' => 'settings'],
];
if ($_SESSION['user']['role'] === 'employee') {
    $navItems[] = ['path' => '/employee/dashboard.php', 'href' => APP_URL . '/employee/dashboard.php', 'label' => 'My Portal', 'icon' => 'portal'];
}
?>
<div class="shell">
<aside class="sidebar app-sidebar">
    <div class="sidebar-top">
        <a class="header-brand sidebar-brand" href="<?= APP_URL ?>/admin/dashboard.php">
            <span class="brand-badge">TP</span>
            <span class="brand-text"><small>TANGYPAY</small> PAYROLL</span>
        </a>
    </div>
    <nav class="side-nav">
        <?php foreach ($navItems as $item): ?>
        <a
            class="side-link <?= nav_active($item['path'], $currentPath) ?>"
            href="<?= e($item['href']) ?>"
            title="<?= e($item['label']) ?>"
        >
            <span class="side-icon"><?= ui_icon($item['icon']) ?></span>
            <span class="side-label"><?= e($item['label']) ?></span>
            <?php if (!empty($item['badge'])): ?><span class="side-badge"><?= e($item['badge']) ?></span><?php endif; ?>
            <span class="side-chevron"><?= ui_icon('chevron-right') ?></span>
        </a>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <a class="side-link side-link-quiet" href="<?= APP_URL ?>/auth/logout.php" title="Logout">
            <span class="side-icon"><?= ui_icon('logout') ?></span>
            <span class="side-label">Logout</span>
        </a>
    </div>
</aside>
<main class="main">
    <header class="topbar app-header">
        <div class="header-left">
            <button class="menu-toggle" type="button" aria-label="Menu"><?= ui_icon('menu') ?></button>
            <a class="header-brand" href="<?= APP_URL ?>/admin/dashboard.php">
                <span class="brand-badge">TP</span>
                <span class="brand-text"><small>TANGYPAY</small> PAYROLL</span>
            </a>
            <div class="workspace-switch">
                <span>Ahmedabad-<?= e($_SESSION['user']['name']) ?>-Demo</span>
                <small>(HO ID: <?= e((string)($_SESSION['user']['id'] ?? '1')) ?>)</small>
            </div>
        </div>
        <div class="header-right">
            <a class="btn btn-ghost" href="<?= APP_URL ?>/employee/dashboard.php">Self Service</a>
            <div class="profile-chip">
                <span class="profile-avatar"><?= e(strtoupper(substr($_SESSION['user']['name'], 0, 1))) ?></span>
                <span><?= e($_SESSION['user']['name']) ?></span>
            </div>
        </div>
    </header>
    <?php if ($msg = flash('success')): ?><div class="alert success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($msg = flash('error')): ?><div class="alert danger"><?= e($msg) ?></div><?php endif; ?>
