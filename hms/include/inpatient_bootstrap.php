<?php
/**
 * Inpatient: ward structure bootstrap.
 *
 * The physical hospital - wards, the rooms in them, the beds in those rooms -
 * shipped empty apart from a placeholder "General Ward" with no rooms at all,
 * which meant every occupancy figure was zero and no patient could be given a
 * bed. This seeds the four inpatient wards with a starter floor plan the nurse
 * can then rename, extend or cut down on the Wards screen.
 *
 * Included from include/config.php.
 */

if (!function_exists('hms_inpatient_ward_seed')) {
    /**
     * The starter floor plan.
     *
     * rooms is a list of array(room_no, room_type, number of beds). Bed numbers
     * are derived from the room number, so Room S-101 holds S-101-1 to S-101-4.
     */
    function hms_inpatient_ward_seed()
    {
        return array(
            array(
                'name' => 'Surgical Ward',
                'code' => 'SUR',
                'gender_type' => 'Mixed',
                'floor' => 'First Floor',
                'rooms' => array(
                    array('S-101', 'General', 4),
                    array('S-102', 'General', 4),
                    array('S-103', 'Semi-Private', 2),
                    array('S-104', 'Private', 1)
                )
            ),
            array(
                'name' => 'Medical Ward',
                'code' => 'MED',
                'gender_type' => 'Mixed',
                'floor' => 'First Floor',
                'rooms' => array(
                    array('M-201', 'General', 4),
                    array('M-202', 'General', 4),
                    array('M-203', 'Semi-Private', 2),
                    array('M-204', 'Private', 1)
                )
            ),
            array(
                'name' => 'Ob/Gyn Ward',
                'code' => 'OBG',
                'gender_type' => 'Female',
                'floor' => 'Second Floor',
                'rooms' => array(
                    array('O-301', 'Maternity', 4),
                    array('O-302', 'Maternity', 4),
                    array('O-303', 'Private', 1),
                    array('O-304', 'Labour', 2)
                )
            ),
            array(
                'name' => 'ICU',
                'code' => 'ICU',
                'gender_type' => 'Mixed',
                'floor' => 'Second Floor',
                'rooms' => array(
                    array('ICU-1', 'Intensive Care', 3),
                    array('ICU-2', 'Intensive Care', 3),
                    array('ICU-3', 'Isolation', 2)
                )
            )
        );
    }
}

if (!function_exists('hms_bootstrap_inpatient_schema')) {
    function hms_bootstrap_inpatient_schema($con)
    {
        /* Vitals the paper observation chart has but the table did not. */
        if (hms_table_exists($con, 'nurse_notes')) {
            $columns = array(
                'respiration' => 'ALTER TABLE nurse_notes ADD COLUMN respiration VARCHAR(40) NULL AFTER pulse',
                'spo2' => 'ALTER TABLE nurse_notes ADD COLUMN spo2 VARCHAR(40) NULL AFTER respiration',
                'pain_score' => 'ALTER TABLE nurse_notes ADD COLUMN pain_score VARCHAR(20) NULL AFTER spo2'
            );
            foreach ($columns as $column => $sql) {
                if (!hms_column_exists($con, 'nurse_notes', $column)) {
                    @mysqli_query($con, $sql);
                }
            }
        }

        /* Rooms belong to a ward and can be taken out of service. */
        if (hms_table_exists($con, 'rooms')) {
            if (!hms_column_exists($con, 'rooms', 'ward_id')) {
                @mysqli_query($con, 'ALTER TABLE rooms ADD COLUMN ward_id INT NULL AFTER id');
            }
            if (!hms_column_exists($con, 'rooms', 'notes')) {
                @mysqli_query($con, 'ALTER TABLE rooms ADD COLUMN notes VARCHAR(255) NULL AFTER status');
            }
        }

        if (hms_table_exists($con, 'beds') && !hms_column_exists($con, 'beds', 'notes')) {
            @mysqli_query($con, 'ALTER TABLE beds ADD COLUMN notes VARCHAR(255) NULL AFTER status');
        }

        if (hms_table_exists($con, 'permissions')) {
            $perms = array(
                array('Ward Management', 'inpatient.wards', 'inpatient'),
                array('Bed Management', 'inpatient.beds', 'inpatient'),
                array('Inpatient Discharge', 'inpatient.discharge', 'inpatient'),
                array('Medication Administration', 'nursing.medication', 'inpatient')
            );
            foreach ($perms as $perm) {
                $name = mysqli_real_escape_string($con, $perm[0]);
                $slug = mysqli_real_escape_string($con, $perm[1]);
                $module = mysqli_real_escape_string($con, $perm[2]);
                @mysqli_query($con, "INSERT INTO permissions(name,slug,module) SELECT '$name','$slug','$module' WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='$slug')");
            }
            @mysqli_query($con, 'INSERT IGNORE INTO role_permissions(role_id, permission_id) SELECT r.id, p.id FROM roles r JOIN permissions p WHERE r.slug IN ("nurse","super-admin") AND p.slug IN ("inpatient.wards","inpatient.beds","inpatient.discharge","nursing.medication")');
        }
    }
}

try {
    hms_bootstrap_inpatient_schema($con);
} catch (Throwable $e) {
    if (function_exists('error_log')) {
        error_log('[HMS] Inpatient schema bootstrap deferred: ' . $e->getMessage());
    }
}

