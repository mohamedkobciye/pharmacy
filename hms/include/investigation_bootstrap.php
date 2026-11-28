<?php
/**
 * Investigations and procedures: schema migration and catalogue bootstrap.
 *
 * The hospital orders five kinds of billable clinical work from one catalogue:
 *
 *   Laboratory      blood, urine, stool and swab tests
 *   Imaging         radiology - X-ray, CT, MRI, ultrasound, echo, PET
 *   Functional      ECG, EEG, spirometry and other physiological studies
 *   Interventional  biopsies, endoscopies, aspirations
 *   Procedure       therapeutic minor procedures - suturing, dressing, casts
 *
 * All five reuse the existing lab_tests / lab_requests / invoices chain so the
 * payment gate, the worklist and the reporting written for laboratory work
 * apply unchanged. A `modality` column is what separates them.
 *
 * Included from include/config.php after workflow_bootstrap.php.
 */

if (!function_exists('hms_investigation_modalities')) {
    /** The five modalities, in the order the doctor sees them. */
    function hms_investigation_modalities()
    {
        return array(
            'Laboratory' => array(
                'label' => 'Laboratory',
                'plural' => 'Laboratory tests',
                'icon' => 'bi-droplet-half',
                'blurb' => 'Blood, urine, stool and swab tests processed by the laboratory.'
            ),
            'Imaging' => array(
                'label' => 'Imaging (Radiology)',
                'plural' => 'Imaging studies',
                'icon' => 'bi-radioactive',
                'blurb' => 'X-ray, CT, MRI, ultrasound, echocardiography and PET.'
            ),
            'Functional' => array(
                'label' => 'Functional Tests',
                'plural' => 'Functional tests',
                'icon' => 'bi-activity',
                'blurb' => 'ECG, EEG, spirometry and other physiological studies.'
            ),
            'Interventional' => array(
                'label' => 'Interventional Tests',
                'plural' => 'Interventional tests',
                'icon' => 'bi-scissors',
                'blurb' => 'Biopsy, endoscopy, aspiration and other sampling procedures.'
            ),
            'Procedure' => array(
                'label' => 'Procedures',
                'plural' => 'Procedures',
                'icon' => 'bi-bandaid',
                'blurb' => 'Therapeutic procedures such as suturing, dressing, casts and catheterisation.'
            )
        );
    }
}

if (!function_exists('hms_investigation_modality_keys')) {
    function hms_investigation_modality_keys()
    {
        return array_keys(hms_investigation_modalities());
    }
}

if (!function_exists('hms_valid_modality')) {
    function hms_valid_modality($modality, $default = 'Laboratory')
    {
        $modality = (string) $modality;
        return in_array($modality, hms_investigation_modality_keys(), true) ? $modality : $default;
    }
}

