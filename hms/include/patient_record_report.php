<?php
/**
 * Shared renderer: one patient's complete record, on one printable sheet.
 *
 * The other reports are lists - every consultation, every prescription, every
 * investigation across the hospital. This one answers the other question:
 * everything known about ONE patient, gathered from the visit, the outpatient
 * form, the consultation, the investigations and the prescription, in date
 * order, ready to print and put in the file or hand to the patient.
 *
 * Search by MRN, name, phone or visit number. A single match opens the record
 * straight away; several matches offer a short list to choose from.
 *
 * The doctor, the administrator and the manager all read the same record, so
 * it lives here once and each role gets a thin wrapper in its own folder - the
 * admin sidebar's links are folder-relative and would break if an
 * administrator's menu were drawn from inside doctor/. The wrapper does the
 * session, the access check, and sets $hmsReportRole to its own folder.
 */

if (!isset($hmsReportRole)) {
    http_response_code(404);
    exit;
}

$query     = trim((string) hms_get('q'));
$patientId = hms_int(hms_get('patient_id'));

$patient = null;
$matches = array();

if ($patientId > 0) {
    $patient = hms_fetch_one($con, 'SELECT * FROM patients WHERE id = ? LIMIT 1', 'i', array($patientId));
} elseif ($query !== '') {
    $like = '%' . $query . '%';
    $matches = hms_fetch_all(
        $con,
        'SELECT DISTINCT p.*
           FROM patients p
           LEFT JOIN patient_visits v ON v.patient_id = p.id
          WHERE p.patient_number LIKE ?
             OR p.phone LIKE ?
             OR CONCAT_WS(" ", p.first_name, p.middle_name, p.last_name) LIKE ?
             OR v.visit_number LIKE ?
          ORDER BY p.first_name, p.last_name
          LIMIT 25',
        'ssss',
        array($like, $like, $like, $like)
    );
    if (count($matches) === 1) {
        $patient   = $matches[0];
        $patientId = (int) $patient['id'];
        $matches   = array();
    }
}

/* ---- Everything about this patient, fetched once and grouped in PHP
        rather than one query per visit. ---- */
$visits = $forms = $consults = $labs = $scripts = $items = $admissions = array();

if ($patient) {
    $pid = (int) $patient['id'];

    $visits = hms_fetch_all(
        $con,
        'SELECT v.*, d.name AS department_name, doc.doctorName,
                rd.name AS referred_department_name
           FROM patient_visits v
           LEFT JOIN departments d   ON d.id  = v.department_id
           LEFT JOIN departments rd  ON rd.id = v.referred_department_id
           LEFT JOIN doctors doc     ON doc.id = v.doctor_id
          WHERE v.patient_id = ?
          ORDER BY v.visit_date DESC, v.id DESC',
        'i',
        array($pid)
    );

    foreach (hms_fetch_all($con, 'SELECT * FROM outpatient_forms WHERE patient_id = ?', 'i', array($pid)) as $r) {
        $forms[(int) $r['visit_id']] = $r;
    }
    foreach (hms_fetch_all($con, 'SELECT c.*, d.doctorName FROM consultations c LEFT JOIN doctors d ON d.id = c.doctor_id WHERE c.patient_id = ? ORDER BY c.id', 'i', array($pid)) as $r) {
        $consults[(int) $r['visit_id']][] = $r;
    }
    foreach (hms_fetch_all(
        $con,
        'SELECT r.*, t.name AS test_name, t.modality, t.normal_range, t.sample_type,
                res.result_value, res.remarks, res.approved_at AS result_approved_at
           FROM lab_requests r
           JOIN lab_tests t ON t.id = r.test_id
           LEFT JOIN lab_results res ON res.lab_request_id = r.id
          WHERE r.patient_id = ?
          ORDER BY r.requested_at, r.id',
        'i',
        array($pid)
    ) as $r) {
        $labs[(int) $r['visit_id']][] = $r;
    }
    foreach (hms_fetch_all($con, 'SELECT * FROM prescriptions WHERE patient_id = ? ORDER BY id', 'i', array($pid)) as $r) {
        $scripts[(int) $r['visit_id']][] = $r;
        foreach (hms_fetch_all($con, 'SELECT * FROM prescription_items WHERE prescription_id = ? ORDER BY id', 'i', array((int) $r['id'])) as $it) {
            $items[(int) $r['id']][] = $it;
        }
    }
    foreach (hms_fetch_all($con, 'SELECT * FROM admission_requests WHERE patient_id = ? ORDER BY id', 'i', array($pid)) as $r) {
        $admissions[(int) $r['visit_id']][] = $r;
    }
}

