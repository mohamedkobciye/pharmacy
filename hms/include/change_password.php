<?php
/**
 * Shared "change my password" screen.
 *
 * The topbar has always offered every signed-in user a Change Password link,
 * but the page behind it only existed for the administrator, the doctor and the
 * patient - every staff role (reception, nursing, laboratory, pharmacy, cashier
 * and any custom role such as Manager) hit a 404 and had no way to change their
 * own password without an administrator resetting it.
 *
 * The screen lives here once so every role gets the same checks and the same
 * audit trail, and each role folder is a two-line wrapper. Accounts live in four
 * different tables depending on the role, which is the only part that varies.
 */

if (!function_exists('hms_render_change_password')) {

    /**
     * Which table holds the signed-in account, by role.
     *
     * Anything that is not an administrator, doctor or patient is a staff
     * account - that covers the built-in staff roles and any custom role an
     * administrator creates in Roles & Permissions, so a new role never lands
     * here without a home.
     */
    function hms_account_source_for_role($role)
    {
        $role = (string) $role;
        if (in_array($role, array('admin', 'super-admin', 'superadmin'), true)) {
            return array('table' => 'admin', 'label' => 'administrator account');
        }
        if ($role === 'doctor') {
            return array('table' => 'doctors', 'label' => 'doctor account');
        }
        if ($role === 'patient') {
            return array('table' => 'users', 'label' => 'patient account');
        }
        return array('table' => 'staff', 'label' => 'staff account');
    }

    /**
     * Render and handle the change-password screen for the signed-in user.
     *
     * The role is read from the session rather than passed in by the calling
     * page. A folder can be shared by more than one role - the admin folder is
     * used by admin, super-admin and manager, and the cashier folder by the
     * pharmacist and cashier - and those roles do not all keep their accounts in
     * the same table. Taking the role from the session means the lookup always
     * hits the table the signed-in account actually lives in.
     */
    function hms_render_change_password($con, $active = 'dashboard')
    {
        $role = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
        $userId = isset($_SESSION['id']) ? (int) $_SESSION['id'] : 0;

        if ($role === '') {
            hms_flash('danger', 'Your session has expired. Please sign in again.');
            hms_redirect('logout.php');
        }
        $source = hms_account_source_for_role($role);

        /*
         * A doctor who signs in with a staff account is the one case where the
         * session id is not the account id. It deliberately holds the clinical
         * doctors.id, because the queue, consultations, lab orders and
         * admissions are all keyed on that. The password, though, belongs to
         * the staff record they actually sign in with - the mirrored doctors
         * row carries an unusable hash on purpose. Without this, the new
         * password would be written where it can never be used to sign in and
         * their real one would silently stay as it was.
         */
        if (!empty($_SESSION['staff_id'])) {
            $source = array('table' => 'staff', 'label' => 'staff account');
            $userId = (int) $_SESSION['staff_id'];
        }

        $table = $source['table'];

        if ($userId <= 0) {
            hms_flash('danger', 'Your session has expired. Please sign in again.');
            hms_redirect('logout.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
            hms_verify_csrf();

            $current = isset($_POST['cpass']) ? (string) $_POST['cpass'] : '';
            $new = isset($_POST['npass']) ? (string) $_POST['npass'] : '';
            $confirm = isset($_POST['cfpass']) ? (string) $_POST['cfpass'] : '';

            /* The table name comes from the whitelist above, never from input. */
            $account = hms_fetch_one($con, 'SELECT id, password FROM `' . $table . '` WHERE id = ? LIMIT 1', 'i', array($userId));

            if (!$account) {
                hms_flash('danger', 'Your account could not be found. Please sign in again.');
                hms_redirect('logout.php');
            }

            if (!hms_password_matches($current, $account['password'])) {
                hms_flash('danger', 'Your current password is not correct.');
            } elseif (strlen($new) < 6) {
                hms_flash('danger', 'The new password must be at least 6 characters.');
            } elseif ($new !== $confirm) {
                hms_flash('danger', 'The new password and the confirmation do not match.');
            } elseif (hms_password_matches($new, $account['password'])) {
                hms_flash('warning', 'That is already your current password. Choose a different one.');
            } else {
                /* hms_upgrade_password hashes with PASSWORD_DEFAULT and writes it. */
                hms_upgrade_password($con, $table, 'id', $userId, $new);

                /* The admin table carries its own modified stamp. */
                if ($table === 'admin' && hms_column_exists($con, 'admin', 'updationDate')) {
                    hms_execute($con, 'UPDATE admin SET updationDate = NOW() WHERE id = ?', 'i', array($userId));
                }

                hms_log_audit($con, $role, $userId, 'password_changed', $table, $userId, 'Password changed by the account holder.');
                hms_flash('success', 'Your password has been changed. Use it the next time you sign in.');
            }

            hms_redirect('change-password.php');
        }

        hms_layout_header('Change Password', $role, $active);
        ?>
        <div class="hms-page-title">
            <div>
                <h1>Change Password</h1>
                <p class="text-muted mb-0">Update the password for your <?php echo hms_e($source['label']); ?>. You will keep using the same username.</p>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-7 col-xl-6">
                <div class="hms-card p-4">
                    <form method="post" id="changePasswordForm">
                        <?php echo hms_csrf_field(); ?>
                        <div class="mb-3">
                            <label class="form-label" for="cpass">Current password</label>
                            <input type="password" class="form-control" id="cpass" name="cpass" autocomplete="current-password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="npass">New password</label>
                            <input type="password" class="form-control" id="npass" name="npass" autocomplete="new-password" minlength="6" required>
                            <div class="form-text">At least 6 characters. Use something not tied to the hospital or your name.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="cfpass">Confirm new password</label>
                            <input type="password" class="form-control" id="cfpass" name="cfpass" autocomplete="new-password" minlength="6" required>
                            <div class="invalid-feedback d-block d-none" id="pwMismatch">The two new passwords do not match.</div>
                        </div>
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="pwShow">
                            <label class="form-check-label" for="pwShow">Show passwords</label>
                        </div>
                        <button type="submit" name="submit" class="btn btn-primary">
                            <i class="bi bi-shield-lock me-1"></i>Update Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php
        $script = '<script>
document.addEventListener("DOMContentLoaded", function () {
    var form = document.getElementById("changePasswordForm");
    if (!form) return;
    var npass = document.getElementById("npass");
    var cfpass = document.getElementById("cfpass");
    var warn = document.getElementById("pwMismatch");
    var show = document.getElementById("pwShow");

    if (show) {
        show.addEventListener("change", function () {
            var type = show.checked ? "text" : "password";
            ["cpass", "npass", "cfpass"].forEach(function (id) {
                var el = document.getElementById(id);
                if (el) el.type = type;
            });
        });
    }

    /* Catch the mismatch before a round trip to the server. */
    function check() {
        var mismatch = cfpass.value !== "" && npass.value !== cfpass.value;
        if (warn) warn.classList.toggle("d-none", !mismatch);
        cfpass.setCustomValidity(mismatch ? "Passwords do not match" : "");
    }
    npass.addEventListener("input", check);
    cfpass.addEventListener("input", check);
});
</script>';
        hms_layout_footer($script);
    }
}
