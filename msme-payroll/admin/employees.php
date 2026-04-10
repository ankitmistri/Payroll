<?php
require_once __DIR__ . '/../includes/layout_top.php';
require_role(['admin','hr']);
ensure_employee_catalog_tables();

$activeTab = $_GET['tab'] ?? 'employees';
$allowedTabs = ['employees', 'departments', 'designations', 'permissions'];
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'employees';
}

$employees = $pdo->query("SELECT e.*, d.department_name FROM employees e LEFT JOIN departments d ON d.id=e.department_id ORDER BY e.id DESC")->fetchAll();
$departments = $pdo->query('SELECT * FROM departments ORDER BY department_name')->fetchAll();
$designations = $pdo->query('SELECT * FROM designations ORDER BY designation_name')->fetchAll();
$activeEmployees = array_values(array_filter($employees, fn($emp) => $emp['status'] === 'Active'));
$designationCounts = [];
$departmentCounts = [];
foreach ($employees as $employee) {
    $designation = trim((string)($employee['designation'] ?: 'Unassigned'));
    $department = trim((string)($employee['department_name'] ?: 'Unassigned'));
    $designationCounts[$designation] = ($designationCounts[$designation] ?? 0) + 1;
    $departmentCounts[$department] = ($departmentCounts[$department] ?? 0) + 1;
}
arsort($designationCounts);
ksort($departmentCounts);
?>
<div class="card module-header">
    <div class="section-head">
        <div>
            <p class="eyebrow">Employee workspace</p>
            <h2>Total Active Employees <?= e((string)count($activeEmployees)) ?></h2>
            <div class="kpi-note">Organize employee records, departments, designations and access controls from one clean module.</div>
        </div>
        <div class="actions-row">
            <a class="btn" href="#add-employee-form">Add Employee</a>
            <a class="btn btn-ghost" href="?tab=departments">Departments</a>
            <a class="btn btn-ghost" href="?tab=designations">Designations</a>
        </div>
    </div>
    <div class="module-tabs">
        <a class="<?= $activeTab === 'employees' ? 'active' : '' ?>" href="?tab=employees">Employees</a>
        <a class="<?= $activeTab === 'departments' ? 'active' : '' ?>" href="?tab=departments">Departments</a>
        <a class="<?= $activeTab === 'designations' ? 'active' : '' ?>" href="?tab=designations">Designations</a>
        <a class="<?= $activeTab === 'permissions' ? 'active' : '' ?>" href="?tab=permissions">Access & Permissions</a>
    </div>
</div>

<?php if ($activeTab === 'employees'): ?>
<div class="table-wrap" style="margin-top:18px;">
    <div class="section-head section-head-tight">
        <div>
            <h3>Employees</h3>
            <div class="kpi-note">Employee ID, department, designation, joining date, state and payroll profile in one list.</div>
        </div>
    </div>
    <div class="employee-table-shell">
    <table id="employees-table" class="employee-admin-table">
        <tr>
            <th class="checkbox-col"><span class="row-check"></span></th>
            <th><span class="sortable">Employee ID</span></th>
            <th><span class="sortable">Employee Name</span></th>
            <th><span class="sortable">Department</span></th>
            <th><span class="sortable">Designation</span></th>
            <th><span class="sortable">Date Of Joining</span></th>
            <th><span class="sortable">Tags</span></th>
            <th>Action</th>
        </tr>
        <?php foreach ($employees as $employee): ?>
            <?php $gross = $employee['basic_salary'] + $employee['hra'] + $employee['conveyance'] + $employee['medical_allowance'] + $employee['special_allowance'] + $employee['other_allowance'] + $employee['monthly_bonus']; ?>
        <tr>
            <td class="checkbox-col"><span class="row-check"></span></td>
            <td><?= e($employee['employee_code']) ?></td>
            <td><?= e(strtoupper($employee['full_name'])) ?><div class="small"><?= e($employee['email'] ?: $employee['phone'] ?: 'No contact info') ?></div></td>
            <td><?= e(strtoupper($employee['department_name'] ?: 'Unassigned')) ?></td>
            <td><?= e(strtoupper($employee['designation'] ?: 'Unassigned')) ?></td>
            <td><?= e($employee['joining_date'] ? date('d M Y', strtotime($employee['joining_date'])) : '-') ?><div class="small"><?= e($employee['work_state'] ?: 'No state assigned') ?></div></td>
            <td><span class="status-dot-tag <?= strtolower($employee['status']) === 'active' ? 'is-active' : 'is-inactive' ?>"><?= e($employee['status']) ?></span></td>
            <td class="employee-action-cell">
                <button type="button" class="row-menu-btn" title="Actions" aria-label="Actions" data-row-menu-toggle>
                    <span></span><span></span><span></span>
                </button>
                <div class="row-action-menu" data-row-menu>
                    <button
                        type="button"
                        class="row-action-item"
                        data-edit-employee
                        data-id="<?= e((string)$employee['id']) ?>"
                        data-employee_code="<?= e($employee['employee_code']) ?>"
                        data-full_name="<?= e($employee['full_name']) ?>"
                        data-email="<?= e($employee['email']) ?>"
                        data-phone="<?= e($employee['phone']) ?>"
                        data-role="<?= e($employee['role']) ?>"
                        data-status="<?= e($employee['status']) ?>"
                        data-department_id="<?= e((string)$employee['department_id']) ?>"
                        data-designation="<?= e($employee['designation']) ?>"
                        data-joining_date="<?= e((string)$employee['joining_date']) ?>"
                        data-work_state="<?= e($employee['work_state']) ?>"
                        data-basic_salary="<?= e((string)$employee['basic_salary']) ?>"
                        data-hra="<?= e((string)$employee['hra']) ?>"
                        data-conveyance="<?= e((string)$employee['conveyance']) ?>"
                        data-medical_allowance="<?= e((string)$employee['medical_allowance']) ?>"
                        data-special_allowance="<?= e((string)$employee['special_allowance']) ?>"
                        data-other_allowance="<?= e((string)$employee['other_allowance']) ?>"
                        data-monthly_bonus="<?= e((string)$employee['monthly_bonus']) ?>"
                    >Edit employee</button>
                    <form action="../actions/delete_employee.php" method="post" class="row-action-form" data-delete-employee-form>
                        <input type="hidden" name="id" value="<?= e((string)$employee['id']) ?>">
                        <input type="hidden" name="full_name" value="<?= e($employee['full_name']) ?>">
                        <button type="submit" class="row-action-item row-action-item-danger">Delete employee</button>
                    </form>
                </div>
                <div class="small"><?= money($gross) ?> | <?= e(ucfirst($employee['role'])) ?></div>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    </div>
