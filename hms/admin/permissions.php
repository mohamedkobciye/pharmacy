<?php
/**
 * Roles & Permissions - the super administrator's control panel.
 *
 * Two views share this file:
 *   permissions.php              - the role list: add, rename, activate,
 *                                  duplicate, delete, and a count of who
 *                                  holds each role and how much it can do.
 *   permissions.php?role_id=N    - the permission editor for one role.
 *
 * Why one role at a time rather than the old all-roles grid: the catalogue is
 * now 150+ tasks, and a grid would post that many checkboxes for every role at
 * once - well past PHP's default max_input_vars of 1000, where the extra
 * fields are dropped silently. Saving one role keeps the form small enough to
 * always arrive whole.
 *
 * The save is deliberately scoped. It removes only the permissions this form
 * actually drew, so grants that predate the catalogue - the old bare module
 * slugs, and anything a future version adds - survive untouched. The previous
 * version deleted every grant a role had and re-inserted only what it could
 * draw, which quietly wiped reception's payment access, the pharmacy's
 * dispensing and the doctor's outpatient form on every save.
 */

session_start();
include 'include/config.php';
hms_require_role('admin', 'logout.php');
/*
 * Only a full administrator edits roles. A restricted role that could open
 * this screen would simply grant itself back whatever it was restricted from,
 * so the Manager is turned away here even though it reaches the admin area.
 */
hms_require_unrestricted('dashboard.php');
hms_sync_module_permissions($con);

/* Roles whose access is fixed and cannot be edited from this screen. */
$adminSlugs = hms_unrestricted_roles();
$staffId    = (int) $_SESSION['id'];

$modules = hms_permission_modules();
$tasks   = hms_permission_tasks();
$groups  = hms_permission_groups();
$actions = hms_permission_actions();

/* Slug -> permission id, so a save never has to look rows up one by one. */
$permissionIdBySlug = array();
foreach (hms_fetch_all($con, 'SELECT id, slug FROM permissions') as $row) {
    $permissionIdBySlug[$row['slug']] = (int) $row['id'];
}

function hms_perm_role_slug($con, $name, $ignoreId = 0)
{
    $base = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
    if ($base === '') {
        $base = 'role';
    }
    $slug = $base;
    $n = 2;
    while (true) {
        $row = hms_fetch_one($con, 'SELECT id FROM roles WHERE slug = ? AND id <> ? LIMIT 1', 'si', array($slug, (int) $ignoreId));
        if (!$row) {
            return $slug;
        }
        $slug = $base . '-' . $n;
        $n++;
    }
}

