<?php
session_start();
include 'include/config.php';

/*
 * Unified Hospital Portal Login
 * The user never selects a role. The system checks the account source
 * (patient, doctor, admin, or staff) and assigns the correct session role.
 */
$dashboardByRole = array(
    'patient' => 'dashboard.php',
    'doctor' => 'doctor/dashboard.php',
    'admin' => 'admin/dashboard.php',
    'manager' => 'admin/dashboard.php',
    'super-admin' => 'admin/dashboard.php',
    'superadmin' => 'admin/dashboard.php',
    'receptionist' => 'receptionist/dashboard.php',
    'nurse' => 'nurse/dashboard.php',
    'laboratory-technician' => 'lab/dashboard.php',
    'pharmacist' => 'pharmacy/dashboard.php'
);
/* The clinic edition has no wards, so it has no nurse workspace either. */
if (!hms_inpatient_enabled()) {
    unset($dashboardByRole['nurse']);
}
/* A stand-alone pharmacy has no doctors, patients or clinical staff. */
if (hms_is_pharmacy()) {
    foreach (array('patient', 'doctor', 'receptionist', 'laboratory-technician', 'nurse') as $clinicalRole) {
        unset($dashboardByRole[$clinicalRole]);
    }
}

if (isset($_POST['submit'])) {
    hms_verify_csrf();

    $identity = trim(hms_post('identity'));
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
    $authenticated = false;
    $role = '';
    $userId = 0;
    $displayName = '';
    /* Set only for a staff account that signs in as a doctor: $userId then
       holds the clinical doctors.id, this holds the employment record. */
    $staffAccountId = 0;

    if ($identity !== '' && $password !== '') {
        /* 1. Hospital administrators */
        $admin = hms_fetch_one($con, 'SELECT * FROM admin WHERE username = ?', 's', array($identity));
        if ($admin && hms_password_matches($password, $admin['password'])) {
            $authenticated = true;
            $role = 'admin';
            $userId = (int) $admin['id'];
            $displayName = isset($admin['username']) ? $admin['username'] : 'Administrator';

            if (hms_password_needs_upgrade($admin['password'])) {
                hms_upgrade_password($con, 'admin', 'id', $userId, $password);
            }
        }

        /* 2. Doctors (not in the pharmacy edition - it has no doctors) */
        if (!$authenticated && hms_clinical_enabled()) {
            $doctor = hms_fetch_one($con, 'SELECT * FROM doctors WHERE docEmail = ?', 's', array($identity));
            if ($doctor && hms_password_matches($password, $doctor['password'])) {
                $authenticated = true;
                $role = 'doctor';
                $userId = (int) $doctor['id'];
                $displayName = isset($doctor['doctorName']) ? $doctor['doctorName'] : 'Doctor';

                if (hms_password_needs_upgrade($doctor['password'])) {
                    hms_upgrade_password($con, 'doctors', 'id', $userId, $password);
                }
            }
        }

        /* 3. Staff accounts + custom roles */
        if (!$authenticated) {
            $staff = hms_fetch_one(
                $con,
                'SELECT s.*, r.slug AS role_slug, r.name AS role_name
                 FROM staff s
                 LEFT JOIN roles r ON r.id = s.role_id
                 WHERE (s.username = ? OR s.email = ?) AND s.status = "Active"
                 LIMIT 1',
                'ss',
                array($identity, $identity)
            );

            if ($staff && !empty($staff['password']) && hms_password_matches($password, $staff['password'])) {
                $authenticated = true;
                $role = !empty($staff['role_slug']) ? (string) $staff['role_slug'] : 'staff';
                $userId = (int) $staff['id'];
                $displayName = trim(
                    (isset($staff['first_name']) ? $staff['first_name'] : '') . ' ' .
                    (isset($staff['last_name']) ? $staff['last_name'] : '')
                );

                if ($displayName === '') {
                    $displayName = isset($staff['username']) ? $staff['username'] : 'Staff';
                }

                if (hms_password_needs_upgrade($staff['password'])) {
                    hms_upgrade_password($con, 'staff', 'id', $userId, $password);
                }

                /* Clinic edition: the Nurse role belongs to the inpatient
                   wards, which this edition does not have. */
                if ($role === 'nurse' && !hms_inpatient_enabled()) {
                    hms_flash('warning', 'The Nurse role is part of the hospital (inpatient) edition and is not used in this ' . hms_facility_word() . '. Ask the administrator to give your account another role.');
                    hms_redirect('login.php');
                }
                if (hms_is_pharmacy() && in_array($role, hms_clinical_role_slugs(), true)) {
                    hms_flash('warning', 'This account has a clinical role, which the pharmacy system does not use. Ask the administrator to give it the Pharmacist role.');
                    hms_redirect('login.php');
                }

                /*
                 * A staff member holding the Doctor role works the clinical
                 * screens, and every one of those keys off doctors.id - the
                 * queue, consultations, lab orders and admissions all store
                 * that id, and the database enforces it. Their staff password
                 * has just been checked, so the session now carries the
                 * clinical identity those pages expect, with the employment
                 * record kept alongside it for Change Password.
                 */
                if ($role === 'doctor') {
                    $mirrorId = hms_sync_staff_doctor($con, $userId);
                    if ($mirrorId > 0) {
                        $staffAccountId = $userId;
                        $userId = $mirrorId;
                    } else {
                        $authenticated = false;
                        hms_flash('danger', 'This account has the Doctor role but no doctor record yet. Ask an administrator to open Staff Management and save the record once.');
                        hms_redirect('login.php');
                    }
                }
            }
        }

        /* 4. Patient accounts (hospital and clinic only) */
        if (!$authenticated && hms_clinical_enabled()) {
            $patient = hms_fetch_one($con, 'SELECT * FROM users WHERE email = ?', 's', array($identity));
            if ($patient && hms_password_matches($password, $patient['password'])) {
                $authenticated = true;
                $role = 'patient';
                $userId = (int) $patient['id'];
                $displayName = isset($patient['fullName']) ? $patient['fullName'] : 'Patient';

                if (hms_password_needs_upgrade($patient['password'])) {
                    hms_upgrade_password($con, 'users', 'id', $userId, $password);
                }
            }
        }
    }

    if ($authenticated) {
        session_regenerate_id(true);
        $_SESSION['login'] = $identity;
        $_SESSION['id'] = $userId;
        $_SESSION['role'] = $role;

        /* Keep legacy role-specific session keys compatible with existing pages. */
        if ($role === 'doctor') {
            $_SESSION['dlogin'] = $identity;
        }

        /* Only present when the doctor signed in with a staff account. Pages
           that touch the employment record (Change Password) use this; the
           clinical pages carry on using $_SESSION['id']. */
        unset($_SESSION['staff_id']);
        if ($staffAccountId > 0) {
            $_SESSION['staff_id'] = $staffAccountId;
        }

        if ($role === 'patient') {
            hms_execute(
                $con,
                'INSERT INTO userlog(uid, username, userip, status) VALUES(?, ?, ?, ?)',
                'issi',
                array($userId, $identity, $ip, 1)
            );
        } elseif ($role === 'doctor' && hms_table_exists($con, 'doctorslog')) {
            hms_execute(
                $con,
                'INSERT INTO doctorslog(uid, username, userip, status) VALUES(?, ?, ?, ?)',
                'issi',
                array($userId, $identity, $ip, 1)
            );
        } else {
            hms_log_audit(
                $con,
                $role,
                $userId,
                'portal_login',
                'login',
                $userId,
                $displayName . ' logged in through the unified ' . hms_facility_word() . ' portal.'
            );
        }

        if (isset($dashboardByRole[$role])) {
            hms_redirect($dashboardByRole[$role]);
        }

        /* Custom roles are allowed to use the generic permission workspace. */
        hms_redirect('staff-workspace.php');
    }

    if (hms_table_exists($con, 'userlog')) {
        hms_execute(
            $con,
            'INSERT INTO userlog(username, userip, status) VALUES(?, ?, ?)',
            'ssi',
            array($identity, $ip, 0)
        );
    }

    hms_flash('danger', 'Invalid username/email or password.');
    hms_redirect('login.php');
}