</div>

<div class="card" id="add-employee-form" style="margin-top:18px;">
    <div class="section-head section-head-tight">
        <div>
            <h3>Add Employee</h3>
            <div class="kpi-note">Create the employee record and auto-generate a login account in one save.</div>
        </div>
    </div>
    <form class="form-grid" action="../actions/save_employee.php" method="post">
        <div><label>Employee Code</label><input name="employee_code" required></div>
        <div><label>Full Name</label><input name="full_name" required></div>
        <div><label>Email</label><input type="email" name="email"></div>
        <div><label>Phone</label><input name="phone"></div>
        <div><label>Role</label><select name="role"><option value="employee">Employee</option><option value="hr">HR</option><option value="accounts">Accounts</option></select></div>
        <div><label>Department</label><select name="department_id"><option value="">Select Department</option><?php foreach($departments as $department): ?><option value="<?= e((string)$department['id']) ?>"><?= e($department['department_name']) ?></option><?php endforeach; ?></select></div>
        <div><label>Designation</label><select name="designation"><option value="">Select Designation</option><?php foreach($designations as $designation): ?><option value="<?= e($designation['designation_name']) ?>"><?= e($designation['designation_name']) ?></option><?php endforeach; ?></select></div>
        <div><label>Joining Date</label><input type="date" name="joining_date"></div>
        <div><label>State</label><input name="work_state" placeholder="Maharashtra"></div>
        <div><label>Monthly Basic</label><input type="number" step="0.01" name="basic_salary" required></div>
        <div><label>HRA</label><input type="number" step="0.01" name="hra" value="0"></div>
        <div><label>Conveyance</label><input type="number" step="0.01" name="conveyance" value="0"></div>
        <div><label>Medical</label><input type="number" step="0.01" name="medical_allowance" value="0"></div>
        <div><label>Special Allowance</label><input type="number" step="0.01" name="special_allowance" value="0"></div>
        <div><label>Other Allowance</label><input type="number" step="0.01" name="other_allowance" value="0"></div>
        <div><label>Bonus / Incentive</label><input type="number" step="0.01" name="monthly_bonus" value="0"></div>
        <div><label>Default Password</label><input name="default_password" value="employee123"></div>
        <div style="grid-column:1/-1;"><button type="submit">Save Employee</button></div>
    </form>
</div>

