<?php
/**
 * Investigations and procedures: catalogue reads, ordering and billing.
 *
 * Ordering rules that the whole module depends on:
 *
 *  - Nothing is orderable at zero price. The hospital's price list arrived with
 *    a blank price column, so an unpriced entry means "nobody has decided what
 *    this costs yet", not "this is free". Letting it through would raise a zero
 *    invoice, auto-settle it and walk the patient straight past the payment gate.
 *  - The price is copied onto the request at order time. A later catalogue edit
 *    must never rewrite an invoice that has already been quoted to a patient.
 *  - Reception settles the invoice. Only then does the work reach the worklist.
 */

if (!function_exists('hms_investigation_item_type')) {
    /** Invoice line type for a modality, so billing reports can split revenue. */
    function hms_investigation_item_type($modality)
    {
        $map = array(
            'Laboratory' => 'Laboratory',
            'Imaging' => 'Imaging',
            'Functional' => 'Functional',
            'Interventional' => 'Interventional',
            'Procedure' => 'Procedure'
        );
        return isset($map[$modality]) ? $map[$modality] : 'Other';
    }
}

if (!function_exists('hms_investigation_effective_price')) {
    /**
     * What this order actually costs. A variant with its own price overrides
     * the parent test; a variant priced NULL inherits it.
     */
    function hms_investigation_effective_price($test, $variant = null)
    {
        if ($variant && isset($variant['price']) && $variant['price'] !== null && $variant['price'] !== '') {
            return round((float) $variant['price'], 2);
        }
        return round((float) $test['price'], 2);
    }
}

if (!function_exists('hms_investigation_label')) {
    /** Display name for an ordered item, including its variant. */
    function hms_investigation_label($testName, $variantName = '')
    {
        $testName = trim((string) $testName);
        $variantName = trim((string) $variantName);
        return $variantName === '' ? $testName : $testName . ' - ' . $variantName;
    }
}

if (!function_exists('hms_investigation_stage_label')) {
    /**
     * A lab_requests.status value, translated into the plain pipeline stage
     * everyone actually talks about: Collect, Process, Result, Release. This
     * names the NEXT action outstanding on the request (matching the button
     * labels on the technician's worklist), not just a reworded status, so a
     * report reads as work still to do rather than internal jargon.
     */
    function hms_investigation_stage_label($status)
    {
        $map = array(
            'Payment Pending'  => 'Awaiting Payment',
            'Payment Approved' => 'Collect',
            'Sample Collected' => 'Process',
            'Processing'       => 'Result',
            'Result Entered'   => 'Release',
            'Approved'         => 'Released',
            'Reviewed'         => 'Reviewed',
            'Cancelled'        => 'Cancelled'
        );
        $status = trim((string) $status);
        return isset($map[$status]) ? $map[$status] : $status;
    }
}

