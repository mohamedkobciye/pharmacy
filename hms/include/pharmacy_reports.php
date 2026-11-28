<?php
/**
 * Pharmacy edition reports: stock on hand and its value, expiry, sales by
 * medicine (with gross profit), deliveries, and every stock movement.
 *
 * Each report is one function; the pages in pharmacy/ are thin wrappers so
 * the pharmacist and the owner's admin accounts read exactly the same
 * figures. Money reports (sales, profit, deliveries) follow the same rule as
 * the Billing & Finance reports - a Manager account cannot open them.
 */
require_once __DIR__ . '/report_helpers.php';

if (!function_exists('hms_pr_range')) {

    function hms_pr_range($defaultFrom, $defaultTo)
    {
        $from = hms_get('from', $defaultFrom);
        $to = hms_get('to', $defaultTo);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) { $from = $defaultFrom; }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) { $to = $defaultTo; }
        if ($to < $from) { list($from, $to) = array($to, $from); }
        return array($from, $to);
    }

    /** Date range bar with quick presets; $extra is raw HTML for more controls. */
    function hms_pr_filter($page, $from, $to, $extra = '', $presets = true)
    {
        echo '<form method="get" class="row g-2 align-items-end mb-3 no-print">';
        if ($from !== null) {
            echo '<div class="col-sm-6 col-lg-3"><label class="form-label">From</label><input type="date" name="from" class="form-control" value="' . hms_e($from) . '"></div>';
            echo '<div class="col-sm-6 col-lg-3"><label class="form-label">To</label><input type="date" name="to" class="form-control" value="' . hms_e($to) . '"></div>';
        }
        echo $extra;
        echo '<div class="col-lg-2 d-grid"><button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Show</button></div>';
        echo '</form>';
        if ($from !== null && $presets) {
            echo '<div class="d-flex flex-wrap gap-2 mb-3 no-print">';
            $sets = array(
                'Today' => array(date('Y-m-d'), date('Y-m-d')),
                'This week' => array(date('Y-m-d', strtotime('monday this week')), date('Y-m-d')),
                'This month' => array(date('Y-m-01'), date('Y-m-d')),
                'Last month' => array(date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('last day of last month'))),
                'This year' => array(date('Y-01-01'), date('Y-m-d')),
            );
            foreach ($sets as $label => $range) {
                $active = ($from === $range[0] && $to === $range[1]);
                echo '<a class="btn btn-sm ' . ($active ? 'btn-primary' : 'btn-outline-secondary') . '" href="' . hms_e($page . '?from=' . $range[0] . '&to=' . $range[1]) . '">' . hms_e($label) . '</a>';
            }
            echo '</div>';
        }
    }

    function hms_pr_cards($cards)
    {
        echo '<div class="row g-3 mb-3">';
        foreach ($cards as $card) {
            echo '<div class="col-6 col-lg-3"><div class="hms-card hms-stat"><span class="icon"><i class="bi ' . hms_e($card[2]) . '"></i></span>'
                . '<div class="value">' . hms_e($card[0]) . '</div><div class="label">' . hms_e($card[1]) . '</div></div></div>';
        }
        echo '</div>';
    }

    function hms_pr_query_string($extra = array())
    {
        $params = array_merge($_GET, $extra);
        return '?' . http_build_query($params);
    }

    /* ---------------- Stock on hand & value ---------------- */
    function hms_pr_stock($con, $navRole)
    {
        $show = hms_get('show', 'all');
        if (!in_array($show, array('all', 'instock', 'low', 'out', 'expired'), true)) { $show = 'all'; }
        $medicines = hms_fetch_all($con, 'SELECT m.*, c.name AS category FROM medicines m LEFT JOIN medicine_categories c ON c.id = m.category_id WHERE m.status = "Active" ORDER BY m.name');
        $batches = hms_shop_all_batches($con);
        $rows = array();
        $sum = array('items' => 0, 'units' => 0, 'cost' => 0.0, 'sale' => 0.0, 'expired' => 0);
        foreach ($medicines as $m) {
            $s = hms_shop_stock_summary($con, $m, isset($batches[(int) $m['id']]) ? $batches[(int) $m['id']] : array());
            $low = $s['stock'] > 0 && $s['stock'] <= (int) $m['reorder_level'];
            if ($show === 'instock' && $s['stock'] <= 0) continue;
            if ($show === 'low' && !$low) continue;
            if ($show === 'out' && $s['stock'] > 0) continue;
            if ($show === 'expired' && $s['expired'] <= 0) continue;
            $cost = $s['stock'] * (float) $m['purchase_price'];
            $sale = $s['sellable'] * (float) $m['sale_price'];
            $rows[] = array(
                'name' => hms_medicine_label($m['name'], (string) $m['strength'], (string) $m['form']),
                'category' => (string) $m['category'] !== '' ? $m['category'] : '—',
                'stock' => $s['stock'],
                'sellable' => $s['sellable'],
                'expired' => $s['expired'] > 0 ? $s['expired'] : '',
                'reorder' => (int) $m['reorder_level'],
                'status' => $s['stock'] <= 0 ? 'Out of stock' : ($low ? 'Reorder' : 'OK'),
                'cost_price' => hms_money($m['purchase_price']),
                'sale_price' => hms_money($m['sale_price']),
                'cost_value' => hms_money($cost),
                'sale_value' => hms_money($sale),
            );
            $sum['items']++;
            $sum['units'] += $s['stock'];
            $sum['cost'] += $cost;
            $sum['sale'] += $sale;
            $sum['expired'] += $s['expired'];
        }
        $columns = array('name' => 'Medicine', 'category' => 'Category', 'stock' => 'In stock', 'sellable' => 'Sellable', 'expired' => 'Expired',
            'reorder' => 'Reorder at', 'status' => 'Status', 'cost_price' => 'Cost', 'sale_price' => 'Price', 'cost_value' => 'Stock value (cost)', 'sale_value' => 'Stock value (price)');
        if (hms_get('format') === 'excel') {
            $rows[] = array('name' => 'TOTAL', 'category' => $sum['items'] . ' items', 'stock' => $sum['units'], 'sellable' => '', 'expired' => $sum['expired'],
                'reorder' => '', 'status' => '', 'cost_price' => '', 'sale_price' => '', 'cost_value' => hms_money($sum['cost']), 'sale_value' => hms_money($sum['sale']));
            hms_report_excel('stock-on-hand-' . date('Y-m-d') . '.xls', 'Stock on Hand & Value', $columns, $rows);
        }
        hms_report_page('Stock on Hand & Value', 'What is on the shelf now, what can be sold, and what it is worth at cost and at selling price.', $navRole, 'reports');
        $extra = '<div class="col-lg-4"><label class="form-label">Show</label><select name="show" class="form-select">';
        foreach (array('all' => 'All medicines', 'instock' => 'In stock', 'low' => 'At or below reorder level', 'out' => 'Out of stock', 'expired' => 'Holding expired stock') as $k => $v) {
            $extra .= '<option value="' . $k . '"' . ($show === $k ? ' selected' : '') . '>' . hms_e($v) . '</option>';
        }
        $extra .= '</select></div>';
        hms_pr_filter('report-stock.php', null, null, $extra);
        $canMoney = hms_can_view_billing_reports();
        hms_pr_cards(array(
            array($sum['items'], 'Medicines listed', 'bi-capsule'),
            array($sum['units'], 'Units on the shelf', 'bi-box-seam'),
            array($canMoney ? hms_money($sum['cost']) : '—', 'Stock value at cost', 'bi-cash-stack'),
            array($canMoney ? hms_money($sum['sale']) : '—', 'Stock value at price', 'bi-tags'),
        ));
        if (!$canMoney) {
            foreach ($rows as $i => $row) {
                $rows[$i]['cost_price'] = $rows[$i]['cost_value'] = $rows[$i]['sale_value'] = '—';
            }
        }
        hms_report_table($columns, $rows, 'No medicines match.');
        hms_report_end(hms_pr_query_string(array('format' => 'excel')));
    }

    /* ---------------- Expiry ---------------- */
    function hms_pr_expiry($con, $navRole)
    {
        $within = (int) hms_get('within', 90);
        if (!in_array($within, array(0, 30, 60, 90, 180, 365), true)) { $within = 90; }
        $limit = date('Y-m-d', strtotime('+' . $within . ' days'));
        $today = date('Y-m-d');
        $rows = hms_fetch_all(
            $con,
            'SELECT m.name, m.strength, m.form, m.purchase_price, b.batch_no, b.expiry_date, b.qty
               FROM (SELECT medicine_id, batch_no, expiry_date, SUM(quantity) AS qty FROM medicine_stock
                      WHERE expiry_date IS NOT NULL GROUP BY medicine_id, batch_no, expiry_date HAVING qty > 0) b
               JOIN medicines m ON m.id = b.medicine_id
              WHERE b.expiry_date <= ?
              ORDER BY b.expiry_date, m.name',
            's',
            array($within === 0 ? $today : $limit)
        );
        $out = array();
        $sum = array('expired' => 0, 'soon' => 0, 'units' => 0, 'value' => 0.0);
        foreach ($rows as $r) {
            if ($within === 0 && $r['expiry_date'] >= $today) continue;
            $days = (int) floor((strtotime((string) $r['expiry_date']) - strtotime($today)) / 86400);
            $value = (int) $r['qty'] * (float) $r['purchase_price'];
            $out[] = array(
                'name' => hms_medicine_label($r['name'], (string) $r['strength'], (string) $r['form']),
                'batch' => (string) $r['batch_no'] !== '' ? $r['batch_no'] : '—',
                'expiry' => date('d M Y', strtotime((string) $r['expiry_date'])),
                'days' => $days < 0 ? 'Expired ' . abs($days) . ' day(s) ago' : ($days === 0 ? 'Expires today' : $days . ' day(s) left'),
                'qty' => (int) $r['qty'],
                'value' => hms_money($value),
            );
            if ($days < 0) { $sum['expired']++; } else { $sum['soon']++; }
            $sum['units'] += (int) $r['qty'];
            $sum['value'] += $value;
        }
        $columns = array('name' => 'Medicine', 'batch' => 'Batch', 'expiry' => 'Expiry date', 'days' => 'Status', 'qty' => 'Quantity', 'value' => 'Value at cost');
        if (hms_get('format') === 'excel') {
            hms_report_excel('expiry-report-' . date('Y-m-d') . '.xls', 'Expiry Report - ' . ($within === 0 ? 'expired stock' : 'expiring within ' . $within . ' days'), $columns, $out);
        }
        hms_report_page('Expiry Report', 'Batches that have expired or will expire soon - sell them first, return them, or remove them from the shelf.', $navRole, 'reports');
        $extra = '<div class="col-lg-4"><label class="form-label">Show batches</label><select name="within" class="form-select">';
        foreach (array(0 => 'Already expired', 30 => 'Expiring within 30 days', 60 => 'Expiring within 60 days', 90 => 'Expiring within 90 days', 180 => 'Expiring within 6 months', 365 => 'Expiring within 1 year') as $k => $v) {
            $extra .= '<option value="' . $k . '"' . ($within === $k ? ' selected' : '') . '>' . hms_e($v) . '</option>';
        }
        $extra .= '</select></div>';
        hms_pr_filter('report-expiry.php', null, null, $extra);
        hms_pr_cards(array(
            array($sum['expired'], 'Expired batches', 'bi-x-octagon'),
            array($sum['soon'], 'Expiring soon', 'bi-hourglass-split'),
            array($sum['units'], 'Units affected', 'bi-box-seam'),
            array(hms_can_view_billing_reports() ? hms_money($sum['value']) : '—', 'Value at cost', 'bi-cash-stack'),
        ));
        echo '<p class="small text-muted no-print">To remove an expired batch, use <a href="stock-adjust.php">Stock Adjustments</a> &rarr; Remove from stock &rarr; pick the expired batch. Stock with no expiry date recorded is not listed here.</p>';
        hms_report_table($columns, $out, 'Nothing expired or expiring in this window.');
        hms_report_end(hms_pr_query_string(array('format' => 'excel')));
    }

    /* ---------------- Sales by medicine (with gross profit) ---------------- */
    function hms_pr_sales_items($con, $navRole)
    {
        list($from, $to) = hms_pr_range(date('Y-m-01'), date('Y-m-d'));
        $sales = hms_fetch_all(
            $con,
            'SELECT ii.medicine_id, MAX(ii.description) AS label, SUM(ii.quantity) AS units, SUM(ii.total_price) AS amount,
                    COUNT(DISTINCT i.id) AS sales
               FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id
              WHERE i.sale_channel = "Counter" AND i.status IN ("Paid","Waived") AND ii.item_type = "Medicine"
                AND DATE(i.invoice_date) BETWEEN ? AND ?
              GROUP BY ii.medicine_id
              ORDER BY amount DESC',
            'ss',
            array($from, $to)
        );
        /* Cost of what was sold, from the ledger rows the sale wrote. */
        $cost = array();
        foreach (hms_fetch_all(
            $con,
            'SELECT s.medicine_id, SUM(-s.quantity * COALESCE(s.unit_cost, 0)) AS cost
               FROM medicine_stock s JOIN invoices i ON i.id = s.reference_id
              WHERE s.reference_type = "Sale" AND i.status IN ("Paid","Waived") AND DATE(i.invoice_date) BETWEEN ? AND ?
              GROUP BY s.medicine_id',
            'ss',
            array($from, $to)
        ) as $row) {
            $cost[(int) $row['medicine_id']] = (float) $row['cost'];
        }
        $discounts = (float) hms_scalar($con, 'SELECT COALESCE(SUM(discount), 0) FROM invoices WHERE sale_channel = "Counter" AND status IN ("Paid","Waived") AND DATE(invoice_date) BETWEEN ? AND ?', 'ss', array($from, $to));

        $rows = array();
        $sum = array('units' => 0, 'amount' => 0.0, 'cost' => 0.0);
        foreach ($sales as $r) {
            $c = isset($cost[(int) $r['medicine_id']]) ? $cost[(int) $r['medicine_id']] : 0.0;
            $profit = (float) $r['amount'] - $c;
            $rows[] = array(
                'name' => $r['label'],
                'sales' => (int) $r['sales'],
                'units' => (int) $r['units'],
                'amount' => hms_money($r['amount']),
                'cost' => hms_money($c),
                'profit' => hms_money($profit),
                'margin' => (float) $r['amount'] > 0 ? round($profit / (float) $r['amount'] * 100) . '%' : '—',
            );
            $sum['units'] += (int) $r['units'];
            $sum['amount'] += (float) $r['amount'];
            $sum['cost'] += $c;
        }
        $columns = array('name' => 'Medicine', 'sales' => 'Sales', 'units' => 'Units sold', 'amount' => 'Sales amount', 'cost' => 'Cost of goods', 'profit' => 'Gross profit', 'margin' => 'Margin');
        if (hms_get('format') === 'excel') {
            $rows[] = array('name' => 'TOTAL', 'sales' => '', 'units' => $sum['units'], 'amount' => hms_money($sum['amount']), 'cost' => hms_money($sum['cost']),
                'profit' => hms_money($sum['amount'] - $sum['cost']), 'margin' => '');
            $rows[] = array('name' => 'Less discounts given', 'sales' => '', 'units' => '', 'amount' => hms_money(-$discounts), 'cost' => '', 'profit' => hms_money($sum['amount'] - $sum['cost'] - $discounts), 'margin' => '');
            hms_report_excel('sales-by-medicine-' . $from . '-to-' . $to . '.xls', 'Sales by Medicine ' . $from . ' to ' . $to, $columns, $rows);
        }
        hms_report_page('Sales by Medicine', 'What sold, how much it brought in, what it cost and the gross profit on it.', $navRole, 'reports');
        hms_pr_filter('report-sales-items.php', $from, $to);
        hms_pr_cards(array(
            array($sum['units'], 'Units sold', 'bi-capsule'),
            array(hms_money($sum['amount']), 'Sales before discount', 'bi-receipt'),
            array(hms_money($sum['cost']), 'Cost of goods sold', 'bi-box-seam'),
            array(hms_money($sum['amount'] - $sum['cost'] - $discounts), 'Gross profit after discounts', 'bi-graph-up-arrow'),
        ));
        if ($discounts > 0) {
            echo '<p class="small text-muted">Discounts of ' . hms_e(hms_money($discounts)) . ' were given on whole sales in this period; they are taken off the profit figure above, not off individual medicines.</p>';
        }
        hms_report_table($columns, $rows, 'No sales in this period.');
        hms_report_end(hms_pr_query_string(array('format' => 'excel')));
    }

    /* ---------------- Deliveries (purchases) ---------------- */
    function hms_pr_purchases($con, $navRole)
    {
        list($from, $to) = hms_pr_range(date('Y-m-01'), date('Y-m-d'));
        $supplier = hms_int(hms_get('supplier_id'));
        $sql = 'SELECT p.*, s.name AS supplier_name,
                       (SELECT COUNT(*) FROM purchase_items pi WHERE pi.purchase_id = p.id) AS line_count,
                       (SELECT COALESCE(SUM(pi.quantity), 0) FROM purchase_items pi WHERE pi.purchase_id = p.id) AS units
                  FROM purchases p LEFT JOIN suppliers s ON s.id = p.supplier_id
                 WHERE p.purchase_date BETWEEN ? AND ?';
        $types = 'ss';
        $params = array($from, $to);
        if ($supplier > 0) {
            $sql .= ' AND p.supplier_id = ?';
            $types .= 'i';
            $params[] = $supplier;
        }
        $list = hms_fetch_all($con, $sql . ' ORDER BY p.purchase_date DESC, p.id DESC', $types, $params);
        $rows = array();
        $sum = array('count' => 0, 'units' => 0, 'cost' => 0.0);
        $bySupplier = array();
        foreach ($list as $r) {
            $name = $r['supplier_name'] !== null ? $r['supplier_name'] : 'No supplier / opening stock';
            $rows[] = array(
                'grn' => 'GRN-' . str_pad((string) $r['id'], 5, '0', STR_PAD_LEFT),
                'date' => date('d M Y', strtotime((string) $r['purchase_date'])),
                'supplier' => $name,
                'invoice' => (string) $r['invoice_no'] !== '' ? $r['invoice_no'] : '—',
                'lines' => (int) $r['line_count'],
                'units' => (int) $r['units'],
                'cost' => hms_money($r['total_amount']),
                'by' => (string) $r['created_by_name'] !== '' ? $r['created_by_name'] : '—',
            );
            $sum['count']++;
            $sum['units'] += (int) $r['units'];
            $sum['cost'] += (float) $r['total_amount'];
            $bySupplier[$name] = (isset($bySupplier[$name]) ? $bySupplier[$name] : 0) + (float) $r['total_amount'];
        }
        $columns = array('grn' => 'Receipt', 'date' => 'Date', 'supplier' => 'Supplier', 'invoice' => 'Supplier invoice', 'lines' => 'Lines', 'units' => 'Units', 'cost' => 'Cost', 'by' => 'Received by');
        if (hms_get('format') === 'excel') {
            $rows[] = array('grn' => 'TOTAL', 'date' => '', 'supplier' => $sum['count'] . ' deliveries', 'invoice' => '', 'lines' => '', 'units' => $sum['units'], 'cost' => hms_money($sum['cost']), 'by' => '');
            hms_report_excel('deliveries-' . $from . '-to-' . $to . '.xls', 'Stock Deliveries ' . $from . ' to ' . $to, $columns, $rows);
        }
        hms_report_page('Stock Deliveries', 'Every delivery received from suppliers, and how much was spent with each.', $navRole, 'reports');
        $extra = '<div class="col-lg-4"><label class="form-label">Supplier</label><select name="supplier_id" class="form-select"><option value="0">All suppliers</option>';
        foreach (hms_fetch_all($con, 'SELECT id, name FROM suppliers ORDER BY name') as $s) {
            $extra .= '<option value="' . (int) $s['id'] . '"' . ($supplier === (int) $s['id'] ? ' selected' : '') . '>' . hms_e($s['name']) . '</option>';
        }
        $extra .= '</select></div>';
        hms_pr_filter('report-purchases.php', $from, $to, $extra);
        hms_pr_cards(array(
            array($sum['count'], 'Deliveries', 'bi-truck'),
            array($sum['units'], 'Units received', 'bi-box-seam'),
            array(hms_money($sum['cost']), 'Spent on stock', 'bi-cash-stack'),
            array(count($bySupplier), 'Suppliers used', 'bi-building'),
        ));
        if ($bySupplier) {
            arsort($bySupplier);
            echo '<div class="mb-3"><h3 class="h6">By supplier</h3><div class="d-flex flex-wrap gap-2">';
            foreach ($bySupplier as $name => $amount) {
                echo '<span class="badge text-bg-light border p-2">' . hms_e($name) . ': ' . hms_e(hms_money($amount)) . '</span>';
            }
            echo '</div></div>';
        }
        hms_report_table($columns, $rows, 'No deliveries in this period.');
        hms_report_end(hms_pr_query_string(array('format' => 'excel')));
    }

    /* ---------------- Stock movements ---------------- */
    function hms_pr_movements($con, $navRole)
    {
        list($from, $to) = hms_pr_range(date('Y-m-d', strtotime('-6 days')), date('Y-m-d'));
        $type = hms_get('type');
        $types = array('Purchase' => 'Received', 'Sale' => 'Sold', 'Adjustment' => 'Adjusted', 'Return' => 'Returned by customer');
        if (!isset($types[$type])) { $type = ''; }
        $medicineId = hms_int(hms_get('medicine_id'));
        $sql = 'SELECT s.*, m.name, m.strength, m.form, i.invoice_no
                  FROM medicine_stock s JOIN medicines m ON m.id = s.medicine_id
                  LEFT JOIN invoices i ON s.reference_type = "Sale" AND i.id = s.reference_id
                 WHERE DATE(s.created_at) BETWEEN ? AND ?';
        $t = 'ss';
        $p = array($from, $to);
        if ($type !== '') { $sql .= ' AND s.movement_type = ?'; $t .= 's'; $p[] = $type; }
        if ($medicineId > 0) { $sql .= ' AND s.medicine_id = ?'; $t .= 'i'; $p[] = $medicineId; }
        $list = hms_fetch_all($con, $sql . ' ORDER BY s.id DESC LIMIT 3000', $t, $p);
        $rows = array();
        $in = 0;
        $out = 0;
        foreach ($list as $r) {
            $q = (int) $r['quantity'];
            if ($q > 0) { $in += $q; } else { $out -= $q; }
            $ref = '—';
            if ($r['reference_type'] === 'Sale' && $r['invoice_no'] !== null) { $ref = $r['invoice_no']; }
            elseif ($r['reference_type'] === 'Purchase') { $ref = 'GRN-' . str_pad((string) $r['reference_id'], 5, '0', STR_PAD_LEFT); }
            elseif ($r['reference_type'] === 'Prescription') { $ref = 'RX-' . (int) $r['reference_id']; }
            $rows[] = array(
                'date' => date('d M Y H:i', strtotime((string) $r['created_at'])),
                'name' => hms_medicine_label($r['name'], (string) $r['strength'], (string) $r['form']),
                'type' => isset($types[$r['movement_type']]) ? $types[$r['movement_type']] : $r['movement_type'],
                'qty' => ($q > 0 ? '+' : '') . $q,
                'batch' => trim((string) $r['batch_no'] . ($r['expiry_date'] ? ' exp ' . date('M Y', strtotime((string) $r['expiry_date'])) : '')) ?: '—',
                'ref' => $ref,
                'reason' => trim((string) $r['reason'] . ((string) $r['notes'] !== '' ? ' - ' . $r['notes'] : '')) ?: '—',
                'by' => (string) $r['created_by_name'] !== '' ? $r['created_by_name'] : '—',
            );
        }
        $columns = array('date' => 'Date', 'name' => 'Medicine', 'type' => 'Movement', 'qty' => 'Qty', 'batch' => 'Batch', 'ref' => 'Reference', 'reason' => 'Reason', 'by' => 'By');
        if (hms_get('format') === 'excel') {
            hms_report_excel('stock-movements-' . $from . '-to-' . $to . '.xls', 'Stock Movements ' . $from . ' to ' . $to, $columns, $rows);
        }
        hms_report_page('Stock Movements', 'Every unit in and out of stock - sales, deliveries, adjustments and returns - with who did it.', $navRole, 'reports');
        $extra = '<div class="col-lg-2"><label class="form-label">Movement</label><select name="type" class="form-select"><option value="">All</option>';
        foreach ($types as $k => $v) {
            $extra .= '<option value="' . $k . '"' . ($type === $k ? ' selected' : '') . '>' . hms_e($v) . '</option>';
        }
        $extra .= '</select></div><div class="col-lg-2"><label class="form-label">Medicine</label><select name="medicine_id" class="form-select"><option value="0">All</option>';
        foreach (hms_fetch_all($con, 'SELECT id, name, strength FROM medicines WHERE status = "Active" ORDER BY name') as $m) {
            $extra .= '<option value="' . (int) $m['id'] . '"' . ($medicineId === (int) $m['id'] ? ' selected' : '') . '>' . hms_e(trim($m['name'] . ' ' . $m['strength'])) . '</option>';
        }
        $extra .= '</select></div>';
        hms_pr_filter('report-movements.php', $from, $to, $extra, false);
        hms_pr_cards(array(
            array(count($rows), 'Movements', 'bi-arrow-left-right'),
            array('+' . $in, 'Units in', 'bi-box-arrow-in-down'),
            array('-' . $out, 'Units out', 'bi-box-arrow-up'),
            array($in - $out, 'Net change', 'bi-calculator'),
        ));
        hms_report_table($columns, $rows, 'No stock movements in this period.');
        hms_report_end(hms_pr_query_string(array('format' => 'excel')));
    }

    /* ---------------- Hub ---------------- */
    function hms_pr_hub($navRole)
    {
        hms_layout_header('Reports', $navRole, 'reports');
        $money = hms_can_view_billing_reports();
        $cards = array(
            array('report-stock.php', 'bi-box-seam', 'Stock on Hand & Value', 'What is on the shelf, what can be sold and what it is worth', true),
            array('report-expiry.php', 'bi-calendar-x', 'Expiry Report', 'Expired batches and batches expiring soon', true),
            array('report-movements.php', 'bi-arrow-left-right', 'Stock Movements', 'Every unit in and out, with who did it', true),
            array('report-sales-items.php', 'bi-graph-up-arrow', 'Sales by Medicine', 'Best sellers, cost of goods and gross profit', $money),
            array('report-purchases.php', 'bi-truck', 'Stock Deliveries', 'What was bought from each supplier', $money),
            array('report-daily-collection.php', 'bi-calendar-check', 'Daily Collection', 'Money taken each day, by payment method', $money),
            array('report-payments.php', 'bi-cash-coin', 'Payments Received', 'Every payment with its receipt number', $money),
            array('report-invoices.php', 'bi-receipt', 'Invoice Register', 'Every sale invoice with discounts', $money),
            array('report-billing.php', 'bi-journal-text', 'All Billing & Finance Reports', 'The full set of money reports', $money),
            array('../admin/report-revenue.php', 'bi-cash-stack', 'Revenue', 'Total money collected, any date range', $money && in_array($navRole, hms_admin_equivalent_roles(), true)),
        );
        ?>
        <style>
        .report-hub-card{transition:.18s ease;border:1px solid #d3ebe4}
        .report-hub-card:hover{transform:translateY(-3px);box-shadow:0 18px 40px rgba(5,59,58,.12);border-color:#0f8a7e}
        .hms-stat-icon{width:48px;height:48px;border-radius:13px;background:#dff5ee;color:#0f8a7e;display:flex;align-items:center;justify-content:center;font-size:21px}
        </style>
        <div class="hms-page-title"><div><h1>Reports</h1><p class="text-muted mb-0">Stock, expiry, sales and money reports. Every report prints and exports to Excel.</p></div></div>
        <div class="row g-4">
        <?php foreach ($cards as $c) { if (!$c[4]) continue; ?>
            <div class="col-md-6 col-xl-4"><a href="<?php echo hms_e($c[0]); ?>" class="text-decoration-none"><div class="hms-card h-100 p-4 report-hub-card">
                <div class="d-flex align-items-center gap-3"><div class="hms-stat-icon"><i class="bi <?php echo hms_e($c[1]); ?>"></i></div>
                <div><h2 class="h5 mb-1"><?php echo hms_e($c[2]); ?></h2><p class="text-muted mb-0 small"><?php echo hms_e($c[3]); ?></p></div></div>
                <div class="mt-3 small fw-semibold text-primary">Open report <i class="bi bi-arrow-right ms-1"></i></div>
            </div></a></div>
        <?php } ?>
        </div>
        <?php
        hms_layout_footer();
    }
}
