<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_NAME', 'TangyPay MSME Payroll');
define('APP_URL', 'http://localhost/msme-payroll');
define('APP_CURRENCY', 'INR');
define('COMPANY_NAME', 'Your MSME Pvt. Ltd.');
define('SMS_ENABLED', false);
define('EMAIL_ENABLED', false);

define('SMS_API_URL', '');
define('SMS_API_KEY', '');
define('SMTP_HOST', '');
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('FROM_EMAIL', 'payroll@example.com');
?>
