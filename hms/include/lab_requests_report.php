<?php
/**
 * Shared renderer: "All Tests & Results" - the laboratory report.
 *
 * The laboratory technician, the administrator and the manager all read the
 * same report, so the report lives here once and each role gets a thin wrapper
 * in its own folder. That matters for more than tidiness: the sidebar links
 * hms_nav_items() builds for the admin area are folder-relative, so rendering
 * an administrator's menu from inside laboratory-technician/ would point every
 * one of those links at a file that isn't there. The wrapper does the session,
 * the access check, and sets $hmsReportRole to the folder it lives in.
 *
 * Everything the page links to - report-requests.php itself, reports.php, the
 * letterhead at ../assets/ - is named identically in every wrapper folder, so
 * no path in the body below needs to know which role is reading it.
 */

if (!isset($hmsReportRole)) {
    /* Reached directly rather than through a wrapper: refuse rather than
       guess a role and hand someone the wrong menu. */
    http_response_code(404);
    exit;
}

/*
 * "All tests taken, all results" - every diagnostic order this section
 * handles (Laboratory, Imaging, Functional, Interventional), whatever its
 * current stage, with the result value/remarks right alongside it. Uses the
 * same "stage" wording as the worklist (Collect/Process/Result/Release) so
 * it reads consistently with requests.php, plus the raw status for anyone
 * who wants the exact underlying value.
 *
 * Searching for one patient turns the same page into that patient's own lab
 * report: a patient header is printed at the top and the repeated MRN/name
 * columns drop away, so what comes out of the printer is a result sheet for
 * the patient rather than a slice of a hospital-wide list.
 */

$fromDate = hms_get('fromdate', '');
$toDate = hms_get('todate', '');
if ($fromDate !== '' && $toDate !== '' && $fromDate > $toDate) {
    $tmp = $fromDate; $fromDate = $toDate; $toDate = $tmp;
}

$search = hms_get('q', '');
$stage = hms_get('stage', '');
if (!in_array($stage, array('', 'resulted', 'released', 'pending'), true)) {
    $stage = '';
}

$where = '';
$types = '';
$params = array();

if ($fromDate !== '' && $toDate !== '') {
    $where .= ' AND DATE(lr.requested_at) BETWEEN ? AND ?';
    $types .= 'ss';
    $params[] = $fromDate;
    $params[] = $toDate;
}

/* One box searches MRN, patient name, visit number and the request number. */
if ($search !== '') {
    $where .= ' AND (p.patient_number LIKE ?
                     OR CONCAT_WS(" ", p.first_name, p.middle_name, p.last_name) LIKE ?
                     OR p.phone LIKE ?
                     OR v.visit_number LIKE ?
                     OR CONCAT("LAB-", LPAD(lr.id, 6, "0")) LIKE ?)';
    $types .= 'sssss';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($stage === 'resulted') {
    $where .= ' AND lr.status IN ("Result Entered","Approved","Reviewed")';
} elseif ($stage === 'released') {
    $where .= ' AND lr.status IN ("Approved","Reviewed")';
} elseif ($stage === 'pending') {
    $where .= ' AND lr.status NOT IN ("Result Entered","Approved","Reviewed","Cancelled")';
}

$rows = hms_fetch_all(
    $con,
    'SELECT
        lr.id, lr.test_id,
        CONCAT("LAB-", LPAD(lr.id, 6, "0")) AS request_no,
        v.visit_number,
        p.id AS patient_id,
        p.patient_number,
        CONCAT_WS(" ", p.first_name, p.middle_name, p.last_name) AS patient_name,
        p.age, p.gender, p.phone,
        lt.modality,
        lt.name AS raw_test_name,
        lt.normal_range,
        lt.sample_type,
        tv.name AS variant_name,
        lr.status,
        d.doctorName,
        res.result_value,
        res.remarks,
        lr.requested_at,
        lr.sample_collected_at,
        lr.result_entered_at,
        lr.approved_at
     FROM lab_requests lr
     JOIN patients p ON p.id = lr.patient_id
     JOIN lab_tests lt ON lt.id = lr.test_id
     LEFT JOIN lab_test_variants tv ON tv.id = lr.variant_id
     LEFT JOIN doctors d ON d.id = lr.doctor_id
     LEFT JOIN patient_visits v ON v.id = lr.visit_id
     LEFT JOIN lab_results res ON res.id = (
         SELECT r2.id FROM lab_results r2 WHERE r2.lab_request_id = lr.id ORDER BY r2.id DESC LIMIT 1
     )
     WHERE 1=1' . $where . '
     ORDER BY lr.id DESC
     LIMIT 2000',
    $types,
    $params
);

/*
 * If everything found belongs to one patient, this is that patient's report.
 * Decided from the rows themselves rather than from the search text, so
 * searching an MRN, a name or a visit number all behave the same way.
 */
$patientIds = array();
foreach ($rows as $row) {
    $patientIds[(int) $row['patient_id']] = true;
}
$singlePatient = (count($patientIds) === 1) ? $rows[0] : null;

