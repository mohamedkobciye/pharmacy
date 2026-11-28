<?php
/**
 * Inpatient: occupancy, bed movement and admitted-patient reads.
 *
 * The rule everything here protects: a bed's status and the admission sitting
 * in it must never disagree. Every move goes through one of these functions so
 * that freeing the old bed and taking the new one always happen together.
 */

if (!function_exists('hms_inpatient_active_statuses')) {
    /** An admission that still occupies a bed. */
    function hms_inpatient_active_statuses()
    {
        return array('Admitted', 'Transferred');
    }
}

if (!function_exists('hms_inpatient_stats')) {
    /** Hospital-wide inpatient figures for the dashboard cards. */
    function hms_inpatient_stats($con)
    {
        $stats = array(
            'inpatients' => 0, 'occupied' => 0, 'available' => 0, 'maintenance' => 0,
            'total_beds' => 0, 'admitted_today' => 0, 'discharged_today' => 0,
            'awaiting_bed' => 0, 'critical' => 0, 'occupancy' => 0
        );

        if (!hms_table_exists($con, 'admissions') || !hms_table_exists($con, 'beds')) {
            return $stats;
        }

        $stats['inpatients'] = (int) hms_scalar($con, 'SELECT COUNT(*) FROM admissions WHERE status IN ("Admitted","Transferred")');
        $stats['occupied'] = (int) hms_scalar($con, 'SELECT COUNT(*) FROM beds WHERE status = "Occupied"');
        $stats['available'] = (int) hms_scalar($con, 'SELECT COUNT(*) FROM beds WHERE status = "Available"');
        $stats['maintenance'] = (int) hms_scalar($con, 'SELECT COUNT(*) FROM beds WHERE status = "Maintenance"');
        $stats['total_beds'] = $stats['occupied'] + $stats['available'] + $stats['maintenance'];
        $stats['admitted_today'] = (int) hms_scalar($con, 'SELECT COUNT(*) FROM admissions WHERE DATE(admitted_at) = CURDATE()');
        $stats['discharged_today'] = (int) hms_scalar($con, 'SELECT COUNT(*) FROM admissions WHERE discharged_at IS NOT NULL AND DATE(discharged_at) = CURDATE()');

        if (hms_table_exists($con, 'admission_requests')) {
            $stats['awaiting_bed'] = (int) hms_scalar($con, 'SELECT COUNT(*) FROM admission_requests WHERE status = "Paid"');
            $stats['critical'] = (int) hms_scalar($con, 'SELECT COUNT(*) FROM admission_requests WHERE status = "Paid" AND priority = "Critical"');
        }

        /* Maintenance beds are not capacity, so they are left out of the
           denominator - otherwise closing a room makes the ward look emptier. */
        $usable = $stats['occupied'] + $stats['available'];
        $stats['occupancy'] = $usable > 0 ? (int) round($stats['occupied'] / $usable * 100) : 0;

        return $stats;
    }
}

if (!function_exists('hms_inpatient_ward_breakdown')) {
    /**
     * Per-ward occupancy: beds by status, current inpatients, and how many of
     * them came in today. One row per active ward.
     */
    function hms_inpatient_ward_breakdown($con, $includeInactive = false)
    {
        if (!hms_table_exists($con, 'wards')) {
            return array();
        }

        $where = $includeInactive ? '' : ' WHERE w.status = "Active"';

        $rows = hms_fetch_all(
            $con,
            'SELECT w.id, w.name, w.code, w.gender_type, w.floor, w.status,
                    COUNT(DISTINCT r.id) AS room_count,
                    COUNT(b.id) AS bed_count,
                    SUM(CASE WHEN b.status = "Occupied" THEN 1 ELSE 0 END) AS occupied,
                    SUM(CASE WHEN b.status = "Available" THEN 1 ELSE 0 END) AS available,
                    SUM(CASE WHEN b.status = "Maintenance" THEN 1 ELSE 0 END) AS maintenance
             FROM wards w
             LEFT JOIN rooms r ON r.ward_id = w.id AND r.status = "Active"
             LEFT JOIN beds b ON b.room_id = r.id' . $where . '
             GROUP BY w.id
             ORDER BY w.name'
        );

        foreach ($rows as &$row) {
            $wardId = (int) $row['id'];
            /* Counted through the bed, for the same reason the list is - see
               hms_inpatient_admissions(). Counting on admissions.ward_id made a
               ward card read "0 inpatients, 1 bed occupied". */
            $row['inpatients'] = (int) hms_scalar(
                $con,
                'SELECT COUNT(*) FROM admissions a
                   JOIN beds b ON b.id = a.bed_id
                   JOIN rooms r ON r.id = b.room_id
                  WHERE r.ward_id = ? AND a.status IN ("Admitted","Transferred")',
                'i',
                array($wardId)
            );
            $row['admitted_today'] = (int) hms_scalar(
                $con,
                'SELECT COUNT(*) FROM admissions a
                   JOIN beds b ON b.id = a.bed_id
                   JOIN rooms r ON r.id = b.room_id
                  WHERE r.ward_id = ? AND DATE(a.admitted_at) = CURDATE()',
                'i',
                array($wardId)
            );
            $usable = (int) $row['occupied'] + (int) $row['available'];
            $row['occupancy'] = $usable > 0 ? (int) round((int) $row['occupied'] / $usable * 100) : 0;
        }
        unset($row);

        return $rows;
    }
}

