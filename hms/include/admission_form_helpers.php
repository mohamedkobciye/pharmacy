<?php
/**
 * Inpatient: the Patient Admission Form.
 *
 * A digital version of the hospital's paper PATIENT ADMISSION FORM. It is
 * opened by the doctor the moment the Outpatient Form says "To Admit: Yes",
 * and then filled in by three hands, in the order the paper is:
 *
 *   1. The system   - everything already known about the patient (Patient ID,
 *                     name, age/gender, previously registered, address, next of
 *                     kin, department and consultant from the Outpatient Form).
 *                     Shown read-only; the source record is the truth.
 *   2. The nurse    - Ward/Bed Number and Time/Date of Admission (set when the
 *                     bed is assigned), marital status, admission source,
 *                     referred, and next of kin / address when the patient
 *                     record is missing them.
 *   3. The doctor   - the FOR HOSPITAL USE ONLY block: diagnoses and ICD codes,
 *                     surgery and anaesthesia, outcome, obstetric data and the
 *                     doctor in-charge signature.
 *
 * Date of Discharge and Days Hospitalised are never typed: they come from the
 * admission itself, so the form can not disagree with the bed record.
 *
 * One form per visit. Included from include/config.php.
 */

if (!function_exists('hms_admission_form_options')) {
    /** The tick-box choices printed on the paper form. */
    function hms_admission_form_options()
    {
        return array(
            'previously_registered' => array('Yes', 'No'),
            'marital_status' => array('Unmarried', 'Married', 'Divorced'),
            'admission_from' => array('OT', 'Emergency', 'Routine Admission'),
            'referred' => array('Yes', 'No'),
            'department' => array('Surgical', 'Medical', 'OBGYN'),
            'outcome' => array('Recovered', 'Improved', 'Diagnosis only', 'LAMA', 'Medicolegal', 'Death'),
            'obs_delivery_type' => array('Normal', 'Abnormal', 'Right'),
            'obs_birth_outcome' => array('Live Birth', 'Twin', 'Still Birth'),
            'obs_baby_sex' => array('Male', 'Female')
        );
    }

    /** Fields the nurse completes (top half of the paper). */
    function hms_admission_form_nurse_fields()
    {
        return array('marital_status', 'admission_from', 'referred', 'address', 'next_of_kin', 'next_of_kin_phone');
    }

    /** Fields the doctor completes (FOR HOSPITAL USE ONLY and below). */
    function hms_admission_form_doctor_fields()
    {
        return array(
            'diagnosis_on_admission',
            'provisional_diagnosis', 'provisional_icd',
            'differential_diagnosis', 'differential_icd',
            'surgery', 'surgery_icd', 'anaesthesia_type', 'surgery_date',
            'outcome',
            'obs_delivery_type', 'obs_birth_outcome', 'obs_delivery_date', 'obs_baby_sex'
        );
    }

    /** Columns that hold a real date (empty or malformed stores NULL). */
    function hms_admission_form_date_fields()
    {
        return array('surgery_date', 'obs_delivery_date');
    }
}