foreach ($rows as &$row) {
    $row['test_name'] = hms_investigation_label($row['raw_test_name'], $row['variant_name']);
    $row['stage'] = hms_investigation_stage_label($row['status']);
    $row['doctorName'] = $row['doctorName'] ?: 'Not assigned';
    $row['result_value'] = ($row['result_value'] !== null && $row['result_value'] !== '') ? $row['result_value'] : '—';
    $row['remarks'] = ($row['remarks'] !== null && $row['remarks'] !== '') ? $row['remarks'] : '';
    $row['normal_range'] = ($row['normal_range'] !== null && $row['normal_range'] !== '') ? $row['normal_range'] : '—';
    /* Kept as a separate display field so the raw requested_at survives for
       the single-patient report, which needs the real timestamp. */
    $row['requested_display'] = date('d M Y H:i', strtotime($row['requested_at']));
}
unset($row);

/* A single-patient sheet does not need the patient repeated on every line. */
$columns = array('request_no' => 'Request');
if (!$singlePatient) {
    $columns['patient_number'] = 'MRN';
    $columns['patient_name'] = 'Patient';
}
$columns['visit_number'] = 'Visit';
$columns['modality'] = 'Modality';
$columns['test_name'] = 'Test / Procedure';
$columns['result_value'] = 'Result';
$columns['normal_range'] = 'Normal Range';
$columns['remarks'] = 'Remarks';
$columns['stage'] = 'Stage';
$columns['status'] = 'Status';
$columns['doctorName'] = 'Doctor';
$columns['requested_display'] = 'Requested';

$totalCount = count($rows);
$resultedCount = 0;
foreach ($rows as $row) {
    if (in_array($row['status'], array('Result Entered', 'Approved', 'Reviewed'), true)) {
        $resultedCount++;
    }
}
$pendingCount = $totalCount - $resultedCount;

$reportTitle = $singlePatient
    ? 'Laboratory Report - ' . trim($singlePatient['patient_name']) . ' (' . $singlePatient['patient_number'] . ')'
    : 'All Tests & Results Report';

if (hms_get('format') === 'excel') {
    $fileName = $singlePatient
        ? 'lab-report-' . preg_replace('/[^A-Za-z0-9._-]+/', '-', $singlePatient['patient_number']) . '.xls'
        : 'lab-tests-results-report.xls';
    hms_report_excel($fileName, $reportTitle, $columns, $rows);
}

/* Every link keeps whatever filters are already applied. */
$queryBase = array();
if ($fromDate !== '') { $queryBase['fromdate'] = $fromDate; }
if ($toDate !== '') { $queryBase['todate'] = $toDate; }
if ($search !== '') { $queryBase['q'] = $search; }
if ($stage !== '') { $queryBase['stage'] = $stage; }
$excelUrl = '?' . http_build_query(array_merge($queryBase, array('format' => 'excel')));
$hasFilter = ($fromDate !== '' || $toDate !== '' || $search !== '' || $stage !== '');

