<?php
session_start();
include 'include/config.php';
require_once __DIR__ . '/../include/report_helpers.php';

/* Pharmacy edition: stock on hand with batches, expiry and value. */
if (hms_is_pharmacy()) {
    require_once __DIR__ . '/../include/pharmacy_reports.php';
    $navRole = hms_shop_require();
    hms_pr_stock($con, $navRole);
    exit;
}

hms_require_role('pharmacist','logout.php');

$columns = array('name' => 'Medicine','generic_name' => 'Generic','unit' => 'Unit','stock_quantity' => 'Stock','reorder_level' => 'Reorder','sale_price' => 'Price');
$rows = hms_fetch_all($con, 'SELECT name,generic_name,unit,stock_quantity,reorder_level,sale_price FROM medicines ORDER BY name LIMIT 2000');
if (isset($_GET['format']) && $_GET['format'] === 'excel') {
    hms_report_excel('medicine-stock-report.xls', 'Medicine Stock Report', $columns, $rows);
}
hms_report_page('Medicine Stock Report', 'Current pharmacy stock, reorder levels and sale prices.', 'pharmacist', 'reports', '?format=excel');
hms_report_table($columns, $rows, 'No records found.');
hms_report_end('?format=excel');
?>
