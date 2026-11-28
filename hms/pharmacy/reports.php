<?php
session_start();
include 'include/config.php';
require_once __DIR__ . '/../include/report_helpers.php';
/* Pharmacy edition: its own report hub (stock, expiry, sales, money). */
if (hms_is_pharmacy()) {
    require_once __DIR__ . '/../include/pharmacy_reports.php';
    hms_pr_hub(hms_shop_require());
    exit;
}
hms_require_role('pharmacist','logout.php');
hms_layout_header('Pharmacy Reports','pharmacist','reports');
?>
<style>
.report-hub-card{transition:.18s ease;border:1px solid #d3ebe4}
.report-hub-card:hover{transform:translateY(-3px);box-shadow:0 18px 40px rgba(5,59,58,.12);border-color:#0f8a7e}
.hms-stat-icon{width:48px;height:48px;border-radius:13px;background:#dff5ee;color:#0f8a7e;display:flex;align-items:center;justify-content:center;font-size:21px}
</style>
<div class="hms-page-title"><div><h1>Pharmacy Reports</h1><p class="text-muted mb-0">Inventory, dispensing and medicine billing reports for pharmacy operations.</p></div></div>
<div class="row g-4"><div class="col-md-6 col-xl-4"><a href="report-stock.php" class="text-decoration-none"><div class="hms-card h-100 p-4 report-hub-card"><div class="d-flex align-items-center gap-3"><div class="hms-stat-icon"><i class="bi bi-capsule"></i></div><div><h2 class="h5 mb-1">Medicine Stock</h2><p class="text-muted mb-0 small">Current medicine inventory</p></div></div><div class="mt-3 small fw-semibold text-primary">Open report <i class="bi bi-arrow-right ms-1"></i></div></div></a></div><div class="col-md-6 col-xl-4"><a href="report-dispensing.php" class="text-decoration-none"><div class="hms-card h-100 p-4 report-hub-card"><div class="d-flex align-items-center gap-3"><div class="hms-stat-icon"><i class="bi bi-box-seam"></i></div><div><h2 class="h5 mb-1">Dispensing</h2><p class="text-muted mb-0 small">Dispensed prescriptions</p></div></div><div class="mt-3 small fw-semibold text-primary">Open report <i class="bi bi-arrow-right ms-1"></i></div></div></a></div><div class="col-md-6 col-xl-4"><a href="report-billing.php" class="text-decoration-none"><div class="hms-card h-100 p-4 report-hub-card"><div class="d-flex align-items-center gap-3"><div class="hms-stat-icon"><i class="bi bi-cash-coin"></i></div><div><h2 class="h5 mb-1">Medicine Billing &amp; Finance</h2><p class="text-muted mb-0 small">Pharmacy invoices, payments and outstanding medicine money</p></div></div><div class="mt-3 small fw-semibold text-primary">Open reports <i class="bi bi-arrow-right ms-1"></i></div></div></a></div></div>
<?php hms_layout_footer(); ?>