hms_auth_header(
    hms_facility_word(true) . ' Portal Login',
    'Welcome Back',
    hms_is_pharmacy() ? 'Staff sign in to the pharmacy system.' : 'Sign in to access your ' . hms_facility_word() . ' services.',
    '../index.php'
);
?>
<style>
    .unified-login { max-width: 100%; }
    .unified-login .form-label { margin-bottom: 8px; }
    .unified-login .login-link { font-weight: 700; }
</style>

<div class="unified-login">
    <form method="post" class="mt-2" novalidate>
        <?php echo hms_csrf_field(); ?>

        <div class="mb-4">
            <label class="form-label auth-label" for="identity">Username or Email</label>
            <div class="input-group input-group-lg auth-input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" class="form-control" id="identity" name="identity"
                       autocomplete="username" placeholder="Enter your username or email" required autofocus>
            </div>
        </div>

        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center gap-3">
                <label class="form-label auth-label" for="password">Password</label>
                <?php if (hms_clinical_enabled()) { ?><a class="small login-link" href="forgot-password.php">Forgot password?</a><?php } ?>
            </div>
            <div class="input-group input-group-lg auth-input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" class="form-control" id="password" name="password"
                       autocomplete="current-password" placeholder="Enter your password" required>
                <button class="auth-password-toggle" type="button" id="togglePassword" aria-label="Show password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-brand btn-lg w-100" name="submit">
            <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
        </button>
    </form>

    <?php if (hms_clinical_enabled()) { ?>
    <div class="text-center mt-4 auth-footer-note">
        New patient? <a class="fw-bold" href="registration.php">Create an account</a>
    </div>
    <?php } else { ?>
    <div class="text-center mt-4 auth-footer-note small text-muted">
        Forgotten your password? Ask the pharmacy owner to reset it from Staff.
    </div>
    <?php } ?>
</div>

<script>
(function () {
    const password = document.getElementById('password');
    const toggle = document.getElementById('togglePassword');
    if (!password || !toggle) return;
    toggle.addEventListener('click', function () {
        const showing = password.type === 'text';
        password.type = showing ? 'password' : 'text';
        toggle.innerHTML = showing ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
        toggle.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    });
})();
</script>
<?php hms_auth_footer(); ?>