hms_layout_header('All Tests & Results', $hmsReportRole, 'reports');
hms_lab_print_styles();
?>
<style>
    .lab-patient-head { border: 1px solid #d3ebe4; border-radius: 12px; padding: 1rem 1.25rem; background: #f5fcf9; }
    .lab-patient-head dt { color: #52606d; font-size: .78rem; text-transform: uppercase; letter-spacing: .03em; font-weight: 400; }
    .lab-patient-head dd { font-weight: 600; color: #053b3a; margin-bottom: .5rem; }
    @media print { .no-print { display: none !important; } }
</style>

<div class="hms-page-title">
    <div>
        <h1><?php echo $singlePatient ? 'Patient Laboratory Report' : 'All Tests &amp; Results'; ?></h1>
        <p class="text-muted mb-0">
            <?php if ($singlePatient) { ?>
                Every investigation on file for this patient, ready to print.
            <?php } else { ?>
                Every laboratory, imaging, functional and interventional order, with its result alongside it.
                Search a patient to print that patient's own report.
            <?php } ?>
        </p>
    </div>
</div>

<div class="hms-card p-4 mb-4 no-print">
    <form method="get" class="row g-3 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Search patient</label>
            <input type="search" class="form-control" id="q" name="q" value="<?php echo hms_e($search); ?>"
                   placeholder="MRN, patient name, phone, visit or LAB- number">
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label" for="fromdate">From date</label>
            <input type="date" class="form-control" id="fromdate" name="fromdate" value="<?php echo hms_e($fromDate); ?>">
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label" for="todate">To date</label>
            <input type="date" class="form-control" id="todate" name="todate" value="<?php echo hms_e($toDate); ?>">
        </div>
        <div class="col-sm-6 col-md-2">
            <label class="form-label" for="stage">Show</label>
            <select class="form-select" id="stage" name="stage">
                <option value=""<?php echo $stage === '' ? ' selected' : ''; ?>>Everything</option>
                <option value="resulted"<?php echo $stage === 'resulted' ? ' selected' : ''; ?>>With a result</option>
                <option value="released"<?php echo $stage === 'released' ? ' selected' : ''; ?>>Released only</option>
                <option value="pending"<?php echo $stage === 'pending' ? ' selected' : ''; ?>>Still pending</option>
            </select>
        </div>
        <div class="col-sm-6 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-search me-1"></i>Search</button>
            <?php if ($hasFilter) { ?>
                <a class="btn btn-outline-secondary" href="report-requests.php" title="Clear filters">Clear</a>
            <?php } ?>
        </div>
    </form>
    <?php if ($search !== '' && !$singlePatient && $totalCount > 0) { ?>
        <div class="alert alert-info mt-3 mb-0">
            <i class="bi bi-info-circle me-1"></i>That search matches <?php echo count($patientIds); ?> patients.
            Narrow it to one patient (an MRN is exact) to print a single patient's report.
        </div>
    <?php } ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-4"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-clipboard2-pulse"></i></span><div class="value"><?php echo hms_e($totalCount); ?></div><div class="label">Total Tests</div></div></div>
    <div class="col-6 col-lg-4"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-check-circle"></i></span><div class="value"><?php echo hms_e($resultedCount); ?></div><div class="label">With a Result</div></div></div>
    <div class="col-6 col-lg-4"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-hourglass-split"></i></span><div class="value"><?php echo hms_e($pendingCount); ?></div><div class="label">Still Pending</div></div></div>
</div>

<div class="hms-report-header">
    <div class="hms-report-brand">
        <div class="d-flex align-items-center gap-3">
            <img class="hms-report-logo" src="../assets/images/baynax-logo.png" alt="<?php echo hms_e(HMS_BRAND_NAME); ?> logo">
            <div>
                <h2 class="h4 mb-1"><?php echo hms_e(strtoupper(HMS_BRAND_NAME)); ?></h2>
                <div class="text-muted"><?php echo hms_e(HMS_BRAND_SLOGAN); ?></div>
                <div class="small fw-semibold text-primary mt-1"><?php echo hms_e($singlePatient ? 'Patient Laboratory Report' : 'All Tests & Results Report'); ?></div>
            </div>
        </div>
        <div class="text-end">
            <div class="fw-semibold">Official <?php echo hms_e(hms_facility_word(true)); ?> Report</div>
            <div class="text-muted small">Generated <?php echo hms_e(date('d M Y H:i')); ?></div>
        </div>
    </div>
</div>

<?php if ($singlePatient) { ?>
    <div class="lab-patient-head mb-4">
        <dl class="row mb-0">
            <div class="col-md-3"><dt>Patient</dt><dd><?php echo hms_e(trim($singlePatient['patient_name'])); ?></dd></div>
            <div class="col-md-2"><dt>MRN</dt><dd><?php echo hms_e($singlePatient['patient_number']); ?></dd></div>
            <div class="col-md-2"><dt>Age / Gender</dt><dd><?php echo hms_e($singlePatient['age']); ?> / <?php echo hms_e($singlePatient['gender']); ?></dd></div>
            <div class="col-md-2"><dt>Phone</dt><dd><?php echo hms_e($singlePatient['phone'] ?: '—'); ?></dd></div>
            <div class="col-md-3"><dt>Tests on this report</dt><dd><?php echo hms_e($totalCount); ?> (<?php echo hms_e($resultedCount); ?> with a result)</dd></div>
        </dl>
    </div>
<?php } ?>

<?php if ($singlePatient) { ?>
    <?php
    /*
     * The patient's own report reads like the hospital's paper forms: one
     * lettered sheet per test, the reported parameters against their
     * reference range, a comment box and a sign-off line - rather than one
     * flat row per test. A test still awaiting a result gets a short
     * "pending" line instead of a blank sheet.
     */
    foreach ($rows as $row) {
        if (!in_array($row['status'], array('Result Entered', 'Approved', 'Reviewed'), true)) {
            ?>
            <div class="hms-card p-4 mb-3 d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-semibold"><?php echo hms_e($row['test_name']); ?></div>
                    <div class="text-muted small"><?php echo hms_e($row['request_no']); ?> &middot; <?php echo hms_e($row['modality']); ?></div>
                </div>
                <span class="badge text-bg-light border">Pending &mdash; <?php echo hms_e($row['stage']); ?></span>
            </div>
            <?php
            continue;
        }
        $tpl = hms_lab_template_for_test($con, (int) $row['test_id']);
        hms_lab_render_print_sheet($con, $row, $tpl);
    }
    if (!$rows) { ?>
        <div class="hms-card p-4 text-center text-muted py-4">No investigation orders found for this patient.</div>
    <?php } ?>
<?php } else { ?>
    <div class="hms-card p-4">
        <?php hms_report_table($columns, $rows, $hasFilter ? 'No investigations match this search.' : 'No investigation orders found.'); ?>
    </div>
<?php } ?>
<div class="report-actions mt-4 pt-3 border-top d-flex justify-content-end gap-2 no-print">
    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
    <a class="btn btn-success" href="<?php echo hms_e($excelUrl); ?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel</a>
    <a class="btn btn-secondary" href="reports.php"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>
<?php hms_layout_footer(); ?>
