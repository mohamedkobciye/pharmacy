<?php
/**
 * Pharmacy edition dashboard - the pharmacist's and the owner's landing page.
 *
 * Today at the counter, what needs attention on the shelf (low stock,
 * expired, expiring soon), a seven-day sales trend and the latest sales. The
 * owner (an unrestricted admin) also sees stock value and this month's
 * profit; a Manager account sees no money, like everywhere else.
 */
if (!function_exists('hms_pr_dashboard')) {
    function hms_pr_dashboard($con, $navRole)
    {
        $money = hms_can_view_billing_reports();
        $isOwner = in_array($navRole, hms_admin_equivalent_roles(), true);
        $here = $isOwner ? '../pharmacy/' : '';          /* links into the pharmacy folder */
        $today = date('Y-m-d');
        $soon = date('Y-m-d', strtotime('+30 days'));

        $todaySales = hms_fetch_one(
            $con,
            'SELECT COUNT(*) AS n, COALESCE(SUM(total_amount), 0) AS amount
               FROM invoices WHERE sale_channel = "Counter" AND status IN ("Paid","Waived") AND DATE(invoice_date) = CURDATE()'
        );
        $todayUnits = (int) hms_scalar(
            $con,
            'SELECT COALESCE(SUM(ii.quantity), 0) FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id
              WHERE i.sale_channel = "Counter" AND i.status IN ("Paid","Waived") AND DATE(i.invoice_date) = CURDATE()'
        );
        $monthSales = (float) hms_scalar(
            $con,
            'SELECT COALESCE(SUM(total_amount), 0) FROM invoices
              WHERE sale_channel = "Counter" AND status IN ("Paid","Waived") AND invoice_date >= ?',
            's',
            array(date('Y-m-01'))
        );
        $monthCost = (float) hms_scalar(
            $con,
            'SELECT COALESCE(SUM(-s.quantity * COALESCE(s.unit_cost, 0)), 0)
               FROM medicine_stock s JOIN invoices i ON i.id = s.reference_id
              WHERE s.reference_type = "Sale" AND i.status IN ("Paid","Waived") AND i.invoice_date >= ?',
            's',
            array(date('Y-m-01'))
        );

        $low = hms_fetch_all(
            $con,
            'SELECT id, name, strength, form, stock_quantity, reorder_level FROM medicines
              WHERE status = "Active" AND stock_quantity <= reorder_level
              ORDER BY stock_quantity, name LIMIT 8'
        );
        $lowCount = (int) hms_scalar($con, 'SELECT COUNT(*) FROM medicines WHERE status = "Active" AND stock_quantity <= reorder_level');
        $unpriced = (int) hms_scalar($con, 'SELECT COUNT(*) FROM medicines WHERE status = "Active" AND sale_price <= 0');

        $batches = hms_fetch_all(
            $con,
            'SELECT m.name, m.strength, m.form, b.batch_no, b.expiry_date, b.qty
               FROM (SELECT medicine_id, batch_no, expiry_date, SUM(quantity) AS qty FROM medicine_stock
                      WHERE expiry_date IS NOT NULL GROUP BY medicine_id, batch_no, expiry_date HAVING qty > 0) b
               JOIN medicines m ON m.id = b.medicine_id
              WHERE b.expiry_date <= ?
              ORDER BY b.expiry_date',
            's',
            array($soon)
        );
        $expired = 0;
        $expiring = 0;
        foreach ($batches as $b) {
            if ($b['expiry_date'] < $today) { $expired++; } else { $expiring++; }
        }

        $stockValue = 0.0;
        if ($isOwner && $money) {
            $stockValue = (float) hms_scalar($con, 'SELECT COALESCE(SUM(GREATEST(stock_quantity, 0) * purchase_price), 0) FROM medicines WHERE status = "Active"');
        }

        $recent = hms_fetch_all(
            $con,
            'SELECT i.id, i.invoice_no, i.invoice_date, i.customer_name, i.total_amount, i.sold_by_name,
                    (SELECT COALESCE(SUM(quantity), 0) FROM invoice_items WHERE invoice_id = i.id) AS units
               FROM invoices i WHERE i.sale_channel = "Counter" AND i.status IN ("Paid","Waived")
              ORDER BY i.id DESC LIMIT 8'
        );

        /* Seven-day trend. */
        $days = array();
        for ($d = 6; $d >= 0; $d--) {
            $key = date('Y-m-d', strtotime('-' . $d . ' days'));
            $days[$key] = array('label' => date('D d', strtotime($key)), 'amount' => 0.0, 'count' => 0);
        }
        foreach (hms_fetch_all(
            $con,
            'SELECT DATE(invoice_date) d, COUNT(*) n, COALESCE(SUM(total_amount), 0) a FROM invoices
              WHERE sale_channel = "Counter" AND status IN ("Paid","Waived") AND invoice_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
              GROUP BY d'
        ) as $r) {
            if (isset($days[$r['d']])) { $days[$r['d']]['amount'] = round((float) $r['a'], 2); $days[$r['d']]['count'] = (int) $r['n']; }
        }

        $name = hms_current_user_name($con, $navRole);
        hms_layout_header('Dashboard', $navRole, 'dashboard');
        ?>
        <style>
            .pd-hero { border-radius: 16px; padding: 18px 20px; color: #fff; height: 100%; }
            .pd-hero.teal { background: linear-gradient(135deg, #0f9b8e, #0b6f66); box-shadow: 0 14px 30px rgba(15,138,126,.22); }
            .pd-hero.blue { background: linear-gradient(135deg, #2f6fed, #1d4fc4); box-shadow: 0 14px 30px rgba(47,111,237,.20); }
            .pd-hero.plum { background: linear-gradient(135deg, #6d4aff, #5433d6); box-shadow: 0 14px 30px rgba(109,74,255,.20); }
            .pd-hero.amber { background: linear-gradient(135deg, #f0932b, #d97a12); box-shadow: 0 14px 30px rgba(240,147,43,.20); }
            .pd-hero .v { font-size: 28px; font-weight: 750; line-height: 1; margin-top: 12px; }
            .pd-hero .l { opacity: .9; font-size: 13px; margin-top: 4px; }
            .pd-hero i { font-size: 20px; opacity: .9; }
            .pd-alert { display: block; text-decoration: none; color: inherit; border: 1px solid #d3ebe4; border-radius: 12px; background: #fff; padding: 14px 16px; height: 100%; transition: .16s ease; }
            .pd-alert:hover { transform: translateY(-2px); border-color: #0f8a7e; box-shadow: 0 12px 26px rgba(5,59,58,.10); }
            .pd-alert .n { font-size: 24px; font-weight: 750; line-height: 1; }
            .pd-alert .t { color: #52606d; font-size: 13px; margin-top: 4px; }
            .pd-alert.hot { border-left: 4px solid #e0533d; } .pd-alert.hot .n { color: #c0392b; }
            .pd-alert.warm { border-left: 4px solid #f0932b; } .pd-alert.warm .n { color: #b9770e; }
            .pd-alert.calm { border-left: 4px solid #0f9b8e; } .pd-alert.calm .n { color: #0b7d72; }
            .pd-band h2 { font-size: 12px; letter-spacing: .12em; text-transform: uppercase; color: #52606d; margin: 0 0 10px; }
            .pd-band { margin-bottom: 22px; }
        </style>

        <div class="hms-page-title">
            <div>
                <h1>Welcome, <?php echo hms_e($name); ?></h1>
                <p class="text-muted mb-0"><?php echo hms_e(HMS_BRAND_NAME); ?> &middot; <?php echo hms_e(date('l, d F Y')); ?></p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-primary btn-lg" href="<?php echo $here; ?>pos.php"><i class="bi bi-cart-plus me-1"></i>New Sale</a>
                <a class="btn btn-outline-primary btn-lg" href="<?php echo $here; ?>stock-in.php"><i class="bi bi-box-arrow-in-down me-1"></i>Receive Stock</a>
            </div>
        </div>

        <div class="pd-band">
            <h2>Today</h2>
            <div class="row g-3">
                <div class="col-6 col-xl-3"><div class="pd-hero teal"><i class="bi bi-receipt"></i><div class="v"><?php echo (int) $todaySales['n']; ?></div><div class="l">Sales today</div></div></div>
                <div class="col-6 col-xl-3"><div class="pd-hero blue"><i class="bi bi-capsule"></i><div class="v"><?php echo (int) $todayUnits; ?></div><div class="l">Units sold today</div></div></div>
                <?php if ($money) { ?>
                <div class="col-6 col-xl-3"><div class="pd-hero plum"><i class="bi bi-cash-stack"></i><div class="v"><?php echo hms_e(hms_money($todaySales['amount'])); ?></div><div class="l">Taken today</div></div></div>
                <div class="col-6 col-xl-3"><div class="pd-hero amber"><i class="bi bi-calendar3"></i><div class="v"><?php echo hms_e(hms_money($monthSales)); ?></div><div class="l">Sales this month<?php echo $isOwner ? ' &middot; profit ' . hms_e(hms_money($monthSales - $monthCost)) : ''; ?></div></div></div>
                <?php } ?>
            </div>
        </div>

        <div class="pd-band">
            <h2>Needs attention</h2>
            <div class="row g-3">
                <div class="col-6 col-lg-3"><a class="pd-alert <?php echo $expired ? 'hot' : 'calm'; ?>" href="<?php echo $here; ?>report-expiry.php?within=0"><div class="n"><?php echo (int) $expired; ?></div><div class="t">Expired batches on the shelf</div></a></div>
                <div class="col-6 col-lg-3"><a class="pd-alert <?php echo $expiring ? 'warm' : 'calm'; ?>" href="<?php echo $here; ?>report-expiry.php?within=30"><div class="n"><?php echo (int) $expiring; ?></div><div class="t">Batches expiring within 30 days</div></a></div>
                <div class="col-6 col-lg-3"><a class="pd-alert <?php echo $lowCount ? 'warm' : 'calm'; ?>" href="<?php echo $here; ?>report-stock.php?show=low"><div class="n"><?php echo (int) $lowCount; ?></div><div class="t">At or below reorder level</div></a></div>
                <div class="col-6 col-lg-3"><a class="pd-alert <?php echo $unpriced ? 'warm' : 'calm'; ?>" href="<?php echo $here; ?>price-list.php?show=unpriced"><div class="n"><?php echo (int) $unpriced; ?></div><div class="t">Medicines with no price yet</div></a></div>
                <?php if ($isOwner && $money) { ?>
                <div class="col-12"><div class="small text-muted">Stock on the shelf is worth <strong><?php echo hms_e(hms_money($stockValue)); ?></strong> at cost. <a href="<?php echo $here; ?>report-stock.php">Stock report</a></div></div>
                <?php } ?>
            </div>
        </div>

        <div class="row g-3 pd-band">
            <div class="col-xl-7">
                <div class="hms-card p-4 h-100">
                    <h2 class="h6 mb-1">Last seven days</h2>
                    <div class="text-muted small mb-3"><?php echo $money ? 'Money taken at the counter each day.' : 'Number of sales each day.'; ?></div>
                    <canvas id="pdTrend" height="120"></canvas>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="hms-card p-4 h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 mb-0">Running low</h2>
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo $here; ?>stock-in.php">Receive stock</a>
                    </div>
                    <?php if (!$low) { ?>
                        <div class="text-muted small py-3">Nothing is at or below its reorder level.</div>
                    <?php } else { ?>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Medicine</th><th class="text-end">Left</th><th class="text-end">Reorder at</th></tr></thead>
                        <tbody>
                        <?php foreach ($low as $m) { ?>
                            <tr>
                                <td><?php echo hms_e(hms_medicine_label($m['name'], (string) $m['strength'], (string) $m['form'])); ?></td>
                                <td class="text-end fw-semibold <?php echo (int) $m['stock_quantity'] <= 0 ? 'text-danger' : ''; ?>"><?php echo (int) $m['stock_quantity']; ?></td>
                                <td class="text-end text-muted"><?php echo (int) $m['reorder_level']; ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    <?php if ($lowCount > count($low)) { ?><a class="small" href="<?php echo $here; ?>report-stock.php?show=low">and <?php echo $lowCount - count($low); ?> more</a><?php } ?>
                    <?php } ?>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-xl-7">
                <div class="hms-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 mb-0">Latest sales</h2>
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo $here; ?>sales.php">All sales</a>
                    </div>
                    <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead><tr><th>Time</th><th>Invoice</th><th>Customer</th><th class="text-end">Units</th><th class="text-end">Total</th><th></th></tr></thead>
                        <tbody>
                        <?php if (!$recent) { ?><tr><td colspan="6" class="text-muted text-center py-3">No sales yet.</td></tr><?php } ?>
                        <?php foreach ($recent as $r) { ?>
                            <tr>
                                <td class="text-nowrap"><?php echo hms_e(date('d M H:i', strtotime((string) $r['invoice_date']))); ?></td>
                                <td><?php echo hms_e($r['invoice_no']); ?></td>
                                <td><?php echo hms_e(hms_shop_customer_label($r)); ?></td>
                                <td class="text-end"><?php echo (int) $r['units']; ?></td>
                                <td class="text-end fw-semibold"><?php echo hms_e(hms_money($r['total_amount'])); ?></td>
                                <td class="text-end"><a class="btn btn-sm btn-link p-0" href="<?php echo $here; ?>receipt.php?invoice_id=<?php echo (int) $r['id']; ?>">Receipt</a></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
            <div class="col-xl-5">
                <div class="hms-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h2 class="h6 mb-0">Expiring soon</h2>
                        <a class="btn btn-sm btn-outline-primary" href="<?php echo $here; ?>report-expiry.php">Expiry report</a>
                    </div>
                    <?php if (!$batches) { ?>
                        <div class="text-muted small py-3">No batch expires in the next 30 days.</div>
                    <?php } else { ?>
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Medicine</th><th>Expiry</th><th class="text-end">Qty</th></tr></thead>
                        <tbody>
                        <?php foreach (array_slice($batches, 0, 8) as $b) { $isExpired = $b['expiry_date'] < $today; ?>
                            <tr>
                                <td><?php echo hms_e(hms_medicine_label($b['name'], (string) $b['strength'], (string) $b['form'])); ?><?php echo (string) $b['batch_no'] !== '' ? '<div class="small text-muted">Batch ' . hms_e($b['batch_no']) . '</div>' : ''; ?></td>
                                <td class="<?php echo $isExpired ? 'text-danger fw-semibold' : ''; ?>"><?php echo hms_e(date('d M Y', strtotime((string) $b['expiry_date']))); ?><?php echo $isExpired ? ' (expired)' : ''; ?></td>
                                <td class="text-end"><?php echo (int) $b['qty']; ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                    <?php } ?>
                </div>
            </div>
        </div>
        <?php
        $labels = array();
        $values = array();
        foreach ($days as $d) {
            $labels[] = $d['label'];
            $values[] = $money ? $d['amount'] : $d['count'];
        }
        $script = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var el = document.getElementById("pdTrend");
    if (!el || typeof Chart === "undefined") return;
    new Chart(el, {
        type: "bar",
        data: { labels: ' . json_encode($labels) . ', datasets: [{ label: ' . json_encode($money ? 'Sales' : 'Number of sales') . ', data: ' . json_encode($values) . ', backgroundColor: "#0f8a7e", borderRadius: 6 }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, grid: { color: "#eef2f7" } }, x: { grid: { display: false } } } }
    });
})();
</script>';
        hms_layout_footer($script);
    }
}
