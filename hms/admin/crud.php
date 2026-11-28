<?php
session_start();
include 'include/config.php';

/*
 * Staff roles are read from the roles table rather than a fixed list, so a role
 * created in Roles & Permissions reaches these CRUD screens like a built-in one.
 */
$staffRoleSlugs = hms_staff_role_slugs($con);
$roleHome = array(
    'receptionist' => '../receptionist/dashboard.php',
    'nurse' => '../nurse/dashboard.php',
    'laboratory-technician' => '../lab/dashboard.php',
    'pharmacist' => '../pharmacy/dashboard.php'
);
$currentRole = isset($_SESSION['role']) ? $_SESSION['role'] : '';
$allowedModules = array();

/* Custom roles have no module folder of their own; they go back to the shared workspace. */
foreach ($staffRoleSlugs as $staffRoleSlug) {
    if (!isset($roleHome[$staffRoleSlug])) {
        $roleHome[$staffRoleSlug] = '../staff-workspace.php';
    }
}

if (in_array($currentRole, $staffRoleSlugs, true)) {
    if (empty($_SESSION['login']) || empty($_SESSION['id'])) {
        hms_redirect('../login.php');
    }
    hms_sync_module_permissions($con);
    $allowedModules = hms_staff_allowed_modules($con, $currentRole);
} else {
    hms_require_role('admin', 'logout.php');
    $currentRole = isset($_SESSION['role']) ? $_SESSION['role'] : 'admin';
}

function hms_crud_modules($con)
{
    $modules = hms_crud_modules_base($con);
    /*
     * Pharmacy edition: stock, batch and expiry move only through Receive
     * Stock and Stock Adjustments, which keep the batch ledger in step. Typing
     * a new quantity here would put the shelf count and the ledger out of
     * agreement, so these become read-only columns in this list.
     */
    if (hms_is_pharmacy() && isset($modules['medicines'])) {
        $fields = $modules['medicines']['fields'];
        unset($fields['stock_quantity'], $fields['batch_no'], $fields['expiry_date']);
        $ordered = array();
        foreach ($fields as $key => $meta) {
            $ordered[$key] = $meta;
            if ($key === 'generic_name') {
                $ordered['strength'] = array('label' => 'Strength', 'type' => 'text');
                $ordered['form'] = array('label' => 'Form (tablet, syrup...)', 'type' => 'text');
            }
        }
        $modules['medicines']['fields'] = $ordered;
        $modules['medicines']['description'] = 'Medicine master list and prices. Stock comes in through Receive Stock and is corrected through Stock Adjustments.';
        $modules['medicines']['columns'] = array('name', 'strength', 'sale_price', 'stock_quantity', 'expiry_date', 'reorder_level', 'status');
        $modules['invoices']['description'] = 'Every sale invoice. Sales are made from New Sale; this list is for checking and corrections.';
        /* Counter sales have a customer, not a patient. */
        $invoiceFields = array();
        foreach ($modules['invoices']['fields'] as $key => $meta) {
            if ($key === 'patient_id') {
                $invoiceFields['customer_name'] = array('label' => 'Customer', 'type' => 'text');
                $invoiceFields['customer_phone'] = array('label' => 'Customer Phone', 'type' => 'tel');
                continue;
            }
            $invoiceFields[$key] = $meta;
        }
        $modules['invoices']['fields'] = $invoiceFields;
        $modules['invoices']['columns'] = array('invoice_no', 'customer_name', 'total_amount', 'status', 'invoice_date');
    }
    return $modules;
}

