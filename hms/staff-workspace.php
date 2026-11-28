<?php
/**
 * Generic staff workspace.
 *
 * login.php sends any role that has no dedicated dashboard folder here — that is,
 * every role an administrator creates in Roles & Permissions. The page is driven
 * entirely by the permissions granted to that role, so a new role becomes usable
 * without adding a new module folder to the project.
 */
session_start();
include 'include/config.php';

if (empty($_SESSION['id']) || empty($_SESSION['role'])) {
    hms_redirect('login.php');
}

$role = (string) $_SESSION['role'];

/* Roles that own a dashboard belong there, not here. */
$dashboardByRole = array(
    'patient' => 'dashboard.php',
    'doctor' => 'doctor/dashboard.php',
    'admin' => 'admin/dashboard.php',
    'super-admin' => 'admin/dashboard.php',
    'superadmin' => 'admin/dashboard.php',
    'receptionist' => 'receptionist/dashboard.php',
    'nurse' => 'nurse/dashboard.php',
    'laboratory-technician' => 'lab/dashboard.php',
    'pharmacist' => 'pharmacy/dashboard.php'
);
if (!hms_inpatient_enabled()) {
    $dashboardByRole['nurse'] = 'logout.php';   /* no nurse workspace in the clinic edition */
}
if (hms_is_pharmacy()) {
    foreach (hms_clinical_role_slugs() as $clinicalRole) {
        $dashboardByRole[$clinicalRole] = 'logout.php';
    }
    $dashboardByRole['patient'] = 'logout.php';
}
if (isset($dashboardByRole[$role])) {
    hms_redirect($dashboardByRole[$role]);
}

/* Anything that is not a recognised, active staff role is signed out. */
if (!hms_is_staff_role($con, $role)) {
    hms_redirect('logout.php');
}

hms_sync_module_permissions($con);

$roleRow = hms_fetch_one($con, 'SELECT name, description FROM roles WHERE slug = ? AND is_active = 1', 's', array($role));
$roleName = $roleRow && trim((string) $roleRow['name']) !== '' ? $roleRow['name'] : ucwords(str_replace('-', ' ', $role));
$roleDescription = $roleRow ? trim((string) $roleRow['description']) : '';

$staffName = hms_current_user_name($con, $role);
$allowed = hms_staff_allowed_modules($con, $role);
$modules = hms_permission_modules();
$links = hms_module_links();
$tasks = hms_permission_tasks();

/* Count the individual tasks (view/create/edit/...) actually granted to this role. */
$grantedTasks = 0;
foreach (array_keys($tasks) as $taskSlug) {
    if (hms_staff_can($con, $role, $taskSlug)) {
        $grantedTasks++;
    }
}

$openModules = array();
$pendingModules = array();
foreach ($modules as $moduleKey => $meta) {
    if (!in_array($moduleKey, $allowed, true)) {
        continue;
    }
    $entry = array(
        'key' => $moduleKey,
        'label' => $meta['label'],
        'group' => $meta['group'],
        'icon' => isset($links[$moduleKey][0]) ? $links[$moduleKey][0] : 'bi-grid',
        'href' => isset($links[$moduleKey][1]) ? $links[$moduleKey][1] : ''
    );
    if ($entry['href'] !== '') {
        $openModules[] = $entry;
    } else {
        $pendingModules[] = $entry;
    }
}

