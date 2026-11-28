<?php
/**
 * Pharmacy: Stock Adjustments.
 *
 * Every change to the shelf count that is not a sale or a delivery: opening
 * stock when the system starts, a stock-take correction, expired or damaged
 * boxes thrown away, a customer return. Each one needs a reason and is kept
 * on the ledger with who did it, so the shelf count can always be explained.
 */
session_start();
include 'include/config.php';
$navRole = hms_shop_require();
$staffId = (int) $_SESSION['id'];
$role = (string) $_SESSION['role'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hms_verify_csrf();
    $adj = array(
        'medicine_id' => hms_int(hms_post('medicine_id')),
        'direction' => hms_post('direction') === 'out' ? 'out' : 'in',
        'quantity' => hms_int(hms_post('quantity')),
        'reason' => hms_post('direction') === 'out' ? hms_post('reason_out') : hms_post('reason_in'),
        'notes' => hms_post('notes'),
        'batch_key' => hms_post('batch_key'),
        'batch_no' => hms_post('batch_no'),
        'expiry_date' => hms_post('expiry_date'),
        'unit_cost' => hms_post('unit_cost'),
    );
    $error = '';
    if (hms_shop_adjust($con, $adj, $staffId, $role, $error)) {
        hms_flash('success', 'Stock adjusted.');
        hms_redirect('stock-adjust.php?medicine_id=' . (int) $adj['medicine_id']);
    }
    hms_flash('danger', $error);
    $_SESSION['adjust_old'] = $adj;
    hms_redirect('stock-adjust.php?medicine_id=' . (int) $adj['medicine_id']);
}

$old = isset($_SESSION['adjust_old']) ? $_SESSION['adjust_old'] : array();
unset($_SESSION['adjust_old']);
$selected = hms_int(hms_get('medicine_id'));
$reasons = hms_shop_adjust_reasons();

$medicines = hms_fetch_all($con, 'SELECT * FROM medicines WHERE status = "Active" ORDER BY name');
$today = date('Y-m-d');
$info = array();
$allBatches = hms_shop_all_batches($con);
foreach ($medicines as $m) {
    $summary = hms_shop_stock_summary($con, $m, isset($allBatches[(int) $m['id']]) ? $allBatches[(int) $m['id']] : array());
    $batches = array();
    foreach ($summary['batches'] as $b) {
        $batches[] = array(
            'key' => (string) $b['batch_no'] . '|' . (string) $b['expiry_date'],
            'label' => ((string) $b['batch_no'] !== '' ? 'Batch ' . $b['batch_no'] : 'No batch no.')
                . ($b['expiry_date'] ? ' - exp ' . date('d M Y', strtotime((string) $b['expiry_date'])) : '')
                . ($b['expiry_date'] && $b['expiry_date'] < $today ? ' (EXPIRED)' : '')
                . ' - ' . (int) $b['qty'] . ' left',
        );
    }
    $info[(int) $m['id']] = array(
        'name' => hms_medicine_label($m['name'], (string) $m['strength'], (string) $m['form']),
        'stock' => $summary['stock'], 'expired' => $summary['expired'], 'unbatched' => $summary['unbatched'], 'batches' => $batches,
    );
}

$history = hms_fetch_all(
    $con,
    'SELECT s.*, m.name, m.strength, m.form FROM medicine_stock s JOIN medicines m ON m.id = s.medicine_id
      WHERE s.reference_type = "Adjustment"' . ($selected > 0 ? ' AND s.medicine_id = ' . (int) $selected : '') . '
      ORDER BY s.id DESC LIMIT 60'
);

