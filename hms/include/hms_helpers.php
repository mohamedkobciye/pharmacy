<?php
require_once __DIR__ . '/brand.php';
if (!defined('HMS_HELPERS_LOADED')) {
    define('HMS_HELPERS_LOADED', true);

    /* ------------------------------------------------------------------
     * Product edition (see brand.php). One code base, three products:
     *   hospital - outpatient + inpatient (wards, beds, nursing)
     *   clinic   - outpatient only: no admissions, wards, beds or nurse role
     *   pharmacy - a stand-alone pharmacy shop: counter sales, stock,
     *              suppliers and expiry; no patients, doctors or laboratory
     * ------------------------------------------------------------------ */
    function hms_edition()
    {
        $edition = defined('HMS_EDITION') ? (string) HMS_EDITION : 'hospital';
        return in_array($edition, array('hospital', 'clinic', 'pharmacy'), true) ? $edition : 'hospital';
    }

    function hms_is_clinic()
    {
        return hms_edition() === 'clinic';
    }

    function hms_is_pharmacy()
    {
        return hms_edition() === 'pharmacy';
    }

    function hms_inpatient_enabled()
    {
        return hms_edition() === 'hospital';
    }

    /** Patients, doctors, laboratory - everything a stand-alone pharmacy lacks. */
    function hms_clinical_enabled()
    {
        return !hms_is_pharmacy();
    }

    /** The word staff and customers see for the business. */
    function hms_facility_word($capital = false)
    {
        $words = array('hospital' => 'hospital', 'clinic' => 'clinic', 'pharmacy' => 'pharmacy');
        $word = $words[hms_edition()];
        return $capital ? ucfirst($word) : $word;
    }

    /** Permission modules that only exist in the hospital edition. */
    function hms_inpatient_permission_modules()
    {
        return array('admission_requests', 'admission_payments', 'inpatient', 'nursing', 'nursing_medication',
            'inpatient_wards', 'inpatient_beds', 'inpatient_discharge', 'wards', 'rooms', 'beds');
    }

    /** The only permission modules a stand-alone pharmacy has. */
    function hms_pharmacy_permission_modules()
    {
        return array('pharmacy_price_list', 'medicines', 'medicine_categories', 'suppliers',
            'billing_discounts', 'invoices', 'payments',
            'reports_pharmacy', 'reports_billing', 'reports_revenue',
            'staff', 'audit_logs', 'notifications', 'settings');
    }

    /** Staff roles that only make sense where there are patients and doctors. */
    function hms_clinical_role_slugs()
    {
        return array('receptionist', 'doctor', 'laboratory-technician', 'nurse', 'cashier');
    }

    /**
     * Pages that belong to the inpatient side, keyed "folder/file.php". In the
     * clinic edition hms_guard_inpatient_page() sends anyone who reaches one
     * - an old bookmark, a typed URL - back to their own dashboard, so hiding
     * the menu entry is not the only thing standing in the way.
     */
    function hms_inpatient_pages()
    {
        return array(
            'admin/inpatient-dashboard.php', 'admin/report-admissions.php',
            'doctor/admission-form.php', 'doctor/admission-form-print.php', 'doctor/admission-forms.php',
            'doctor/admission-request.php', 'doctor/initial-assessment.php', 'doctor/initial-assessment-print.php',
            'receptionist/admission-payments.php', 'receptionist/inpatient-admit.php',
            'cashier/admission-payments.php',
            'nurse/*'
        );
    }

    /**
     * Pages a stand-alone pharmacy does not have: every clinical folder, the
     * patient portal, the clinical admin screens and the pharmacy's own
     * doctor-prescription queue (there are no doctors to send one).
     */
    function hms_clinical_pages()
    {
        return array(
            'doctor/*', 'receptionist/*', 'lab/*', 'laboratory-technician/*', 'nurse/*', 'cashier/*',
            'admin/manage-patient.php', 'admin/register-patient.php', 'admin/edit-patient.php', 'admin/view-patient.php',
            'admin/patient-search.php', 'admin/appointment-history.php', 'admin/export-appointments.php',
            'admin/doctor-availability.php', 'admin/manage-doctors.php', 'admin/add-doctor.php', 'admin/edit-doctor.php',
            'admin/doctor-specilization.php', 'admin/edit-doctor-specialization.php', 'admin/doctor-logs.php',
            'admin/investigation-catalog.php', 'admin/lab-templates.php', 'admin/report-requests.php',
            'admin/report-patient-record.php', 'admin/report-patients.php', 'admin/inpatient-dashboard.php',
            'admin/report-admissions.php', 'admin/between-dates-reports.php', 'admin/betweendates-detailsreports.php',
            'admin/manage-users.php', 'admin/user-logs.php', 'admin/registration.php',
            'pharmacy/billing.php', 'pharmacy/bill.php', 'pharmacy/prescriptions.php', 'pharmacy/medicine-payments.php',
            'pharmacy/medicine-invoice.php', 'pharmacy/report-dispensing.php', 'pharmacist/report-dispensing.php',
            'hms/dashboard.php', 'hms/appointment-history.php', 'hms/book-appointment.php', 'hms/manage-medhistory.php',
            'hms/view-medhistory.php', 'hms/registration.php', 'hms/edit-profile.php', 'hms/change-emaild.php',
            'hms/change-password.php', 'hms/prescription-download.php', 'hms/get_doctor.php', 'hms/check_availability.php',
            'hms/forgot-password.php', 'hms/reset-password.php'
        );
    }

    /** Sends a page the current edition does not have back to somewhere useful. */
    function hms_guard_inpatient_page()
    {
        if (hms_inpatient_enabled() || PHP_SAPI === 'cli') {
            return;
        }
        $script = isset($_SERVER['SCRIPT_FILENAME']) ? str_replace('\\', '/', (string) $_SERVER['SCRIPT_FILENAME']) : '';
        if ($script === '') {
            return;
        }
        $file = basename($script);
        $folder = basename(dirname($script));
        $key = $folder . '/' . $file;

        $blocked = hms_inpatient_pages();
        $message = 'Admissions, wards and beds are not part of the clinic edition. This is an outpatient clinic system.';
        if (hms_is_pharmacy()) {
            $blocked = array_merge($blocked, hms_clinical_pages());
            $message = 'That screen belongs to the hospital and clinic editions. This is a pharmacy system.';
        }

        foreach ($blocked as $page) {
            if ($page === $key || $page === $folder . '/*') {
                hms_flash('info', $message);
                if ($folder === 'hms') {
                    $target = 'login.php';
                } elseif (substr($page, -2) === '/*') {
                    $target = '../login.php';        /* a whole role folder this edition lacks */
                } else {
                    $target = 'dashboard.php';
                }
                header('Location: ' . $target);
                exit;
            }
        }
    }

    function hms_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    function hms_post($key, $default = '')
    {
        return isset($_POST[$key]) ? trim((string) $_POST[$key]) : $default;
    }

    function hms_get($key, $default = '')
    {
        return isset($_GET[$key]) ? trim((string) $_GET[$key]) : $default;
    }

    function hms_int($value)
    {
        return filter_var($value, FILTER_VALIDATE_INT) !== false ? (int) $value : 0;
    }

    function hms_redirect($location)
    {
        header('Location: ' . $location);
        exit;
    }

    /**
     * Roles that get the whole administration surface.
     *
     * "manager" is an administrator in every respect except money: it is listed
     * here so it passes every admin page and permission check, and is then
     * refused by hms_require_billing_reports() on the finance reports alone.
     */
    /**
     * Roles that may REACH the admin area. Manager is one of them: it runs the
     * hospital day to day, so it keeps the admin folder and the admin menu.
     * This is about routing, not about what it may actually do.
     */
    function hms_admin_equivalent_roles()
    {
        return array('admin', 'super-admin', 'superadmin', 'manager');
    }

    /**
     * Roles that answer yes to every permission question without one being
     * asked. Manager is deliberately NOT here: it reaches the admin area but
     * each screen is granted or withheld from Roles & Permissions, which is
     * what lets the super administrator restrict it.
     */
    function hms_unrestricted_roles()
    {
        return array('admin', 'super-admin', 'superadmin');
    }

    /** True when the signed-in role answers yes to everything. */
    function hms_is_unrestricted($role = null)
    {
        if ($role === null) {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
        }
        return in_array((string) $role, hms_unrestricted_roles(), true);
    }

    /** Roles that may open the Billing & Finance reports. */
    function hms_role_sees_billing_reports($role)
    {
        /*
         * Who is not allowed to see hospital money.
         *
         * Manager is an administrator in every respect except this. Reception
         * takes consultation, investigation and admission payments and prints
         * the receipts, but the takings themselves are not theirs to read -
         * that belongs with the pharmacy counter and the administrators.
         */
        return !in_array((string) $role, array('manager', 'receptionist'), true);
    }

    /** True when the signed-in user may open the Billing & Finance reports. */
    function hms_can_view_billing_reports()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        return hms_role_sees_billing_reports(isset($_SESSION['role']) ? $_SESSION['role'] : '');
    }

    /**
     * The admin data modules that show money a row at a time.
     *
     * Closing the Billing & Finance reports is only half the job: the raw
     * Billing lists behind Staff Management's CRUD screens show the same
     * invoice and payment figures, just one record per line. A role that is
     * not allowed to see the reports is not allowed to see these either.
     */
    function hms_billing_data_modules()
    {
        return array('invoices', 'payments');
    }

    /**
     * Gate for the Billing & Finance report pages. Applied on the pages
     * themselves, not just by hiding their links, so the restriction holds
     * against a typed URL or an old bookmark.
     */
    function hms_require_billing_reports($redirect = 'reports.php')
    {
        if (!hms_can_view_billing_reports()) {
            hms_flash('warning', 'Billing and finance reports are not part of your access.');
            hms_redirect($redirect);
        }
    }

    function hms_require_role($role, $redirect = 'logout.php')
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['id'])) {
            hms_redirect($redirect);
        }
        if (isset($_SESSION['role'])) {
            $sessionRole = (string) $_SESSION['role'];
            $isSuperAdmin = in_array($sessionRole, hms_admin_equivalent_roles(), true);
            if ($role === 'admin' && $isSuperAdmin) {
                return true;
            }
            if ($sessionRole !== $role) {
                hms_redirect($redirect);
            }
            return true;
        }

        $path = isset($_SERVER['PHP_SELF']) ? str_replace('\\', '/', $_SERVER['PHP_SELF']) : '';
        $legacyOk = false;
        if ($role === 'doctor') {
            $legacyOk = !empty($_SESSION['dlogin']) && strpos($path, '/doctor/') !== false;
        } elseif ($role === 'admin') {
            $legacyOk = !empty($_SESSION['login']) && strpos($path, '/admin/') !== false;
        } elseif ($role === 'patient') {
            $legacyOk = !empty($_SESSION['login']) && strpos($path, '/admin/') === false && strpos($path, '/doctor/') === false;
        }
        if (!$legacyOk) {
            hms_redirect($redirect);
        }
        $_SESSION['role'] = $role;
        return true;
    }

    /**
     * Gate for a page that more than one role is allowed to open - a printed
     * lab result, say, which the laboratory technician who reported it and
     * the doctor who ordered it both need to reach. An admin-equivalent role
     * always passes, exactly as hms_require_role() already treats "admin".
     */
    function hms_require_any_role($roles, $redirect = 'logout.php')
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['id'])) {
            hms_redirect($redirect);
        }
        $sessionRole = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
        if (in_array($sessionRole, hms_admin_equivalent_roles(), true)) {
            return true;
        }
        if (!in_array($sessionRole, (array) $roles, true)) {
            hms_redirect($redirect);
        }

        return true;
    }

    function hms_flash($type, $message)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['hms_flash'] = array('type' => $type, 'message' => $message);
    }

    function hms_get_flash()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $flash = isset($_SESSION['hms_flash']) ? $_SESSION['hms_flash'] : null;
        unset($_SESSION['hms_flash']);
        return $flash;
    }

    /**
     * Return the browser URL base for the HMS folder so shared assets work
     * from root, admin, doctor, pharmacy, cashier and other subfolders.
     */
    function hms_base_url()
    {
        $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', (string) $_SERVER['SCRIPT_NAME']) : '';
        $marker = '/hms/';
        $pos = strpos($script, $marker);
        if ($pos !== false) {
            return substr($script, 0, $pos + 4);
        }
        return '';
    }

    /**
     * SweetAlert assets + global JS alert replacement.
     * This makes normal HMS flash messages and JavaScript alerts consistent.
     */
    function hms_sweetalert_assets($flash = null)
    {
        $base = hms_base_url();
        $css = $base . '/vendor/sweetalert/sweet-alert.css';
        $js  = $base . '/vendor/sweetalert/sweet-alert.min.js';
        $flashJson = $flash ? json_encode(array(
            'type' => isset($flash['type']) ? (string) $flash['type'] : 'info',
            'message' => isset($flash['message']) ? hms_friendly_error_message($flash['message']) : ''
        ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) : 'null';
        ?>
<link rel="stylesheet" href="<?php echo hms_e($css); ?>">
<script src="<?php echo hms_e($js); ?>"></script>
<script>
(function () {
    window.__hmsFlash = <?php echo $flashJson; ?>;

    function hmsSweetType(type) {
        type = String(type || 'info').toLowerCase();
        if (type === 'danger') return 'error';
        if (type === 'error') return 'error';
        if (type === 'warning') return 'warning';
        if (type === 'success') return 'success';
        return 'info';
    }

    function hmsShowAlert(title, text, type) {
        if (typeof window.swal === 'function') {
            window.swal({
                title: title || 'Notice',
                text: String(text || ''),
                type: hmsSweetType(type),
                confirmButtonText: 'OK',
                confirmButtonColor: '#0f8a7e',
                allowOutsideClick: false
            });
            return true;
        }
        return false;
    }

    // Replace old browser alert() calls with a clear SweetAlert dialog.
    window.alert = function (message) {
        if (!hmsShowAlert('Please check this', message, 'error')) {
            console.error(message);
        }
    };

    function showFlash() {
        if (!window.__hmsFlash || !window.__hmsFlash.message) return;
        var flash = window.__hmsFlash;
        var type = hmsSweetType(flash.type);
        var title = type === 'success' ? 'Success' : (type === 'warning' ? 'Please check' : (type === 'error' ? 'Action could not be completed' : 'Information'));
        hmsShowAlert(title, flash.message, type);
        window.__hmsFlash = null;
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', showFlash);
    } else {
        showFlash();
    }
})();
</script>
<?php
    }

    function hms_friendly_error_message($message)
    {
        $message = trim((string) $message);
        $lower = strtolower($message);

        if (strpos($lower, 'invalid request token') !== false || strpos($lower, 'csrf') !== false) {
            return 'Your session has expired or the form was opened too long ago. Please refresh the page and submit the form again.';
        }
        if (strpos($lower, 'database parameter mismatch') !== false) {
            return 'The form data does not match the information the system expected. Please refresh the page and try again.';
        }
        if (strpos($lower, 'database statement failed') !== false || strpos($lower, 'database query failed') !== false || strpos($lower, 'mysqli') !== false) {
            return 'The system could not complete this database operation. Please check the information and try again. If the problem continues, contact the administrator.';
        }
        if (strpos($lower, 'undefined function') !== false || strpos($lower, 'undefined method') !== false || strpos($lower, 'call to a member function') !== false) {
            return 'A required system component could not be loaded. Please contact the administrator.';
        }
        if (strpos($lower, 'undefined variable') !== false || strpos($lower, 'undefined array key') !== false) {
            return 'Some required information is missing from this page. Please refresh and try again.';
        }
        if ($message === '') {
            return 'Something went wrong while processing your request. Please try again.';
        }
        if (strlen($message) > 240 || preg_match('/(\.php|line [0-9]+|stack trace|fatal error|[A-Za-z]:\\\\|\/(?:[\w.-]+\/){1,}[\w.-]+)/i', $message)) {
            return 'Something went wrong while processing your request. Please try again. If the problem continues, contact the administrator.';
        }
        return $message;
    }

    function hms_technical_error_message($exception)
    {
        if ($exception instanceof Throwable) {
            $class = get_class($exception);
            $message = $exception->getMessage();
            $file = $exception->getFile();
            $line = $exception->getLine();

            return 'Exception: ' . $class . "\n" .
                'Message: ' . ($message !== '' ? $message : 'No exception message was provided.') . "\n" .
                'File: ' . basename($file) . "\n" .
                'Line: ' . $line;
        }

        return 'Exception: Unknown\nMessage: Unexpected system error.';
    }

    function hms_render_error_alert($title, $message, $statusCode = 500, $technical = false)
    {
        http_response_code((int) $statusCode);
        $base = hms_base_url();
        $js = $base . '/vendor/sweetalert/sweet-alert.min.js';
        $safeTitle = hms_e($title);
        $safeMessage = hms_e($technical ? (string)$message : hms_friendly_error_message($message));
        ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo $safeTitle; ?></title>
<link rel="icon" type="image/png" href="<?php echo hms_e(rtrim(dirname(rtrim($base, '/')), '/') . '/assets/images/logo.png?v=2'); ?>">
<link rel="stylesheet" href="<?php echo hms_e($base . '/vendor/sweetalert/sweet-alert.css'); ?>">
<script src="<?php echo hms_e($js); ?>"></script>
<style>body{margin:0;min-height:100vh;background:linear-gradient(135deg,#f5fcf9,#ecf8f4);font-family:Arial,sans-serif}.error-page{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px}.error-card{background:#fff;border:1px solid #d3ebe4;border-radius:18px;padding:32px;max-width:520px;width:100%;text-align:center;box-shadow:0 18px 50px rgba(5,59,58,.12)}.error-card h1{color:#053b3a;font-size:24px}.error-card p{color:#667085;line-height:1.6}</style>
</head>
<body>
<div class="error-page"><div class="error-card"><h1><?php echo $safeTitle; ?></h1><p><?php echo $safeMessage; ?></p><button id="hmsErrorBack" type="button" style="background:#0f8a7e;color:#fff;border:0;border-radius:8px;padding:11px 22px;cursor:pointer">Go Back</button></div></div>
<script>
(function(){
    var message = <?php echo json_encode($technical ? (string)$message : hms_friendly_error_message($message), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var title = <?php echo json_encode($title, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    if (typeof swal === 'function') {
        swal({title:title,text:message,type:'error',confirmButtonText:'Go Back',confirmButtonColor:'#0f8a7e',allowOutsideClick:false},function(){
            if (window.history.length > 1) window.history.back(); else window.location.href = <?php echo json_encode($base . '/', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        });
    }
    document.getElementById('hmsErrorBack').addEventListener('click',function(){
        if (window.history.length > 1) window.history.back(); else window.location.href = <?php echo json_encode($base . '/', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    });
})();
</script>
</body>
</html>
<?php
        exit;
    }

    function hms_register_error_handlers()
    {
        static $registered = false;
        if ($registered) return;
        $registered = true;

        set_exception_handler(function ($exception) {
            $message = hms_technical_error_message($exception);
            error_log('[HMS EXCEPTION] ' . $message);
            // Technical detail goes to the log always, but only reaches the
            // browser when HMS_DEBUG is on. Never expose it on a public server.
            hms_render_error_alert('Technical Error', $message, 500, defined('HMS_DEBUG') && HMS_DEBUG);
        });

        set_error_handler(function ($severity, $message, $file, $line) {
            // Log non-fatal PHP warnings/notices without breaking working pages.
            if (!(error_reporting() & $severity)) return false;
            error_log('[HMS PHP ' . $severity . '] ' . $message . ' in ' . $file . ':' . $line);
            return false;
        });

        register_shutdown_function(function () {
            $error = error_get_last();
            if (!$error) return;
            $fatal = array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR);
            if (!in_array($error['type'], $fatal, true)) return;
            error_log('[HMS FATAL] ' . $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
            if (!headers_sent()) {
                $technical = 'Error type: ' . $error['type'] . "\n" .
                    'Message: ' . $error['message'] . "\n" .
                    'File: ' . basename($error['file']) . "\n" .
                    'Line: ' . $error['line'];
                hms_render_error_alert('Technical Error', $technical, 500, defined('HMS_DEBUG') && HMS_DEBUG);
            }
        });
    }

    function hms_csrf_token()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function hms_csrf_field()
    {
        return '<input type="hidden" name="csrf_token" value="' . hms_e(hms_csrf_token()) . '">';
    }

    function hms_verify_csrf()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $token = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            throw new RuntimeException('Invalid request token.');
        }
    }

    function hms_stmt($con, $sql, $types = '', $params = array())
    {
        $stmt = mysqli_prepare($con, $sql);
        if (!$stmt) {
            throw new RuntimeException('Database statement failed: ' . mysqli_error($con));
        }

        if ($types !== '' && !empty($params)) {
            $expected = strlen($types);
            $actual = count($params);
            if ($expected !== $actual) {
                mysqli_stmt_close($stmt);
                throw new RuntimeException(
                    'Database parameter mismatch: expected ' . $expected .
                    ' bind variables for type string "' . $types .
                    '", but received ' . $actual . '.'
                );
            }

            $bind = array_merge(array($types), $params);
            $refs = array();
            foreach ($bind as $key => $value) {
                $refs[$key] = &$bind[$key];
            }
            call_user_func_array(array($stmt, 'bind_param'), $refs);
        }

        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException('Database query failed: ' . mysqli_stmt_error($stmt));
        }

        return $stmt;
    }

    function hms_fetch_all($con, $sql, $types = '', $params = array())
    {
        $stmt = hms_stmt($con, $sql, $types, $params);
        $result = mysqli_stmt_get_result($stmt);
        $rows = array();
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $rows[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }

    function hms_result($con, $sql, $types = '', $params = array())
    {
        $stmt = hms_stmt($con, $sql, $types, $params);
        return mysqli_stmt_get_result($stmt);
    }

    function hms_fetch_one($con, $sql, $types = '', $params = array())
    {
        $rows = hms_fetch_all($con, $sql, $types, $params);
        return isset($rows[0]) ? $rows[0] : null;
    }

    function hms_scalar($con, $sql, $types = '', $params = array())
    {
        $row = hms_fetch_one($con, $sql, $types, $params);
        if (!$row) {
            return 0;
        }
        $values = array_values($row);
        return isset($values[0]) ? $values[0] : 0;
    }

    function hms_execute($con, $sql, $types = '', $params = array())
    {
        $stmt = hms_stmt($con, $sql, $types, $params);
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        return $affected;
    }

    function hms_money($amount)
    {
        return number_format((float) $amount, 2);
    }

    /** The eight standard blood groups, in the order clinicians expect to see them. */
    function hms_blood_group_options()
    {
        return array('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-');
    }

    /**
     * Blood group picker, shared by every screen that records one, so the
     * registration, edit and view screens can never disagree about the value.
     *
     * A fixed list rather than free text: typed entries drift into "O positive",
     * "o+" and "O +", which makes the column useless to search or filter on. Any
     * non-standard value already stored is added to the list and kept selected,
     * so editing an old record never silently discards what is on file.
     */
    function hms_blood_group_select($name = 'blood_group', $current = '', $id = '')
    {
        $current = trim((string) $current);
        $options = hms_blood_group_options();
        if ($current !== '' && !in_array($current, $options, true)) {
            $options[] = $current;
        }
        $html = '<select class="form-select" name="' . hms_e($name) . '"'
            . ($id !== '' ? ' id="' . hms_e($id) . '"' : '') . '>';
        $html .= '<option value="">Not recorded</option>';
        foreach ($options as $option) {
            $html .= '<option value="' . hms_e($option) . '"'
                . ($current === $option ? ' selected' : '') . '>' . hms_e($option) . '</option>';
        }
        return $html . '</select>';
    }

    function hms_generate_invoice_no($con, $prefix = 'INV')
    {
        $date = date('Ymd');
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $next = (int) hms_scalar($con, 'SELECT COUNT(*) + 1 FROM invoices WHERE DATE(invoice_date) = CURDATE()');
            $candidate = $prefix . '-' . $date . '-' . str_pad((string) ($next + $attempt), 4, '0', STR_PAD_LEFT);
            if (!hms_fetch_one($con, 'SELECT id FROM invoices WHERE invoice_no = ? LIMIT 1', 's', array($candidate))) {
                return $candidate;
            }
        }
        return $prefix . '-' . $date . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
    }

    /**
     * The payment methods the hospital actually takes money by, and the only
     * list any screen is allowed to offer. Keep it in step with the
     * payments.payment_method ENUM, which workflow_bootstrap.php migrates to
     * exactly these four values.
     */
    function hms_payment_methods()
    {
        return array('Cash', 'Telesom', 'Somtel', 'Bank Account');
    }

    /**
     * Legacy rows and any stale form still call the two mobile-money channels
     * by their old names, so map those onto the current ones rather than
     * silently recording the payment as Cash. Anything unrecognised falls back
     * to Cash, which is what every screen defaulted to before.
     */
    function hms_normalize_payment_method($method)
    {
        $method = trim((string) $method);
        $legacy = array(
            'Telesom USD'  => 'Telesom',
            'Edahab USD'   => 'Somtel',
            'Mobile Money' => 'Telesom',
            'Bank'         => 'Bank Account',
            'Card'         => 'Bank Account',
        );
        if (isset($legacy[$method])) {
            $method = $legacy[$method];
        }
        return in_array($method, hms_payment_methods(), true) ? $method : 'Cash';
    }

    /**
     * The Payment Method dropdown itself, without a label, so each screen
     * keeps its own layout. A $selected value that is no longer offered (an
     * old payment being re-displayed) is kept as an extra option so editing
     * some other field can never quietly rewrite how the money came in.
     */
    function hms_render_payment_method_select($selected = '', $selectClass = 'form-select')
    {
        $selected = trim((string) $selected);
        $methods = hms_payment_methods();
        if ($selected !== '' && !in_array($selected, $methods, true)) {
            $methods[] = $selected;
        }
        ?>
        <select name="payment_method" class="<?php echo hms_e($selectClass); ?>">
            <?php foreach ($methods as $method) { ?>
                <option value="<?php echo hms_e($method); ?>"<?php echo $method === $selected ? ' selected' : ''; ?>><?php echo hms_e($method); ?></option>
            <?php } ?>
        </select>
        <?php
    }

    /**
     * The "Reference No." box every payment screen shows next to Payment
     * Method. It has never actually been required by any of them - it holds
     * the Telesom/Somtel/bank transaction id the payer can supply, which
     * hms_record_payment() keeps for reconciliation. What was missing is
     * that nothing on screen said so, so a cashier taking a plain cash
     * payment felt obliged to type something into an empty box that looked
     * mandatory. A receipt number (hms_generate_receipt_no()) is generated
     * for every payment regardless, whether or not this field is used.
     *
     * Rendered once per payment form; hms_reference_toggle_script() (called
     * once near the end of the page) hides it automatically whenever Cash is
     * selected, since a cash payment has no external reference to record.
     */
    function hms_render_reference_field($value = '', $wrapClass = '', $placeholder = 'Telesom / Somtel / bank transaction ID')
    {
        ?>
        <div<?php echo $wrapClass !== '' ? ' class="' . hms_e($wrapClass) . '"' : ''; ?> data-reference-wrap>
            <label class="form-label">Reference No. <span class="text-muted fw-normal">(optional)</span></label>
            <input type="text" name="reference_no" class="form-control" maxlength="120"
                   placeholder="<?php echo hms_e($placeholder); ?>" value="<?php echo hms_e($value); ?>">
            <div class="form-text small">Only needed for Telesom, Somtel or bank transfers. Cash gets a receipt number automatically - nothing to type.</div>
        </div>
        <?php
    }

    /* Hides every hms_render_reference_field() box on the page while its
       form's Payment Method is Cash. Safe to call more than once - only the
       first call actually prints the script. */
    function hms_reference_toggle_script()
    {
        static $printed = false;
        if ($printed) {
            return;
        }
        $printed = true;
        ?>
        <script>
        (function () {
            function sync(select) {
                var form = select.closest('form');
                var wrap = form ? form.querySelector('[data-reference-wrap]') : null;
                if (wrap) wrap.style.display = (select.value === 'Cash') ? 'none' : '';
            }
            document.querySelectorAll('select[name="payment_method"]').forEach(sync);
            document.addEventListener('change', function (e) {
                if (e.target.matches && e.target.matches('select[name="payment_method"]')) sync(e.target);
            });
        })();
        </script>
        <?php
    }

    function hms_invoice_paid_amount($con, $invoiceId)
    {
        if (!hms_table_exists($con, 'payments')) {
            return 0.0;
        }
        return (float) hms_scalar($con, 'SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = ?', 'i', array((int) $invoiceId));
    }

    function hms_create_lab_invoice($con, $patientId, $visitId, $labRequestIds)
    {
        $cleanIds = array();
        foreach ($labRequestIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $cleanIds[$id] = $id;
            }
        }
        $cleanIds = array_values($cleanIds);
        if (!$cleanIds) {
            return null;
        }

        $items = array();
        $subtotal = 0.0;
        foreach ($cleanIds as $requestId) {
            $row = hms_fetch_one(
                $con,
                'SELECT lr.id, lt.name, lt.price
                 FROM lab_requests lr
                 JOIN lab_tests lt ON lt.id = lr.test_id
                 WHERE lr.id = ? AND lr.patient_id = ? LIMIT 1',
                'ii',
                array($requestId, (int) $patientId)
            );
            if (!$row) {
                continue;
            }
            $price = (float) $row['price'];
            $subtotal += $price;
            $items[] = array(
                'request_id' => (int) $row['id'],
                'description' => 'Laboratory - ' . $row['name'],
                'price' => $price
            );
        }
        if (!$items) {
            return null;
        }

        $invoiceNo = hms_generate_invoice_no($con, 'LAB');
        if (hms_column_exists($con, 'invoices', 'visit_id')) {
            hms_execute(
                $con,
                'INSERT INTO invoices(invoice_no, patient_id, visit_id, subtotal, discount, tax, total_amount, status) VALUES(?, ?, ?, ?, 0, 0, ?, "Pending")',
                'siidd',
                array($invoiceNo, (int) $patientId, (int) $visitId, $subtotal, $subtotal)
            );
        } else {
            hms_execute(
                $con,
                'INSERT INTO invoices(invoice_no, patient_id, subtotal, discount, tax, total_amount, status) VALUES(?, ?, ?, 0, 0, ?, "Pending")',
                'sidd',
                array($invoiceNo, (int) $patientId, $subtotal, $subtotal)
            );
        }
        $invoiceId = (int) mysqli_insert_id($con);

        foreach ($items as $item) {
            if (hms_column_exists($con, 'invoice_items', 'lab_request_id')) {
                hms_execute(
                    $con,
                    'INSERT INTO invoice_items(invoice_id, item_type, description, quantity, unit_price, total_price, lab_request_id) VALUES(?, "Laboratory", ?, 1, ?, ?, ?)',
                    'isddi',
                    array($invoiceId, $item['description'], $item['price'], $item['price'], $item['request_id'])
                );
            } else {
                hms_execute(
                    $con,
                    'INSERT INTO invoice_items(invoice_id, item_type, description, quantity, unit_price, total_price) VALUES(?, "Laboratory", ?, 1, ?, ?)',
                    'isdd',
                    array($invoiceId, $item['description'], $item['price'], $item['price'])
                );
            }

            if (hms_column_exists($con, 'lab_requests', 'invoice_id')) {
                hms_execute(
                    $con,
                    'UPDATE lab_requests SET invoice_id = ?, status = "Payment Pending" WHERE id = ?',
                    'ii',
                    array($invoiceId, $item['request_id'])
                );
            }
        }

        if ($subtotal <= 0) {
            hms_mark_lab_invoice_paid($con, $invoiceId, 0, 'Cash', 'AUTO-ZERO', 'Auto-approved zero-value laboratory invoice.');
        }

        return array('id' => $invoiceId, 'invoice_no' => $invoiceNo, 'total' => $subtotal);
    }

    function hms_mark_lab_invoice_paid($con, $invoiceId, $cashierId, $method = 'Cash', $reference = '', $notes = '', $payerPhone = '')
    {
        $invoiceId = (int) $invoiceId;
        $invoice = hms_fetch_one($con, 'SELECT * FROM invoices WHERE id = ? LIMIT 1', 'i', array($invoiceId));
        if (!$invoice || $invoice['status'] === 'Cancelled') {
            return false;
        }

        $paid = hms_invoice_paid_amount($con, $invoiceId);
        $balance = max(0, (float) $invoice['total_amount'] - $paid);
        if ($balance > 0 || $paid <= 0) {
            /* One writer for every payment - see include/billing_adjust_helpers.php. */
            hms_record_payment($con, $invoiceId, $balance, $method, (string) $reference, (int) $cashierId, (string) $notes, (string) $payerPhone);
        }

        hms_execute($con, 'UPDATE invoices SET status = "Paid" WHERE id = ?', 'i', array($invoiceId));
        hms_execute(
            $con,
            'UPDATE lab_requests SET status = "Payment Approved", paid_at = NOW() WHERE invoice_id = ? AND status = "Payment Pending"',
            'i',
            array($invoiceId)
        );

        if (hms_column_exists($con, 'invoices', 'visit_id') && !empty($invoice['visit_id'])) {
            hms_execute(
                $con,
                'UPDATE patient_visits SET status = "Lab Pending" WHERE id = ? AND status IN ("Awaiting Payment","With Doctor","Waiting")',
                'i',
                array((int) $invoice['visit_id'])
            );
        } else {
            $visits = hms_fetch_all($con, 'SELECT DISTINCT visit_id FROM lab_requests WHERE invoice_id = ? AND visit_id IS NOT NULL', 'i', array($invoiceId));
            foreach ($visits as $visit) {
                hms_execute(
                    $con,
                    'UPDATE patient_visits SET status = "Lab Pending" WHERE id = ? AND status IN ("Awaiting Payment","With Doctor","Waiting")',
                    'i',
                    array((int) $visit['visit_id'])
                );
            }
        }

        hms_log_audit($con, isset($_SESSION['role']) ? $_SESSION['role'] : 'pharmacist', $cashierId, 'lab_invoice_paid', 'invoices', $invoiceId, 'Laboratory payment approved for invoice ' . $invoice['invoice_no']);
        return true;
    }

    function hms_update_visit_after_lab_release($con, $visitId)
    {
        $visitId = (int) $visitId;
        if ($visitId <= 0) {
            return;
        }
        /*
         * Move the visit into "Results Ready" as soon as the FIRST
         * investigation is released - not only once every last one has come
         * back. A doctor waiting on one slow imaging result should not have
         * an already-released lab result sit hidden in "Awaiting" in the
         * meantime; the doctor's own Investigations panel already shows
         * exactly which orders are still outstanding.
         *
         * Only visits still sitting in the lab pipeline are moved - a visit
         * the doctor has already opened ("With Doctor"), or already closed
         * out, is left alone rather than being pulled back into the queue.
         */
        $releasedCount = (int) hms_scalar(
            $con,
            'SELECT COUNT(*) FROM lab_requests WHERE visit_id = ? AND status IN ("Approved","Reviewed")',
            'i',
            array($visitId)
        );
        if ($releasedCount > 0) {
            hms_execute(
                $con,
                'UPDATE patient_visits SET status = "Results Ready" WHERE id = ? AND status IN ("Waiting","Lab Pending","In Laboratory")',
                'i',
                array($visitId)
            );
        }
    }

    function hms_table_exists($con, $table)
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
            return false;
        }
        return (int) hms_scalar(
            $con,
            'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?',
            's',
            array($table)
        ) > 0;
    }

    function hms_column_exists($con, $table, $column)
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $column)) {
            return false;
        }
        return (int) hms_scalar(
            $con,
            'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?',
            'ss',
            array($table, $column)
        ) > 0;
    }

    function hms_appointment_status_expr($con, $alias = 'appointment')
    {
        $prefix = $alias ? '`' . $alias . '`.' : '';
        if (hms_column_exists($con, 'appointment', 'status')) {
            return 'COALESCE(NULLIF(' . $prefix . '`status`, ""), CASE WHEN ' . $prefix . '`userStatus` = 0 OR ' . $prefix . '`doctorStatus` = 0 THEN "Cancelled" ELSE "Pending" END)';
        }
        return 'CASE WHEN ' . $prefix . '`userStatus` = 0 OR ' . $prefix . '`doctorStatus` = 0 THEN "Cancelled" ELSE "Pending" END';
    }

    function hms_status_from_row($row)
    {
        if (isset($row['status']) && $row['status'] !== '') {
            return $row['status'];
        }
        if ((isset($row['userStatus']) && (int) $row['userStatus'] === 0) || (isset($row['doctorStatus']) && (int) $row['doctorStatus'] === 0)) {
            return 'Cancelled';
        }
        return 'Pending';
    }

    function hms_status_badge($status)
    {
        $status = trim((string) $status);
        $normalized = ucwords(strtolower($status));
        $preserve = array(
            'PT / INR' => 'PT / INR'
        );
        $label = isset($preserve[$status]) ? $preserve[$status] : $normalized;
        $classes = array(
            'Active' => 'text-bg-success',
            'Inactive' => 'text-bg-secondary',
            'Pending' => 'text-bg-warning',
            'Requested' => 'text-bg-warning',
            'Waiting' => 'text-bg-warning',
            'Checked-In' => 'text-bg-info',
            'With Doctor' => 'text-bg-primary',
            'Awaiting Payment' => 'text-bg-warning',
            'Payment Pending' => 'text-bg-warning',
            'Paid' => 'text-bg-success',
            'Payment Approved' => 'text-bg-primary',
            'Lab Pending' => 'text-bg-info',
            'Sample Collected' => 'text-bg-info',
            'Processing' => 'text-bg-primary',
            'Result Entered' => 'text-bg-primary',
            'Results Ready' => 'text-bg-success',
            'Approved' => 'text-bg-success',
            'Reviewed' => 'text-bg-success',
            'Completed' => 'text-bg-success',
            'Cancelled' => 'text-bg-secondary'
        );
        $class = isset($classes[$label]) ? $classes[$label] : 'text-bg-light';
        return '<span class="badge rounded-pill ' . $class . '">' . hms_e($label) . '</span>';
    }

    function hms_valid_status($status)
    {
        return in_array($status, array('Pending', 'Approved', 'Completed', 'Cancelled'), true);
    }

    function hms_set_appointment_status($con, $appointmentId, $status, $actorType, $actorId)
    {
        if (!hms_valid_status($status)) {
            return false;
        }

        $userStatus = 1;
        $doctorStatus = 1;
        if ($status === 'Cancelled') {
            if ($actorType === 'patient') {
                $userStatus = 0;
            } else {
                $doctorStatus = 0;
            }
        }

        $fields = array();
        $types = '';
        $params = array();

        if (hms_column_exists($con, 'appointment', 'status')) {
            $fields[] = 'status = ?';
            $types .= 's';
            $params[] = $status;
        }
        $fields[] = 'userStatus = ?';
        $fields[] = 'doctorStatus = ?';
        $types .= 'ii';
        $params[] = $userStatus;
        $params[] = $doctorStatus;

        if (hms_column_exists($con, 'appointment', 'status_updated_at')) {
            $fields[] = 'status_updated_at = NOW()';
        }
        if (hms_column_exists($con, 'appointment', 'status_updated_by')) {
            $fields[] = 'status_updated_by = ?';
            $types .= 's';
            $params[] = $actorType . ':' . (int) $actorId;
        }

        $types .= 'i';
        $params[] = (int) $appointmentId;
        hms_execute($con, 'UPDATE appointment SET ' . implode(', ', $fields) . ' WHERE id = ?', $types, $params);
        hms_log_audit($con, $actorType, $actorId, 'appointment_status_changed', 'appointment', $appointmentId, 'Status changed to ' . $status);
        return true;
    }

    function hms_log_audit($con, $actorType, $actorId, $action, $entityType, $entityId = null, $details = '')
    {
        if (!hms_table_exists($con, 'audit_logs')) {
            return false;
        }
        hms_execute(
            $con,
            'INSERT INTO audit_logs(actor_type, actor_id, action, entity_type, entity_id, details, ip_address, created_at) VALUES(?, ?, ?, ?, ?, ?, ?, NOW())',
            'sississ',
            array((string) $actorType, (int) $actorId, (string) $action, (string) $entityType, $entityId ? (int) $entityId : null, (string) $details, isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '')
        );
        return true;
    }

    /** "just now", "4 min ago", "2 hrs ago", "3 days ago" - for the alert bell. */
    function hms_time_ago($when)
    {
        $t = is_numeric($when) ? (int) $when : strtotime((string) $when);
        if (!$t) {
            return '';
        }
        $s = time() - $t;
        if ($s < 0)     { return 'just now'; }
        if ($s < 60)    { return 'just now'; }
        if ($s < 3600)  { $n = (int) floor($s / 60);    return $n . ' min ago'; }
        if ($s < 86400) { $n = (int) floor($s / 3600);  return $n . ' hr' . ($n === 1 ? '' : 's') . ' ago'; }
        if ($s < 604800){ $n = (int) floor($s / 86400); return $n . ' day' . ($n === 1 ? '' : 's') . ' ago'; }
        return date('d M Y', $t);
    }

    function hms_notify($con, $userType, $userId, $title, $message)
    {
        if (!hms_table_exists($con, 'notifications')) {
            return false;
        }
        hms_execute(
            $con,
            'INSERT INTO notifications(user_type, user_id, title, message, is_read, created_at) VALUES(?, ?, ?, ?, 0, NOW())',
            'siss',
            array((string) $userType, $userId === null ? null : (int) $userId, (string) $title, (string) $message)
        );
        return true;
    }

    function hms_password_matches($plain, $stored)
    {
        if ($stored === null || $stored === '') {
            return false;
        }
        if (password_get_info($stored)['algo']) {
            return password_verify($plain, $stored);
        }
        if (hash_equals((string) $stored, md5($plain))) {
            return true;
        }
        return hash_equals((string) $stored, (string) $plain);
    }

    function hms_password_needs_upgrade($stored)
    {
        return !password_get_info((string) $stored)['algo'] || password_needs_rehash((string) $stored, PASSWORD_DEFAULT);
    }

    function hms_upgrade_password($con, $table, $idColumn, $id, $plain)
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $table) || !preg_match('/^[A-Za-z0-9_]+$/', $idColumn)) {
            return false;
        }
        $hash = password_hash($plain, PASSWORD_DEFAULT);
        hms_execute($con, 'UPDATE `' . $table . '` SET password = ? WHERE `' . $idColumn . '` = ?', 'si', array($hash, (int) $id));
        return true;
    }

    function hms_normalize_time($time)
    {
        $timestamp = strtotime((string) $time);
        if ($timestamp === false) {
            return null;
        }
        return date('H:i:s', $timestamp);
    }

    function hms_is_valid_future_date($date)
    {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        if (!$parsed || $parsed->format('Y-m-d') !== $date) {
            return false;
        }
        $today = new DateTime('today');
        return $parsed >= $today;
    }

    function hms_doctor_available($con, $doctorId, $date, $time, &$reason = '', $excludeAppointmentId = 0)
    {
        $doctorId = (int) $doctorId;
        $time = hms_normalize_time($time);
        if (!$doctorId || !hms_is_valid_future_date($date) || !$time) {
            $reason = 'Please choose a valid future date and time.';
            return false;
        }

        $statusExpr = hms_appointment_status_expr($con, 'appointment');
        $conflictSql = 'SELECT COUNT(*) FROM appointment WHERE doctorId = ? AND appointmentDate = ? AND appointmentTime = ? AND ' . $statusExpr . ' <> "Cancelled"';
        $conflictTypes = 'iss';
        $conflictParams = array($doctorId, $date, $time);
        if ((int) $excludeAppointmentId > 0) {
            $conflictSql .= ' AND id <> ?';
            $conflictTypes .= 'i';
            $conflictParams[] = (int) $excludeAppointmentId;
        }
        $conflict = (int) hms_scalar($con, $conflictSql, $conflictTypes, $conflictParams);

        if ($conflict > 0) {
            $reason = 'This doctor already has an appointment at that time.';
            return false;
        }

        if (!hms_table_exists($con, 'doctor_availability')) {
            return true;
        }

        $day = (int) (new DateTime($date))->format('w');
        $slot = hms_fetch_one(
            $con,
            'SELECT * FROM doctor_availability WHERE doctor_id = ? AND is_active = 1 AND (available_date = ? OR (available_date IS NULL AND day_of_week = ?)) AND start_time <= ? AND end_time > ? ORDER BY available_date DESC, start_time ASC LIMIT 1',
            'isiss',
            array($doctorId, $date, $day, $time, $time)
        );

        if (!$slot) {
            $reason = 'The doctor is not available at the selected date and time.';
            return false;
        }

        $max = isset($slot['max_appointments']) ? (int) $slot['max_appointments'] : 1;
        if ($max < 1) {
            $reason = 'The selected slot is closed.';
            return false;
        }

        return true;
    }

    function hms_availability_summary($con, $doctorId)
    {
        if (!hms_table_exists($con, 'doctor_availability')) {
            return 'Availability schedule has not been configured yet.';
        }
        $rows = hms_fetch_all(
            $con,
            'SELECT * FROM doctor_availability WHERE doctor_id = ? AND is_active = 1 ORDER BY available_date DESC, day_of_week ASC, start_time ASC LIMIT 8',
            'i',
            array((int) $doctorId)
        );
        if (!$rows) {
            return 'No active availability slots.';
        }
        $days = array('Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat');
        $parts = array();
        foreach ($rows as $row) {
            $label = $row['available_date'] ? $row['available_date'] : $days[(int) $row['day_of_week']];
            $parts[] = $label . ' ' . substr($row['start_time'], 0, 5) . '-' . substr($row['end_time'], 0, 5);
        }
        return implode(', ', $parts);
    }

    function hms_send_csv($filename, $headers, $rows)
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($rows as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }

    function hms_pdf_escape($text)
    {
        $text = preg_replace('/[^\x20-\x7E]/', ' ', (string) $text);
        return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $text);
    }

    function hms_pdf_text($text, $x, $y, $size = 10, $font = 'F1', $color = '0 0 0')
    {
        return "BT\n" . $color . " rg\n/" . $font . ' ' . $size . " Tf\n" . $x . ' ' . $y . " Td\n(" . hms_pdf_escape($text) . ") Tj\nET\n";
    }

    function hms_pdf_rect($x, $y, $width, $height, $fillColor = null, $strokeColor = null)
    {
        $content = '';
        if ($fillColor !== null) {
            $content .= $fillColor . " rg\n" . $x . ' ' . $y . ' ' . $width . ' ' . $height . " re f\n";
        }
        if ($strokeColor !== null) {
            $content .= $strokeColor . " RG\n" . $x . ' ' . $y . ' ' . $width . ' ' . $height . " re S\n";
        }
        return $content;
    }

    function hms_pdf_chunks($line, $length = 92)
    {
        $wrapped = wordwrap(trim((string) $line), $length, "\n", true);
        $chunks = array_filter(explode("\n", $wrapped), function ($value) {
            return trim($value) !== '';
        });
        return $chunks ? array_values($chunks) : array('');
    }

    function hms_pdf_report_header($title, $pageNumber, $totalPages, $recordCount)
    {
        $generatedAt = date('Y-m-d H:i');
        $content = hms_pdf_rect(0, 0, 612, 842, '1 1 1', null);
        $content .= hms_pdf_rect(42, 754, 528, 58, '0.071 0.486 0.541', null);
        $content .= hms_pdf_rect(54, 768, 34, 34, '1 1 1', null);
        $content .= hms_pdf_text('HMS', 60, 781, 12, 'F2', '0.071 0.486 0.541');
        $content .= hms_pdf_text(HMS_BRAND_NAME . ' System', 102, 792, 17, 'F2', '1 1 1');
        $content .= hms_pdf_text($title, 102, 773, 11, 'F1', '0.9 1 1');
        $content .= hms_pdf_text('Generated: ' . $generatedAt, 420, 792, 9, 'F1', '1 1 1');
        $content .= hms_pdf_text('Page ' . $pageNumber . ' of ' . $totalPages, 420, 775, 9, 'F1', '1 1 1');

        $reportLabel = preg_replace('/^(Hospital & Pharmacy System|' . preg_quote(HMS_BRAND_NAME . ' System', '/') . ')\s*-\s*/', '', (string) $title);
        $reportLabel = substr($reportLabel, 0, 21);
        $content .= hms_pdf_rect(42, 704, 164, 34, '0.965 0.98 0.988', '0.82 0.86 0.9');
        $content .= hms_pdf_rect(224, 704, 164, 34, '0.965 0.98 0.988', '0.82 0.86 0.9');
        $content .= hms_pdf_rect(406, 704, 164, 34, '0.965 0.98 0.988', '0.82 0.86 0.9');
        $content .= hms_pdf_text('REPORT', 54, 724, 8, 'F2', '0.39 0.45 0.55');
        $content .= hms_pdf_text($reportLabel, 54, 711, 11, 'F2', '0.07 0.1 0.16');
        $content .= hms_pdf_text('TOTAL RECORDS', 236, 724, 8, 'F2', '0.39 0.45 0.55');
        $content .= hms_pdf_text((string) $recordCount, 236, 711, 12, 'F2', '0.07 0.1 0.16');
        $content .= hms_pdf_text('FORMAT', 418, 724, 8, 'F2', '0.39 0.45 0.55');
        $content .= hms_pdf_text('Official PDF Export', 418, 711, 11, 'F2', '0.07 0.1 0.16');

        $content .= hms_pdf_rect(42, 674, 528, 24, '0.9 0.93 0.96', '0.55 0.6 0.66');
        $content .= hms_pdf_text('#', 54, 683, 9, 'F2', '0.07 0.1 0.16');
        $content .= hms_pdf_text('Report Details', 82, 683, 9, 'F2', '0.07 0.1 0.16');
        return $content;
    }

    function hms_pdf_report_footer($pageNumber, $totalPages)
    {
        $content = hms_pdf_rect(42, 40, 528, 1, '0.82 0.86 0.9', null);
        $content .= hms_pdf_text(HMS_BRAND_NAME . ' System', 42, 24, 8, 'F1', '0.39 0.45 0.55');
        $content .= hms_pdf_text('Page ' . $pageNumber . ' of ' . $totalPages, 500, 24, 8, 'F1', '0.39 0.45 0.55');
        return $content;
    }

    function hms_build_basic_pdf($title, $lines)
    {
        if (!$lines) {
            $lines = array('No records available for this report.');
        }

        $rows = array();
        foreach ($lines as $index => $line) {
            $rows[] = array(
                'number' => $index + 1,
                'chunks' => hms_pdf_chunks(substr((string) $line, 0, 260))
            );
        }

        $pages = array();
        $currentPageRows = array();
        $remainingHeight = 600;
        foreach ($rows as $row) {
            $height = max(24, 12 + (count($row['chunks']) * 12));
            if ($height > $remainingHeight && $currentPageRows) {
                $pages[] = $currentPageRows;
                $currentPageRows = array();
                $remainingHeight = 600;
            }
            $currentPageRows[] = array('row' => $row, 'height' => $height);
            $remainingHeight -= $height;
        }
        if ($currentPageRows) {
            $pages[] = $currentPageRows;
        }

        $totalPages = count($pages);
        $pageContents = array();
        foreach ($pages as $pageIndex => $pageRows) {
            $pageNumber = $pageIndex + 1;
            $content = hms_pdf_report_header($title, $pageNumber, $totalPages, count($rows));
            $y = 650;
            foreach ($pageRows as $visualIndex => $entry) {
                $row = $entry['row'];
                $height = $entry['height'];
                $fill = ($visualIndex % 2 === 0) ? '1 1 1' : '0.975 0.98 0.985';
                $content .= hms_pdf_rect(42, $y - $height + 8, 528, $height, $fill, '0.86 0.89 0.92');
                $content .= hms_pdf_text((string) $row['number'], 54, $y - 6, 9, 'F2', '0.07 0.1 0.16');
                $lineY = $y - 6;
                foreach ($row['chunks'] as $chunk) {
                    $content .= hms_pdf_text($chunk, 82, $lineY, 9, 'F1', '0.12 0.16 0.23');
                    $lineY -= 12;
                }
                $y -= $height;
            }
            $content .= hms_pdf_report_footer($pageNumber, $totalPages);
            $pageContents[] = $content;
        }

        $objects = array();
        $objects[] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[] = '';
        $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";

        $pageObjectNumbers = array();
        foreach ($pageContents as $content) {
            $pageObjectNumber = count($objects) + 1;
            $contentObjectNumber = $pageObjectNumber + 1;
            $pageObjectNumbers[] = $pageObjectNumber . ' 0 R';
            $objects[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents " . $contentObjectNumber . " 0 R >>";
            $objects[] = "<< /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
        }
        $objects[1] = "<< /Type /Pages /Kids [" . implode(' ', $pageObjectNumbers) . "] /Count " . count($pageContents) . " >>";

        $pdf = "%PDF-1.4\n";
        $offsets = array(0);
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1) . " 0 obj\n" . $object . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }
        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";

        return $pdf;
    }

    function hms_send_basic_pdf($filename, $title, $lines)
    {
        $pdf = hms_build_basic_pdf($title, $lines);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Cache-Control: post-check=0, pre-check=0', false);
        header('Pragma: no-cache');
        header('Expires: 0');
        echo $pdf;
        exit;
    }

    function hms_current_user_name($con, $role)
    {
        $id = isset($_SESSION['id']) ? (int) $_SESSION['id'] : 0;
        if ($role === 'patient') {
            $row = hms_fetch_one($con, 'SELECT fullName FROM users WHERE id = ?', 'i', array($id));
            return $row ? $row['fullName'] : 'Patient';
        }
    if ($role === 'doctor') {
            $row = hms_fetch_one($con, 'SELECT doctorName FROM doctors WHERE id = ?', 'i', array($id));
            return $row ? $row['doctorName'] : 'Doctor';
        }
        /* Manager sits in the admin role set, but the account itself is a staff
           row, so its name is looked up the same way. */
        if (hms_is_staff_role($con, $role) || $role === 'manager') {
            $row = hms_fetch_one($con, 'SELECT first_name, last_name FROM staff WHERE id = ?', 'i', array($id));
            return $row ? trim($row['first_name'] . ' ' . $row['last_name']) : 'Staff';
        }
        return 'Admin';
    }

    /** The seven things that can be done to a record, in column order. */
    function hms_permission_actions()
    {
        return array(
            'view'       => 'View',
            'create'     => 'Add / Create',
            'edit'       => 'Edit / Update',
            'delete'     => 'Delete',
            'export_csv' => 'Export CSV / Excel',
            'export_pdf' => 'Export PDF',
            'print'      => 'Print'
        );
    }

    /**
     * Every part of the system the administrator can grant or withhold.
     *
     * Two shapes live here on purpose:
     *
     *   - Data modules (Patients, Medicines, Beds ...) are lists with records,
     *     so they carry the full seven actions and their slugs are built as
     *     "module.action".
     *
     *   - Work screens (Consultation Payments, Dispensing Queue, the report
     *     hubs ...) are a single screen you either reach or you do not, so they
     *     declare 'slug' and get one checkbox. Where such a screen already had
     *     a permission slug in the database, that exact slug is reused, so
     *     existing grants and every hms_staff_can() call in the code keep
     *     working unchanged.
     *
     * 'group' is only the heading the screen files it under.
     */
    function hms_permission_modules()
    {
        $full = null;   /* null = all seven actions */

        $modules = array(

            /* ---- Patients & Reception ---- */
            'patients'               => array('label' => 'Patients',                'group' => 'patients',    'heading' => 'Patients & Reception', 'actions' => $full),
            'visits'                 => array('label' => 'Check-in & Visit Queue',  'group' => 'patients',    'heading' => 'Patients & Reception', 'slug' => 'visits.manage'),

            /* ---- Clinical ---- */
            'outpatient_forms'       => array('label' => 'Outpatient Form',         'group' => 'clinical',    'heading' => 'Clinical', 'slug' => 'clinical.outpatient_form'),
            'consultations'          => array('label' => 'Consultation',            'group' => 'clinical',    'heading' => 'Clinical', 'slug' => 'clinical.consultation'),
            'prescribing'            => array('label' => 'Prescribing',             'group' => 'clinical',    'heading' => 'Clinical', 'slug' => 'clinical.prescribing'),
            'investigations_access'  => array('label' => 'Investigations',          'group' => 'clinical',    'heading' => 'Clinical', 'slug' => 'investigations'),
            'investigation_orders'   => array('label' => 'Order Investigations',    'group' => 'clinical',    'heading' => 'Clinical', 'slug' => 'investigations.order'),
            'admission_requests'     => array('label' => 'Admission Requests',      'group' => 'clinical',    'heading' => 'Clinical', 'slug' => 'admission.requests'),

            /* ---- Laboratory ---- */
            'lab_worklist'           => array('label' => 'Laboratory Worklist',     'group' => 'laboratory',  'heading' => 'Laboratory', 'slug' => 'lab.worklist'),
            'lab_results'            => array('label' => 'Enter & Release Results', 'group' => 'laboratory',  'heading' => 'Laboratory', 'slug' => 'lab.results'),
            'lab_catalog'            => array('label' => 'Test Catalogue',          'group' => 'laboratory',  'heading' => 'Laboratory', 'slug' => 'lab_catalog'),
            'investigation_catalog'  => array('label' => 'Investigation Catalogue', 'group' => 'clinical',    'heading' => 'Laboratory', 'slug' => 'investigations.catalog'),
            'lab_templates'          => array('label' => 'Result Templates',        'group' => 'laboratory',  'heading' => 'Laboratory', 'slug' => 'lab.templates'),
            'lab_tests'              => array('label' => 'Lab Tests',               'group' => 'laboratory',  'heading' => 'Laboratory', 'actions' => $full),
            'lab_categories'         => array('label' => 'Lab Categories',          'group' => 'laboratory',  'heading' => 'Laboratory', 'actions' => $full),

            /* ---- Pharmacy ---- */
            'pharmacy_billing'       => array('label' => 'Pharmacy Billing',        'group' => 'pharmacy',    'heading' => 'Pharmacy', 'slug' => 'pharmacy.billing'),
            'pharmacy_dispensing'    => array('label' => 'Dispensing Queue',        'group' => 'pharmacy',    'heading' => 'Pharmacy', 'slug' => 'pharmacy.prescriptions'),
            'pharmacy_price_list'    => array('label' => 'Pharmacy Price List',     'group' => 'pharmacy',    'heading' => 'Pharmacy', 'slug' => 'pharmacy.price_list'),
            'medicines'              => array('label' => 'Medicines & Stock',       'group' => 'pharmacy',    'heading' => 'Pharmacy', 'actions' => $full),
            'medicine_categories'    => array('label' => 'Medicine Categories',     'group' => 'pharmacy',    'heading' => 'Pharmacy', 'actions' => $full),
            'suppliers'              => array('label' => 'Suppliers',               'group' => 'suppliers',   'heading' => 'Pharmacy', 'actions' => $full),

            /* ---- Billing & Payments ---- */
            'consultation_payments'  => array('label' => 'Consultation Payments',   'group' => 'billing',     'heading' => 'Billing & Payments', 'slug' => 'billing.consultation'),
            'investigation_payments' => array('label' => 'Investigation Payments',  'group' => 'billing',     'heading' => 'Billing & Payments', 'slug' => 'billing.investigations'),
            'admission_payments'     => array('label' => 'Admission Payments',      'group' => 'billing',     'heading' => 'Billing & Payments', 'slug' => 'billing.admissions'),
            'medicine_payments'      => array('label' => 'Medicine Payments',       'group' => 'billing',     'heading' => 'Billing & Payments', 'slug' => 'billing.medicine'),
            'laboratory_payments'    => array('label' => 'Laboratory Payments',     'group' => 'billing',     'heading' => 'Billing & Payments', 'slug' => 'lab_payments'),
            'billing_discounts'      => array('label' => 'Discounts & Waivers',     'group' => 'billing',     'heading' => 'Billing & Payments', 'slug' => 'billing.discounts'),
            'invoices'               => array('label' => 'Invoices',                'group' => 'billing',     'heading' => 'Billing & Payments', 'actions' => $full),
            'payments'               => array('label' => 'Payments',                'group' => 'billing',     'heading' => 'Billing & Payments', 'actions' => $full),

            /* ---- Inpatient ---- */
            'inpatient'              => array('label' => 'Inpatient',               'group' => 'inpatient',   'heading' => 'Inpatient', 'actions' => $full),
            'nursing'                => array('label' => 'Nursing Care',            'group' => 'inpatient',   'heading' => 'Inpatient', 'actions' => $full),
            'nursing_medication'     => array('label' => 'Medication Administration','group' => 'inpatient',  'heading' => 'Inpatient', 'slug' => 'nursing.medication'),
            'inpatient_wards'        => array('label' => 'Ward Management',         'group' => 'inpatient',   'heading' => 'Inpatient', 'slug' => 'inpatient.wards'),
            'inpatient_beds'         => array('label' => 'Bed Management',          'group' => 'inpatient',   'heading' => 'Inpatient', 'slug' => 'inpatient.beds'),
            'inpatient_discharge'    => array('label' => 'Discharge Patient',       'group' => 'inpatient',   'heading' => 'Inpatient', 'slug' => 'inpatient.discharge'),
            'wards'                  => array('label' => 'Wards',                   'group' => 'inpatient',   'heading' => 'Inpatient', 'actions' => $full),
            'rooms'                  => array('label' => 'Rooms',                   'group' => 'admissions',  'heading' => 'Inpatient', 'actions' => $full),
            'beds'                   => array('label' => 'Beds',                    'group' => 'admissions',  'heading' => 'Inpatient', 'actions' => $full),

            /* ---- Reports ---- */
            'reports_patients'       => array('label' => 'Patient & Visit Reports', 'group' => 'reports',     'heading' => 'Reports', 'slug' => 'reports.patients'),
            'reports_clinical'       => array('label' => 'Clinical Reports',        'group' => 'reports',     'heading' => 'Reports', 'slug' => 'reports.clinical'),
            'reports_laboratory'     => array('label' => 'Laboratory Reports',      'group' => 'reports',     'heading' => 'Reports', 'slug' => 'reports.laboratory'),
            'reports_pharmacy'       => array('label' => 'Pharmacy Reports',        'group' => 'reports',     'heading' => 'Reports', 'slug' => 'reports.pharmacy'),
            'reports_billing'        => array('label' => 'Billing & Finance Reports', 'group' => 'reports',   'heading' => 'Reports', 'slug' => 'reports.billing'),
            'reports_revenue'        => array('label' => 'Revenue Report', 'group' => 'reports',     'heading' => 'Reports', 'slug' => 'reports.revenue'),

            /* ---- Administration ---- */
            'staff'                  => array('label' => 'Staff',                   'group' => 'staff',       'heading' => 'Administration', 'actions' => $full),
            'doctors'                => array('label' => 'Doctors',                 'group' => 'staff',       'heading' => 'Administration', 'actions' => $full),
            'departments'            => array('label' => 'Departments',             'group' => 'departments', 'heading' => 'Administration', 'actions' => $full),
            'audit_logs'             => array('label' => 'Audit Logs',              'group' => 'administration', 'heading' => 'Administration', 'slug' => 'admin.audit_logs'),
            'notifications'          => array('label' => 'Notifications',           'group' => 'administration', 'heading' => 'Administration', 'slug' => 'admin.notifications'),
            'settings'               => array('label' => 'Settings',                'group' => 'settings',    'heading' => 'Administration', 'actions' => $full)
        );

        /* Pharmacy edition: only the shop's own modules. */
        if (hms_is_pharmacy()) {
            $keep = array_flip(hms_pharmacy_permission_modules());
            $modules = array_intersect_key($modules, $keep);
            $modules['reports_revenue']['label'] = 'Sales Revenue Report';
            $modules['reports_pharmacy']['label'] = 'Stock, Expiry & Sales Reports';
            return $modules;
        }

        /* Clinic edition: no admissions, wards, beds or nursing to grant. */
        if (!hms_inpatient_enabled()) {
            foreach (hms_inpatient_permission_modules() as $key) {
                unset($modules[$key]);
            }
            $modules['reports_revenue']['label'] = 'Clinic Revenue Report';
        }

        return $modules;
    }

    /**
     * Flattens hms_permission_modules() into one task per permission slug -
     * what the Roles & Permissions screen draws and saves.
     */
    function hms_permission_tasks()
    {
        $tasks   = array();
        $actions = hms_permission_actions();

        foreach (hms_permission_modules() as $moduleKey => $meta) {

            $group      = isset($meta['heading']) ? $meta['heading'] : (isset($meta['group']) ? $meta['group'] : 'Other');
            $moduleLabel = $meta['label'];

            /* Single-screen permission: one checkbox, keeping its own slug. */
            if (isset($meta['slug'])) {
                $tasks[$meta['slug']] = array(
                    'label'        => $moduleLabel . ' — Access',
                    'module'       => $moduleKey,
                    'module_label' => $moduleLabel,
                    'group'        => $group,
                    'action'       => 'view',
                    'action_label' => 'Access'
                );
                continue;
            }

            /* Data module: the seven actions, or just the ones it declares. */
            $moduleActions = (isset($meta['actions']) && is_array($meta['actions']))
                ? array_intersect_key($actions, array_flip($meta['actions']))
                : $actions;

            foreach ($moduleActions as $actionKey => $actionLabel) {
                $tasks[$moduleKey . '.' . $actionKey] = array(
                    'label'        => $moduleLabel . ' — ' . $actionLabel,
                    'module'       => $moduleKey,
                    'module_label' => $moduleLabel,
                    'group'        => $group,
                    'action'       => $actionKey,
                    'action_label' => $actionLabel
                );
            }
        }

        return $tasks;
    }

    /**
     * Which permission each admin sidebar entry needs. Entries missing from
     * this map are always shown - Dashboard, and the two scheduling screens
     * that carry no data of their own.
     */
    function hms_admin_nav_permissions()
    {
        return array(
            'departments'    => 'departments.view',
            'staff'          => 'staff.view',
            'doctors'        => 'doctors.view',
            'patients'       => 'patients.view',
            'laboratory'     => 'lab_tests.view',
            'investigations' => 'investigations.catalog',
            'lab-templates'  => 'lab.templates',
            'pharmacy'       => 'medicines.view',
            'suppliers'      => 'suppliers.view',
            'billing'        => 'invoices.view',
            'admissions'     => 'rooms.view',
            'inpatient'      => 'inpatient.view',
            'settings'       => 'settings.view',
            'notifications'  => 'admin.notifications',
            'audit'          => 'admin.audit_logs',
            'reports'        => 'reports.patients'
        );
    }

    /** Task slugs belonging to one module, in action order. */
    function hms_permission_module_slugs($moduleKey)
    {
        $slugs = array();
        foreach (hms_permission_tasks() as $slug => $task) {
            if ($task['module'] === $moduleKey) {
                $slugs[$task['action']] = $slug;
            }
        }
        return $slugs;
    }

    /** Module keys grouped under their heading, for drawing the screen. */
    function hms_permission_groups()
    {
        $groups = array();
        foreach (hms_permission_modules() as $moduleKey => $meta) {
            $group = isset($meta['heading']) ? $meta['heading'] : (isset($meta['group']) ? $meta['group'] : 'Other');
            if (!isset($groups[$group])) {
                $groups[$group] = array();
            }
            $groups[$group][] = $moduleKey;
        }
        return $groups;
    }

    function hms_staff_can($con, $roleSlug, $permissionSlug)
    {
        if (in_array($roleSlug, hms_unrestricted_roles(), true)) {
            return true;
        }
        if (!hms_table_exists($con, 'permissions') || !hms_table_exists($con, 'role_permissions') || !hms_table_exists($con, 'roles')) {
            return false;
        }
        $row = hms_fetch_one(
            $con,
            'SELECT p.slug FROM permissions p
             JOIN role_permissions rp ON rp.permission_id = p.id
             JOIN roles r ON r.id = rp.role_id
             WHERE r.slug = ? AND r.is_active = 1 AND p.slug = ? LIMIT 1',
            'ss', array($roleSlug, $permissionSlug)
        );
        if ($row) {
            return true;
        }
        // Legacy module-only permissions still count as View during migration.
        if (substr($permissionSlug, -5) === '.view') {
            $legacySlug = substr($permissionSlug, 0, -5);
            return (bool) hms_fetch_one(
                $con,
                'SELECT p.slug FROM permissions p
                 JOIN role_permissions rp ON rp.permission_id = p.id
                 JOIN roles r ON r.id = rp.role_id
                 WHERE r.slug = ? AND r.is_active = 1 AND p.slug = ? LIMIT 1',
                'ss', array($roleSlug, $legacySlug)
            );
        }
        return false;
    }

    function hms_require_permission($con, $permissionSlug, $redirect = 'logout.php')
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $role = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
        if (in_array($role, hms_unrestricted_roles(), true)) {
            return true;
        }
        if ($role === '' || !hms_staff_can($con, $role, $permissionSlug)) {
            hms_flash('danger', 'You do not have permission to perform this action.');
            hms_redirect($redirect);
        }
        return true;
    }

    /**
     * The same question hms_require_admin_access() answers, asked without
     * redirecting - for deciding whether to DRAW a link. A hub that shows a
     * card the visitor cannot open is worse than one that hides it, and the
     * page behind it enforces the rule regardless.
     */
    function hms_staff_can_report($con, $permissionSlug)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (hms_is_unrestricted()) {
            return true;
        }
        $role = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
        return $role !== '' && hms_staff_can($con, $role, $permissionSlug);
    }

    /**
     * Gate for an admin-area screen that a restricted role (the Manager) can
     * also reach. Unrestricted roles pass straight through; anyone else needs
     * the permission, so a typed URL is refused the same as a hidden link.
     */
    function hms_require_admin_access($con, $permissionSlug, $redirect = 'dashboard.php')
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (hms_is_unrestricted()) {
            return true;
        }
        $role = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
        if ($role === '' || !hms_staff_can($con, $role, $permissionSlug)) {
            hms_flash('warning', 'That screen is not part of your access.');
            hms_redirect($redirect);
        }
        return true;
    }

    /**
     * For screens only a full administrator may open. Roles & Permissions is
     * the one that matters: a restricted role able to edit permissions could
     * simply grant itself back everything it was restricted from.
     */
    function hms_require_unrestricted($redirect = 'dashboard.php')
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!hms_is_unrestricted()) {
            hms_flash('warning', 'Only a full administrator can manage roles and permissions.');
            hms_redirect($redirect);
        }
        return true;
    }

    function hms_sync_module_permissions($con)
    {
        if (!hms_table_exists($con, 'permissions') || !hms_table_exists($con, 'role_permissions') || !hms_table_exists($con, 'roles')) {
            return;
        }
        $patientsModuleCreated = false;
        foreach (hms_permission_modules() as $key => $meta) {
            /* Single-screen modules carry their own slug, so a row named after
               the module key would just be an unusable duplicate that nothing
               grants and nothing checks. Only data modules get one, because
               hms_staff_can() still falls back to the bare slug as "view". */
            if (isset($meta['slug'])) {
                continue;
            }
            if (!hms_fetch_one($con, 'SELECT id FROM permissions WHERE slug = ?', 's', array($key))) {
                hms_execute($con, 'INSERT INTO permissions(name, slug, module) VALUES(?, ?, ?)', 'sss', array($meta['label'], $key, $meta['group']));
                if ($key === 'patients') {
                    $patientsModuleCreated = true;
                }
            }
        }
        foreach (hms_permission_tasks() as $slug => $meta) {
            if (!hms_fetch_one($con, 'SELECT id FROM permissions WHERE slug = ?', 's', array($slug))) {
                hms_execute($con, 'INSERT INTO permissions(name, slug, module) VALUES(?, ?, ?)', 'sss', array($meta['label'], $slug, $meta['group']));
            }
        }
        // First-run migration: preserve the old module access by granting all seven
        // tasks for every module the role already had. Once granular permissions exist,
        // this block never overwrites admin changes.
        $roles=hms_fetch_all($con,"SELECT id, slug FROM roles WHERE slug IN ('receptionist','nurse','laboratory-technician','pharmacist') AND is_active=1");
        $modules=hms_permission_modules();
        $tasks=hms_permission_tasks();
        foreach($roles as $roleRow){
            $roleId=(int)$roleRow['id'];
            $taskCount=(int)hms_scalar($con,"SELECT COUNT(*) FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=? AND p.slug LIKE ?",'is',array($roleId,'%.%'));
            if($taskCount>0) continue;
            $legacyRows=hms_fetch_all($con,'SELECT p.slug FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id WHERE rp.role_id=?','i',array($roleId));
            foreach($legacyRows as $legacy){
                $moduleSlug=$legacy['slug'];
                if(!isset($modules[$moduleSlug])) continue;
                foreach($tasks as $taskSlug=>$meta){
                    if($meta['module']!==$moduleSlug) continue;
                    $permission=hms_fetch_one($con,'SELECT id FROM permissions WHERE slug=?','s',array($taskSlug));
                    if($permission){
                        hms_execute($con,'INSERT IGNORE INTO role_permissions(role_id,permission_id) VALUES(?,?)','ii',array($roleId,(int)$permission['id']));
                    }
                }
            }
        }
        // Receptionists manage patient registration records by default. The admin
        // can refine these grants later from Roles & Permissions.
        $receptionRole = hms_fetch_one($con, "SELECT id FROM roles WHERE slug='receptionist' AND is_active=1 LIMIT 1");
        if ($patientsModuleCreated && $receptionRole) {
            $roleId = (int) $receptionRole['id'];
            $patientTaskCount = (int) hms_scalar(
                $con,
                "SELECT COUNT(*) FROM role_permissions rp
                 JOIN permissions p ON p.id=rp.permission_id
                 WHERE rp.role_id=? AND p.slug LIKE 'patients.%'",
                'i',
                array($roleId)
            );
            if ($patientTaskCount === 0) {
                foreach (array('view', 'create', 'edit', 'delete') as $action) {
                    $permission = hms_fetch_one($con, 'SELECT id FROM permissions WHERE slug=? LIMIT 1', 's', array('patients.' . $action));
                    if ($permission) {
                        hms_execute(
                            $con,
                            'INSERT IGNORE INTO role_permissions(role_id,permission_id) VALUES(?,?)',
                            'ii',
                            array($roleId, (int) $permission['id'])
                        );
                    }
                }
            }
        }

    }

    function hms_staff_allowed_modules($con, $roleSlug)
    {
        if (in_array($roleSlug, hms_unrestricted_roles(), true)) return array_keys(hms_permission_modules());
        if (!hms_table_exists($con, 'permissions') || !hms_table_exists($con, 'role_permissions') || !hms_table_exists($con, 'roles')) return array();
        $rows=hms_fetch_all($con,'SELECT p.slug FROM permissions p JOIN role_permissions rp ON rp.permission_id=p.id JOIN roles r ON r.id=rp.role_id WHERE r.slug=? AND r.is_active=1','s',array($roleSlug));
        $allowed=array(); $modules=hms_permission_modules();
        foreach($rows as $row){
            $slug=$row['slug'];
            if(substr($slug,-5)==='.view') $slug=substr($slug,0,-5);
            if(isset($modules[$slug])) $allowed[]=$slug;
        }
        return array_values(array_unique($allowed));
    }

    /**
     * Role slugs that ship with the system. Kept for backward compatibility with
     * pages that still special-case the original five staff roles.
     */
    function hms_builtin_staff_roles()
    {
        if (hms_is_pharmacy()) {
            return array('pharmacist');
        }
        if (!hms_inpatient_enabled()) {
            return array('receptionist', 'laboratory-technician', 'pharmacist');
        }
        return array('receptionist', 'nurse', 'laboratory-technician', 'pharmacist');
    }

    function hms_admin_roles()
    {
        return hms_admin_equivalent_roles();
    }

    /**
     * Every staff role slug the system should treat as staff: the built-in five
     * plus any additional role the administrator created in Roles & Permissions.
     * This replaces the hard-coded role whitelists that used to be scattered
     * across crud.php, permissions.php and the navigation builder.
     */
    function hms_staff_role_slugs($con)
    {
        $slugs = hms_builtin_staff_roles();
        if (!hms_table_exists($con, 'roles')) {
            return $slugs;
        }
        $excluded = array_merge(hms_admin_roles(), array('doctor', 'patient'));
        if (!hms_inpatient_enabled()) {
            $excluded[] = 'nurse';   /* inpatient-only role */
        }
        if (hms_is_pharmacy()) {
            $excluded = array_merge($excluded, hms_clinical_role_slugs());
        }
        $rows = hms_fetch_all($con, 'SELECT slug FROM roles WHERE is_active = 1');
        foreach ($rows as $row) {
            $slug = trim((string) $row['slug']);
            if ($slug === '' || in_array($slug, $excluded, true)) {
                continue;
            }
            if (!in_array($slug, $slugs, true)) {
                $slugs[] = $slug;
            }
        }
        return $slugs;
    }

    function hms_is_staff_role($con, $role)
    {
        $role = (string) $role;
        return $role !== '' && in_array($role, hms_staff_role_slugs($con), true);
    }

    /**
     * True for a staff role that has no dedicated module folder of its own and
     * therefore works through staff-workspace.php and the shared admin CRUD.
     */
    function hms_is_custom_role($con, $role)
    {
        return hms_is_staff_role($con, $role) && !in_array((string) $role, hms_builtin_staff_roles(), true);
    }

    /**
     * Icon + destination for each permission module, as an absolute path so the
     * link works from any directory depth. An empty destination means the module
     * has no shared page a custom role can be sent to yet.
     */
    function hms_module_links()
    {
        $base = rtrim(hms_base_url(), '/');
        $crud = $base . '/admin/crud.php?module=';
        return array(
            'departments' => array('bi-diagram-3', $crud . 'departments'),
            'staff' => array('bi-person-lines-fill', $crud . 'staff'),
            'patients' => array('bi-people', ''),
            'medicine_categories' => array('bi-tags', $crud . 'medicine_categories'),
            'medicines' => array('bi-capsule', $crud . 'medicines'),
            'suppliers' => array('bi-truck', $crud . 'suppliers'),
            'lab_categories' => array('bi-journal-medical', $crud . 'lab_categories'),
            'lab_tests' => array('bi-clipboard2-pulse', $crud . 'lab_tests'),
            'rooms' => array('bi-door-open', !hms_inpatient_enabled() ? '' : $crud . 'rooms'),
            'beds' => array('bi-hospital', !hms_inpatient_enabled() ? '' : $crud . 'beds'),
            'inpatient' => array('bi-person-badge', ''),
            'wards' => array('bi-building', !hms_inpatient_enabled() ? '' : $crud . 'wards'),
            'nursing' => array('bi-heart-pulse', ''),
            'invoices' => array('bi-receipt', $crud . 'invoices'),
            'payments' => array('bi-cash-coin', $crud . 'payments'),
            'settings' => array('bi-gear', $crud . 'settings')
        );
    }

    /* ------------------------------------------------------------------
     * Consultation fee billing.
     * Reception types the fee at check-in, takes the payment and prints the
     * receipt. A visit is not released to the doctor until its consultation
     * invoice is Paid.
     * ------------------------------------------------------------------ */

    /**
     * Raise a Pending consultation invoice for a visit and link it back to that
     * visit. Returns the new invoice id, or 0 if it could not be created.
     */
    function hms_create_consultation_invoice($con, $patientId, $visitId, $amount, $description = 'Consultation Fee')
    {
        $patientId = (int) $patientId;
        $visitId = (int) $visitId;
        $amount = round((float) $amount, 2);

        if ($patientId <= 0 || $visitId <= 0 || $amount < 0) {
            return 0;
        }
        if (!hms_table_exists($con, 'invoices') || !hms_table_exists($con, 'invoice_items')) {
            return 0;
        }

        /* One consultation invoice per visit. */
        $existing = hms_visit_consultation_invoice($con, $visitId);
        if ($existing) {
            return (int) $existing['id'];
        }

        $invoiceNo = hms_generate_invoice_no($con, 'CONS');
        $description = trim((string) $description);
        if ($description === '') {
            $description = 'Consultation Fee';
        }

        hms_execute(
            $con,
            'INSERT INTO invoices(invoice_no, patient_id, visit_id, subtotal, discount, tax, total_amount, status)
             VALUES(?, ?, ?, ?, 0, 0, ?, "Pending")',
            'siidd',
            array($invoiceNo, $patientId, $visitId, $amount, $amount)
        );
        $invoiceId = (int) mysqli_insert_id($con);
        if ($invoiceId <= 0) {
            return 0;
        }

        hms_execute(
            $con,
            'INSERT INTO invoice_items(invoice_id, item_type, description, quantity, unit_price, total_price)
             VALUES(?, "Consultation", ?, 1, ?, ?)',
            'isdd',
            array($invoiceId, $description, $amount, $amount)
        );

        if (hms_column_exists($con, 'patient_visits', 'consultation_invoice_id')) {
            hms_execute(
                $con,
                'UPDATE patient_visits SET consultation_invoice_id = ? WHERE id = ?',
                'ii',
                array($invoiceId, $visitId)
            );
        }

        return $invoiceId;
    }

    /**
     * The consultation invoice attached to a visit, or null. Falls back to a
     * lookup by invoice item type so visits created before the migration and
     * invoices raised by other screens are still found.
     */
    function hms_visit_consultation_invoice($con, $visitId)
    {
        $visitId = (int) $visitId;
        if ($visitId <= 0 || !hms_table_exists($con, 'invoices')) {
            return null;
        }

        if (hms_column_exists($con, 'patient_visits', 'consultation_invoice_id')) {
            $row = hms_fetch_one(
                $con,
                'SELECT i.* FROM invoices i
                 JOIN patient_visits v ON v.consultation_invoice_id = i.id
                 WHERE v.id = ? LIMIT 1',
                'i',
                array($visitId)
            );
            if ($row) {
                return $row;
            }
        }

        if (!hms_table_exists($con, 'invoice_items')) {
            return null;
        }

        return hms_fetch_one(
            $con,
            'SELECT i.* FROM invoices i
             JOIN invoice_items it ON it.invoice_id = i.id
             WHERE i.visit_id = ? AND it.item_type = "Consultation"
             ORDER BY i.id DESC LIMIT 1',
            'i',
            array($visitId)
        );
    }

    /**
     * True when the consultation fee for this visit has been settled. A visit
     * with no consultation invoice at all counts as unpaid, so nothing slips
     * past reception unbilled.
     */
    function hms_visit_consultation_paid($con, $visitId)
    {
        $invoice = hms_visit_consultation_invoice($con, $visitId);
        if (!$invoice) {
            return false;
        }
        if ((string) $invoice['status'] === 'Paid') {
            return true;
        }
        /* A zero-value invoice needs no payment row. */
        return (float) $invoice['total_amount'] <= 0;
    }

    /**
     * Field groups of the paper Outpatient Form, shared by the entry screen and
     * the print view so the two can never drift apart.
     */
    function hms_outpatient_checkbox_groups()
    {
        return array(
            'medical_history' => array(
                'label' => 'Medical History',
                'fields' => array(
                    'mh_diabetes' => 'Diabetes',
                    'mh_hypertension' => 'Hypertension',
                    'mh_tuberculosis' => 'Tuberculosis',
                    'mh_ihd' => 'IHD',
                    'mh_stroke' => 'Stroke',
                    'mh_allergy' => 'Allergy',
                    'mh_infection' => 'Infection'
                )
            ),
            'family_history' => array(
                'label' => 'Family History',
                'fields' => array(
                    'fh_dm' => 'DM',
                    'fh_htn' => 'HTN',
                    'fh_ihd' => 'IHD',
                    'fh_tb' => 'TB',
                    'fh_cva' => 'CVA',
                    'fh_asthma' => 'Asthma',
                    'fh_carcinoma' => 'Carcinoma',
                    'fh_scd' => 'SCD',
                    'fh_copd' => 'COPD'
                )
            ),
            'diet' => array(
                'label' => 'Diet',
                'fields' => array(
                    'diet_normal' => 'Normal diet',
                    'diet_low_salt' => 'Low Salt',
                    'diet_low_fat' => 'Low Fat',
                    'diet_high_calorie' => 'High Calorie',
                    'diet_diabetic' => 'Diabetic Diet',
                    'diet_renal' => 'Renal Diet'
                )
            ),
            'plan' => array(
                'label' => 'Plan of Management',
                'fields' => array(
                    'plan_surgical' => 'Surgical',
                    'plan_medical' => 'Medical'
                )
            )
        );
    }

    /** Every checkbox column on outpatient_forms, flattened. */
    function hms_outpatient_checkbox_fields()
    {
        $fields = array();
        foreach (hms_outpatient_checkbox_groups() as $group) {
            foreach (array_keys($group['fields']) as $field) {
                $fields[] = $field;
            }
        }
        return $fields;
    }

    /**
     * The vitals row, defined once.
     *
     * Reception records these at check-in and the doctor sees and may correct
     * them on the Outpatient Form, so both screens read the list from here -
     * a vital added in one place can never go missing in the other.
     */
    function hms_outpatient_vital_fields()
    {
        return array(
            'vital_pulse' => array('label' => 'Pulse', 'placeholder' => 'e.g. 78 bpm'),
            'vital_bp' => array('label' => 'BP', 'placeholder' => 'e.g. 120/80 mmHg'),
            'vital_weight' => array('label' => 'Weight', 'placeholder' => 'e.g. 68 kg'),
            'vital_rr' => array('label' => 'RR', 'placeholder' => 'e.g. 16 breaths/min'),
            'vital_spo2' => array('label' => 'SPO2', 'placeholder' => 'e.g. 98%'),
            'vital_temp' => array('label' => 'Temp', 'placeholder' => 'e.g. 37.0 °C'),
            'vital_pain_score' => array('label' => 'Pain Score', 'placeholder' => 'e.g. 0-10 (0=none, 10=worst)'),
        );
    }

    /** Just the vitals column names. */
    function hms_outpatient_vital_columns()
    {
        return array_keys(hms_outpatient_vital_fields());
    }

    /** Free-text and select columns on outpatient_forms, in form order. */
    function hms_outpatient_text_fields()
    {
        return array(
            'consultant_doctor', 'department_unit',
            'vital_pulse', 'vital_bp', 'vital_weight', 'vital_rr', 'vital_spo2', 'vital_temp', 'vital_pain_score',
            'presenting_complaints', 'mh_details', 'surgical_history',
            'obs_g', 'obs_p', 'obs_a', 'obs_ga', 'obs_menopause', 'obstetric_history',
            'fh_other',
            'appetite', 'anthro_mac', 'anthro_tsf', 'anthro_bmi', 'anthro_cachexia', 'weight_change',
            'dietary_requirements', 'dietary_restrictions', 'food_drug_allergies',
            'clinical_findings', 'investigations_labs', 'investigations_imaging', 'plan_notes',
            'to_admit', 'admit_unit', 'admitting_doctor'
        );
    }

    /** Allowed values for the ENUM columns, so a tampered POST cannot reach SQL. */
    function hms_outpatient_enums()
    {
        return array(
            'department_unit' => array('', 'Surgical', 'Medical', 'OBGYN'),
            'obs_menopause' => array('', 'Yes', 'No'),
            'appetite' => array('', 'Normal', 'Increased', 'Decreased'),
            'weight_change' => array('', 'None', 'Loss', 'Gain'),
            'to_admit' => array('', 'Yes', 'No'),
            'admit_unit' => array('', 'Surgical', 'Medical', 'Ob/Gyn', 'Ward', 'ICU')
        );
    }

    function hms_nav_items($con, $role)
    {
        /*
         * Every admin-area page passes the literal 'admin' here, because that
         * is the folder it lives in - not because the person signed in is one.
         * A Manager therefore used to be handed the full administrator menu,
         * Billing and Roles & Permissions included, and only found out those
         * screens were closed by clicking them.
         *
         * When the page asks for an admin menu and the person really is one of
         * the admin-area roles, build the menu for WHO THEY ARE instead.
         */
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $sessionRole = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
        if ($sessionRole !== ''
            && in_array($role, hms_admin_equivalent_roles(), true)
            && in_array($sessionRole, hms_admin_equivalent_roles(), true)) {
            $role = $sessionRole;
        }

        if (in_array($role, hms_admin_equivalent_roles(), true)) {
            $items = array(
                array('dashboard', 'Dashboard', 'dashboard.php', 'bi-speedometer2'),
                array('departments', 'Departments', 'crud.php?module=departments', 'bi-diagram-3'),
                array('staff', 'Staff', 'crud.php?module=staff', 'bi-person-lines-fill'),
                array('permissions', 'Roles & Permissions', 'permissions.php', 'bi-shield-lock'),
                array('appointments', 'Appointments', 'appointment-history.php', 'bi-calendar-check'),
                array('availability', 'Availability', 'doctor-availability.php', 'bi-clock-history'),
                array('laboratory', 'Laboratory', 'crud.php?module=lab_tests', 'bi-clipboard2-pulse'),
                array('investigations', 'Investigation Catalogue', 'investigation-catalog.php', 'bi-journal-medical'),
                array('lab-templates', 'Lab Result Templates', 'lab-templates.php', 'bi-card-checklist'),
                array('pharmacy', 'Pharmacy', 'crud.php?module=medicines', 'bi-capsule'),
                array('billing', 'Billing', 'crud.php?module=invoices', 'bi-receipt'),
                array('suppliers', 'Suppliers', 'crud.php?module=suppliers', 'bi-truck'),
                array('admissions', 'Admissions', 'inpatient-dashboard.php', 'bi-hospital'),
                array('inpatient', 'Inpatient', 'inpatient-dashboard.php', 'bi-person-badge'),
                array('settings', 'Settings', 'crud.php?module=settings', 'bi-gear'),
                array('notifications', 'Notifications', 'notifications.php', 'bi-bell'),
                array('audit', 'Audit Logs', 'audit-logs.php', 'bi-shield-check'),
                array('doctors', 'Doctors', 'manage-doctors.php', 'bi-person-badge'),
                array('patients', 'Patients', 'manage-patient.php', 'bi-people'),
                array('reports', 'Reports', 'reports.php', 'bi-file-earmark-text')
            );

            /*
             * Pharmacy edition: the owner's menu is the shop itself. The sales
             * and stock screens live in pharmacy/, so every link is spelled
             * from the hms root ("../admin/...", "../pharmacy/...") and works
             * whichever of the two folders the page is in.
             */
            if (hms_is_pharmacy()) {
                $items = array(
                    array('dashboard', 'Dashboard', '../admin/dashboard.php', 'bi-speedometer2'),
                    array('pos', 'New Sale', '../pharmacy/pos.php', 'bi-cart-plus'),
                    array('sales', 'Sales', '../pharmacy/sales.php', 'bi-receipt-cutoff'),
                    array('stock-in', 'Receive Stock', '../pharmacy/stock-in.php', 'bi-box-arrow-in-down'),
                    array('adjust', 'Stock Adjustments', '../pharmacy/stock-adjust.php', 'bi-sliders'),
                    array('pharmacy', 'Medicines', '../admin/crud.php?module=medicines', 'bi-capsule'),
                    array('price-list', 'Price List', '../pharmacy/price-list.php', 'bi-tags'),
                    array('categories', 'Medicine Categories', '../admin/crud.php?module=medicine_categories', 'bi-bookmarks'),
                    array('suppliers', 'Suppliers', '../admin/crud.php?module=suppliers', 'bi-truck'),
                    array('staff', 'Staff', '../admin/crud.php?module=staff', 'bi-person-lines-fill'),
                    array('permissions', 'Roles & Permissions', '../admin/permissions.php', 'bi-shield-lock'),
                    array('billing', 'Billing', '../admin/crud.php?module=invoices', 'bi-receipt'),
                    array('settings', 'Settings', '../admin/crud.php?module=settings', 'bi-gear'),
                    array('website', 'Website Pages', '../admin/about-us.php', 'bi-globe2'),
                    array('messages', 'Website Messages', '../admin/unread-queries.php', 'bi-envelope'),
                    array('notifications', 'Notifications', '../admin/notifications.php', 'bi-bell'),
                    array('audit', 'Audit Logs', '../admin/audit-logs.php', 'bi-shield-check'),
                    array('reports', 'Reports', '../pharmacy/reports.php', 'bi-file-earmark-text')
                );
            }

            /* Clinic edition: no Admissions / Inpatient entries. */
            if (!hms_inpatient_enabled()) {
                $items = array_values(array_filter($items, function ($item) {
                    return !in_array($item[0], array('admissions', 'inpatient'), true);
                }));
            }

            /* Manager is an administrator except for money, so the Billing
               data module leaves the sidebar for that role. crud.php refuses
               it as well - hiding a link is not access control. */
            if (!hms_role_sees_billing_reports($role)) {
                $items = array_values(array_filter($items, function ($item) {
                    return $item[0] !== 'billing';
                }));
            }

            /*
             * A restricted admin-area role - the Manager - only sees the
             * entries it has been granted. The pages themselves check the same
             * permission, so this is tidiness rather than the access control.
             * Dashboard always stays, otherwise the role has nowhere to land.
             */
            if (!hms_is_unrestricted($role)) {
                $needs = hms_admin_nav_permissions();
                $items = array_values(array_filter($items, function ($item) use ($con, $role, $needs) {
                    /* Roles & Permissions is a full administrator's screen -
                       see hms_require_unrestricted() - so it never appears for
                       a restricted role rather than leaving a dead link. */
                    if ($item[0] === 'permissions') {
                        return false;
                    }
                    if (!isset($needs[$item[0]])) {
                        return true;              /* nothing to check against */
                    }
                    return hms_staff_can($con, $role, $needs[$item[0]]);
                }));
            }

            return $items;
        }



        // if ($role === 'doctor') {
        //     return array(
        //         array('dashboard', 'Dashboard', 'dashboard.php', 'bi-speedometer2'),
        //         array('appointments', 'Appointments', 'appointment-history.php', 'bi-calendar-check'),
        //         array('availability', 'Availability', 'availability.php', 'bi-clock-history'),
        //         array('prescriptions', 'Prescriptions', 'clinical-prescriptions.php', 'bi-file-medical'),
        //         array('patients', 'Patients', 'manage-patient.php', 'bi-people'),
        //         array('search', 'Search', 'search.php', 'bi-search')
        //     );
        // }

        if ($role === 'doctor') {
            $doctorItems = array(
                array('dashboard', 'Dashboard', 'dashboard.php', 'bi-speedometer2'),
                array('queue', 'Patient Queue', 'queue.php', 'bi-person-lines-fill'),
                array('outpatient', 'Outpatient Forms', 'outpatient-forms.php', 'bi-clipboard2-heart'),
                array('appointments', 'Appointments', 'appointment-history.php', 'bi-calendar-check'),
                array('availability', 'Availability', 'availability.php', 'bi-clock-history'),
                array('prescriptions', 'Prescriptions', 'clinical-prescriptions.php', 'bi-file-medical'),
                array('admission-request', 'Admissions', 'admission-forms.php', 'bi-hospital'),
                array('patients', 'Patients', 'manage-patient.php', 'bi-people'),
                array('reports', 'Clinical Reports', 'reports.php', 'bi-file-earmark-text'),
                array('search', 'Search', 'search.php', 'bi-search')
            );
            if (!hms_inpatient_enabled()) {
                $doctorItems = array_values(array_filter($doctorItems, function ($item) {
                    return $item[0] !== 'admission-request';
                }));
            }
            return $doctorItems;
        }
        if (in_array($role, array('receptionist', 'nurse', 'laboratory-technician', 'pharmacist'), true)) {
            hms_sync_module_permissions($con);
            $allowed = hms_staff_allowed_modules($con, $role);
            $groupNav = array(
                'departments' => array('Departments', '../admin/crud.php?module=departments', 'bi-diagram-3'),
                'staff' => array('Staff', '../admin/crud.php?module=staff', 'bi-person-badge'),
                'pharmacy' => array('Pharmacy', '../admin/crud.php?module=medicines', 'bi-capsule'),
                'suppliers' => array('Suppliers', '../admin/crud.php?module=suppliers', 'bi-truck'),
                'laboratory' => array('Laboratory', '../admin/crud.php?module=lab_tests', 'bi-clipboard2-pulse'),
                'admissions' => array('Admissions', '../admin/inpatient-dashboard.php', 'bi-hospital',),
                'inpatient' => array('Inpatient', '../admin/inpatient-dashboard.php', 'bi-person-badge'),
                'billing' => array('Billing', '../admin/crud.php?module=invoices', 'bi-receipt'),
                'settings' => array('Settings', '../admin/crud.php?module=settings', 'bi-gear')
            );

            $grantedGroups = array();
            foreach (hms_permission_modules() as $moduleKey => $meta) {
                if (in_array($moduleKey, $allowed, true)) {
                    $grantedGroups[$meta['group']] = true;
                }
            }

            $items = array(array('dashboard', 'Dashboard', 'dashboard.php', 'bi-speedometer2'));
            if ($role === 'receptionist') {
                if (hms_staff_can($con, $role, 'patients.view')) {
                    $items[] = array('patients', 'Patients', 'patients.php', 'bi-people');
                    $items[] = array('visits', 'Check-in', 'check-in.php', 'bi-person-check');
                    $items[] = array('consultation-payments', 'Consultation Payments', 'consultation-payments.php', 'bi-cash-coin');
                    $items[] = array('investigation-payments', 'Investigation Payments', 'investigation-payments.php', 'bi-clipboard2-pulse');
                    if (hms_inpatient_enabled()) {
                        $items[] = array('admission-payments', 'Admission Payments', 'admission-payments.php', 'bi-hospital');
                        $items[] = array('inpatient', 'Inpatient Admission', 'inpatient-admit.php', 'bi-hospital');
                    }
                }
                $items[] = array('reports', 'Patient Reports', 'reports.php', 'bi-file-earmark-text');
                /*
                 * The Billing & Finance entry is only added for a role allowed
                 * to read hospital money. Reception is not one - the pages
                 * themselves refuse it too, so this is tidiness, not the
                 * access control.
                 */
                if (hms_role_sees_billing_reports($role)) {
                    $items[] = array('billing-reports', 'Billing & Finance', 'report-billing.php', 'bi-cash-coin');
                }
             } elseif ($role === 'laboratory-technician') {
                $items[] = array('laboratory', 'Investigation Worklist', 'requests.php', 'bi-clipboard2-pulse');
                $items[] = array('catalog', 'Test Catalog', 'catalog.php', 'bi-journal-medical');
                $items[] = array('reports', 'Lab Reports', 'reports.php', 'bi-file-earmark-text');
              } elseif ($role === 'pharmacist') {
                /*
                 * Medicine is the only charge the pharmacy takes. Consultation,
                 * investigations and admissions are reception's, so the old
                 * Lab Payments and Admission Payments links are gone from here.
                 */
                if (hms_is_pharmacy()) {
                    /* Stand-alone pharmacy: the counter and the store room. */
                    $items[] = array('pos', 'New Sale', '../pharmacy/pos.php', 'bi-cart-plus');
                    $items[] = array('sales', 'Sales', '../pharmacy/sales.php', 'bi-receipt-cutoff');
                    $items[] = array('stock-in', 'Receive Stock', '../pharmacy/stock-in.php', 'bi-box-arrow-in-down');
                    $items[] = array('adjust', 'Stock Adjustments', '../pharmacy/stock-adjust.php', 'bi-sliders');
                    $items[] = array('medicine-stock', 'Medicines', '../admin/crud.php?module=medicines', 'bi-capsule');
                    $items[] = array('price-list', 'Price List', '../pharmacy/price-list.php', 'bi-tags');
                    $items[] = array('suppliers', 'Suppliers', '../admin/crud.php?module=suppliers', 'bi-truck');
                    $items[] = array('reports', 'Reports', '../pharmacy/reports.php', 'bi-file-earmark-text');
                } else {
                $items[] = array('pharmacy-billing', 'Pharmacy Billing', '../pharmacy/billing.php', 'bi-receipt');
                $items[] = array('prescriptions', 'Dispensing Queue', '../pharmacy/prescriptions.php', 'bi-prescription2');
                $items[] = array('price-list', 'Price List', '../pharmacy/price-list.php', 'bi-tags');
                $items[] = array('medicine-stock', 'Medicine Stock', '../admin/crud.php?module=medicines', 'bi-capsule');
                $items[] = array('reports', 'Pharmacy & Billing Reports', '../pharmacy/reports.php', 'bi-file-earmark-text');
                }
             } elseif ($role === 'nurse') {
                /*
                 * Vitals and nursing notes moved onto the admission screen, so
                 * the old standalone "Nursing Notes" link is gone - it pointed
                 * at a second page that wrote the same observations.
                 */
                $items[] = array('inpatient', 'Inpatients', 'inpatient.php', 'bi-hospital');
                $items[] = array('wards', 'Wards & Beds', 'wards.php', 'bi-building');
                $items[] = array('admissions', 'Admit Patient', '../receptionist/inpatient-admit.php', 'bi-person-plus');
                $items[] = array('reports', 'Inpatient Reports', 'reports.php', 'bi-file-earmark-text');
            }
            /*
             * Roles that now own a module outright should not also get the
             * generic shared link for it. The nurse has real Inpatients and
             * Wards & Beds screens, so the group link to the admin inpatient
             * dashboard would just be a second, worse "Inpatient" entry.
             */
            $ownsModule = array(
                'nurse' => array('inpatient', 'admissions'),
                'receptionist' => array('inpatient', 'admissions')
            );
            $skipGroups = isset($ownsModule[$role]) ? $ownsModule[$role] : array();
            if (!hms_inpatient_enabled()) {
                $skipGroups[] = 'inpatient';
                $skipGroups[] = 'admissions';
            }
            /* The pharmacy edition's menu above is complete on its own. */
            if (hms_is_pharmacy()) {
                $skipGroups = array_keys($groupNav);
            }

            /*
             * A role kept away from hospital money must not get the generic
             * "Billing" link either. It points at the admin invoices list,
             * which crud.php already refuses them (hms_billing_data_modules()),
             * so it was a dead entry. Reception earns this group legitimately -
             * its own Consultation, Investigation and Admission Payments
             * permissions live under "billing" - and an Invoices or Payments
             * grant put the link there too. Same rule the admin sidebar uses.
             */
            if (!hms_role_sees_billing_reports($role)) {
                $skipGroups[] = 'billing';
            }

            foreach ($groupNav as $groupKey => $info) {
                if (in_array($groupKey, $skipGroups, true)) {
                    continue;
                }
                if (!empty($grantedGroups[$groupKey])) {
                    $items[] = array($groupKey, $info[0], $info[1], $info[2]);
                }
            }
            /*
             * These roles also open shared screens in other folders (the admin
             * Medicine Stock list, Laboratory tests, the lab's report pages).
             * Relative links like "dashboard.php" then pointed into THAT folder
             * - a pharmacist clicking Dashboard from Medicine Stock landed on
             * the admin dashboard and was signed out. Anchor every relative
             * link to the role's own folder so the menu works from anywhere.
             */
            $roleFolders = array(
                'receptionist' => 'receptionist',
                'nurse' => 'nurse',
                'laboratory-technician' => 'lab',
                'pharmacist' => 'pharmacy'
            );
            if (isset($roleFolders[$role])) {
                foreach ($items as $i => $item) {
                    $href = (string) $item[2];
                    if ($href !== '' && strpos($href, '../') !== 0 && strpos($href, '/') !== 0 && strpos($href, 'http') !== 0) {
                        $items[$i][2] = '../' . $roleFolders[$role] . '/' . $href;
                    }
                }
            }

            // Remove duplicate labels/URLs so sidebar choices never overlap or behave like multi-select.
            $unique = array();
            $seen = array();
            foreach ($items as $item) {
                $key = $item[1] . '|' . $item[2];
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $unique[] = $item;
            }
            return $unique;
        }
     
       

        /*
         * Custom roles created in Roles & Permissions have no module folder of
         * their own, so their sidebar is built entirely from granted modules and
         * points at the shared admin CRUD screens.
         */
        if (hms_is_staff_role($con, $role)) {
            hms_sync_module_permissions($con);
            $allowed = hms_staff_allowed_modules($con, $role);
            $links = hms_module_links();
            $base = rtrim(hms_base_url(), '/');
            $items = array(array('dashboard', 'Workspace', $base . '/staff-workspace.php', 'bi-speedometer2'));
            foreach (hms_permission_modules() as $moduleKey => $meta) {
                if (!in_array($moduleKey, $allowed, true)) continue;
                if (empty($links[$moduleKey][1])) continue;
                $items[] = array($moduleKey, $meta['label'], $links[$moduleKey][1], $links[$moduleKey][0]);
            }
            return $items;
        }

        return array(
            array('dashboard', 'Dashboard', 'dashboard.php', 'bi-speedometer2'),
            array('appointments', 'Appointments', 'appointment-history.php', 'bi-calendar-check'),
            array('history', 'Medical History', 'manage-medhistory.php', 'bi-journal-medical'),
            array('profile', 'Profile', 'edit-profile.php', 'bi-person')
        );
    }

    function hms_auth_header($title, $heading, $subtitle = '', $homeHref = '../index.php')
    {
        $flash = hms_get_flash();
        $hmsFavicon = rtrim(dirname(rtrim(hms_base_url(), '/')), '/') . '/assets/images/logo.png?v=2';
        ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo hms_e($title); ?></title>
    <link rel="icon" type="image/png" href="<?php echo hms_e($hmsFavicon); ?>">
    <link rel="shortcut icon" href="<?php echo hms_e($hmsFavicon); ?>">
    <link rel="apple-touch-icon" href="<?php echo hms_e($hmsFavicon); ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <?php echo hms_brand_css(); ?>
    <?php hms_sweetalert_assets($flash); ?>
    <style>
        :root {
            --brand-navy: #053b3a;
            --brand-blue: #0f8a7e;
            --brand-blue-2: #14a38f;
            --brand-cyan: #22c55e;
            --brand-soft: #ecf8f4;
            --auth-ink: #06302e;
            --auth-muted: #64748b;
            --auth-line: #d3ebe4;
        }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif;
            color: var(--auth-ink);
            background:
                radial-gradient(circle at 85% 15%, rgba(34,197,94,.18), transparent 28%),
                radial-gradient(circle at 10% 85%, rgba(15,138,126,.12), transparent 30%),
                linear-gradient(135deg, #f5fcf9 0%, #eafaf5 52%, #e2f5ee 100%);
        }
        

        .auth-shell {
    min-height: 100vh;
    display: grid;
    /* grid-template-columns: minmax(560px, 650px) minmax(0, 1fr); */
     grid-template-columns: 1fr 1fr;
}
        .auth-panel {
            padding: 34px clamp(24px, 4vw, 58px);
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,.96);
            border-right: 1px solid rgba(219,231,245,.9);
        }
        .auth-card {
            width: 100%;
            max-width: 530px;
            padding: 34px;
            border: 1px solid var(--auth-line);
            border-radius: 26px;
            background: #fff;
            box-shadow: 0 24px 70px rgba(5,59,58,.12);
        }
        .auth-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--brand-navy);
            font-weight: 800;
            margin-bottom: 28px;
        }
        .auth-brand img {
            width: 58px;
            height: 58px;
            object-fit: contain;
        }
        .auth-brand-text { line-height: 1.05; }
        .auth-brand-text strong { display: block; font-size: 18px; letter-spacing: .02em; }
        .auth-brand-text span { display: block; margin-top: 4px; color: var(--brand-blue); font-size: 11px; letter-spacing: .16em; font-weight: 800; }
        .auth-card h1 {
            font-size: clamp(28px, 4vw, 36px);
            line-height: 1.15;
            margin: 0 0 8px;
            font-weight: 800;
            color: var(--brand-navy);
        }
        .auth-subtitle { color: var(--auth-muted); margin-bottom: 26px; }
        .auth-label { font-weight: 700; color: #17345e; }
        .auth-input-group .input-group-text {
            width: 50px;
            justify-content: center;
            background: #f7fcfa;
            border-color: #d2e8e1;
            color: var(--brand-blue);
        }
        .auth-input-group .form-control {
            min-height: 52px;
            border-color: #d2e8e1;
            color: var(--auth-ink);
        }
        .auth-input-group .form-control:focus {
            border-color: var(--brand-blue-2);
            box-shadow: 0 0 0 .2rem rgba(13,127,242,.12);
        }
        .auth-input-group .input-group-text:first-child { border-radius: 14px 0 0 14px; }
        .auth-input-group .form-control:last-child { border-radius: 0 14px 14px 0; }
        .auth-password-toggle {
            border: 1px solid #d2e8e1;
            border-left: 0;
            background: #fff;
            color: #6b7f9e;
            width: 52px;
            border-radius: 0 14px 14px 0;
        }
        .auth-password-toggle:hover { color: var(--brand-blue); }
        .btn-brand {
            min-height: 54px;
            border: 0;
            border-radius: 14px;
            color: #fff;
            font-weight: 800;
            background: linear-gradient(100deg, var(--brand-navy), var(--brand-blue), var(--brand-blue-2));
            box-shadow: 0 12px 28px rgba(15,138,126,.25);
        }
        .btn-brand:hover, .btn-brand:focus {
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 16px 34px rgba(15,138,126,.32);
        }
        .auth-side {
            position: relative;
            overflow: hidden;
            min-height: 100vh;
            padding: clamp(42px, 7vw, 90px);
            display: flex;
            align-items: center;
            background:#053b3a;
            isolation:isolate;
        }
        .auth-side::before,
        .auth-side::after {
            content: "";
            position: absolute;
            z-index:0;
            pointer-events:none;
            border-radius: 50%;
            border: 1px solid rgba(255,255,255,.16);
        }
        .auth-side::before { width: 520px; height: 520px; right: -180px; top: -180px; box-shadow: 0 0 0 70px rgba(255,255,255,.035), 0 0 0 140px rgba(255,255,255,.025); }
        .auth-side::after { width: 360px; height: 360px; left: -190px; bottom: -210px; }
        .auth-side-overlay { position:absolute; inset:0; z-index:2; background:linear-gradient(135deg,rgba(5,59,58,.78),rgba(15,138,126,.38)); }
        .auth-side-inner { position: relative; z-index: 3; max-width: 660px; color: #fff; }
        .auth-side-logo {
            width: 92px;
            height: 92px;
            padding: 8px;
            border-radius: 24px;
            object-fit: contain;
            background: rgba(255,255,255,.97);
            box-shadow: 0 18px 45px rgba(0,0,0,.18);
            margin-bottom: 28px;
        }
        .auth-side h2 { font-size: clamp(34px, 5vw, 58px); line-height: 1.04; font-weight: 850; letter-spacing: -.035em; }
        .auth-side p { max-width: 600px; color: rgba(255,255,255,.82); font-size: 18px; line-height: 1.7; }
        .auth-feature {
            min-height: 118px;
            padding: 20px;
            border-radius: 20px;
            border: 1px solid rgba(255,255,255,.16);
            background: rgba(255,255,255,.10);
            backdrop-filter: blur(10px);
        }
.auth-visual {
    position:absolute;
    inset:0;
    z-index:0;
    overflow:hidden;
}
.auth-visual img {
    width:100%;
    height:100%;
    object-fit:cover;
    object-position:center;
    display:block;
}
.auth-visual::after {
    content:"";
    position:absolute;
    inset:0;
    background:linear-gradient(135deg,rgba(5,59,58,.82),rgba(15,138,126,.34));
}
.auth-side-overlay { position:absolute; inset:0; z-index:1; background:linear-gradient(90deg,rgba(5,59,58,.20),rgba(15,138,126,.10)); }


        .auth-feature-icon {
            width: 42px; height: 42px; border-radius: 13px;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(255,255,255,.16); color: #fff; font-size: 20px;
        }
        .auth-feature strong { display: block; margin-top: 14px; }
        .auth-feature span { display: block; margin-top: 3px; color: rgba(255,255,255,.7); font-size: 13px; }
        .auth-footer-note { color: var(--auth-muted); font-size: 14px; }
        .auth-services { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 26px; }
        .auth-services span { display: flex; align-items: center; gap: 8px; padding: 10px 12px; border-radius: 12px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.18); font-size: 13px; font-weight: 600; }
        .auth-services i { color: #86efac; font-size: 16px; }
        a { color: var(--brand-blue); text-decoration: none; }
        a:hover { color: var(--brand-navy); }
        .alert { border-radius: 14px; }
        @media (max-width: 991.98px) {
            .auth-shell { display: block; }
            .auth-side { display: none; }
            .auth-panel { min-height: 100vh; padding: 20px; border-right: 0; }
            .auth-card { padding: 28px 22px; border-radius: 22px; }
        }
    </style>
</head>
<body>
<div class="auth-shell">
    <section class="auth-panel">
        <div class="auth-card">
            <a class="auth-brand" href="<?php echo hms_e($homeHref); ?>" aria-label="<?php echo hms_e(HMS_BRAND_NAME); ?> home">
                <img src="../assets/images/baynax-logo.png?v=2" alt="<?php echo hms_e(HMS_BRAND_NAME); ?> logo">
                <span class="auth-brand-text">
                    <strong><?php echo hms_e(HMS_BRAND_SHORT); ?></strong>
                    <span><?php echo hms_e(strtoupper(HMS_BRAND_TAGLINE)); ?></span>
                </span>
            </a>
            <h1><?php echo hms_e($heading); ?></h1>
            <?php if ($subtitle !== '') { ?><p class="auth-subtitle"><?php echo hms_e($subtitle); ?></p><?php } ?>
<?php
    }

    function hms_auth_footer($extraScripts = '')
    {
        ?>
        </div>
    </section>
    <aside class="auth-side">
        <div class="auth-visual"><img src="../assets/images/baynax-hero.jpg" alt="<?php echo hms_e(HMS_BRAND_NAME); ?>"></div>
        <div class="auth-side-overlay"></div>
        <div class="auth-side-inner">
            <img class="auth-side-logo" src="../assets/images/baynax-logo.png?v=2" alt="<?php echo hms_e(HMS_BRAND_NAME); ?>">
            <div class="small fw-bold text-uppercase mb-3" style="letter-spacing:.18em;color:#b8f5dd;"><?php echo hms_e(HMS_BRAND_NAME); ?></div>
            <?php if (hms_is_pharmacy()) { ?>
            <h2>Sales, stock and expiry in one place.</h2>
            <p class="mt-3">Secure access for the pharmacy counter, the store and the owner.</p>
            <?php } elseif (hms_is_clinic()) { ?>
            <h2>One place for your clinic, lab and pharmacy.</h2>
            <p class="mt-3">Secure access for doctors, laboratory, reception and pharmacy teams.</p>
            <?php } else { ?>
            <h2>One place for your hospital and your pharmacy.</h2>
            <p class="mt-3">Secure access for doctors, nurses, laboratory, reception and pharmacy teams.</p>
            <?php } ?>
            <div class="auth-services">
                <?php if (hms_is_pharmacy()) { ?>
                <span><i class="bi bi-cart-check"></i> Counter Sales</span>
                <span><i class="bi bi-box-seam"></i> Stock &amp; Suppliers</span>
                <span><i class="bi bi-calendar-x"></i> Expiry Tracking</span>
                <span><i class="bi bi-receipt"></i> Receipts &amp; Reports</span>
                <?php } else { ?>
                <span><i class="bi bi-hospital"></i> <?php echo hms_is_clinic() ? 'Outpatient Clinic' : 'Outpatient &amp; Inpatient'; ?></span>
                <span><i class="bi bi-capsule"></i> Pharmacy &amp; Dispensing</span>
                <span><i class="bi bi-droplet-half"></i> Laboratory &amp; Imaging</span>
                <span><i class="bi bi-receipt"></i> Billing &amp; Reports</span>
                <?php } ?>
            </div>
        </div>
    </aside>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php echo $extraScripts; ?>
</body>
</html>
<?php
    }

    /**
     * The alert bell in the top bar.
     *
     * Polls notifications-feed.php, shows the unread count, and when something
     * NEW arrives raises a toast and a short beep so it is noticed by someone
     * looking at a different part of the screen. The beep is generated in the
     * browser, so there is no sound file to ship or lose, and it can be muted -
     * the choice is remembered per browser.
     *
     * The first poll after a page load never sounds: it is reporting what was
     * already waiting, not something that just happened.
     */
    function hms_render_alert_bell()
    {
        $feed = hms_base_url() . 'notifications-feed.php';
        ?>
        <style>
            .hms-bell { position: relative; }
            .hms-bell .badge { position: absolute; top: 2px; right: 2px; font-size: 10px; padding: 2px 5px; }
            .hms-bell-menu { width: 340px; max-height: 60vh; overflow: auto; }
            .hms-bell-item { white-space: normal; border-bottom: 1px solid #eef7f4; }
            .hms-bell-item:last-child { border-bottom: 0; }
            .hms-alert-stack { position: fixed; top: 74px; right: 18px; z-index: 1080; width: 330px; }
            .hms-alert-toast { background:#fff; border-left:4px solid #0f8a7e; border-radius:8px;
                               box-shadow:0 12px 30px rgba(5,59,58,.18); padding:12px 14px; margin-bottom:10px; }
            @keyframes hmsRing { 0%,100%{transform:rotate(0)} 20%{transform:rotate(14deg)} 40%{transform:rotate(-12deg)} 60%{transform:rotate(8deg)} 80%{transform:rotate(-6deg)} }
            .hms-bell-ring { animation: hmsRing .7s ease-in-out 2; }
            @media print { .hms-bell, .hms-alert-stack { display:none !important; } }
        </style>

        <div class="dropdown hms-bell">
            <button class="btn btn-light position-relative" type="button" data-bs-toggle="dropdown"
                    id="hmsBellBtn" aria-label="Alerts">
                <i class="bi bi-bell" id="hmsBellIcon"></i>
                <span class="badge rounded-pill text-bg-danger d-none" id="hmsBellCount">0</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end p-0 hms-bell-menu" aria-labelledby="hmsBellBtn">
                <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                    <strong class="small">Alerts</strong>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-link p-0 small" id="hmsBellMute" title="Mute or unmute the sound">Mute</button>
                        <button type="button" class="btn btn-sm btn-link p-0 small" id="hmsBellReadAll">Mark all read</button>
                    </div>
                </div>
                <div id="hmsBellList">
                    <div class="px-3 py-4 text-center text-muted small">Nothing new.</div>
                </div>
            </div>
        </div>
        <div class="hms-alert-stack" id="hmsAlertStack"></div>

        <script>
        (function () {
            var FEED  = <?php echo json_encode($feed); ?>;
            var TOKEN = <?php echo json_encode(hms_csrf_token()); ?>;
            var seen  = null;          /* ids already known - null until the first poll */
            var muted = false;
            try { muted = localStorage.getItem('hmsAlertsMuted') === '1'; } catch (e) {}

            var btn   = document.getElementById('hmsBellBtn');
            var icon  = document.getElementById('hmsBellIcon');
            var count = document.getElementById('hmsBellCount');
            var list  = document.getElementById('hmsBellList');
            var stack = document.getElementById('hmsAlertStack');
            var mute  = document.getElementById('hmsBellMute');

            function paintMute() { if (mute) mute.textContent = muted ? 'Unmute' : 'Mute'; }
            paintMute();
            if (mute) {
                mute.addEventListener('click', function (e) {
                    e.stopPropagation();
                    muted = !muted;
                    try { localStorage.setItem('hmsAlertsMuted', muted ? '1' : '0'); } catch (err) {}
                    paintMute();
                });
            }

            /* A short two-tone chime, built in the browser. */
            function beep() {
                if (muted) return;
                try {
                    var Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    var ctx = new Ctx();
                    [[880, 0], [1180, 0.16]].forEach(function (pair) {
                        var o = ctx.createOscillator(), g = ctx.createGain();
                        o.type = 'sine';
                        o.frequency.value = pair[0];
                        o.connect(g); g.connect(ctx.destination);
                        var t = ctx.currentTime + pair[1];
                        g.gain.setValueAtTime(0.0001, t);
                        g.gain.exponentialRampToValueAtTime(0.22, t + 0.02);
                        g.gain.exponentialRampToValueAtTime(0.0001, t + 0.15);
                        o.start(t); o.stop(t + 0.17);
                    });
                    setTimeout(function () { try { ctx.close(); } catch (e) {} }, 900);
                } catch (e) {}
            }

            function esc(s) {
                return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                    return ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' })[c];
                });
            }

            function toast(item) {
                if (!stack) return;
                var d = document.createElement('div');
                d.className = 'hms-alert-toast';
                d.innerHTML = '<div class="d-flex justify-content-between align-items-start gap-2">' +
                              '<div><div class="fw-semibold small">' + esc(item.title) + '</div>' +
                              '<div class="small text-muted">' + esc(item.message) + '</div></div>' +
                              '<button type="button" class="btn-close btn-sm"></button></div>';
                d.querySelector('.btn-close').addEventListener('click', function () { d.remove(); });
                stack.appendChild(d);
                setTimeout(function () { d.remove(); }, 12000);
            }

            function paint(data) {
                var n = data.count || 0;
                if (count) {
                    count.textContent = n > 99 ? '99+' : n;
                    count.classList.toggle('d-none', n === 0);
                }
                if (!list) return;
                if (!data.items || !data.items.length) {
                    list.innerHTML = '<div class="px-3 py-4 text-center text-muted small">Nothing new.</div>';
                    return;
                }
                list.innerHTML = data.items.map(function (i) {
                    return '<div class="px-3 py-2 hms-bell-item" data-id="' + i.id + '">' +
                           '<div class="d-flex justify-content-between gap-2">' +
                           '<div class="fw-semibold small">' + esc(i.title) + '</div>' +
                           '<button type="button" class="btn btn-sm btn-link p-0 small text-muted" data-read>seen</button>' +
                           '</div><div class="small text-muted">' + esc(i.message) + '</div>' +
                           '<div class="small text-muted fst-italic">' + esc(i.ago) + '</div></div>';
                }).join('');
                list.querySelectorAll('[data-read]').forEach(function (b) {
                    b.addEventListener('click', function (e) {
                        e.stopPropagation();
                        send('read_one', b.closest('[data-id]').getAttribute('data-id'));
                    });
                });
            }

            function handle(data) {
                var ids = (data.items || []).map(function (i) { return i.id; });
                if (seen !== null) {
                    var fresh = (data.items || []).filter(function (i) { return seen.indexOf(i.id) === -1; });
                    if (fresh.length) {
                        fresh.slice(0, 3).forEach(toast);
                        beep();
                        if (icon) {
                            icon.classList.remove('hms-bell-ring');
                            void icon.offsetWidth;          /* restart the animation */
                            icon.classList.add('hms-bell-ring');
                        }
                    }
                }
                seen = ids;
                paint(data);
            }

            function poll() {
                fetch(FEED, { credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (d) { if (d) handle(d); })
                    .catch(function () {});
            }

            function send(action, id) {
                var body = new URLSearchParams();
                body.set('csrf_token', TOKEN);
                body.set('action', action);
                if (id) body.set('id', id);
                fetch(FEED, { method: 'POST', credentials: 'same-origin', body: body })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (d) { if (d) { seen = (d.items || []).map(function (i) { return i.id; }); paint(d); } })
                    .catch(function () {});
            }

            var readAll = document.getElementById('hmsBellReadAll');
            if (readAll) {
                readAll.addEventListener('click', function (e) { e.stopPropagation(); send('read_all'); });
            }

            poll();
            setInterval(poll, 20000);
            /* Catch up straight away when the tab is looked at again. */
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) poll();
            });
        })();
        </script>
        <?php
    }

    function hms_layout_header($title, $role, $active = 'dashboard')
    {
        global $con;
        $name = hms_current_user_name($con, $role);
        $items = hms_nav_items($con, $role);
        $logout = $role === 'admin' ? 'logout.php' : 'logout.php';
        $flash = hms_get_flash();
        $hmsAssetBase = rtrim(dirname(rtrim(hms_base_url(), '/')), '/');
        $hmsFavicon = $hmsAssetBase . '/assets/images/logo.png?v=2';
        ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo hms_e($title); ?></title>
    <link rel="icon" type="image/png" href="<?php echo hms_e($hmsFavicon); ?>">
    <link rel="shortcut icon" href="<?php echo hms_e($hmsFavicon); ?>">
    <link rel="apple-touch-icon" href="<?php echo hms_e($hmsFavicon); ?>">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <?php echo hms_brand_css(); ?>
    <style>
        :root {
            --hms-ink: #1f2937;
            --hms-muted: #667085;
            --hms-line: #d9e2ec;
            --hms-bg: #f6f8fb;
            --hms-sidebar: #053b3a;
            --hms-sidebar-active: #0f8a7e;
            --hms-teal: #0f8a7e;
            --hms-amber: #22c55e;
            --hms-blue: #12937f;
            --hms-soft: #ecf8f4;
        }
        body { background: linear-gradient(135deg,#f5fcf9 0%,#ecf8f4 55%,#f3fbf8 100%); color: var(--hms-ink); font-size: 14px; letter-spacing: 0; }
        a { text-decoration: none; }
        .hms-shell { min-height: 100vh; display: grid; grid-template-columns: 260px minmax(0, 1fr); }
       

     .hms-sidebar { background: linear-gradient(180deg,#053b3a 0%,#0a5c57 55%,#0f8a7e 100%); color: #fff; padding: 18px 14px; position: sticky; top: 0; height: 100vh; overflow-y: auto; scrollbar-width: thin; scrollbar-color: var(--hms-sidebar-active) transparent; }
        .hms-sidebar::-webkit-scrollbar { width: 6px; }
        .hms-sidebar::-webkit-scrollbar-thumb { background: var(--hms-sidebar-active); border-radius: 6px; }


        .baynax-brand { display:flex; align-items:center; gap:12px; padding:6px 8px 14px; color:#fff; }
        .baynax-brand img { width:48px; height:48px; border-radius:14px; box-shadow:0 10px 22px rgba(0,0,0,.25); background:#fff; }
        .baynax-brand strong { display:block; font-size:21px; letter-spacing:.08em; line-height:1; color:#fff; }
        .baynax-brand small { display:block; margin-top:5px; font-size:10px; letter-spacing:.16em; text-transform:uppercase; color:#86efac; font-weight:700; }
        .baynax-role { margin:0 6px 16px; padding:8px 10px; border-radius:10px; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.12); color:#d7f0e8; font-size:12px; font-weight:600; }
        .baynax-role i { color:#86efac; }
        .baynax-topbar-title { line-height:1.15; }
        .baynax-topbar-title strong { display:block; font-size:16px; color:var(--hms-sidebar); }
        .baynax-topbar-title small { display:block; color:var(--hms-muted); font-size:12px; margin-top:2px; }
        .hms-brand { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; padding:4px 8px 22px; text-align:center; font-weight:700; }
        .hms-brand-icon { width:100%; height:82px; display:flex; align-items:center; justify-content:center; overflow:hidden; background:transparent; }
        .hms-brand-icon img { width:190px; height:82px; object-fit:contain; display:block; filter: drop-shadow(0 8px 14px rgba(0,0,0,.18)); }
        .hms-brand-caption { color:#b8f5dd; letter-spacing:.14em; font-size:9px; font-weight:800; text-transform:uppercase; }
        .hms-nav a { color: #d7f0e8; display: flex; align-items: center; gap: 10px; padding: 11px 12px; border-radius: 10px; margin-bottom: 5px; position: relative; transition: .18s ease; }
        .hms-nav a i { width: 20px; text-align: center; flex: 0 0 20px; }
        .hms-nav a:hover { background: rgba(255,255,255,.13); color:#fff; transform: translateX(2px); }
        .hms-nav a.active { background: #fff; color: var(--hms-sidebar); box-shadow: 0 8px 20px rgba(0,0,0,.12); }
        .hms-nav a.active::before { content:""; position:absolute; left:-14px; top:7px; bottom:7px; width:4px; border-radius:0 4px 4px 0; background:#22c55e; }
        .hms-nav a.active, .hms-nav a:hover { background: var(--hms-sidebar-active); color: #fff; }
        .hms-main { min-width: 0; }
        .hms-topbar { background: rgba(255,255,255,.96); border-bottom: 1px solid #d3ebe4; box-shadow:0 4px 18px rgba(5,59,58,.05); min-height: 64px; display: flex; align-items: center; justify-content: space-between; padding: 0 24px; position: sticky; top: 0; z-index: 10; }
        .hms-content { padding: 24px; }
        .hms-page-title { display: flex; justify-content: space-between; gap: 16px; align-items: center; margin-bottom: 20px; }
        .hms-page-title h1 { font-size: 26px; margin: 0; font-weight: 700; }
        .hms-card { background: rgba(255,255,255,.98); border: 1px solid #d3ebe4; border-radius: 14px; box-shadow: 0 14px 36px rgba(5,59,58,.07); }
        .hms-stat { padding: 18px; min-height: 118px; }
        .hms-stat .icon { width: 46px; height: 46px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; background: #dff5ee; color: var(--hms-blue); font-size: 20px; }
        .hms-stat .value { font-size: 28px; font-weight: 750; margin-top: 12px; }
        .hms-stat .label { color: var(--hms-muted); }
        .table thead th { color: #475467; background: #f8fafc; font-size: 12px; text-transform: uppercase; white-space: nowrap; }
        .table td, .table th { vertical-align: middle; }
        .btn { border-radius: 7px; }
        .form-control, .form-select { border-radius: 7px; }
        .timeline { position: relative; padding-left: 28px; }
        .timeline:before { content: ""; position: absolute; left: 9px; top: 4px; bottom: 4px; width: 2px; background: var(--hms-line); }
        .timeline-item { position: relative; padding-bottom: 18px; }
        .timeline-item:before { content: ""; position: absolute; left: -23px; top: 4px; width: 12px; height: 12px; border-radius: 50%; background: var(--hms-teal); border: 2px solid #fff; box-shadow: 0 0 0 2px var(--hms-line); }
        .mobile-menu-btn { display: none; }
        .hms-report-header {
            border: 1px solid var(--hms-line);
            border-left: 6px solid var(--hms-teal);
            border-radius: 8px;
            padding: 18px;
            margin-bottom: 18px;
            background: #fff;
        }
        .hms-report-brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .hms-report-logo {
            width: 82px;
            height: 82px;
            border-radius: 12px;
            display: block;
            object-fit: contain;
            background:#fff;
            border:1px solid #d3ebe4;
            padding:5px;
        }
        .hms-report-meta {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            margin-top: 16px;
        }
        .hms-report-meta-item {
            border: 1px solid var(--hms-line);
            border-radius: 8px;
            padding: 10px 12px;
            background: #f8fafc;
        }
        .hms-report-meta-item span {
            display: block;
            color: var(--hms-muted);
            font-size: 12px;
            text-transform: uppercase;
        }
        .hms-report-meta-item strong {
            display: block;
            margin-top: 2px;
            font-size: 15px;
        }
        .hms-print-only { display: none; }
        @media (max-width: 991.98px) {
            .hms-shell { display: block; }
            .hms-sidebar { display: none; }
            .mobile-menu-btn { display: inline-flex; }
            .hms-content { padding: 16px; }
            .hms-page-title { align-items: flex-start; flex-direction: column; }
        }
        @media (max-width: 575.98px) {
            .hms-topbar { padding: 0 14px; }
            .hms-page-title h1 { font-size: 22px; }
            .hms-stat .value { font-size: 24px; }
        }
        @media print {
            @page { margin: 12mm; }
            body { background: #fff !important; color: #111827; font-size: 12px; }
            .hms-shell { display: block; min-height: auto; }
            .hms-sidebar, .hms-topbar, .offcanvas, .hms-page-title, .btn, form, input, .pagination, .no-print { display: none !important; }
            .hms-main, .hms-content { display: block; padding: 0 !important; margin: 0 !important; }
            .hms-card {
                border: 1px solid #9ca3af !important;
                box-shadow: none !important;
                border-radius: 6px !important;
                padding: 14px !important;
                break-inside: avoid;
            }
            .hms-print-only { display: block !important; }
            .hms-report-header {
                display: block !important;
                border: 2px solid #127c8a !important;
                border-left: 10px solid #127c8a !important;
                box-shadow: none !important;
                margin-bottom: 12px !important;
                padding: 14px !important;
            }
            .hms-report-logo {
                border: 2px solid #127c8a;
                color: #127c8a !important;
                background: #fff !important;
            }
            .hms-report-brand h2 { font-size: 20px; margin: 0; color:#053b3a; }
            .hms-report-meta { grid-template-columns: repeat(3, 1fr); gap: 8px; }
            .hms-report-meta-item {
                border: 1px solid #9ca3af !important;
                background: #fff !important;
                padding: 8px 10px !important;
            }
            .table { width: 100% !important; border-collapse: collapse !important; }
            .table thead th {
                border: 1px solid #6b7280 !important;
                background: #e5e7eb !important;
                color: #111827 !important;
                font-size: 11px;
                text-transform: uppercase;
            }
            .table td {
                border: 1px solid #d1d5db !important;
                padding: 7px !important;
            }
            .table tbody tr:nth-child(even) td { background: #f9fafb !important; }
            .no-print-column { display: none !important; }
            a { color: #111827 !important; text-decoration: none !important; }
        }
    </style>
    <?php hms_sweetalert_assets($flash); ?>
</head>
<body>
<div class="hms-shell">
    <aside class="hms-sidebar">
        <?php $hmsAssetBase = rtrim(dirname(rtrim(hms_base_url(), '/')), '/'); ?>
        <a class="baynax-brand" href="<?php echo hms_e(!empty($items[0][2]) ? $items[0][2] : 'dashboard.php'); ?>">
            <img src="<?php echo hms_e($hmsAssetBase . '/assets/images/baynax-logo.png?v=3'); ?>" alt="<?php echo hms_e(HMS_BRAND_NAME); ?>">
            <span><strong><?php echo hms_e(HMS_BRAND_SHORT); ?></strong><small><?php echo hms_e(HMS_BRAND_TAGLINE); ?></small></span>
        </a>
        <div class="baynax-role"><i class="bi bi-person-badge"></i> <?php echo hms_e(ucwords(str_replace(array('-', '_'), ' ', (string) ($_SESSION['role'] ?? $role)))); ?> workspace</div>
        
        <nav class="hms-nav">
            <?php foreach ($items as $item) { ?>
                <a class="<?php echo $active === $item[0] ? 'active' : ''; ?>" href="<?php echo hms_e($item[2]); ?>">
                    <i class="bi <?php echo hms_e($item[3]); ?>"></i><span><?php echo hms_e($item[1]); ?></span>
                </a>
            <?php } ?>
        </nav>
    </aside>
    <div class="hms-main">
        <header class="hms-topbar">
            <button class="btn btn-outline-secondary mobile-menu-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileNav" aria-label="Open navigation">
                <i class="bi bi-list"></i>
            </button>
            <div class="baynax-topbar-title"><strong><?php echo hms_e($title); ?></strong><small><?php echo hms_e(HMS_BRAND_NAME); ?> &middot; <?php echo hms_e(date('l, d M Y')); ?></small></div>
            <div class="d-flex align-items-center gap-2">
            <?php hms_render_alert_bell(); ?>
            <div class="dropdown">
                <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i><?php echo hms_e($name); ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php /* Only folders that actually have a profile page get the link. */
                    if ($role !== 'admin' && isset($_SERVER['SCRIPT_FILENAME']) && is_file(dirname((string) $_SERVER['SCRIPT_FILENAME']) . '/edit-profile.php')) { ?><li><a class="dropdown-item" href="edit-profile.php">Profile</a></li><?php } ?>
                    <?php
                    /* Change Password lives next to the role's own dashboard, so it
                       still works while a staff member is on a shared screen in
                       another folder (opening admin/change-password.php there used
                       to sign a pharmacist or receptionist out). */
                    $hmsHome = !empty($items[0][2]) ? (string) $items[0][2] : 'dashboard.php';
                    $hmsChangePassword = preg_match('/dashboard\.php$/', $hmsHome) ? preg_replace('/dashboard\.php$/', 'change-password.php', $hmsHome) : 'change-password.php';
                    ?>
                    <li><a class="dropdown-item" href="<?php echo hms_e($hmsChangePassword); ?>">Change Password</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?php echo hms_e($logout); ?>">Log Out</a></li>
                </ul>
            </div>
            </div>
        </header>
        <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileNav">
            <div class="offcanvas-header">
                <h5 class="offcanvas-title d-flex align-items-center gap-2"><img src="<?php echo hms_e($hmsAssetBase . '/assets/images/baynax-logo.png?v=2'); ?>" alt="<?php echo hms_e(HMS_BRAND_NAME); ?>" style="width:42px;height:42px;object-fit:contain;"> <span><?php echo hms_e(HMS_BRAND_SHORT); ?></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body">
                <nav class="list-group">
                    <?php foreach ($items as $item) { ?>
                        <a class="list-group-item list-group-item-action <?php echo $active === $item[0] ? 'active' : ''; ?>" href="<?php echo hms_e($item[2]); ?>">
                            <i class="bi <?php echo hms_e($item[3]); ?> me-2"></i><?php echo hms_e($item[1]); ?>
                        </a>
                    <?php } ?>
                </nav>
            </div>
        </div>
        <main class="hms-content">
<?php
    }

    function hms_layout_footer($extraScripts = '')
    {
        ?>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('[data-table-search]').forEach(function (input) {
    input.addEventListener('input', function () {
        var selector = input.getAttribute('data-table-search');
        var table = document.querySelector(selector);
        if (!table) return;
        var query = input.value.toLowerCase();
        table.querySelectorAll('tbody tr').forEach(function (row) {
            row.hidden = row.textContent.toLowerCase().indexOf(query) === -1;
        });
    });
});
document.querySelectorAll('table[data-sortable] th[data-sort]').forEach(function (th, index) {
    th.style.cursor = 'pointer';
    th.addEventListener('click', function () {
        var table = th.closest('table');
        var tbody = table.querySelector('tbody');
        var rows = Array.from(tbody.querySelectorAll('tr'));
        var direction = th.dataset.direction === 'asc' ? 'desc' : 'asc';
        th.dataset.direction = direction;
        rows.sort(function (a, b) {
            var av = a.children[index].textContent.trim().toLowerCase();
            var bv = b.children[index].textContent.trim().toLowerCase();
            return direction === 'asc' ? av.localeCompare(bv) : bv.localeCompare(av);
        });
        rows.forEach(function (row) { tbody.appendChild(row); });
    });
});
</script>
<?php echo $extraScripts; ?>
</body>
</html>
<?php
    }
}
?>

<?php
// SMS adapter added by HIMS workflow upgrade.
if (!function_exists('hms_sms_send')) {
    function hms_sms_send($con, $phone, $message, $patientId = null)
    {
        require_once __DIR__ . '/sms_config.php';
        $phone = trim((string) $phone);
        $message = trim((string) $message);
        if ($phone === '' || $message === '') return false;

        $provider = HMS_SMS_PROVIDER;
        $status = 'Failed';
        $responseText = '';

        if ($provider === 'twilio' && HMS_SMS_TWILIO_ACCOUNT_SID && HMS_SMS_TWILIO_AUTH_TOKEN && HMS_SMS_TWILIO_FROM) {
            $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode(HMS_SMS_TWILIO_ACCOUNT_SID) . '/Messages.json';
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query(array('To' => $phone, 'From' => HMS_SMS_TWILIO_FROM, 'Body' => $message)),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_USERPWD => HMS_SMS_TWILIO_ACCOUNT_SID . ':' . HMS_SMS_TWILIO_AUTH_TOKEN,
                CURLOPT_TIMEOUT => 20
            ));
            $responseText = (string) curl_exec($ch);
            $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $status = ($http >= 200 && $http < 300) ? 'Sent' : 'Failed';
        } elseif ($provider === 'custom' && HMS_SMS_API_URL) {
            $payload = json_encode(array('to' => $phone, 'message' => $message, 'sender' => HMS_SMS_SENDER_ID));
            $headers = array('Content-Type: application/json');
            if (HMS_SMS_API_KEY) $headers[] = 'Authorization: Bearer ' . HMS_SMS_API_KEY;
            $ch = curl_init(HMS_SMS_API_URL);
            curl_setopt_array($ch, array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 20
            ));
            $responseText = (string) curl_exec($ch);
            $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $status = ($http >= 200 && $http < 300) ? 'Sent' : 'Failed';
        } else {
            $responseText = 'SMS provider is not configured.';
        }

        if (hms_table_exists($con, 'sms_logs')) {
            hms_execute($con,
                'INSERT INTO sms_logs(patient_id, phone, message, provider, status, response) VALUES(?, ?, ?, ?, ?, ?)',
                'isssss', array($patientId ? (int)$patientId : null, $phone, $message, $provider, $status, substr($responseText, 0, 5000))
            );
        }
        return $status === 'Sent';
    }
}

if (!function_exists('hms_create_medicine_invoice')) {
    function hms_create_medicine_invoice($con, $patientId, $visitId, $prescriptionId, $itemIds)
    {
        $items = array(); $subtotal = 0.0;
        foreach ($itemIds as $itemId) {
            $row = hms_fetch_one($con, 'SELECT pi.id, pi.medicine_id, pi.medicine_name, pi.quantity, m.sale_price FROM prescription_items pi LEFT JOIN medicines m ON m.id=pi.medicine_id WHERE pi.id=? AND pi.prescription_id=? LIMIT 1', 'ii', array((int)$itemId,(int)$prescriptionId));
            if (!$row) continue;
            $price = (float)($row['sale_price'] ?? 0);
            $qty = max(1,(int)$row['quantity']);
            if ($price <= 0) continue;
            $items[] = array('id'=>(int)$row['id'],'description'=>'Medicine - '.$row['medicine_name'],'qty'=>$qty,'price'=>$price);
            $subtotal += $qty*$price;
        }
        if (!$items) return null;
        $invoiceNo = hms_generate_invoice_no($con,'RX');
        hms_execute($con,'INSERT INTO invoices(invoice_no,patient_id,visit_id,subtotal,total_amount,status) VALUES(?,?,?,?,?,"Pending")','siidd',array($invoiceNo,(int)$patientId,(int)$visitId,$subtotal,$subtotal));
        $invoiceId=(int)mysqli_insert_id($con);
        foreach($items as $it){ hms_execute($con,'INSERT INTO invoice_items(invoice_id,item_type,description,quantity,unit_price,total_price) VALUES(?,"Medicine",?,?,?,?)','isidd',array($invoiceId,$it['description'],$it['qty'],$it['price'],$it['qty']*$it['price'])); }
        hms_execute($con,'UPDATE prescriptions SET invoice_id=?, status="Pending Payment" WHERE id=?','ii',array($invoiceId,(int)$prescriptionId));
        return array('id'=>$invoiceId,'invoice_no'=>$invoiceNo,'total'=>$subtotal);
    }
}

if (!function_exists('hms_create_admission_invoice')) {
    function hms_create_admission_invoice($con, $patientId, $visitId, $description, $amount)
    {
        $amount=(float)$amount; if($amount<=0) return null;
        $invoiceNo=hms_generate_invoice_no($con,'ADM');
        hms_execute($con,'INSERT INTO invoices(invoice_no,patient_id,visit_id,subtotal,total_amount,status) VALUES(?,?,?,?,?,"Pending")','siidd',array($invoiceNo,(int)$patientId,(int)$visitId,$amount,$amount));
        $invoiceId=(int)mysqli_insert_id($con);
        hms_execute($con,'INSERT INTO invoice_items(invoice_id,item_type,description,quantity,unit_price,total_price) VALUES(?,"Admission",?,1,?,?)','isdd',array($invoiceId,$description,$amount,$amount));
        return array('id'=>$invoiceId,'invoice_no'=>$invoiceNo,'total'=>$amount);
    }
}

// if (!function_exists('hms_mark_invoice_paid')) {
//     function hms_mark_invoice_paid($con,$invoiceId,$staffId,$method='Cash',$reference='',$notes='')
//     {
//         $invoice=hms_fetch_one($con,'SELECT * FROM invoices WHERE id=? AND status="Pending" LIMIT 1','i',array((int)$invoiceId));
//         if(!$invoice) return false;
//         $paid=(float)hms_invoice_paid_amount($con,$invoiceId); $balance=max(0,(float)$invoice['total_amount']-$paid);
//         if($balance<=0) { hms_execute($con,'UPDATE invoices SET status="Paid" WHERE id=?','i',array($invoiceId)); return true; }
//         hms_execute($con,'INSERT INTO payments(invoice_id,amount,payment_method,reference_no,received_by,notes) VALUES(?,?,?,?,?,?)','idssiss',array($invoiceId,$balance,$method,$reference,(int)$staffId,$notes));
//         // hms_execute($con,'INSERT INTO payments(invoice_id,amount,payment_method,reference_no,received_by,notes) VALUES(?,?,?,?,?,?)','idssiss',array($invoiceId,$balance,$method,$reference,(int)$staffId,$notes));
//         hms_execute($con,'UPDATE invoices SET status="Paid" WHERE id=?','i',array($invoiceId));
//         return true;
//     }
// }

if (!function_exists('hms_mark_invoice_paid')) {
    function hms_mark_invoice_paid($con, $invoiceId, $staffId, $method = 'Cash', $reference = '', $notes = '', $payerPhone = '')
    {
        $invoiceId = (int) $invoiceId;
        $staffId   = (int) $staffId;

        $invoice = hms_fetch_one(
            $con,
            'SELECT * FROM invoices WHERE id = ? AND status = "Pending" LIMIT 1',
            'i',
            array($invoiceId)
        );

        if (!$invoice) {
            return false;
        }

        $paid = (float) hms_invoice_paid_amount($con, $invoiceId);
        $balance = max(0, (float) $invoice['total_amount'] - $paid);

        if ($balance <= 0) {
            hms_execute(
                $con,
                'UPDATE invoices SET status = "Paid" WHERE id = ?',
                'i',
                array($invoiceId)
            );

            return true;
        }

        /* One writer for every payment - see include/billing_adjust_helpers.php. */
        hms_record_payment($con, $invoiceId, $balance, $method, (string) $reference, (int) $staffId, (string) $notes, (string) $payerPhone);

        hms_execute(
            $con,
            'UPDATE invoices SET status = "Paid" WHERE id = ?',
            'i',
            array($invoiceId)
        );

        return true;
    }

    /* ------------------------------------------------------------------
     * Doctor identity
     *
     * A doctor exists in two places in this system, for historical reasons:
     *
     *   - `doctors`  the clinical registry. Every clinical record points at
     *                it: consultations.doctor_id, lab_requests.doctor_id and
     *                admissions.doctor_id are all foreign keys onto doctors.id,
     *                and every "choose a doctor" list on every screen reads
     *                this table.
     *   - `staff`    the employment record, where a person registered through
     *                Staff Management with the Doctor role lands.
     *
     * Registering a staff member with the Doctor role used to create only the
     * staff row, so that doctor never appeared in reception's Doctor list and
     * could not be attached to a visit, a lab order or an admission at all.
     *
     * The fix is a mirror: every active staff member holding the Doctor role
     * gets a matching row in `doctors`, linked both ways (staff.doctor_id and
     * doctors.staff_id). The staff record stays the master - the mirror is
     * rewritten from it whenever the staff record is saved.
     *
     * The mirror row is deliberately NOT a login. Staff sign in with their
     * staff username, so the mirror carries an unusable random password hash
     * and login.php swaps the session over to the mirror's id after the staff
     * password has been checked.
     * ------------------------------------------------------------------ */

    /* A name reduced to something comparable: lower case, no title, no
       punctuation, single spaces. "Drs. Deeqo  Cali" -> "deeqo cali". */
    function hms_doctor_name_key($name)
    {
        $name = strtolower(trim((string) $name));
        $name = preg_replace('/[^a-z0-9 ]+/', ' ', $name);
        $name = preg_replace('/\b(dr|drs|doctor)\b/', ' ', $name);
        $name = preg_replace('/\s+/', ' ', $name);

        return trim($name);
    }

    function hms_staff_full_name($staff)
    {
        $parts = array();
        foreach (array('first_name', 'middle_name', 'last_name') as $part) {
            if (!empty($staff[$part])) {
                $parts[] = trim($staff[$part]);
            }
        }

        return trim(implode(' ', $parts));
    }

    /* The mirror row must never be usable as a second set of credentials. */
    function hms_unusable_password_hash()
    {
        return password_hash('no-login-' . bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    }

    /*
     * Create or refresh the `doctors` row that mirrors one staff member.
     * Returns the doctors.id, or 0 when the staff member is not a doctor.
     */
    function hms_sync_staff_doctor($con, $staffId)
    {
        $staffId = (int) $staffId;
        if ($staffId <= 0 || !hms_table_exists($con, 'staff') || !hms_table_exists($con, 'doctors')) {
            return 0;
        }
        if (!hms_column_exists($con, 'staff', 'doctor_id') || !hms_column_exists($con, 'doctors', 'staff_id')) {
            return 0;
        }

        $staff = hms_fetch_one(
            $con,
            'SELECT s.*, r.slug AS role_slug, d.name AS department_name
             FROM staff s
             LEFT JOIN roles r ON r.id = s.role_id
             LEFT JOIN departments d ON d.id = s.department_id
             WHERE s.id = ?',
            'i',
            array($staffId)
        );

        if (!$staff) {
            return 0;
        }

        $isDoctor = isset($staff['role_slug']) && $staff['role_slug'] === 'doctor';
        $isActive = !isset($staff['status']) || $staff['status'] === 'Active';

        /* Find the mirror this staff member already owns, if any. */
        $existing = null;
        if (!empty($staff['doctor_id'])) {
            $existing = hms_fetch_one($con, 'SELECT * FROM doctors WHERE id = ?', 'i', array((int) $staff['doctor_id']));
        }
        if (!$existing) {
            $existing = hms_fetch_one($con, 'SELECT * FROM doctors WHERE staff_id = ?', 'i', array($staffId));
        }

        /* No longer a doctor, or no longer employed: retire the mirror rather
           than deleting it - clinical records still point at that id. */
        if (!$isDoctor || !$isActive) {
            if ($existing && hms_column_exists($con, 'doctors', 'status')) {
                hms_execute($con, 'UPDATE doctors SET status = "Inactive" WHERE id = ?', 'i', array((int) $existing['id']));
            }

            return $existing ? (int) $existing['id'] : 0;
        }

        $fullName = hms_staff_full_name($staff);
        if ($fullName === '') {
            $fullName = isset($staff['username']) ? $staff['username'] : 'Doctor';
        }

        /* An existing doctor record for the same person, entered before Staff
           Management existed, is adopted instead of duplicated. Matched on
           email first, then on the name with titles and punctuation stripped. */
        if (!$existing && !empty($staff['email'])) {
            $existing = hms_fetch_one(
                $con,
                'SELECT * FROM doctors WHERE docEmail = ? AND (staff_id IS NULL OR staff_id = ?) LIMIT 1',
                'si',
                array($staff['email'], $staffId)
            );
        }
        if (!$existing) {
            $nameKey = hms_doctor_name_key($fullName);
            if ($nameKey !== '') {
                $candidates = hms_fetch_all($con, 'SELECT * FROM doctors WHERE staff_id IS NULL');
                foreach ($candidates as $candidate) {
                    if (hms_doctor_name_key($candidate['doctorName']) === $nameKey) {
                        $existing = $candidate;
                        break;
                    }
                }
            }
        }

        $specialisation = !empty($staff['department_name']) ? $staff['department_name'] : 'General';
        $address = isset($staff['address']) ? (string) $staff['address'] : '';
        $contact = preg_replace('/[^0-9]/', '', (string) (isset($staff['phone']) ? $staff['phone'] : ''));
        $contact = $contact === '' ? null : $contact;

        /* docEmail is unique. Fall back to a stable internal address when the
           staff email is blank or already belongs to another doctor record -
           several staff here share one mailbox. */
        $email = isset($staff['email']) ? trim((string) $staff['email']) : '';
        if ($email !== '') {
            $clash = hms_fetch_one(
                $con,
                'SELECT id FROM doctors WHERE docEmail = ? AND id <> ? LIMIT 1',
                'si',
                array($email, $existing ? (int) $existing['id'] : 0)
            );
            if ($clash) {
                $email = '';
            }
        }
        if ($email === '') {
            $email = 'staff' . $staffId . '@hospital.local';
        }

        if ($existing) {
            $doctorId = (int) $existing['id'];
            $sql = 'UPDATE doctors SET specilization = ?, doctorName = ?, address = ?, contactno = ?, docEmail = ?, staff_id = ?, updationDate = NOW()';
            $types = 'sssssi';
            $values = array($specialisation, $fullName, $address, $contact, $email, $staffId);
            if (hms_column_exists($con, 'doctors', 'status')) {
                $sql .= ', status = "Active"';
            }
            $sql .= ' WHERE id = ?';
            $types .= 'i';
            $values[] = $doctorId;
            hms_execute($con, $sql, $types, $values);
        } else {
            hms_execute(
                $con,
                'INSERT INTO doctors(specilization, doctorName, address, docFees, contactno, docEmail, password, staff_id)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?)',
                'sssssssi',
                array($specialisation, $fullName, $address, '0', $contact, $email, hms_unusable_password_hash(), $staffId)
            );
            $doctorId = (int) mysqli_insert_id($con);
        }

        if ($doctorId > 0 && (int) (isset($staff['doctor_id']) ? $staff['doctor_id'] : 0) !== $doctorId) {
            hms_execute($con, 'UPDATE staff SET doctor_id = ? WHERE id = ?', 'ii', array($doctorId, $staffId));
        }

        return $doctorId;
    }

    /*
     * Mirror every staff doctor that has no clinical record yet. Cheap enough
     * to sit in the bootstrap: the guard query below stops it doing any work
     * once everyone is linked.
     */
    function hms_sync_all_staff_doctors($con)
    {
        if (!hms_table_exists($con, 'staff') || !hms_table_exists($con, 'roles')) {
            return 0;
        }
        if (!hms_column_exists($con, 'staff', 'doctor_id') || !hms_column_exists($con, 'doctors', 'staff_id')) {
            return 0;
        }

        $rows = hms_fetch_all(
            $con,
            'SELECT s.id
             FROM staff s
             JOIN roles r ON r.id = s.role_id
             WHERE r.slug = "doctor" AND s.status = "Active"
               AND (s.doctor_id IS NULL OR s.doctor_id = 0
                    OR NOT EXISTS (SELECT 1 FROM doctors d WHERE d.id = s.doctor_id))'
        );

        $synced = 0;
        foreach ($rows as $row) {
            if (hms_sync_staff_doctor($con, (int) $row['id']) > 0) {
                $synced++;
            }
        }

        return $synced;
    }

    /* The doctors.id a staff account works as, for pages that need it. */
    function hms_doctor_id_for_staff($con, $staffId)
    {
        $staffId = (int) $staffId;
        if ($staffId <= 0 || !hms_column_exists($con, 'staff', 'doctor_id')) {
            return 0;
        }
        $row = hms_fetch_one($con, 'SELECT doctor_id FROM staff WHERE id = ?', 'i', array($staffId));

        return $row && !empty($row['doctor_id']) ? (int) $row['doctor_id'] : 0;
    }

    /*
     * The one list behind every "choose a doctor" dropdown. Retired doctors
     * drop out of it everywhere at once.
     */
    function hms_active_doctors($con)
    {
        $where = hms_column_exists($con, 'doctors', 'status') ? ' WHERE status = "Active"' : '';

        return hms_fetch_all($con, 'SELECT id, doctorName, specilization FROM doctors' . $where . ' ORDER BY doctorName');
    }
}