if (!function_exists('hms_inpatient_admissions')) {
    /** Current inpatients, optionally filtered to one ward. */
    function hms_inpatient_admissions($con, $wardId = 0, $limit = 0)
    {
        if (!hms_table_exists($con, 'admissions')) {
            return array();
        }

        /*
         * The ward comes from the bed the patient is actually lying in, not
         * from admissions.ward_id.
         *
         * ward_id is a denormalised copy written at admission time. It goes
         * stale the moment a room is reassigned to another ward on the Wards
         * screen, and it is NULL on any admission created before the column
         * existed. Trusting it showed patients under the wrong ward, and left
         * older admissions as "Unassigned" and missing from every ward card
         * while still counting in the hospital total. The bed is where the
         * patient physically is, so the bed decides.
         */
        $sql = 'SELECT a.id, a.admission_no, a.admitted_at, a.status, a.admission_diagnosis, a.bed_id,
                       w.id AS ward_id,
                       p.id AS patient_id, p.patient_number, p.first_name, p.middle_name, p.last_name,
                       p.age, p.gender, p.phone, p.allergies, p.blood_group,
                       d.doctorName, w.name AS ward_name, r.room_no, b.bed_no,
                       TIMESTAMPDIFF(DAY, a.admitted_at, NOW()) AS days_in,
                       (SELECT n.created_at FROM nurse_notes n WHERE n.admission_id = a.id ORDER BY n.id DESC LIMIT 1) AS last_observation
                FROM admissions a
                JOIN patients p ON p.id = a.patient_id
                LEFT JOIN doctors d ON d.id = a.doctor_id
                LEFT JOIN beds b ON b.id = a.bed_id
                LEFT JOIN rooms r ON r.id = b.room_id
                LEFT JOIN wards w ON w.id = r.ward_id
                WHERE a.status IN ("Admitted","Transferred")';

        $types = '';
        $params = array();
        if ((int) $wardId > 0) {
            $sql .= ' AND r.ward_id = ?';
            $types = 'i';
            $params = array((int) $wardId);
        }

        $sql .= ' ORDER BY a.admitted_at DESC';
        if ((int) $limit > 0) {
            $sql .= ' LIMIT ' . (int) $limit;
        }

        return hms_fetch_all($con, $sql, $types, $params);
    }
}

if (!function_exists('hms_inpatient_admission')) {
    /** One admission with everything a nurse needs on screen. */
    function hms_inpatient_admission($con, $admissionId, $activeOnly = true)
    {
        $admissionId = (int) $admissionId;
        if ($admissionId <= 0) {
            return null;
        }

        $sql = 'SELECT a.*, p.patient_number, p.first_name, p.middle_name, p.last_name,
                       p.age, p.gender, p.phone, p.address, p.allergies, p.blood_group,
                       p.emergency_contact_name, p.emergency_contact_phone,
                       d.doctorName, w.name AS ward_name, w.id AS current_ward_id,
                       r.room_no, r.room_type, r.daily_rate, b.bed_no, b.status AS bed_status,
                       TIMESTAMPDIFF(DAY, a.admitted_at, NOW()) AS days_in
                FROM admissions a
                JOIN patients p ON p.id = a.patient_id
                LEFT JOIN doctors d ON d.id = a.doctor_id
                LEFT JOIN beds b ON b.id = a.bed_id
                LEFT JOIN rooms r ON r.id = b.room_id
                LEFT JOIN wards w ON w.id = r.ward_id
                WHERE a.id = ?';
        if ($activeOnly) {
            $sql .= ' AND a.status IN ("Admitted","Transferred")';
        }
        $sql .= ' LIMIT 1';

        return hms_fetch_one($con, $sql, 'i', array($admissionId));
    }
}

