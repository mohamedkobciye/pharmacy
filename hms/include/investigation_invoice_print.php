<?php
/**
 * Printable investigation / procedure invoice.
 *
 * One renderer shared by the doctor and reception copies so the paper the
 * patient carries is identical whoever printed it. Deliberately a standalone
 * page rather than the dashboard chrome, so it prints clean.
 */

if (!function_exists('hms_render_investigation_invoice')) {
    function hms_render_investigation_invoice($con, $invoiceId, $backHref, $issuedBy)
    {
        $invoiceId = (int) $invoiceId;

        $invoice = hms_fetch_one($con, 'SELECT * FROM invoices WHERE id = ? LIMIT 1', 'i', array($invoiceId));
        if (!$invoice) {
            hms_flash('danger', 'Invoice not found.');
            hms_redirect($backHref);
        }

        $visit = null;
        if (!empty($invoice['visit_id'])) {
            $visit = hms_fetch_one(
                $con,
                'SELECT v.*, d.name AS department_name, doc.doctorName
                 FROM patient_visits v
                 LEFT JOIN departments d ON d.id = v.department_id
                 LEFT JOIN doctors doc ON doc.id = v.doctor_id
                 WHERE v.id = ?',
                'i',
                array((int) $invoice['visit_id'])
            );
        }

        $patient = hms_fetch_one(
            $con,
            'SELECT patient_number, first_name, middle_name, last_name, age, gender, phone, address
             FROM patients WHERE id = ?',
            'i',
            array((int) $invoice['patient_id'])
        );

        $requests = hms_investigation_invoice_requests($con, $invoiceId);
        $items = hms_fetch_all($con, 'SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id', 'i', array($invoiceId));
        $payments = hms_fetch_all($con, 'SELECT * FROM payments WHERE invoice_id = ? ORDER BY id', 'i', array($invoiceId));

        $paid = hms_invoice_paid_amount($con, $invoiceId);
        $balance = max(0, (float) $invoice['total_amount'] - $paid);
        $isPaid = (string) $invoice['status'] === 'Paid' || $balance <= 0;

        /* Preparation notes matter to the patient more than anything else on
           this sheet - a missed fast means a wasted trip. */
        $prep = array();
        foreach ($requests as $request) {
            $note = trim((string) $request['prep_instructions']);
            if ($note !== '') {
                $prep[hms_investigation_label($request['test_name'], $request['variant_name'])] = $note;
            }
        }

        $patientName = $patient
            ? trim($patient['first_name'] . ' ' . $patient['middle_name'] . ' ' . $patient['last_name'])
            : 'Unknown patient';
        $assetBase = rtrim(dirname(rtrim(hms_base_url(), '/')), '/');
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Investigation Invoice <?php echo hms_e($invoice['invoice_no']); ?></title>
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; color: #0b2f2d; background: #f1f5f9; margin: 0; padding: 24px; font-size: 13px; }
    .sheet { background: #fff; max-width: 760px; margin: 0 auto; padding: 34px 38px; box-shadow: 0 10px 30px rgba(0,0,0,.08); }
    .top { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; border-bottom: 2px solid #0b8a5f; padding-bottom: 16px; }
    .brand h1 { margin: 0; font-size: 21px; color: #053b3a; letter-spacing: .5px; }
    .brand .tag { color: #52606d; font-size: 12px; margin-top: 2px; }
    .brand img { height: 54px; margin-bottom: 6px; display: block; }
    .doc { text-align: right; }
    .doc h2 { margin: 0 0 6px; font-size: 16px; color: #0b8a5f; text-transform: uppercase; letter-spacing: 1px; }
    .doc div { font-size: 12px; }
    .stamp { display: inline-block; margin-top: 8px; padding: 4px 12px; border-radius: 4px; font-weight: bold; font-size: 12px; letter-spacing: 1px; }
    .stamp.paid { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
    .stamp.due { background: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
    .grid { display: flex; gap: 28px; margin: 20px 0 6px; }
    .grid > div { flex: 1; }
    .grid h3 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #0b8a5f; margin: 0 0 7px; }
    .row { display: flex; margin-bottom: 3px; }
    .row span:first-child { color: #52606d; width: 108px; flex: 0 0 108px; }
    .row span:last-child { font-weight: 600; }
    table { border-collapse: collapse; width: 100%; margin-top: 18px; }
    th { background: #0b8a5f; color: #fff; text-align: left; font-size: 12px; }
    th, td { border: 1px solid #cbd5e1; padding: 8px 10px; vertical-align: top; }
    td.num, th.num { text-align: right; white-space: nowrap; }
    td .meta { color: #7b8794; font-size: 11px; display: block; margin-top: 2px; }
    tfoot td { font-weight: bold; background: #f8fafc; }
    tfoot tr.total td { background: #e9f8f1; font-size: 15px; }
    .prep { margin-top: 18px; border: 1px solid #fcd34d; background: #fffbeb; padding: 12px 14px; border-radius: 6px; }
    .prep h3 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #b45309; margin: 0 0 7px; }
    .prep div { margin-bottom: 4px; }
    .pay { margin-top: 18px; font-size: 12px; }
    .pay h3 { font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #0b8a5f; margin: 0 0 6px; }
    .sign { display: flex; gap: 40px; margin-top: 44px; }
    .sign > div { flex: 1; border-top: 1px solid #94a3b8; padding-top: 6px; font-size: 12px; color: #52606d; }
    .foot { margin-top: 26px; text-align: center; color: #7b8794; font-size: 11px; border-top: 1px dashed #cbd5e1; padding-top: 12px; }
    .actions { max-width: 760px; margin: 0 auto 16px; text-align: right; }
    .actions button, .actions a { font: inherit; padding: 8px 16px; border-radius: 6px; border: 1px solid #0b8a5f; background: #0b8a5f; color: #fff; cursor: pointer; text-decoration: none; display: inline-block; }
    .actions a { background: #fff; color: #0b8a5f; }
    @media print {
        body { background: #fff; padding: 0; font-size: 12px; }
        .sheet { box-shadow: none; max-width: none; padding: 0; }
        .actions { display: none; }
    }
</style>
</head>
<body>

<div class="actions">
    <a href="<?php echo hms_e($backHref); ?>">Back</a>
    <button type="button" onclick="window.print()">Print</button>
</div>

<div class="sheet">
    <div class="top">
        <div class="brand">
            <img src="<?php echo hms_e($assetBase . '/assets/images/baynax-logo-full.png'); ?>" alt="<?php echo hms_e(HMS_BRAND_NAME); ?>"
                 onerror="this.style.display='none'">
            <h1><?php echo hms_e(strtoupper(HMS_BRAND_NAME)); ?></h1>
            <div class="tag"><?php echo hms_e(HMS_BRAND_SLOGAN); ?></div>
        </div>
        <div class="doc">
            <h2>Investigation Invoice</h2>
            <div><strong><?php echo hms_e($invoice['invoice_no']); ?></strong></div>
            <div><?php echo hms_e(date('d M Y H:i', strtotime($invoice['invoice_date']))); ?></div>
            <div class="stamp <?php echo $isPaid ? 'paid' : 'due'; ?>"><?php echo $isPaid ? 'PAID' : 'PAYMENT DUE'; ?></div>
        </div>
    </div>

    <div class="grid">
        <div>
            <h3>Patient</h3>
            <div class="row"><span>Name</span><span><?php echo hms_e($patientName); ?></span></div>
            <div class="row"><span>Patient ID</span><span><?php echo hms_e($patient ? $patient['patient_number'] : '—'); ?></span></div>
            <div class="row"><span>Age / Gender</span><span><?php echo hms_e($patient ? $patient['age'] : '—'); ?> / <?php echo hms_e($patient ? $patient['gender'] : '—'); ?></span></div>
            <div class="row"><span>Mobile</span><span><?php echo hms_e($patient && $patient['phone'] ? $patient['phone'] : '—'); ?></span></div>
        </div>
        <div>
            <h3>Visit</h3>
            <div class="row"><span>Visit No.</span><span><?php echo hms_e($visit ? $visit['visit_number'] : '—'); ?></span></div>
            <div class="row"><span>Date</span><span><?php echo hms_e($visit ? date('d M Y', strtotime($visit['visit_date'])) : '—'); ?></span></div>
            <div class="row"><span>Department</span><span><?php echo hms_e($visit && $visit['department_name'] ? $visit['department_name'] : '—'); ?></span></div>
            <div class="row"><span>Requested by</span><span><?php echo hms_e($visit && $visit['doctorName'] ? $visit['doctorName'] : '—'); ?></span></div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width:44px;">#</th>
                <th>Investigation / Procedure</th>
                <th style="width:110px;">Type</th>
                <th class="num" style="width:70px;">Qty</th>
                <th class="num" style="width:110px;">Amount</th>
            </tr>
        </thead>
        <tbody>
        <?php
        /* Prefer the request rows, which carry the clinical detail. Fall back to
           the raw invoice lines if a request has since been removed. */
        $n = 0;
        if ($requests) {
            foreach ($requests as $request) {
                $n++;
                $price = hms_investigation_request_price($request);
        ?>
            <tr>
                <td><?php echo hms_e($n); ?></td>
                <td>
                    <?php echo hms_e(hms_investigation_label($request['test_name'], $request['variant_name'])); ?>
                    <span class="meta">
                        <?php echo hms_e($request['category_name'] ?: 'Uncategorised'); ?>
                        <?php if (trim((string) $request['turnaround_time']) !== '' && $request['turnaround_time'] !== 'Not set') { ?>
                            &middot; Result in <?php echo hms_e($request['turnaround_time']); ?>
                        <?php } ?>
                        <?php if ((string) $request['priority'] !== 'Normal') { ?>
                            &middot; <?php echo hms_e($request['priority']); ?>
                        <?php } ?>
                    </span>
                </td>
                <td><?php echo hms_e($request['modality']); ?></td>
                <td class="num">1</td>
                <td class="num"><?php echo hms_e(hms_money($price)); ?></td>
            </tr>
        <?php }
        } else {
            foreach ($items as $item) { $n++; ?>
            <tr>
                <td><?php echo hms_e($n); ?></td>
                <td><?php echo hms_e($item['description']); ?></td>
                <td><?php echo hms_e($item['item_type']); ?></td>
                <td class="num"><?php echo hms_e($item['quantity']); ?></td>
                <td class="num"><?php echo hms_e(hms_money($item['total_price'])); ?></td>
            </tr>
        <?php }
        }
        if (!$n) { ?>
            <tr><td colspan="5" style="text-align:center;color:#7b8794;">No line items.</td></tr>
        <?php } ?>
        </tbody>
        <tfoot>
            <tr class="total"><td colspan="4" class="num">Total</td><td class="num"><?php echo hms_e(hms_money($invoice['total_amount'])); ?></td></tr>
            <tr><td colspan="4" class="num">Paid</td><td class="num"><?php echo hms_e(hms_money($paid)); ?></td></tr>
            <tr><td colspan="4" class="num">Balance</td><td class="num"><?php echo hms_e(hms_money($balance)); ?></td></tr>
        </tfoot>
    </table>

    <?php if ($prep) { ?>
    <div class="prep">
        <h3>Before you attend</h3>
        <?php foreach ($prep as $label => $note) { ?>
            <div><strong><?php echo hms_e($label); ?>:</strong> <?php echo hms_e($note); ?></div>
        <?php } ?>
    </div>
    <?php } ?>

    <?php if ($payments) { ?>
    <div class="pay">
        <h3>Payment Received</h3>
        <?php foreach ($payments as $payment) { ?>
            <div>
                <?php echo hms_e(hms_money($payment['amount'])); ?>
                by <?php echo hms_e($payment['payment_method']); ?>
                on <?php echo hms_e(date('d M Y H:i', strtotime($payment['paid_at']))); ?>
                <?php if (trim((string) $payment['receipt_no']) !== '') { ?> &middot; Receipt <strong><?php echo hms_e($payment['receipt_no']); ?></strong><?php } ?>
                <?php if (trim((string) $payment['reference_no']) !== '') { ?> &middot; Ref <?php echo hms_e($payment['reference_no']); ?><?php } ?>
            </div>
        <?php } ?>
    </div>
    <?php } ?>

    <div class="sign">
        <div>Issued by: <?php echo hms_e($issuedBy); ?></div>
        <div>Patient / Attendant Signature</div>
    </div>

    <div class="foot">
        <?php if ($isPaid) { ?>
            Present this receipt at the department. Retain it for your records.
        <?php } else { ?>
            Please settle this invoice at reception. The investigations will be carried out once payment is received.
        <?php } ?>
        <br>
        Generated <?php echo hms_e(date('d M Y H:i')); ?>
    </div>
</div>

</body>
</html>
<?php
    }
}
