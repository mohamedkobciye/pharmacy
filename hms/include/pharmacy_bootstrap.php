<?php
/**
 * Pharmacy: schema migration and price-list bootstrap.
 *
 * The hospital's Pharmacy Price List is the authoritative product catalogue.
 * It arrived with names, strengths and dosage forms but a blank Price column,
 * so everything is seeded at 0.00 and the pharmacy prices it on the Price List
 * screen. Nothing unpriced can be billed.
 *
 * Included from include/config.php.
 */

if (!function_exists('hms_bootstrap_pharmacy_schema')) {
    function hms_bootstrap_pharmacy_schema($con)
    {
        if (!hms_table_exists($con, 'medicines')) {
            return;
        }

        /* The price list identifies a product by its code, not its name - the
           same name appears at several strengths (Syringes 22G / 23G). The code
           is what makes the seed idempotent. */
        if (!hms_column_exists($con, 'medicines', 'code')) {
            @mysqli_query($con, 'ALTER TABLE medicines ADD COLUMN code VARCHAR(40) NULL AFTER id');
        }
        if (!hms_column_exists($con, 'medicines', 'strength')) {
            @mysqli_query($con, 'ALTER TABLE medicines ADD COLUMN strength VARCHAR(80) NULL AFTER generic_name');
        }
        if (!hms_column_exists($con, 'medicines', 'form')) {
            @mysqli_query($con, 'ALTER TABLE medicines ADD COLUMN form VARCHAR(60) NULL AFTER strength');
        }
        if (!hms_column_exists($con, 'medicines', 'sort_order')) {
            @mysqli_query($con, 'ALTER TABLE medicines ADD COLUMN sort_order INT NOT NULL DEFAULT 0 AFTER status');
        }
        if (!hms_index_exists($con, 'medicines', 'uq_medicine_code')) {
            /* Unique but nullable, so medicines added by hand without a code are
               still allowed. Wrapped because a duplicate code in existing data
               would otherwise abort the request. */
            try {
                hms_execute($con, 'ALTER TABLE medicines ADD UNIQUE KEY uq_medicine_code (code)', '', array());
            } catch (Throwable $e) {
                /* Leave the index off rather than fail the page; the seed still
                   matches on code, it just cannot rely on the database for it. */
            }
        }

        /* A prescription is now billed by the pharmacy rather than by the
           doctor, so it arrives with no invoice attached. */
        if (hms_table_exists($con, 'prescriptions') && hms_column_exists($con, 'prescriptions', 'invoice_id')) {
            @mysqli_query($con, 'ALTER TABLE prescriptions MODIFY COLUMN invoice_id INT NULL');
        }

        /* What the pharmacy actually decided to charge for a line, which can
           differ from the prescribed quantity once stock and pack sizes are
           taken into account. */
        if (hms_table_exists($con, 'prescription_items')) {
            if (!hms_column_exists($con, 'prescription_items', 'billed_quantity')) {
                @mysqli_query($con, 'ALTER TABLE prescription_items ADD COLUMN billed_quantity INT NULL AFTER quantity');
            }
            if (!hms_column_exists($con, 'prescription_items', 'unit_price')) {
                @mysqli_query($con, 'ALTER TABLE prescription_items ADD COLUMN unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER billed_quantity');
            }
        }

        if (hms_table_exists($con, 'permissions')) {
            $perms = array(
                array('Pharmacy Price List', 'pharmacy.price_list', 'pharmacy'),
                array('Pharmacy Billing', 'pharmacy.billing', 'pharmacy'),
                array('Admission Payments', 'billing.admissions', 'billing')
            );
            foreach ($perms as $perm) {
                $name = mysqli_real_escape_string($con, $perm[0]);
                $slug = mysqli_real_escape_string($con, $perm[1]);
                $module = mysqli_real_escape_string($con, $perm[2]);
                @mysqli_query($con, "INSERT INTO permissions(name,slug,module) SELECT '$name','$slug','$module' WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='$slug')");
            }
            @mysqli_query($con, 'INSERT IGNORE INTO role_permissions(role_id, permission_id) SELECT r.id, p.id FROM roles r JOIN permissions p WHERE r.slug IN ("pharmacist","super-admin") AND p.slug IN ("pharmacy.price_list","pharmacy.billing")');
            @mysqli_query($con, 'INSERT IGNORE INTO role_permissions(role_id, permission_id) SELECT r.id, p.id FROM roles r JOIN permissions p WHERE r.slug IN ("receptionist","super-admin") AND p.slug = "billing.admissions"');
        }
    }
}

try {
    hms_bootstrap_pharmacy_schema($con);
} catch (Throwable $e) {
    if (function_exists('error_log')) {
        error_log('[HMS] Pharmacy schema bootstrap deferred: ' . $e->getMessage());
    }
}

