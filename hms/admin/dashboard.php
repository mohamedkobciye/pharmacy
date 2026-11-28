<?php
/**
 * Administrator dashboard.
 *
 * Organised into four bands that answer four different questions:
 *
 *   Today            - what has happened since this morning
 *   Needs attention  - what is waiting for someone to act, and only appears
 *                      when there is actually something waiting
 *   The hospital     - the standing totals
 *   Inpatient        - ward occupancy at a glance
 *
 * Everything here is drawn from the live workflow - visits, consultations,
 * investigations, invoices, payments, admissions. The old version was built
 * largely on the retired online-appointment booking (its chart, its main
 * table, "Registered Users" and "New Queries" all came from tables the
 * hospital stopped using), so it showed a busy screen about nothing.
 *
 * Money is permission-gated exactly like the pages are: a Manager reaches this
 * dashboard but is blocked from hospital money everywhere else, so no takings,
 * no outstanding bills and no revenue chart are drawn for them.
 */

session_start();
include('include/config.php');

hms_require_role('admin', 'logout.php');

$canSeeMoney = hms_can_view_billing_reports();
$isFullAdmin = hms_is_unrestricted();
$role        = isset($_SESSION['role']) ? (string) $_SESSION['role'] : 'admin';

/* Pharmacy edition: the owner lands on the shop's own dashboard. */
if (hms_is_pharmacy()) {
    require_once __DIR__ . '/../include/pharmacy_dashboard.php';
    hms_pr_dashboard($con, $role);
    exit;
}

/** Count helper that tolerates a table that does not exist yet. */
function hms_dash_count($con, $table, $where = '', $types = '', $params = array())
{
    if (!hms_table_exists($con, $table)) {
        return 0;
    }
    $sql = 'SELECT COUNT(*) FROM `' . $table . '`' . ($where !== '' ? ' WHERE ' . $where : '');
    return (int) hms_scalar($con, $sql, $types, $params);
}

/* ---------------- Today ---------------- */
$today = array(
    'patients'      => hms_dash_count($con, 'patients', 'DATE(created_at) = CURDATE()'),
    'visits'        => hms_dash_count($con, 'patient_visits', 'DATE(visit_date) = CURDATE()'),
    'consultations' => hms_dash_count($con, 'consultations', 'DATE(created_at) = CURDATE()'),
    'collected'     => hms_table_exists($con, 'payments')
        ? (float) hms_scalar($con, 'SELECT COALESCE(SUM(amount),0) FROM payments WHERE DATE(paid_at) = CURDATE()')
        : 0.0
);

/* ---------------- Needs attention ---------------- */
$waiting = array(
    'awaiting_payment' => hms_dash_count($con, 'patient_visits', 'status = "Awaiting Payment"'),
    'in_queue'         => hms_dash_count($con, 'patient_visits', 'status = "Waiting"'),
    'lab_open'         => hms_dash_count($con, 'lab_requests', 'status NOT IN ("Approved","Reviewed","Cancelled")'),
    'unpaid_invoices'  => hms_dash_count($con, 'invoices', 'status = "Pending"'),
    'awaiting_bed'     => hms_dash_count($con, 'admission_requests', 'status = "Paid"'),
    'low_stock'        => hms_dash_count($con, 'medicines', 'stock_quantity <= reorder_level AND status = "Active"')
);

/* ---------------- Standing totals ---------------- */
$totals = array(
    'patients'    => hms_dash_count($con, 'patients'),
    'doctors'     => hms_dash_count($con, 'doctors', 'status IS NULL OR status = "Active"'),
    'staff'       => hms_dash_count($con, 'staff', 'status = "Active"'),
    'departments' => hms_dash_count($con, 'departments', 'status = "Active"'),
    'lab_tests'   => hms_dash_count($con, 'lab_tests', 'status = "Active"'),
    'medicines'   => hms_dash_count($con, 'medicines', 'status = "Active"')
);

/* ---------------- Inpatient ---------------- */
$beds = array(
    'total'     => hms_dash_count($con, 'beds'),
    'available' => hms_dash_count($con, 'beds', 'status = "Available"'),
    'inpatients'=> hms_dash_count($con, 'admissions', 'status IN ("Admitted","Transferred")')
);
$beds['occupied'] = max(0, $beds['total'] - $beds['available']);
$occupancy = $beds['total'] > 0 ? round(($beds['occupied'] / $beds['total']) * 100) : 0;
/* Movement on the wards today, so the panel says something even when the
   bed count barely moves from one day to the next. */