hms_layout_header($roleName . ' Workspace', $role, 'dashboard');
?>
<style>
.ws-tile { transition: .18s ease; border: 1px solid #d3ebe4; display: block; height: 100%; }
.ws-tile:hover { transform: translateY(-3px); box-shadow: 0 18px 40px rgba(5,59,58,.12); border-color: #0f8a7e; }
.ws-tile.disabled { opacity: .62; }
.ws-icon { width: 48px; height: 48px; border-radius: 13px; background: #dff5ee; color: #0f8a7e; display: flex; align-items: center; justify-content: center; font-size: 21px; }
</style>

<div class="hms-page-title">
    <div>
        <h1>Welcome, <?php echo hms_e($staffName); ?></h1>
        <p class="text-muted mb-0">
            <?php echo hms_e($roleName); ?><?php if ($roleDescription !== '') { ?> &mdash; <?php echo hms_e($roleDescription); } ?>
        </p>
    </div>
    <span class="badge text-bg-primary"><?php echo hms_e($role); ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="hms-card hms-stat">
            <span class="icon"><i class="bi bi-grid-3x3-gap"></i></span>
            <div class="value"><?php echo hms_e(count($allowed)); ?></div>
            <div class="label">Modules Granted</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="hms-card hms-stat">
            <span class="icon"><i class="bi bi-shield-check"></i></span>
            <div class="value"><?php echo hms_e($grantedTasks); ?></div>
            <div class="label">Permissions Granted</div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="hms-card hms-stat">
            <span class="icon"><i class="bi bi-box-arrow-in-right"></i></span>
            <div class="value"><?php echo hms_e(count($openModules)); ?></div>
            <div class="label">Available To Open</div>
        </div>
    </div>
</div>

<?php if (empty($allowed)) { ?>
<div class="hms-card p-4">
    <h2 class="h5 mb-2">No modules assigned yet</h2>
    <p class="text-muted mb-0">
        Your account is active, but the <strong><?php echo hms_e($roleName); ?></strong> role has no module
        permissions yet. Ask an administrator to grant them under
        <strong>Roles &amp; Permissions</strong>, then sign in again.
    </p>
</div>
<?php } else { ?>

<?php if (!empty($openModules)) { ?>
<h2 class="h5 mb-3">Your Modules</h2>
<div class="row g-4 mb-4">
    <?php foreach ($openModules as $entry) { ?>
    <div class="col-md-6 col-xl-4">
        <a href="<?php echo hms_e($entry['href']); ?>" class="text-decoration-none">
            <div class="hms-card p-4 ws-tile">
                <div class="d-flex align-items-center gap-3">
                    <div class="ws-icon"><i class="bi <?php echo hms_e($entry['icon']); ?>"></i></div>
                    <div>
                        <h3 class="h5 mb-1"><?php echo hms_e($entry['label']); ?></h3>
                        <p class="text-muted mb-0 small text-capitalize"><?php echo hms_e($entry['group']); ?></p>
                    </div>
                </div>
                <div class="mt-3 small fw-semibold text-primary">Open <i class="bi bi-arrow-right ms-1"></i></div>
            </div>
        </a>
    </div>
    <?php } ?>
</div>
<?php } ?>

<?php if (!empty($pendingModules)) { ?>
<h2 class="h5 mb-3">Granted, No Shared Screen Yet</h2>
<div class="row g-4 mb-4">
    <?php foreach ($pendingModules as $entry) { ?>
    <div class="col-md-6 col-xl-4">
        <div class="hms-card p-4 ws-tile disabled">
            <div class="d-flex align-items-center gap-3">
                <div class="ws-icon"><i class="bi <?php echo hms_e($entry['icon']); ?>"></i></div>
                <div>
                    <h3 class="h5 mb-1"><?php echo hms_e($entry['label']); ?></h3>
                    <p class="text-muted mb-0 small text-capitalize"><?php echo hms_e($entry['group']); ?></p>
                </div>
            </div>
            <div class="mt-3 small text-muted">This module is only available from a role-specific screen.</div>
        </div>
    </div>
    <?php } ?>
</div>
<?php } ?>

<div class="hms-card p-4">
    <h2 class="h5 mb-3">Permission Detail</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr><th>Module</th><th>View</th><th>Add</th><th>Edit</th><th>Delete</th><th>Excel</th><th>PDF</th><th>Print</th></tr>
            </thead>
            <tbody>
            <?php
            $actionKeys = array('view', 'create', 'edit', 'delete', 'export_csv', 'export_pdf', 'print');
            foreach ($allowed as $moduleKey) {
                if (!isset($modules[$moduleKey])) continue;
                ?>
                <tr>
                    <td class="fw-semibold"><?php echo hms_e($modules[$moduleKey]['label']); ?></td>
                    <?php foreach ($actionKeys as $actionKey) {
                        $can = hms_staff_can($con, $role, $moduleKey . '.' . $actionKey);
                        ?>
                        <td><?php echo $can
                            ? '<i class="bi bi-check-circle-fill text-success"></i>'
                            : '<i class="bi bi-dash-circle text-muted"></i>'; ?></td>
                    <?php } ?>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<?php } ?>
<?php hms_layout_footer(); ?>
