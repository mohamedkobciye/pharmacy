<?php
/**
 * Pharmacy: catalogue reads, bill building and payment.
 *
 * How medicine billing differs from every other charge in the system:
 *
 *  - Reception bills consultation, investigations and admissions. Medicine is
 *    the one charge the pharmacy takes itself, at the counter.
 *  - The doctor prescribes but does not price. The pharmacy sees what is
 *    actually in stock, confirms the quantity it is dispensing, and only then
 *    is an invoice raised. A prescription with no invoice_id is waiting to be
 *    billed; one with an invoice is waiting to be paid.
 *  - Prices come from the price list the pharmacy maintains, and are copied
 *    onto the bill, so a later price change never rewrites an old receipt.
 *  - Nothing at zero price can be billed. The supplied price list was blank,
 *    so unpriced means "nobody has set this yet", not "free".
 */

if (!function_exists('hms_medicine_label')) {
    /** Product name including strength and form, as it should read on a bill. */
    function hms_medicine_label($name, $strength = '', $form = '')
    {
        $label = trim((string) $name);
        $strength = trim((string) $strength);
        $form = trim((string) $form);
        if ($strength !== '') {
            $label .= ' ' . $strength;
        }
        if ($form !== '') {
            $label .= ' (' . $form . ')';
        }
        return $label;
    }
}

if (!function_exists('hms_pharmacy_catalog')) {
    /**
     * The pharmacy price list, grouped by category.
     *
     * $onlyPriced hides products with no price, for screens where an unpriced
     * product would only be a dead end.
     */
    function hms_pharmacy_catalog($con, $onlyPriced = false, $includeInactive = false)
    {
        if (!hms_table_exists($con, 'medicines')) {
            return array();
        }

        $sql = 'SELECT m.*, c.name AS category_name, c.description AS category_description
                FROM medicines m
                LEFT JOIN medicine_categories c ON c.id = m.category_id
                WHERE 1 = 1';
        if (!$includeInactive) {
            $sql .= ' AND m.status = "Active"';
        }
        if ($onlyPriced) {
            $sql .= ' AND m.sale_price > 0';
        }
        $sql .= ' ORDER BY c.name, m.sort_order, m.name';

        $rows = hms_fetch_all($con, $sql);

        $catalog = array();
        foreach ($rows as $row) {
            $category = ($row['category_name'] !== null && $row['category_name'] !== '')
                ? $row['category_name']
                : 'Uncategorised';
            if (!isset($catalog[$category])) {
                $catalog[$category] = array(
                    'name' => $category,
                    'description' => (string) $row['category_description'],
                    'items' => array()
                );
            }
            $catalog[$category]['items'][] = $row;
        }
        return $catalog;
    }
}

if (!function_exists('hms_pharmacy_unpriced_count')) {
    function hms_pharmacy_unpriced_count($con)
    {
        if (!hms_table_exists($con, 'medicines')) {
            return 0;
        }
        return (int) hms_scalar($con, 'SELECT COUNT(*) FROM medicines WHERE status = "Active" AND sale_price <= 0');
    }
}

if (!function_exists('hms_add_custom_medicine')) {
    /**
     * A doctor-typed medicine that isn't on the pharmacy's price list yet -
     * name entered by hand at the point of care instead of picked from the
     * catalogue. This still creates a normal medicines row (billing,
     * dispensing and stock all key off medicine_id, so nothing downstream
     * needs to change), priced at 0 under its own "Doctor-Entered" category
     * so it never mixes into the priced list the pharmacy maintains. The
     * pharmacy sets a real price and stock the first time it actually needs
     * to bill this product - hms_pharmacy_build_invoice() already refuses to
     * bill anything at zero price, so nothing slips through unpriced.
     */
    function hms_add_custom_medicine($con, $name)
    {
        $categoryId = null;
        if (hms_table_exists($con, 'medicine_categories')) {
            $row = hms_fetch_one($con, 'SELECT id FROM medicine_categories WHERE name = ? LIMIT 1', 's', array('Doctor-Entered'));
            if ($row) {
                $categoryId = (int) $row['id'];
            } else {
                hms_execute(
                    $con,
                    'INSERT INTO medicine_categories(name, description) VALUES(?, ?)',
                    'ss',
                    array('Doctor-Entered', 'Typed directly by a doctor at the point of care and priced by the pharmacy before it is first billed.')
                );
                $categoryId = (int) mysqli_insert_id($con);
            }
        }

        hms_execute(
            $con,
            'INSERT INTO medicines(category_id, name, generic_name, strength, form, unit,
                                   purchase_price, sale_price, stock_quantity, reorder_level, status)
             VALUES(?, ?, "", "", "", "", 0, 0, 0, 0, "Active")',
            'is',
            array($categoryId, $name)
        );
        return (int) mysqli_insert_id($con);
    }
}