function hms_crud_modules_base($con)
{
    return array(
        'departments' => array(
            'title' => 'Departments',
            'table' => 'departments',
            'active' => 'departments',
            'description' => 'Manage clinical and operational departments.',
            'fields' => array(
                'code' => array('label' => 'Code', 'type' => 'text'),
                'name' => array('label' => 'Department Name', 'type' => 'text', 'required' => true),
                'description' => array('label' => 'Description', 'type' => 'textarea'),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Active' => 'Active', 'Inactive' => 'Inactive'), 'required' => true)
            ),
            'columns' => array('code', 'name', 'status', 'created_at')
        ),
        'staff' => array(
            'title' => 'Staff Management',
            'table' => 'staff',
            'active' => 'staff',
            'description' => 'Manage employees, roles, departments, login names, and employment status.',
            'fields' => array(
                'employee_id' => array('label' => 'Employee ID', 'type' => 'auto', 'prefix' => 'EMP-', 'pad' => 5),
                // 'employee_id' => array('label' => 'Employee ID', 'type' => 'text', 'required' => true),
                'first_name' => array('label' => 'First Name', 'type' => 'text', 'required' => true),
                'middle_name' => array('label' => 'Middle Name', 'type' => 'text'),
                'last_name' => array('label' => 'Last Name', 'type' => 'text', 'required' => true),
                'gender' => array('label' => 'Gender', 'type' => 'select', 'options' => array('' => 'Choose...', 'Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other')),
                'dob' => array('label' => 'DOB', 'type' => 'date'),
                'phone' => array('label' => 'Phone', 'type' => 'tel'),
                'email' => array('label' => 'Email', 'type' => 'email'),
                'address' => array('label' => 'Address', 'type' => 'textarea'),
                // 'department_id' => array('label' => 'Department', 'type' => 'select', 'options_callback' => 'departments'),
                // 'role_id' => array('label' => 'Role', 'type' => 'select', 'options_callback' => 'roles'),
                // 'username' => array('label' => 'Username', 'type' => 'text'),
                // 'password' => array('label' => 'Password', 'type' => 'password'),
                'department_id' => array('label' => 'Department', 'type' => 'select', 'options_callback' => 'departments', 'required' => true),
                'role_id' => array('label' => 'Role', 'type' => 'select', 'options_callback' => 'roles', 'required' => true),
                'username' => array('label' => 'Username', 'type' => 'text', 'required' => true),
                'password' => array('label' => 'Password', 'type' => 'password', 'required' => true),
                'photo' => array('label' => 'Photo Path', 'type' => 'text'),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Active' => 'Active', 'Inactive' => 'Inactive'), 'required' => true),
                'joining_date' => array('label' => 'Joining Date', 'type' => 'date')
            ),
            'columns' => array('employee_id', 'first_name', 'last_name', 'phone', 'email', 'status')
        ),
        'medicine_categories' => array(
            'title' => 'Medicine Categories',
            'table' => 'medicine_categories',
            'active' => 'pharmacy',
            'description' => 'Classify medicines for pharmacy inventory.',
            'fields' => array(
                'name' => array('label' => 'Name', 'type' => 'text', 'required' => true),
                'description' => array('label' => 'Description', 'type' => 'textarea'),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Active' => 'Active', 'Inactive' => 'Inactive'), 'required' => true)
            ),
            'columns' => array('name', 'status', 'created_at')
        ),
        'medicines' => array(
            'title' => 'Medicines',
            'table' => 'medicines',
            'active' => 'medicine-stock',
            'description' => 'Manage medicine master data, stock, batch, expiry, and pricing.',
            'fields' => array(
                'category_id' => array('label' => 'Category', 'type' => 'select', 'options_callback' => 'medicine_categories'),
                'name' => array('label' => 'Medicine Name', 'type' => 'text', 'required' => true),
                'generic_name' => array('label' => 'Generic Name', 'type' => 'text'),
                'batch_no' => array('label' => 'Batch No', 'type' => 'text'),
                'expiry_date' => array('label' => 'Expiry Date', 'type' => 'date'),
                'unit' => array('label' => 'Unit', 'type' => 'text'),
                'purchase_price' => array('label' => 'Purchase Price', 'type' => 'number'),
                'sale_price' => array('label' => 'Sale Price', 'type' => 'number'),
                'stock_quantity' => array('label' => 'Stock Quantity', 'type' => 'number'),
                'reorder_level' => array('label' => 'Reorder Level', 'type' => 'number'),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Active' => 'Active', 'Inactive' => 'Inactive'), 'required' => true)
            ),
            'columns' => array('name', 'generic_name', 'batch_no', 'expiry_date', 'stock_quantity', 'reorder_level', 'status')
        ),
        /* (pharmacy edition adjusts this module below - see hms_crud_modules) */
        'suppliers' => array(
            'title' => 'Suppliers',
            'table' => 'suppliers',
            'active' => 'suppliers',
            'description' => 'Manage pharmacy suppliers and purchasing contacts.',
            'fields' => array(
                'name' => array('label' => 'Supplier Name', 'type' => 'text', 'required' => true),
                'phone' => array('label' => 'Phone', 'type' => 'tel'),
                'email' => array('label' => 'Email', 'type' => 'email'),
                'address' => array('label' => 'Address', 'type' => 'textarea'),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Active' => 'Active', 'Inactive' => 'Inactive'), 'required' => true)
            ),
            'columns' => array('name', 'phone', 'email', 'status', 'created_at')
        ),
        'lab_categories' => array(
            'title' => 'Lab Categories',
            'table' => 'lab_categories',
            'active' => 'laboratory',
            'description' => 'Manage laboratory test categories.',
            'fields' => array(
                'name' => array('label' => 'Name', 'type' => 'text', 'required' => true),
                'description' => array('label' => 'Description', 'type' => 'textarea'),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Active' => 'Active', 'Inactive' => 'Inactive'), 'required' => true)
            ),
            'columns' => array('name', 'status', 'created_at')
        ),
        'lab_tests' => array(
            'title' => 'Lab Tests',
            'table' => 'lab_tests',
            'active' => 'laboratory',
            'description' => 'Manage laboratory tests, prices, samples, and reference ranges.',
            'fields' => array(
                'category_id' => array('label' => 'Category', 'type' => 'select', 'options_callback' => 'lab_categories'),
                'name' => array('label' => 'Test Name', 'type' => 'text', 'required' => true),
                'price' => array('label' => 'Price', 'type' => 'number'),
                'sample_type' => array('label' => 'Sample Type', 'type' => 'text'),
                'normal_range' => array('label' => 'Normal Range', 'type' => 'text'),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Active' => 'Active', 'Inactive' => 'Inactive'), 'required' => true)
            ),
            'columns' => array('name', 'price', 'sample_type', 'normal_range', 'status')
        ),
        'wards' => array(
            'title' => 'Wards',
            'table' => 'wards',
            'active' => 'inpatient',
            'description' => 'Manage inpatient wards and their basic configuration.',
            'fields' => array(
                'name' => array('label' => 'Ward Name', 'type' => 'text', 'required' => true),
                'code' => array('label' => 'Code', 'type' => 'text'),
                'gender_type' => array('label' => 'Gender', 'type' => 'select', 'options' => array('Mixed' => 'Mixed', 'Male' => 'Male', 'Female' => 'Female'), 'required' => true),
                'floor' => array('label' => 'Floor', 'type' => 'text'),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Active' => 'Active', 'Inactive' => 'Inactive'), 'required' => true)
            ),
            'columns' => array('name', 'code', 'gender_type', 'floor', 'status', 'created_at')
        ),
        'rooms' => array(
            'title' => 'Rooms',
            'table' => 'rooms',
            'active' => 'admissions',
            'description' => 'Manage admission rooms and daily rates.',
            'fields' => array(
                'room_no' => array('label' => 'Room No', 'type' => 'text', 'required' => true),
                'ward_id' => array('label' => 'Ward', 'type' => 'select', 'options_callback' => 'wards'),
                'room_type' => array('label' => 'Room Type', 'type' => 'text'),
                'floor' => array('label' => 'Floor', 'type' => 'text'),
                'daily_rate' => array('label' => 'Daily Rate', 'type' => 'number'),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Active' => 'Active', 'Inactive' => 'Inactive'), 'required' => true)
            ),
            'columns' => array('room_no', 'room_type', 'floor', 'daily_rate', 'status')
        ),
        'invoices' => array(
            'title' => 'Invoices',
            'table' => 'invoices',
            'active' => 'billing',
            'description' => !hms_inpatient_enabled() ? 'Manage automatic invoices for consultations, investigations, medicines and other services.' : 'Manage automatic invoices for consultations, laboratory, medicines, admissions, and other services.',
            'fields' => array(
                /* Every other invoice in the system (consultation, lab,
                   pharmacy, admission, investigation) is numbered by
                   hms_generate_invoice_no() - this manual-entry screen used
                   to be the one place a number could be typed by hand
                   (and could collide or drift from that format). It is now
                   generated the same way as everywhere else. */
                'invoice_no' => array('label' => 'Invoice No', 'type' => 'auto', 'mode' => 'invoice_no', 'prefix' => 'INV'),
                'patient_id' => array('label' => 'Patient ID', 'type' => 'number'),
                'subtotal' => array('label' => 'Subtotal', 'type' => 'number'),
                'discount' => array('label' => 'Discount', 'type' => 'number'),
                'tax' => array('label' => 'Tax', 'type' => 'number'),
                'total_amount' => array('label' => 'Total Amount', 'type' => 'number'),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Pending' => 'Pending', 'Paid' => 'Paid', 'Cancelled' => 'Cancelled'), 'required' => true)
            ),
            'columns' => array('invoice_no', 'patient_id', 'total_amount', 'status', 'invoice_date')
        ),
        'payments' => array(
            'title' => 'Payments',
            'table' => 'payments',
            'active' => 'billing',
            'description' => 'Record payments by cash, Telesom, Somtel or bank account.',
            'fields' => array(
                'invoice_id' => array('label' => 'Invoice ID', 'type' => 'number', 'required' => true),
                'amount' => array('label' => 'Amount', 'type' => 'number', 'required' => true),
                /* One list for the whole app - see hms_payment_methods(). */
                'payment_method' => array('label' => 'Payment Method', 'type' => 'select', 'options' => array_combine(hms_payment_methods(), hms_payment_methods()), 'required' => true),
                'reference_no' => array('label' => 'Reference No', 'type' => 'text')
            ),
            'columns' => array('invoice_id', 'amount', 'payment_method', 'reference_no', 'paid_at')
        ),
        'beds' => array(
            'title' => 'Beds',
            'table' => 'beds',
            'active' => 'admissions',
            'description' => 'Manage ward beds and occupancy status.',
            'fields' => array(
                'room_id' => array('label' => 'Room', 'type' => 'select', 'options_callback' => 'rooms', 'required' => true),
                'bed_no' => array('label' => 'Bed No', 'type' => 'text', 'required' => true),
                'status' => array('label' => 'Status', 'type' => 'select', 'options' => array('Available' => 'Available', 'Occupied' => 'Occupied', 'Maintenance' => 'Maintenance'), 'required' => true)
            ),
            'columns' => array('room_id', 'bed_no', 'status')
        ),
        'settings' => array(
            'title' => 'Settings',
            'table' => 'settings',
            'active' => 'settings',
            'description' => 'Manage ' . hms_facility_word() . ' profile, currency, time zone, and billing defaults.',
            'fields' => array(
                'setting_key' => array('label' => 'Key', 'type' => 'text', 'required' => true),
                'setting_value' => array('label' => 'Value', 'type' => 'textarea'),
                'description' => array('label' => 'Description', 'type' => 'text')
            ),
            'columns' => array('setting_key', 'setting_value', 'description')
        )
    );
}