/* ------------------------------------------------------------------ */
/* Actions                                                             */
/* ------------------------------------------------------------------ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hms_verify_csrf();
    $action = hms_post('action');

    /* ---- Save one role's permissions ---- */
    if ($action === 'save_permissions') {
        $roleId = hms_int(hms_post('role_id'));
        $role   = hms_fetch_one($con, 'SELECT * FROM roles WHERE id = ? LIMIT 1', 'i', array($roleId));

        if (!$role) {
            hms_flash('danger', 'That role no longer exists.');
            hms_redirect('permissions.php');
        }
        if (in_array($role['slug'], $adminSlugs, true)) {
            hms_flash('info', 'Administrator roles are unrestricted by design, so there is nothing to grant.');
            hms_redirect('permissions.php');
        }

        /* Everything this form was able to draw. Only these may be removed. */
        $drawn = array_keys($tasks);
        /* Read $_POST directly: hms_post() casts to string, which would turn
           this list of checkboxes into the word "Array" and wipe the role. */
        $ticked = isset($_POST['perm']) && is_array($_POST['perm']) ? $_POST['perm'] : array();
        $ticked = array_values(array_intersect(array_map('strval', $ticked), $drawn));

        $removeIds = array();
        foreach ($drawn as $slug) {
            if (isset($permissionIdBySlug[$slug])) {
                $removeIds[] = $permissionIdBySlug[$slug];
            }
        }
        if ($removeIds) {
            hms_execute(
                $con,
                'DELETE FROM role_permissions WHERE role_id = ? AND permission_id IN (' . implode(',', array_map('intval', $removeIds)) . ')',
                'i',
                array($roleId)
            );
        }
        foreach ($ticked as $slug) {
            if (isset($permissionIdBySlug[$slug])) {
                hms_execute(
                    $con,
                    'INSERT IGNORE INTO role_permissions(role_id, permission_id) VALUES(?, ?)',
                    'ii',
                    array($roleId, $permissionIdBySlug[$slug])
                );
            }
        }

        hms_log_audit($con, 'admin', $staffId, 'role_permissions_updated', 'roles', $roleId,
            'Set ' . count($ticked) . ' permission(s) on role ' . $role['name'] . '.');
        hms_flash('success', 'Saved. ' . $role['name'] . ' now has ' . count($ticked) . ' permission(s).');
        hms_redirect('permissions.php?role_id=' . $roleId);
    }

    /* ---- Create a role ---- */
    if ($action === 'create_role') {
        $name = trim((string) hms_post('name'));
        if ($name === '') {
            hms_flash('danger', 'Give the role a name.');
            hms_redirect('permissions.php');
        }
        $slug = hms_perm_role_slug($con, $name);
        hms_execute(
            $con,
            'INSERT INTO roles(name, slug, description, is_active) VALUES(?, ?, ?, 1)',
            'sss',
            array($name, $slug, trim((string) hms_post('description')))
        );
        $newId = (int) mysqli_insert_id($con);

        /* Optionally start from an existing role's grants. */
        $copyFrom = hms_int(hms_post('copy_from'));
        if ($copyFrom > 0) {
            hms_execute(
                $con,
                'INSERT IGNORE INTO role_permissions(role_id, permission_id)
                 SELECT ?, permission_id FROM role_permissions WHERE role_id = ?',
                'ii',
                array($newId, $copyFrom)
            );
        }

        hms_log_audit($con, 'admin', $staffId, 'role_created', 'roles', $newId, 'Created role ' . $name . '.');
        hms_flash('success', 'Role "' . $name . '" created. Set what it can do below.');
        hms_redirect('permissions.php?role_id=' . $newId);
    }

    /* ---- Rename / describe ---- */
    if ($action === 'update_role') {
        $roleId = hms_int(hms_post('role_id'));
        $role   = hms_fetch_one($con, 'SELECT * FROM roles WHERE id = ? LIMIT 1', 'i', array($roleId));
        $name   = trim((string) hms_post('name'));

        if (!$role || $name === '') {
            hms_flash('danger', 'The role could not be updated.');
            hms_redirect('permissions.php');
        }
        /* The slug is what every page and sidebar check is written against,
           so renaming changes the label only - never the slug. */
        hms_execute(
            $con,
            'UPDATE roles SET name = ?, description = ? WHERE id = ?',
            'ssi',
            array($name, trim((string) hms_post('description')), $roleId)
        );
        hms_log_audit($con, 'admin', $staffId, 'role_updated', 'roles', $roleId, 'Renamed role to ' . $name . '.');
        hms_flash('success', 'Role updated.');
        hms_redirect('permissions.php?role_id=' . $roleId);
    }

    /* ---- Activate / deactivate ---- */
    if ($action === 'toggle_role') {
        $roleId = hms_int(hms_post('role_id'));
        $role   = hms_fetch_one($con, 'SELECT * FROM roles WHERE id = ? LIMIT 1', 'i', array($roleId));

        if (!$role) {
            hms_flash('danger', 'That role no longer exists.');
            hms_redirect('permissions.php');
        }
        if (in_array($role['slug'], $adminSlugs, true)) {
            hms_flash('danger', 'The administrator role cannot be switched off - you would lock yourself out.');
            hms_redirect('permissions.php');
        }
        $now = (int) $role['is_active'] === 1 ? 0 : 1;
        hms_execute($con, 'UPDATE roles SET is_active = ? WHERE id = ?', 'ii', array($now, $roleId));
        hms_log_audit($con, 'admin', $staffId, 'role_toggled', 'roles', $roleId,
            'Role ' . $role['name'] . ' set to ' . ($now ? 'active' : 'inactive') . '.');
        hms_flash('success', 'Role ' . $role['name'] . ' is now ' . ($now ? 'active' : 'inactive') . '.');
        hms_redirect('permissions.php');
    }

    /* ---- Delete ---- */
    if ($action === 'delete_role') {
        $roleId = hms_int(hms_post('role_id'));
        $role   = hms_fetch_one($con, 'SELECT * FROM roles WHERE id = ? LIMIT 1', 'i', array($roleId));

        if (!$role) {
            hms_flash('danger', 'That role no longer exists.');
            hms_redirect('permissions.php');
        }
        if (in_array($role['slug'], $adminSlugs, true)) {
            hms_flash('danger', 'The administrator role cannot be deleted.');
            hms_redirect('permissions.php');
        }
        /* A staff member pointing at a deleted role would be left unable to
           sign in anywhere, so this is refused rather than cascaded. */
        $holders = (int) hms_scalar($con, 'SELECT COUNT(*) FROM staff WHERE role_id = ?', 'i', array($roleId));
        if ($holders > 0) {
            hms_flash('danger', $role['name'] . ' still has ' . $holders . ' staff member(s). Move them to another role first, or switch this role off instead.');
            hms_redirect('permissions.php');
        }
        hms_execute($con, 'DELETE FROM role_permissions WHERE role_id = ?', 'i', array($roleId));
        hms_execute($con, 'DELETE FROM roles WHERE id = ?', 'i', array($roleId));
        hms_log_audit($con, 'admin', $staffId, 'role_deleted', 'roles', $roleId, 'Deleted role ' . $role['name'] . '.');
        hms_flash('success', 'Role "' . $role['name'] . '" deleted.');
        hms_redirect('permissions.php');
    }

    hms_redirect('permissions.php');
}

