<?php
/**
 * Pharmacy: New Sale - the counter.
 *
 * Search a medicine, add it, set the quantity, take the money, print the
 * receipt. The page only collects the order; hms_shop_sell() decides
 * everything that matters (price, stock, expiry) inside one transaction, so
 * a stale screen or two counters selling the last box at once can never
 * oversell or sell at an old price.
 */
session_start();
include 'include/config.php';
$navRole = hms_shop_require();
$staffId = (int) $_SESSION['id'];
$role = (string) $_SESSION['role'];

$old = array();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hms_verify_csrf();

    /* Arrays are read straight from $_POST - hms_post() flattens them to "Array". */
    $ids = (isset($_POST['med']) && is_array($_POST['med'])) ? $_POST['med'] : array();
    $qtys = (isset($_POST['qty']) && is_array($_POST['qty'])) ? $_POST['qty'] : array();
    $lines = array();
    foreach ($ids as $i => $id) {
        $id = (int) $id;
        $qty = isset($qtys[$i]) ? (int) $qtys[$i] : 0;
        if ($id > 0 && $qty > 0) {
            $lines[$id] = (isset($lines[$id]) ? $lines[$id] : 0) + $qty;
        }
    }
    $sale = array(
        'customer_name' => hms_post('customer_name'),
        'customer_phone' => hms_post('customer_phone'),
        'prescriber' => hms_post('prescriber'),
        'discount' => str_replace(',', '', hms_post('discount')),
        'discount_reason' => hms_post('discount_reason'),
        'payment_method' => hms_post('payment_method', 'Cash'),
        'reference_no' => hms_post('reference_no'),
    );

    $error = '';
    $result = hms_shop_sell($con, $lines, $sale, $staffId, $role, $error);
    if ($result) {
        hms_flash('success', 'Sale ' . $result['invoice_no'] . ' completed - ' . hms_money($result['total']) . '.');
        hms_redirect('receipt.php?invoice_id=' . (int) $result['invoice_id'] . '&new=1');
    }
    hms_flash('danger', $error);
    /* Keep the basket so the cashier only fixes the line that was refused. */
    $old = array('lines' => $lines, 'sale' => $sale);
    $_SESSION['pos_old'] = $old;
    hms_redirect('pos.php');
}

if (!empty($_SESSION['pos_old'])) {
    $old = $_SESSION['pos_old'];
    unset($_SESSION['pos_old']);
}

$catalog = hms_shop_sale_catalog($con);
$today = (float) hms_scalar(
    $con,
    'SELECT COALESCE(SUM(p.amount), 0) FROM payments p JOIN invoices i ON i.id = p.invoice_id
      WHERE DATE(p.paid_at) = CURDATE() AND i.sale_channel = "Counter"'
);
$todayCount = (int) hms_scalar($con, 'SELECT COUNT(*) FROM invoices WHERE sale_channel = "Counter" AND DATE(invoice_date) = CURDATE() AND status IN ("Paid","Waived")');
$oldSale = isset($old['sale']) ? $old['sale'] : array();
$oldLines = isset($old['lines']) ? $old['lines'] : array();