if (!function_exists('hms_pharmacy_prescription')) {
    /** One prescription with its patient, visit and invoice context. */
    function hms_pharmacy_prescription($con, $prescriptionId)
    {
        $prescriptionId = (int) $prescriptionId;
        if ($prescriptionId <= 0) {
            return null;
        }
        return hms_fetch_one(
            $con,
            'SELECT rx.*, v.visit_number, v.visit_type, v.patient_id, v.status AS visit_status,
                    p.patient_number, p.first_name, p.middle_name, p.last_name, p.age, p.gender,
                    p.phone, p.address, p.allergies,
                    d.doctorName,
                    i.invoice_no, i.status AS invoice_status, i.total_amount AS invoice_total
             FROM prescriptions rx
             JOIN patient_visits v ON v.id = rx.visit_id
             JOIN patients p ON p.id = v.patient_id
             LEFT JOIN doctors d ON d.id = rx.doctor_id
             LEFT JOIN invoices i ON i.id = rx.invoice_id
             WHERE rx.id = ? LIMIT 1',
            'i',
            array($prescriptionId)
        );
    }
}

if (!function_exists('hms_pharmacy_prescription_items')) {
    /** Prescribed lines joined to the current price list. */
    function hms_pharmacy_prescription_items($con, $prescriptionId)
    {
        return hms_fetch_all(
            $con,
            'SELECT pi.*, m.name AS catalog_name, m.strength, m.form, m.unit, m.sale_price,
                    m.stock_quantity, m.status AS medicine_status, m.code
             FROM prescription_items pi
             LEFT JOIN medicines m ON m.id = pi.medicine_id
             WHERE pi.prescription_id = ?
             ORDER BY pi.id',
            'i',
            array((int) $prescriptionId)
        );
    }
}

if (!function_exists('hms_pharmacy_item_label')) {
    /** Best available label for a prescribed line. */
    function hms_pharmacy_item_label($item)
    {
        if (!empty($item['catalog_name'])) {
            return hms_medicine_label($item['catalog_name'], $item['strength'], $item['form']);
        }
        return trim((string) $item['medicine_name']);
    }
}