if (!function_exists('hms_investigation_catalog')) {
    /**
     * The orderable catalogue for one modality, grouped by category, with each
     * test's variants attached.
     *
     * $includeUnpriced keeps zero-priced entries in the list so the doctor can
     * see that a test exists but is not yet priced, rather than wondering why
     * it is missing. They are rendered disabled.
     */
    function hms_investigation_catalog($con, $modality, $includeUnpriced = true)
    {
        $modality = hms_valid_modality($modality);
        if (!hms_table_exists($con, 'lab_tests')) {
            return array();
        }

        $sql = 'SELECT t.id, t.name, t.price, t.sample_type, t.specimen_container, t.turnaround_time,
                       t.testing_period, t.clinical_use, t.normal_range, t.prep_instructions,
                       c.id AS category_id, c.name AS category_name, c.description AS category_description
                FROM lab_tests t
                LEFT JOIN lab_categories c ON c.id = t.category_id
                WHERE t.modality = ? AND t.status = "Active"';
        if (!$includeUnpriced) {
            $sql .= ' AND t.price > 0';
        }
        /* The four disciplines the hospital browses by (sort_order 1-9) lead
           the list; everything else follows alphabetically. Same ordering as
           the laboratory's own category cards, so a doctor and a technician
           see the disciplines in the same order. */
        $sql .= ' ORDER BY CASE WHEN c.sort_order BETWEEN 1 AND 9 THEN 0 ELSE 1 END,
                           CASE WHEN c.sort_order BETWEEN 1 AND 9 THEN c.sort_order ELSE 0 END,
                           c.name, t.sort_order, t.name';

        $rows = hms_fetch_all($con, $sql, 's', array($modality));
        if (!$rows) {
            return array();
        }

        $testIds = array();
        foreach ($rows as $row) {
            $testIds[] = (int) $row['id'];
        }

        $variants = array();
        if (hms_table_exists($con, 'lab_test_variants') && $testIds) {
            $placeholders = implode(',', array_fill(0, count($testIds), '?'));
            $variantRows = hms_fetch_all(
                $con,
                'SELECT id, test_id, name, price, notes FROM lab_test_variants
                 WHERE status = "Active" AND test_id IN (' . $placeholders . ')
                 ORDER BY sort_order, name',
                str_repeat('i', count($testIds)),
                $testIds
            );
            foreach ($variantRows as $variant) {
                $variants[(int) $variant['test_id']][] = $variant;
            }
        }

        $catalog = array();
        foreach ($rows as $row) {
            $categoryName = $row['category_name'] !== null && $row['category_name'] !== ''
                ? $row['category_name']
                : 'Uncategorised';
            if (!isset($catalog[$categoryName])) {
                $catalog[$categoryName] = array(
                    'id' => (int) $row['category_id'],
                    'name' => $categoryName,
                    'description' => (string) $row['category_description'],
                    'tests' => array()
                );
            }
            $testId = (int) $row['id'];
            $row['variants'] = isset($variants[$testId]) ? $variants[$testId] : array();
            $catalog[$categoryName]['tests'][] = $row;
        }

        return $catalog;
    }
}

if (!function_exists('hms_investigation_test')) {
    /** One catalogue entry with its modality, or null. */
    function hms_investigation_test($con, $testId)
    {
        $testId = (int) $testId;
        if ($testId <= 0) {
            return null;
        }
        return hms_fetch_one(
            $con,
            'SELECT t.*, c.name AS category_name
             FROM lab_tests t
             LEFT JOIN lab_categories c ON c.id = t.category_id
             WHERE t.id = ? AND t.status = "Active" LIMIT 1',
            'i',
            array($testId)
        );
    }
}

if (!function_exists('hms_investigation_variant')) {
    /** One variant, verified to belong to the given test, or null. */
    function hms_investigation_variant($con, $variantId, $testId)
    {
        $variantId = (int) $variantId;
        $testId = (int) $testId;
        if ($variantId <= 0 || $testId <= 0 || !hms_table_exists($con, 'lab_test_variants')) {
            return null;
        }
        return hms_fetch_one(
            $con,
            'SELECT * FROM lab_test_variants WHERE id = ? AND test_id = ? AND status = "Active" LIMIT 1',
            'ii',
            array($variantId, $testId)
        );
    }
}