if (!function_exists('hms_bootstrap_investigation_schema')) {
    function hms_bootstrap_investigation_schema($con)
    {
        if (!hms_table_exists($con, 'lab_tests') || !hms_table_exists($con, 'lab_categories')) {
            return;
        }

        $modalityEnum = 'ENUM("Laboratory","Imaging","Functional","Interventional","Procedure")';

        /* Categories and tests both carry the modality so the catalogue can be
           filtered without a join in the common case. */
        if (!hms_column_exists($con, 'lab_categories', 'modality')) {
            @mysqli_query($con, 'ALTER TABLE lab_categories ADD COLUMN modality ' . $modalityEnum . ' NOT NULL DEFAULT "Laboratory" AFTER name');
        }
        if (!hms_column_exists($con, 'lab_categories', 'sort_order')) {
            @mysqli_query($con, 'ALTER TABLE lab_categories ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER status');
        }

        if (!hms_column_exists($con, 'lab_tests', 'modality')) {
            @mysqli_query($con, 'ALTER TABLE lab_tests ADD COLUMN modality ' . $modalityEnum . ' NOT NULL DEFAULT "Laboratory" AFTER category_id');
        }
        if (!hms_column_exists($con, 'lab_tests', 'testing_period')) {
            @mysqli_query($con, 'ALTER TABLE lab_tests ADD COLUMN testing_period VARCHAR(120) NULL AFTER turnaround_time');
        }
        if (!hms_column_exists($con, 'lab_tests', 'prep_instructions')) {
            @mysqli_query($con, 'ALTER TABLE lab_tests ADD COLUMN prep_instructions TEXT NULL AFTER testing_period');
        }
        if (!hms_column_exists($con, 'lab_tests', 'sort_order')) {
            @mysqli_query($con, 'ALTER TABLE lab_tests ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER status');
        }

        /* A variant is a specific flavour of a test - "With contrast" on a CT,
           "PA and Lateral" on a chest X-ray. A NULL price means "same as the
           parent test"; a set price overrides it. */
        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS lab_test_variants (
          id INT NOT NULL AUTO_INCREMENT,
          test_id INT NOT NULL,
          name VARCHAR(160) NOT NULL,
          price DECIMAL(12,2) NULL DEFAULT NULL,
          turnaround_time VARCHAR(80) NULL,
          notes VARCHAR(255) NULL,
          sort_order INT NOT NULL DEFAULT 0,
          status ENUM("Active","Inactive") NOT NULL DEFAULT "Active",
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY(id),
          UNIQUE KEY uq_variant_test_name(test_id, name),
          KEY idx_variant_test(test_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        if (hms_table_exists($con, 'lab_requests')) {
            if (!hms_column_exists($con, 'lab_requests', 'variant_id')) {
                @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN variant_id INT NULL AFTER test_id');
            }
            if (!hms_column_exists($con, 'lab_requests', 'clinical_notes')) {
                @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN clinical_notes TEXT NULL AFTER priority');
            }
            /* Price is snapshotted at order time so a later catalogue price
               change never rewrites an invoice that was already quoted. */
            if (!hms_column_exists($con, 'lab_requests', 'unit_price')) {
                @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER clinical_notes');
            }
            if (!hms_index_exists($con, 'lab_requests', 'idx_request_variant')) {
                @mysqli_query($con, 'ALTER TABLE lab_requests ADD KEY idx_request_variant (variant_id)');
            }
            if (!hms_index_exists($con, 'lab_requests', 'idx_request_visit_status')) {
                @mysqli_query($con, 'ALTER TABLE lab_requests ADD KEY idx_request_visit_status (visit_id, status)');
            }
        }

        /* Invoice lines need a type per modality so billing reports can split
           imaging revenue from laboratory revenue. */
        if (hms_table_exists($con, 'invoice_items')) {
            @mysqli_query($con, 'ALTER TABLE invoice_items MODIFY COLUMN item_type ENUM("Consultation","Laboratory","Imaging","Functional","Interventional","Medicine","Admission","Procedure","Surgery","Other") NOT NULL');
        }

        /* Permissions so the module can be granted to custom roles. */
        if (hms_table_exists($con, 'permissions')) {
            $perms = array(
                array('Investigations', 'investigations', 'clinical'),
                array('Investigations - Order', 'investigations.order', 'clinical'),
                array('Investigations - Catalogue', 'investigations.catalog', 'clinical'),
                array('Investigation Payments', 'billing.investigations', 'billing')
            );
            foreach ($perms as $perm) {
                $name = mysqli_real_escape_string($con, $perm[0]);
                $slug = mysqli_real_escape_string($con, $perm[1]);
                $module = mysqli_real_escape_string($con, $perm[2]);
                @mysqli_query($con, "INSERT INTO permissions(name,slug,module) SELECT '$name','$slug','$module' WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='$slug')");
            }
            @mysqli_query($con, 'INSERT IGNORE INTO role_permissions(role_id, permission_id) SELECT r.id, p.id FROM roles r JOIN permissions p WHERE r.slug IN ("doctor","super-admin") AND p.slug IN ("investigations","investigations.order")');
            @mysqli_query($con, 'INSERT IGNORE INTO role_permissions(role_id, permission_id) SELECT r.id, p.id FROM roles r JOIN permissions p WHERE r.slug IN ("receptionist","super-admin") AND p.slug = "billing.investigations"');
            @mysqli_query($con, 'INSERT IGNORE INTO role_permissions(role_id, permission_id) SELECT r.id, p.id FROM roles r JOIN permissions p WHERE r.slug IN ("super-admin","laboratory-technician") AND p.slug = "investigations.catalog"');
        }
    }
}

try {
    hms_bootstrap_investigation_schema($con);
} catch (Throwable $e) {
    if (function_exists('error_log')) {
        error_log('[HMS] Investigation schema bootstrap deferred: ' . $e->getMessage());
    }
}

if (!function_exists('hms_seed_catalog_category')) {
    /** Create or refresh one catalogue category and return its id. */
    function hms_seed_catalog_category($con, $modality, $name, $description, $sortOrder)
    {
        $row = hms_fetch_one($con, 'SELECT id FROM lab_categories WHERE name = ? LIMIT 1', 's', array($name));
        if ($row) {
            hms_execute(
                $con,
                'UPDATE lab_categories SET modality = ?, description = ?, sort_order = ?, status = "Active" WHERE id = ?',
                'ssii',
                array($modality, $description, (int) $sortOrder, (int) $row['id'])
            );
            return (int) $row['id'];
        }
        hms_execute(
            $con,
            'INSERT INTO lab_categories(name, modality, description, status, sort_order) VALUES(?, ?, ?, "Active", ?)',
            'sssi',
            array($name, $modality, $description, (int) $sortOrder)
        );
        return (int) mysqli_insert_id($con);
    }
}

if (!function_exists('hms_seed_catalog_test')) {
    /**
     * Create or refresh one catalogue entry.
     *
     * An existing price is never overwritten - once the hospital has typed a
     * real price into the admin catalogue, re-running the seed must not undo it.
     */
    function hms_seed_catalog_test($con, $categoryId, $modality, $test, $sortOrder)
    {
        $name = $test['name'];
        $existing = hms_fetch_one($con, 'SELECT id FROM lab_tests WHERE name = ? LIMIT 1', 's', array($name));

        if ($existing) {
            $testId = (int) $existing['id'];
            hms_execute(
                $con,
                'UPDATE lab_tests
                    SET category_id = ?, modality = ?, sample_type = ?, specimen_container = ?,
                        turnaround_time = ?, testing_period = ?, clinical_use = ?, normal_range = ?,
                        prep_instructions = ?, sort_order = ?, status = "Active"
                  WHERE id = ?',
                'issssssssii',
                array(
                    $categoryId, $modality, $test['sample'], $test['container'],
                    $test['tat'], $test['period'], $test['use'], $test['range'],
                    $test['prep'], (int) $sortOrder, $testId
                )
            );
        } else {
            hms_execute(
                $con,
                'INSERT INTO lab_tests(category_id, modality, name, price, sample_type, normal_range, status,
                                       clinical_use, specimen_container, turnaround_time, testing_period,
                                       prep_instructions, sort_order)
                 VALUES(?, ?, ?, ?, ?, ?, "Active", ?, ?, ?, ?, ?, ?)',
                'issdsssssssi',
                array(
                    $categoryId, $modality, $name, (float) $test['price'], $test['sample'], $test['range'],
                    $test['use'], $test['container'], $test['tat'], $test['period'],
                    $test['prep'], (int) $sortOrder
                )
            );
            $testId = (int) mysqli_insert_id($con);
        }

        $order = 0;
        foreach ($test['variants'] as $variant) {
            $order += 10;
            $variantName = $variant[0];
            $variantPrice = ($variant[1] === null) ? null : (float) $variant[1];
            $variantNotes = isset($variant[2]) ? (string) $variant[2] : '';

            $existingVariant = hms_fetch_one(
                $con,
                'SELECT id FROM lab_test_variants WHERE test_id = ? AND name = ? LIMIT 1',
                'is',
                array($testId, $variantName)
            );
            if ($existingVariant) {
                hms_execute(
                    $con,
                    'UPDATE lab_test_variants SET notes = ?, sort_order = ?, status = "Active" WHERE id = ?',
                    'sii',
                    array($variantNotes, $order, (int) $existingVariant['id'])
                );
                continue;
            }

            if ($variantPrice === null) {
                hms_execute(
                    $con,
                    'INSERT INTO lab_test_variants(test_id, name, price, notes, sort_order, status) VALUES(?, ?, NULL, ?, ?, "Active")',
                    'issi',
                    array($testId, $variantName, $variantNotes, $order)
                );
            } else {
                hms_execute(
                    $con,
                    'INSERT INTO lab_test_variants(test_id, name, price, notes, sort_order, status) VALUES(?, ?, ?, ?, ?, "Active")',
                    'isdsi',
                    array($testId, $variantName, $variantPrice, $variantNotes, $order)
                );
            }
        }

        return $testId;
    }
}

if (!function_exists('hms_seed_investigation_catalog')) {
    function hms_seed_investigation_catalog($con)
    {
        require_once __DIR__ . '/investigation_catalog_data.php';

        $catalog = hms_investigation_catalog_data();
        $categoryOrder = 0;

        foreach ($catalog as $modality => $categories) {
            foreach ($categories as $categoryName => $category) {
                $categoryOrder += 10;
                $categoryId = hms_seed_catalog_category($con, $modality, $categoryName, $category['description'], $categoryOrder);

                $testOrder = 0;
                foreach ($category['tests'] as $test) {
                    $testOrder += 10;
                    $test = array_merge(array(
                        'name' => '',
                        'price' => 0.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => 'Not set',
                        'period' => 'Not set',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ), $test);
                    hms_seed_catalog_test($con, $categoryId, $modality, $test, $testOrder);
                }
            }
        }
    }
}

if (!function_exists('hms_run_investigation_migration')) {
    function hms_run_investigation_migration($con)
    {
        if (!hms_table_exists($con, 'hms_schema_migrations')) {
            return;
        }
        $version = '20260829_investigations_catalog';
        $done = (int) hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version = ?', 's', array($version));
        if ($done > 0) {
            return;
        }

        require_once __DIR__ . '/investigation_catalog_data.php';

        /* The hospital supplied its own laboratory price list, so the tests the
           demo data shipped with are cleared out rather than left to confuse the
           dropdown. Anything the hospital's own list also names is kept and
           simply re-pointed at its new category by the seed below. */
        $keep = hms_investigation_catalog_names();
        $placeholders = implode(',', array_fill(0, count($keep), '?'));
        $types = str_repeat('s', count($keep));

        $stale = hms_fetch_all(
            $con,
            'SELECT id, name FROM lab_tests WHERE name NOT IN (' . $placeholders . ')',
            $types,
            $keep
        );

        $deleted = 0;
        $retired = 0;
        foreach ($stale as $row) {
            $testId = (int) $row['id'];

            /*
             * lab_requests.test_id is a foreign key onto lab_tests, so a demo
             * test that a patient was actually tested for cannot be deleted -
             * the database refuses, and on a live system that refusal was taking
             * every page down with it.
             *
             * A test with history is therefore retired instead of deleted: it
             * disappears from every ordering dropdown exactly as a deletion
             * would, but the patient's old result still resolves to a test name
             * instead of becoming an orphan row. Only tests nobody has ever been
             * sent for are actually removed.
             */
            $referenced = (int) hms_scalar(
                $con,
                'SELECT COUNT(*) FROM lab_requests WHERE test_id = ?',
                'i',
                array($testId)
            );

            if ($referenced > 0) {
                hms_execute($con, 'UPDATE lab_tests SET status = "Inactive" WHERE id = ?', 'i', array($testId));
                $retired++;
                continue;
            }

            try {
                hms_execute($con, 'DELETE FROM lab_test_variants WHERE test_id = ?', 'i', array($testId));
                hms_execute($con, 'DELETE FROM lab_tests WHERE id = ?', 'i', array($testId));
                $deleted++;
            } catch (Throwable $e) {
                /* Some other constraint this code cannot see. Retire it rather
                   than let one catalogue row break the whole installation. */
                try {
                    hms_execute($con, 'UPDATE lab_tests SET status = "Inactive" WHERE id = ?', 'i', array($testId));
                    $retired++;
                } catch (Throwable $inner) {
                    /* Nothing further to try; leave the row alone. */
                }
            }
        }

        /*
         * A handful of the hospital's tests share a name with the old demo data
         * (ESR, HbA1c, Urea, Creatinine, Lipid Profile, Widal, TSH, LH, FSH).
         * The seed below deliberately never overwrites a price, so without this
         * reset those tests would silently keep a made-up demo figure and a
         * patient would be billed a price nobody at the hospital ever set. The
         * supplied price list is blank, so every laboratory test starts at zero
         * and has to be priced in the admin catalogue on purpose. This runs
         * once, inside the migration, so real prices are never touched later.
         */
        hms_execute(
            $con,
            'UPDATE lab_tests SET price = 0.00 WHERE modality = "Laboratory" AND name IN (' . $placeholders . ')',
            $types,
            $keep
        );

        hms_seed_investigation_catalog($con);

        /* Categories left empty by the clean-up above. */
        try {
            hms_execute($con, 'DELETE FROM lab_categories WHERE id NOT IN (SELECT DISTINCT category_id FROM lab_tests WHERE category_id IS NOT NULL)', '', array());
        } catch (Throwable $e) {
            /* Harmless if it fails: an empty category is untidy, not broken. */
        }

        hms_execute(
            $con,
            'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES(?, ?)',
            'ss',
            array(
                $version,
                'Investigations and procedures: modality catalogue, variants, ordering and billing'
                    . ' (' . $deleted . ' demo tests removed, ' . $retired . ' retired because they had patient history)'
            )
        );
    }
}

/*
 * Bootstrap must never be able to take the hospital offline.
 *
 * This file runs on every single request, so an unexpected database condition
 * here - a foreign key that only exists on some installations, a permission,
 * a half-applied schema - would otherwise turn one bad row into a completely
 * unusable system. If it fails, the migration simply is not marked as done and
 * is retried on the next request; the rest of the application carries on.
 */
try {
    /* The pharmacy edition has no investigation catalogue to seed. */
    if (!function_exists('hms_clinical_enabled') || hms_clinical_enabled()) {
        hms_run_investigation_migration($con);
    }
} catch (Throwable $e) {
    if (function_exists('error_log')) {
        error_log('[HMS] Investigation catalogue migration deferred: ' . $e->getMessage());
    }
}