function hms_crud_options($con, $callback)
{
    $options = array('' => 'Choose...');
    if ($callback === 'roles') {
        // Administrative roles and the legacy standalone cashier role are never
        // offered when creating/editing ordinary staff.
        $rows = hms_fetch_all(
            $con,
            'SELECT id, name FROM roles
             WHERE is_active = 1
               AND slug NOT IN ("admin", "super-admin", "superadmin", "cashier")
             ORDER BY CASE WHEN slug = "pharmacist" THEN 0 ELSE 1 END, name'
        );
        foreach ($rows as $row) {
            $label = $row['name'];
            if (stripos((string)$label, 'pharmac') !== false) {
                $label = hms_is_pharmacy() ? 'Pharmacist (sales & stock)' : 'Pharmacy & Cashier';
            }
            $options[(string)$row['id']] = $label;
        }
        return $options;
    }

    $map = array(
        'departments' => array('departments', 'name'),
        'roles' => array('roles', 'name'),
        'medicine_categories' => array('medicine_categories', 'name'),
        'lab_categories' => array('lab_categories', 'name'),
        'rooms' => array('rooms', 'room_no'),
        'wards' => array('wards', 'name')
    );
    if (!isset($map[$callback]) || !hms_table_exists($con, $map[$callback][0])) {
        return $options;
    }
    $rows = hms_fetch_all($con, 'SELECT id, `' . $map[$callback][1] . '` AS label FROM `' . $map[$callback][0] . '` ORDER BY label ASC');
    foreach ($rows as $row) {
        $options[(string) $row['id']] = $row['label'];
    }
    return $options;
}

