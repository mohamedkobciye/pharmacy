<?php
/**
 * Pharmacy: the price list.
 *
 * The pharmacy owns what a medicine costs. Prices are edited as a grid and
 * saved in one go, because the hospital's price list arrived with 122 blank
 * prices and typing them one dialog at a time would be miserable.
 *
 * A product at 0.00 cannot be billed - the supplied list was blank, so unpriced
 * means "nobody has decided this yet", not "free".
 */
session_start();
include 'include/config.php';
$navRole = hms_shop_require();

$pharmacistId = (int) $_SESSION['id'];

$showOnly = hms_get('show', 'all');
if (!in_array($showOnly, array('all', 'unpriced', 'lowstock', 'inactive'), true)) {
    $showOnly = 'all';
}
$search = trim((string) hms_get('q'));
$self = 'price-list.php?show=' . urlencode($showOnly) . ($search !== '' ? '&q=' . urlencode($search) : '');

/** Parse a money field. null when it is not a usable number. */
function px_money($raw)
{
    $raw = trim(str_replace(',', '', (string) $raw));
    if ($raw === '' || !is_numeric($raw)) {
        return null;
    }
    $value = round((float) $raw, 2);
    return $value < 0 ? null : $value;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    hms_verify_csrf();
    $action = (string) hms_post('action');

    if ($action === 'save') {
        /*
         * These arrive as arrays (sale_price[12]). hms_post() casts whatever it
         * finds to a string, so an array would come back as the literal "Array";
         * they have to be read from $_POST directly.
         */
        $prices = (isset($_POST['sale_price']) && is_array($_POST['sale_price'])) ? $_POST['sale_price'] : array();
        $costs = (isset($_POST['purchase_price']) && is_array($_POST['purchase_price'])) ? $_POST['purchase_price'] : array();
        $stocks = (isset($_POST['stock_quantity']) && is_array($_POST['stock_quantity'])) ? $_POST['stock_quantity'] : array();

        $changed = 0;
        $rejected = 0;

        foreach ($prices as $id => $raw) {
            $id = (int) $id;
            if ($id <= 0) {
                continue;
            }
            $value = px_money($raw);
            if ($value === null) {
                if (trim((string) $raw) !== '') {
                    $rejected++;
                }
                continue;
            }
            $current = hms_scalar($con, 'SELECT sale_price FROM medicines WHERE id = ?', 'i', array($id));
            if ($current === null || abs((float) $current - $value) < 0.005) {
                continue;
            }
            hms_execute($con, 'UPDATE medicines SET sale_price = ? WHERE id = ?', 'di', array($value, $id));
            $changed++;
        }

        foreach ($costs as $id => $raw) {
            $id = (int) $id;
            $value = px_money($raw);
            if ($id <= 0 || $value === null) {
                continue;
            }
            hms_execute($con, 'UPDATE medicines SET purchase_price = ? WHERE id = ?', 'di', array($value, $id));
        }

        foreach ($stocks as $id => $raw) {
            $id = (int) $id;
            $raw = trim((string) $raw);
            if ($id <= 0 || $raw === '' || !ctype_digit($raw)) {
                continue;
            }
            hms_execute($con, 'UPDATE medicines SET stock_quantity = ? WHERE id = ?', 'ii', array((int) $raw, $id));
        }

        hms_log_audit($con, 'pharmacist', $pharmacistId, 'pharmacy_price_list_updated', 'medicines', null, $changed . ' medicine prices updated.');

        if ($rejected > 0) {
            hms_flash('warning', $changed . ' price' . ($changed === 1 ? '' : 's') . ' saved. ' . $rejected . ' ignored because they were not valid numbers.');
        } elseif ($changed > 0) {
            hms_flash('success', $changed . ' price' . ($changed === 1 ? '' : 's') . ' saved.');
        } else {
            hms_flash('info', 'No prices changed.');
        }
        hms_redirect($self);
    }

    if ($action === 'edit') {
        $id = hms_int(hms_post('medicine_id'));
        $medicine = hms_fetch_one($con, 'SELECT * FROM medicines WHERE id = ? LIMIT 1', 'i', array($id));
        if (!$medicine) {
            hms_flash('danger', 'That product no longer exists.');
            hms_redirect($self);
        }
        $name = trim((string) hms_post('name'));
        if ($name === '') {
            hms_flash('danger', 'The product name cannot be empty.');
            hms_redirect($self);
        }
        $price = px_money(hms_post('sale_price'));
        $cost = px_money(hms_post('purchase_price'));
        $stockRaw = trim((string) hms_post('stock_quantity'));
        $reorderRaw = trim((string) hms_post('reorder_level'));

        hms_execute(
            $con,
            'UPDATE medicines
                SET name = ?, generic_name = ?, strength = ?, form = ?, unit = ?, category_id = ?,
                    sale_price = ?, purchase_price = ?, stock_quantity = ?, reorder_level = ?, status = ?
              WHERE id = ?',
            'sssssiddiisi',
            array(
                $name,
                trim((string) hms_post('generic_name')),
                trim((string) hms_post('strength')),
                trim((string) hms_post('form')),
                trim((string) hms_post('unit')),
                hms_int(hms_post('category_id')),
                $price === null ? (float) $medicine['sale_price'] : $price,
                $cost === null ? (float) $medicine['purchase_price'] : $cost,
                ctype_digit($stockRaw) ? (int) $stockRaw : (int) $medicine['stock_quantity'],
                ctype_digit($reorderRaw) ? (int) $reorderRaw : (int) $medicine['reorder_level'],
                hms_post('status') === 'Inactive' ? 'Inactive' : 'Active',
                $id
            )
        );
        hms_log_audit($con, 'pharmacist', $pharmacistId, 'pharmacy_product_updated', 'medicines', $id, $name . ' updated.');
        hms_flash('success', '"' . $name . '" updated.');
        hms_redirect($self);
    }

    if ($action === 'add') {
        $name = trim((string) hms_post('name'));
        if ($name === '') {
            hms_flash('danger', 'Give the product a name.');
            hms_redirect($self);
        }
        $code = trim((string) hms_post('code'));
        if ($code !== '' && hms_fetch_one($con, 'SELECT id FROM medicines WHERE code = ? LIMIT 1', 's', array($code))) {
            hms_flash('danger', 'Code "' . $code . '" is already used by another product.');
            hms_redirect($self);
        }
        $price = px_money(hms_post('sale_price'));
        $cost = px_money(hms_post('purchase_price'));
        $stockRaw = trim((string) hms_post('stock_quantity'));

        hms_execute(
            $con,
            'INSERT INTO medicines(code, category_id, name, generic_name, strength, form, unit,
                                   purchase_price, sale_price, stock_quantity, reorder_level, status)
             VALUES(NULLIF(?, ""), ?, ?, ?, ?, ?, ?, ?, ?, ?, 10, "Active")',
            'sisssssddi',
            array(
                $code,
                hms_int(hms_post('category_id')),
                $name,
                trim((string) hms_post('generic_name')),
                trim((string) hms_post('strength')),
                trim((string) hms_post('form')),
                trim((string) hms_post('unit')),
                $cost === null ? 0.00 : $cost,
                $price === null ? 0.00 : $price,
                ctype_digit($stockRaw) ? (int) $stockRaw : 0
            )
        );
        hms_log_audit($con, 'pharmacist', $pharmacistId, 'pharmacy_product_added', 'medicines', (int) mysqli_insert_id($con), $name . ' added to the price list.');
        hms_flash('success', '"' . $name . '" added to the price list.');
        hms_redirect($self);
    }
}