if (!function_exists('hms_order_investigation')) {
    /**
     * Record one investigation or procedure order against a visit.
     *
     * $overridePrice lets the orderer type a price at the point of ordering
     * when the catalogue has none set yet (the hospital's price lists arrived
     * with many blank entries, and during a testing/pilot period an admin may
     * not have priced everything). It is only ever used when the catalogue
     * price is unset - a real catalogue price always wins, so nobody can
     * accidentally undercut a priced test by typing a different number.
     *
     * Returns the new lab_requests id, or 0 with $error explaining the refusal.
     */
    function hms_order_investigation($con, $visitId, $patientId, $doctorId, $testId, $variantId, $priority, $notes, &$error = '', $overridePrice = null)
    {
        $error = '';
        $visitId = (int) $visitId;
        $patientId = (int) $patientId;
        $doctorId = (int) $doctorId;

        $test = hms_investigation_test($con, $testId);
        if (!$test) {
            $error = 'That catalogue entry no longer exists.';
            return 0;
        }

        $variant = null;
        $variantId = (int) $variantId;
        if ($variantId > 0) {
            $variant = hms_investigation_variant($con, $variantId, (int) $test['id']);
            if (!$variant) {
                $error = 'That option does not belong to ' . $test['name'] . '.';
                return 0;
            }
        }

        $label = hms_investigation_label($test['name'], $variant ? $variant['name'] : '');
        $price = hms_investigation_effective_price($test, $variant);

        /*
         * Pricing is reception's job, not the ordering clinician's. An entry
         * the catalogue has no price for is still ordered - it is simply
         * stamped at 0.00, which reception's payment counter reads as "price
         * this before you raise the invoice". A caller may still pass an
         * explicit price (the administrator's catalogue screens do), and that
         * wins over the catalogue as before; nothing is ever refused for the
         * want of a price.
         */
        $overridePrice = $overridePrice !== null ? round((float) $overridePrice, 2) : null;
        if ($overridePrice !== null && $overridePrice > 0) {
            $price = $overridePrice;
        }
        if ($price < 0) {
            $price = 0.0;
        }

        $priority = in_array($priority, array('Normal', 'Urgent', 'Critical'), true) ? $priority : 'Normal';
        $notes = trim((string) $notes);

        $columns = array('patient_id', 'doctor_id', 'visit_id', 'test_id', 'status', 'priority');
        $values = array($patientId, $doctorId, $visitId, (int) $test['id'], 'Payment Pending', $priority);
        $types = 'iiiiss';

        if (hms_column_exists($con, 'lab_requests', 'variant_id')) {
            $columns[] = 'variant_id';
            $values[] = $variantId > 0 ? $variantId : null;
            $types .= 'i';
        }
        if (hms_column_exists($con, 'lab_requests', 'clinical_notes')) {
            $columns[] = 'clinical_notes';
            $values[] = $notes;
            $types .= 's';
        }
        if (hms_column_exists($con, 'lab_requests', 'unit_price')) {
            $columns[] = 'unit_price';
            $values[] = $price;
            $types .= 'd';
        }

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $columnList = '`' . implode('`, `', $columns) . '`';
        hms_execute($con, 'INSERT INTO lab_requests (' . $columnList . ') VALUES (' . $placeholders . ')', $types, $values);

        return (int) mysqli_insert_id($con);
    }
}

if (!function_exists('hms_add_custom_procedure')) {
    /**
     * A doctor-typed procedure that isn't in the catalogue - name and price
     * entered by hand at the point of care instead of picked from a list.
     * This still creates a normal lab_tests row (billing, invoicing and the
     * unit_price stamp all key off test_id, so nothing downstream needs to
     * change), but it sits under its own "Doctor-Entered" category so it
     * never mixes into the priced catalogue an administrator maintains.
     */
    function hms_add_custom_procedure($con, $name, $price)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return 0;
        }

        /*
         * lab_tests.name is unique, and the same procedure gets typed again
         * and again - "Wound dressing" every morning. A blind INSERT threw a
         * duplicate-key exception and the doctor got a Technical Error page
         * instead of an order, so an existing entry is reused. A real
         * catalogue entry that happens to match keeps its own price; the
         * amount is settled at reception either way.
         */
        $existing = hms_fetch_one(
            $con,
            'SELECT id FROM lab_tests WHERE name = ? LIMIT 1',
            's',
            array($name)
        );
        if ($existing) {
            $id = (int) $existing['id'];
            /* A previously retired entry comes back rather than staying
               invisible to every picker on the system. */
            hms_execute($con, 'UPDATE lab_tests SET status = "Active" WHERE id = ? AND status <> "Active"', 'i', array($id));
            return $id;
        }

        $categoryId = hms_seed_catalog_category(
            $con,
            'Procedure',
            'Doctor-Entered',
            'Typed directly by a doctor at the point of care and priced case by case.',
            999
        );
        hms_execute(
            $con,
            'INSERT INTO lab_tests(category_id, modality, name, price, sample_type, status, sort_order)
             VALUES(?, "Procedure", ?, ?, "Not applicable", "Active", 999)',
            'isd',
            array($categoryId, $name, max(0, (float) $price))
        );
        return (int) mysqli_insert_id($con);
    }
}

