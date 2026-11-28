<?php
/**
 * Pharmacy: Sales - every counter sale, newest first, with a reprint button.
 */
session_start();
include 'include/config.php';
require_once __DIR__ . '/../include/report_helpers.php';
$navRole = hms_shop_require();

$from = hms_get('from', date('Y-m-d'));
$to = hms_get('to', date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $from = date('Y-m-d'); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $to = date('Y-m-d'); }
if ($to < $from) { list($from, $to) = array($to, $from); }
$q = trim((string) hms_get('q'));

$where = 'i.sale_channel = "Counter" AND DATE(i.invoice_date) BETWEEN ? AND ?';
$types = 'ss';
$params = array($from, $to);
if ($q !== '') {
    $where .= ' AND (i.invoice_no LIKE ? OR i.customer_name LIKE ? OR i.customer_phone LIKE ?
                     OR EXISTS (SELECT 1 FROM invoice_items x WHERE x.invoice_id = i.id AND x.description LIKE ?))';
    $like = '%' . $q . '%';
    $types .= 'ssss';
    array_push($params, $like, $like, $like, $like);
}

$rows = hms_fetch_all(
    $con,
    'SELECT i.id, i.invoice_no, i.invoice_date, i.customer_name, i.customer_phone, i.prescriber, i.sold_by_name,
            i.subtotal, i.discount, i.total_amount, i.status,
            (SELECT COALESCE(SUM(ii.quantity), 0) FROM invoice_items ii WHERE ii.invoice_id = i.id) AS units,
            (SELECT COUNT(*) FROM invoice_items ii WHERE ii.invoice_id = i.id) AS lines_count,
            (SELECT GROUP_CONCAT(DISTINCT p.payment_method SEPARATOR ", ") FROM payments p WHERE p.invoice_id = i.id) AS methods,
            (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.invoice_id = i.id) AS paid
       FROM invoices i
      WHERE ' . $where . '
      ORDER BY i.invoice_date DESC, i.id DESC
      LIMIT 1000',
    $types,
    $params
);

$sum = array('count' => 0, 'gross' => 0.0, 'discount' => 0.0, 'paid' => 0.0, 'units' => 0);
foreach ($rows as $row) {
    $sum['count']++;
    $sum['gross'] += (float) $row['subtotal'];
    $sum['discount'] += (float) $row['discount'];
    $sum['paid'] += (float) $row['paid'];
    $sum['units'] += (int) $row['units'];
}

if (hms_get('format') === 'excel') {
    $excel = array();
    foreach ($rows as $row) {
        $excel[] = array(
            'date' => date('d M Y H:i', strtotime((string) $row['invoice_date'])),
            'invoice' => $row['invoice_no'],
            'customer' => hms_shop_customer_label($row),
            'phone' => (string) $row['customer_phone'],
            'units' => (int) $row['units'],
            'subtotal' => hms_money($row['subtotal']),
            'discount' => hms_money($row['discount']),
            'total' => hms_money($row['total_amount']),
            'method' => (string) $row['methods'],
            'by' => (string) $row['sold_by_name'],
        );
    }
    $excel[] = array('date' => 'TOTAL', 'invoice' => $sum['count'] . ' sales', 'customer' => '', 'phone' => '', 'units' => $sum['units'],
        'subtotal' => hms_money($sum['gross']), 'discount' => hms_money($sum['discount']), 'total' => hms_money($sum['paid']), 'method' => '', 'by' => '');
    hms_report_excel('sales-' . $from . '-to-' . $to . '.xls', 'Sales ' . $from . ' to ' . $to,
        array('date' => 'Date', 'invoice' => 'Invoice', 'customer' => 'Customer', 'phone' => 'Phone', 'units' => 'Units',
              'subtotal' => 'Subtotal', 'discount' => 'Discount', 'total' => 'Total', 'method' => 'Paid by', 'by' => 'Served by'),
        $excel);
}

$self = 'sales.php?from=' . urlencode($from) . '&to=' . urlencode($to) . ($q !== '' ? '&q=' . urlencode($q) : '');
hms_layout_header('Sales', $navRole, 'sales');
?>
<div class="hms-page-title">
    <div>
        <h1>Sales</h1>
        <p class="text-muted mb-0">Every counter sale. Open one to reprint its receipt.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-success" href="<?php echo hms_e($self . '&format=excel'); ?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel</a>
        <a class="btn btn-primary" href="pos.php"><i class="bi bi-cart-plus me-1"></i>New Sale</a>
    </div>
</div>