if (!function_exists('hms_inpatient_available_beds')) {
    /** Beds a patient can actually be put in, grouped for a dropdown. */
    function hms_inpatient_available_beds($con)
    {
        if (!hms_table_exists($con, 'beds')) {
            return array();
        }
        return hms_fetch_all(
            $con,
            'SELECT b.id, b.bed_no, r.room_no, r.room_type, r.daily_rate, w.id AS ward_id, w.name AS ward_name
             FROM beds b
             JOIN rooms r ON r.id = b.room_id
             LEFT JOIN wards w ON w.id = r.ward_id
             WHERE b.status = "Available" AND r.status = "Active" AND (w.id IS NULL OR w.status = "Active")
             ORDER BY w.name, r.room_no, b.bed_no'
        );
    }
}

if (!function_exists('hms_inpatient_move_bed')) {
    /**
     * Move an admission into a different bed.
     *
     * Frees the old bed, takes the new one, and re-points the admission at the
     * new bed's ward. Returns true, or false with $error explaining the refusal.
     */
    function hms_inpatient_move_bed($con, $admissionId, $bedId, $reason, $staffId, &$error = '')
    {
        $error = '';
        $admissionId = (int) $admissionId;
        $bedId = (int) $bedId;

        $admission = hms_inpatient_admission($con, $admissionId);
        if (!$admission) {
            $error = 'That admission is not currently active.';
            return false;
        }
        if ((int) $admission['bed_id'] === $bedId) {
            $error = 'The patient is already in that bed.';
            return false;
        }

        $bed = hms_fetch_one(
            $con,
            'SELECT b.id, b.bed_no, r.id AS room_id, r.room_no, r.ward_id, w.name AS ward_name
             FROM beds b
             JOIN rooms r ON r.id = b.room_id
             LEFT JOIN wards w ON w.id = r.ward_id
             WHERE b.id = ? AND b.status = "Available" AND r.status = "Active" LIMIT 1',
            'i',
            array($bedId)
        );
        if (!$bed) {
            $error = 'That bed is no longer available.';
            return false;
        }

        $fromBedId = (int) $admission['bed_id'];

        /* Take the new bed first. If two nurses pick the same bed at the same
           moment, the second UPDATE matches nothing and we stop before the
           patient has been moved out of the bed they are in. */
        /* hms_execute() returns the affected-row count itself. Reading
           mysqli_affected_rows($con) instead gives -1, because the prepared
           statement has already been closed - which made this guard fire on a
           claim that had actually succeeded, leaving the new bed occupied with
           nobody moved into it. */
        $claimed = hms_execute($con, 'UPDATE beds SET status = "Occupied" WHERE id = ? AND status = "Available"', 'i', array($bedId));
        if ($claimed < 1) {
            $error = 'That bed was taken by someone else a moment ago. Pick another.';
            return false;
        }

        if ($fromBedId > 0) {
            hms_execute($con, 'UPDATE beds SET status = "Available" WHERE id = ?', 'i', array($fromBedId));
        }

        hms_execute(
            $con,
            'UPDATE admissions SET bed_id = ?, ward_id = ?, status = "Transferred" WHERE id = ?',
            'iii',
            array($bedId, (int) $bed['ward_id'], $admissionId)
        );

        if (hms_table_exists($con, 'inpatient_transfers')) {
            hms_execute(
                $con,
                'INSERT INTO inpatient_transfers(admission_id, from_bed_id, to_bed_id, reason, transferred_by) VALUES(?, ?, ?, NULLIF(?, ""), ?)',
                'iiisi',
                array($admissionId, $fromBedId ?: null, $bedId, (string) $reason, (int) $staffId)
            );
        }

        hms_log_audit(
            $con,
            isset($_SESSION['role']) ? $_SESSION['role'] : 'nurse',
            (int) $staffId,
            'inpatient_transferred',
            'admissions',
            $admissionId,
            'Moved to ' . ($bed['ward_name'] ?: 'ward') . ' room ' . $bed['room_no'] . ' bed ' . $bed['bed_no'] . '.'
        );

        return true;
    }
}

