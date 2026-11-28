<?php
/**
 * Billing & Finance Reports hub - pharmacy view, restricted to pharmacy money.
 *
 * The pharmacy is entitled to see what the pharmacy billed and collected, not
 * the whole hospital's finances, so this report is scoped to Medicine invoices.
 * The scope is applied inside include/billing_report_helpers.php rather than
 * here, and the engine also derives it from the pharmacist role on its own, so
 * the restriction holds even if a pharmacist reaches a report another way.
 */
session_start();
include 'include/config.php';
require_once __DIR__ . '/../include/report_helpers.php';
require_once __DIR__ . '/../include/billing_report_helpers.php';
$navRole = hms_shop_require();
hms_require_billing_reports('reports.php');

hms_billing_render_report($con, 'hub', $navRole, 'reports', array('mode' => 'only', 'category' => 'Medicine'));
