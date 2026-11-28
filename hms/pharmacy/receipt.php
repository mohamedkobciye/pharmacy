<?php
/**
 * Pharmacy: the sales receipt.
 *
 * Sized for an 80 mm receipt printer by default (the usual counter printer);
 * "A4" switches the same receipt to a full page for a customer who wants an
 * invoice for insurance or an employer.
 */
session_start();
include 'include/config.php';
hms_shop_require();

$invoiceId = hms_int(hms_get('invoice_id'));
$invoice = $invoiceId > 0 ? hms_fetch_one(
    $con,
    'SELECT i.* FROM invoices i WHERE i.id = ? LIMIT 1',
    'i',
    array($invoiceId)
) : null;
if (!$invoice) {
    hms_flash('danger', 'That sale could not be found.');
    hms_redirect('sales.php');
}

$items = hms_fetch_all($con, 'SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id', 'i', array($invoiceId));
$payments = hms_fetch_all($con, 'SELECT * FROM payments WHERE invoice_id = ? ORDER BY id', 'i', array($invoiceId));
$paid = hms_invoice_paid_amount($con, $invoiceId);
$size = hms_get('size') === 'a4' ? 'a4' : 'roll';
$isNew = hms_get('new') === '1';
$seller = trim((string) (isset($invoice['sold_by_name']) ? $invoice['sold_by_name'] : ''));
$flash = hms_get_flash();
$asset = rtrim(dirname(rtrim(hms_base_url(), '/')), '/');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt <?php echo hms_e($invoice['invoice_no']); ?></title>
    <link rel="icon" type="image/png" href="<?php echo hms_e($asset . '/assets/images/logo.png?v=2'); ?>">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #eef3f2; font-family: "Segoe UI", Arial, sans-serif; color: #0b2f2d; }
        .bar { max-width: <?php echo $size === 'a4' ? '800px' : '380px'; ?>; margin: 18px auto 10px; display: flex; gap: 8px; flex-wrap: wrap; }
        .bar a, .bar button { font: inherit; font-size: 14px; padding: 8px 14px; border-radius: 10px; border: 1px solid #0f8a7e; background: #fff; color: #0f8a7e; text-decoration: none; cursor: pointer; }
        .bar .primary { background: #0f8a7e; color: #fff; }
        .note { max-width: <?php echo $size === 'a4' ? '800px' : '380px'; ?>; margin: 0 auto 10px; padding: 10px 14px; border-radius: 10px; background: #d7f0e8; font-size: 14px; }
        .paper { background: #fff; margin: 0 auto 30px; box-shadow: 0 8px 30px rgba(5,59,58,.12); }
        .roll { width: 80mm; padding: 5mm 4mm; font-size: 12px; }
        .a4 { width: 210mm; min-height: 270mm; padding: 16mm; font-size: 14px; }
        .head { text-align: center; border-bottom: 1px dashed #9fb3af; padding-bottom: 8px; margin-bottom: 8px; }
        .head img { height: <?php echo $size === 'a4' ? '60px' : '38px'; ?>; }
        .head .addr { color: #52606d; font-size: .9em; }
        .title { text-align: center; font-weight: 700; letter-spacing: .12em; margin: 6px 0 8px; }
        .kv { display: flex; justify-content: space-between; gap: 8px; }
        .kv span:first-child { color: #52606d; }
        table { width: 100%; border-collapse: collapse; margin: 8px 0; }
        th { text-align: left; font-size: .85em; color: #52606d; border-bottom: 1px solid #cfdcd9; padding: 4px 0; }
        td { padding: 4px 0; vertical-align: top; border-bottom: 1px dotted #e3e8ef; }
        .r { text-align: right; white-space: nowrap; padding-left: 8px; }
        .totals .kv { padding: 2px 0; }
        .grand { font-size: 1.35em; font-weight: 800; border-top: 1px dashed #9fb3af; margin-top: 4px; padding-top: 6px; }
        .foot { text-align: center; border-top: 1px dashed #9fb3af; margin-top: 10px; padding-top: 8px; color: #52606d; font-size: .9em; }
        .stamp { display: inline-block; border: 2px solid #0f8a7e; color: #0f8a7e; padding: 2px 10px; border-radius: 6px; font-weight: 800; letter-spacing: .1em; }
        @media print {
            body { background: #fff; }
            .bar, .note { display: none; }
            .paper { box-shadow: none; margin: 0; }
            @page { size: <?php echo $size === 'a4' ? 'A4' : '80mm auto'; ?>; margin: 0; }
        }
    </style>
</head>
<body>
<div class="bar">
    <button type="button" class="primary" onclick="window.print()">Print receipt</button>
    <a class="primary" href="pos.php">New sale</a>
    <a href="sales.php">All sales</a>
    <a href="receipt.php?invoice_id=<?php echo (int) $invoiceId; ?>&amp;size=<?php echo $size === 'a4' ? 'roll' : 'a4'; ?>"><?php echo $size === 'a4' ? '80 mm receipt' : 'A4 invoice'; ?></a>
</div>
<?php if ($flash && $flash['type'] === 'success') { ?>
    <div class="note"><?php echo hms_e($flash['message']); ?></div>
<?php } ?>

<div class="paper <?php echo $size; ?>">
    <div class="head">
        <img src="<?php echo hms_e($asset . '/assets/images/baynax-logo-full.png'); ?>" alt="<?php echo hms_e(HMS_BRAND_NAME); ?>"><br>
        <div class="addr"><?php echo hms_e(HMS_BRAND_ADDRESS); ?><br>Tel <?php echo hms_e(HMS_BRAND_PHONE); ?></div>
    </div>
    <div class="title"><?php echo $size === 'a4' ? 'SALES INVOICE' : 'SALES RECEIPT'; ?></div>

    <div class="kv"><span>Invoice</span><strong><?php echo hms_e($invoice['invoice_no']); ?></strong></div>
    <?php foreach ($payments as $payment) { if ((string) $payment['receipt_no'] !== '') { ?>
        <div class="kv"><span>Receipt</span><span><?php echo hms_e($payment['receipt_no']); ?></span></div>
    <?php } } ?>
    <div class="kv"><span>Date</span><span><?php echo hms_e(date('d M Y H:i', strtotime((string) $invoice['invoice_date']))); ?></span></div>
    <div class="kv"><span>Customer</span><span><?php echo hms_e(hms_shop_customer_label($invoice)); ?></span></div>
    <?php if ((string) $invoice['customer_phone'] !== '') { ?>
        <div class="kv"><span>Phone</span><span><?php echo hms_e($invoice['customer_phone']); ?></span></div>
    <?php } ?>
    <?php if ((string) $invoice['prescriber'] !== '') { ?>
        <div class="kv"><span>Prescription</span><span><?php echo hms_e($invoice['prescriber']); ?></span></div>
    <?php } ?>
    <?php if ($seller !== '') { ?>
        <div class="kv"><span>Served by</span><span><?php echo hms_e($seller); ?></span></div>
    <?php } ?>

    <table>
        <thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Amount</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item) { ?>
            <tr>
                <td><?php echo hms_e(preg_replace('/^Medicine - /', '', (string) $item['description'])); ?></td>
                <td class="r"><?php echo (int) $item['quantity']; ?></td>
                <td class="r"><?php echo hms_e(hms_money($item['unit_price'])); ?></td>
                <td class="r"><?php echo hms_e(hms_money($item['total_price'])); ?></td>
            </tr>
        <?php } ?>
        </tbody>
    </table>

    <div class="totals">
        <div class="kv"><span>Subtotal</span><span><?php echo hms_e(hms_money($invoice['subtotal'])); ?></span></div>
        <?php if ((float) $invoice['discount'] > 0) { ?>
            <div class="kv"><span>Discount<?php echo (string) $invoice['discount_reason'] !== '' ? ' (' . hms_e($invoice['discount_reason']) . ')' : ''; ?></span><span>-<?php echo hms_e(hms_money($invoice['discount'])); ?></span></div>
        <?php } ?>
        <div class="kv grand"><span>TOTAL</span><span><?php echo hms_e(hms_money($invoice['total_amount'])); ?></span></div>
        <?php foreach ($payments as $payment) { ?>
            <div class="kv"><span>Paid by <?php echo hms_e($payment['payment_method']); ?><?php echo (string) $payment['reference_no'] !== '' ? ' (' . hms_e($payment['reference_no']) . ')' : ''; ?></span><span><?php echo hms_e(hms_money($payment['amount'])); ?></span></div>
        <?php } ?>
    </div>

    <div class="foot">
        <?php if ((string) $invoice['status'] === 'Paid' || (string) $invoice['status'] === 'Waived') { ?>
            <div class="stamp"><?php echo (string) $invoice['status'] === 'Waived' ? 'FREE OF CHARGE' : 'PAID'; ?></div><br><br>
        <?php } elseif ((string) $invoice['status'] === 'Cancelled') { ?>
            <div class="stamp" style="color:#b42318;border-color:#b42318">CANCELLED</div><br><br>
        <?php } ?>
        Thank you for choosing <?php echo hms_e(HMS_BRAND_NAME); ?>.<br>
        Take medicines exactly as directed. Keep out of reach of children.
    </div>
</div>
<?php if ($isNew) { ?>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
<?php } ?>
</body>
</html>
