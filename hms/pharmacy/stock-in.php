<?php
/**
 * Pharmacy: Receive Stock - goods in from a supplier.
 *
 * One receipt per supplier delivery. Each line is a medicine, how many came,
 * what each cost, and the batch and expiry printed on the box. Stock, cost
 * price, batch ledger and (optionally) the selling price are all updated
 * together by hms_shop_receive().
 */
session_start();
include 'include/config.php';
$navRole = hms_shop_require();
$staffId = (int) $_SESSION['id'];
$role = (string) $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hms_verify_csrf();
    $lines = array();
    $fields = array('medicine_id', 'quantity', 'unit_cost', 'batch_no', 'expiry_date', 'sale_price');
    $count = isset($_POST['medicine_id']) && is_array($_POST['medicine_id']) ? count($_POST['medicine_id']) : 0;
    for ($i = 0; $i < $count; $i++) {
        $line = array();
        foreach ($fields as $field) {
            $line[$field] = (isset($_POST[$field]) && is_array($_POST[$field]) && isset($_POST[$field][$i])) ? (string) $_POST[$field][$i] : '';
        }
        $lines[] = $line;
    }
    $head = array(
        'supplier_id' => hms_int(hms_post('supplier_id')),
        'invoice_no' => hms_post('invoice_no'),
        'purchase_date' => hms_post('purchase_date'),
        'notes' => hms_post('notes'),
    );
    $error = '';
    $purchaseId = hms_shop_receive($con, $head, $lines, $staffId, $role, $error);
    if ($purchaseId > 0) {
        hms_flash('success', 'Stock received and added to the shelf (receipt GRN-' . str_pad((string) $purchaseId, 5, '0', STR_PAD_LEFT) . ').');
        hms_redirect('stock-in.php?view=' . $purchaseId);
    }
    hms_flash('danger', $error);
    $_SESSION['stockin_old'] = array('head' => $head, 'lines' => $lines);
    hms_redirect('stock-in.php');
}

$old = isset($_SESSION['stockin_old']) ? $_SESSION['stockin_old'] : array();
unset($_SESSION['stockin_old']);

$medicines = hms_fetch_all($con, 'SELECT id, name, strength, form, sale_price, purchase_price, stock_quantity FROM medicines WHERE status = "Active" ORDER BY name');
$suppliers = hms_fetch_all($con, 'SELECT id, name FROM suppliers WHERE status = "Active" ORDER BY name');
$recent = hms_fetch_all(
    $con,
    'SELECT p.*, s.name AS supplier_name,
            (SELECT COUNT(*) FROM purchase_items pi WHERE pi.purchase_id = p.id) AS line_count,
            (SELECT COALESCE(SUM(pi.quantity), 0) FROM purchase_items pi WHERE pi.purchase_id = p.id) AS units
       FROM purchases p LEFT JOIN suppliers s ON s.id = p.supplier_id
      ORDER BY p.id DESC LIMIT 30'
);
$viewId = hms_int(hms_get('view'));
$viewLines = $viewId > 0 ? hms_fetch_all(
    $con,
    'SELECT pi.*, m.name, m.strength, m.form FROM purchase_items pi JOIN medicines m ON m.id = pi.medicine_id WHERE pi.purchase_id = ? ORDER BY pi.id',
    'i',
    array($viewId)
) : array();
$viewHead = $viewId > 0 ? hms_fetch_one($con, 'SELECT p.*, s.name AS supplier_name FROM purchases p LEFT JOIN suppliers s ON s.id = p.supplier_id WHERE p.id = ?', 'i', array($viewId)) : null;

$catalog = array();
foreach ($medicines as $m) {
    $catalog[] = array('id' => (int) $m['id'], 'name' => hms_medicine_label($m['name'], (string) $m['strength'], (string) $m['form']),
        'price' => round((float) $m['sale_price'], 2), 'cost' => round((float) $m['purchase_price'], 2), 'stock' => (int) $m['stock_quantity']);
}
$oldHead = isset($old['head']) ? $old['head'] : array();
$oldLines = isset($old['lines']) ? $old['lines'] : array();

hms_layout_header('Receive Stock', $navRole, 'stock-in');
?>
<style>
    .si-table td { vertical-align: middle; }
    .si-table select { min-width: 200px; }
    .si-table input { min-width: 78px; }
    .si-table input[type=date] { min-width: 140px; }
</style>
<div class="hms-page-title">
    <div>
        <h1>Receive Stock</h1>
        <p class="text-muted mb-0">Record a delivery from a supplier. Each line goes onto the shelf with its batch number and expiry date.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-secondary" href="../admin/crud.php?module=suppliers"><i class="bi bi-truck me-1"></i>Suppliers</a>
        <a class="btn btn-outline-secondary" href="../admin/crud.php?module=medicines"><i class="bi bi-capsule me-1"></i>Medicines</a>
    </div>