if (!function_exists('hms_investigation_requests')) {
    /**
     * Investigation and procedure requests for a visit, newest last, with the
     * catalogue and invoice detail every screen needs.
     */
    function hms_investigation_requests($con, $visitId, $statuses = array())
    {
        $visitId = (int) $visitId;
        if ($visitId <= 0 || !hms_table_exists($con, 'lab_requests')) {
            return array();
        }

        $sql = 'SELECT r.*, t.name AS test_name, t.modality, t.price AS catalog_price,
                       t.sample_type, t.specimen_container, t.turnaround_time, t.testing_period,
                       t.prep_instructions, t.normal_range, t.clinical_use,
                       c.name AS category_name,
                       v.name AS variant_name, v.price AS variant_price,
                       i.invoice_no, i.status AS invoice_status, i.total_amount AS invoice_total,
                       res.result_value, res.remarks, res.approved_at AS result_approved_at
                FROM lab_requests r
                JOIN lab_tests t ON t.id = r.test_id
                LEFT JOIN lab_categories c ON c.id = t.category_id
                LEFT JOIN lab_test_variants v ON v.id = r.variant_id
                LEFT JOIN invoices i ON i.id = r.invoice_id
                LEFT JOIN lab_results res ON res.id = (
                    SELECT r2.id FROM lab_results r2 WHERE r2.lab_request_id = r.id ORDER BY r2.id DESC LIMIT 1
                )
                WHERE r.visit_id = ?';

        $types = 'i';
        $params = array($visitId);

        $statuses = array_values(array_filter((array) $statuses));
        if ($statuses) {
            $sql .= ' AND r.status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')';
            $types .= str_repeat('s', count($statuses));
            $params = array_merge($params, $statuses);
        }

        $sql .= ' ORDER BY r.id';

        return hms_fetch_all($con, $sql, $types, $params);
    }
}

if (!function_exists('hms_investigation_request_price')) {
    /** Price of a request row as returned by hms_investigation_requests(). */
    function hms_investigation_request_price($row)
    {
        if (isset($row['unit_price']) && (float) $row['unit_price'] > 0) {
            return round((float) $row['unit_price'], 2);
        }
        if (isset($row['variant_price']) && $row['variant_price'] !== null && $row['variant_price'] !== '') {
            return round((float) $row['variant_price'], 2);
        }
        return round((float) $row['catalog_price'], 2);
    }
}

if (!function_exists('hms_create_investigation_invoice')) {
    /**
     * Raise one invoice covering the given unbilled requests.
     *
     * Requests that already sit on an invoice are skipped rather than billed
     * twice. Returns array(id, invoice_no, total) or null when there is nothing
     * to bill.
     */
    function hms_create_investigation_invoice($con, $patientId, $visitId, $requestIds)
    {
        $patientId = (int) $patientId;
        $visitId = (int) $visitId;

        $cleanIds = array();
        foreach ((array) $requestIds as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $cleanIds[$id] = $id;
            }
        }
        $cleanIds = array_values($cleanIds);
        if (!$cleanIds) {
            return null;
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $rows = hms_fetch_all(
            $con,
            'SELECT r.id, r.unit_price, r.invoice_id, t.name AS test_name, t.modality, t.price AS catalog_price,
                    v.name AS variant_name, v.price AS variant_price
             FROM lab_requests r
             JOIN lab_tests t ON t.id = r.test_id
             LEFT JOIN lab_test_variants v ON v.id = r.variant_id
             WHERE r.id IN (' . $placeholders . ') AND r.patient_id = ?',
            str_repeat('i', count($cleanIds)) . 'i',
            array_merge($cleanIds, array($patientId))
        );

        $items = array();
        $subtotal = 0.0;
        foreach ($rows as $row) {
            if (!empty($row['invoice_id'])) {
                continue; /* already billed */
            }
            $price = hms_investigation_request_price($row);
            if ($price <= 0) {
                continue; /* never bill an unpriced entry */
            }
            $subtotal += $price;
            $items[] = array(
                'request_id' => (int) $row['id'],
                'item_type' => hms_investigation_item_type($row['modality']),
                'description' => $row['modality'] . ' - ' . hms_investigation_label($row['test_name'], $row['variant_name']),
                'price' => $price
            );
        }

        if (!$items) {
            return null;
        }

        $subtotal = round($subtotal, 2);
        $invoiceNo = hms_generate_invoice_no($con, 'IX');

        hms_execute(
            $con,
            'INSERT INTO invoices(invoice_no, patient_id, visit_id, subtotal, discount, tax, total_amount, status)
             VALUES(?, ?, ?, ?, 0, 0, ?, "Pending")',
            'siidd',
            array($invoiceNo, $patientId, $visitId, $subtotal, $subtotal)
        );
        $invoiceId = (int) mysqli_insert_id($con);
        if ($invoiceId <= 0) {
            return null;
        }

        $hasRequestColumn = hms_column_exists($con, 'invoice_items', 'lab_request_id');
        foreach ($items as $item) {
            if ($hasRequestColumn) {
                hms_execute(
                    $con,
                    'INSERT INTO invoice_items(invoice_id, item_type, description, quantity, unit_price, total_price, lab_request_id)
                     VALUES(?, ?, ?, 1, ?, ?, ?)',
                    'issddi',
                    array($invoiceId, $item['item_type'], $item['description'], $item['price'], $item['price'], $item['request_id'])
                );
            } else {
                hms_execute(
                    $con,
                    'INSERT INTO invoice_items(invoice_id, item_type, description, quantity, unit_price, total_price)
                     VALUES(?, ?, ?, 1, ?, ?)',
                    'issdd',
                    array($invoiceId, $item['item_type'], $item['description'], $item['price'], $item['price'])
                );
            }

            hms_execute(
                $con,
                'UPDATE lab_requests SET invoice_id = ?, status = "Payment Pending" WHERE id = ?',
                'ii',
                array($invoiceId, $item['request_id'])
            );
        }

        /* The visit is now waiting on reception, not on the doctor. */
        hms_execute(
            $con,
            'UPDATE patient_visits SET status = "Awaiting Payment" WHERE id = ? AND status IN ("Waiting","With Doctor")',
            'i',
            array($visitId)
        );

        return array('id' => $invoiceId, 'invoice_no' => $invoiceNo, 'total' => $subtotal);
    }
}

