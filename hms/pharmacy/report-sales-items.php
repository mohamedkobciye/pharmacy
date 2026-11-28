<?php
/* Pharmacy edition report - body in include/pharmacy_reports.php. */
session_start();
include 'include/config.php';
require_once __DIR__ . '/../include/pharmacy_reports.php';
$navRole = hms_shop_require();
hms_require_billing_reports('reports.php');
hms_pr_sales_items($con, $navRole);