/* ------------------------------------------------------------------ */
/* Data for the page                                                   */
/* ------------------------------------------------------------------ */

$roles = hms_fetch_all(
    $con,
    'SELECT r.*,
            (SELECT COUNT(*) FROM staff s WHERE s.role_id = r.id) AS staff_count,
            (SELECT COUNT(*) FROM role_permissions rp WHERE rp.role_id = r.id) AS grant_count
     FROM roles r
     ORDER BY r.name'
);
/* Clinic edition: the Nurse role belongs to the inpatient wards. */
if (!hms_inpatient_enabled()) {
    $hiddenRoles = hms_is_pharmacy() ? hms_clinical_role_slugs() : array('nurse');
    $roles = array_values(array_filter($roles, function ($row) use ($hiddenRoles) {
        return !in_array((string) $row['slug'], $hiddenRoles, true);
    }));
}

$selectedId = hms_int(hms_get('role_id'));
$selected   = null;
foreach ($roles as $row) {
    if ((int) $row['id'] === $selectedId) {
        $selected = $row;
    }
}

$held = array();
if ($selected) {
    foreach (hms_fetch_all(
        $con,
        'SELECT p.slug FROM permissions p
         JOIN role_permissions rp ON rp.permission_id = p.id
         WHERE rp.role_id = ?',
        'i',
        array((int) $selected['id'])
    ) as $row) {
        $held[$row['slug']] = true;
    }
}

hms_layout_header('Roles & Permissions', 'admin', 'permissions');
?>

<div class="hms-page-title">
    <div>
        <h1>Roles &amp; Permissions</h1>
        <p class="text-muted mb-0">Create roles and choose exactly what each one can do.</p>
    </div>
    <?php if ($selected) { ?>
        <a class="btn btn-outline-secondary" href="permissions.php"><i class="bi bi-arrow-left me-1"></i>All Roles</a>
    <?php } ?>
</div>