$beds['admitted_today']   = hms_dash_count($con, 'admissions', 'DATE(admitted_at) = CURDATE()');
$beds['discharged_today'] = hms_dash_count($con, 'admissions', 'DATE(discharged_at) = CURDATE()');

/* ---------------- Clinic flow (clinic edition) ----------------
   An outpatient clinic has no beds, so the side panel follows today's
   patients through the visit instead: paying, waiting, with the doctor,
   at the lab, and done. */
$flow = array(
    'awaiting_payment' => hms_dash_count($con, 'patient_visits', 'DATE(visit_date) = CURDATE() AND status = "Awaiting Payment"'),
    'waiting'          => hms_dash_count($con, 'patient_visits', 'DATE(visit_date) = CURDATE() AND status IN ("Checked-in","Waiting")'),
    'with_doctor'      => hms_dash_count($con, 'patient_visits', 'DATE(visit_date) = CURDATE() AND status IN ("With Doctor","Results Ready")'),
    'at_lab'           => hms_dash_count($con, 'patient_visits', 'DATE(visit_date) = CURDATE() AND status IN ("Lab Pending","In Laboratory")'),
    'completed'        => hms_dash_count($con, 'patient_visits', 'DATE(visit_date) = CURDATE() AND status = "Completed"')
);
$flowDone = $today['visits'] > 0 ? (int) round(($flow['completed'] / $today['visits']) * 100) : 0;

/* ---------------- Seven-day trend ---------------- */
$days = array();
for ($i = 6; $i >= 0; $i--) {
    $key = date('Y-m-d', strtotime('-' . $i . ' days'));
    $days[$key] = array('label' => date('D', strtotime($key)), 'visits' => 0, 'money' => 0.0);
}
if (hms_table_exists($con, 'patient_visits')) {
    foreach (hms_fetch_all(
        $con,
        'SELECT DATE(visit_date) d, COUNT(*) n FROM patient_visits
          WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY d'
    ) as $r) {
        if (isset($days[$r['d']])) { $days[$r['d']]['visits'] = (int) $r['n']; }
    }
}
if ($canSeeMoney && hms_table_exists($con, 'payments')) {
    foreach (hms_fetch_all(
        $con,
        'SELECT DATE(paid_at) d, COALESCE(SUM(amount),0) t FROM payments
          WHERE paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY d'
    ) as $r) {
        if (isset($days[$r['d']])) { $days[$r['d']]['money'] = (float) $r['t']; }
    }
}
$trendLabels = $trendVisits = $trendMoney = array();
foreach ($days as $d) {
    $trendLabels[] = $d['label'];
    $trendVisits[] = $d['visits'];
    $trendMoney[]  = round($d['money'], 2);
}

/* ---------------- Latest visits ---------------- */
$latestVisits = hms_table_exists($con, 'patient_visits') ? hms_fetch_all(
    $con,
    'SELECT v.visit_number, v.visit_date, v.status, v.priority,
            p.patient_number, p.first_name, p.middle_name, p.last_name,
            d.name AS department_name, doc.doctorName
       FROM patient_visits v
       JOIN patients p ON p.id = v.patient_id
       LEFT JOIN departments d ON d.id = v.department_id
       LEFT JOIN doctors doc ON doc.id = v.doctor_id
      ORDER BY v.visit_date DESC, v.id DESC
      LIMIT 7'
) : array();

/* ---------------- Recent activity ---------------- */
$recentActivities = hms_table_exists($con, 'audit_logs') ? hms_fetch_all(
    $con,
    'SELECT actor_type, action, entity_type, entity_id, details, created_at
       FROM audit_logs ORDER BY id DESC LIMIT 7'
) : array();

