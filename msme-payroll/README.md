# TangyPay MSME Payroll Management System

A PHP + MySQL payroll project for Indian MSMEs with a bright tangy UI.

## Included features
- Role-based login: admin, HR, accounts, employee
- Employee self-service portal
- Employee master and auto user creation
- Attendance and biometric CSV import
- Shift management
- Holiday calendar
- Overtime calculation
- Bonus / incentive support
- Payroll processing with PF, ESI, state-wise PT, and starter TDS logic
- Payslip view and browser-native PDF export
- Excel-compatible CSV exports
- Email/SMS dispatch stub via notification log

## Setup
1. Put the folder inside `htdocs` if using XAMPP.
2. Import `database/database.sql` into MySQL.
3. Update DB credentials in `config/db.php`.
4. Open `http://localhost/msme-payroll`.

## Demo accounts
- Admin: `admin` / `admin123`
- Employee: `emp001` / `employee123`

## Notes
- PDF export uses the browser print flow for portability without external libraries.
- Excel export is CSV so it opens directly in Excel.
- SMS/email sending is logged to `storage/logs/notifications.log`; wire your gateway in `includes/helpers.php`.
- TDS slab logic is implemented as a simplified monthly estimate using the new regime-style slab structure and standard deduction config.