// function hms_crud_label($column)
// {
//     return ucwords(str_replace('_', ' ', $column));
// }

function hms_crud_next_id($con, $table)
{
    $row = hms_fetch_one(
        $con,
        'SELECT AUTO_INCREMENT AS next_id FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
        's',
        array($table)
    );
    return $row && $row['next_id'] !== null ? (int) $row['next_id'] : 1;
}

function hms_crud_label($column)
{
    return ucwords(str_replace('_', ' ', $column));
}

function hms_crud_clean_value($field, $config, $existing = null)
{
    // if ($config['type'] === 'password') {
    //     $value =existing[$field];
    //     } isset($_POST[$field]) ? (string) $_POST[$field] : '';
    //     if ($value === '' && $existing !== null) {
    //         return $
    //     return $value === '' ? null : password_hash($value, PASSWORD_DEFAULT);
    // }
    // $value = hms_post($field);

    if ($config['type'] === 'password') {
        $value = isset($_POST[$field]) ? (string) $_POST[$field] : '';
        if ($value === '' && $existing !== null) {
            return $existing[$field];
        }
        return $value === '' ? null : password_hash($value, PASSWORD_DEFAULT);
    }
    if ($config['type'] === 'auto') {
        return $existing !== null ? $existing[$field] : uniqid('TMP-', true);
    }
    $value = hms_post($field);
    if ($value === '') {
        return null;
    }
    if ($config['type'] === 'number') {
        return is_numeric($value) ? $value : 0;
    }
    return $value;
}

/*
 * Staff Management is where a doctor is hired, but the clinical side of the
 * system works off the `doctors` registry: reception's Doctor list, the
 * doctor's queue, consultations, lab orders and admissions are all keyed on
 * doctors.id, and the database enforces it. Saving a staff record with the
 * Doctor role therefore has to keep that registry in step, otherwise the new
 * doctor exists as an employee but cannot be given a single patient.
 *
 * Called after create, edit and delete. Changing someone's role away from
 * Doctor, or setting them Inactive, retires their clinical record instead of
 * deleting it - visits and results already point at it.
 */
function hms_crud_after_staff_save($con, $moduleKey, $recordId)
{
    if ($moduleKey !== 'staff' || (int) $recordId <= 0 || !function_exists('hms_sync_staff_doctor')) {
        return 0;
    }

    return hms_sync_staff_doctor($con, (int) $recordId);
}

/* Says so on screen, so it is obvious the doctor is now bookable. */
function hms_crud_doctor_note($con, $moduleKey, $recordId)
{
    if ($moduleKey !== 'staff' || (int) $recordId <= 0 || !function_exists('hms_doctor_id_for_staff')) {
        return '';
    }
    if (hms_doctor_id_for_staff($con, (int) $recordId) <= 0) {
        return '';
    }

    return ' This doctor can now be selected at reception check-in.';
}

