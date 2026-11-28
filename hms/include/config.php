<?php
require_once __DIR__ . '/hms_helpers.php';
hms_register_error_handlers();

/*
 * Per-server settings live in config.local.php, which is NOT part of the
 * deployable package - each machine keeps its own copy (see
 * config.local.sample.php). It defines the database credentials and
 * HMS_DEBUG. If the file is missing, the safe defaults below apply:
 * debugging off, so a public server never prints internal error detail.
 */
$hmsLocalConfig = __DIR__ . '/config.local.php';
if (is_file($hmsLocalConfig)) {
    require_once $hmsLocalConfig;
}

/* Show raw technical errors in the browser? Development only. */
if (!defined('HMS_DEBUG')) {
    define('HMS_DEBUG', false);
}

if (!defined('DB_SERVER')) {
    define('DB_SERVER', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    define('DB_NAME', 'hms');
}

$con = mysqli_connect(DB_SERVER, DB_USER, DB_PASS, DB_NAME);

if (!$con) {
    hms_render_error_alert('Database connection failed', 'The system cannot connect to the database. Please make sure MySQL is running and the hms database exists, then try again.', 503);
}

mysqli_set_charset($con, 'utf8mb4');

require_once __DIR__ . '/workflow_bootstrap.php';

/* Investigations and procedures: modality catalogue, ordering and billing. */
require_once __DIR__ . '/investigation_helpers.php';
require_once __DIR__ . '/investigation_bootstrap.php';

/* Pharmacy: price list, billing at the pharmacy counter and dispensing. */
require_once __DIR__ . '/pharmacy_helpers.php';
require_once __DIR__ . '/pharmacy_bootstrap.php';

/* Laboratory: structured result templates (reference ranges, automatic
   Low/Normal/High and Normal/Abnormal flags) behind the lab's own forms. */
require_once __DIR__ . '/lab_template_helpers.php';
require_once __DIR__ . '/lab_template_bootstrap.php';

/* Inpatient: wards, rooms, beds and the nursing module. */
/* Receipts, payer phone, discounts and waivers - loaded after the module
   helpers because it builds on hms_invoice_paid_amount() and friends. */
require_once __DIR__ . '/billing_adjust_helpers.php';

/* Pharmacy edition: counter sales, receiving stock, adjustments, expiry. */
require_once __DIR__ . '/pharmacy_shop.php';
try {
    hms_shop_bootstrap($con);
} catch (Throwable $e) {
    error_log('[HMS] Pharmacy edition migration deferred: ' . $e->getMessage());
}
require_once __DIR__ . '/inpatient_helpers.php';
require_once __DIR__ . '/inpatient_bootstrap.php';

/* Inpatient: the Patient Admission Form - opened by the doctor from the
   Outpatient Form's "To Admit: Yes", completed by nurse and doctor. */
require_once __DIR__ . '/admission_form_helpers.php';

/* Inpatient: Initial Assessment and Doctor's Plan of Care, filled after
   admission and readable by the nurse. */
require_once __DIR__ . '/assessment_helpers.php';

/* Clinic edition: an inpatient page reached by URL goes back to the dashboard. */
hms_guard_inpatient_page();
?>