<div class="hms-card p-4 mb-3">
    <form method="get" class="row g-2 align-items-end">
        <div class="col-sm-6 col-lg-3"><label class="form-label">From</label><input type="date" name="from" class="form-control" value="<?php echo hms_e($from); ?>"></div>
        <div class="col-sm-6 col-lg-3"><label class="form-label">To</label><input type="date" name="to" class="form-control" value="<?php echo hms_e($to); ?>"></div>
        <div class="col-lg-4"><label class="form-label">Search</label><input type="search" name="q" class="form-control" placeholder="Invoice, customer, phone or medicine" value="<?php echo hms_e($q); ?>"></div>
        <div class="col-lg-2 d-grid"><button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Show</button></div>
    </form>
    <div class="d-flex flex-wrap gap-2 mt-3">
        <?php foreach (array(
            'Today' => array(date('Y-m-d'), date('Y-m-d')),
            'Yesterday' => array(date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))),
            'This week' => array(date('Y-m-d', strtotime('monday this week')), date('Y-m-d')),
            'This month' => array(date('Y-m-01'), date('Y-m-d')),
        ) as $label => $range) { ?>
            <a class="btn btn-sm <?php echo ($from === $range[0] && $to === $range[1]) ? 'btn-primary' : 'btn-outline-secondary'; ?>"
               href="sales.php?from=<?php echo hms_e($range[0]); ?>&amp;to=<?php echo hms_e($range[1]); ?>"><?php echo hms_e($label); ?></a>
        <?php } ?>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-receipt"></i></span><div class="value"><?php echo (int) $sum['count']; ?></div><div class="label">Sales</div></div></div>
    <div class="col-6 col-lg-3"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-capsule"></i></span><div class="value"><?php echo (int) $sum['units']; ?></div><div class="label">Units sold</div></div></div>
    <div class="col-6 col-lg-3"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-percent"></i></span><div class="value"><?php echo hms_e(hms_money($sum['discount'])); ?></div><div class="label">Discounts given</div></div></div>
    <div class="col-6 col-lg-3"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-cash-stack"></i></span><div class="value"><?php echo hms_e(hms_money($sum['paid'])); ?></div><div class="label">Money collected</div></div></div>
</div>

<div class="hms-card p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" data-sortable>
            <thead>
                <tr><th>Date</th><th>Invoice</th><th>Customer</th><th class="text-end">Units</th><th class="text-end">Discount</th><th class="text-end">Total</th><th>Paid by</th><th>Served by</th><th></th></tr>
            </thead>
            <tbody>
            <?php if (!$rows) { ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No sales in this period.</td></tr>
            <?php } ?>
            <?php foreach ($rows as $row) { ?>
                <tr>
                    <td class="text-nowrap"><?php echo hms_e(date('d M Y H:i', strtotime((string) $row['invoice_date']))); ?></td>
                    <td><strong><?php echo hms_e($row['invoice_no']); ?></strong><?php if ((string) $row['status'] === 'Waived') { ?> <span class="badge text-bg-warning">Free</span><?php } ?></td>
                    <td><?php echo hms_e(hms_shop_customer_label($row)); ?><?php if ((string) $row['customer_phone'] !== '') { ?><div class="small text-muted"><?php echo hms_e($row['customer_phone']); ?></div><?php } ?></td>
                    <td class="text-end"><?php echo (int) $row['units']; ?></td>
                    <td class="text-end"><?php echo (float) $row['discount'] > 0 ? hms_e(hms_money($row['discount'])) : '&mdash;'; ?></td>
                    <td class="text-end fw-semibold"><?php echo hms_e(hms_money($row['total_amount'])); ?></td>
                    <td><?php echo hms_e((string) $row['methods'] !== '' ? $row['methods'] : '—'); ?></td>
                    <td><?php echo hms_e((string) $row['sold_by_name'] !== '' ? $row['sold_by_name'] : '—'); ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="receipt.php?invoice_id=<?php echo (int) $row['id']; ?>"><i class="bi bi-printer me-1"></i>Receipt</a></td>
                </tr>
            <?php } ?>
            </tbody>
            <?php if ($rows) { ?>
            <tfoot>
                <tr class="fw-semibold"><td colspan="3">Total &middot; <?php echo (int) $sum['count']; ?> sale(s)</td><td class="text-end"><?php echo (int) $sum['units']; ?></td><td class="text-end"><?php echo hms_e(hms_money($sum['discount'])); ?></td><td class="text-end"><?php echo hms_e(hms_money($sum['paid'])); ?></td><td colspan="3"></td></tr>
            </tfoot>
            <?php } ?>
        </table>
    </div>
</div>
<?php hms_layout_footer(); ?>