function hms_crud_render_field($con, $field, $config, $value)
{
    $id = 'field_' . $field;
    $required = !empty($config['required']) ? ' required' : '';
    echo '<div class="col-md-6">';
    // echo '<label class="form-label" for="' . hms_e($id) . '">' . hms_e($config['label']) . '</label>';
    $requiredMark = !empty($config['required']) ? ' <span class="text-danger">*</span>' : '';
    echo '<label class="form-label" for="' . hms_e($id) . '">' . hms_e($config['label']) . $requiredMark . '</label>';
    if ($config['type'] === 'textarea') {
        echo '<textarea class="form-control" id="' . hms_e($id) . '" name="' . hms_e($field) . '" rows="3"' . $required . '>' . hms_e($value) . '</textarea>';
    } elseif ($config['type'] === 'select') {
        $options = isset($config['options']) ? $config['options'] : hms_crud_options($con, $config['options_callback']);
        echo '<select class="form-select" id="' . hms_e($id) . '" name="' . hms_e($field) . '"' . $required . '>';
    //     foreach ($options as $optionValue => $label) {
    //         $selected = (string) $value === (string) $optionValue ? ' selected' : '';
    //         echo '<option value="' . hms_e($optionValue) . '"' . $selected . '>' . hms_e($label) . '</option>';
    //     }
    //     echo '</select>';
    // }
       foreach ($options as $optionValue => $label) {
            $selected = (string) $value === (string) $optionValue ? ' selected' : '';
            echo '<option value="' . hms_e($optionValue) . '"' . $selected . '>' . hms_e($label) . '</option>';
        }
        echo '</select>';
    } elseif ($config['type'] === 'auto') {
        $displayValue = ($value !== null && $value !== '' && strpos((string) $value, 'TMP-') !== 0) ? $value : 'Assigned automatically on save';
        echo '<input class="form-control" type="text" value="' . hms_e($displayValue) . '" disabled>';
        echo '<div class="form-text small">System-generated, cannot be edited.</div>';
    }
    
    else {
        $type = in_array($config['type'], array('date', 'email', 'number', 'password', 'tel'), true) ? $config['type'] : 'text';
        $step = $type === 'number' ? ' step="0.01"' : '';
        $displayValue = $type === 'password' ? '' : $value;
        echo '<input class="form-control" id="' . hms_e($id) . '" name="' . hms_e($field) . '" type="' . hms_e($type) . '" value="' . hms_e($displayValue) . '"' . $step . $required . '>';
    }
    echo '</div>';
}

$modules = hms_crud_modules($con);
$moduleKey = hms_get('module', 'departments');

/* Clinic edition: wards, rooms and beds belong to the inpatient side. */
if (!hms_inpatient_enabled() && in_array($moduleKey, array('wards', 'rooms', 'beds'), true)) {
    hms_flash('info', 'Wards, rooms and beds are not part of the ' . hms_facility_word() . ' edition.');
    hms_redirect('dashboard.php');
}
/* Pharmacy edition: no laboratory or clinical departments to manage. */
if (hms_is_pharmacy() && in_array($moduleKey, array('lab_tests', 'lab_categories'), true)) {
    hms_flash('info', 'That list belongs to the hospital and clinic editions. This is a pharmacy system.');
    hms_redirect('dashboard.php');
}

if (!isset($modules[$moduleKey])) {
    http_response_code(404);
    throw new RuntimeException('Unknown module.');
}
$module = $modules[$moduleKey];

/*
 * The Manager role is an administrator in every respect except money. The
 * Billing & Finance reports are already closed to it, but the raw Billing
 * lists here show the same invoice and payment figures one record at a time,
 * so they are closed too - on the page itself rather than only hidden from
 * the sidebar, so a typed URL or an old bookmark is refused as well.
 */
if (in_array($moduleKey, hms_billing_data_modules(), true) && !hms_can_view_billing_reports()) {
    hms_flash('warning', 'Billing and finance information is not part of your access.');
    $fallback = in_array($currentRole, hms_admin_equivalent_roles(), true)
        ? 'dashboard.php'
        : (isset($roleHome[$currentRole]) ? $roleHome[$currentRole] : '../login.php');
    hms_redirect($fallback);
}

if (!in_array($currentRole, array('admin','super-admin','superadmin'), true) && !hms_staff_can($con, $currentRole, $moduleKey . '.view')) {
    hms_flash('danger', 'You do not have permission to view this module.');
    $fallback = isset($roleHome[$currentRole]) ? $roleHome[$currentRole] : '../login.php';
    hms_redirect($fallback);
}

$table = $module['table'];

if (!hms_table_exists($con, $table)) {
    hms_layout_header($module['title'], $currentRole, $module['active']);
    ?>
    <div class="hms-page-title">
        <div>
            <h1><?php echo hms_e($module['title']); ?></h1>
            <p class="text-muted mb-0">The table for this module has not been created yet.</p>
        </div>
        <a class="btn btn-primary" href="apply-hms-extension.php"><i class="bi bi-database-add me-1"></i>Apply Migration</a>
    </div>
    <?php
    hms_layout_footer();
    exit;
}

$action = hms_get('action', 'list');
$id = hms_int(hms_get('id'));
$existing = $id ? hms_fetch_one($con, 'SELECT * FROM `' . $table . '` WHERE id = ?', 'i', array($id)) : null;

$actionPermission = 'view';
if ($action === 'create') $actionPermission = 'create';
elseif ($action === 'edit') $actionPermission = 'edit';
elseif ($action === 'delete') $actionPermission = 'delete';
if (!in_array($currentRole, array('admin','super-admin','superadmin'), true) && !hms_staff_can($con, $currentRole, $moduleKey . '.' . $actionPermission)) {
    hms_flash('danger', 'You do not have permission to perform this action.');
    hms_redirect('crud.php?module=' . urlencode($moduleKey));
}

