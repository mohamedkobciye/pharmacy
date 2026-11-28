<?php
session_start();
include 'include/config.php';
require_once __DIR__ . '/../include/report_helpers.php';
hms_require_role('admin', 'logout.php');
/* Manager is an administrator without the money reports - see hms_admin_equivalent_roles(). */
hms_require_billing_reports('reports.php');

/*
 * Hospital Revenue Report - every source of money the hospital collects
 * (consultation, investigations, admissions, procedures and pharmacy) is
 * billed through the same invoices / invoice_items / payments tables, each
 * invoice_items row tagged with an item_type. So one query against that
 * shared billing trail, filtered to a custom date range, is enough to
 * calculate the hospital's total revenue and break it down by source -
 * no separate pharmacy accounting needed.
 */

$today = date('Y-m-d');
$fromDate = hms_get('fromdate', date('Y-m-01'));
$toDate = hms_get('todate', $today);

// Guard against an invalid/empty range or the two dates swapped.
if ($fromDate === '' ) { $fromDate = date('Y-m-01'); }
if ($toDate === '') { $toDate = $today; }
if ($fromDate > $toDate) { $tmp = $fromDate; $fromDate = $toDate; $toDate = $tmp; }

$categoryRows = hms_fetch_all(
    $con,
    'SELECT ii.item_type AS category,
            COALESCE(SUM(ii.total_price), 0) AS amount,
            COUNT(DISTINCT ii.invoice_id) AS invoice_count
     FROM invoice_items ii
     JOIN invoices i ON i.id = ii.invoice_id
     WHERE i.status = "Paid" AND DATE(i.invoice_date) BETWEEN ? AND ?
     GROUP BY ii.item_type
     ORDER BY amount DESC',
    'ss',
    array($fromDate, $toDate)
);

$billedTotal = 0.0;
foreach ($categoryRows as $row) {
    $billedTotal += (float) $row['amount'];
}

$summary = hms_fetch_one(
    $con,
    'SELECT COALESCE(SUM(total_amount), 0) AS grand_total,
            COUNT(*) AS invoice_count,
            COUNT(DISTINCT patient_id) AS patient_count
     FROM invoices
     WHERE status = "Paid" AND DATE(invoice_date) BETWEEN ? AND ?',
    'ss',
    array($fromDate, $toDate)
);
$grandTotal = (float) ($summary['grand_total'] ?? 0);
$invoiceCount = (int) ($summary['invoice_count'] ?? 0);
$patientCount = (int) ($summary['patient_count'] ?? 0);

// Discounts/tax mean the per-category sum can differ slightly from the
// invoice grand total - show the gap explicitly instead of hiding it.
$adjustment = round($grandTotal - $billedTotal, 2);

$pendingTotal = (float) hms_scalar(
    $con,
    'SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE status = "Pending" AND DATE(invoice_date) BETWEEN ? AND ?',
    'ss',
    array($fromDate, $toDate)
);

$methodRows = hms_fetch_all(
    $con,
    'SELECT py.payment_method AS method, COALESCE(SUM(py.amount), 0) AS amount, COUNT(*) AS tx_count
     FROM payments py
     JOIN invoices i ON i.id = py.invoice_id
     WHERE i.status = "Paid" AND DATE(i.invoice_date) BETWEEN ? AND ?
     GROUP BY py.payment_method
     ORDER BY amount DESC',
    'ss',
    array($fromDate, $toDate)
);

// Daily series for the trend chart - built in PHP so every day in the
// range appears (as 0), not just the days something was billed.
$dailyRows = hms_fetch_all(
    $con,
    'SELECT DATE(invoice_date) AS d, SUM(total_amount) AS amount
     FROM invoices
     WHERE status = "Paid" AND DATE(invoice_date) BETWEEN ? AND ?
     GROUP BY DATE(invoice_date)',
    'ss',
    array($fromDate, $toDate)
);
$dailyByDate = array();
foreach ($dailyRows as $row) {
    $dailyByDate[$row['d']] = (float) $row['amount'];
}
$chartLabels = array();
$chartValues = array();
$cursor = new DateTime($fromDate);
$end = new DateTime($toDate);
$dayGuard = 0;
while ($cursor <= $end && $dayGuard < 3660) {
    $key = $cursor->format('Y-m-d');
    $chartLabels[] = $cursor->format('d M');
    $chartValues[] = isset($dailyByDate[$key]) ? round($dailyByDate[$key], 2) : 0;
    $cursor->modify('+1 day');
    $dayGuard++;
}