/* ---------------------------------------------------------------- reads */
$where = $showOnly === 'inactive' ? ' m.status = "Inactive"' : ' m.status = "Active"';
if ($showOnly === 'unpriced') {
    $where = ' m.status = "Active" AND m.sale_price <= 0';
} elseif ($showOnly === 'lowstock') {
    $where = ' m.status = "Active" AND m.stock_quantity <= m.reorder_level';
}

$types = '';
$params = array();
if ($search !== '') {
    $where .= ' AND (m.name LIKE ? OR m.generic_name LIKE ? OR m.code LIKE ?)';
    $like = '%' . $search . '%';
    $types = 'sss';
    $params = array($like, $like, $like);
}

$medicines = hms_fetch_all(
    $con,
    'SELECT m.*, c.name AS category_name
     FROM medicines m
     LEFT JOIN medicine_categories c ON c.id = m.category_id
     WHERE' . $where . '
     ORDER BY c.name, m.sort_order, m.name',
    $types,
    $params
);

$categories = hms_fetch_all($con, 'SELECT id, name FROM medicine_categories ORDER BY name');

$grouped = array();
foreach ($medicines as $medicine) {
    $key = ($medicine['category_name'] !== null && $medicine['category_name'] !== '') ? $medicine['category_name'] : 'Uncategorised';
    $grouped[$key][] = $medicine;
}