if ($action === 'delete' && $id) {
    hms_verify_csrf();

    /* Deleting a doctor's employment record must not delete their clinical
       record - consultations, lab requests and admissions all point at it.
       It is retired instead, which takes them off every Doctor list. */
    $retireDoctorId = ($moduleKey === 'staff' && function_exists('hms_doctor_id_for_staff'))
        ? hms_doctor_id_for_staff($con, $id)
        : 0;

    hms_execute($con, 'DELETE FROM `' . $table . '` WHERE id = ?', 'i', array($id));

    if ($retireDoctorId > 0 && hms_column_exists($con, 'doctors', 'status')) {
        hms_execute($con, 'UPDATE doctors SET status = "Inactive", staff_id = NULL WHERE id = ?', 'i', array($retireDoctorId));
    }

    hms_log_audit($con, $currentRole, (int) $_SESSION['id'], $moduleKey . '_deleted', $table, $id, 'Deleted record from ' . $module['title']);
    hms_flash('success', $module['title'] . ' record deleted.');
    hms_redirect('crud.php?module=' . urlencode($moduleKey));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, array('create', 'edit'), true)) {
    hms_verify_csrf();
    $errors = array();
    $data = array();
    foreach ($module['fields'] as $field => $config) {
        $value = hms_crud_clean_value($field, $config, $existing);
        if (!empty($config['required']) && ($value === null || $value === '')) {
            $errors[] = $config['label'] . ' is required.';
        }
        $data[$field] = $value;
    }

    if ($errors) {
        hms_flash('danger', implode(' ', $errors));
        hms_redirect('crud.php?module=' . urlencode($moduleKey) . ($id ? '&action=edit&id=' . $id : '&action=create'));
    }

    $fields = array_keys($data);
    $values = array_values($data);
    $types = str_repeat('s', count($values));

    if ($action === 'edit' && $existing) {
        $sets = array();
        foreach ($fields as $field) {
            $sets[] = '`' . $field . '` = ?';
        }
        $values[] = $id;
        hms_execute($con, 'UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE id = ?', $types . 'i', $values);
        hms_log_audit($con, $currentRole, (int) $_SESSION['id'], $moduleKey . '_updated', $table, $id, 'Updated record in ' . $module['title']);
        hms_crud_after_staff_save($con, $moduleKey, $id);
        hms_flash('success', $module['title'] . ' record updated.' . hms_crud_doctor_note($con, $moduleKey, $id));
    } else {
        // $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        // hms_execute($con, 'INSERT INTO `' . $table . '` (`' . implode('`, `', $fields) . '`) VALUES (' . $placeholders . ')', $types, $values);
        // $newId = mysqli_insert_id($con);
        // hms_log_audit($con, $currentRole, (int) $_SESSION['id'], $moduleKey . '_created', $table, $newId, 'Created record in ' . $module['title']);
       
       
       $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        hms_execute($con, 'INSERT INTO `' . $table . '` (`' . implode('`, `', $fields) . '`) VALUES (' . $placeholders . ')', $types, $values);
        $newId = mysqli_insert_id($con);
        foreach ($module['fields'] as $autoField => $autoConfig) {
            if ($autoConfig['type'] === 'auto') {
                if (isset($autoConfig['mode']) && $autoConfig['mode'] === 'invoice_no') {
                    /* Same generator every other invoice in the system uses
                       (date-based, collision-checked), so a number typed
                       here can never collide with or look different from
                       one raised by consultation, lab, pharmacy, admission
                       or investigation billing. */
                    $autoValue = hms_generate_invoice_no($con, isset($autoConfig['prefix']) ? $autoConfig['prefix'] : 'INV');
                } else {
                    $prefix = isset($autoConfig['prefix']) ? $autoConfig['prefix'] : '';
                    $pad = isset($autoConfig['pad']) ? $autoConfig['pad'] : 5;
                    $autoValue = $prefix . str_pad((string) $newId, $pad, '0', STR_PAD_LEFT);
                }
                hms_execute($con, 'UPDATE `' . $table . '` SET `' . $autoField . '` = ? WHERE id = ?', 'si', array($autoValue, $newId));
            }
        }
        hms_log_audit($con, $currentRole, (int) $_SESSION['id'], $moduleKey . '_created', $table, $newId, 'Created record in ' . $module['title']);
        hms_crud_after_staff_save($con, $moduleKey, $newId);
        hms_flash('success', $module['title'] . ' record created.' . hms_crud_doctor_note($con, $moduleKey, $newId));
    }
    hms_redirect('crud.php?module=' . urlencode($moduleKey));
}

$search = hms_get('q');
$page = max(1, hms_int(hms_get('page', 1)));
$perPageOptions = array(10, 25, 50, 100, 200);
$perPage = hms_int(hms_get('per_page', 10));
if (!in_array($perPage, $perPageOptions, true)) {
    $perPage = 10;
}
$offset = ($page - 1) * $perPage;
$searchColumns = array_merge($module['columns'], array_keys($module['fields']));
$where = '';
$types = '';
$params = array();
if ($search !== '') {
    $parts = array();
    foreach (array_unique($searchColumns) as $column) {
        $parts[] = 'CAST(`' . $column . '` AS CHAR) LIKE ?';
        $types .= 's';
        $params[] = '%' . $search . '%';
    }
    $where = ' WHERE ' . implode(' OR ', $parts);
}

