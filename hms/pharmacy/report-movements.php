<?php
/* Pharmacy edition report - body in include/pharmacy_reports.php. */
session_start();
include 'include/config.php';
require_once __DIR__ . '/../include/pharmacy_reports.php';
$navRole = hms_shop_require();
hms_pr_movements($con, $navRole);