if (!function_exists('hms_inpatient_discharge')) {
    /**
     * Discharge an admission and free its bed.
     *
     * Returns true, or false with $error.
     */
    function hms_inpatient_discharge($con, $admissionId, $data, $staffId, &$error = '')
    {
        $error = '';
        $admissionId = (int) $admissionId;

        $admission = hms_inpatient_admission($con, $admissionId);
        if (!$admission) {
            $error = 'That admission is not currently active.';
            return false;
        }

        $diagnosis = trim((string) (isset($data['diagnosis']) ? $data['diagnosis'] : ''));
        $summary = trim((string) (isset($data['summary']) ? $data['summary'] : ''));
        $instructions = trim((string) (isset($data['instructions']) ? $data['instructions'] : ''));
        $followUp = trim((string) (isset($data['follow_up']) ? $data['follow_up'] : ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $followUp) || strtotime($followUp) === false) {
            $followUp = null;
        }

        hms_execute(
            $con,
            'UPDATE admissions
                SET status = "Discharged", discharged_at = NOW(),
                    discharge_diagnosis = ?, discharge_summary = ?, discharge_instructions = ?, discharged_by = ?
              WHERE id = ?',
            'sssii',
            array($diagnosis, $summary, $instructions, (int) $staffId, $admissionId)
        );

        if ((int) $admission['bed_id'] > 0) {
            hms_execute($con, 'UPDATE beds SET status = "Available" WHERE id = ?', 'i', array((int) $admission['bed_id']));
        }

        if (hms_table_exists($con, 'inpatient_discharge')) {
            /* One discharge record per admission, so a correction updates
               rather than stacking a second row. */
            $existing = hms_fetch_one($con, 'SELECT id FROM inpatient_discharge WHERE admission_id = ? LIMIT 1', 'i', array($admissionId));
            if ($existing) {
                hms_execute(
                    $con,
                    'UPDATE inpatient_discharge SET discharge_diagnosis = ?, summary = ?, instructions = ?, follow_up_date = ?, discharged_by = ? WHERE id = ?',
                    'ssssii',
                    array($diagnosis, $summary, $instructions, $followUp, (int) $staffId, (int) $existing['id'])
                );
            } else {
                hms_execute(
                    $con,
                    'INSERT INTO inpatient_discharge(admission_id, discharge_diagnosis, summary, instructions, follow_up_date, discharged_by)
                     VALUES(?, ?, ?, ?, ?, ?)',
                    'issssi',
                    array($admissionId, $diagnosis, $summary, $instructions, $followUp, (int) $staffId)
                );
            }
        }

        hms_log_audit(
            $con,
            isset($_SESSION['role']) ? $_SESSION['role'] : 'nurse',
            (int) $staffId,
            'inpatient_discharged',
            'admissions',
            $admissionId,
            'Discharged from ' . ($admission['ward_name'] ?: 'ward') . ' bed ' . ($admission['bed_no'] ?: '-') . '.'
        );

        return true;
    }
}

if (!function_exists('hms_inpatient_observations')) {
    /** Vitals and nursing notes for an admission, newest first. */
    function hms_inpatient_observations($con, $admissionId, $limit = 30)
    {
        if (!hms_table_exists($con, 'nurse_notes')) {
            return array();
        }
        return hms_fetch_all(
            $con,
            'SELECT * FROM nurse_notes WHERE admission_id = ? ORDER BY id DESC LIMIT ' . (int) $limit,
            'i',
            array((int) $admissionId)
        );
    }
}

if (!function_exists('hms_inpatient_medications')) {
    /** Medication orders on an admission. */
    function hms_inpatient_medications($con, $admissionId)
    {
        if (!hms_table_exists($con, 'inpatient_medications')) {
            return array();
        }
        return hms_fetch_all(
            $con,
            'SELECT * FROM inpatient_medications WHERE admission_id = ? ORDER BY FIELD(status, "Ordered", "Administered", "Stopped"), id DESC',
            'i',
            array((int) $admissionId)
        );
    }
}