if (!function_exists('hms_admission_form_bootstrap')) {
    function hms_admission_form_bootstrap($con)
    {
        if (!hms_table_exists($con, 'inpatient_admission_forms')) {
            @mysqli_query(
                $con,
                'CREATE TABLE IF NOT EXISTS inpatient_admission_forms (
                    id INT NOT NULL AUTO_INCREMENT,
                    form_no VARCHAR(40) NULL,
                    visit_id INT NOT NULL,
                    patient_id INT NOT NULL,
                    outpatient_form_id INT NULL,
                    admission_request_id INT NULL,
                    admission_id INT NULL,
                    doctor_id INT NULL,
                    previously_registered VARCHAR(5) NOT NULL DEFAULT \'\',
                    department VARCHAR(20) NOT NULL DEFAULT \'\',
                    consultant_doctor VARCHAR(160) NULL,
                    marital_status VARCHAR(20) NOT NULL DEFAULT \'\',
                    admission_from VARCHAR(30) NOT NULL DEFAULT \'\',
                    referred VARCHAR(5) NOT NULL DEFAULT \'\',
                    address TEXT NULL,
                    next_of_kin VARCHAR(160) NULL,
                    next_of_kin_phone VARCHAR(40) NULL,
                    nurse_updated_by INT NULL,
                    nurse_updated_at DATETIME NULL,
                    diagnosis_on_admission TEXT NULL,
                    provisional_diagnosis TEXT NULL,
                    provisional_icd VARCHAR(40) NULL,
                    differential_diagnosis TEXT NULL,
                    differential_icd VARCHAR(40) NULL,
                    surgery TEXT NULL,
                    surgery_icd VARCHAR(40) NULL,
                    anaesthesia_type VARCHAR(80) NULL,
                    surgery_date DATE NULL,
                    outcome VARCHAR(30) NOT NULL DEFAULT \'\',
                    obs_delivery_type VARCHAR(20) NOT NULL DEFAULT \'\',
                    obs_birth_outcome VARCHAR(20) NOT NULL DEFAULT \'\',
                    obs_delivery_date DATE NULL,
                    obs_baby_sex VARCHAR(10) NOT NULL DEFAULT \'\',
                    doctor_signed_by INT NULL,
                    doctor_signed_at DATETIME NULL,
                    created_by INT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_iaf_visit (visit_id),
                    KEY idx_iaf_admission (admission_id),
                    KEY idx_iaf_request (admission_request_id),
                    KEY idx_iaf_patient (patient_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'
            );

            if (hms_table_exists($con, 'hms_schema_migrations')) {
                @mysqli_query(
                    $con,
                    "INSERT IGNORE INTO hms_schema_migrations(version, description)
                     VALUES('20260920_inpatient_admission_form', 'Patient Admission Form: inpatient_admission_forms table')"
                );
            }
        }
    }
}

if (!function_exists('hms_admission_payment_bootstrap')) {
    /**
     * When the admission fee is paid.
     *
     * "Before Admission" is the original rule: reception clears the fee, then
     * the nurse may give a bed. "At Discharge" lets the patient into a bed
     * straight away and leaves the invoice open to be settled when they go
     * home. Requests made before this column existed keep the original rule.
     */
    function hms_admission_payment_bootstrap($con)
    {
        if (hms_table_exists($con, 'admission_requests') && !hms_column_exists($con, 'admission_requests', 'payment_timing')) {
            @mysqli_query($con, "ALTER TABLE admission_requests ADD COLUMN payment_timing VARCHAR(20) NOT NULL DEFAULT 'Before Admission' AFTER invoice_id");
        }
    }
}

/* Bootstrap must never be able to take the hospital offline. */
try {
    hms_admission_form_bootstrap($con);
    hms_admission_payment_bootstrap($con);
} catch (Throwable $e) {
    if (function_exists('error_log')) {
        error_log('[HMS] Admission form bootstrap deferred: ' . $e->getMessage());
    }
}

if (!function_exists('hms_admission_form_by_visit')) {
    function hms_admission_form_by_visit($con, $visitId)
    {
        if (!hms_table_exists($con, 'inpatient_admission_forms')) {
            return null;
        }
        return hms_fetch_one($con, 'SELECT * FROM inpatient_admission_forms WHERE visit_id = ? LIMIT 1', 'i', array((int) $visitId));
    }

    function hms_admission_form_by_id($con, $formId)
    {
        if (!hms_table_exists($con, 'inpatient_admission_forms')) {
            return null;
        }
        return hms_fetch_one($con, 'SELECT * FROM inpatient_admission_forms WHERE id = ? LIMIT 1', 'i', array((int) $formId));
    }

    /**
     * The form for an admission. Admissions made before this form existed
     * have none, so one is created from the admission's visit on first open.
     */
    function hms_admission_form_by_admission($con, $admissionId, $userId = 0)
    {
        $admission = hms_fetch_one($con, 'SELECT id, visit_id, patient_id FROM admissions WHERE id = ? LIMIT 1', 'i', array((int) $admissionId));
        if (!$admission || (int) $admission['visit_id'] <= 0) {
            return null;
        }
        $form = hms_admission_form_ensure($con, (int) $admission['visit_id'], $userId);
        if ($form && (int) $form['admission_id'] !== (int) $admission['id']) {
            hms_execute($con, 'UPDATE inpatient_admission_forms SET admission_id = ? WHERE id = ?', 'ii', array((int) $admission['id'], (int) $form['id']));
            $form['admission_id'] = (int) $admission['id'];
        }
        return $form;
    }
}

if (!function_exists('hms_admission_form_department_from_unit')) {
    /** The Outpatient Form's admit unit, mapped onto the three paper departments. */
    function hms_admission_form_department_from_unit($unit, $fallback = '')
    {
        $map = array('Surgical' => 'Surgical', 'Medical' => 'Medical', 'Ob/Gyn' => 'OBGYN', 'OBGYN' => 'OBGYN');
        if (isset($map[(string) $unit])) {
            return $map[(string) $unit];
        }
        return isset($map[(string) $fallback]) ? $map[(string) $fallback] : '';
    }
}

if (!function_exists('hms_admission_form_prefill')) {
    /**
     * Everything already known before anyone touches the form.
     *
     * Comes from the patient record, the visit, the Outpatient Form and the
     * consultation, so nothing the hospital has already written down is
     * written down twice.
     */
    function hms_admission_form_prefill($con, $visitId)
    {
        $visit = hms_fetch_one(
            $con,
            'SELECT v.id, v.patient_id, v.visit_type, v.visit_date, v.doctor_id, v.clinical_disposition,
                    v.referred_doctor_id, v.referred_department_id,
                    p.address, p.emergency_contact_name, p.emergency_contact_phone, p.created_at AS registered_at,
                    doc.doctorName
             FROM patient_visits v
             JOIN patients p ON p.id = v.patient_id
             LEFT JOIN doctors doc ON doc.id = v.doctor_id
             WHERE v.id = ? LIMIT 1',
            'i',
            array((int) $visitId)
        );
        if (!$visit) {
            return null;
        }

        $opd = hms_table_exists($con, 'outpatient_forms')
            ? hms_fetch_one($con, 'SELECT * FROM outpatient_forms WHERE visit_id = ? LIMIT 1', 'i', array((int) $visitId))
            : null;

        $consult = hms_table_exists($con, 'consultations')
            ? hms_fetch_one($con, 'SELECT diagnosis FROM consultations WHERE visit_id = ? ORDER BY id DESC LIMIT 1', 'i', array((int) $visitId))
            : null;

        /* Registered before: any earlier visit for this patient. */
        $earlier = (int) hms_scalar(
            $con,
            'SELECT COUNT(*) FROM patient_visits WHERE patient_id = ? AND id <> ? AND visit_date < ?',
            'iis',
            array((int) $visit['patient_id'], (int) $visitId, (string) $visit['visit_date'])
        );

        $department = $opd ? hms_admission_form_department_from_unit($opd['admit_unit'], $opd['department_unit']) : '';

        $consultant = '';
        if ($opd && trim((string) $opd['admitting_doctor']) !== '') {
            $consultant = trim((string) $opd['admitting_doctor']);
        } elseif ($opd && trim((string) $opd['consultant_doctor']) !== '') {
            $consultant = trim((string) $opd['consultant_doctor']);
        } else {
            $consultant = trim((string) $visit['doctorName']);
        }

        $referred = ((int) $visit['referred_doctor_id'] > 0 || (int) $visit['referred_department_id'] > 0 || (string) $visit['clinical_disposition'] === 'Refer') ? 'Yes' : '';

        $diagnosis = '';
        if ($consult && trim((string) $consult['diagnosis']) !== '') {
            $diagnosis = trim((string) $consult['diagnosis']);
        }

        return array(
            'patient_id' => (int) $visit['patient_id'],
            'outpatient_form_id' => $opd ? (int) $opd['id'] : null,
            'previously_registered' => $earlier > 0 ? 'Yes' : 'No',
            'department' => $department,
            'consultant_doctor' => $consultant,
            'admission_from' => (string) $visit['visit_type'] === 'Emergency' ? 'Emergency' : '',
            'referred' => $referred,
            'address' => trim((string) $visit['address']),
            'next_of_kin' => trim((string) $visit['emergency_contact_name']),
            'next_of_kin_phone' => trim((string) $visit['emergency_contact_phone']),
            'diagnosis_on_admission' => $diagnosis
        );
    }
}

if (!function_exists('hms_admission_form_ensure')) {
    /** The form for a visit, creating it from the prefill if it does not exist yet. */
    function hms_admission_form_ensure($con, $visitId, $userId = 0, $doctorId = 0)
    {
        $form = hms_admission_form_by_visit($con, $visitId);
        if ($form) {
            return $form;
        }

        $pre = hms_admission_form_prefill($con, $visitId);
        if (!$pre) {
            return null;
        }

        $formNo = 'IAF-' . date('Ymd') . '-' . str_pad((string) ((int) hms_scalar($con, 'SELECT COUNT(*) + 1 FROM inpatient_admission_forms WHERE DATE(created_at) = CURDATE()')), 4, '0', STR_PAD_LEFT);

        hms_execute(
            $con,
            'INSERT INTO inpatient_admission_forms
                (form_no, visit_id, patient_id, outpatient_form_id, doctor_id, previously_registered, department, consultant_doctor,
                 admission_from, referred, address, next_of_kin, next_of_kin_phone, diagnosis_on_admission, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'siiiisssssssssi',
            array(
                $formNo, (int) $visitId, $pre['patient_id'], $pre['outpatient_form_id'], (int) $doctorId > 0 ? (int) $doctorId : null,
                $pre['previously_registered'], $pre['department'], $pre['consultant_doctor'],
                $pre['admission_from'], $pre['referred'], $pre['address'], $pre['next_of_kin'], $pre['next_of_kin_phone'],
                $pre['diagnosis_on_admission'], (int) $userId > 0 ? (int) $userId : null
            )
        );

        /* A request or admission already on the visit (made before the form
           existed) is linked straight away. */
        $form = hms_admission_form_by_visit($con, $visitId);
        if ($form) {
            hms_admission_form_relink($con, $form);
            $form = hms_admission_form_by_visit($con, $visitId);
        }
        return $form;
    }

    /** Point the form at the visit's current admission request and admission. */
    function hms_admission_form_relink($con, $form)
    {
        $visitId = (int) $form['visit_id'];
        if (hms_table_exists($con, 'admission_requests')) {
            $request = hms_fetch_one($con, 'SELECT id FROM admission_requests WHERE visit_id = ? AND status <> "Cancelled" ORDER BY id DESC LIMIT 1', 'i', array($visitId));
            if ($request && (int) $form['admission_request_id'] !== (int) $request['id']) {
                hms_execute($con, 'UPDATE inpatient_admission_forms SET admission_request_id = ? WHERE id = ?', 'ii', array((int) $request['id'], (int) $form['id']));
            }
        }
        if (hms_table_exists($con, 'admissions')) {
            $admission = hms_fetch_one($con, 'SELECT id FROM admissions WHERE visit_id = ? AND status <> "Cancelled" ORDER BY id DESC LIMIT 1', 'i', array($visitId));
            if ($admission && (int) $form['admission_id'] !== (int) $admission['id']) {
                hms_execute($con, 'UPDATE inpatient_admission_forms SET admission_id = ? WHERE id = ?', 'ii', array((int) $admission['id'], (int) $form['id']));
            }
        }
    }
}

if (!function_exists('hms_admission_form_context')) {
    /**
     * The form with everything around it: patient, visit, request, admission
     * (ward, room, bed, admitted/discharged), doctor and signature, plus the
     * derived values the paper asks for.
     */
    function hms_admission_form_context($con, $form)
    {
        if (!$form) {
            return null;
        }
        $ctx = $form;

        $patient = hms_fetch_one(
            $con,
            'SELECT patient_number, first_name, middle_name, last_name, age, gender, dob, phone, address,
                    emergency_contact_name, emergency_contact_phone, allergies, blood_group
             FROM patients WHERE id = ? LIMIT 1',
            'i',
            array((int) $form['patient_id'])
        );
        $ctx['patient'] = $patient ? $patient : array();
        $ctx['patient_name'] = $patient ? trim($patient['first_name'] . ' ' . $patient['middle_name'] . ' ' . $patient['last_name']) : '';

        $ctx['visit'] = hms_fetch_one($con, 'SELECT id, visit_number, visit_type, visit_date, status FROM patient_visits WHERE id = ? LIMIT 1', 'i', array((int) $form['visit_id']));

        $ctx['request'] = null;
        if ((int) $form['admission_request_id'] > 0) {
            $ctx['request'] = hms_fetch_one(
                $con,
                'SELECT ar.*, i.invoice_no, i.status AS invoice_status, i.total_amount
                 FROM admission_requests ar LEFT JOIN invoices i ON i.id = ar.invoice_id
                 WHERE ar.id = ? LIMIT 1',
                'i',
                array((int) $form['admission_request_id'])
            );
        }

        $ctx['admission'] = null;
        if ((int) $form['admission_id'] > 0) {
            $ctx['admission'] = hms_fetch_one(
                $con,
                'SELECT a.*, w.name AS ward_name, r.room_no, b.bed_no, d.doctorName
                 FROM admissions a
                 LEFT JOIN beds b ON b.id = a.bed_id
                 LEFT JOIN rooms r ON r.id = b.room_id
                 LEFT JOIN wards w ON w.id = r.ward_id
                 LEFT JOIN doctors d ON d.id = a.doctor_id
                 WHERE a.id = ? LIMIT 1',
                'i',
                array((int) $form['admission_id'])
            );
        }

        $adm = $ctx['admission'];
        $ctx['ward_bed'] = '';
        $ctx['admitted_at'] = '';
        $ctx['discharged_at'] = '';
        $ctx['days_hospitalised'] = '';
        if ($adm) {
            $bits = array();
            if (trim((string) $adm['ward_name']) !== '') {
                $bits[] = $adm['ward_name'];
            }
            if (trim((string) $adm['bed_no']) !== '') {
                $bits[] = 'Bed ' . $adm['bed_no'];
            }
            $ctx['ward_bed'] = implode(' / ', $bits);
            $ctx['admitted_at'] = (string) $adm['admitted_at'];
            $ctx['discharged_at'] = (string) $adm['discharged_at'];
            if ($adm['admitted_at']) {
                $end = $adm['discharged_at'] ? strtotime($adm['discharged_at']) : null;
                if ($end) {
                    $start = strtotime(date('Y-m-d', strtotime($adm['admitted_at'])));
                    $stop = strtotime(date('Y-m-d', $end));
                    $ctx['days_hospitalised'] = (string) max(1, (int) round(($stop - $start) / 86400));
                }
            }
        }

        /* Where the admission is in its life. */
        if ($adm && (string) $adm['status'] === 'Discharged') {
            $ctx['stage'] = 'Discharged';
        } elseif ($adm && in_array((string) $adm['status'], array('Admitted', 'Transferred'), true)) {
            $ctx['stage'] = 'Admitted';
        } elseif ($ctx['request'] && (string) $ctx['request']['status'] === 'Paid') {
            $ctx['stage'] = 'Awaiting Bed';
        } elseif ($ctx['request'] && in_array((string) $ctx['request']['status'], array('Requested', 'Payment Pending'), true)) {
            $ctx['stage'] = 'Awaiting Payment';
        } else {
            $ctx['stage'] = 'Draft';
        }

        $ctx['signed_by_name'] = '';
        if ((int) $form['doctor_signed_by'] > 0) {
            $ctx['signed_by_name'] = (string) hms_scalar($con, 'SELECT doctorName FROM doctors WHERE id = ? LIMIT 1', 'i', array((int) $form['doctor_signed_by']));
        }

        $ctx['nurse_name'] = '';
        if ((int) $form['nurse_updated_by'] > 0 && hms_table_exists($con, 'staff')) {
            $nurse = hms_fetch_one($con, 'SELECT first_name, last_name FROM staff WHERE id = ? LIMIT 1', 'i', array((int) $form['nurse_updated_by']));
            if ($nurse) {
                $ctx['nurse_name'] = trim($nurse['first_name'] . ' ' . $nurse['last_name']);
            }
        }

        return $ctx;
    }
}

if (!function_exists('hms_admission_form_clean')) {
    /** Read a whitelisted set of fields from $source (usually $_POST), validated. */
    function hms_admission_form_clean($fields, $source)
    {
        $options = hms_admission_form_options();
        $dates = hms_admission_form_date_fields();
        $data = array();
        foreach ($fields as $field) {
            $value = isset($source[$field]) ? trim((string) $source[$field]) : '';
            if (isset($options[$field]) && $value !== '' && !in_array($value, $options[$field], true)) {
                $value = '';
            }
            if (in_array($field, $dates, true)) {
                $value = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false) ? $value : null;
            }
            $data[$field] = $value;
        }
        return $data;
    }

    function hms_admission_form_update($con, $formId, $data)
    {
        if (!$data) {
            return;
        }
        $set = array();
        $types = '';
        $values = array();
        foreach ($data as $column => $value) {
            $set[] = '`' . $column . '` = ?';
            $types .= is_int($value) ? 'i' : 's';
            $values[] = $value;
        }
        $types .= 'i';
        $values[] = (int) $formId;
        hms_execute($con, 'UPDATE inpatient_admission_forms SET ' . implode(', ', $set) . ' WHERE id = ?', $types, $values);
    }

    /**
     * Save the nurse's half of the form. When the patient record itself has no
     * address or next of kin, what the nurse writes is copied back to it so the
     * next visit already knows.
     */
    function hms_admission_form_save_nurse($con, $form, $source, $staffId)
    {
        hms_admission_form_save_top($con, $form, $source, hms_admission_form_nurse_fields());
        hms_execute($con, 'UPDATE inpatient_admission_forms SET nurse_updated_by = ?, nurse_updated_at = NOW() WHERE id = ?', 'ii', array((int) $staffId, (int) $form['id']));
    }

    /** Everything above FOR HOSPITAL USE ONLY that a doctor may also correct. */
    function hms_admission_form_top_fields()
    {
        return array_merge(array('previously_registered', 'department', 'consultant_doctor'), hms_admission_form_nurse_fields());
    }

    /** Save top-of-form fields and copy address / next of kin into an empty patient record. */
    function hms_admission_form_save_top($con, $form, $source, $fields)
    {
        /* Only fields actually sent are touched, so a partial post never blanks a saved value. */
        $fields = array_values(array_filter($fields, function ($field) use ($source) {
            return array_key_exists($field, $source);
        }));
        $data = hms_admission_form_clean($fields, $source);
        hms_admission_form_update($con, (int) $form['id'], $data);

        $patient = hms_fetch_one($con, 'SELECT address, emergency_contact_name, emergency_contact_phone FROM patients WHERE id = ? LIMIT 1', 'i', array((int) $form['patient_id']));
        if ($patient) {
            $fill = array('address' => 'address', 'next_of_kin' => 'emergency_contact_name', 'next_of_kin_phone' => 'emergency_contact_phone');
            foreach ($fill as $formField => $patientField) {
                if (isset($data[$formField]) && trim((string) $patient[$patientField]) === '' && (string) $data[$formField] !== '') {
                    hms_execute($con, 'UPDATE patients SET `' . $patientField . '` = ? WHERE id = ?', 'si', array($data[$formField], (int) $form['patient_id']));
                }
            }
        }
    }
}

if (!function_exists('hms_admission_form_stage_badge')) {
    function hms_admission_form_stage_badge($stage)
    {
        $map = array(
            'Draft' => 'secondary',
            'Awaiting Payment' => 'warning',
            'Awaiting Bed' => 'info',
            'Admitted' => 'success',
            'Discharged' => 'dark'
        );
        $tone = isset($map[$stage]) ? $map[$stage] : 'secondary';
        return '<span class="badge text-bg-' . $tone . '">' . hms_e($stage) . '</span>';
    }

    /** A value shown read-only, or a muted placeholder when empty. */
    function hms_admission_form_ro($value, $placeholder = 'Not recorded')
    {
        $value = trim((string) $value);
        return $value === '' ? '<span class="text-muted fst-italic">' . hms_e($placeholder) . '</span>' : '<span class="fw-semibold">' . nl2br(hms_e($value)) . '</span>';
    }

    /** The patient's age from the stored age, or from DOB when only that exists. */
    function hms_admission_form_age($patient)
    {
        if (!empty($patient['age'])) {
            return (string) $patient['age'];
        }
        if (!empty($patient['dob']) && strtotime($patient['dob'])) {
            return (string) (int) floor((time() - strtotime($patient['dob'])) / 31557600);
        }
        return '';
    }
}

if (!function_exists('hms_admission_payment_timings')) {
    function hms_admission_payment_timings()
    {
        return array('Before Admission', 'At Discharge');
    }

    /**
     * What is owed on an admission request's fee invoice.
     *
     * Returns array(total, paid, due, invoice_status). A request with no fee
     * has no invoice and owes nothing.
     */
    function hms_admission_request_balance($con, $request)
    {
        $out = array('total' => 0.0, 'paid' => 0.0, 'due' => 0.0, 'invoice_status' => '', 'invoice_no' => '');
        if (!$request || (int) $request['invoice_id'] <= 0) {
            return $out;
        }
        $invoice = hms_fetch_one($con, 'SELECT invoice_no, total_amount, status FROM invoices WHERE id = ? LIMIT 1', 'i', array((int) $request['invoice_id']));
        if (!$invoice) {
            return $out;
        }
        $out['total'] = (float) $invoice['total_amount'];
        $out['invoice_status'] = (string) $invoice['status'];
        $out['invoice_no'] = (string) $invoice['invoice_no'];
        if ((string) $invoice['status'] === 'Paid') {
            $out['paid'] = $out['total'];
        } elseif ((string) $invoice['status'] !== 'Cancelled') {
            $out['paid'] = min($out['total'], hms_invoice_paid_amount($con, (int) $request['invoice_id']));
            $out['due'] = max(0.0, $out['total'] - $out['paid']);
        }
        return $out;
    }

    /** Short payment label for a request, for lists and badges. */
    function hms_admission_payment_badge($con, $request)
    {
        $bal = hms_admission_request_balance($con, $request);
        if ((int) $request['invoice_id'] <= 0) {
            return '<span class="badge text-bg-light border">No fee</span>';
        }
        if ($bal['due'] <= 0) {
            return '<span class="badge text-bg-success">Fee paid</span>';
        }
        $timing = isset($request['payment_timing']) ? (string) $request['payment_timing'] : 'Before Admission';
        if ($timing === 'At Discharge') {
            return '<span class="badge text-bg-warning">Pay at discharge &middot; ' . hms_e(hms_money($bal['due'])) . '</span>';
        }
        return '<span class="badge text-bg-danger">Pay before bed &middot; ' . hms_e(hms_money($bal['due'])) . '</span>';
    }

    /** Admission-fee balance still owed on an admission (0 when none). */
    function hms_admission_fee_due_for_admission($con, $admissionId)
    {
        $admission = hms_fetch_one($con, 'SELECT visit_id FROM admissions WHERE id = ? LIMIT 1', 'i', array((int) $admissionId));
        if (!$admission || (int) $admission['visit_id'] <= 0 || !hms_table_exists($con, 'admission_requests')) {
            return array('total' => 0.0, 'paid' => 0.0, 'due' => 0.0, 'invoice_status' => '', 'invoice_no' => '');
        }
        $request = hms_fetch_one($con, 'SELECT * FROM admission_requests WHERE visit_id = ? AND status <> "Cancelled" ORDER BY id DESC LIMIT 1', 'i', array((int) $admission['visit_id']));
        return hms_admission_request_balance($con, $request);
    }
}

if (!function_exists('hms_admission_create_from_request')) {
    /**
     * Put a cleared admission request into a bed.
     *
     * The same step as the nurse's Admit Patient screen: creates the admission,
     * occupies the bed, closes the request and links the admission form.
     * Returns the new admission id, or 0 with $error.
     */
    function hms_admission_create_from_request($con, $requestId, $bedId, $staffId, $role, &$error = '')
    {
        $error = '';
        $req = hms_fetch_one(
            $con,
            'SELECT ar.*, i.status AS invoice_status FROM admission_requests ar
             LEFT JOIN invoices i ON i.id = ar.invoice_id
             WHERE ar.id = ? AND ar.status = "Paid" LIMIT 1',
            'i',
            array((int) $requestId)
        );
        $cleared = $req && ((int) $req['invoice_id'] <= 0 || $req['invoice_status'] === 'Paid' || (isset($req['payment_timing']) && $req['payment_timing'] === 'At Discharge'));
        if (!$cleared) {
            $error = 'This admission request is not cleared for a bed yet.';
            return 0;
        }
        $bed = hms_fetch_one(
            $con,
            'SELECT b.id, b.bed_no, r.ward_id FROM beds b JOIN rooms r ON r.id = b.room_id
             WHERE b.id = ? AND b.status = "Available" AND r.status = "Active" LIMIT 1',
            'i',
            array((int) $bedId)
        );
        if (!$bed) {
            $error = 'That bed is no longer available.';
            return 0;
        }

        $admissionNo = 'ADM-' . date('Ymd') . '-' . str_pad((string) ((int) hms_scalar($con, 'SELECT COUNT(*) + 1 FROM admissions WHERE DATE(admitted_at) = CURDATE()')), 4, '0', STR_PAD_LEFT);
        hms_execute(
            $con,
            'INSERT INTO admissions(admission_no, patient_id, visit_id, doctor_id, bed_id, ward_id, status, admission_diagnosis, admitted_at) VALUES(?, ?, ?, ?, ?, ?, "Admitted", ?, NOW())',
            'siiiiis',
            array($admissionNo, (int) $req['patient_id'], (int) $req['visit_id'], (int) $req['doctor_id'], (int) $bed['id'], (int) $bed['ward_id'], $req['diagnosis'])
        );
        $admissionId = (int) mysqli_insert_id($con);
        hms_execute($con, 'UPDATE beds SET status = "Occupied" WHERE id = ?', 'i', array((int) $bed['id']));
        hms_execute($con, 'UPDATE admission_requests SET status = "Admitted", processed_at = NOW(), processed_by = ? WHERE id = ?', 'ii', array((int) $staffId, (int) $req['id']));
        hms_execute($con, 'UPDATE patient_visits SET status = "Completed", visit_type = "Inpatient", doctor_id = ? WHERE id = ?', 'ii', array((int) $req['doctor_id'], (int) $req['visit_id']));

        $form = hms_admission_form_ensure($con, (int) $req['visit_id'], $staffId, (int) $req['doctor_id']);
        if ($form) {
            hms_execute($con, 'UPDATE inpatient_admission_forms SET admission_id = ?, admission_request_id = ? WHERE id = ?', 'iii', array($admissionId, (int) $req['id'], (int) $form['id']));
        }

        hms_log_audit($con, $role, (int) $staffId, 'patient_admitted', 'admissions', $admissionId, 'Admission ' . $admissionNo . ' created from request ' . $req['request_no'] . ' (bed ' . $bed['bed_no'] . ').');
        return $admissionId;
    }
}
