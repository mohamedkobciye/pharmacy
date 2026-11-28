<?php
session_start();
include 'include/config.php';
hms_require_role('admin', 'logout.php');

$migrationFile = __DIR__ . '/../../SQL File/hms_full_extension.sql';

if (isset($_POST['apply'])) {
    hms_verify_csrf();
    if (!is_file($migrationFile)) {
        hms_flash('danger', 'Migration file was not found.');
        hms_redirect('apply-hms-extension.php');
    }

    $sql = file_get_contents($migrationFile);
    if ($sql === false || trim($sql) === '') {
        hms_flash('danger', 'Migration file is empty.');
        hms_redirect('apply-hms-extension.php');
    }

    if (mysqli_multi_query($con, $sql)) {
        do {
            if ($result = mysqli_store_result($con)) {
                mysqli_free_result($result);
            }
        } while (mysqli_more_results($con) && mysqli_next_result($con));
    }

    if (mysqli_errno($con)) {
        hms_flash('danger', 'Migration failed: ' . mysqli_error($con));
    } else {
        hms_log_audit($con, 'admin', (int) $_SESSION['id'], 'hms_extension_applied', 'settings', null, 'Applied full HMS extension migration.');
        hms_flash('success', 'HMS extension migration applied successfully.');
    }
    hms_redirect('apply-hms-extension.php');
}

$requiredTables = array(
    'roles', 'permissions', 'departments', 'staff', 'patients', 'patient_documents',
    'consultations', 'prescription_items', 'medicine_categories', 'medicines',
    'medicine_stock', 'suppliers', 'purchases', 'purchase_items', 'medicine_sales',
    'medicine_sale_items', 'lab_categories', 'lab_tests', 'lab_requests', 'lab_results',
    'invoices', 'invoice_items', 'payments', 'rooms', 'beds', 'admissions',
    'nurse_notes', 'settings'
);

$tableStatus = array();
foreach ($requiredTables as $table) {
    $tableStatus[$table] = hms_table_exists($con, $table);
}

hms_layout_header('Apply HMS Extension', 'admin', 'settings');
?>
<div class="hms-page-title">
    <div>
        <h1>Apply HMS Extension</h1>
        <p class="text-muted mb-0">Create the normalized tables needed by the expanded hospital modules.</p>
    </div>
    <a class="btn btn-outline-secondary" href="dashboard.php"><i class="bi bi-arrow-left me-1"></i>Dashboard</a>
</div>

<div class="hms-card p-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h5 mb-1">Database Migration</h2>
            <div class="text-muted">This runs <code>SQL File/hms_full_extension.sql</code> using safe <code>CREATE TABLE IF NOT EXISTS</code> statements.</div>
        </div>
        <form method="post">
            <?php echo hms_csrf_field(); ?>
            <button class="btn btn-primary" type="submit" name="apply" value="1">
                <i class="bi bi-database-add me-1"></i>Apply Migration
            </button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-sortable>
            <thead>
            <tr>
                <th data-sort>Table</th>
                <th data-sort>Status</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($tableStatus as $table => $exists) { ?>
                <tr>
                    <td class="fw-semibold"><?php echo hms_e($table); ?></td>
                    <td>
                        <?php if ($exists) { ?>
                            <span class="badge text-bg-success">Ready</span>
                        <?php } else { ?>
                            <span class="badge text-bg-warning">Missing</span>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>
<?php hms_layout_footer(); ?>
