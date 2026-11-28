<?php
session_start();
include 'include/config.php';
/* Pharmacy edition: counter, stock and expiry at a glance. */
if (hms_is_pharmacy()) {
    require_once __DIR__ . '/../include/pharmacy_dashboard.php';
    hms_pr_dashboard($con, hms_shop_require());
    exit;
}
hms_require_role('pharmacist', 'logout.php');

$staffName = hms_current_user_name($con, 'pharmacist');
$stats = array(
    'medicines' => hms_table_exists($con, 'medicines') ? (int) hms_scalar($con, 'SELECT COUNT(*) FROM medicines') : 0,
    'low_stock' => hms_table_exists($con, 'medicines') ? (int) hms_scalar($con, 'SELECT COUNT(*) FROM medicines WHERE stock_quantity <= reorder_level') : 0,
    'suppliers' => hms_table_exists($con, 'suppliers') ? (int) hms_scalar($con, 'SELECT COUNT(*) FROM suppliers') : 0,
    'pending_bills' => hms_table_exists($con, 'invoices') ? (int) hms_scalar($con, 'SELECT COUNT(DISTINCT i.id) FROM invoices i JOIN invoice_items ii ON ii.invoice_id=i.id AND ii.item_type="Medicine" WHERE i.status="Pending"') : 0
);

hms_layout_header('Pharmacy Dashboard', 'pharmacist', 'dashboard');
?>
<div class="hms-page-title">
    <div>
        <h1>Welcome, <?php echo hms_e($staffName); ?></h1>
        <p class="text-muted mb-0">Pharmacy Dashboard</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="hms-card hms-stat">
            <span class="icon"><i class="bi bi-capsule"></i></span>
            <div class="value"><?php echo hms_e($stats['medicines']); ?></div>
            <div class="label">Total Medicines</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="hms-card hms-stat">
            <span class="icon"><i class="bi bi-exclamation-triangle"></i></span>
            <div class="value"><?php echo hms_e($stats['low_stock']); ?></div>
            <div class="label">Low Stock Items</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="hms-card hms-stat">
            <span class="icon"><i class="bi bi-truck"></i></span>
            <div class="value"><?php echo hms_e($stats['suppliers']); ?></div>
            <div class="label">Suppliers</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="hms-card hms-stat">
            <span class="icon"><i class="bi bi-receipt"></i></span>
            <div class="value"><?php echo hms_e($stats['pending_bills']); ?></div>
            <div class="label">Pending Pharmacy Bills</div>
        </div>
    </div>
</div>

<div class="hms-card p-4">
    <div class="d-flex flex-column flex-md-row justify-content-between gap-2 align-items-md-center">
        <div><h2 class="h5 mb-1">Prescription Queue</h2><p class="text-muted mb-0">Doctor prescriptions arrive here. Pharmacy receives the medicine payment, then dispenses the paid prescription.</p></div>
        <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="medicine-payments.php"><i class="bi bi-cash-coin me-1"></i>Billing & Payments</a><a class="btn btn-primary" href="prescriptions.php"><i class="bi bi-prescription2 me-1"></i>Prescription Queue</a></div>
    </div>
</div>
<?php hms_layout_footer(); ?>