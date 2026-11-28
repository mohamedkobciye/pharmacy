<?php
/**
 * Receipts, payer details, discounts and waivers.
 *
 * Three things live here, because they all touch the same moment - the point
 * where a bill is settled:
 *
 *   1. Receipt numbers. Every payment gets a generated, unique receipt number
 *      (RCP-YYYYMMDD-0001). This is NOT reference_no: that column holds the
 *      Telesom/Edahab or bank transaction id supplied by the payer, which is
 *      what the money is reconciled against and must stay hand-entered.
 *
 *   2. Payer phone. Whoever actually hands over the money, which on mobile
 *      money is frequently a relative rather than the patient.
 *
 *   3. Discounts and waivers. The hospital cannot assume every patient pays -
 *      staff, hardship and sponsored cases all exist. The money model was
 *      already total_amount = subtotal - discount; discount was simply never
 *      used. A discount reduces the bill; a discount equal to the whole
 *      subtotal is a waiver, and the invoice becomes Waived rather than Paid so
 *      forgiven money is never reported as money collected.
 */

if (!function_exists('hms_generate_receipt_no')) {

    /** Next unique receipt number, in the same shape as the invoice numbers. */
    function hms_generate_receipt_no($con)
    {
        $date = date('Ymd');
        for ($attempt = 0; $attempt < 25; $attempt++) {
            $todayCount = (int) hms_scalar(
                $con,
                'SELECT COUNT(*) FROM payments WHERE DATE(paid_at) = CURDATE()'
            );
            $candidate = 'RCP-' . $date . '-' . str_pad((string) ($todayCount + 1 + $attempt), 4, '0', STR_PAD_LEFT);
            $clash = hms_fetch_one($con, 'SELECT id FROM payments WHERE receipt_no = ? LIMIT 1', 's', array($candidate));
            if (!$clash) {
                return $candidate;
            }
        }
        /* Two clerks taking money in the same second should still both succeed. */
        return 'RCP-' . $date . '-' . strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Write one payment row, the only place that does.
     *
     * Four separate functions used to hand-roll this INSERT, each repeating the
     * same "add the column if it exists" dance and each free to forget a field.
     * Returns the receipt number so the caller can show or print it.
     */
    function hms_record_payment($con, $invoiceId, $amount, $method, $reference, $staffId, $notes = '', $payerPhone = '')
    {
        $columns = 'invoice_id, amount, payment_method, reference_no';
        $values = '?, ?, ?, NULLIF(?, "")';
        $types = 'idss';
        $params = array((int) $invoiceId, (float) $amount, (string) $method, (string) $reference);

        $receiptNo = '';
        if (hms_column_exists($con, 'payments', 'receipt_no')) {
            $receiptNo = hms_generate_receipt_no($con);
            $columns .= ', receipt_no';
            $values .= ', ?';
            $types .= 's';
            $params[] = $receiptNo;
        }
        if (hms_column_exists($con, 'payments', 'payer_phone')) {
            $columns .= ', payer_phone';
            $values .= ', NULLIF(?, "")';
            $types .= 's';
            $params[] = (string) $payerPhone;
        }
        if (hms_column_exists($con, 'payments', 'received_by')) {
            $columns .= ', received_by';
            $values .= ', ?';
            $types .= 'i';
            $params[] = (int) $staffId;
        }
        if (hms_column_exists($con, 'payments', 'notes')) {
            $columns .= ', notes';
            $values .= ', NULLIF(?, "")';
            $types .= 's';
            $params[] = (string) $notes;
        }

        hms_execute($con, 'INSERT INTO payments(' . $columns . ') VALUES(' . $values . ')', $types, $params);
        return $receiptNo;
    }

    /** Reasons offered at the counter, so the field is consistent enough to report on. */
    function hms_discount_reasons()
    {
        if (function_exists('hms_is_pharmacy') && hms_is_pharmacy()) {
            return array(
                'Staff purchase',
                'Regular customer',
                'Bulk purchase',
                'Cannot afford / hardship',
                'Sponsored / NGO',
                'Price correction',
                'Other',
            );
        }
        return array(
            'Hospital staff',
            'Staff dependant',
            'Cannot afford / hardship',
            'Sponsored / NGO',
            'Doctor authorised',
            'Goodwill / follow-up visit',
            'Billing correction',
            'Other',
        );
    }

    /**
     * Apply a discount (or a full waiver) to an invoice.
     *
     * The discount is held against the invoice, not spread over its lines, and
     * total_amount is recomputed from subtotal so the arithmetic stays honest
     * whatever it was before. Anyone taking payment may do this; the who and the
     * why are recorded on the invoice and in the audit log rather than gated
     * behind an approval step.
     *
     * Returns true on success. On failure $error explains why.
     */
    function hms_apply_invoice_discount($con, $invoiceId, $discount, $reason, $staffId, $role, &$error = '')
    {
        $invoiceId = (int) $invoiceId;
        $invoice = hms_fetch_one($con, 'SELECT * FROM invoices WHERE id = ? LIMIT 1', 'i', array($invoiceId));
        if (!$invoice) {
            $error = 'That invoice could not be found.';
            return false;
        }
        if ($invoice['status'] === 'Cancelled') {
            $error = 'A cancelled invoice cannot be discounted.';
            return false;
        }

        $paid = (float) hms_invoice_paid_amount($con, $invoiceId);
        $subtotal = round((float) $invoice['subtotal'], 2);
        $tax = round((float) $invoice['tax'], 2);
        $discount = round((float) $discount, 2);

        if ($discount < 0) {
            $error = 'A discount cannot be negative.';
            return false;
        }
        if ($discount > $subtotal) {
            $error = 'The discount cannot be more than the invoice subtotal of ' . hms_money($subtotal) . '.';
            return false;
        }

        $newTotal = round($subtotal - $discount + $tax, 2);

        /* Discounting below what has already been handed over would leave the
           hospital owing the patient change it has no way to record. */
        if ($newTotal < $paid) {
            $error = 'This patient has already paid ' . hms_money($paid)
                . '. A discount cannot take the bill below that - refund the difference first.';
            return false;
        }

        $reason = trim((string) $reason);
        if ($discount > 0 && $reason === '') {
            $error = 'Give a reason for the discount.';
            return false;
        }

        $isWaiver = ($discount > 0 && $newTotal <= 0);
        $type = $discount <= 0 ? null : ($isWaiver ? 'Waiver' : 'Discount');

        /*
         * A fully forgiven bill is Waived, not Paid - no money changed hands, so
         * it must not land in the collected column. A part-discounted bill stays
         * Pending until the reduced balance is actually settled.
         */
        $status = $invoice['status'];
        if ($isWaiver) {
            $status = 'Waived';
        } elseif ($status === 'Waived') {
            /* Discount reduced or removed - the bill is owed again. */
            $status = ($paid > 0 && $paid >= $newTotal) ? 'Paid' : 'Pending';
        }

        $sets = array('discount = ?', 'total_amount = ?', 'status = ?');
        $types = 'dds';
        $params = array($discount, max(0, $newTotal), $status);

        foreach (array(
            'discount_reason' => array('s', $discount > 0 ? $reason : null),
            'discount_type' => array('s', $type),
            'discount_by' => array('i', $discount > 0 ? (int) $staffId : null),
        ) as $column => $spec) {
            if (hms_column_exists($con, 'invoices', $column)) {
                $sets[] = $column . ' = ?';
                $types .= $spec[0];
                $params[] = $spec[1];
            }
        }
        if (hms_column_exists($con, 'invoices', 'discount_at')) {
            $sets[] = $discount > 0 ? 'discount_at = NOW()' : 'discount_at = NULL';
        }

        $types .= 'i';
        $params[] = $invoiceId;
        hms_execute($con, 'UPDATE invoices SET ' . implode(', ', $sets) . ' WHERE id = ?', $types, $params);

        hms_log_audit(
            $con,
            $role,
            (int) $staffId,
            $isWaiver ? 'invoice_waived' : ($discount > 0 ? 'invoice_discounted' : 'invoice_discount_removed'),
            'invoices',
            $invoiceId,
            $discount > 0
                ? ucfirst(strtolower((string) $type)) . ' of ' . hms_money($discount) . ' on invoice '
                  . $invoice['invoice_no'] . ' (' . $reason . '). New total ' . hms_money(max(0, $newTotal)) . '.'
                : 'Discount removed from invoice ' . $invoice['invoice_no'] . '. Total back to ' . hms_money(max(0, $newTotal)) . '.'
        );

        return true;
    }

    /**
     * The discount / waiver control block, so every payment screen offers the
     * same thing. $formAction posts back to the same page with ix_discount.
     */
    function hms_render_discount_box($invoice, $paidAmount = 0.0)
    {
        $subtotal = round((float) $invoice['subtotal'], 2);
        $discount = round((float) $invoice['discount'], 2);
        $total = round((float) $invoice['total_amount'], 2);
        $isWaived = ((string) $invoice['status'] === 'Waived');
        $settled = in_array((string) $invoice['status'], array('Paid', 'Waived', 'Cancelled'), true);
        ?>
        <div class="hms-card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                <div>
                    <h2 class="h5 mb-1"><i class="bi bi-percent me-1"></i>Discount or Free Treatment</h2>
                    <p class="text-muted small mb-0">
                        Not every patient pays in full. Reduce the bill, or write it off completely for a free
                        patient. The reason is kept on the invoice and in the audit log.
                    </p>
                </div>
                <?php if ($isWaived) { ?>
                    <span class="badge text-bg-info">Waived &mdash; free of charge</span>
                <?php } elseif ($discount > 0) { ?>
                    <span class="badge text-bg-warning"><?php echo hms_e(hms_money($discount)); ?> discounted</span>
                <?php } ?>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Subtotal</div>
                    <div class="fw-semibold"><?php echo hms_e(hms_money($subtotal)); ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Discount</div>
                    <div class="fw-semibold text-warning-emphasis"><?php echo hms_e(hms_money($discount)); ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Payable</div>
                    <div class="fw-semibold"><?php echo hms_e(hms_money($total)); ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Already paid</div>
                    <div class="fw-semibold text-success"><?php echo hms_e(hms_money($paidAmount)); ?></div>
                </div>
            </div>

            <?php if (!empty($invoice['discount_reason'])) { ?>
                <p class="text-muted small">Reason on file: <strong><?php echo hms_e($invoice['discount_reason']); ?></strong></p>
            <?php } ?>

            <?php if ($settled && $isWaived) { ?>
                <div class="alert alert-info mb-0">This bill has been written off. Nothing is owed.</div>
            <?php } elseif ((string) $invoice['status'] === 'Paid') { ?>
                <div class="alert alert-success mb-0">This bill is settled.</div>
            <?php } elseif ((string) $invoice['status'] === 'Cancelled') {
                echo '<div class="alert alert-secondary mb-0">This invoice is cancelled.</div>';
            } else { ?>
                <form method="post" class="row g-3 align-items-end">
                    <?php echo hms_csrf_field(); ?>
                    <input type="hidden" name="action" value="apply_discount">
                    <div class="col-sm-4 col-md-3">
                        <label class="form-label" for="discount_amount">Discount amount</label>
                        <input type="number" step="0.01" min="0" max="<?php echo hms_e($subtotal); ?>"
                               class="form-control" id="discount_amount" name="discount_amount"
                               value="<?php echo hms_e($discount > 0 ? $discount : ''); ?>" placeholder="0.00">
                    </div>
                    <div class="col-sm-8 col-md-5">
                        <label class="form-label" for="discount_reason">Reason</label>
                        <input list="discountReasons" class="form-control" id="discount_reason" name="discount_reason"
                               value="<?php echo hms_e($invoice['discount_reason'] ?? ''); ?>"
                               placeholder="Why is this bill being reduced?">
                        <datalist id="discountReasons">
                            <?php foreach (hms_discount_reasons() as $reasonOption) { ?>
                                <option value="<?php echo hms_e($reasonOption); ?>"></option>
                            <?php } ?>
                        </datalist>
                    </div>
                    <div class="col-md-4 d-flex flex-wrap gap-2">
                        <button class="btn btn-outline-warning" type="submit">
                            <i class="bi bi-percent me-1"></i>Apply
                        </button>
                        <button class="btn btn-outline-danger" type="submit" name="waive_all" value="1"
                                onclick="return confirm('Write off this bill completely? The patient will owe nothing.');">
                            <i class="bi bi-gift me-1"></i>Free of charge
                        </button>
                        <?php if ($discount > 0) { ?>
                            <button class="btn btn-outline-secondary" type="submit" name="clear_discount" value="1">
                                Remove
                            </button>
                        <?php } ?>
                    </div>
                </form>
            <?php } ?>
        </div>
        <?php
    }

    /**
     * Handle the discount form posted by hms_render_discount_box().
     * Returns true when it handled the request (the caller should then redirect).
     */
    function hms_handle_discount_post($con, $invoiceId, $staffId, $role, &$flashType = '', &$flashMessage = '')
    {
        if (hms_post('action') !== 'apply_discount') {
            return false;
        }

        $invoice = hms_fetch_one($con, 'SELECT subtotal FROM invoices WHERE id = ? LIMIT 1', 'i', array($invoiceId));
        if (!$invoice) {
            $flashType = 'danger';
            $flashMessage = 'That invoice could not be found.';
            return true;
        }

        if (hms_post('clear_discount') !== '') {
            $discount = 0.0;
            $reason = '';
        } elseif (hms_post('waive_all') !== '') {
            $discount = round((float) $invoice['subtotal'], 2);
            $reason = trim((string) hms_post('discount_reason'));
            if ($reason === '') {
                $reason = 'Free treatment authorised at the counter';
            }
        } else {
            $discount = round((float) str_replace(',', '', (string) hms_post('discount_amount')), 2);
            $reason = trim((string) hms_post('discount_reason'));
        }

        $error = '';
        if (hms_apply_invoice_discount($con, $invoiceId, $discount, $reason, $staffId, $role, $error)) {
            $flashType = 'success';
            $flashMessage = $discount > 0
                ? 'Bill updated. Discount of ' . hms_money($discount) . ' applied.'
                : 'Discount removed. The full amount is payable again.';
        } else {
            $flashType = 'danger';
            $flashMessage = $error;
        }
        return true;
    }
}
