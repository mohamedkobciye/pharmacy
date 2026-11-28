<?php
/**
 * Professional HMS report helpers.
 * Keeps report formatting/export logic separate from clinical/financial modules.
 */
if (!function_exists('hms_report_excel')) {
    function hms_report_excel($filename, $title, $columns, $rows) {
        if (ob_get_length()) { @ob_end_clean(); }
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) . '"');
        header('Cache-Control: max-age=0');
        echo "\xEF\xBB\xBF";
        echo '<html><head><meta charset="utf-8"><style>body{font-family:Arial,sans-serif;color:#0b2f2d}h1{font-size:20px;margin:0;color:#053b3a}h2{font-size:17px;margin:4px 0 12px;color:#0f8a7e}p{margin:2px 0 12px;color:#52606d}th{background:#0f8a7e;color:#fff}th,td{border:1px solid #cbd5e1;padding:7px}table{border-collapse:collapse;width:100%}</style></head><body>';
        echo '<h1>' . hms_e(strtoupper(HMS_BRAND_NAME)) . '</h1>';
        echo '<p>' . hms_e(HMS_BRAND_SLOGAN) . '</p>';
        echo '<h2>' . hms_e($title) . '</h2>';
        echo '<p>Generated: ' . hms_e(date('d M Y H:i')) . '</p>';
        echo '<table><thead><tr>';
        foreach ($columns as $column) echo '<th>' . hms_e($column) . '</th>';
        echo '</tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            foreach (array_keys($columns) as $key) echo '<td>' . hms_e($row[$key] ?? '—') . '</td>';
            echo '</tr>';
        }
        echo '</tbody></table></body></html>';
        exit;
    }
}
if (!function_exists('hms_patient_excel')) {
    function hms_patient_excel($filename, $patient, $visits, $consults, $labs, $history) {
        if (ob_get_length()) { @ob_end_clean(); }
        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]+/', '_', $filename) . '"');
        header('Cache-Control: max-age=0');
        echo "\xEF\xBB\xBF";
        $name = trim(($patient['first_name'] ?? '') . ' ' . ($patient['middle_name'] ?? '') . ' ' . ($patient['last_name'] ?? ''));
        echo '<html><head><meta charset="utf-8"><style>body{font-family:Arial,sans-serif;color:#0b2f2d}h1{font-size:20px;color:#053b3a;margin:0}h2{font-size:16px;color:#0f8a7e;margin:18px 0 8px}th{background:#0f8a7e;color:#fff}th,td{border:1px solid #cbd5e1;padding:6px}table{border-collapse:collapse;width:100%}.label{font-weight:bold;background:#ecf8f4;width:180px}</style></head><body>';
        echo '<h1>' . hms_e(strtoupper(HMS_BRAND_NAME)) . '</h1><div>' . hms_e(HMS_BRAND_SLOGAN) . '</div><h2>Patient Medical Record</h2>';
        echo '<table><tr><td class="label">Patient</td><td>' . hms_e($name) . '</td><td class="label">MRN</td><td>' . hms_e($patient['patient_number'] ?? '') . '</td></tr>';
        echo '<tr><td class="label">Gender</td><td>' . hms_e($patient['gender'] ?? '') . '</td><td class="label">Phone</td><td>' . hms_e($patient['phone'] ?? '') . '</td></tr>';
        echo '<tr><td class="label">DOB</td><td>' . hms_e($patient['dob'] ?? '') . '</td><td class="label">Blood Group</td><td>' . hms_e($patient['blood_group'] ?? '') . '</td></tr></table>';
        $sections = array(
            array('Visits', array('visit_number'=>'Visit','visit_date'=>'Date','visit_type'=>'Type','doctorName'=>'Doctor','status'=>'Status'), $visits),
            array('Doctor Consultations', array('created_at'=>'Created','doctorName'=>'Doctor','chief_complaint'=>'Chief Complaint','diagnosis'=>'Diagnosis','treatment'=>'Treatment','notes'=>'Notes'), $consults),
            array('Laboratory History', array('test_name'=>'Test','requested_at'=>'Requested','status'=>'Status','result_value'=>'Result'), $labs),
            array('Medical History / Vitals', array('CreationDate'=>'Date','BloodPressure'=>'Blood Pressure','BloodSugar'=>'Blood Sugar','Weight'=>'Weight','Temperature'=>'Temperature','MedicalPres'=>'Medical Notes'), $history),
        );
        foreach ($sections as $section) {
            echo '<h2>' . hms_e($section[0]) . '</h2><table><thead><tr>';
            foreach ($section[1] as $label) echo '<th>' . hms_e($label) . '</th>';
            echo '</tr></thead><tbody>';
            if (!$section[2]) echo '<tr><td colspan="' . count($section[1]) . '">No records.</td></tr>';
            foreach ($section[2] as $row) {
                echo '<tr>'; foreach (array_keys($section[1]) as $key) echo '<td>' . hms_e($row[$key] ?? '—') . '</td>'; echo '</tr>';
            }
            echo '</tbody></table>';
        }
        echo '</body></html>'; exit;
    }
}
if (!function_exists('hms_report_page')) {
    function hms_report_page($title, $description, $role, $active, $excelUrl = '') {
        hms_layout_header($title, $role, $active);
        echo '<div class="hms-page-title"><div><h1>' . hms_e($title) . '</h1><p class="text-muted mb-0">' . hms_e($description) . '</p></div></div>';
        echo '<div class="hms-report-header">';
        echo '<div class="hms-report-brand">';
        echo '<div class="d-flex align-items-center gap-3"><img class="hms-report-logo" src="../assets/images/baynax-logo.png" alt="' . hms_e(HMS_BRAND_NAME) . ' logo"><div><h2>' . hms_e(strtoupper(HMS_BRAND_NAME)) . '</h2><div class="text-muted">' . hms_e(HMS_BRAND_SLOGAN) . '</div><div class="small fw-semibold text-primary mt-1">' . hms_e($title) . '</div></div></div>';
        echo '<div class="text-end"><div class="fw-semibold">Official ' . hms_e(hms_facility_word(true)) . ' Report</div><div class="text-muted small">Generated ' . hms_e(date('d M Y H:i')) . '</div></div>';
        echo '</div></div>';
        echo '<div class="hms-card p-4">';
    }
    function hms_report_end($excelUrl = '') {
        echo '<div class="report-actions mt-4 pt-3 border-top d-flex justify-content-end gap-2 no-print">';
        echo '<button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>';
        if ($excelUrl !== '') echo '<a class="btn btn-success" href="' . hms_e($excelUrl) . '"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel</a>';
        echo '<button type="button" class="btn btn-secondary" onclick="history.back()"><i class="bi bi-arrow-left me-1"></i>Back</button>';
        echo '</div></div>';
        hms_layout_footer();
    }
    function hms_report_table($columns, $rows, $emptyText = 'No records found.') {
        echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr>';
        foreach ($columns as $label) echo '<th>' . hms_e($label) . '</th>';
        echo '</tr></thead><tbody>';
        if (!$rows) echo '<tr><td colspan="' . count($columns) . '" class="text-center text-muted py-4">' . hms_e($emptyText) . '</td></tr>';
        foreach ($rows as $row) { echo '<tr>'; foreach (array_keys($columns) as $key) echo '<td>' . hms_e($row[$key] ?? '—') . '</td>'; echo '</tr>'; }
        echo '</tbody></table></div>';
    }
}
?>