if (!function_exists('hms_pharmacy_build_invoice')) {
    /**
     * Raise the medicine invoice for a prescription.
     *
     * $lines is item_id => quantity, as confirmed by the pharmacy. A quantity of
     * zero drops the line from the bill (out of stock, patient declined, doctor
     * substituted). Returns array(id, invoice_no, total) or null with $error.
     */
    function hms_pharmacy_build_invoice($con, $prescriptionId, $lines, &$error = '')
    {
        $error = '';
        $prescriptionId = (int) $prescriptionId;

        $rx = hms_pharmacy_prescription($con, $prescriptionId);
        if (!$rx) {
            $error = 'That prescription no longer exists.';
            return null;
        }
        if (!empty($rx['invoice_id'])) {
            $error = 'This prescription has already been billed on invoice ' . $rx['invoice_no'] . '.';
            return null;
        }

        $items = hms_pharmacy_prescription_items($con, $prescriptionId);
        $billable = array();
        $subtotal = 0.0;

        foreach ($items as $item) {
            $itemId = (int) $item['id'];
            $quantity = isset($lines[$itemId]) ? (int) $lines[$itemId] : 0;
            if ($quantity <= 0) {
                continue;
            }

            $price = round((float) $item['sale_price'], 2);
            $label = hms_pharmacy_item_label($item);

            if ($price <= 0) {
                $error = $label . ' has no price on the price list. Price it before billing this prescription.';
                return null;
            }
            if ((string) $item['medicine_status'] !== 'Active') {
                $error = $label . ' is not an active product on the price list.';
                return null;
            }

            $total = round($price * $quantity, 2);
            $subtotal += $total;
            $billable[] = array(
                'item_id' => $itemId,
                'description' => 'Medicine - ' . $label,
                'quantity' => $quantity,
                'price' => $price,
                'total' => $total
            );
        }

        if (!$billable) {
            $error = 'Nothing was selected to bill. Set a quantity on at least one line.';
            return null;
        }

        $subtotal = round($subtotal, 2);
        $invoiceNo = hms_generate_invoice_no($con, 'RX');

        hms_execute(
            $con,
            'INSERT INTO invoices(invoice_no, patient_id, visit_id, subtotal, discount, tax, total_amount, status)
             VALUES(?, ?, ?, ?, 0, 0, ?, "Pending")',
            'siidd',
            array($invoiceNo, (int) $rx['patient_id'], (int) $rx['visit_id'], $subtotal, $subtotal)
        );
        $invoiceId = (int) mysqli_insert_id($con);
        if ($invoiceId <= 0) {
            $error = 'The invoice could not be created.';
            return null;
        }

        $hasBilledQuantity = hms_column_exists($con, 'prescription_items', 'billed_quantity');
        $hasUnitPrice = hms_column_exists($con, 'prescription_items', 'unit_price');

        foreach ($billable as $line) {
            hms_execute(
                $con,
                'INSERT INTO invoice_items(invoice_id, item_type, description, quantity, unit_price, total_price)
                 VALUES(?, "Medicine", ?, ?, ?, ?)',
                'isidd',
                array($invoiceId, $line['description'], $line['quantity'], $line['price'], $line['total'])
            );

            /* Snapshot what was billed onto the prescription line, so the
               dispensing screen and any later reprint agree with the invoice. */
            if ($hasBilledQuantity && $hasUnitPrice) {
                hms_execute(
                    $con,
                    'UPDATE prescription_items SET billed_quantity = ?, unit_price = ? WHERE id = ?',
                    'idi',
                    array($line['quantity'], $line['price'], $line['item_id'])
                );
            }
        }

        /* Lines the pharmacy chose not to bill are recorded as billed zero, so
           the dispensing screen does not try to hand them over. */
        if ($hasBilledQuantity) {
            $billedIds = array();
            foreach ($billable as $line) {
                $billedIds[] = (int) $line['item_id'];
            }
            $notIn = $billedIds ? ' AND id NOT IN (' . implode(',', $billedIds) . ')' : '';
            hms_execute(
                $con,
                'UPDATE prescription_items SET billed_quantity = 0, status = "Unavailable"
                  WHERE prescription_id = ?' . $notIn,
                'i',
                array($prescriptionId)
            );
        }

        hms_execute(
            $con,
            'UPDATE prescriptions SET invoice_id = ?, status = "Pending Payment" WHERE id = ?',
            'ii',
            array($invoiceId, $prescriptionId)
        );

        return array('id' => $invoiceId, 'invoice_no' => $invoiceNo, 'total' => $subtotal);
    }
}

if (!function_exists('hms_pharmacy_mark_paid')) {
    /**
     * Take the medicine payment at the pharmacy counter and release the
     * prescription for dispensing.
     */
    function hms_pharmacy_mark_paid($con, $invoiceId, $pharmacistId, $method = 'Cash', $reference = '', $notes = '', $payerPhone = '')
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
            hms_record_payment($con, $invoiceId, $balance, $method, (string) $reference, (int) $pharmacistId, (string) $notes, (string) $payerPhone);
        }

        hms_execute($con, 'UPDATE invoices SET status = "Paid" WHERE id = ?', 'i', array($invoiceId));
        hms_execute(
            $con,
            'UPDATE prescriptions SET status = "Paid" WHERE invoice_id = ? AND status = "Pending Payment"',
            'i',
            array($invoiceId)
        );

        hms_log_audit(
            $con,
            'pharmacist',
            (int) $pharmacistId,
            'medicine_invoice_paid',
            'invoices',
            $invoiceId,
            'Medicine payment received at the pharmacy for invoice ' . $invoice['invoice_no'] . '.'
        );

        return true;
    }
}

if (!function_exists('hms_pharmacy_invoice_lines')) {
    /** Billed lines for a medicine invoice, with dispensing state where known. */
    function hms_pharmacy_invoice_lines($con, $invoiceId)
    {
        $invoiceId = (int) $invoiceId;
        if ($invoiceId <= 0) {
            return array();
        }
        return hms_fetch_all(
            $con,
            'SELECT * FROM invoice_items WHERE invoice_id = ? AND item_type = "Medicine" ORDER BY id',
            'i',
            array($invoiceId)
        );
    }
}

if (!function_exists('hms_pharmacy_invoice_prescription')) {
    /** The prescription an invoice was raised from, or null. */
    function hms_pharmacy_invoice_prescription($con, $invoiceId)
    {
        $invoiceId = (int) $invoiceId;
        if ($invoiceId <= 0) {
            return null;
        }
        $row = hms_fetch_one($con, 'SELECT id FROM prescriptions WHERE invoice_id = ? LIMIT 1', 'i', array($invoiceId));
        return $row ? hms_pharmacy_prescription($con, (int) $row['id']) : null;
    }
}