</div>

<?php if ($viewHead) { ?>
<div class="hms-card p-4 mb-3 border-start border-4 border-success">
    <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
        <div>
            <h2 class="h5 mb-1">GRN-<?php echo str_pad((string) $viewHead['id'], 5, '0', STR_PAD_LEFT); ?> &middot; <?php echo hms_e($viewHead['supplier_name'] !== null ? $viewHead['supplier_name'] : 'No supplier'); ?></h2>
            <div class="text-muted small">Received <?php echo hms_e(date('d M Y', strtotime((string) $viewHead['purchase_date']))); ?><?php echo (string) $viewHead['invoice_no'] !== '' ? ' &middot; supplier invoice ' . hms_e($viewHead['invoice_no']) : ''; ?><?php echo (string) $viewHead['created_by_name'] !== '' ? ' &middot; by ' . hms_e($viewHead['created_by_name']) : ''; ?></div>
        </div>
        <div class="fw-bold fs-5"><?php echo hms_e(hms_money($viewHead['total_amount'])); ?></div>
    </div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Medicine</th><th>Batch</th><th>Expiry</th><th class="text-end">Qty</th><th class="text-end">Cost</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
            <?php foreach ($viewLines as $line) { ?>
                <tr>
                    <td><?php echo hms_e(hms_medicine_label($line['name'], (string) $line['strength'], (string) $line['form'])); ?></td>
                    <td><?php echo hms_e((string) $line['batch_no'] !== '' ? $line['batch_no'] : '—'); ?></td>
                    <td><?php echo $line['expiry_date'] ? hms_e(date('d M Y', strtotime((string) $line['expiry_date']))) : '—'; ?></td>
                    <td class="text-end"><?php echo (int) $line['quantity']; ?></td>
                    <td class="text-end"><?php echo hms_e(hms_money($line['unit_price'])); ?></td>
                    <td class="text-end"><?php echo hms_e(hms_money($line['total_price'])); ?></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
    <?php if ((string) $viewHead['notes'] !== '') { ?><div class="small text-muted mt-2">Notes: <?php echo hms_e($viewHead['notes']); ?></div><?php } ?>
</div>
<?php } ?>

<form method="post" class="hms-card p-4 mb-4" id="siForm" autocomplete="off">
    <?php echo hms_csrf_field(); ?>
    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <label class="form-label">Supplier</label>
            <select name="supplier_id" class="form-select">
                <option value="0">No supplier / opening stock</option>
                <?php foreach ($suppliers as $supplier) { ?>
                    <option value="<?php echo (int) $supplier['id']; ?>"<?php echo (isset($oldHead['supplier_id']) && (int) $oldHead['supplier_id'] === (int) $supplier['id']) ? ' selected' : ''; ?>><?php echo hms_e($supplier['name']); ?></option>
                <?php } ?>
            </select>
            <?php if (!$suppliers) { ?><div class="form-text">No suppliers yet - <a href="../admin/crud.php?module=suppliers">add one</a>.</div><?php } ?>
        </div>
        <div class="col-md-3">
            <label class="form-label">Supplier invoice no. <span class="text-muted fw-normal">(optional)</span></label>
            <input type="text" name="invoice_no" class="form-control" maxlength="80" value="<?php echo hms_e(isset($oldHead['invoice_no']) ? $oldHead['invoice_no'] : ''); ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">Date received</label>
            <input type="date" name="purchase_date" class="form-control" max="<?php echo date('Y-m-d'); ?>" value="<?php echo hms_e(isset($oldHead['purchase_date']) && $oldHead['purchase_date'] !== '' ? $oldHead['purchase_date'] : date('Y-m-d')); ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">Notes <span class="text-muted fw-normal">(optional)</span></label>
            <input type="text" name="notes" class="form-control" maxlength="255" value="<?php echo hms_e(isset($oldHead['notes']) ? $oldHead['notes'] : ''); ?>">
        </div>
    </div>

    <div class="table-responsive">
        <table class="table si-table">
            <thead>
                <tr><th>Medicine</th><th>Qty</th><th>Cost / unit</th><th>Batch no.</th><th>Expiry date</th><th>New sale price <span class="text-muted fw-normal">(optional)</span></th><th class="text-end">Amount</th><th></th></tr>
            </thead>
            <tbody id="siRows"></tbody>
        </table>
    </div>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <button type="button" class="btn btn-outline-primary" id="siAdd"><i class="bi bi-plus-lg me-1"></i>Add line</button>
        <div class="fs-5">Delivery total: <strong id="siTotal">0.00</strong></div>
    </div>
    <div class="text-end mt-3">
        <button class="btn btn-primary btn-lg"><i class="bi bi-box-arrow-in-down me-1"></i>Receive Stock</button>
    </div>
</form>

<div class="hms-card p-4">
    <h2 class="h6 mb-3">Recent deliveries</h2>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Receipt</th><th>Date</th><th>Supplier</th><th>Supplier invoice</th><th class="text-end">Lines</th><th class="text-end">Units</th><th class="text-end">Cost</th><th>By</th><th></th></tr></thead>
            <tbody>
            <?php if (!$recent) { ?><tr><td colspan="9" class="text-center text-muted py-4">No stock received yet.</td></tr><?php } ?>
            <?php foreach ($recent as $row) { ?>
                <tr>
                    <td><strong>GRN-<?php echo str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                    <td><?php echo hms_e(date('d M Y', strtotime((string) $row['purchase_date']))); ?></td>
                    <td><?php echo hms_e($row['supplier_name'] !== null ? $row['supplier_name'] : '—'); ?></td>
                    <td><?php echo hms_e((string) $row['invoice_no'] !== '' ? $row['invoice_no'] : '—'); ?></td>
                    <td class="text-end"><?php echo (int) $row['line_count']; ?></td>
                    <td class="text-end"><?php echo (int) $row['units']; ?></td>
                    <td class="text-end"><?php echo hms_e(hms_money($row['total_amount'])); ?></td>
                    <td><?php echo hms_e((string) $row['created_by_name'] !== '' ? $row['created_by_name'] : '—'); ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="stock-in.php?view=<?php echo (int) $row['id']; ?>">View</a></td>
                </tr>
            <?php } ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var catalog = <?php echo json_encode($catalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var old = <?php echo json_encode(array_values($oldLines), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var byId = {};
    catalog.forEach(function (m) { byId[m.id] = m; });
    var body = document.getElementById('siRows');
    var today = '<?php echo date('Y-m-d'); ?>';

    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
    function money(n) { return (Math.round(n * 100) / 100).toFixed(2); }

    function options(selected) {
        return '<option value="">Choose medicine...</option>' + catalog.map(function (m) {
            return '<option value="' + m.id + '"' + (String(m.id) === String(selected) ? ' selected' : '') + '>' + esc(m.name) + ' (stock ' + m.stock + ')</option>';
        }).join('');
    }

    function addRow(v) {
        v = v || {};
        var tr = document.createElement('tr');
        tr.innerHTML = '<td><select name="medicine_id[]" class="form-select form-select-sm">' + options(v.medicine_id) + '</select></td>'
            + '<td><input type="number" name="quantity[]" class="form-control form-control-sm" min="1" step="1" value="' + esc(v.quantity || '') + '"></td>'
            + '<td><input type="number" name="unit_cost[]" class="form-control form-control-sm" min="0" step="0.01" value="' + esc(v.unit_cost || '') + '"></td>'
            + '<td><input type="text" name="batch_no[]" class="form-control form-control-sm" maxlength="80" value="' + esc(v.batch_no || '') + '"></td>'
            + '<td><input type="date" name="expiry_date[]" class="form-control form-control-sm" min="' + today + '" value="' + esc(v.expiry_date || '') + '"></td>'
            + '<td><input type="number" name="sale_price[]" class="form-control form-control-sm" min="0" step="0.01" value="' + esc(v.sale_price || '') + '"></td>'
            + '<td class="text-end fw-semibold" data-amount>0.00</td>'
            + '<td><button type="button" class="btn btn-sm btn-outline-danger" data-remove title="Remove"><i class="bi bi-x-lg"></i></button></td>';
        body.appendChild(tr);
        hint(tr);
        total();
    }

    /* Show the current price and last cost as placeholders when a medicine is picked. */
    function hint(tr) {
        var m = byId[tr.querySelector('select').value];
        var price = tr.querySelector('[name="sale_price[]"]');
        var cost = tr.querySelector('[name="unit_cost[]"]');
        price.placeholder = m ? 'now ' + money(m.price) : '';
        cost.placeholder = m && m.cost > 0 ? 'last ' + money(m.cost) : '';
    }

    function total() {
        var t = 0;
        body.querySelectorAll('tr').forEach(function (tr) {
            var q = parseFloat(tr.querySelector('[name="quantity[]"]').value) || 0;
            var c = parseFloat(tr.querySelector('[name="unit_cost[]"]').value) || 0;
            tr.querySelector('[data-amount]').textContent = money(q * c);
            t += q * c;
        });
        document.getElementById('siTotal').textContent = money(t);
    }

    body.addEventListener('input', total);
    body.addEventListener('change', function (e) { if (e.target.tagName === 'SELECT') hint(e.target.closest('tr')); });
    body.addEventListener('click', function (e) {
        if (e.target.closest('[data-remove]')) {
            e.target.closest('tr').remove();
            if (!body.children.length) addRow();
            total();
        }
    });
    document.getElementById('siAdd').addEventListener('click', function () { addRow(); });

    if (old.length) { old.forEach(addRow); } else { addRow(); addRow(); addRow(); }
})();
</script>
<?php hms_layout_footer(); ?>