if (!function_exists('hms_seed_inpatient_structure')) {
    function hms_seed_inpatient_structure($con)
    {
        if (!hms_table_exists($con, 'wards') || !hms_table_exists($con, 'rooms') || !hms_table_exists($con, 'beds')) {
            return array(0, 0, 0);
        }

        $wardCount = 0;
        $roomCount = 0;
        $bedCount = 0;

        foreach (hms_inpatient_ward_seed() as $ward) {
            $existing = hms_fetch_one($con, 'SELECT id FROM wards WHERE name = ? OR code = ? LIMIT 1', 'ss', array($ward['name'], $ward['code']));
            if ($existing) {
                $wardId = (int) $existing['id'];
                hms_execute(
                    $con,
                    'UPDATE wards SET name = ?, code = ?, gender_type = ?, floor = ?, status = "Active" WHERE id = ?',
                    'ssssi',
                    array($ward['name'], $ward['code'], $ward['gender_type'], $ward['floor'], $wardId)
                );
            } else {
                hms_execute(
                    $con,
                    'INSERT INTO wards(name, code, gender_type, floor, status) VALUES(?, ?, ?, ?, "Active")',
                    'ssss',
                    array($ward['name'], $ward['code'], $ward['gender_type'], $ward['floor'])
                );
                $wardId = (int) mysqli_insert_id($con);
                $wardCount++;
            }

            foreach ($ward['rooms'] as $room) {
                list($roomNo, $roomType, $beds) = $room;

                $existingRoom = hms_fetch_one($con, 'SELECT id FROM rooms WHERE room_no = ? LIMIT 1', 's', array($roomNo));
                if ($existingRoom) {
                    $roomId = (int) $existingRoom['id'];
                    /* Daily rate is the hospital's to set, so it is never
                       overwritten once someone has entered one. */
                    hms_execute(
                        $con,
                        'UPDATE rooms SET ward_id = ?, room_type = ?, floor = ?, status = "Active" WHERE id = ?',
                        'issi',
                        array($wardId, $roomType, $ward['floor'], $roomId)
                    );
                } else {
                    hms_execute(
                        $con,
                        'INSERT INTO rooms(ward_id, room_no, room_type, floor, daily_rate, status) VALUES(?, ?, ?, ?, 0.00, "Active")',
                        'isss',
                        array($wardId, $roomNo, $roomType, $ward['floor'])
                    );
                    $roomId = (int) mysqli_insert_id($con);
                    $roomCount++;
                }

                for ($i = 1; $i <= $beds; $i++) {
                    $bedNo = $roomNo . '-' . $i;
                    $existingBed = hms_fetch_one($con, 'SELECT id FROM beds WHERE room_id = ? AND bed_no = ? LIMIT 1', 'is', array($roomId, $bedNo));
                    if ($existingBed) {
                        continue;
                    }
                    hms_execute(
                        $con,
                        'INSERT INTO beds(room_id, bed_no, status) VALUES(?, ?, "Available")',
                        'is',
                        array($roomId, $bedNo)
                    );
                    $bedCount++;
                }
            }
        }

        return array($wardCount, $roomCount, $bedCount);
    }
}

if (!function_exists('hms_run_inpatient_migration')) {
    function hms_run_inpatient_migration($con)
    {
        if (!hms_table_exists($con, 'hms_schema_migrations') || !hms_table_exists($con, 'wards')) {
            return;
        }
        /* The clinic edition has no wards, rooms or beds to seed. */
        if (function_exists('hms_inpatient_enabled') && !hms_inpatient_enabled()) {
            return;
        }
        $version = '20260829_inpatient_ward_structure';
        $done = (int) hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version = ?', 's', array($version));
        if ($done > 0) {
            return;
        }

        list($wards, $rooms, $beds) = hms_seed_inpatient_structure($con);

        /*
         * The placeholder "General Ward" the earlier bootstrap created has no
         * rooms and no beds. Retire it, but only if nobody was ever admitted to
         * it - an empty ward is clutter, a ward with history is a record.
         */
        try {
            $placeholder = hms_fetch_one($con, 'SELECT id FROM wards WHERE code = "GW" LIMIT 1');
            if ($placeholder) {
                $wardId = (int) $placeholder['id'];
                $roomCount = (int) hms_scalar($con, 'SELECT COUNT(*) FROM rooms WHERE ward_id = ?', 'i', array($wardId));
                $admissionCount = (int) hms_scalar($con, 'SELECT COUNT(*) FROM admissions WHERE ward_id = ?', 'i', array($wardId));
                if ($roomCount === 0 && $admissionCount === 0) {
                    hms_execute($con, 'UPDATE wards SET status = "Inactive" WHERE id = ?', 'i', array($wardId));
                }
            }
        } catch (Throwable $e) {
            /* Cosmetic only. */
        }

        /* Any room created before wards existed would otherwise be invisible on
           the ward screens; park it in the first active ward so it can be moved. */
        try {
            $orphans = (int) hms_scalar($con, 'SELECT COUNT(*) FROM rooms WHERE ward_id IS NULL');
            if ($orphans > 0) {
                $first = hms_fetch_one($con, 'SELECT id FROM wards WHERE status = "Active" ORDER BY id LIMIT 1');
                if ($first) {
                    hms_execute($con, 'UPDATE rooms SET ward_id = ? WHERE ward_id IS NULL', 'i', array((int) $first['id']));
                }
            }
        } catch (Throwable $e) {
            /* Cosmetic only. */
        }

        hms_execute(
            $con,
            'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES(?, ?)',
            'ss',
            array(
                $version,
                'Inpatient ward structure: ' . $wards . ' wards, ' . $rooms . ' rooms and ' . $beds . ' beds seeded for the nurse module'
            )
        );
    }
}

/* Bootstrap must never be able to take the hospital offline. */
try {
    hms_run_inpatient_migration($con);
} catch (Throwable $e) {
    if (function_exists('error_log')) {
        error_log('[HMS] Inpatient ward migration deferred: ' . $e->getMessage());
    }
}