<div class="card" id="edit-employee-form" style="margin-top:18px; display:none;">
    <div class="section-head section-head-tight">
        <div>
            <h3>Edit Employee</h3>
            <div class="kpi-note">Update employee profile details, assignments, compensation fields, and access role from the three-dots action menu.</div>
        </div>
    </div>
    <form class="form-grid" action="../actions/update_employee.php" method="post" id="employee-edit-form">
        <input type="hidden" name="id" id="edit-id">
        <div><label>Employee Code</label><input name="employee_code" id="edit-employee-code" required></div>
        <div><label>Full Name</label><input name="full_name" id="edit-full-name" required></div>
        <div><label>Email</label><input type="email" name="email" id="edit-email"></div>
        <div><label>Phone</label><input name="phone" id="edit-phone"></div>
        <div><label>Role</label><select name="role" id="edit-role"><option value="employee">Employee</option><option value="hr">HR</option><option value="accounts">Accounts</option></select></div>
        <div><label>Status</label><select name="status" id="edit-status"><option value="Active">Active</option><option value="Inactive">Inactive</option></select></div>
        <div><label>Department</label><select name="department_id" id="edit-department-id"><option value="">Select Department</option><?php foreach($departments as $department): ?><option value="<?= e((string)$department['id']) ?>"><?= e($department['department_name']) ?></option><?php endforeach; ?></select></div>
        <div><label>Designation</label><select name="designation" id="edit-designation"><option value="">Select Designation</option><?php foreach($designations as $designation): ?><option value="<?= e($designation['designation_name']) ?>"><?= e($designation['designation_name']) ?></option><?php endforeach; ?></select></div>
        <div><label>Joining Date</label><input type="date" name="joining_date" id="edit-joining-date"></div>
        <div><label>State</label><input name="work_state" id="edit-work-state"></div>
        <div><label>Monthly Basic</label><input type="number" step="0.01" name="basic_salary" id="edit-basic-salary" required></div>
        <div><label>HRA</label><input type="number" step="0.01" name="hra" id="edit-hra"></div>
        <div><label>Conveyance</label><input type="number" step="0.01" name="conveyance" id="edit-conveyance"></div>
        <div><label>Medical</label><input type="number" step="0.01" name="medical_allowance" id="edit-medical-allowance"></div>
        <div><label>Special Allowance</label><input type="number" step="0.01" name="special_allowance" id="edit-special-allowance"></div>
        <div><label>Other Allowance</label><input type="number" step="0.01" name="other_allowance" id="edit-other-allowance"></div>
        <div><label>Bonus / Incentive</label><input type="number" step="0.01" name="monthly_bonus" id="edit-monthly-bonus"></div>
        <div style="grid-column:1/-1;" class="actions-row">
            <button type="submit">Update Employee</button>
            <button type="button" class="btn btn-ghost" id="cancel-employee-edit">Cancel</button>
        </div>
    </form>
</div>
<?php elseif ($activeTab === 'departments'): ?>
<div class="grid grid-3" style="margin-top:18px;">
    <?php foreach ($departments as $department): ?>
    <div class="card list-card">
        <p class="eyebrow">Department</p>
        <h3><?= e($department['department_name']) ?></h3>
        <div class="stat" style="font-size:1.8rem;"><?= e((string)($departmentCounts[$department['department_name']] ?? 0)) ?></div>
        <div class="kpi-note">Employees currently mapped to this department.</div>
    </div>
    <?php endforeach; ?>
</div>
<div class="card" style="margin-top:18px;">
    <div class="section-head section-head-tight">
        <div>
            <h3>Add Department</h3>
            <div class="kpi-note">Create a department once, then assign it directly while adding or editing employees.</div>
        </div>
    </div>
    <form class="form-grid" action="../actions/save_department.php" method="post">
        <div><label>Department Name</label><input name="department_name" required></div>
        <div style="align-self:end;"><button type="submit">Save Department</button></div>
    </form>
</div>
<?php elseif ($activeTab === 'designations'): ?>
<div class="grid grid-3" style="margin-top:18px;">
    <?php foreach ($designationCounts as $designation => $count): ?>
    <div class="card list-card">
        <p class="eyebrow">Designation</p>
        <h3><?= e($designation) ?></h3>
        <div class="stat" style="font-size:1.8rem;"><?= e((string)$count) ?></div>
        <div class="kpi-note">Employees assigned to this designation.</div>
    </div>
    <?php endforeach; ?>
</div>
<div class="card" style="margin-top:18px;">
    <div class="section-head section-head-tight">
        <div>
            <h3>Add Designation</h3>
            <div class="kpi-note">Create role titles once and assign them consistently to employees from the employee form.</div>
        </div>
    </div>
    <form class="form-grid" action="../actions/save_designation.php" method="post">
        <div><label>Designation Name</label><input name="designation_name" required></div>
        <div style="align-self:end;"><button type="submit">Save Designation</button></div>
    </form>
