CREATE DATABASE IF NOT EXISTS msme_payroll;
USE msme_payroll;

CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department_name VARCHAR(100) NOT NULL
);

CREATE TABLE designations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    designation_name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_code VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    department_id INT NULL,
    designation VARCHAR(100),
    joining_date DATE NULL,
    work_state VARCHAR(80) DEFAULT 'Maharashtra',
    basic_salary DECIMAL(12,2) DEFAULT 0,
    hra DECIMAL(12,2) DEFAULT 0,
    conveyance DECIMAL(12,2) DEFAULT 0,
    medical_allowance DECIMAL(12,2) DEFAULT 0,
    special_allowance DECIMAL(12,2) DEFAULT 0,
    other_allowance DECIMAL(12,2) DEFAULT 0,
    monthly_bonus DECIMAL(12,2) DEFAULT 0,
    role ENUM('employee','hr','accounts') DEFAULT 'employee',
    status ENUM('Active','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_emp_dept FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','employee','hr','accounts') NOT NULL,
    name VARCHAR(150) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE SET NULL
);

CREATE TABLE shifts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shift_name VARCHAR(80) NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    hours_per_day DECIMAL(4,2) DEFAULT 8
);

CREATE TABLE employee_shift_assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    day_of_week TINYINT NOT NULL,
    assignment_code VARCHAR(50) NOT NULL,
    shift_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_emp_day (employee_id, day_of_week),
    CONSTRAINT fk_shift_assign_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    CONSTRAINT fk_shift_assign_shift FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE SET NULL
);

CREATE TABLE holidays (
    id INT AUTO_INCREMENT PRIMARY KEY,
    holiday_name VARCHAR(120) NOT NULL,
    holiday_date DATE NOT NULL UNIQUE,
    holiday_type VARCHAR(40) DEFAULT 'National'
);

CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('Present','Absent','Half Day','Leave') NOT NULL,
    in_time TIME NULL,
    out_time TIME NULL,
    overtime_hours DECIMAL(6,2) DEFAULT 0,
    shift_id INT DEFAULT 1,
    UNIQUE KEY uniq_attendance (employee_id, attendance_date),
    CONSTRAINT fk_att_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
    CONSTRAINT fk_att_shift FOREIGN KEY (shift_id) REFERENCES shifts(id) ON DELETE SET NULL
);

CREATE TABLE leaves (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    leave_type VARCHAR(50),
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,
    total_days INT NOT NULL,
    reason TEXT,
    status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_leave_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
);

CREATE TABLE leave_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    leave_code VARCHAR(40) NOT NULL UNIQUE,
    leave_name VARCHAR(100) NOT NULL,
    granted_days DECIMAL(6,2) DEFAULT 0,
    color_hex VARCHAR(20) DEFAULT '#1787dc',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE payroll (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id INT NOT NULL,
    payroll_month INT NOT NULL,
    payroll_year INT NOT NULL,
    total_days INT NOT NULL,
    present_days DECIMAL(6,2) DEFAULT 0,
    paid_days DECIMAL(6,2) DEFAULT 0,
    basic DECIMAL(12,2) DEFAULT 0,
    hra DECIMAL(12,2) DEFAULT 0,
    conveyance DECIMAL(12,2) DEFAULT 0,
    medical DECIMAL(12,2) DEFAULT 0,
    special_allowance DECIMAL(12,2) DEFAULT 0,
    other_allowance DECIMAL(12,2) DEFAULT 0,
    bonus_amount DECIMAL(12,2) DEFAULT 0,
    overtime_hours DECIMAL(6,2) DEFAULT 0,
    overtime_pay DECIMAL(12,2) DEFAULT 0,
    gross_salary DECIMAL(12,2) DEFAULT 0,
    earned_wages DECIMAL(12,2) DEFAULT 0,
    pf_deduction DECIMAL(12,2) DEFAULT 0,
    esi_deduction DECIMAL(12,2) DEFAULT 0,
    pt_deduction DECIMAL(12,2) DEFAULT 0,
    tds_deduction DECIMAL(12,2) DEFAULT 0,
    lop_deduction DECIMAL(12,2) DEFAULT 0,
    total_deduction DECIMAL(12,2) DEFAULT 0,
    net_salary DECIMAL(12,2) DEFAULT 0,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_payroll (employee_id, payroll_month, payroll_year),
    CONSTRAINT fk_pay_emp FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
);

CREATE TABLE company_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value VARCHAR(255) NOT NULL
);

INSERT INTO departments (department_name) VALUES ('Operations'), ('HR'), ('Accounts'), ('Sales');
INSERT INTO designations (designation_name) VALUES ('Operations Executive'), ('HR Executive'), ('Accounts Executive'), ('Sales Executive');
INSERT INTO shifts (shift_name,start_time,end_time,hours_per_day) VALUES ('General','09:00:00','18:00:00',8), ('Factory','08:00:00','17:00:00',8);
INSERT INTO holidays (holiday_name, holiday_date, holiday_type) VALUES ('Republic Day','2026-01-26','National'),('Independence Day','2026-08-15','National'),('Gandhi Jayanti','2026-10-02','National');
INSERT INTO company_settings (setting_key, setting_value) VALUES
('pf_rate','12'),('esi_threshold','21000'),('esi_employee_rate','0.75'),('standard_deduction','50000');

INSERT INTO leave_types (leave_code, leave_name, granted_days, color_hex) VALUES
('restricted_holiday','Restricted Holiday',1,'#a855f7'),
('casual_leave','Casual Leave',7,'#1787dc'),
('leave_without_pay','Leave Without Pay',0,'#ef4444'),
('privilege_leave','Privilege Leave',6,'#14a05a'),
('comp_off','Compensatory Off',0,'#f59e0b'),
('sick_leave','Sick Leave',7,'#0ea5e9'),
('wedding_leave','Wedding Leave',0,'#ec4899');

INSERT INTO employees (employee_code,full_name,email,phone,department_id,designation,joining_date,work_state,basic_salary,hra,conveyance,medical_allowance,special_allowance,other_allowance,monthly_bonus,role)
VALUES ('EMP001','Riya Sharma','riya@example.com','9876543210',1,'Operations Executive','2025-01-03','Maharashtra',18000,9000,1600,1250,2200,1500,2000,'employee');

INSERT INTO users (employee_id,username,password_hash,role,name) VALUES
(NULL,'admin','$2y$12$bAmELyE6.i.yJ1gDG5GKyue/M6KVpN4RzguAM2cu/or.j.sAhqueC','admin','System Admin'),
(1,'emp001','$2y$12$lVk.KTsjqbLrYsFiPFddVuQHK.aklk9.eo/35UMSNBklROQIc9YWW','employee','Riya Sharma');