hms_layout_header('New Sale', $navRole, 'pos');
?>
<style>
    .pos-search { position: relative; }
    .pos-results { position: absolute; z-index: 20; left: 0; right: 0; top: 100%; margin-top: 4px; background: #fff;
        border: 1px solid #d3ebe4; border-radius: 12px; box-shadow: 0 12px 30px rgba(5,59,58,.12); max-height: 360px; overflow-y: auto; display: none; }
    .pos-results.open { display: block; }
    .pos-result { padding: 10px 14px; cursor: pointer; display: flex; justify-content: space-between; gap: 12px; border-bottom: 1px solid #f0f4f3; }
    .pos-result:last-child { border-bottom: 0; }
    .pos-result.active, .pos-result:hover { background: #ecf8f4; }
    .pos-result.disabled { opacity: .55; cursor: not-allowed; }
    .pos-result .meta { font-size: 12px; color: #52606d; }
    .pos-cart td { vertical-align: middle; }
    .pos-cart input[type=number] { width: 90px; }
    .pos-total { font-size: 34px; font-weight: 800; color: #053b3a; line-height: 1; }
    .pos-change { font-size: 20px; font-weight: 700; }
    .pos-empty { padding: 34px 10px; text-align: center; color: #7b8794; }
</style>

<div class="hms-page-title">
    <div>
        <h1>New Sale</h1>
        <p class="text-muted mb-0">Search a medicine, set the quantity, take the payment and print the receipt.</p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <span class="badge text-bg-light border p-2">Today: <?php echo (int) $todayCount; ?> sale(s) &middot; <?php echo hms_e(hms_money($today)); ?></span>
        <a class="btn btn-outline-secondary" href="sales.php"><i class="bi bi-receipt-cutoff me-1"></i>Sales</a>
    </div>
</div>

<form method="post" id="posForm" autocomplete="off">
    <?php echo hms_csrf_field(); ?>
    <div class="row g-3">
        <div class="col-xl-8">
            <div class="hms-card p-4 h-100">
                <div class="pos-search mb-3">
                    <label class="form-label fw-semibold">Medicine</label>
                    <div class="input-group input-group-lg">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control" id="posSearch" placeholder="Type a medicine or generic name..." autofocus>
                    </div>
                    <div class="pos-results" id="posResults"></div>
                    <div class="form-text">Arrow keys to move, Enter to add. Prices come from the Price List; only stock that is in date can be sold.</div>
                </div>

                <div class="table-responsive">
                    <table class="table pos-cart mb-0">
                        <thead>
                            <tr><th>Medicine</th><th class="text-end">Price</th><th>Qty</th><th class="text-end">Amount</th><th></th></tr>
                        </thead>
                        <tbody id="posCart"></tbody>
                    </table>
                    <div class="pos-empty" id="posEmpty"><i class="bi bi-cart3 fs-2 d-block mb-2"></i>The basket is empty. Search a medicine above to start the sale.</div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="hms-card p-4">
                <div class="d-flex justify-content-between align-items-end mb-1">
                    <span class="text-muted">Total to pay</span>
                    <span class="pos-total" id="posTotal">0.00</span>
                </div>
                <div class="d-flex justify-content-between small text-muted mb-3">
                    <span>Subtotal <span id="posSubtotal">0.00</span></span>
                    <span>Discount <span id="posDiscountShow">0.00</span></span>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label">Customer name</label>
                        <input type="text" name="customer_name" class="form-control" maxlength="160" placeholder="Walk-in" value="<?php echo hms_e(isset($oldSale['customer_name']) ? $oldSale['customer_name'] : ''); ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Phone</label>
                        <input type="tel" name="customer_phone" class="form-control" maxlength="40" value="<?php echo hms_e(isset($oldSale['customer_phone']) ? $oldSale['customer_phone'] : ''); ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Prescription from <span class="text-muted fw-normal">(optional)</span></label>
                        <input type="text" name="prescriber" class="form-control" maxlength="160" placeholder="Doctor or clinic on the prescription" value="<?php echo hms_e(isset($oldSale['prescriber']) ? $oldSale['prescriber'] : ''); ?>">
                    </div>
                    <div class="col-5">
                        <label class="form-label">Discount</label>
                        <input type="number" name="discount" id="posDiscount" class="form-control" min="0" step="0.01" placeholder="0.00" value="<?php echo hms_e(isset($oldSale['discount']) ? $oldSale['discount'] : ''); ?>">
                    </div>
                    <div class="col-7" id="posReasonWrap">
                        <label class="form-label">Discount reason</label>
                        <select name="discount_reason" class="form-select">
                            <option value="">Choose...</option>
                            <?php foreach (hms_discount_reasons() as $reason) { ?>
                                <option value="<?php echo hms_e($reason); ?>"<?php echo (isset($oldSale['discount_reason']) && $oldSale['discount_reason'] === $reason) ? ' selected' : ''; ?>><?php echo hms_e($reason); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Payment method</label>
                        <?php hms_render_payment_method_select(isset($oldSale['payment_method']) ? $oldSale['payment_method'] : 'Cash'); ?>
                    </div>
                    <?php hms_render_reference_field(isset($oldSale['reference_no']) ? $oldSale['reference_no'] : '', 'col-12'); ?>
                    <div class="col-6">
                        <label class="form-label">Amount received</label>
                        <input type="number" id="posTendered" class="form-control" min="0" step="0.01" placeholder="0.00">
                    </div>
                    <div class="col-6 d-flex flex-column justify-content-end">
                        <div class="text-muted small">Change to give</div>
                        <div class="pos-change" id="posChange">0.00</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg w-100 mt-3" id="posSubmit" disabled>
                    <i class="bi bi-check2-circle me-1"></i>Complete Sale &amp; Print Receipt
                </button>
                <button type="button" class="btn btn-outline-secondary w-100 mt-2" id="posClear">Clear basket</button>
            </div>
        </div>
    </div>
</form>

<script>
(function () {
    var catalog = <?php echo json_encode($catalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var preset = <?php echo json_encode((object) $oldLines); ?>;
    var byId = {};
    catalog.forEach(function (m) { byId[m.id] = m; });

    var search = document.getElementById('posSearch');
    var results = document.getElementById('posResults');
    var cartBody = document.getElementById('posCart');
    var empty = document.getElementById('posEmpty');
    var submit = document.getElementById('posSubmit');
    var discount = document.getElementById('posDiscount');
    var tendered = document.getElementById('posTendered');
    var reasonWrap = document.getElementById('posReasonWrap');
    var cart = [];          /* {id, qty} in the order added */
    var active = -1;
    var shown = [];

    function money(n) { return (Math.round(n * 100) / 100).toFixed(2); }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

    function find(q) {
        q = q.trim().toLowerCase();
        if (!q) return [];
        return catalog.filter(function (m) {
            return m.name.toLowerCase().indexOf(q) !== -1 || (m.generic && m.generic.toLowerCase().indexOf(q) !== -1);
        }).slice(0, 40);
    }

    function why(m) {
        if (m.price <= 0) return 'No price yet';
        if (m.sellable <= 0) return m.stock > 0 ? 'Only expired stock' : 'Out of stock';
        return '';
    }

    function renderResults() {
        shown = find(search.value);
        if (!shown.length) {
            results.innerHTML = search.value.trim() ? '<div class="pos-result disabled"><span>No medicine matches.</span></div>' : '';
            results.classList.toggle('open', !!search.value.trim());
            return;
        }
        results.innerHTML = shown.map(function (m, i) {
            var block = why(m);
            return '<div class="pos-result' + (i === active ? ' active' : '') + (block ? ' disabled' : '') + '" data-i="' + i + '">'
                + '<div><div class="fw-semibold">' + esc(m.name) + '</div><div class="meta">' + esc(m.generic || '') + (m.expiry ? ' &middot; exp ' + esc(m.expiry) : '') + '</div></div>'
                + '<div class="text-end"><div class="fw-semibold">' + money(m.price) + '</div><div class="meta">' + (block ? '<span class="text-danger">' + block + '</span>' : m.sellable + ' in stock') + '</div></div>'
                + '</div>';
        }).join('');
        results.classList.add('open');
    }

    function add(m, qty) {
        if (!m || why(m)) return;
        var line = cart.filter(function (l) { return l.id === m.id; })[0];
        if (line) { line.qty = Math.min(m.sellable, line.qty + (qty || 1)); }
        else { cart.push({ id: m.id, qty: Math.min(m.sellable, qty || 1) }); }
        renderCart();
        search.value = '';
        active = -1;
        results.classList.remove('open');
        search.focus();
    }

    function renderCart() {
        cartBody.innerHTML = cart.map(function (l, i) {
            var m = byId[l.id];
            return '<tr>'
                + '<td><div class="fw-semibold">' + esc(m.name) + '</div><div class="small text-muted">' + m.sellable + ' available</div>'
                + '<input type="hidden" name="med[]" value="' + m.id + '"></td>'
                + '<td class="text-end">' + money(m.price) + '</td>'
                + '<td><input type="number" class="form-control form-control-sm" name="qty[]" min="1" max="' + m.sellable + '" value="' + l.qty + '" data-i="' + i + '"></td>'
                + '<td class="text-end fw-semibold">' + money(m.price * l.qty) + '</td>'
                + '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger" data-remove="' + i + '" title="Remove"><i class="bi bi-x-lg"></i></button></td>'
                + '</tr>';
        }).join('');
        empty.style.display = cart.length ? 'none' : '';
        totals();
    }

    function totals() {
        var sub = cart.reduce(function (s, l) { return s + byId[l.id].price * l.qty; }, 0);
        var disc = Math.min(sub, Math.max(0, parseFloat(discount.value) || 0));
        var total = sub - disc;
        document.getElementById('posSubtotal').textContent = money(sub);
        document.getElementById('posDiscountShow').textContent = money(disc);
        document.getElementById('posTotal').textContent = money(total);
        var got = parseFloat(tendered.value);
        var change = isNaN(got) ? 0 : got - total;
        var ch = document.getElementById('posChange');
        ch.textContent = money(Math.max(0, change));
        ch.className = 'pos-change' + (!isNaN(got) && change < 0 ? ' text-danger' : '');
        reasonWrap.style.visibility = (parseFloat(discount.value) || 0) > 0 ? 'visible' : 'hidden';
        submit.disabled = cart.length === 0;
    }

    search.addEventListener('input', function () { active = -1; renderResults(); });
    search.addEventListener('focus', function () { if (search.value.trim()) renderResults(); });
    search.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') { active = Math.min(shown.length - 1, active + 1); renderResults(); e.preventDefault(); }
        else if (e.key === 'ArrowUp') { active = Math.max(0, active - 1); renderResults(); e.preventDefault(); }
        else if (e.key === 'Enter') {
            e.preventDefault();
            var pick = shown[active >= 0 ? active : 0];
            if (pick) add(pick, 1);
        } else if (e.key === 'Escape') { results.classList.remove('open'); }
    });
    results.addEventListener('mousedown', function (e) {
        var row = e.target.closest('.pos-result');
        if (row && row.dataset.i !== undefined) { e.preventDefault(); add(shown[+row.dataset.i], 1); }
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.pos-search')) results.classList.remove('open'); });

    cartBody.addEventListener('input', function (e) {
        if (e.target.name === 'qty[]') {
            var l = cart[+e.target.dataset.i];
            var m = byId[l.id];
            var v = parseInt(e.target.value, 10);
            if (!isNaN(v)) { l.qty = Math.max(1, Math.min(m.sellable, v)); }
            totals();
            var row = e.target.closest('tr');
            row.children[3].textContent = money(m.price * l.qty);
        }
    });
    cartBody.addEventListener('change', function (e) { if (e.target.name === 'qty[]') renderCart(); });
    cartBody.addEventListener('click', function (e) {
        var b = e.target.closest('[data-remove]');
        if (b) { cart.splice(+b.dataset.remove, 1); renderCart(); }
    });
    discount.addEventListener('input', totals);
    tendered.addEventListener('input', totals);
    document.getElementById('posClear').addEventListener('click', function () { cart = []; renderCart(); search.focus(); });
    document.getElementById('posForm').addEventListener('submit', function () { submit.disabled = true; submit.innerHTML = 'Saving...'; });

    Object.keys(preset).forEach(function (id) { var m = byId[id]; if (m && !why(m)) cart.push({ id: +id, qty: Math.max(1, Math.min(m.sellable, +preset[id])) }); });
    renderCart();
})();
</script>
<?php
hms_reference_toggle_script();
hms_layout_footer();