$categoryLabels = array(
    'Consultation' => 'Consultation',
    'Laboratory' => 'Laboratory',
    'Imaging' => 'Imaging',
    'Functional' => 'Functional Tests',
    'Interventional' => 'Interventional',
    'Medicine' => 'Pharmacy / Medicine',
    'Admission' => 'Admission',
    'Procedure' => 'Procedures',
    'Surgery' => 'Surgery',
    'Other' => 'Other',
);

// Quick-range presets, each carrying its own from/to so they're plain links.
$presets = array(
    'Today' => array($today, $today),
    'This Week' => array(date('Y-m-d', strtotime('monday this week')), $today),
    'This Month' => array(date('Y-m-01'), $today),
    'This Year' => array(date('Y-01-01'), $today),
);

$excelUrl = '?format=excel&fromdate=' . urlencode($fromDate) . '&todate=' . urlencode($toDate);

if (isset($_GET['format']) && $_GET['format'] === 'excel') {
    $excelRows = array();
    foreach ($categoryRows as $row) {
        $excelRows[] = array(
            'category' => $categoryLabels[$row['category']] ?? $row['category'],
            'invoice_count' => $row['invoice_count'],
            'amount' => hms_money($row['amount']),
        );
    }
    $excelRows[] = array('category' => 'TOTAL BILLED REVENUE', 'invoice_count' => $invoiceCount, 'amount' => hms_money($grandTotal));
    hms_report_excel(
        strtolower(hms_facility_word()) . '-revenue-' . $fromDate . '-to-' . $toDate . '.xls',
        hms_facility_word(true) . ' Revenue Report - ' . $fromDate . ' to ' . $toDate,
        array('category' => 'Category', 'invoice_count' => 'Invoices', 'amount' => 'Amount'),
        $excelRows
    );
}

