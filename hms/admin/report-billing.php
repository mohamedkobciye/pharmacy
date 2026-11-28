<?php
/**
 * Billing & Finance Reports hub - administration view.
 *
 * The report itself lives in include/billing_report_helpers.php. Keeping the
 * money maths there (instead of in this file) means the admin copy and the
 * cashier copy of this report can never drift apart or disagree on a total.
 */
session_start();
include 'include/config.php';
require_once __DIR__ . '/../include/report_helpers.php';
require_once __DIR__ . '/../include/billing_report_helpers.php';
hms_require_role('admin', 'logout.php');
/* Manager is an administrator without the money reports - see hms_admin_equivalent_roles(). */
hms_require_billing_reports('reports.php');

hms_billing_render_report($con, 'hub', 'admin', 'reports');
