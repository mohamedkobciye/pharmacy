<?php
/**
 * Stand-alone pharmacy (HMS_EDITION = 'pharmacy'): counter sales, receiving
 * stock, stock adjustments and batch / expiry tracking.
 *
 * Money follows the same trail as every other edition - an invoice with
 * "Medicine" lines and a payment written by hms_record_payment() - so the
 * Billing & Finance reports, receipts numbering and discounts all keep
 * working unchanged. A counter sale simply has no patient: the customer's
 * name and phone, when given, are kept on the invoice itself.
 *
 * Stock has two records that must agree:
 *   medicines.stock_quantity - the shelf count every screen shows
 *   medicine_stock           - a signed ledger (+ in, - out) per batch and
 *                              expiry date, which is what expiry tracking
 *                              and first-expiry-first-out selling read.
 * Every function here changes both inside one database transaction. Stock
 * that predates the ledger (or was never given a batch) is "unbatched": the
 * part of stock_quantity no batch accounts for.
 */

if (!function_exists('hms_shop_bootstrap')) {

    /** Adjustment reasons offered on the Stock Adjustments screen, in and out. */
    function hms_shop_adjust_reasons()
    {
        return array(
            'in' => array('Opening stock', 'Stock count correction', 'Returned by customer', 'Other'),
            'out' => array('Expired - removed from shelf', 'Damaged / broken', 'Stock count correction', 'Returned to supplier', 'Other'),
        );
    }

    /**
     * Schema the pharmacy edition needs on top of the shared one. Runs once
     * (marker 20261027_pharmacy_edition); every ALTER is guarded, so a re-run
     * is harmless. Also switches off the clinical roles nobody holds.
     */
    function hms_shop_bootstrap($con)
    {
        if (!function_exists('hms_is_pharmacy') || !hms_is_pharmacy()) {
            return;
        }
        if (!hms_table_exists($con, 'hms_schema_migrations')) {
            return;
        }
        $version = '20261027_pharmacy_edition';
        if ((int) hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version = ?', 's', array($version)) > 0) {
            return;
        }

        $columns = array(
            'invoices' => array(
                'customer_name' => 'VARCHAR(160) NULL',
                'customer_phone' => 'VARCHAR(40) NULL',
                'prescriber' => 'VARCHAR(160) NULL',
                'sold_by' => 'INT NULL',
                'sold_by_name' => 'VARCHAR(120) NULL',
                'sale_channel' => 'VARCHAR(20) NULL',
            ),
            'invoice_items' => array(
                'medicine_id' => 'INT NULL',
            ),
            'medicine_stock' => array(
                'unit_cost' => 'DECIMAL(12,2) NULL',
                'reason' => 'VARCHAR(80) NULL',
                'notes' => 'VARCHAR(255) NULL',
                'created_by' => 'INT NULL',
                'created_by_name' => 'VARCHAR(120) NULL',
            ),
            'purchases' => array(
                'notes' => 'TEXT NULL',
                'created_by' => 'INT NULL',
                'created_by_name' => 'VARCHAR(120) NULL',
            ),
            'purchase_items' => array(
                'batch_no' => 'VARCHAR(80) NULL',
                'expiry_date' => 'DATE NULL',
            ),
        );
        foreach ($columns as $table => $list) {
            if (!hms_table_exists($con, $table)) {
                continue;
            }
            foreach ($list as $column => $definition) {
                if (!hms_column_exists($con, $table, $column)) {
                    @mysqli_query($con, 'ALTER TABLE `' . $table . '` ADD COLUMN `' . $column . '` ' . $definition);
                }
            }
        }
        if (hms_table_exists($con, 'medicine_stock')) {
            @mysqli_query($con, 'ALTER TABLE medicine_stock ADD INDEX idx_stock_medicine_batch (medicine_id, batch_no, expiry_date)');
        }

        /* Clinical roles are switched off - but never one an active account holds. */
        if (hms_table_exists($con, 'roles')) {
            foreach (hms_clinical_role_slugs() as $slug) {
                $role = hms_fetch_one($con, 'SELECT id FROM roles WHERE slug = ? LIMIT 1', 's', array($slug));
                if (!$role) {
                    continue;
                }
                $holders = hms_table_exists($con, 'staff')
                    ? (int) hms_scalar($con, 'SELECT COUNT(*) FROM staff WHERE role_id = ? AND status = "Active"', 'i', array((int) $role['id']))
                    : 0;
                if ($holders === 0) {
                    hms_execute($con, 'UPDATE roles SET is_active = 0 WHERE id = ?', 'i', array((int) $role['id']));
                }
            }
            hms_execute(
                $con,
                'UPDATE roles SET name = "Pharmacist", description = "Counter sales, receiving stock, stock adjustments and pharmacy reports" WHERE slug = "pharmacist"'
            );
        }

        hms_execute(
            $con,
            'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES(?, ?)',
            'ss',
            array($version, 'Pharmacy edition: counter sales on invoices, batch/expiry stock ledger, clinical roles switched off')
        );
    }

    /* ------------------------------------------------------------------
     * Reading stock
     * ------------------------------------------------------------------ */

    /** Batches of one medicine that still hold stock, earliest expiry first. */
    function hms_shop_batches($con, $medicineId)
    {
        return hms_fetch_all(
            $con,
            'SELECT batch_no, expiry_date, SUM(quantity) AS qty
               FROM medicine_stock
              WHERE medicine_id = ? AND (batch_no IS NOT NULL OR expiry_date IS NOT NULL)
              GROUP BY batch_no, expiry_date
             HAVING qty > 0
              ORDER BY expiry_date IS NULL, expiry_date, batch_no',
            'i',
            array((int) $medicineId)
        );
    }

    /** Batches with stock for every medicine at once: medicine_id => list. */
    function hms_shop_all_batches($con)
    {
        $map = array();
        foreach (hms_fetch_all(
            $con,
            'SELECT medicine_id, batch_no, expiry_date, SUM(quantity) AS qty
               FROM medicine_stock
              WHERE batch_no IS NOT NULL OR expiry_date IS NOT NULL
              GROUP BY medicine_id, batch_no, expiry_date
             HAVING qty > 0
              ORDER BY medicine_id, expiry_date IS NULL, expiry_date, batch_no'
        ) as $row) {
            $map[(int) $row['medicine_id']][] = $row;
        }
        return $map;
    }

    /**
     * What can actually be sold now: the shelf count less any expired batch,
     * which stays on the books until it is removed but must never be sold.
     */
    function hms_shop_stock_summary($con, $medicine, $batches = null)
    {
        $stock = max(0, (int) $medicine['stock_quantity']);
        if ($batches === null) {
            $batches = hms_shop_batches($con, (int) $medicine['id']);
        }
        $today = date('Y-m-d');
        $batched = 0;
        $expired = 0;
        foreach ($batches as $batch) {
            $batched += (int) $batch['qty'];
            if ($batch['expiry_date'] !== null && $batch['expiry_date'] < $today) {
                $expired += (int) $batch['qty'];
            }
        }
        $expired = min($expired, $stock);
        return array(
            'stock' => $stock,
            'sellable' => max(0, $stock - $expired),
            'expired' => $expired,
            'unbatched' => max(0, $stock - $batched),
            'batches' => $batches,
        );
    }

    /**
     * The catalogue the New Sale screen searches: every active medicine with
     * its price and how many can be sold right now.
     */
    function hms_shop_sale_catalog($con)
    {
        $rows = hms_fetch_all(
            $con,
            'SELECT id, name, generic_name, strength, form, unit, sale_price, stock_quantity, expiry_date
               FROM medicines WHERE status = "Active" ORDER BY name'
        );
        /* Expired stock per medicine in one query rather than one per row. */
        $expired = array();
        foreach (hms_fetch_all(
            $con,
            'SELECT medicine_id, SUM(qty) AS qty FROM (
                 SELECT medicine_id, batch_no, expiry_date, SUM(quantity) AS qty
                   FROM medicine_stock
                  WHERE expiry_date IS NOT NULL AND expiry_date < CURDATE()
                  GROUP BY medicine_id, batch_no, expiry_date
                 HAVING qty > 0
             ) b GROUP BY medicine_id'
        ) as $row) {
            $expired[(int) $row['medicine_id']] = (int) $row['qty'];
        }
        $catalog = array();
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $stock = max(0, (int) $row['stock_quantity']);
            $catalog[] = array(
                'id' => $id,
                'name' => hms_medicine_label($row['name'], (string) $row['strength'], (string) $row['form']),
                'generic' => (string) $row['generic_name'],
                'unit' => (string) $row['unit'],
                'price' => round((float) $row['sale_price'], 2),
                'stock' => $stock,
                'sellable' => max(0, $stock - min($stock, isset($expired[$id]) ? $expired[$id] : 0)),
                'expiry' => (string) $row['expiry_date'],
            );
        }
        return $catalog;
    }

    /**
     * Keeps the medicine's own batch_no / expiry_date columns showing the
     * batch that will be sold next (earliest unexpired), so the Medicines list
     * and the price list still say something useful at a glance.
     */
    function hms_shop_refresh_medicine($con, $medicineId)
    {
        $batches = hms_shop_batches($con, $medicineId);
        if (!$batches) {
            return;
        }
        $today = date('Y-m-d');
        $pick = null;
        foreach ($batches as $batch) {
            if ($batch['expiry_date'] === null || $batch['expiry_date'] >= $today) {
                $pick = $batch;
                break;
            }
        }
        if ($pick === null) {
            $pick = $batches[0];
        }
        hms_execute(
            $con,
            'UPDATE medicines SET batch_no = ?, expiry_date = ? WHERE id = ?',
            'ssi',
            array($pick['batch_no'], $pick['expiry_date'], (int) $medicineId)
        );
    }

    /** One ledger row. Quantity is signed: + into stock, - out of it. */
    function hms_shop_ledger($con, $medicineId, $batchNo, $expiry, $quantity, $type, $refType, $refId, $unitCost, $reason, $notes, $staffId)
    {
        hms_execute(
            $con,
            'INSERT INTO medicine_stock(medicine_id, batch_no, expiry_date, quantity, movement_type, reference_type, reference_id,
                                        unit_cost, reason, notes, created_by, created_by_name)
             VALUES(?, NULLIF(?, ""), NULLIF(?, ""), ?, ?, ?, ?, ?, NULLIF(?, ""), NULLIF(?, ""), ?, ?)',
            'ississidssis',
            array((int) $medicineId, (string) $batchNo, (string) $expiry, (int) $quantity, $type, $refType,
                (int) $refId, $unitCost === null ? null : (float) $unitCost, (string) $reason, (string) $notes, (int) $staffId,
                hms_shop_actor_name())
        );
    }

    /**
     * What one unit of a batch cost when it came in, so profit is worked out
     * on the real cost of the box sold rather than the latest price paid.
     * Falls back to the medicine's current cost price.
     */
    function hms_shop_batch_cost($con, $medicine, $batch)
    {
        $row = hms_fetch_one(
            $con,
            'SELECT unit_cost FROM medicine_stock
              WHERE medicine_id = ? AND batch_no <=> ? AND expiry_date <=> ? AND quantity > 0 AND unit_cost IS NOT NULL
              ORDER BY id DESC LIMIT 1',
            'iss',
            array((int) $medicine['id'], $batch['batch_no'], $batch['expiry_date'])
        );
        return $row ? (float) $row['unit_cost'] : (float) $medicine['purchase_price'];
    }

    /**
     * Takes $quantity out of a medicine first-expiry-first-out: unexpired
     * batches by expiry date, then unbatched stock. Writes one ledger row per
     * batch touched. Expired batches are never touched by a sale.
     */
    function hms_shop_take_out($con, $medicine, $quantity, $type, $refType, $refId, $reason, $notes, $staffId)
    {
        $summary = hms_shop_stock_summary($con, $medicine);
        $today = date('Y-m-d');
        $left = (int) $quantity;
        foreach ($summary['batches'] as $batch) {
            if ($left <= 0) {
                break;
            }
            if ($batch['expiry_date'] !== null && $batch['expiry_date'] < $today) {
                continue;
            }
            $take = min($left, (int) $batch['qty']);
            hms_shop_ledger($con, (int) $medicine['id'], (string) $batch['batch_no'], (string) $batch['expiry_date'], -$take,
                $type, $refType, $refId, hms_shop_batch_cost($con, $medicine, $batch), $reason, $notes, $staffId);
            $left -= $take;
        }
        if ($left > 0) {
            /* Whatever is left comes off the unbatched part of the shelf. */
            hms_shop_ledger($con, (int) $medicine['id'], '', '', -$left, $type, $refType, $refId,
                (float) $medicine['purchase_price'], $reason, $notes, $staffId);
        }
    }

    /* ------------------------------------------------------------------
     * Counter sale
     * ------------------------------------------------------------------ */

    /**
     * Sell at the counter: one invoice, paid in full, stock taken out.
     *
     * $lines    medicine_id => quantity
     * $sale     customer_name, customer_phone, prescriber, discount, discount_reason,
     *           payment_method, reference_no
     * Returns array(invoice_id, invoice_no, receipt_no, total) or null with $error set.
     */
    function hms_shop_sell($con, $lines, $sale, $staffId, $role, &$error = '')
    {
        $error = '';
        $clean = array();
        foreach ((array) $lines as $medicineId => $quantity) {
            $medicineId = (int) $medicineId;
            $quantity = (int) $quantity;
            if ($medicineId > 0 && $quantity > 0) {
                $clean[$medicineId] = (isset($clean[$medicineId]) ? $clean[$medicineId] : 0) + $quantity;
            }
        }
        if (!$clean) {
            $error = 'Add at least one medicine to the sale.';
            return null;
        }

        $method = hms_normalize_payment_method(isset($sale['payment_method']) ? $sale['payment_method'] : 'Cash');
        $discount = round(max(0, (float) (isset($sale['discount']) ? $sale['discount'] : 0)), 2);
        $discountReason = trim((string) (isset($sale['discount_reason']) ? $sale['discount_reason'] : ''));

        mysqli_begin_transaction($con);
        try {
            $subtotal = 0.0;
            $items = array();
            foreach ($clean as $medicineId => $quantity) {
                $medicine = hms_fetch_one($con, 'SELECT * FROM medicines WHERE id = ? FOR UPDATE', 'i', array($medicineId));
                if (!$medicine) {
                    throw new DomainException('One of the medicines in the sale no longer exists.');
                }
                $label = hms_medicine_label($medicine['name'], (string) $medicine['strength'], (string) $medicine['form']);
                if ((string) $medicine['status'] !== 'Active') {
                    throw new DomainException($label . ' is switched off on the medicine list.');
                }
                $price = round((float) $medicine['sale_price'], 2);
                if ($price <= 0) {
                    throw new DomainException($label . ' has no sale price yet. Set it on the Price List first.');
                }
                $summary = hms_shop_stock_summary($con, $medicine);
                if ($quantity > $summary['sellable']) {
                    $why = $summary['expired'] > 0
                        ? ' (' . $summary['expired'] . ' more on the shelf are expired and cannot be sold)'
                        : '';
                    throw new DomainException('Only ' . $summary['sellable'] . ' of ' . $label . ' can be sold' . $why . '.');
                }
                $total = round($price * $quantity, 2);
                $subtotal += $total;
                $items[] = array('medicine' => $medicine, 'label' => $label, 'quantity' => $quantity, 'price' => $price, 'total' => $total);
            }
            $subtotal = round($subtotal, 2);

            if ($discount > $subtotal) {
                throw new DomainException('The discount cannot be more than the sale total of ' . hms_money($subtotal) . '.');
            }
            if ($discount > 0 && $discountReason === '') {
                throw new DomainException('Choose a reason for the discount.');
            }

            $invoiceNo = hms_generate_invoice_no($con, 'SALE');
            hms_execute(
                $con,
                'INSERT INTO invoices(invoice_no, patient_id, visit_id, subtotal, discount, tax, total_amount, status,
                                      customer_name, customer_phone, prescriber, sold_by, sold_by_name, sale_channel)
                 VALUES(?, NULL, NULL, ?, 0, 0, ?, "Pending", NULLIF(?, ""), NULLIF(?, ""), NULLIF(?, ""), ?, ?, "Counter")',
                'sddsssis',
                array($invoiceNo, $subtotal, $subtotal,
                    trim((string) (isset($sale['customer_name']) ? $sale['customer_name'] : '')),
                    trim((string) (isset($sale['customer_phone']) ? $sale['customer_phone'] : '')),
                    trim((string) (isset($sale['prescriber']) ? $sale['prescriber'] : '')),
                    (int) $staffId, hms_shop_actor_name())
            );
            $invoiceId = (int) mysqli_insert_id($con);
            if ($invoiceId <= 0) {
                throw new DomainException('The sale could not be recorded.');
            }

            foreach ($items as $item) {
                hms_execute(
                    $con,
                    'INSERT INTO invoice_items(invoice_id, item_type, description, quantity, unit_price, total_price, medicine_id)
                     VALUES(?, "Medicine", ?, ?, ?, ?, ?)',
                    'isiddi',
                    array($invoiceId, $item['label'], $item['quantity'], $item['price'], $item['total'], (int) $item['medicine']['id'])
                );
                hms_shop_take_out($con, $item['medicine'], $item['quantity'], 'Sale', 'Sale', $invoiceId, '', '', $staffId);
                hms_execute(
                    $con,
                    'UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE id = ?',
                    'ii',
                    array($item['quantity'], (int) $item['medicine']['id'])
                );
            }

            if ($discount > 0) {
                $discountError = '';
                if (!hms_apply_invoice_discount($con, $invoiceId, $discount, $discountReason, $staffId, $role, $discountError)) {
                    throw new DomainException($discountError !== '' ? $discountError : 'The discount could not be applied.');
                }
            }

            $invoice = hms_fetch_one($con, 'SELECT total_amount, status FROM invoices WHERE id = ?', 'i', array($invoiceId));
            $total = round((float) $invoice['total_amount'], 2);
            $receiptNo = '';
            if ($total > 0) {
                $receiptNo = hms_record_payment(
                    $con, $invoiceId, $total, $method, trim((string) (isset($sale['reference_no']) ? $sale['reference_no'] : '')),
                    (int) $staffId, 'Counter sale', trim((string) (isset($sale['customer_phone']) ? $sale['customer_phone'] : ''))
                );
                hms_execute($con, 'UPDATE invoices SET status = "Paid" WHERE id = ?', 'i', array($invoiceId));
            }

            foreach ($items as $item) {
                hms_shop_refresh_medicine($con, (int) $item['medicine']['id']);
            }

            hms_log_audit($con, $role, (int) $staffId, 'counter_sale', 'invoices', $invoiceId,
                'Counter sale ' . $invoiceNo . ' - ' . count($items) . ' item(s), ' . hms_money($total) . ' by ' . $method . '.');

            mysqli_commit($con);
            return array('invoice_id' => $invoiceId, 'invoice_no' => $invoiceNo, 'receipt_no' => $receiptNo, 'total' => $total);
        } catch (DomainException $e) {
            mysqli_rollback($con);
            $error = $e->getMessage();
            return null;
        } catch (Throwable $e) {
            mysqli_rollback($con);
            throw $e;
        }
    }

    /* ------------------------------------------------------------------
     * Receiving stock from a supplier
     * ------------------------------------------------------------------ */

    /**
     * $head   supplier_id, invoice_no, purchase_date, notes
     * $lines  list of medicine_id, quantity, unit_cost, batch_no, expiry_date, sale_price (optional)
     * Returns the purchase id, or 0 with $error set.
     */
    function hms_shop_receive($con, $head, $lines, $staffId, $role, &$error = '')
    {
        $error = '';
        $date = trim((string) (isset($head['purchase_date']) ? $head['purchase_date'] : ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) === false) {
            $date = date('Y-m-d');
        }
        $today = date('Y-m-d');

        $clean = array();
        foreach ((array) $lines as $index => $line) {
            $medicineId = (int) (isset($line['medicine_id']) ? $line['medicine_id'] : 0);
            $quantity = (int) (isset($line['quantity']) ? $line['quantity'] : 0);
            if ($medicineId <= 0 && $quantity <= 0) {
                continue;                     /* an empty spare row */
            }
            $row = $index + 1;
            if ($medicineId <= 0) {
                $error = 'Row ' . $row . ': choose the medicine.';
                return 0;
            }
            if ($quantity <= 0) {
                $error = 'Row ' . $row . ': enter how many were received.';
                return 0;
            }
            $costRaw = str_replace(',', '', trim((string) (isset($line['unit_cost']) ? $line['unit_cost'] : '')));
            if ($costRaw === '' || !is_numeric($costRaw) || (float) $costRaw < 0) {
                $error = 'Row ' . $row . ': enter the cost price per unit (0 if it was free).';
                return 0;
            }
            $expiry = trim((string) (isset($line['expiry_date']) ? $line['expiry_date'] : ''));
            if ($expiry !== '') {
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry) || strtotime($expiry) === false) {
                    $error = 'Row ' . $row . ': the expiry date is not a valid date.';
                    return 0;
                }
                if ($expiry < $today) {
                    $error = 'Row ' . $row . ': that batch expired on ' . date('d M Y', strtotime($expiry)) . ' - expired stock cannot be received for sale.';
                    return 0;
                }
            }
            $saleRaw = str_replace(',', '', trim((string) (isset($line['sale_price']) ? $line['sale_price'] : '')));
            $clean[] = array(
                'medicine_id' => $medicineId,
                'quantity' => $quantity,
                'unit_cost' => round((float) $costRaw, 2),
                'batch_no' => mb_substr(trim((string) (isset($line['batch_no']) ? $line['batch_no'] : '')), 0, 80),
                'expiry_date' => $expiry,
                'sale_price' => ($saleRaw !== '' && is_numeric($saleRaw) && (float) $saleRaw > 0) ? round((float) $saleRaw, 2) : null,
            );
        }
        if (!$clean) {
            $error = 'Add at least one medicine to receive.';
            return 0;
        }

        $supplierId = (int) (isset($head['supplier_id']) ? $head['supplier_id'] : 0);

        mysqli_begin_transaction($con);
        try {
            $total = 0.0;
            foreach ($clean as $line) {
                $total += $line['quantity'] * $line['unit_cost'];
            }
            hms_execute(
                $con,
                'INSERT INTO purchases(supplier_id, invoice_no, purchase_date, total_amount, notes, created_by, created_by_name)
                 VALUES(NULLIF(?, 0), NULLIF(?, ""), ?, ?, NULLIF(?, ""), ?, ?)',
                'issdsis',
                array($supplierId, trim((string) (isset($head['invoice_no']) ? $head['invoice_no'] : '')), $date, round($total, 2),
                    trim((string) (isset($head['notes']) ? $head['notes'] : '')), (int) $staffId, hms_shop_actor_name())
            );
            $purchaseId = (int) mysqli_insert_id($con);

            foreach ($clean as $line) {
                $medicine = hms_fetch_one($con, 'SELECT * FROM medicines WHERE id = ? FOR UPDATE', 'i', array($line['medicine_id']));
                if (!$medicine) {
                    throw new DomainException('One of the medicines no longer exists.');
                }
                if ((string) $medicine['status'] !== 'Active') {
                    throw new DomainException(hms_medicine_label($medicine['name'], (string) $medicine['strength'], (string) $medicine['form'])
                        . ' is switched off on the medicine list. Switch it back on before receiving stock for it.');
                }
                hms_execute(
                    $con,
                    'INSERT INTO purchase_items(purchase_id, medicine_id, quantity, unit_price, total_price, batch_no, expiry_date)
                     VALUES(?, ?, ?, ?, ?, NULLIF(?, ""), NULLIF(?, ""))',
                    'iiiddss',
                    array($purchaseId, $line['medicine_id'], $line['quantity'], $line['unit_cost'],
                        round($line['quantity'] * $line['unit_cost'], 2), $line['batch_no'], $line['expiry_date'])
                );
                hms_shop_ledger($con, $line['medicine_id'], $line['batch_no'], $line['expiry_date'], $line['quantity'],
                    'Purchase', 'Purchase', $purchaseId, $line['unit_cost'], '', '', $staffId);

                $set = 'stock_quantity = stock_quantity + ?, purchase_price = ?';
                $types = 'id';
                $params = array($line['quantity'], $line['unit_cost']);
                if ($line['sale_price'] !== null) {
                    $set .= ', sale_price = ?';
                    $types .= 'd';
                    $params[] = $line['sale_price'];
                }
                $types .= 'i';
                $params[] = $line['medicine_id'];
                hms_execute($con, 'UPDATE medicines SET ' . $set . ' WHERE id = ?', $types, $params);
                hms_shop_refresh_medicine($con, $line['medicine_id']);
            }

            hms_log_audit($con, $role, (int) $staffId, 'stock_received', 'purchases', $purchaseId,
                'Stock received: ' . count($clean) . ' line(s), cost ' . hms_money($total) . '.');
            mysqli_commit($con);
            return $purchaseId;
        } catch (DomainException $e) {
            mysqli_rollback($con);
            $error = $e->getMessage();
            return 0;
        } catch (Throwable $e) {
            mysqli_rollback($con);
            throw $e;
        }
    }

    /* ------------------------------------------------------------------
     * Stock adjustments
     * ------------------------------------------------------------------ */

    /**
     * $adj  medicine_id, direction (in|out), quantity, reason, notes,
     *       batch_key (out: "batch|expiry" of an existing batch, "" = earliest first),
     *       batch_no / expiry_date (in: the batch the stock belongs to)
     */
    function hms_shop_adjust($con, $adj, $staffId, $role, &$error = '')
    {
        $error = '';
        $medicineId = (int) (isset($adj['medicine_id']) ? $adj['medicine_id'] : 0);
        $direction = (isset($adj['direction']) && $adj['direction'] === 'out') ? 'out' : 'in';
        $quantity = (int) (isset($adj['quantity']) ? $adj['quantity'] : 0);
        $reason = trim((string) (isset($adj['reason']) ? $adj['reason'] : ''));
        $notes = mb_substr(trim((string) (isset($adj['notes']) ? $adj['notes'] : '')), 0, 255);
        $reasons = hms_shop_adjust_reasons();

        if ($medicineId <= 0) {
            $error = 'Choose the medicine.';
            return false;
        }
        if ($quantity <= 0) {
            $error = 'Enter a quantity greater than zero.';
            return false;
        }
        if (!in_array($reason, $reasons[$direction], true)) {
            $error = 'Choose a reason for the adjustment.';
            return false;
        }
        if ($reason === 'Other' && $notes === '') {
            $error = 'Say what happened in the notes when the reason is "Other".';
            return false;
        }

        mysqli_begin_transaction($con);
        try {
            $medicine = hms_fetch_one($con, 'SELECT * FROM medicines WHERE id = ? FOR UPDATE', 'i', array($medicineId));
            if (!$medicine) {
                throw new DomainException('That medicine no longer exists.');
            }
            if ((string) $medicine['status'] !== 'Active' && $direction === 'in') {
                throw new DomainException('That medicine is switched off on the medicine list.');
            }
            $label = hms_medicine_label($medicine['name'], (string) $medicine['strength'], (string) $medicine['form']);
            $type = $reason === 'Returned by customer' ? 'Return' : 'Adjustment';

            if ($direction === 'in') {
                $expiry = trim((string) (isset($adj['expiry_date']) ? $adj['expiry_date'] : ''));
                if ($expiry !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiry) || strtotime($expiry) === false)) {
                    throw new DomainException('The expiry date is not a valid date.');
                }
                $batch = mb_substr(trim((string) (isset($adj['batch_no']) ? $adj['batch_no'] : '')), 0, 80);
                /* Opening stock can carry its own cost so profit on it is right. */
                $costRaw = str_replace(',', '', trim((string) (isset($adj['unit_cost']) ? $adj['unit_cost'] : '')));
                $cost = ($costRaw !== '' && is_numeric($costRaw) && (float) $costRaw >= 0) ? round((float) $costRaw, 2) : (float) $medicine['purchase_price'];
                hms_shop_ledger($con, $medicineId, $batch, $expiry, $quantity, $type, 'Adjustment', 0,
                    $cost, $reason, $notes, $staffId);
                if ($cost > 0 && (float) $medicine['purchase_price'] <= 0) {
                    hms_execute($con, 'UPDATE medicines SET purchase_price = ? WHERE id = ?', 'di', array($cost, $medicineId));
                }
                hms_execute($con, 'UPDATE medicines SET stock_quantity = stock_quantity + ? WHERE id = ?', 'ii', array($quantity, $medicineId));
            } else {
                if ($quantity > (int) $medicine['stock_quantity']) {
                    throw new DomainException('Only ' . (int) $medicine['stock_quantity'] . ' of ' . $label . ' are in stock.');
                }
                $batchKey = (string) (isset($adj['batch_key']) ? $adj['batch_key'] : '');
                if ($batchKey !== '') {
                    /* A specific batch - e.g. the expired one being thrown away. */
                    $found = null;
                    foreach (hms_shop_batches($con, $medicineId) as $batch) {
                        if ((string) $batch['batch_no'] . '|' . (string) $batch['expiry_date'] === $batchKey) {
                            $found = $batch;
                            break;
                        }
                    }
                    if (!$found) {
                        throw new DomainException('That batch has no stock left.');
                    }
                    if ($quantity > (int) $found['qty']) {
                        throw new DomainException('That batch only holds ' . (int) $found['qty'] . '.');
                    }
                    hms_shop_ledger($con, $medicineId, (string) $found['batch_no'], (string) $found['expiry_date'], -$quantity,
                        $type, 'Adjustment', 0, hms_shop_batch_cost($con, $medicine, $found), $reason, $notes, $staffId);
                } else {
                    hms_shop_take_out($con, $medicine, $quantity, $type, 'Adjustment', 0, $reason, $notes, $staffId);
                }
                hms_execute($con, 'UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE id = ?', 'ii', array($quantity, $medicineId));
            }
            hms_shop_refresh_medicine($con, $medicineId);
            hms_log_audit($con, $role, (int) $staffId, 'stock_adjusted', 'medicines', $medicineId,
                ($direction === 'in' ? '+' : '-') . $quantity . ' ' . $label . ' - ' . $reason . ($notes !== '' ? ' (' . $notes . ')' : '') . '.');
            mysqli_commit($con);
            return true;
        } catch (DomainException $e) {
            mysqli_rollback($con);
            $error = $e->getMessage();
            return false;
        } catch (Throwable $e) {
            mysqli_rollback($con);
            throw $e;
        }
    }

    /* ------------------------------------------------------------------
     * Page plumbing
     * ------------------------------------------------------------------ */

    /**
     * Pharmacy screens are open to the pharmacist and to the owner's admin
     * accounts. The sidebar is drawn for whoever is signed in.
     */
    function hms_shop_require()
    {
        hms_require_any_role(array('pharmacist'), 'logout.php');
        $role = isset($_SESSION['role']) ? (string) $_SESSION['role'] : 'pharmacist';
        return in_array($role, hms_admin_equivalent_roles(), true) ? $role : 'pharmacist';
    }

    /**
     * Name of whoever is signed in, stored on the record itself: the admin
     * accounts and the staff accounts live in different tables with
     * overlapping ids, so an id alone cannot say who it was.
     */
    function hms_shop_actor_name()
    {
        global $con;
        static $name = null;
        if ($name === null) {
            $role = isset($_SESSION['role']) ? (string) $_SESSION['role'] : '';
            $name = $role !== '' && $con ? (string) hms_current_user_name($con, $role) : '';
            if ($role === 'admin' && $name === 'Admin') {
                $name = 'Administrator';
            }
        }
        return $name;
    }

    /** The customer's name for a sale or invoice row, whatever edition wrote it. */
    function hms_shop_customer_label($row)
    {
        $name = trim((string) (isset($row['customer_name']) ? $row['customer_name'] : ''));
        if ($name === '' && isset($row['patient_name'])) {
            $name = trim((string) $row['patient_name']);
        }
        return $name !== '' ? $name : 'Walk-in customer';
    }
}