<?php if (!$selected) { ?>

<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-shield-lock"></i></span><div class="value"><?php echo count($roles); ?></div><div class="label">Roles</div></div></div>
    <div class="col-md-4"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-list-check"></i></span><div class="value"><?php echo count($tasks); ?></div><div class="label">Grantable Tasks</div></div></div>
    <div class="col-md-4"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-diagram-3"></i></span><div class="value"><?php echo count($groups); ?></div><div class="label">Areas</div></div></div>
</div>

<div class="hms-card p-4 mb-4">
    <h2 class="h5 mb-3">Roles</h2>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>Role</th><th>Description</th><th class="text-center">Staff</th><th class="text-center">Permissions</th><th>Status</th><th class="text-end">Manage</th></tr>
            </thead>
            <tbody>
            <?php foreach ($roles as $row) {
                $isAdmin = in_array($row['slug'], $adminSlugs, true);
                $rid = (int) $row['id'];
            ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?php echo hms_e($row['name']); ?></div>
                        <small class="text-muted"><?php echo hms_e($row['slug']); ?></small>
                    </td>
                    <td class="small text-muted"><?php echo hms_e($row['description'] ?: '—'); ?></td>
                    <td class="text-center"><?php echo (int) $row['staff_count']; ?></td>
                    <td class="text-center">
                        <?php if ($isAdmin) { ?>
                            <span class="badge text-bg-dark">Everything</span>
                        <?php } else { ?>
                            <span class="badge text-bg-primary"><?php echo (int) $row['grant_count']; ?></span>
                        <?php } ?>
                    </td>
                    <td>
                        <?php echo (int) $row['is_active'] === 1
                            ? '<span class="badge text-bg-success">Active</span>'
                            : '<span class="badge text-bg-secondary">Inactive</span>'; ?>
                    </td>
                    <td class="text-end">
                        <?php if ($isAdmin) { ?>
                            <span class="text-muted small">Unrestricted</span>
                        <?php } else { ?>
                            <a class="btn btn-sm btn-primary" href="permissions.php?role_id=<?php echo $rid; ?>">
                                <i class="bi bi-sliders me-1"></i>Permissions
                            </a>
                            <form class="d-inline" method="post">
                                <?php echo hms_csrf_field(); ?>
                                <input type="hidden" name="action" value="toggle_role">
                                <input type="hidden" name="role_id" value="<?php echo $rid; ?>">
                                <button class="btn btn-sm btn-outline-secondary">
                                    <?php echo (int) $row['is_active'] === 1 ? 'Switch off' : 'Switch on'; ?>
                                </button>
                            </form>
                            <form class="d-inline" method="post"
                                  onsubmit="return confirm('Delete the role <?php echo hms_e($row['name']); ?>? This cannot be undone.');">
                                <?php echo hms_csrf_field(); ?>
                                <input type="hidden" name="action" value="delete_role">
                                <input type="hidden" name="role_id" value="<?php echo $rid; ?>">
                                <button class="btn btn-sm btn-outline-danger"<?php echo (int) $row['staff_count'] > 0 ? ' disabled title="Move its staff to another role first"' : ''; ?>>
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<div class="hms-card p-4">
    <h2 class="h5 mb-3">Add a Role</h2>
    <form method="post" class="row g-3 align-items-end">
        <?php echo hms_csrf_field(); ?>
        <input type="hidden" name="action" value="create_role">
        <div class="col-md-3">
            <label class="form-label">Role Name</label>
            <input type="text" name="name" class="form-control" maxlength="80" required placeholder="e.g. Records Officer">
        </div>
        <div class="col-md-5">
            <label class="form-label">Description <span class="text-muted fw-normal">(optional)</span></label>
            <input type="text" name="description" class="form-control" maxlength="255" placeholder="What this role is for">
        </div>
        <div class="col-md-2">
            <label class="form-label">Start from</label>
            <select name="copy_from" class="form-select">
                <option value="0">Nothing</option>
                <?php foreach ($roles as $row) {
                    if (in_array($row['slug'], $adminSlugs, true)) { continue; } ?>
                    <option value="<?php echo (int) $row['id']; ?>"><?php echo hms_e($row['name']); ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Create</button>
        </div>
        <div class="col-12">
            <div class="form-text small">
                "Start from" copies another role's permissions as a starting point. The role's internal
                slug is generated from the name and never changes afterwards, because every page check is
                written against it.
            </div>
        </div>
    </form>
</div>

<?php } else {

    /* ---------------- Permission editor for one role ---------------- */
    $isAdminRole = in_array($selected['slug'], $adminSlugs, true);
    $roleId = (int) $selected['id'];
?>

<div class="hms-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h2 class="h5 mb-1"><?php echo hms_e($selected['name']); ?></h2>
            <div class="text-muted small">
                <?php echo hms_e($selected['slug']); ?> &middot;
                <?php echo (int) $selected['staff_count']; ?> staff &middot;
                <?php echo (int) $selected['is_active'] === 1 ? 'Active' : 'Inactive'; ?>
            </div>
        </div>
        <form method="post" class="row g-2 align-items-end">
            <?php echo hms_csrf_field(); ?>
            <input type="hidden" name="action" value="update_role">
            <input type="hidden" name="role_id" value="<?php echo $roleId; ?>">
            <div class="col-auto">
                <label class="form-label small mb-1">Name</label>
                <input type="text" name="name" class="form-control form-control-sm" maxlength="80" value="<?php echo hms_e($selected['name']); ?>" required>
            </div>
            <div class="col-auto">
                <label class="form-label small mb-1">Description</label>
                <input type="text" name="description" class="form-control form-control-sm" maxlength="255" value="<?php echo hms_e($selected['description']); ?>">
            </div>
            <div class="col-auto"><button class="btn btn-sm btn-outline-primary">Rename</button></div>
        </form>
    </div>
</div>

<?php if ($isAdminRole) { ?>
    <div class="alert alert-info">This is an administrator role. It is unrestricted by design, so there is nothing to grant here.</div>
<?php } else { ?>

<form method="post" id="permForm">
    <?php echo hms_csrf_field(); ?>
    <input type="hidden" name="action" value="save_permissions">
    <input type="hidden" name="role_id" value="<?php echo $roleId; ?>">

    <div class="hms-card p-3 mb-3 sticky-top" style="top:0;z-index:5;">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <input type="search" id="permSearch" class="form-control" style="max-width:280px;" placeholder="Search tasks...">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk="all">Grant everything</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk="none">Clear everything</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bulk="view">View only</button>
            <span class="ms-auto text-muted small"><span id="permCount">0</span> of <?php echo count($tasks); ?> granted</span>
            <button class="btn btn-primary"><i class="bi bi-shield-check me-1"></i>Save</button>
        </div>
    </div>

    <?php foreach ($groups as $heading => $moduleKeys) { ?>
    <div class="hms-card p-4 mb-3 perm-group">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h6 mb-0"><?php echo hms_e($heading); ?></h2>
            <div class="btn-group btn-group-sm">
                <button type="button" class="btn btn-outline-secondary" data-group-all>All</button>
                <button type="button" class="btn btn-outline-secondary" data-group-none>None</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr>
                        <th style="min-width:240px;">Task</th>
                        <?php foreach ($actions as $label) { ?>
                            <th class="text-center small" style="width:92px;"><?php echo hms_e($label); ?></th>
                        <?php } ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($moduleKeys as $moduleKey) {
                    $meta  = $modules[$moduleKey];
                    $slugs = hms_permission_module_slugs($moduleKey);
                    $single = isset($meta['slug']);
                ?>
                    <tr class="perm-row" data-search="<?php echo hms_e(strtolower($meta['label'] . ' ' . $heading . ' ' . $moduleKey)); ?>">
                        <td>
                            <div class="fw-semibold"><?php echo hms_e($meta['label']); ?></div>
                            <button type="button" class="btn btn-link btn-sm p-0 small" data-row-toggle>select all</button>
                        </td>
                        <?php if ($single) {
                            $slug = $meta['slug'];
                        ?>
                            <td class="text-center">
                                <input type="checkbox" class="form-check-input perm-box" name="perm[]"
                                       value="<?php echo hms_e($slug); ?>" data-action="view"
                                       <?php echo isset($held[$slug]) ? ' checked' : ''; ?>>
                            </td>
                            <td colspan="<?php echo count($actions) - 1; ?>" class="text-muted small">
                                Single screen &mdash; access only
                            </td>
                        <?php } else {
                            foreach ($actions as $actionKey => $actionLabel) {
                                if (!isset($slugs[$actionKey])) { ?>
                                    <td class="text-center text-muted">&mdash;</td>
                                <?php continue; }
                                $slug = $slugs[$actionKey];
                            ?>
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input perm-box" name="perm[]"
                                           value="<?php echo hms_e($slug); ?>" data-action="<?php echo hms_e($actionKey); ?>"
                                           aria-label="<?php echo hms_e($meta['label'] . ' - ' . $actionLabel); ?>"
                                           <?php echo isset($held[$slug]) ? ' checked' : ''; ?>>
                                </td>
                            <?php }
                        } ?>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php } ?>

    <div class="hms-card p-3">
        <button class="btn btn-primary"><i class="bi bi-shield-check me-1"></i>Save Permissions</button>
        <a class="btn btn-outline-secondary" href="permissions.php">Cancel</a>
        <div class="form-text small mt-2">
            View controls whether the screen and its sidebar link appear at all. Add, Edit and Delete
            control the actions on it. Excel, PDF and Print control the output buttons. Saving changes
            only the tasks listed on this page &mdash; older grants not shown here are left alone.
        </div>
    </div>
</form>

<script>
(function () {
    var form  = document.getElementById('permForm');
    if (!form) return;
    var boxes = function () { return Array.prototype.slice.call(form.querySelectorAll('.perm-box')); };

    function refresh() {
        document.getElementById('permCount').textContent =
            boxes().filter(function (b) { return b.checked; }).length;
    }

    form.addEventListener('change', function (e) {
        if (e.target.classList.contains('perm-box')) refresh();
    });

    /* Whole-page buttons */
    document.querySelectorAll('[data-bulk]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.getAttribute('data-bulk');
            boxes().forEach(function (b) {
                if (b.closest('.perm-row').hidden) return;      /* respect the search filter */
                b.checked = (mode === 'all') || (mode === 'view' && b.dataset.action === 'view');
            });
            refresh();
        });
    });

    /* Per-area buttons */
    document.querySelectorAll('.perm-group').forEach(function (group) {
        function set(on) {
            group.querySelectorAll('.perm-box').forEach(function (b) {
                if (b.closest('.perm-row').hidden) return;
                b.checked = on;
            });
            refresh();
        }
        var all = group.querySelector('[data-group-all]');
        var none = group.querySelector('[data-group-none]');
        if (all) all.addEventListener('click', function () { set(true); });
        if (none) none.addEventListener('click', function () { set(false); });
    });

    /* Per-row "select all" */
    document.querySelectorAll('[data-row-toggle]').forEach(function (link) {
        link.addEventListener('click', function () {
            var row = link.closest('.perm-row');
            var rowBoxes = Array.prototype.slice.call(row.querySelectorAll('.perm-box'));
            var turnOn = rowBoxes.some(function (b) { return !b.checked; });
            rowBoxes.forEach(function (b) { b.checked = turnOn; });
            refresh();
        });
    });

    /* Search filter */
    var search = document.getElementById('permSearch');
    if (search) {
        search.addEventListener('input', function () {
            var q = search.value.trim().toLowerCase();
            document.querySelectorAll('.perm-group').forEach(function (group) {
                var visible = 0;
                group.querySelectorAll('.perm-row').forEach(function (row) {
                    var match = q === '' || row.dataset.search.indexOf(q) !== -1;
                    row.hidden = !match;
                    if (match) visible++;
                });
                group.hidden = (visible === 0);
            });
        });
    }

    refresh();
})();
</script>

<?php } ?>
<?php } ?>
<?php hms_layout_footer(); ?>