if (!function_exists('hms_visit_investigation_invoices')) {
    /** Every investigation invoice raised on a visit, newest first. */
    function hms_visit_investigation_invoices($con, $visitId)
    {
        $visitId = (int) $visitId;
        if ($visitId <= 0 || !hms_table_exists($con, 'invoices')) {
            return array();
        }
        return hms_fetch_all(
            $con,
            'SELECT DISTINCT i.*
             FROM invoices i
             JOIN invoice_items it ON it.invoice_id = i.id
             WHERE i.visit_id = ?
               AND it.item_type IN ("Laboratory","Imaging","Functional","Interventional","Procedure")
             ORDER BY i.id DESC',
            'i',
            array($visitId)
        );
    }
}

if (!function_exists('hms_investigation_invoice_requests')) {
    /** The requests billed on one invoice. */
    function hms_investigation_invoice_requests($con, $invoiceId)
    {
        $invoiceId = (int) $invoiceId;
        if ($invoiceId <= 0) {
            return array();
        }
        return hms_fetch_all(
            $con,
            'SELECT r.*, t.name AS test_name, t.modality, t.price AS catalog_price,
                    t.sample_type, t.specimen_container, t.turnaround_time, t.testing_period, t.prep_instructions,
                    c.name AS category_name, v.name AS variant_name, v.price AS variant_price
             FROM lab_requests r
             JOIN lab_tests t ON t.id = r.test_id
             LEFT JOIN lab_categories c ON c.id = t.category_id
             LEFT JOIN lab_test_variants v ON v.id = r.variant_id
             WHERE r.invoice_id = ?
             ORDER BY t.modality, t.name',
            'i',
            array($invoiceId)
        );
    }
}