$stats = array(
    'total' => (int) hms_scalar($con, 'SELECT COUNT(*) FROM medicines WHERE status = "Active"'),
    'unpriced' => hms_pharmacy_unpriced_count($con),
    'lowstock' => (int) hms_scalar($con, 'SELECT COUNT(*) FROM medicines WHERE status = "Active" AND stock_quantity <= reorder_level'),
    'value' => (float) hms_scalar($con, 'SELECT COALESCE(SUM(sale_price * stock_quantity), 0) FROM medicines WHERE status = "Active"')
);

hms_layout_header('Pharmacy Price List', $navRole, 'price-list');
?>
<style>
    .px-num { width: 100px; text-align: right; font-variant-numeric: tabular-nums; }
    .px-num.is-zero { border-color: #dc3545; background: #fff5f5; }
    .px-meta { font-size: 12px; color: #7b8794; }
    .px-sticky { position: sticky; bottom: 0; background: #fff; border-top: 1px solid #dee2e6; padding: 12px 0; z-index: 5; }
</style>

<div class="hms-page-title">
    <div>
        <h1>Pharmacy Price List</h1>
        <p class="text-muted mb-0">What the pharmacy stocks, what it costs, and what is left on the shelf.</p>
    </div>
    <div class="d-flex gap-2">
        <?php if (hms_is_pharmacy()) { ?>
        <a class="btn btn-outline-secondary" href="pos.php"><i class="bi bi-cart-plus me-1"></i>New Sale</a>
        <?php } else { ?>
        <a class="btn btn-outline-secondary" href="billing.php"><i class="bi bi-receipt me-1"></i>Billing</a>
        <?php } ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProduct"><i class="bi bi-plus-lg me-1"></i>New Product</button>
    </div>
</div>

<?php if ($stats['unpriced'] > 0) { ?>
    <div class="alert alert-warning d-flex align-items-start gap-2">
        <i class="bi bi-exclamation-triangle-fill mt-1"></i>
        <div>
            <strong><?php echo (int) $stats['unpriced']; ?> products have no price</strong> and cannot be billed to a patient.
            The price list you supplied had the Price column blank throughout, so every product starts at zero on purpose.
            Type the prices into the grid and press <em>Save Price List</em>.
        </div>
    </div>
<?php } ?>

<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-capsule"></i></span><div class="value"><?php echo (int) $stats['total']; ?></div><div class="label">Active Products</div></div></div>
    <div class="col-md-3"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-tag"></i></span><div class="value"><?php echo (int) $stats['unpriced']; ?></div><div class="label">Unpriced</div></div></div>
    <div class="col-md-3"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-box-seam"></i></span><div class="value"><?php echo (int) $stats['lowstock']; ?></div><div class="label">At or Below Reorder</div></div></div>
    <div class="col-md-3"><div class="hms-card hms-stat"><span class="icon"><i class="bi bi-cash-stack"></i></span><div class="value"><?php echo hms_e(hms_money($stats['value'])); ?></div><div class="label">Stock Value</div></div></div>
</div>

<div class="hms-card p-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between gap-2 mb-3">
        <div class="btn-group align-self-start">
            <a class="btn btn-outline-secondary btn-sm<?php echo $showOnly === 'all' ? ' active' : ''; ?>" href="price-list.php">All Active</a>
            <a class="btn btn-outline-secondary btn-sm<?php echo $showOnly === 'unpriced' ? ' active' : ''; ?>" href="price-list.php?show=unpriced">Unpriced</a>
            <a class="btn btn-outline-secondary btn-sm<?php echo $showOnly === 'lowstock' ? ' active' : ''; ?>" href="price-list.php?show=lowstock">Low Stock</a>
            <a class="btn btn-outline-secondary btn-sm<?php echo $showOnly === 'inactive' ? ' active' : ''; ?>" href="price-list.php?show=inactive">Retired</a>
        </div>
        <form method="get" class="d-flex gap-2" style="max-width:420px;">
            <input type="hidden" name="show" value="<?php echo hms_e($showOnly); ?>">
            <input type="search" name="q" class="form-control" placeholder="Search name, generic or code..." value="<?php echo hms_e($search); ?>">
            <button class="btn btn-outline-secondary">Search</button>
        </form>
    </div>

    <form method="post">
        <?php echo hms_csrf_field(); ?>
        <input type="hidden" name="action" value="save">

        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th style="width:70px;">Code</th>
                        <th>Product</th>
                        <th style="width:90px;">Unit</th>
                        <th class="text-end" style="width:115px;">Cost</th>
                        <th class="text-end" style="width:115px;">Selling Price</th>
                        <th class="text-end" style="width:105px;">Stock</th>
                        <th class="text-end" style="width:70px;"></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($grouped as $categoryName => $items) { ?>
                    <tr class="table-primary"><td colspan="7" class="fw-semibold"><?php echo hms_e($categoryName); ?></td></tr>
                    <?php foreach ($items as $m) {
                        $id = (int) $m['id'];
                        $zero = (float) $m['sale_price'] <= 0;
                        $low = (int) $m['stock_quantity'] <= (int) $m['reorder_level'];
                        $json = hms_e(json_encode(array(
                            'id' => $id,
                            'code' => (string) $m['code'],
                            'name' => (string) $m['name'],
                            'generic_name' => (string) $m['generic_name'],
                            'strength' => (string) $m['strength'],
                            'form' => (string) $m['form'],
                            'unit' => (string) $m['unit'],
                            'category_id' => (int) $m['category_id'],
                            'sale_price' => number_format((float) $m['sale_price'], 2, '.', ''),
                            'purchase_price' => number_format((float) $m['purchase_price'], 2, '.', ''),
                            'stock_quantity' => (int) $m['stock_quantity'],
                            'reorder_level' => (int) $m['reorder_level'],
                            'status' => (string) $m['status']
                        )));
                    ?>
                        <tr>
                            <td class="px-meta"><?php echo hms_e($m['code'] ?: '—'); ?></td>
                            <td>
                                <div class="fw-semibold"><?php echo hms_e(hms_medicine_label($m['name'], $m['strength'], $m['form'])); ?></div>
                                <?php if (trim((string) $m['generic_name']) !== '') { ?>
                                    <div class="px-meta"><?php echo hms_e($m['generic_name']); ?></div>
                                <?php } ?>
                            </td>
                            <td class="px-meta"><?php echo hms_e($m['unit'] ?: '—'); ?></td>
                            <td class="text-end">
                                <input type="text" inputmode="decimal" class="form-control form-control-sm px-num"
                                       name="purchase_price[<?php echo $id; ?>]"
                                       value="<?php echo hms_e(number_format((float) $m['purchase_price'], 2, '.', '')); ?>">
                            </td>
                            <td class="text-end">
                                <input type="text" inputmode="decimal"
                                       class="form-control form-control-sm px-num<?php echo $zero ? ' is-zero' : ''; ?>"
                                       name="sale_price[<?php echo $id; ?>]"
                                       value="<?php echo hms_e(number_format((float) $m['sale_price'], 2, '.', '')); ?>">
                            </td>
                            <td class="text-end">
                                <input type="text" inputmode="numeric"
                                       class="form-control form-control-sm px-num<?php echo $low ? ' border-warning' : ''; ?>"
                                       name="stock_quantity[<?php echo $id; ?>]"
                                       value="<?php echo (int) $m['stock_quantity']; ?>">
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-edit-product="<?php echo $json; ?>" title="Edit">
                                    <i class="bi bi-pencil"></i>
                                </button>
                            </td>
                        </tr>
                    <?php } ?>
                <?php } ?>
                <?php if (!$medicines) { ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Nothing in this view.</td></tr>
                <?php } ?>
                </tbody>
            </table>
        </div>

        <?php if ($medicines) { ?>
            <div class="px-sticky d-flex flex-wrap gap-2 align-items-center">
                <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Save Price List</button>
                <span class="text-muted small">
                    Edit any number of prices or stock figures, then save once. A product at 0.00 stays unbillable.
                </span>
            </div>
        <?php } ?>
    </form>
</div>

<!-- Edit product: one shared dialog, filled in from the row button -->
<div class="modal fade" id="editProduct" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="post">
            <div class="modal-header">
                <h5 class="modal-title">Edit: <span data-edit-title></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php echo hms_csrf_field(); ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="medicine_id" value="">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Product Name</label>
                        <input type="text" name="name" class="form-control" required maxlength="160">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Generic Name</label>
                        <input type="text" name="generic_name" class="form-control" maxlength="160">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Strength / Size</label>
                        <input type="text" name="strength" class="form-control" maxlength="80">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Form</label>
                        <input type="text" name="form" class="form-control" maxlength="60" placeholder="Tablet, Injection, Cream...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Selling Unit</label>
                        <input type="text" name="unit" class="form-control" maxlength="40" placeholder="Tablet, Vial, Bottle...">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            <?php foreach ($categories as $category) { ?>
                                <option value="<?php echo (int) $category['id']; ?>"><?php echo hms_e($category['name']); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Active">Active &mdash; can be prescribed and billed</option>
                            <option value="Inactive">Retired &mdash; hidden everywhere</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Cost Price</label>
                        <input type="text" inputmode="decimal" name="purchase_price" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Selling Price</label>
                        <input type="text" inputmode="decimal" name="sale_price" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Stock</label>
                        <input type="text" inputmode="numeric" name="stock_quantity" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Reorder Level</label>
                        <input type="text" inputmode="numeric" name="reorder_level" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- New product -->
<div class="modal fade" id="addProduct" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="post">
            <div class="modal-header">
                <h5 class="modal-title">New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php echo hms_csrf_field(); ?>
                <input type="hidden" name="action" value="add">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Code</label>
                        <input type="text" name="code" class="form-control" maxlength="40" placeholder="Optional">
                    </div>
                    <div class="col-md-9">
                        <label class="form-label">Product Name</label>
                        <input type="text" name="name" class="form-control" required maxlength="160">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Generic Name</label>
                        <input type="text" name="generic_name" class="form-control" maxlength="160">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Strength / Size</label>
                        <input type="text" name="strength" class="form-control" maxlength="80">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Form</label>
                        <input type="text" name="form" class="form-control" maxlength="60">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Selling Unit</label>
                        <input type="text" name="unit" class="form-control" maxlength="40">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select">
                            <?php foreach ($categories as $category) { ?>
                                <option value="<?php echo (int) $category['id']; ?>"><?php echo hms_e($category['name']); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Cost</label>
                        <input type="text" inputmode="decimal" name="purchase_price" class="form-control" placeholder="0.00">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Price</label>
                        <input type="text" inputmode="decimal" name="sale_price" class="form-control" placeholder="0.00">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Stock</label>
                        <input type="text" inputmode="numeric" name="stock_quantity" class="form-control" placeholder="0">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary">Add Product</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var modalEl = document.getElementById('editProduct');
    if (!modalEl || typeof bootstrap === 'undefined') { return; }
    var modal = new bootstrap.Modal(modalEl);
    var form = modalEl.querySelector('form');

    function set(name, value) {
        var field = form.querySelector('[name="' + name + '"]');
        if (field) { field.value = (value === null || value === undefined) ? '' : value; }
    }

    document.querySelectorAll('[data-edit-product]').forEach(function (button) {
        button.addEventListener('click', function () {
            var m = JSON.parse(button.getAttribute('data-edit-product'));
            modalEl.querySelector('[data-edit-title]').textContent = m.name;
            set('medicine_id', m.id);
            set('name', m.name);
            set('generic_name', m.generic_name);
            set('strength', m.strength);
            set('form', m.form);
            set('unit', m.unit);
            set('category_id', m.category_id);
            set('status', m.status);
            set('sale_price', m.sale_price);
            set('purchase_price', m.purchase_price);
            set('stock_quantity', m.stock_quantity);
            set('reorder_level', m.reorder_level);
            modal.show();
        });
    });
})();
</script>
<?php hms_layout_footer(); ?>