</div>
<?php else: ?>
<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <div class="section-head section-head-tight">
            <div>
                <h3>User Access</h3>
                <div class="kpi-note">Every employee save creates a linked login account using the employee code as the username.</div>
            </div>
        </div>
        <div class="feature-list">
            <div class="feature-row"><strong>Default login ID</strong><div class="kpi-note">Employee Code becomes the username automatically.</div></div>
            <div class="feature-row"><strong>Password on onboarding</strong><div class="kpi-note">You set it during employee creation and it is stored securely as a hash.</div></div>
            <div class="feature-row"><strong>Role mapping</strong><div class="kpi-note">Employee, HR, and Accounts roles are supported for access control.</div></div>
        </div>
    </div>
    <div class="card">
        <div class="section-head section-head-tight">
            <div>
                <h3>Attendance Permission</h3>
                <div class="kpi-note">Attendance marking and daily updates continue from the Attendance Desk.</div>
            </div>
        </div>
        <div class="feature-list">
            <div class="feature-row"><strong>Mark daily attendance</strong><div class="kpi-note"><a href="attendance.php">Open Attendance Desk</a> to manage status, in-time, out-time and overtime.</div></div>
            <div class="feature-row"><strong>Biometric import</strong><div class="kpi-note"><a href="biometric_import.php">Upload biometric CSV</a> for bulk punch updates.</div></div>
            <div class="feature-row"><strong>Payroll impact</strong><div class="kpi-note">Attendance directly influences paid days, overtime and payroll processing.</div></div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php if ($activeTab === 'employees'): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggles = Array.from(document.querySelectorAll('[data-row-menu-toggle]'));
    const editButtons = Array.from(document.querySelectorAll('[data-edit-employee]'));
    const deleteForms = Array.from(document.querySelectorAll('[data-delete-employee-form]'));
    const editCard = document.getElementById('edit-employee-form');
    const cancelEditButton = document.getElementById('cancel-employee-edit');

    function closeMenus(exceptMenu) {
        document.querySelectorAll('[data-row-menu]').forEach(function (menu) {
            if (menu !== exceptMenu) {
                menu.classList.remove('open');
            }
        });
    }

    toggles.forEach(function (toggle) {
        toggle.addEventListener('click', function (event) {
            event.stopPropagation();
            const menu = toggle.parentElement.querySelector('[data-row-menu]');
            const shouldOpen = !menu.classList.contains('open');
            closeMenus();
            if (shouldOpen) {
                menu.classList.add('open');
            }
        });
    });

    editButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            closeMenus();
            document.getElementById('edit-id').value = button.dataset.id || '';
            document.getElementById('edit-employee-code').value = button.dataset.employee_code || '';
            document.getElementById('edit-full-name').value = button.dataset.full_name || '';
            document.getElementById('edit-email').value = button.dataset.email || '';
            document.getElementById('edit-phone').value = button.dataset.phone || '';
            document.getElementById('edit-role').value = button.dataset.role || 'employee';
            document.getElementById('edit-status').value = button.dataset.status || 'Active';
            document.getElementById('edit-department-id').value = button.dataset.department_id || '';
            document.getElementById('edit-designation').value = button.dataset.designation || '';
            document.getElementById('edit-joining-date').value = button.dataset.joining_date || '';
            document.getElementById('edit-work-state').value = button.dataset.work_state || '';
            document.getElementById('edit-basic-salary').value = button.dataset.basic_salary || '0';
            document.getElementById('edit-hra').value = button.dataset.hra || '0';
            document.getElementById('edit-conveyance').value = button.dataset.conveyance || '0';
            document.getElementById('edit-medical-allowance').value = button.dataset.medical_allowance || '0';
            document.getElementById('edit-special-allowance').value = button.dataset.special_allowance || '0';
            document.getElementById('edit-other-allowance').value = button.dataset.other_allowance || '0';
            document.getElementById('edit-monthly-bonus').value = button.dataset.monthly_bonus || '0';
            editCard.style.display = 'block';
            editCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    deleteForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const employeeName = form.querySelector('input[name=\"full_name\"]')?.value || 'this employee';
            const confirmed = window.confirm('Delete ' + employeeName + '? This will remove the employee record and related attendance/payroll history.');
            if (!confirmed) {
                event.preventDefault();
            }
        });
    });

    if (cancelEditButton) {
        cancelEditButton.addEventListener('click', function () {
            editCard.style.display = 'none';
        });
    }

    document.addEventListener('click', function () {
        closeMenus();
    });
});
</script>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/layout_bottom.php'; ?>