hms_layout_header('Stock Adjustments', $navRole, 'adjust');
$oldDir = isset($old['direction']) ? $old['direction'] : 'in';
?>
<div class="hms-page-title">
    <div>
        <h1>Stock Adjustments</h1>
        <p class="text-muted mb-0">Opening stock, stock-take corrections, expired or damaged stock removed, and returns. Every change needs a reason.</p>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-5">
        <form method="post" class="hms-card p-4" autocomplete="off">
            <?php echo hms_csrf_field(); ?>
            <div class="mb-3">
                <label class="form-label">Medicine</label>
                <select name="medicine_id" id="adjMedicine" class="form-select" required>
                    <option value="">Choose medicine...</option>
                    <?php foreach ($info as $id => $m) { ?>
                        <option value="<?php echo (int) $id; ?>"<?php echo ($id === $selected || (isset($old['medicine_id']) && (int) $old['medicine_id'] === $id)) ? ' selected' : ''; ?>><?php echo hms_e($m['name']); ?> (<?php echo (int) $m['stock']; ?>)</option>
                    <?php } ?>
                </select>
                <div class="small mt-2" id="adjInfo"></div>
            </div>

            <div class="btn-group w-100 mb-3" role="group">
                <input type="radio" class="btn-check" name="direction" id="dirIn" value="in"<?php echo $oldDir === 'in' ? ' checked' : ''; ?>>
                <label class="btn btn-outline-success" for="dirIn"><i class="bi bi-plus-circle me-1"></i>Add to stock</label>
                <input type="radio" class="btn-check" name="direction" id="dirOut" value="out"<?php echo $oldDir === 'out' ? ' checked' : ''; ?>>
                <label class="btn btn-outline-danger" for="dirOut"><i class="bi bi-dash-circle me-1"></i>Remove from stock</label>
            </div>

            <div class="row g-2">
                <div class="col-5">
                    <label class="form-label">Quantity</label>
                    <input type="number" name="quantity" class="form-control" min="1" step="1" required value="<?php echo hms_e(isset($old['quantity']) && $old['quantity'] ? $old['quantity'] : ''); ?>">
                </div>
                <div class="col-7" data-when="in">
                    <label class="form-label">Reason</label>
                    <select name="reason_in" class="form-select">
                        <?php foreach ($reasons['in'] as $reason) { ?><option<?php echo (isset($old['reason']) && $old['reason'] === $reason) ? ' selected' : ''; ?>><?php echo hms_e($reason); ?></option><?php } ?>
                    </select>
                </div>
                <div class="col-7" data-when="out">
                    <label class="form-label">Reason</label>
                    <select name="reason_out" class="form-select">
                        <?php foreach ($reasons['out'] as $reason) { ?><option<?php echo (isset($old['reason']) && $old['reason'] === $reason) ? ' selected' : ''; ?>><?php echo hms_e($reason); ?></option><?php } ?>
                    </select>
                </div>
                <div class="col-6" data-when="in">
                    <label class="form-label">Batch no. <span class="text-muted fw-normal">(optional)</span></label>
                    <input type="text" name="batch_no" class="form-control" maxlength="80" value="<?php echo hms_e(isset($old['batch_no']) ? $old['batch_no'] : ''); ?>">
                </div>
                <div class="col-6" data-when="in">
                    <label class="form-label">Expiry date <span class="text-muted fw-normal">(optional)</span></label>
                    <input type="date" name="expiry_date" class="form-control" value="<?php echo hms_e(isset($old['expiry_date']) ? $old['expiry_date'] : ''); ?>">
                </div>
                <div class="col-12" data-when="in">
                    <label class="form-label">Cost per unit <span class="text-muted fw-normal">(optional - for opening stock, so profit reports are right)</span></label>
                    <input type="number" name="unit_cost" class="form-control" min="0" step="0.01" value="<?php echo hms_e(isset($old['unit_cost']) ? $old['unit_cost'] : ''); ?>">
                </div>
                <div class="col-12" data-when="out">
                    <label class="form-label">Take from</label>
                    <select name="batch_key" id="adjBatch" class="form-select"></select>
                    <div class="form-text">To throw away expired stock, pick the expired batch.</div>
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <input type="text" name="notes" class="form-control" maxlength="255" placeholder="Required when the reason is Other" value="<?php echo hms_e(isset($old['notes']) ? $old['notes'] : ''); ?>">
                </div>
            </div>
            <button class="btn btn-primary w-100 mt-3"><i class="bi bi-check2 me-1"></i>Save Adjustment</button>
        </form>
    </div>

    <div class="col-xl-7">
        <div class="hms-card p-4">
            <h2 class="h6 mb-3">Recent adjustments<?php echo $selected > 0 && isset($info[$selected]) ? ' - ' . hms_e($info[$selected]['name']) : ''; ?></h2>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead><tr><th>Date</th><th>Medicine</th><th class="text-end">Qty</th><th>Reason</th><th>Batch</th><th>By</th></tr></thead>
                    <tbody>
                    <?php if (!$history) { ?><tr><td colspan="6" class="text-center text-muted py-4">No adjustments yet.</td></tr><?php } ?>
                    <?php foreach ($history as $row) { ?>
                        <tr>
                            <td class="text-nowrap"><?php echo hms_e(date('d M Y H:i', strtotime((string) $row['created_at']))); ?></td>
                            <td><?php echo hms_e(hms_medicine_label($row['name'], (string) $row['strength'], (string) $row['form'])); ?></td>
                            <td class="text-end fw-semibold <?php echo (int) $row['quantity'] < 0 ? 'text-danger' : 'text-success'; ?>"><?php echo ((int) $row['quantity'] > 0 ? '+' : '') . (int) $row['quantity']; ?></td>
                            <td><?php echo hms_e((string) $row['reason']); ?><?php if ((string) $row['notes'] !== '') { ?><div class="small text-muted"><?php echo hms_e($row['notes']); ?></div><?php } ?></td>
                            <td class="small"><?php echo hms_e(trim(((string) $row['batch_no']) . ($row['expiry_date'] ? ' exp ' . date('M Y', strtotime((string) $row['expiry_date'])) : '')) ?: '—'); ?></td>
                            <td><?php echo hms_e((string) $row['created_by_name'] !== '' ? $row['created_by_name'] : '—'); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var info = <?php echo json_encode((object) $info, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var oldKey = <?php echo json_encode(isset($old['batch_key']) ? $old['batch_key'] : ''); ?>;
    var med = document.getElementById('adjMedicine');
    var batch = document.getElementById('adjBatch');
    var box = document.getElementById('adjInfo');
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

    function sync() {
        var dir = document.querySelector('input[name=direction]:checked').value;
        document.querySelectorAll('[data-when]').forEach(function (el) { el.style.display = el.dataset.when === dir ? '' : 'none'; });
        var m = info[med.value];
        if (!m) { box.innerHTML = ''; batch.innerHTML = '<option value="">Earliest expiry first</option>'; return; }
        box.innerHTML = '<span class="badge text-bg-light border">In stock: ' + m.stock + '</span> '
            + (m.expired ? '<span class="badge text-bg-danger">Expired: ' + m.expired + '</span> ' : '')
            + (m.unbatched ? '<span class="badge text-bg-secondary">No batch recorded: ' + m.unbatched + '</span>' : '');
        batch.innerHTML = '<option value="">Earliest expiry first</option>' + m.batches.map(function (b) {
            return '<option value="' + esc(b.key) + '"' + (b.key === oldKey ? ' selected' : '') + '>' + esc(b.label) + '</option>';
        }).join('');
    }
    med.addEventListener('change', sync);
    document.querySelectorAll('input[name=direction]').forEach(function (r) { r.addEventListener('change', sync); });
    sync();
})();
</script>
<?php hms_layout_footer(); ?>