if (!function_exists('hms_seed_pharmacy_catalog')) {
    function hms_seed_pharmacy_catalog($con)
    {
        require_once __DIR__ . '/pharmacy_catalog_data.php';

        $hasCode = hms_column_exists($con, 'medicines', 'code');
        $order = 0;

        foreach (hms_pharmacy_catalog_data() as $categoryName => $category) {
            $categoryId = null;
            if (hms_table_exists($con, 'medicine_categories')) {
                $row = hms_fetch_one($con, 'SELECT id FROM medicine_categories WHERE name = ? LIMIT 1', 's', array($categoryName));
                if ($row) {
                    $categoryId = (int) $row['id'];
                } else {
                    hms_execute(
                        $con,
                        'INSERT INTO medicine_categories(name, description) VALUES(?, ?)',
                        'ss',
                        array($categoryName, $category['description'])
                    );
                    $categoryId = (int) mysqli_insert_id($con);
                }
            }

            foreach ($category['items'] as $item) {
                $order += 10;

                $existing = null;
                if ($hasCode) {
                    $existing = hms_fetch_one($con, 'SELECT id FROM medicines WHERE code = ? LIMIT 1', 's', array($item['code']));
                }
                if (!$existing) {
                    /*
                     * Fall back to name+strength so a product the pharmacy added
                     * by hand before the price list was loaded is adopted rather
                     * than duplicated.
                     *
                     * Restricted to rows that do not already carry a code, which
                     * matters more than it looks: MySQL compares strings without
                     * regard to case, so "Ciprofloxacin 500mg" (code 045) and
                     * "Ciprofloxacin 500MG" (code 046) look identical here. Without
                     * this guard 046 overwrote 045 instead of inserting, and the
                     * catalogue quietly came out one product short.
                     */
                    $existing = hms_fetch_one(
                        $con,
                        'SELECT id FROM medicines
                          WHERE name = ? AND COALESCE(strength, "") = ?
                            AND (code IS NULL OR code = "")
                          LIMIT 1',
                        'ss',
                        array($item['name'], $item['strength'])
                    );
                }

                if ($existing) {
                    /* Price and stock are the pharmacy's to own - never
                       overwritten by a re-seed. */
                    hms_execute(
                        $con,
                        'UPDATE medicines
                            SET code = ?, name = ?, strength = ?, form = ?, unit = COALESCE(NULLIF(unit, ""), ?),
                                category_id = ?, sort_order = ?, status = "Active"
                          WHERE id = ?',
                        'sssssiii',
                        array($item['code'], $item['name'], $item['strength'], $item['form'], $item['unit'], $categoryId, $order, (int) $existing['id'])
                    );
                    continue;
                }

                hms_execute(
                    $con,
                    'INSERT INTO medicines(code, category_id, name, strength, form, unit, purchase_price, sale_price,
                                           stock_quantity, reorder_level, status, sort_order)
                     VALUES(?, ?, ?, ?, ?, ?, 0.00, 0.00, 0, 10, "Active", ?)',
                    'sissssi',
                    array($item['code'], $categoryId, $item['name'], $item['strength'], $item['form'], $item['unit'], $order)
                );
            }
        }
    }
}

if (!function_exists('hms_run_pharmacy_migration')) {
    function hms_run_pharmacy_migration($con)
    {
        if (!hms_table_exists($con, 'hms_schema_migrations') || !hms_table_exists($con, 'medicines')) {
            return;
        }
        $version = '20260829_pharmacy_price_list';
        $done = (int) hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version = ?', 's', array($version));
        if ($done > 0) {
            return;
        }

        require_once __DIR__ . '/pharmacy_catalog_data.php';

        hms_seed_pharmacy_catalog($con);

        /*
         * The demo medicines the system shipped with are retired rather than
         * deleted: prescription_items points at them, so a patient's dispensing
         * history would lose its medicine name. Retiring hides them from every
         * prescribing and billing dropdown, which is the point.
         */
        $codes = hms_pharmacy_catalog_codes();
        $placeholders = implode(',', array_fill(0, count($codes), '?'));
        $types = str_repeat('s', count($codes));

        $retired = 0;
        try {
            /* Counted with a SELECT rather than mysqli_affected_rows(), which
               reports -1 once the prepared statement behind hms_execute() has
               been closed. */
            $retired = (int) hms_scalar(
                $con,
                'SELECT COUNT(*) FROM medicines
                  WHERE status = "Active" AND (code IS NULL OR code NOT IN (' . $placeholders . '))',
                $types,
                $codes
            );
            hms_execute(
                $con,
                'UPDATE medicines SET status = "Inactive"
                  WHERE (code IS NULL OR code NOT IN (' . $placeholders . '))',
                $types,
                $codes
            );
        } catch (Throwable $e) {
            /* Not fatal: the worst case is that the demo medicines stay
               visible, which is untidy rather than dangerous. */
        }

        hms_execute(
            $con,
            'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES(?, ?)',
            'ss',
            array(
                $version,
                'Pharmacy price list: ' . count($codes) . ' products seeded unpriced, '
                    . $retired . ' demo medicines retired, billing moved to the pharmacy'
            )
        );
    }
}

/* Bootstrap must never be able to take the hospital offline - see the same
   guard in investigation_bootstrap.php. */
try {
    hms_run_pharmacy_migration($con);
} catch (Throwable $e) {
    if (function_exists('error_log')) {
        error_log('[HMS] Pharmacy catalogue migration deferred: ' . $e->getMessage());
    }
}