if (hms_get('export') === 'csv') {
    if (!in_array($currentRole, array('admin','super-admin','superadmin'), true) && !hms_staff_can($con, $currentRole, $moduleKey . '.export_csv')) {
        hms_flash('danger', 'You do not have permission to export this module to CSV/Excel.');
        hms_redirect('crud.php?module=' . urlencode($moduleKey));
    }
    $rows = hms_fetch_all($con, 'SELECT * FROM `' . $table . '`' . $where . ' ORDER BY id DESC', $types, $params);
    $exportRows = array();
    foreach ($rows as $row) {
        $exportRows[] = array_map(function ($value) {
            return (string) $value;
        }, array_values($row));
    }
    hms_send_csv($moduleKey . '.csv', $rows ? array_keys($rows[0]) : array('No records'), $exportRows);
}

if (hms_get('export') === 'pdf') {
    if (!in_array($currentRole, array('admin','super-admin','superadmin'), true) && !hms_staff_can($con, $currentRole, $moduleKey . '.export_pdf')) {
        hms_flash('danger', 'You do not have permission to export this module to PDF.');
        hms_redirect('crud.php?module=' . urlencode($moduleKey));
    }
    $rows = hms_fetch_all($con, 'SELECT * FROM `' . $table . '`' . $where . ' ORDER BY id DESC LIMIT 50', $types, $params);
    $lines = array();
    foreach ($rows as $row) {
        $line = array();
        foreach ($module['columns'] as $column) {
            $line[] = hms_crud_label($column) . ': ' . (isset($row[$column]) ? $row[$column] : '');
        }
        $lines[] = implode(' | ', $line);
    }
    hms_send_basic_pdf($moduleKey . '-' . date('Ymd-His') . '.pdf', $module['title'], $lines);
}

$total = (int) hms_scalar($con, 'SELECT COUNT(*) FROM `' . $table . '`' . $where, $types, $params);
$rows = hms_fetch_all(
    $con,
    'SELECT * FROM `' . $table . '`' . $where . ' ORDER BY id DESC LIMIT ? OFFSET ?',
    $types . 'ii',
    array_merge($params, array($perPage, $offset))
);
$totalPages = max(1, (int) ceil($total / $perPage));
$generatedAt = date('Y-m-d H:i');

hms_layout_header($module['title'], $currentRole, $module['active']);
?>
<div class="hms-page-title">
    <div>
        <h1><?php echo hms_e($module['title']); ?></h1>
        <p class="text-muted mb-0"><?php echo hms_e($module['description']); ?></p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($moduleKey === 'medicines') { ?><a class="btn btn-outline-secondary" href="crud.php?module=medicine_categories">Categories</a><?php } ?>
        <?php if ($moduleKey === 'lab_tests') { ?><a class="btn btn-outline-secondary" href="crud.php?module=lab_categories">Categories</a><?php } ?>
        <?php if ($moduleKey === 'rooms') { ?><a class="btn btn-outline-secondary" href="crud.php?module=beds">Beds</a><?php } ?>
        <?php if ($moduleKey === 'invoices') { ?><a class="btn btn-outline-secondary" href="crud.php?module=payments">Payments</a><?php } ?>
        <?php if ($currentRole === 'admin' || hms_staff_can($con, $currentRole, $moduleKey . '.create')) { ?><a class="btn btn-primary" href="crud.php?module=<?php echo hms_e($moduleKey); ?>&action=create"><i class="bi bi-plus-lg me-1"></i>Add New</a><?php } ?>
    </div>
</div>

<div class="hms-report-header hms-print-only">
    <div class="hms-report-brand">
        <div class="d-flex align-items-center gap-3">
            <span class="hms-report-logo"><i class="bi bi-hospital"></i></span>
            <div>
                <h2 class="h4 mb-1"><?php echo hms_e(HMS_BRAND_NAME); ?> System</h2>
                <div class="text-muted"><?php echo hms_e($module['title']); ?> Report</div>
            </div>
        </div>
        <div class="text-end">
            <div class="fw-semibold">Generated Report</div>
            <div class="text-muted small"><?php echo hms_e($generatedAt); ?></div>
        </div>
    </div>
    <div class="hms-report-meta">
        <div class="hms-report-meta-item">
            <span>Module</span>
            <strong><?php echo hms_e($module['title']); ?></strong>
        </div>
        <div class="hms-report-meta-item">
            <span>Total Records</span>
            <strong><?php echo hms_e($total); ?></strong>
        </div>
        <div class="hms-report-meta-item">
            <span>Search Filter</span>
            <strong><?php echo $search !== '' ? hms_e($search) : 'All records'; ?></strong>
        </div>
    </div>
</div>

<?php if (in_array($action, array('create', 'edit'), true)) {
    $formValues = $existing ?: array();
    ?>
    <div class="hms-card p-4 mb-4">
        <h2 class="h5 mb-3"><?php echo $action === 'edit' ? 'Edit' : 'Add'; ?> <?php echo hms_e($module['title']); ?></h2>
        <form method="post" class="row g-3">
            <?php echo hms_csrf_field(); ?>
          <?php foreach ($module['fields'] as $field => $config) {
                $fieldValue = isset($formValues[$field]) ? $formValues[$field] : '';
                if ($config['type'] === 'auto' && $action === 'create') {
                    if (isset($config['mode']) && $config['mode'] === 'invoice_no') {
                        $fieldValue = hms_generate_invoice_no($con, isset($config['prefix']) ? $config['prefix'] : 'INV');
                    } else {
                        $autoPrefix = isset($config['prefix']) ? $config['prefix'] : '';
                        $autoPad = isset($config['pad']) ? $config['pad'] : 5;
                        $fieldValue = $autoPrefix . str_pad((string) hms_crud_next_id($con, $table), $autoPad, '0', STR_PAD_LEFT);
                    }
                }
                hms_crud_render_field($con, $field, $config, $fieldValue);
            } ?>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Save</button>
                <a class="btn btn-outline-secondary" href="crud.php?module=<?php echo hms_e($moduleKey); ?>">Cancel</a>
            </div>
        </form>
    </div>
<?php } ?>