hms_layout_header('Dashboard', 'admin', 'dashboard');
?>
<style>
    .dash-band { margin-bottom: 26px; }
    .dash-band > h2 { font-size: 12px; letter-spacing: 1.4px; text-transform: uppercase;
                      color: #7b8794; margin: 0 0 12px; font-weight: 700; }
    .dash-hero { border: 0; color: #fff; border-radius: 14px; padding: 20px;
                 background: linear-gradient(135deg, #0f8a7e, #0a4fb8); box-shadow: 0 14px 30px rgba(15,138,126,.22); }
    .dash-hero.teal  { background: linear-gradient(135deg, #0f9b8e, #0b7a70); box-shadow: 0 14px 30px rgba(15,155,142,.22); }
    .dash-hero.plum  { background: linear-gradient(135deg, #6d4aff, #5433d6); box-shadow: 0 14px 30px rgba(109,74,255,.22); }
    .dash-hero.amber { background: linear-gradient(135deg, #f0932b, #d97a12); box-shadow: 0 14px 30px rgba(240,147,43,.22); }
    .dash-hero .icon { width: 42px; height: 42px; border-radius: 12px; display: inline-flex;
                       align-items: center; justify-content: center; font-size: 19px;
                       background: rgba(255,255,255,.2); }
    .dash-hero .value { font-size: 30px; font-weight: 750; margin-top: 14px; line-height: 1; }
    .dash-hero .label { opacity: .9; font-size: 13px; margin-top: 4px; }

    .dash-alert { display: block; text-decoration: none; color: inherit; border-radius: 12px;
                  border: 1px solid #d3ebe4; background: #fff; padding: 15px 16px; height: 100%;
                  transition: .16s ease; }
    a.dash-alert:hover { transform: translateY(-2px); box-shadow: 0 14px 30px rgba(5,59,58,.10); border-color: #0f8a7e; }
    .dash-alert .n { font-size: 24px; font-weight: 750; line-height: 1; }
    .dash-alert .t { color: #52606d; font-size: 13px; margin-top: 5px; }
    .dash-alert .ic { font-size: 17px; color: #9aa7b4; }
    .dash-alert.hot { border-left: 4px solid #e0533d; }
    .dash-alert.hot .n, .dash-alert.hot .ic { color: #c0392b; }
    .dash-alert.warm { border-left: 4px solid #f0932b; }
    .dash-alert.warm .n, .dash-alert.warm .ic { color: #b9770e; }
    .dash-alert.calm { border-left: 4px solid #0f9b8e; }
    .dash-alert.calm .n, .dash-alert.calm .ic { color: #0b7d72; }

    .dash-mini { display: flex; align-items: center; gap: 12px; padding: 14px 16px;
                 border: 1px solid #d3ebe4; border-radius: 12px; background: #fff;
                 text-decoration: none; color: inherit; height: 100%; transition: .16s ease; }
    .dash-mini:hover { border-color: #0f8a7e; transform: translateY(-2px); }
    .dash-mini .ic { width: 40px; height: 40px; border-radius: 11px; background: #ecf8f4; color: #0f8a7e;
                     display: flex; align-items: center; justify-content: center; font-size: 18px; flex: 0 0 40px; }
    .dash-mini .n { font-size: 20px; font-weight: 700; line-height: 1.1; }
    .dash-mini .t { color: #7b8794; font-size: 12px; }

    .occ-bar { height: 10px; border-radius: 6px; background: #e8eef6; overflow: hidden; }
    .occ-bar > span { display: block; height: 100%; border-radius: 6px;
                      background: linear-gradient(90deg, #0f9b8e, #0f8a7e); }
    .occ-mini { background: #f4f7fb; border-radius: 12px; padding: 12px 14px; }
    .occ-mini-num { font-size: 20px; font-weight: 750; line-height: 1; color: #14243a; }
    .occ-mini-lbl { font-size: 12px; color: #7b8794; margin-top: 3px; }
    .dash-quiet { border: 1px dashed #cbd5e1; border-radius: 12px; padding: 18px; text-align: center; color: #7b8794; }
</style>

<div class="hms-page-title">
    <div>
        <h1>Dashboard</h1>
        <div class="text-muted"><?php echo hms_e(date('l, d F Y')); ?></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (hms_staff_can($con, $role, 'staff.view') || $isFullAdmin) { ?>
            <a class="btn btn-outline-primary" href="crud.php?module=staff"><i class="bi bi-person-lines-fill me-1"></i>Staff</a>
        <?php } ?>
        <?php if ($isFullAdmin) { ?>
            <a class="btn btn-outline-primary" href="permissions.php"><i class="bi bi-shield-lock me-1"></i>Roles &amp; Permissions</a>
        <?php } ?>
        <a class="btn btn-primary" href="reports.php"><i class="bi bi-file-earmark-text me-1"></i>Reports</a>
    </div>
</div>

<!-- ============ TODAY ============ -->
<div class="dash-band">
    <h2>Today</h2>
    <div class="row g-3 row-cols-1 row-cols-sm-2 row-cols-xl-<?php echo $canSeeMoney ? 4 : 3; ?>">
        <div class="col">
            <div class="dash-hero">
                <span class="icon"><i class="bi bi-person-plus"></i></span>
                <div class="value"><?php echo hms_e($today['patients']); ?></div>
                <div class="label">New patients registered</div>
            </div>
        </div>
        <div class="col">
            <div class="dash-hero teal">
                <span class="icon"><i class="bi bi-door-open"></i></span>
                <div class="value"><?php echo hms_e($today['visits']); ?></div>
                <div class="label">Visits checked in</div>
            </div>
        </div>
        <div class="col">
            <div class="dash-hero plum">
                <span class="icon"><i class="bi bi-heart-pulse"></i></span>
                <div class="value"><?php echo hms_e($today['consultations']); ?></div>
                <div class="label">Consultations done</div>
            </div>
        </div>
        <?php if ($canSeeMoney) { ?>
        <div class="col">
            <div class="dash-hero amber">
                <span class="icon"><i class="bi bi-cash-coin"></i></span>
                <div class="value"><?php echo hms_e(hms_money($today['collected'])); ?></div>
                <div class="label">Collected today</div>
            </div>
        </div>
        <?php } ?>
    </div>
</div>

<!-- ============ NEEDS ATTENTION ============ -->
<?php
/* Only the things that actually need someone. A row of zeroes is noise. */
/*
 * A card only carries a link when the ADMINISTRATOR can actually open the
 * destination. Reception's payment desk, the doctor's queue and the lab
 * worklist each demand their own role, so linking there would sign the
 * administrator out instead of showing them anything - those three stay as
 * read-only figures.
 */
$alerts = array();
if ($waiting['awaiting_payment'] > 0) {
    $alerts[] = array('n' => $waiting['awaiting_payment'], 't' => 'Visits awaiting payment', 'c' => 'warm',
                      'href' => '', 'i' => 'bi-hourglass-split');
}
if ($waiting['in_queue'] > 0) {
    $alerts[] = array('n' => $waiting['in_queue'], 't' => 'Patients waiting for a doctor', 'c' => 'calm',
                      'href' => '', 'i' => 'bi-people');
}
if ($waiting['lab_open'] > 0) {
    $alerts[] = array('n' => $waiting['lab_open'], 't' => 'Investigations in progress', 'c' => 'calm',
                      'href' => '', 'i' => 'bi-clipboard2-pulse');
}
if ($canSeeMoney && $waiting['unpaid_invoices'] > 0) {
    $alerts[] = array('n' => $waiting['unpaid_invoices'], 't' => 'Unpaid invoices', 'c' => 'hot',
                      'href' => 'crud.php?module=invoices', 'i' => 'bi-receipt');
}
if (hms_inpatient_enabled() && $waiting['awaiting_bed'] > 0) {
    $alerts[] = array('n' => $waiting['awaiting_bed'], 't' => 'Admissions waiting for a bed', 'c' => 'hot',
                      'href' => 'inpatient-dashboard.php', 'i' => 'bi-hospital');
}
if ($waiting['low_stock'] > 0) {
    $alerts[] = array('n' => $waiting['low_stock'], 't' => 'Medicines at or below reorder level', 'c' => 'hot',
                      'href' => 'crud.php?module=medicines', 'i' => 'bi-exclamation-triangle');
}
?>
<div class="dash-band">
    <h2>Needs attention</h2>
    <?php if ($alerts) { ?>
        <div class="row g-3">
            <?php foreach ($alerts as $a) { ?>
                <div class="col-6 col-lg-4 col-xl-2">
                    <?php if ($a['href'] !== '') { ?>
                    <a class="dash-alert <?php echo hms_e($a['c']); ?>" href="<?php echo hms_e($a['href']); ?>">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi <?php echo hms_e($a['i']); ?> ic"></i>
                            <div class="n"><?php echo hms_e($a['n']); ?></div>
                        </div>
                        <div class="t"><?php echo hms_e($a['t']); ?></div>
                    </a>
                    <?php } else { ?>
                    <div class="dash-alert <?php echo hms_e($a['c']); ?>" style="cursor:default;">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi <?php echo hms_e($a['i']); ?> ic"></i>
                            <div class="n"><?php echo hms_e($a['n']); ?></div>
                        </div>
                        <div class="t"><?php echo hms_e($a['t']); ?></div>
                    </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </div>
    <?php } else { ?>
        <div class="dash-quiet"><i class="bi bi-check2-circle me-1"></i>Nothing is waiting. Every queue is clear.</div>
    <?php } ?>
</div>

<!-- ============ THE HOSPITAL / CLINIC ============ -->
<div class="dash-band">
    <h2>The <?php echo hms_e(hms_facility_word()); ?></h2>
    <div class="row g-3">
        <?php
        $minis = array(
            array($totals['patients'],    'Patients',    'bi-person-vcard',      'manage-patient.php'),
            array($totals['doctors'],     'Doctors',     'bi-person-badge',      'manage-doctors.php'),
            array($totals['staff'],       'Staff',       'bi-person-lines-fill', 'crud.php?module=staff'),
            array($totals['departments'], 'Departments', 'bi-diagram-3',         'crud.php?module=departments'),
            array($totals['lab_tests'],   'Lab tests',   'bi-clipboard2-pulse',  'crud.php?module=lab_tests'),
            array($totals['medicines'],   'Medicines',   'bi-capsule',           'crud.php?module=medicines')
        );
        foreach ($minis as $m) { ?>
            <div class="col-6 col-lg-4 col-xl-2">
                <a class="dash-mini" href="<?php echo hms_e($m[3]); ?>">
                    <span class="ic"><i class="bi <?php echo hms_e($m[2]); ?>"></i></span>
                    <span>
                        <span class="n d-block"><?php echo hms_e($m[0]); ?></span>
                        <span class="t"><?php echo hms_e($m[1]); ?></span>
                    </span>
                </a>
            </div>
        <?php } ?>
    </div>
</div>

<!-- ============ TREND + INPATIENT ============ -->
<div class="row g-3 dash-band">
    <div class="col-lg-8">
        <div class="hms-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h6 mb-1">Last seven days</h2>
                    <div class="text-muted small">Visits checked in<?php echo $canSeeMoney ? ', against money collected' : ''; ?>.</div>
                </div>
            </div>
            <canvas id="dashTrend" height="<?php echo $canSeeMoney ? 110 : 90; ?>"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <?php if (!hms_inpatient_enabled()) { ?>
        <div class="hms-card p-4 h-100">
            <h2 class="h6 mb-3">Today's clinic flow</h2>
            <div class="d-flex justify-content-between align-items-end mb-1">
                <div>
                    <div style="font-size:28px;font-weight:750;line-height:1;"><?php echo hms_e($today['visits']); ?></div>
                    <div class="text-muted small">visits today</div>
                </div>
                <div class="text-end">
                    <div class="fw-semibold"><?php echo hms_e($flowDone); ?>%</div>
                    <div class="text-muted small">seen and finished</div>
                </div>
            </div>
            <div class="occ-bar mt-3"><span style="width:<?php echo (int) $flowDone; ?>%;"></span></div>
            <div class="row g-2 mt-3">
                <?php foreach (array(
                    array($flow['awaiting_payment'], 'Awaiting payment'),
                    array($flow['waiting'], 'Waiting for doctor'),
                    array($flow['with_doctor'], 'With the doctor'),
                    array($flow['at_lab'], 'At the laboratory'),
                ) as $f) { ?>
                <div class="col-6">
                    <div class="occ-mini">
                        <div class="occ-mini-num"><?php echo hms_e($f[0]); ?></div>
                        <div class="occ-mini-lbl"><?php echo hms_e($f[1]); ?></div>
                    </div>
                </div>
                <?php } ?>
            </div>
            <a class="btn btn-outline-secondary w-100 mt-3" href="manage-patient.php">
                <i class="bi bi-people me-1"></i>Open Patients
            </a>
        </div>
        <?php } else { ?>
        <div class="hms-card p-4 h-100">
            <h2 class="h6 mb-3">Inpatient</h2>
            <div class="d-flex justify-content-between align-items-end mb-1">
                <div>
                    <div style="font-size:28px;font-weight:750;line-height:1;"><?php echo hms_e($beds['inpatients']); ?></div>
                    <div class="text-muted small">patients on the wards</div>
                </div>
                <div class="text-end">
                    <div class="fw-semibold"><?php echo hms_e($occupancy); ?>%</div>
                    <div class="text-muted small">occupancy</div>
                </div>
            </div>
            <div class="occ-bar mt-3"><span style="width:<?php echo (int) $occupancy; ?>%;"></span></div>
            <div class="d-flex justify-content-between mt-2 small text-muted">
                <span><?php echo hms_e($beds['occupied']); ?> occupied</span>
                <span><?php echo hms_e($beds['available']); ?> free of <?php echo hms_e($beds['total']); ?></span>
            </div>
            <div class="row g-2 mt-3">
                <div class="col-6">
                    <div class="occ-mini">
                        <div class="occ-mini-num"><?php echo hms_e($beds['admitted_today']); ?></div>
                        <div class="occ-mini-lbl">Admitted today</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="occ-mini">
                        <div class="occ-mini-num"><?php echo hms_e($beds['discharged_today']); ?></div>
                        <div class="occ-mini-lbl">Discharged today</div>
                    </div>
                </div>
            </div>
            <a class="btn btn-outline-secondary w-100 mt-3" href="inpatient-dashboard.php">
                <i class="bi bi-hospital me-1"></i>Open Inpatient
            </a>
        </div>
        <?php } ?>
    </div>
</div>

<!-- ============ LATEST VISITS + ACTIVITY ============ -->
<div class="row g-3">
    <div class="col-xl-8">
        <div class="hms-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">Latest visits</h2>
                <a class="btn btn-sm btn-outline-primary" href="manage-patient.php">All patients</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Visit</th><th>Patient</th><th>Department</th><th>Doctor</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($latestVisits as $v) { ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?php echo hms_e($v['visit_number']); ?></div>
                                <div class="small text-muted"><?php echo hms_e(date('d M, H:i', strtotime($v['visit_date']))); ?></div>
                            </td>
                            <td>
                                <div><?php echo hms_e(trim($v['first_name'] . ' ' . $v['middle_name'] . ' ' . $v['last_name'])); ?></div>
                                <div class="small text-muted"><?php echo hms_e($v['patient_number']); ?></div>
                            </td>
                            <td class="small"><?php echo hms_e($v['department_name'] ?: '—'); ?></td>
                            <td class="small"><?php echo hms_e($v['doctorName'] ?: 'Unassigned'); ?></td>
                            <td><?php echo hms_status_badge($v['status']); ?></td>
                        </tr>
                    <?php } ?>
                    <?php if (!$latestVisits) { ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No visits recorded yet.</td></tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="hms-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 mb-0">Recent activity</h2>
                <?php if (hms_staff_can($con, $role, 'admin.audit_logs') || $isFullAdmin) { ?>
                    <a class="btn btn-sm btn-outline-secondary" href="audit-logs.php">All</a>
                <?php } ?>
            </div>
            <?php if ($recentActivities) { ?>
                <?php foreach ($recentActivities as $a) { ?>
                    <div class="py-2 border-bottom">
                        <div class="fw-semibold small"><?php echo hms_e(ucwords(str_replace('_', ' ', $a['action']))); ?></div>
                        <div class="small text-muted"><?php echo hms_e($a['details']); ?></div>
                        <div class="small text-muted fst-italic">
                            <?php echo hms_e($a['actor_type']); ?> &middot; <?php echo hms_e(hms_time_ago($a['created_at'])); ?>
                        </div>
                    </div>
                <?php } ?>
            <?php } else { ?>
                <div class="text-muted small">Nothing recorded yet.</div>
            <?php } ?>
        </div>
    </div>
</div>

<?php
$datasets = '{ label: "Visits", data: ' . json_encode($trendVisits) . ', backgroundColor: "#0f8a7e", borderRadius: 6, order: 2 }';
if ($canSeeMoney) {
    $datasets .= ', { label: "Collected", data: ' . json_encode($trendMoney) . ', type: "line", borderColor: "#f0932b",'
               . ' backgroundColor: "rgba(240,147,43,.15)", borderWidth: 2, tension: .35, fill: true, yAxisID: "y1", order: 1 }';
}
$scales = 'y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: "#eef2f7" } }';
if ($canSeeMoney) {
    $scales .= ', y1: { beginAtZero: true, position: "right", grid: { display: false } }';
}
$chartScript = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById("dashTrend"), {
    type: "bar",
    data: {
        labels: ' . json_encode($trendLabels) . ',
        datasets: [' . $datasets . ']
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        interaction: { mode: "index", intersect: false },
        plugins: { legend: { display: ' . ($canSeeMoney ? 'true' : 'false') . ', position: "bottom" } },
        scales: { ' . $scales . ', x: { grid: { display: false } } }
    }
});
</script>';
hms_layout_footer($chartScript);
?>