function hms_pr_val($v, $fallback = '—')
{
    $v = trim((string) $v);
    return $v === '' ? $fallback : $v;
}

function hms_pr_date($v, $format = 'd M Y')
{
    $t = $v ? strtotime((string) $v) : 0;
    return $t ? date($format, $t) : '—';
}

$patientName = $patient
    ? trim($patient['first_name'] . ' ' . $patient['middle_name'] . ' ' . $patient['last_name'])
    : '';

hms_layout_header('Patient Record', $hmsReportRole, 'reports');
?>
<style>
    .pr-sheet { background:#fff; }
    .pr-head { border-bottom:2px solid #0f8a7e; padding-bottom:12px; margin-bottom:16px; }
    .pr-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:4px 26px; }
    .pr-row { display:flex; gap:8px; font-size:13px; padding:2px 0; }
    .pr-row .k { color:#52606d; min-width:118px; }
    .pr-row .v { font-weight:600; }
    .pr-visit { border:1px solid #d3ebe4; border-radius:10px; margin-bottom:16px; overflow:hidden; }
    .pr-visit > header { background:#ecf8f4; padding:10px 14px; border-bottom:1px solid #d3ebe4; }
    .pr-visit .body { padding:14px; }
    .pr-block { margin-bottom:14px; }
    .pr-block h4 { font-size:11px; letter-spacing:1px; text-transform:uppercase; color:#0f8a7e; margin:0 0 6px; }
    .pr-vitals span { display:inline-block; border:1px solid #d3ebe4; border-radius:6px; padding:3px 9px; margin:0 6px 6px 0; font-size:12px; }
    @media print {
        .no-print, .hms-sidebar, .hms-topbar, .offcanvas { display:none !important; }
        .hms-content { padding:0 !important; }
        .pr-visit { page-break-inside:avoid; }
        .pr-sheet { box-shadow:none; }
        a[href]:after { content:""; }
    }
</style>

<div class="hms-page-title no-print">
    <div>
        <h1>Patient Record</h1>
        <p class="text-muted mb-0">Everything on file for one patient, ready to print.</p>
    </div>
    <a class="btn btn-outline-secondary" href="reports.php"><i class="bi bi-arrow-left me-1"></i>All Reports</a>
</div>

<div class="hms-card p-3 mb-3 no-print">
    <form method="get" class="row g-2 align-items-center">
        <div class="col-md-7">
            <input type="search" name="q" class="form-control" autofocus
                   value="<?php echo hms_e($query); ?>"
                   placeholder="Search by MRN, patient name, phone or visit number...">
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Find</button></div>
        <?php if ($patient) { ?>
            <div class="col-md-3 text-md-end">
                <button type="button" class="btn btn-outline-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print Record</button>
            </div>
        <?php } ?>
    </form>
</div>

<?php if (!$patient && $matches) { ?>
    <div class="hms-card p-4 no-print">
        <h2 class="h5 mb-3"><?php echo count($matches); ?> patients match "<?php echo hms_e($query); ?>"</h2>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>MRN</th><th>Patient</th><th>Age / Gender</th><th>Phone</th><th class="text-end"></th></tr></thead>
                <tbody>
                <?php foreach ($matches as $m) { ?>
                    <tr>
                        <td><?php echo hms_e($m['patient_number']); ?></td>
                        <td><?php echo hms_e(trim($m['first_name'] . ' ' . $m['middle_name'] . ' ' . $m['last_name'])); ?></td>
                        <td><?php echo hms_e(hms_pr_val($m['age'])); ?> / <?php echo hms_e(hms_pr_val($m['gender'])); ?></td>
                        <td><?php echo hms_e(hms_pr_val($m['phone'])); ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-primary" href="report-patient-record.php?patient_id=<?php echo (int) $m['id']; ?>">Open record</a>
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
<?php } elseif (!$patient) { ?>
    <div class="hms-card p-5 text-center text-muted no-print">
        <?php if ($query !== '') { ?>
            <p class="mb-0">No patient matches "<?php echo hms_e($query); ?>".</p>
        <?php } else { ?>
            <i class="bi bi-search fs-1 d-block mb-2 text-primary"></i>
            <p class="mb-0">Search for a patient above to see their complete record.</p>
        <?php } ?>
    </div>
<?php } else { ?>

<div class="hms-card p-4 pr-sheet">

    <div class="pr-head d-flex justify-content-between align-items-start flex-wrap gap-3">
        <div>
            <h2 class="h4 mb-1"><?php echo hms_e(strtoupper(HMS_BRAND_NAME)); ?></h2>
            <div class="text-muted small">Patient Medical Record</div>
        </div>
        <div class="text-end small text-muted">
            <div>Printed <?php echo hms_e(date('d M Y H:i')); ?></div>
            <div><?php echo hms_e(count($visits)); ?> visit(s) on file</div>
        </div>
    </div>

    <div class="pr-grid mb-4">
        <div>
            <div class="pr-row"><span class="k">Name</span><span class="v"><?php echo hms_e($patientName); ?></span></div>
            <div class="pr-row"><span class="k">Patient ID</span><span class="v"><?php echo hms_e($patient['patient_number']); ?></span></div>
            <div class="pr-row"><span class="k">Age / Gender</span><span class="v"><?php echo hms_e(hms_pr_val($patient['age'])); ?> / <?php echo hms_e(hms_pr_val($patient['gender'])); ?></span></div>
            <div class="pr-row"><span class="k">Date of Birth</span><span class="v"><?php echo hms_e(hms_pr_date($patient['dob'])); ?></span></div>
            <div class="pr-row"><span class="k">Blood Group</span><span class="v"><?php echo hms_e(hms_pr_val($patient['blood_group'])); ?></span></div>
        </div>
        <div>
            <div class="pr-row"><span class="k">Phone</span><span class="v"><?php echo hms_e(hms_pr_val($patient['phone'])); ?></span></div>
            <div class="pr-row"><span class="k">Address</span><span class="v"><?php echo hms_e(hms_pr_val($patient['address'])); ?></span></div>
            <div class="pr-row"><span class="k">Next of Kin</span><span class="v"><?php echo hms_e(hms_pr_val($patient['emergency_contact_name'])); ?><?php echo trim((string) $patient['emergency_contact_phone']) !== '' ? ' (' . hms_e($patient['emergency_contact_phone']) . ')' : ''; ?></span></div>
            <div class="pr-row"><span class="k">Allergies</span><span class="v text-danger"><?php echo hms_e(hms_pr_val($patient['allergies'], 'None recorded')); ?></span></div>
            <div class="pr-row"><span class="k">Registered</span><span class="v"><?php echo hms_e(hms_pr_date($patient['created_at'])); ?></span></div>
        </div>
    </div>

    <?php if (trim((string) $patient['medical_history']) !== '') { ?>
        <div class="pr-block">
            <h4>Past Medical History</h4>
            <div class="small"><?php echo nl2br(hms_e($patient['medical_history'])); ?></div>
        </div>
    <?php } ?>

    <h3 class="h6 text-uppercase text-primary mt-4 mb-3" style="letter-spacing:1px;">Visit History</h3>

    <?php if (!$visits) { ?>
        <p class="text-muted">This patient has no recorded visits yet.</p>
    <?php }

    foreach ($visits as $v) {
        $vid  = (int) $v['id'];
        $form = isset($forms[$vid]) ? $forms[$vid] : null;
    ?>
    <section class="pr-visit">
        <header class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <strong><?php echo hms_e($v['visit_number']); ?></strong>
                <span class="text-muted small ms-2"><?php echo hms_e(hms_pr_date($v['visit_date'], 'd M Y H:i')); ?></span>
            </div>
            <div class="small text-muted">
                <?php echo hms_e(hms_pr_val($v['visit_type'])); ?>
                &middot; <?php echo hms_e(hms_pr_val($v['department_name'])); ?>
                &middot; <?php echo hms_e(hms_pr_val($v['doctorName'], 'No doctor assigned')); ?>
                &middot; <?php echo hms_e(hms_pr_val($v['status'])); ?>
            </div>
        </header>
        <div class="body">

            <?php if ($form) { ?>
                <div class="pr-block pr-vitals">
                    <h4>Vitals</h4>
                    <?php
                    $vitals = array(
                        'Temp'   => $form['vital_temp'],
                        'BP'     => $form['vital_bp'],
                        'Pulse'  => $form['vital_pulse'],
                        'RR'     => $form['vital_rr'],
                        'SpO2'   => $form['vital_spo2'],
                        'Weight' => $form['vital_weight'],
                        'Pain'   => $form['vital_pain_score']
                    );
                    $any = false;
                    foreach ($vitals as $label => $value) {
                        if (trim((string) $value) === '') { continue; }
                        $any = true; ?>
                        <span><strong><?php echo hms_e($label); ?>:</strong> <?php echo hms_e($value); ?></span>
                    <?php }
                    if (!$any) { ?><span class="text-muted">Not recorded</span><?php } ?>
                    <?php if (trim((string) $form['vitals_recorded_at']) !== '') { ?>
                        <div class="small text-muted mt-1">Recorded <?php echo hms_e(hms_pr_date($form['vitals_recorded_at'], 'd M Y H:i')); ?><?php echo trim((string) $form['vitals_recorded_role']) !== '' ? ' at ' . hms_e($form['vitals_recorded_role']) : ''; ?></div>
                    <?php } ?>
                </div>

                <?php if (trim((string) $form['presenting_complaints']) !== '' || trim((string) $form['clinical_findings']) !== '') { ?>
                    <div class="pr-block">
                        <h4>Outpatient Form</h4>
                        <?php if (trim((string) $form['presenting_complaints']) !== '') { ?>
                            <div class="small"><strong>Presenting complaints:</strong> <?php echo nl2br(hms_e($form['presenting_complaints'])); ?></div>
                        <?php } ?>
                        <?php if (trim((string) $form['clinical_findings']) !== '') { ?>
                            <div class="small"><strong>Clinical findings:</strong> <?php echo nl2br(hms_e($form['clinical_findings'])); ?></div>
                        <?php } ?>
                    </div>
                <?php } ?>
            <?php } ?>

            <?php if (!empty($consults[$vid])) { foreach ($consults[$vid] as $c) { ?>
                <div class="pr-block">
                    <h4>Consultation<?php echo trim((string) $c['doctorName']) !== '' ? ' &mdash; ' . hms_e($c['doctorName']) : ''; ?></h4>
                    <?php if (trim((string) $c['chief_complaint']) !== '') { ?><div class="small"><strong>Complaint:</strong> <?php echo nl2br(hms_e($c['chief_complaint'])); ?></div><?php } ?>
                    <?php if (trim((string) $c['history']) !== '') { ?><div class="small"><strong>History:</strong> <?php echo nl2br(hms_e($c['history'])); ?></div><?php } ?>
                    <div class="small"><strong>Diagnosis:</strong> <?php echo nl2br(hms_e(hms_pr_val($c['diagnosis']))); ?></div>
                    <div class="small"><strong>Treatment:</strong> <?php echo nl2br(hms_e(hms_pr_val($c['treatment']))); ?></div>
                    <?php if (trim((string) $c['notes']) !== '') { ?><div class="small"><strong>Notes:</strong> <?php echo nl2br(hms_e($c['notes'])); ?></div><?php } ?>
                    <?php if (trim((string) $c['follow_up_date']) !== '') { ?><div class="small"><strong>Follow-up:</strong> <?php echo hms_e(hms_pr_date($c['follow_up_date'])); ?></div><?php } ?>
                </div>
            <?php } } ?>

            <?php if (!empty($labs[$vid])) { ?>
                <div class="pr-block">
                    <h4>Investigations</h4>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Test</th><th>Type</th><th>Status</th><th>Result</th><th>Normal Range</th></tr></thead>
                            <tbody>
                            <?php foreach ($labs[$vid] as $l) { ?>
                                <tr>
                                    <td><?php echo hms_e($l['test_name']); ?></td>
                                    <td class="small text-muted"><?php echo hms_e($l['modality']); ?></td>
                                    <td class="small"><?php echo hms_e($l['status']); ?></td>
                                    <td class="small">
                                        <?php echo trim((string) $l['result_value']) !== ''
                                            ? nl2br(hms_e($l['result_value']))
                                            : '<span class="text-muted">Pending</span>'; ?>
                                        <?php if (trim((string) $l['remarks']) !== '') { ?>
                                            <div class="text-muted fst-italic"><?php echo hms_e($l['remarks']); ?></div>
                                        <?php } ?>
                                    </td>
                                    <td class="small text-muted"><?php echo hms_e(hms_pr_val($l['normal_range'])); ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php } ?>

            <?php if (!empty($scripts[$vid])) { foreach ($scripts[$vid] as $rx) { $rxId = (int) $rx['id']; ?>
                <div class="pr-block">
                    <h4>Prescription <span class="text-muted text-lowercase">(<?php echo hms_e($rx['status']); ?>)</span></h4>
                    <?php if (!empty($items[$rxId])) { ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Medicine</th><th>Dose</th><th>Route</th><th>Frequency</th><th>Duration</th><th>Qty</th></tr></thead>
                                <tbody>
                                <?php foreach ($items[$rxId] as $it) { ?>
                                    <tr>
                                        <td><?php echo hms_e($it['medicine_name']); ?>
                                            <?php if (trim((string) $it['instruction']) !== '') { ?>
                                                <div class="small text-muted"><?php echo hms_e($it['instruction']); ?></div>
                                            <?php } ?>
                                        </td>
                                        <td class="small"><?php echo hms_e(hms_pr_val($it['dose'])); ?></td>
                                        <td class="small"><?php echo hms_e(hms_pr_val($it['route'])); ?></td>
                                        <td class="small"><?php echo hms_e(hms_pr_val($it['frequency'])); ?></td>
                                        <td class="small"><?php echo hms_e(hms_pr_val($it['duration'])); ?></td>
                                        <td class="small"><?php echo hms_e(hms_pr_val($it['quantity'])); ?></td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    <?php } else { ?>
                        <div class="small text-muted">No items recorded.</div>
                    <?php } ?>
                </div>
            <?php } } ?>

            <?php if (!empty($admissions[$vid])) { foreach ($admissions[$vid] as $a) { ?>
                <div class="pr-block">
                    <h4>Admission Request <?php echo hms_e($a['request_no']); ?></h4>
                    <div class="small"><strong>Status:</strong> <?php echo hms_e($a['status']); ?> &middot; <strong>Priority:</strong> <?php echo hms_e($a['priority']); ?></div>
                    <div class="small"><strong>Diagnosis:</strong> <?php echo hms_e(hms_pr_val($a['diagnosis'])); ?></div>
                    <?php if (trim((string) $a['reason']) !== '') { ?><div class="small"><strong>Reason:</strong> <?php echo nl2br(hms_e($a['reason'])); ?></div><?php } ?>
                </div>
            <?php } } ?>

            <?php if (trim((string) $v['clinical_disposition']) !== '' && $v['clinical_disposition'] !== 'Pending') { ?>
                <div class="pr-block">
                    <h4>Outcome</h4>
                    <div class="small"><?php echo hms_e($v['clinical_disposition']); ?>
                        <?php echo trim((string) $v['referred_department_name']) !== '' ? ' &mdash; referred to ' . hms_e($v['referred_department_name']) : ''; ?>
                    </div>
                    <?php if (trim((string) $v['disposition_notes']) !== '') { ?>
                        <div class="small text-muted"><?php echo nl2br(hms_e($v['disposition_notes'])); ?></div>
                    <?php } ?>
                </div>
            <?php } ?>

        </div>
    </section>
    <?php } ?>

    <?php
    /*
     * Anything recorded against this patient but not tied to a visit - an
     * investigation ordered outside a visit, for instance - would otherwise be
     * silently missing from the record. A medical file that quietly omits a
     * result is worse than one that shows it under an "unlinked" heading.
     */
    $visitIds = array();
    foreach ($visits as $v) { $visitIds[(int) $v['id']] = true; }

    $looseLabs = $looseConsults = $looseScripts = $looseAdmissions = array();
    foreach ($labs as $k => $rows)       { if (!isset($visitIds[$k])) { $looseLabs       = array_merge($looseLabs, $rows); } }
    foreach ($consults as $k => $rows)   { if (!isset($visitIds[$k])) { $looseConsults   = array_merge($looseConsults, $rows); } }
    foreach ($scripts as $k => $rows)    { if (!isset($visitIds[$k])) { $looseScripts    = array_merge($looseScripts, $rows); } }
    foreach ($admissions as $k => $rows) { if (!isset($visitIds[$k])) { $looseAdmissions = array_merge($looseAdmissions, $rows); } }

    if ($looseLabs || $looseConsults || $looseScripts || $looseAdmissions) { ?>
    <section class="pr-visit">
        <header>
            <strong>Not linked to a visit</strong>
            <span class="text-muted small ms-2">Recorded against this patient without a visit reference</span>
        </header>
        <div class="body">
            <?php if ($looseConsults) { foreach ($looseConsults as $c) { ?>
                <div class="pr-block">
                    <h4>Consultation<?php echo trim((string) $c['doctorName']) !== '' ? ' &mdash; ' . hms_e($c['doctorName']) : ''; ?> <span class="text-muted"><?php echo hms_e(hms_pr_date($c['created_at'])); ?></span></h4>
                    <div class="small"><strong>Diagnosis:</strong> <?php echo nl2br(hms_e(hms_pr_val($c['diagnosis']))); ?></div>
                    <div class="small"><strong>Treatment:</strong> <?php echo nl2br(hms_e(hms_pr_val($c['treatment']))); ?></div>
                </div>
            <?php } } ?>

            <?php if ($looseLabs) { ?>
                <div class="pr-block">
                    <h4>Investigations</h4>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Test</th><th>Type</th><th>Requested</th><th>Status</th><th>Result</th><th>Normal Range</th></tr></thead>
                            <tbody>
                            <?php foreach ($looseLabs as $l) { ?>
                                <tr>
                                    <td><?php echo hms_e($l['test_name']); ?></td>
                                    <td class="small text-muted"><?php echo hms_e($l['modality']); ?></td>
                                    <td class="small text-muted"><?php echo hms_e(hms_pr_date($l['requested_at'])); ?></td>
                                    <td class="small"><?php echo hms_e($l['status']); ?></td>
                                    <td class="small">
                                        <?php echo trim((string) $l['result_value']) !== ''
                                            ? nl2br(hms_e($l['result_value']))
                                            : '<span class="text-muted">Pending</span>'; ?>
                                        <?php if (trim((string) $l['remarks']) !== '') { ?>
                                            <div class="text-muted fst-italic"><?php echo hms_e($l['remarks']); ?></div>
                                        <?php } ?>
                                    </td>
                                    <td class="small text-muted"><?php echo hms_e(hms_pr_val($l['normal_range'])); ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php } ?>

            <?php if ($looseScripts) { foreach ($looseScripts as $rx) { $rxId = (int) $rx['id']; ?>
                <div class="pr-block">
                    <h4>Prescription <span class="text-muted text-lowercase">(<?php echo hms_e($rx['status']); ?>)</span> <span class="text-muted"><?php echo hms_e(hms_pr_date($rx['created_at'])); ?></span></h4>
                    <?php if (!empty($items[$rxId])) { ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead><tr><th>Medicine</th><th>Dose</th><th>Frequency</th><th>Duration</th><th>Qty</th></tr></thead>
                                <tbody>
                                <?php foreach ($items[$rxId] as $it) { ?>
                                    <tr>
                                        <td><?php echo hms_e($it['medicine_name']); ?></td>
                                        <td class="small"><?php echo hms_e(hms_pr_val($it['dose'])); ?></td>
                                        <td class="small"><?php echo hms_e(hms_pr_val($it['frequency'])); ?></td>
                                        <td class="small"><?php echo hms_e(hms_pr_val($it['duration'])); ?></td>
                                        <td class="small"><?php echo hms_e(hms_pr_val($it['quantity'])); ?></td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    <?php } ?>
                </div>
            <?php } } ?>

            <?php if ($looseAdmissions) { foreach ($looseAdmissions as $a) { ?>
                <div class="pr-block">
                    <h4>Admission Request <?php echo hms_e($a['request_no']); ?></h4>
                    <div class="small"><strong>Status:</strong> <?php echo hms_e($a['status']); ?> &middot; <strong>Diagnosis:</strong> <?php echo hms_e(hms_pr_val($a['diagnosis'])); ?></div>
                </div>
            <?php } } ?>
        </div>
    </section>
    <?php } ?>

    <div class="d-flex gap-5 mt-4 pt-3" style="border-top:1px solid #cbd5e1;">
        <div class="small text-muted">Doctor: ______________________</div>
        <div class="small text-muted">Signature: ______________________</div>
        <div class="small text-muted">Date: ______________________</div>
    </div>
</div>
<?php } ?>

<?php hms_layout_footer(); ?>