hms_layout_header(hms_facility_word(true) . ' Revenue Report', 'admin', 'reports');
?>
<style>
.revenue-stat{border:1px solid #d3ebe4;border-radius:14px;padding:1.1rem 1.25rem;height:100%}
.revenue-stat .label{color:#52606d;font-size:.82rem;text-transform:uppercase;letter-spacing:.03em}
.revenue-stat .value{font-size:1.6rem;font-weight:700;color:#053b3a;margin-top:.15rem}
.preset-chip.active{background:#0f8a7e;color:#fff;border-color:#0f8a7e}
</style>

<div class="hms-page-title">
    <div>
        <h1><?php echo hms_e(hms_facility_word(true)); ?> Revenue Report</h1>
        <p class="text-muted mb-0">Total money collected across consultation, investigations, <?php echo hms_inpatient_enabled() ? 'admissions, ' : ''; ?>procedures and pharmacy for a custom date range.</p>
    </div>
</div>

<div class="hms-card p-4 mb-4">
    <form method="get" class="row g-3 align-items-end">
        <div class="col-sm-4 col-md-3">
            <label class="form-label" for="fromdate">From date</label>
            <input type="date" class="form-control" id="fromdate" name="fromdate" value="<?php echo hms_e($fromDate); ?>" max="<?php echo hms_e($today); ?>" required>
        </div>
        <div class="col-sm-4 col-md-3">
            <label class="form-label" for="todate">To date</label>
            <input type="date" class="form-control" id="todate" name="todate" value="<?php echo hms_e($toDate); ?>" max="<?php echo hms_e($today); ?>" required>
        </div>
        <div class="col-sm-4 col-md-3">
            <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Apply</button>
        </div>
        <div class="col-12">
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($presets as $label => $range) {
                    $isActive = ($fromDate === $range[0] && $toDate === $range[1]);
                    ?>
                    <a class="btn btn-sm btn-outline-primary preset-chip<?php echo $isActive ? ' active' : ''; ?>"
                       href="?fromdate=<?php echo urlencode($range[0]); ?>&todate=<?php echo urlencode($range[1]); ?>"><?php echo hms_e($label); ?></a>
                <?php } ?>
            </div>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="revenue-stat">
            <div class="label">Total Revenue</div>
            <div class="value"><?php echo hms_e(hms_money($grandTotal)); ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="revenue-stat">
            <div class="label">Paid Invoices</div>
            <div class="value"><?php echo hms_e($invoiceCount); ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="revenue-stat">
            <div class="label">Patients Billed</div>
            <div class="value"><?php echo hms_e($patientCount); ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="revenue-stat">
            <div class="label">Awaiting Payment</div>
            <div class="value"><?php echo hms_e(hms_money($pendingTotal)); ?></div>
        </div>
    </div>
</div>

<div class="hms-report-header">
    <div class="hms-report-brand">
        <div class="d-flex align-items-center gap-3">
            <img class="hms-report-logo" src="../assets/images/baynax-logo.png" alt="<?php echo hms_e(HMS_BRAND_NAME); ?> logo">
            <div>
                <h2 class="h4 mb-1"><?php echo hms_e(strtoupper(HMS_BRAND_NAME)); ?></h2>
                <div class="text-muted"><?php echo hms_e(HMS_BRAND_SLOGAN); ?></div>
                <div class="small fw-semibold text-primary mt-1"><?php echo hms_e(hms_facility_word(true)); ?> Revenue Report</div>
            </div>
        </div>
        <div class="text-end">
            <div class="fw-semibold">Generated Report</div>
            <div class="text-muted small"><?php echo hms_e(date('d M Y H:i')); ?></div>
        </div>
    </div>
    <div class="hms-report-meta">
        <div class="hms-report-meta-item">
            <span>Date Range</span>
            <strong><?php echo hms_e($fromDate); ?> to <?php echo hms_e($toDate); ?></strong>
        </div>
        <div class="hms-report-meta-item">
            <span>Total Revenue</span>
            <strong><?php echo hms_e(hms_money($grandTotal)); ?></strong>
        </div>
        <div class="hms-report-meta-item">
            <span>Paid Invoices</span>
            <strong><?php echo hms_e($invoiceCount); ?></strong>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="hms-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Revenue by Category</h2>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Category</th>
                        <th class="text-end">Invoices</th>
                        <th class="text-end">Amount</th>
                        <th class="text-end">Share</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$categoryRows) { ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No paid billing found for this date range.</td></tr>
                    <?php } ?>
                    <?php foreach ($categoryRows as $row) {
                        $amount = (float) $row['amount'];
                        $share = $grandTotal > 0 ? ($amount / $grandTotal) * 100 : 0;
                        ?>
                        <tr>
                            <td class="fw-semibold"><?php echo hms_e($categoryLabels[$row['category']] ?? $row['category']); ?></td>
                            <td class="text-end"><?php echo hms_e($row['invoice_count']); ?></td>
                            <td class="text-end"><?php echo hms_e(hms_money($amount)); ?></td>
                            <td class="text-end text-muted"><?php echo hms_e(number_format($share, 1)); ?>%</td>
                        </tr>
                    <?php } ?>
                    <?php if (abs($adjustment) >= 0.01) { ?>
                        <tr class="text-muted">
                            <td>Discounts / Tax Adjustment</td>
                            <td class="text-end">&mdash;</td>
                            <td class="text-end"><?php echo hms_e(hms_money($adjustment)); ?></td>
                            <td class="text-end">&mdash;</td>
                        </tr>
                    <?php } ?>
                    </tbody>
                    <tfoot>
                    <tr class="fw-bold">
                        <td>Total</td>
                        <td class="text-end"><?php echo hms_e($invoiceCount); ?></td>
                        <td class="text-end"><?php echo hms_e(hms_money($grandTotal)); ?></td>
                        <td class="text-end">100%</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="hms-card p-4 h-100">
            <h2 class="h5 mb-3">Payments Received by Method</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Method</th>
                        <th class="text-end">Payments</th>
                        <th class="text-end">Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if (!$methodRows) { ?>
                        <tr><td colspan="3" class="text-center text-muted py-4">No payments recorded for this date range.</td></tr>
                    <?php } ?>
                    <?php foreach ($methodRows as $row) { ?>
                        <tr>
                            <td><?php echo hms_e($row['method']); ?></td>
                            <td class="text-end"><?php echo hms_e($row['tx_count']); ?></td>
                            <td class="text-end"><?php echo hms_e(hms_money($row['amount'])); ?></td>
                        </tr>
                    <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="hms-card p-4 mt-4">
    <h2 class="h5 mb-3">Daily Revenue Trend</h2>
    <canvas id="revenueTrendChart" height="90"></canvas>
</div>

<div class="report-actions mt-4 pt-3 border-top d-flex justify-content-end gap-2 no-print">
    <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>
    <a class="btn btn-success" href="<?php echo hms_e($excelUrl); ?>"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel</a>
</div>

<?php
$chartScript = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById("revenueTrendChart"), {
    type: "line",
    data: {
        labels: ' . json_encode($chartLabels) . ',
        datasets: [{
            label: "Revenue",
            data: ' . json_encode($chartValues) . ',
            borderColor: "#0f8a7e",
            backgroundColor: "rgba(15,138,126,0.12)",
            fill: true,
            tension: 0.25,
            pointRadius: ' . (count($chartLabels) > 45 ? 0 : 3) . '
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>';
hms_layout_footer($chartScript);
?>