if (!function_exists('hms_inpatient_transfers')) {
    /** Bed movement history for an admission. */
    function hms_inpatient_transfers($con, $admissionId)
    {
        if (!hms_table_exists($con, 'inpatient_transfers')) {
            return array();
        }
        return hms_fetch_all(
            $con,
            'SELECT t.*, fb.bed_no AS from_bed, fr.room_no AS from_room,
                    tb.bed_no AS to_bed, tr.room_no AS to_room, tw.name AS to_ward
             FROM inpatient_transfers t
             LEFT JOIN beds fb ON fb.id = t.from_bed_id
             LEFT JOIN rooms fr ON fr.id = fb.room_id
             LEFT JOIN beds tb ON tb.id = t.to_bed_id
             LEFT JOIN rooms tr ON tr.id = tb.room_id
             LEFT JOIN wards tw ON tw.id = tr.ward_id
             WHERE t.admission_id = ?
             ORDER BY t.id DESC',
            'i',
            array((int) $admissionId)
        );
    }
}

if (!function_exists('hms_inpatient_bed_map')) {
    /** Every bed in a ward, with who is in it. Drives the bed map. */
    function hms_inpatient_bed_map($con, $wardId = 0)
    {
        if (!hms_table_exists($con, 'beds')) {
            return array();
        }

        $sql = 'SELECT b.id, b.bed_no, b.status, b.notes,
                       r.id AS room_id, r.room_no, r.room_type, r.daily_rate, r.status AS room_status,
                       w.id AS ward_id, w.name AS ward_name, w.status AS ward_status,
                       a.id AS admission_id, a.admission_no, a.admitted_at,
                       p.patient_number, p.first_name, p.last_name, p.age, p.gender
                FROM beds b
                JOIN rooms r ON r.id = b.room_id
                LEFT JOIN wards w ON w.id = r.ward_id
                LEFT JOIN admissions a ON a.bed_id = b.id AND a.status IN ("Admitted","Transferred")
                LEFT JOIN patients p ON p.id = a.patient_id';

        $types = '';
        $params = array();
        if ((int) $wardId > 0) {
            $sql .= ' WHERE w.id = ?';
            $types = 'i';
            $params = array((int) $wardId);
        }
        $sql .= ' ORDER BY w.name, r.room_no, b.bed_no';

        return hms_fetch_all($con, $sql, $types, $params);
    }
}

if (!function_exists('hms_inpatient_reconcile_beds')) {
    /**
     * Repair beds whose status disagrees with reality.
     *
     * Bed status is denormalised, so a crash mid-transfer or an admission edited
     * straight in the database can leave a bed marked Occupied with nobody in
     * it, or Available with a patient in it. Returns how many rows were fixed.
     */
    function hms_inpatient_reconcile_beds($con)
    {
        if (!hms_table_exists($con, 'beds') || !hms_table_exists($con, 'admissions')) {
            return 0;
        }

        $fixed = 0;

        /* Occupied but nobody is admitted there - and not deliberately closed. */
        $fixed += max(0, hms_execute(
            $con,
            'UPDATE beds b
                LEFT JOIN admissions a ON a.bed_id = b.id AND a.status IN ("Admitted","Transferred")
                SET b.status = "Available"
              WHERE b.status = "Occupied" AND a.id IS NULL',
            '',
            array()
        ));

        /* Somebody is admitted there but the bed does not say so. */
        $fixed += max(0, hms_execute(
            $con,
            'UPDATE beds b
                JOIN admissions a ON a.bed_id = b.id AND a.status IN ("Admitted","Transferred")
                SET b.status = "Occupied"
              WHERE b.status <> "Occupied"',
            '',
            array()
        ));

        /*
         * Bring admissions.ward_id back in line with the bed. Nothing reads it
         * for display any more, but reports and older screens still do, and a
         * stale value here is what made the same patient appear in two
         * different wards depending on which screen you looked at.
         */
        if (hms_column_exists($con, 'admissions', 'ward_id')) {
            $fixed += max(0, hms_execute(
                $con,
                'UPDATE admissions a
                    JOIN beds b ON b.id = a.bed_id
                    JOIN rooms r ON r.id = b.room_id
                    SET a.ward_id = r.ward_id
                  WHERE a.status IN ("Admitted","Transferred")
                    AND (a.ward_id IS NULL OR a.ward_id <> r.ward_id)',
                '',
                array()
            ));
        }

        return $fixed;
    }
}