<div class="hms-card p-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
        <form class="d-flex gap-2" method="get">
            <input type="hidden" name="module" value="<?php echo hms_e($moduleKey); ?>">
            <input type="hidden" name="per_page" value="<?php echo (int) $perPage; ?>">
            <input class="form-control" style="min-width: 260px;" type="search" name="q" value="<?php echo hms_e($search); ?>" placeholder="Search...">
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button>
        </form>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($currentRole === 'admin' || hms_staff_can($con, $currentRole, $moduleKey . '.export_csv')) { ?><a class="btn btn-outline-secondary" href="crud.php?module=<?php echo hms_e($moduleKey); ?>&q=<?php echo urlencode($search); ?>&export=csv"><i class="bi bi-filetype-csv me-1"></i>Excel</a><?php } ?>
            <?php if ($currentRole === 'admin' || hms_staff_can($con, $currentRole, $moduleKey . '.export_pdf')) { ?><a class="btn btn-outline-secondary" href="crud.php?module=<?php echo hms_e($moduleKey); ?>&q=<?php echo urlencode($search); ?>&export=pdf"><i class="bi bi-filetype-pdf me-1"></i>PDF</a><?php } ?>
            <?php if ($currentRole === 'admin' || hms_staff_can($con, $currentRole, $moduleKey . '.print')) { ?><button class="btn btn-outline-secondary" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button><?php } ?>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-sortable>
            <thead>
            <tr>
                <th data-sort>#</th>
                <?php foreach ($module['columns'] as $column) { ?><th data-sort><?php echo hms_e(hms_crud_label($column)); ?></th><?php } ?>
                <th class="text-end">Action</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $index => $row) { ?>
                <tr>
                    <td><?php echo hms_e($offset + $index + 1); ?></td>
                    <?php foreach ($module['columns'] as $column) { ?>
                        <td>
                            <?php
                            $value = isset($row[$column]) ? $row[$column] : '';
                            if ($column === 'status') {
                                echo '<span class="badge text-bg-' . ($value === 'Active' || $value === 'Available' ? 'success' : 'secondary') . '">' . hms_e($value) . '</span>';
                            } else {
                                echo hms_e($value);
                            }
                            ?>
                        </td>
                    <?php } ?>
                    <td class="text-end">
                        <?php if ($currentRole === 'admin' || hms_staff_can($con, $currentRole, $moduleKey . '.edit')) { ?><a class="btn btn-sm btn-outline-primary" href="crud.php?module=<?php echo hms_e($moduleKey); ?>&action=edit&id=<?php echo (int) $row['id']; ?>"><i class="bi bi-pencil"></i></a><?php } ?>
                        <?php if ($currentRole === 'admin' || hms_staff_can($con, $currentRole, $moduleKey . '.delete')) { ?>
                        <form class="d-inline" method="post" action="crud.php?module=<?php echo hms_e($moduleKey); ?>&action=delete&id=<?php echo (int) $row['id']; ?>" onsubmit="return confirm('Delete this record?');">
                            <?php echo hms_csrf_field(); ?>
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
                        </form>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            <?php if (!$rows) { ?>
                <tr><td colspan="<?php echo count($module['columns']) + 2; ?>" class="text-center text-muted py-4">No records found.</td></tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-3">
        <div class="d-flex align-items-center gap-3 flex-wrap">
            <div class="text-muted small"><?php echo hms_e($total); ?> records</div>
            <form method="get" class="d-flex align-items-center gap-2 no-print">
                <input type="hidden" name="module" value="<?php echo hms_e($moduleKey); ?>">
                <input type="hidden" name="q" value="<?php echo hms_e($search); ?>">
                <label class="text-muted small mb-0" for="crudPerPage">Show</label>
                <select class="form-select form-select-sm" style="width: auto;" id="crudPerPage" name="per_page" onchange="this.form.submit()">
                    <?php foreach ($perPageOptions as $option) { ?>
                        <option value="<?php echo (int) $option; ?>"<?php echo $option === $perPage ? ' selected' : ''; ?>><?php echo (int) $option; ?></option>
                    <?php } ?>
                </select>
                <span class="text-muted small">per page</span>
            </form>
        </div>
        <nav aria-label="Pagination">
            <ul class="pagination pagination-sm mb-0">
                <?php for ($i = 1; $i <= $totalPages; $i++) { ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="crud.php?module=<?php echo hms_e($moduleKey); ?>&q=<?php echo urlencode($search); ?>&per_page=<?php echo (int) $perPage; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                <?php } ?>
            </ul>
        </nav>
    </div>
</div>
<?php hms_layout_footer(); ?>