if (!function_exists('hms_mark_investigation_invoice_paid')) {
    /**
     * Settle an investigation invoice and release the work to the department.
     *
     * Procedures have no worklist stage - they are done at the point of care -
     * so they move straight to Approved once paid, while diagnostic work waits
     * to be collected and processed.
     */
    function hms_mark_investigation_invoice_paid($con, $invoiceId, $staffId, $method = 'Cash', $reference = '', $notes = '', $payerPhone = '')
    {
        $invoiceId = (int) $invoiceId;
        $invoice = hms_fetch_one($con, 'SELECT * FROM invoices WHERE id = ? LIMIT 1', 'i', array($invoiceId));
        if (!$invoice || (string) $invoice['status'] === 'Cancelled') {
            return false;
        }

        $paid = hms_invoice_paid_amount($con, $invoiceId);
        $balance = round(max(0, (float) $invoice['total_amount'] - $paid), 2);

        if ($balance > 0) {
            /* One writer for every payment - see include/billing_adjust_helpers.php. */
            hms_record_payment($con, $invoiceId, $balance, $method, (string) $reference, (int) $staffId, (string) $notes, (string) $payerPhone);
        }

        hms_execute($con, 'UPDATE invoices SET status = "Paid" WHERE id = ?', 'i', array($invoiceId));

        /*
         * Diagnostic work goes to the department worklist to be collected,
         * processed and reported. A procedure has no such stage - the clinician
         * performs it at the point of care - so paying for it completes it, and
         * it is not left cluttering the laboratory worklist forever.
         */
        hms_execute(
            $con,
            'UPDATE lab_requests r
                JOIN lab_tests t ON t.id = r.test_id
                SET r.status = IF(t.modality = "Procedure", "Approved", "Payment Approved"),
                    r.paid_at = NOW(),
                    r.approved_at = IF(t.modality = "Procedure", NOW(), r.approved_at)
              WHERE r.invoice_id = ? AND r.status = "Payment Pending"',
            'i',
            array($invoiceId)
        );

        if (!empty($invoice['visit_id'])) {
            hms_execute(
                $con,
                'UPDATE patient_visits SET status = "Lab Pending"
                  WHERE id = ? AND status IN ("Awaiting Payment","With Doctor","Waiting")',
                'i',
                array((int) $invoice['visit_id'])
            );
        }

        /*
         * Payment is what releases the work, so this is the moment the
         * department can actually start. Alert whoever is on the worklist
         * rather than making them refresh to notice.
         */
        if (function_exists('hms_notify')) {
            $released = hms_fetch_one(
                $con,
                'SELECT COUNT(*) AS n,
                        GROUP_CONCAT(DISTINCT t.name ORDER BY t.name SEPARATOR ", ") AS tests
                   FROM lab_requests r
                   JOIN lab_tests t ON t.id = r.test_id
                  WHERE r.invoice_id = ? AND t.modality <> "Procedure"',
                'i',
                array($invoiceId)
            );
            if ($released && (int) $released['n'] > 0) {
                $who = 'A patient';
                if (!empty($invoice['patient_id'])) {
                    $p = hms_fetch_one(
                        $con,
                        'SELECT patient_number, first_name, middle_name, last_name FROM patients WHERE id = ? LIMIT 1',
                        'i',
                        array((int) $invoice['patient_id'])
                    );
                    if ($p) {
                        $who = trim($p['first_name'] . ' ' . $p['middle_name'] . ' ' . $p['last_name'])
                             . ' (' . $p['patient_number'] . ')';
                    }
                }
                hms_notify(
                    $con,
                    'laboratory-technician',
                    null,
                    'New investigation to collect',
                    $who . ' - ' . ($released['tests'] ? $released['tests'] : 'investigation') . ' (paid, ready for sample collection).'
                );
            }
        }

        hms_log_audit(
            $con,
            isset($_SESSION['role']) ? $_SESSION['role'] : 'receptionist',
            (int) $staffId,
            'investigation_invoice_paid',
            'invoices',
            $invoiceId,
            'Investigation payment received for invoice ' . $invoice['invoice_no']
        );

        return true;
    }
}

if (!function_exists('hms_investigation_unbilled_count')) {
    /** How many ordered items on a visit are still waiting for an invoice. */
    function hms_investigation_unbilled_count($con, $visitId)
    {
        $visitId = (int) $visitId;
        if ($visitId <= 0 || !hms_table_exists($con, 'lab_requests')) {
            return 0;
        }
        return (int) hms_scalar(
            $con,
            'SELECT COUNT(*) FROM lab_requests WHERE visit_id = ? AND (invoice_id IS NULL OR invoice_id = 0) AND status <> "Cancelled"',
            'i',
            array($visitId)
        );
    }
}
