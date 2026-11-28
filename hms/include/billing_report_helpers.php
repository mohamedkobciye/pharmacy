<?php
/**
 * Shared billing report engine - Baynax HMS.
 *
 * Every source of hospital money - consultation, laboratory, imaging,
 * functional and interventional studies, procedures, surgery, admission and
 * pharmacy - is billed through the same invoices / invoice_items / payments
 * tables, each invoice_items row tagged with an item_type. So the money maths
 * for the whole hospital lives here once, in one place, and each report page
 * is only a thin wrapper that names the report it wants.
 *
 * Keeping it this way means the admin copy and the cashier copy of a report
 * can never drift apart, and two reports can never disagree on a total.
 *
 * The three money words used across every report mean exactly one thing:
 *   Billed      - what was invoiced (cancelled invoices excluded)
 *   Collected   - what was actually received against those invoices (payments)
 *   Outstanding - Billed minus Collected, i.e. money still owed
 */

if (!function_exists('hms_billing_render_report')) {

    /* ================================================================
     * Filters: date range, presets and query strings
     * ================================================================ */

    /** Resolve and sanitise the from/to dates every billing report shares. */
    function hms_billing_range($defaultFrom = null, $defaultTo = null)
    {
        $today = date('Y-m-d');
        $from = (string) hms_get('fromdate', $defaultFrom !== null ? $defaultFrom : date('Y-m-01'));
        $to = (string) hms_get('todate', $defaultTo !== null ? $defaultTo : $today);

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || strtotime($from) === false) {
            $from = $defaultFrom !== null ? $defaultFrom : date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || strtotime($to) === false) {
            $to = $defaultTo !== null ? $defaultTo : $today;
        }
        /* Dates entered the wrong way round should still produce a report. */
        if ($from > $to) {
            $swap = $from;
            $from = $to;
            $to = $swap;
        }
        return array($from, $to);
    }

    /** Quick-range chips. Each carries its own from/to so they stay plain links. */
    function hms_billing_presets($includeAllTime = false)
    {
        $today = date('Y-m-d');
        $presets = array(
            'Today' => array($today, $today),
            'Yesterday' => array(date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day'))),
            'This Week' => array(date('Y-m-d', strtotime('monday this week')), $today),
            'This Month' => array(date('Y-m-01'), $today),
            'Last Month' => array(date('Y-m-01', strtotime('first day of last month')), date('Y-m-t', strtotime('first day of last month'))),
            'This Year' => array(date('Y-01-01'), $today),
        );
        if ($includeAllTime) {
            $presets['All Time'] = array('2000-01-01', $today);
        }
        return $presets;
    }

    /** Rebuild the current query string with overrides, so filters survive every link. */
    function hms_billing_qs($overrides = array())
    {
        $keys = array('fromdate', 'todate', 'status', 'method', 'category', 'q');
        $params = array();
        foreach ($keys as $key) {
            $value = hms_get($key, '');
            if ($value !== '') {
                $params[$key] = $value;
            }
        }
        foreach ($overrides as $key => $value) {
            if ($value === null || $value === '') {
                unset($params[$key]);
            } else {
                $params[$key] = $value;
            }
        }
        return $params ? '?' . http_build_query($params) : '?';
    }

    /**
     * The filter bar shared by every billing report: two dates, the quick
     * chips, and whatever extra dropdowns the individual report needs.
     *
     * $extraControls is a list of arrays:
     *   array('name' => 'status', 'label' => 'Status', 'options' => array('' => 'All', 'Paid' => 'Paid'))
     * or array('name' => 'q', 'label' => 'Search', 'type' => 'search', 'placeholder' => '...')
     */
    function hms_billing_filter_bar($fromDate, $toDate, $extraControls = array(), $includeAllTime = false, $dateLabel = '')
    {
        $today = date('Y-m-d');
        $presets = hms_billing_presets($includeAllTime);
        $fromLabel = $dateLabel !== '' ? $dateLabel . ' from' : 'From date';
        $toLabel = $dateLabel !== '' ? $dateLabel . ' to' : 'To date';
        ?>
        <div class="hms-card p-4 mb-4 no-print">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-sm-6 col-md-3">
                    <label class="form-label" for="fromdate"><?php echo hms_e($fromLabel); ?></label>
                    <input type="date" class="form-control" id="fromdate" name="fromdate" value="<?php echo hms_e($fromDate); ?>" required>
                </div>
                <div class="col-sm-6 col-md-3">
                    <label class="form-label" for="todate"><?php echo hms_e($toLabel); ?></label>
                    <input type="date" class="form-control" id="todate" name="todate" value="<?php echo hms_e($toDate); ?>" required>
                </div>
                <?php foreach ($extraControls as $control) {
                    $name = $control['name'];
                    $current = hms_get($name, '');
                    $type = isset($control['type']) ? $control['type'] : 'select';
                    ?>
                    <div class="col-sm-6 col-md-3">
                        <label class="form-label" for="f_<?php echo hms_e($name); ?>"><?php echo hms_e($control['label']); ?></label>
                        <?php if ($type === 'select') { ?>
                            <select class="form-select" id="f_<?php echo hms_e($name); ?>" name="<?php echo hms_e($name); ?>">
                                <?php foreach ($control['options'] as $value => $label) { ?>
                                    <option value="<?php echo hms_e($value); ?>"<?php echo ((string) $current === (string) $value) ? ' selected' : ''; ?>><?php echo hms_e($label); ?></option>
                                <?php } ?>
                            </select>
                        <?php } else { ?>
                            <input type="search" class="form-control" id="f_<?php echo hms_e($name); ?>" name="<?php echo hms_e($name); ?>"
                                   value="<?php echo hms_e($current); ?>"
                                   placeholder="<?php echo hms_e(isset($control['placeholder']) ? $control['placeholder'] : ''); ?>">
                        <?php } ?>
                    </div>
                <?php } ?>
                <div class="col-sm-6 col-md-3">
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-funnel me-1"></i>Apply Filter</button>
                </div>
                <div class="col-12">
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($presets as $label => $range) {
                            $isActive = ($fromDate === $range[0] && $toDate === $range[1]);
                            ?>
                            <a class="btn btn-sm btn-outline-primary<?php echo $isActive ? ' active' : ''; ?>"
                               href="<?php echo hms_e(hms_billing_qs(array('fromdate' => $range[0], 'todate' => $range[1]))); ?>"><?php echo hms_e($label); ?></a>
                        <?php } ?>
                    </div>
                </div>
            </form>
        </div>
        <?php
    }

    /* ================================================================
     * Report chrome: stat cards, branded header, action bar
     * ================================================================ */

    /** $cards: list of array('label' => ..., 'value' => ..., 'tone' => 'primary|success|warning|danger') */
    function hms_billing_stat_cards($cards)
    {
        if (!$cards) {
            return;
        }
        $width = count($cards) >= 5 ? 'col-6 col-lg' : 'col-6 col-lg-3';
        echo '<div class="row g-3 mb-4">';
        foreach ($cards as $card) {
            $tone = isset($card['tone']) ? $card['tone'] : '';
            $toneClass = $tone !== '' ? ' bill-stat-' . $tone : '';
            echo '<div class="' . $width . '">';
            echo '<div class="bill-stat' . $toneClass . '">';
            echo '<div class="label">' . hms_e($card['label']) . '</div>';
            echo '<div class="value">' . hms_e($card['value']) . '</div>';
            if (isset($card['hint']) && $card['hint'] !== '') {
                echo '<div class="hint">' . hms_e($card['hint']) . '</div>';
            }
            echo '</div></div>';
        }
        echo '</div>';
    }

    /** The letterhead block that makes a printed report look official. */
    function hms_billing_brand_header($title, $metaItems = array())
    {
        echo '<div class="hms-report-header">';
        echo '<div class="hms-report-brand">';
        echo '<div class="d-flex align-items-center gap-3">';
        echo '<img class="hms-report-logo" src="../assets/images/baynax-logo.png" alt="' . hms_e(HMS_BRAND_NAME) . ' logo">';
        echo '<div><h2 class="h4 mb-1">' . hms_e(strtoupper(HMS_BRAND_NAME)) . '</h2>';
        echo '<div class="text-muted">' . hms_e(HMS_BRAND_SLOGAN) . '</div>';
        echo '<div class="small fw-semibold text-primary mt-1">' . hms_e($title) . '</div></div>';
        echo '</div>';
        echo '<div class="text-end"><div class="fw-semibold">Official Financial Report</div>';
        echo '<div class="text-muted small">Generated ' . hms_e(date('d M Y H:i')) . '</div></div>';
        echo '</div>';
        if ($metaItems) {
            echo '<div class="hms-report-meta">';
            foreach ($metaItems as $label => $value) {
                echo '<div class="hms-report-meta-item"><span>' . hms_e($label) . '</span><strong>' . hms_e($value) . '</strong></div>';
            }
            echo '</div>';
        }
        echo '</div>';
    }

    function hms_billing_actions($excelUrl)
    {
        echo '<div class="report-actions mt-4 pt-3 border-top d-flex justify-content-end gap-2 no-print">';
        echo '<button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print</button>';
        echo '<a class="btn btn-success" href="' . hms_e($excelUrl) . '"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export to Excel</a>';
        echo '<a class="btn btn-secondary" href="report-billing.php"><i class="bi bi-arrow-left me-1"></i>All Billing Reports</a>';
        echo '</div>';
    }

    /** Styles shared by every billing report. */
    function hms_billing_styles()
    {
        ?>
        <style>
            .bill-stat{border:1px solid #d3ebe4;border-radius:14px;padding:1rem 1.15rem;height:100%;background:#fff}
            .bill-stat .label{color:#52606d;font-size:.78rem;text-transform:uppercase;letter-spacing:.03em}
            .bill-stat .value{font-size:1.45rem;font-weight:700;color:#053b3a;margin-top:.15rem;line-height:1.2}
            .bill-stat .hint{color:#7b8794;font-size:.76rem;margin-top:.2rem}
            .bill-stat-success{border-color:#bfe5cd;background:#f4fbf6}
            .bill-stat-success .value{color:#12683c}
            .bill-stat-warning{border-color:#f6e0b5;background:#fffaf0}
            .bill-stat-warning .value{color:#8a5a00}
            .bill-stat-danger{border-color:#f4c7c7;background:#fff6f6}
            .bill-stat-danger .value{color:#a51c1c}
            .bill-table th{white-space:nowrap}
            .bill-table td.num,.bill-table th.num{text-align:right;white-space:nowrap}
            .bill-table tfoot tr{font-weight:700;background:#ecf8f4;border-top:2px solid #0f8a7e}
            @media print{.no-print{display:none!important}.bill-stat{break-inside:avoid}}
        </style>
        <?php
    }

    /* ================================================================
     * Small money helpers
     * ================================================================ */

    /** Invoice status badge, consistent everywhere. */
    function hms_billing_status_badge($status)
    {
        $map = array('Paid' => 'success', 'Pending' => 'warning', 'Cancelled' => 'secondary');
        $tone = isset($map[$status]) ? $map[$status] : 'secondary';
        return '<span class="badge text-bg-' . $tone . '">' . hms_e($status) . '</span>';
    }

    /** Does this install have the optional payments.received_by column? */
    function hms_billing_has_received_by($con)
    {
        static $has = null;
        if ($has === null) {
            $has = function_exists('hms_column_exists') ? (bool) hms_column_exists($con, 'payments', 'received_by') : false;
        }
        return $has;
    }

    /** The service categories money can be billed under, with readable names. */
    function hms_billing_category_labels()
    {
        return array(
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
    }

    function hms_billing_category_label($key)
    {
        $labels = hms_billing_category_labels();
        return isset($labels[$key]) ? $labels[$key] : ($key !== '' ? $key : 'Other');
    }

    /* ================================================================
     * Scoping - restricting a role to one slice of the hospital's money
     *
     * Two shapes, both applied here in the engine rather than in the page that
     * asks for the report, so a scoped role sees the same limited figures no
     * matter which folder it reaches a report through:
     *
     *   'only'   - the pharmacy sees pharmacy money and nothing else.
     *   'except' - reception sees the hospital's money except the pharmacy's,
     *              which the pharmacy reports on itself.
     *
     * A scope always turns on a whole invoice, never a line within it. Every
     * counter in this system raises its own invoice (pharmacy sales are RX-
     * invoices carrying only Medicine lines), so an invoice belongs to exactly
     * one counter and the totals stay whole either way.
     * ================================================================ */

    /**
     * Get, or set once, this request's scope.
     * Shape: array('mode' => 'all'|'only'|'except', 'category' => '<item_type>').
     */
    function hms_billing_scope($set = null)
    {
        static $scope = array('mode' => 'all', 'category' => '');
        if ($set !== null) {
            $mode = isset($set['mode']) ? $set['mode'] : 'all';
            $category = isset($set['category']) ? $set['category'] : '';
            /* Anything unrecognised falls back to unscoped rather than to a
               half-applied filter that would quietly report the wrong total. */
            if (!in_array($mode, array('all', 'only', 'except'), true)
                || ($mode !== 'all' && !array_key_exists($category, hms_billing_category_labels()))) {
                $mode = 'all';
                $category = '';
            }
            $scope = array('mode' => $mode, 'category' => $category);
        }
        return $scope;
    }

    /** True when this request sees only part of the hospital's money. */
    function hms_billing_is_scoped()
    {
        $scope = hms_billing_scope();
        return $scope['mode'] !== 'all';
    }

    /**
     * Work out the scope for this request. An explicit scope wins; otherwise
     * the role decides. Deriving it from the session as a fallback means a
     * pharmacist stays held to pharmacy money, and reception stays out of it,
     * even on a report page that was not written with scoping in mind.
     */
    function hms_billing_resolve_scope($explicit = null)
    {
        if (is_array($explicit) && isset($explicit['mode'])) {
            return $explicit;
        }
        /* A bare category string still means "only this category". */
        if (is_string($explicit) && $explicit !== '') {
            return array('mode' => 'only', 'category' => $explicit);
        }
        $role = isset($_SESSION['role']) ? $_SESSION['role'] : '';
        if ($role === 'pharmacist') {
            return array('mode' => 'only', 'category' => 'Medicine');
        }
        if ($role === 'receptionist') {
            return array('mode' => 'except', 'category' => 'Medicine');
        }
        return array('mode' => 'all', 'category' => '');
    }

    /**
     * SQL restricting the query to (or away from) the scoped category.
     * Returns '' when unscoped, so unscoped reports keep the exact query -
     * and therefore the exact totals - they were verified with.
     */
    function hms_billing_scope_sql($alias = 'i')
    {
        $scope = hms_billing_scope();
        if ($scope['mode'] === 'all') {
            return '';
        }
        /* The category is whitelisted against the list in hms_billing_scope(). */
        $test = $scope['mode'] === 'only' ? 'EXISTS' : 'NOT EXISTS';
        return ' AND ' . $test . ' (SELECT 1 FROM invoice_items sii WHERE sii.invoice_id = '
            . $alias . '.id AND sii.item_type = "' . $scope['category'] . '")';
    }

    /** Everyday name for the scoped category ("Pharmacy" reads better than "Medicine"). */
    function hms_billing_scope_name()
    {
        $scope = hms_billing_scope();
        if ($scope['category'] === '') {
            return '';
        }
        return $scope['category'] === 'Medicine' ? 'Pharmacy' : hms_billing_category_label($scope['category']);
    }

    /**
     * Report title. An "only" scope is named in the title, because the figures
     * are that counter's own. An "except" scope is not - "Invoice Register"
     * minus one counter is still the register, and the banner says what is out.
     */
    function hms_billing_title($base)
    {
        $scope = hms_billing_scope();
        if ($scope['mode'] !== 'only') {
            return $base;
        }
        $name = hms_billing_scope_name();
        return $name === '' ? $base : $name . ' ' . $base;
    }

    /** A visible banner, so a scoped total is never mistaken for a hospital total. */
    function hms_billing_scope_note()
    {
        $scope = hms_billing_scope();
        if ($scope['mode'] === 'all') {
            return;
        }
        $name = hms_billing_scope_name();
        $category = strtolower(hms_billing_category_label($scope['category']));

        echo '<div class="alert alert-primary d-flex align-items-start gap-2 mb-4">';
        echo '<i class="bi bi-funnel-fill mt-1"></i><div>';
        if ($scope['mode'] === 'only') {
            echo '<strong>' . hms_e($name) . ' invoices only.</strong> ';
            echo 'Every figure on this page is limited to invoices carrying '
                . hms_e($category) . ' items &mdash; it is not the ' . hms_facility_word() . '-wide total.';
        } else {
            echo '<strong>Excludes ' . hms_e(strtolower($name)) . ' invoices.</strong> ';
            echo 'Every figure on this page leaves out invoices for '
                . hms_e($category) . ', which the ' . hms_e(strtolower($name))
                . ' accounts for in its own reports.';
        }
        echo '</div></div>';
    }

    /* ================================================================
     * The report catalogue - drives both the hub and the dispatcher
     * ================================================================ */

    function hms_billing_report_defs()
    {
        return array(
            'invoices' => array(
                'file' => 'report-invoices.php',
                'icon' => 'bi-receipt',
                'title' => 'Invoice Register',
                'card' => 'Every invoice raised, with billed, collected and outstanding money',
                'desc' => 'All invoices raised in the period, showing what was billed, what has been collected and what is still owed on each one.',
            ),
            'payments' => array(
                'file' => 'report-payments.php',
                'icon' => 'bi-cash-coin',
                'title' => 'Payments Received',
                'card' => 'Every payment transaction, by method and by cashier',
                'desc' => 'Every payment received in the period, with the method, reference and the cashier who took the money.',
            ),
            'outstanding' => array(
                'file' => 'report-outstanding.php',
                'icon' => 'bi-hourglass-split',
                'title' => 'Outstanding Balances',
                'card' => 'Money still owed to the ' . hms_facility_word() . ', aged by how long',
                'desc' => 'Unpaid and part-paid invoices - the money the ' . hms_facility_word() . ' is still owed, aged by how long it has been outstanding.',
            ),
            'daily' => array(
                'file' => 'report-daily-collection.php',
                'icon' => 'bi-calendar-check',
                'title' => 'Daily Collection Summary',
                'card' => 'Day-by-day cash reconciliation of billed against collected',
                'desc' => 'Day by day: how much was billed, how much was actually collected, and the gap between the two.',
            ),
            'services' => array(
                'file' => 'report-services.php',
                'icon' => 'bi-list-columns-reverse',
                'title' => 'Billed Services Detail',
                'card' => 'What the ' . hms_facility_word() . ' charged for, service by service',
                'desc' => 'Every service the ' . hms_facility_word() . ' billed for in the period, grouped by category and service, with the money each one brought in.',
            ),
        );
    }

    /* ================================================================
     * Dispatcher - each report page is a one-line wrapper around this
     * ================================================================ */

    function hms_billing_render_report($con, $key, $role, $active = 'reports', $scope = '')
    {
        hms_billing_scope(hms_billing_resolve_scope($scope));
        switch ($key) {
            case 'invoices':
                hms_billing_report_invoices($con, $role, $active);
                return;
            case 'payments':
                hms_billing_report_payments($con, $role, $active);
                return;
            case 'outstanding':
                hms_billing_report_outstanding($con, $role, $active);
                return;
            case 'daily':
                hms_billing_report_daily($con, $role, $active);
                return;
            case 'services':
                hms_billing_report_services($con, $role, $active);
                return;
            case 'hub':
            default:
                hms_billing_report_hub($con, $role, $active);
                return;
        }
    }

    /* ================================================================
     * 1. Invoice Register - all invoices, all money
     * ================================================================ */

    function hms_billing_report_invoices($con, $role, $active)
    {
        list($fromDate, $toDate) = hms_billing_range();
        $status = hms_get('status', '');
        if (!in_array($status, array('', 'Paid', 'Pending', 'Cancelled'), true)) {
            $status = '';
        }
        $search = hms_get('q', '');

        /* One WHERE clause, built once, used by both the totals and the list. */
        $where = 'DATE(i.invoice_date) BETWEEN ? AND ?';
        $types = 'ss';
        $params = array($fromDate, $toDate);
        if ($status !== '') {
            $where .= ' AND i.status = ?';
            $types .= 's';
            $params[] = $status;
        }
        if ($search !== '') {
            $where .= ' AND (i.invoice_no LIKE ? OR p.patient_number LIKE ? OR ' . hms_billing_name_sql() . ' LIKE ?)';
            $types .= 'sss';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $where .= hms_billing_scope_sql('i');

        /* Totals come from their own aggregate so they stay correct even if
           the detail list below is capped for a very wide date range. */
        $summary = hms_fetch_one(
            $con,
            'SELECT COUNT(*) AS invoice_count,
                    COUNT(DISTINCT i.patient_id) AS patient_count,
                    COALESCE(SUM(CASE WHEN i.status <> "Cancelled" THEN i.subtotal ELSE 0 END), 0) AS subtotal_sum,
                    COALESCE(SUM(CASE WHEN i.status <> "Cancelled" THEN i.discount ELSE 0 END), 0) AS discount_sum,
                    COALESCE(SUM(CASE WHEN i.status <> "Cancelled" THEN i.tax ELSE 0 END), 0) AS tax_sum,
                    COALESCE(SUM(CASE WHEN i.status <> "Cancelled" THEN i.total_amount ELSE 0 END), 0) AS billed_sum,
                    COALESCE(SUM(CASE WHEN i.status = "Cancelled" THEN i.total_amount ELSE 0 END), 0) AS cancelled_sum,
                    COALESCE(SUM(CASE WHEN i.status <> "Cancelled" THEN COALESCE(pay.paid_amount, 0) ELSE 0 END), 0) AS collected_sum,
                    SUM(CASE WHEN i.status = "Paid" THEN 1 ELSE 0 END) AS paid_count,
                    SUM(CASE WHEN i.status = "Pending" THEN 1 ELSE 0 END) AS pending_count,
                    SUM(CASE WHEN i.status = "Cancelled" THEN 1 ELSE 0 END) AS cancelled_count
             FROM invoices i
             LEFT JOIN patients p ON p.id = i.patient_id
             LEFT JOIN (SELECT invoice_id, SUM(amount) AS paid_amount FROM payments GROUP BY invoice_id) pay ON pay.invoice_id = i.id
             WHERE ' . $where,
            $types,
            $params
        );

        $billed = (float) ($summary['billed_sum'] ?? 0);
        $collected = (float) ($summary['collected_sum'] ?? 0);
        $outstanding = max(0, round($billed - $collected, 2));
        $invoiceCount = (int) ($summary['invoice_count'] ?? 0);

        $rowCap = 5000;
        $rows = hms_fetch_all(
            $con,
            'SELECT i.id, i.invoice_no, i.invoice_date, i.subtotal, i.discount, i.tax, i.total_amount, i.status,
                    ' . hms_billing_ref_sql() . ' AS patient_number,
                    ' . hms_billing_name_sql() . ' AS patient_name,
                    COALESCE((SELECT GROUP_CONCAT(DISTINCT ii.item_type ORDER BY ii.item_type SEPARATOR ", ")
                              FROM invoice_items ii WHERE ii.invoice_id = i.id), "Other") AS service_type,
                    COALESCE(pay.paid_amount, 0) AS paid_amount
             FROM invoices i
             LEFT JOIN patients p ON p.id = i.patient_id
             LEFT JOIN (SELECT invoice_id, SUM(amount) AS paid_amount FROM payments GROUP BY invoice_id) pay ON pay.invoice_id = i.id
             WHERE ' . $where . '
             ORDER BY i.invoice_date DESC, i.id DESC
             LIMIT ' . (int) $rowCap,
            $types,
            $params
        );

        $excelUrl = hms_billing_qs(array('format' => 'excel'));

        if (hms_get('format') === 'excel') {
            $columns = array(
                'invoice_no' => 'Invoice No', 'invoice_date' => 'Date', 'patient_number' => hms_billing_ref_label(),
                'patient_name' => hms_billing_person_label(), 'service_type' => 'Services', 'subtotal' => 'Subtotal',
                'discount' => 'Discount', 'tax' => 'Tax', 'total_amount' => 'Total Billed',
                'paid_amount' => 'Collected', 'balance' => 'Outstanding', 'status' => 'Status',
            );
            $excelRows = array();
            foreach ($rows as $row) {
                $balance = $row['status'] === 'Cancelled' ? 0 : ((float) $row['total_amount'] - (float) $row['paid_amount']);
                $excelRows[] = array(
                    'invoice_no' => $row['invoice_no'],
                    'invoice_date' => date('d M Y H:i', strtotime($row['invoice_date'])),
                    'patient_number' => $row['patient_number'] !== null ? $row['patient_number'] : '-',
                    'patient_name' => $row['patient_name'] !== '' ? $row['patient_name'] : 'Walk-in',
                    'service_type' => $row['service_type'],
                    'subtotal' => hms_money($row['subtotal']),
                    'discount' => hms_money($row['discount']),
                    'tax' => hms_money($row['tax']),
                    'total_amount' => hms_money($row['total_amount']),
                    'paid_amount' => hms_money($row['paid_amount']),
                    'balance' => hms_money(max(0, $balance)),
                    'status' => $row['status'],
                );
            }
            $excelRows[] = array(
                'invoice_no' => 'TOTAL', 'invoice_date' => '', 'patient_number' => '', 'patient_name' => '',
                'service_type' => $invoiceCount . ' invoice(s)',
                'subtotal' => hms_money($summary['subtotal_sum'] ?? 0),
                'discount' => hms_money($summary['discount_sum'] ?? 0),
                'tax' => hms_money($summary['tax_sum'] ?? 0),
                'total_amount' => hms_money($billed),
                'paid_amount' => hms_money($collected),
                'balance' => hms_money($outstanding),
                'status' => '',
            );
            hms_report_excel('invoice-register-' . $fromDate . '-to-' . $toDate . '.xls',
                'Invoice Register - ' . $fromDate . ' to ' . $toDate, $columns, $excelRows);
        }

        $defs = hms_billing_report_defs();
        hms_layout_header(hms_billing_title($defs['invoices']['title']), $role, $active);
        hms_billing_styles();
        echo '<div class="hms-page-title"><div><h1>' . hms_e(hms_billing_title($defs['invoices']['title'])) . '</h1>';
        echo '<p class="text-muted mb-0">' . hms_e($defs['invoices']['desc']) . '</p></div></div>';

        hms_billing_scope_note();
        hms_billing_filter_bar($fromDate, $toDate, array(
            array('name' => 'status', 'label' => 'Invoice status', 'options' => array(
                '' => 'All statuses', 'Paid' => 'Paid only', 'Pending' => 'Pending only', 'Cancelled' => 'Cancelled only')),
            array('name' => 'q', 'label' => 'Search', 'type' => 'search', 'placeholder' => 'Invoice no, MRN or patient'),
        ), true);

        hms_billing_stat_cards(array(
            array('label' => 'Total Billed', 'value' => hms_money($billed), 'hint' => $invoiceCount . ' invoice(s)'),
            array('label' => 'Collected', 'value' => hms_money($collected), 'tone' => 'success', 'hint' => (int) ($summary['paid_count'] ?? 0) . ' paid'),
            array('label' => 'Outstanding', 'value' => hms_money($outstanding), 'tone' => $outstanding > 0 ? 'warning' : 'success', 'hint' => (int) ($summary['pending_count'] ?? 0) . ' pending'),
            array('label' => 'Discounts Given', 'value' => hms_money($summary['discount_sum'] ?? 0)),
            array('label' => 'Patients Billed', 'value' => (int) ($summary['patient_count'] ?? 0)),
        ));

        hms_billing_brand_header(hms_billing_title($defs['invoices']['title']), array(
            'Period' => date('d M Y', strtotime($fromDate)) . ' to ' . date('d M Y', strtotime($toDate)),
            'Status Filter' => $status !== '' ? $status : 'All',
            'Total Billed' => hms_money($billed),
            'Outstanding' => hms_money($outstanding),
        ));

        echo '<div class="hms-card p-4">';
        if (count($rows) >= $rowCap) {
            echo '<div class="alert alert-info no-print"><i class="bi bi-info-circle me-1"></i>Showing the most recent '
                . number_format($rowCap) . ' invoices. The totals above still cover the whole period - narrow the dates to list them all.</div>';
        }
        echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0 bill-table">';
        echo '<thead><tr><th>Invoice</th><th>Date</th><th>' . hms_billing_ref_label() . '</th><th>' . hms_billing_person_label() . '</th><th>Services</th>'
            . '<th class="num">Subtotal</th><th class="num">Discount</th><th class="num">Tax</th>'
            . '<th class="num">Total Billed</th><th class="num">Collected</th><th class="num">Outstanding</th><th>Status</th></tr></thead><tbody>';
        if (!$rows) {
            echo '<tr><td colspan="12" class="text-center text-muted py-4">No invoices found for this period.</td></tr>';
        }
        foreach ($rows as $row) {
            $balance = $row['status'] === 'Cancelled' ? 0 : ((float) $row['total_amount'] - (float) $row['paid_amount']);
            $services = array();
            foreach (explode(',', (string) $row['service_type']) as $piece) {
                $services[] = hms_billing_category_label(trim($piece));
            }
            echo '<tr>';
            echo '<td class="fw-semibold">' . hms_e($row['invoice_no']) . '</td>';
            echo '<td>' . hms_e(date('d M Y', strtotime($row['invoice_date']))) . '</td>';
            echo '<td>' . hms_e($row['patient_number'] !== null && $row['patient_number'] !== '' ? $row['patient_number'] : '—') . '</td>';
            echo '<td>' . hms_e($row['patient_name'] !== '' ? $row['patient_name'] : 'Walk-in') . '</td>';
            echo '<td class="small text-muted">' . hms_e(implode(', ', $services)) . '</td>';
            echo '<td class="num">' . hms_e(hms_money($row['subtotal'])) . '</td>';
            echo '<td class="num">' . hms_e(hms_money($row['discount'])) . '</td>';
            echo '<td class="num">' . hms_e(hms_money($row['tax'])) . '</td>';
            echo '<td class="num fw-semibold">' . hms_e(hms_money($row['total_amount'])) . '</td>';
            echo '<td class="num text-success">' . hms_e(hms_money($row['paid_amount'])) . '</td>';
            echo '<td class="num' . ($balance > 0 ? ' text-danger fw-semibold' : ' text-muted') . '">' . hms_e(hms_money(max(0, $balance))) . '</td>';
            echo '<td>' . hms_billing_status_badge($row['status']) . '</td>';
            echo '</tr>';
        }
        echo '</tbody><tfoot><tr>';
        echo '<td colspan="5">Period total &mdash; ' . hms_e($invoiceCount) . ' invoice(s)</td>';
        echo '<td class="num">' . hms_e(hms_money($summary['subtotal_sum'] ?? 0)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($summary['discount_sum'] ?? 0)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($summary['tax_sum'] ?? 0)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($billed)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($collected)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($outstanding)) . '</td>';
        echo '<td></td></tr></tfoot></table></div>';
        if ((float) ($summary['cancelled_sum'] ?? 0) > 0) {
            echo '<p class="text-muted small mt-3 mb-0">Cancelled invoices worth ' . hms_e(hms_money($summary['cancelled_sum']))
                . ' are listed above but excluded from every total, as no money is owed on them.</p>';
        }
        hms_billing_actions($excelUrl);
        echo '</div>';
        hms_layout_footer();
    }

    /* ================================================================
     * 2. Payments Received
     * ================================================================ */

    function hms_billing_report_payments($con, $role, $active)
    {
        list($fromDate, $toDate) = hms_billing_range();
        $method = hms_get('method', '');
        $search = hms_get('q', '');

        $methodOptions = array('' => 'All methods');
        foreach (hms_fetch_all($con, 'SELECT DISTINCT payment_method FROM payments ORDER BY payment_method') as $row) {
            $methodOptions[$row['payment_method']] = $row['payment_method'];
        }
        if (!array_key_exists($method, $methodOptions)) {
            $method = '';
        }

        $where = 'DATE(py.paid_at) BETWEEN ? AND ?';
        $types = 'ss';
        $params = array($fromDate, $toDate);
        if ($method !== '') {
            $where .= ' AND py.payment_method = ?';
            $types .= 's';
            $params[] = $method;
        }
        if ($search !== '') {
            $where .= ' AND (i.invoice_no LIKE ? OR py.reference_no LIKE ? OR p.patient_number LIKE ? OR ' . hms_billing_name_sql() . ' LIKE ?)';
            $types .= 'ssss';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $where .= hms_billing_scope_sql('i');

        $hasReceivedBy = hms_billing_has_received_by($con);
        $receiverSelect = $hasReceivedBy
            ? ', TRIM(CONCAT_WS(" ", s.first_name, s.last_name)) AS received_by_name'
            : ', "" AS received_by_name';
        $receiverJoin = $hasReceivedBy ? ' LEFT JOIN staff s ON s.id = py.received_by' : '';

        $summary = hms_fetch_one(
            $con,
            'SELECT COUNT(*) AS tx_count, COALESCE(SUM(py.amount), 0) AS total_amount,
                    COUNT(DISTINCT py.invoice_id) AS invoice_count, COUNT(DISTINCT i.patient_id) AS patient_count
             FROM payments py
             JOIN invoices i ON i.id = py.invoice_id
             LEFT JOIN patients p ON p.id = i.patient_id
             WHERE ' . $where,
            $types,
            $params
        );
        $totalCollected = (float) ($summary['total_amount'] ?? 0);
        $txCount = (int) ($summary['tx_count'] ?? 0);

        $methodRows = hms_fetch_all(
            $con,
            'SELECT py.payment_method AS method, COUNT(*) AS tx_count, COALESCE(SUM(py.amount), 0) AS amount
             FROM payments py
             JOIN invoices i ON i.id = py.invoice_id
             LEFT JOIN patients p ON p.id = i.patient_id
             WHERE ' . $where . '
             GROUP BY py.payment_method ORDER BY amount DESC',
            $types,
            $params
        );

        $rowCap = 5000;
        $rows = hms_fetch_all(
            $con,
            'SELECT py.id, py.amount, py.payment_method, py.reference_no, py.paid_at,
                    i.invoice_no, i.total_amount, i.status AS invoice_status,
                    ' . hms_billing_ref_sql() . ' AS patient_number, ' . hms_billing_name_sql() . ' AS patient_name'
            . $receiverSelect . '
             FROM payments py
             JOIN invoices i ON i.id = py.invoice_id
             LEFT JOIN patients p ON p.id = i.patient_id' . $receiverJoin . '
             WHERE ' . $where . '
             ORDER BY py.paid_at DESC, py.id DESC
             LIMIT ' . (int) $rowCap,
            $types,
            $params
        );

        $excelUrl = hms_billing_qs(array('format' => 'excel'));
        if (hms_get('format') === 'excel') {
            $columns = array(
                'id' => 'Receipt No', 'paid_at' => 'Date & Time', 'invoice_no' => 'Invoice', 'patient_number' => hms_billing_ref_label(),
                'patient_name' => hms_billing_person_label(), 'payment_method' => 'Method', 'reference_no' => 'Reference',
                'received_by_name' => 'Received By', 'amount' => 'Amount',
            );
            $excelRows = array();
            foreach ($rows as $row) {
                $excelRows[] = array(
                    'id' => 'RCP-' . str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT),
                    'paid_at' => date('d M Y H:i', strtotime($row['paid_at'])),
                    'invoice_no' => $row['invoice_no'],
                    'patient_number' => $row['patient_number'] !== null ? $row['patient_number'] : '-',
                    'patient_name' => $row['patient_name'] !== '' ? $row['patient_name'] : 'Walk-in',
                    'payment_method' => $row['payment_method'],
                    'reference_no' => $row['reference_no'] !== null && $row['reference_no'] !== '' ? $row['reference_no'] : '-',
                    'received_by_name' => $row['received_by_name'] !== '' ? $row['received_by_name'] : '-',
                    'amount' => hms_money($row['amount']),
                );
            }
            $excelRows[] = array(
                'id' => 'TOTAL', 'paid_at' => '', 'invoice_no' => '', 'patient_number' => '', 'patient_name' => '',
                'payment_method' => '', 'reference_no' => '', 'received_by_name' => $txCount . ' payment(s)',
                'amount' => hms_money($totalCollected),
            );
            hms_report_excel('payments-received-' . $fromDate . '-to-' . $toDate . '.xls',
                'Payments Received - ' . $fromDate . ' to ' . $toDate, $columns, $excelRows);
        }

        $defs = hms_billing_report_defs();
        hms_layout_header(hms_billing_title($defs['payments']['title']), $role, $active);
        hms_billing_styles();
        echo '<div class="hms-page-title"><div><h1>' . hms_e(hms_billing_title($defs['payments']['title'])) . '</h1>';
        echo '<p class="text-muted mb-0">' . hms_e($defs['payments']['desc']) . '</p></div></div>';

        hms_billing_scope_note();
        hms_billing_filter_bar($fromDate, $toDate, array(
            array('name' => 'method', 'label' => 'Payment method', 'options' => $methodOptions),
            array('name' => 'q', 'label' => 'Search', 'type' => 'search', 'placeholder' => 'Invoice, reference, MRN or patient'),
        ), true, 'Payment date');

        $average = $txCount > 0 ? $totalCollected / $txCount : 0;
        hms_billing_stat_cards(array(
            array('label' => 'Total Collected', 'value' => hms_money($totalCollected), 'tone' => 'success'),
            array('label' => 'Payments Taken', 'value' => $txCount),
            array('label' => 'Invoices Settled', 'value' => (int) ($summary['invoice_count'] ?? 0)),
            array('label' => 'Average Payment', 'value' => hms_money($average)),
        ));

        hms_billing_brand_header(hms_billing_title($defs['payments']['title']), array(
            'Period' => date('d M Y', strtotime($fromDate)) . ' to ' . date('d M Y', strtotime($toDate)),
            'Method Filter' => $method !== '' ? $method : 'All',
            'Total Collected' => hms_money($totalCollected),
            'Payments' => $txCount,
        ));

        /* Method breakdown first - it is what a cashier reconciles the drawer against. */
        echo '<div class="hms-card p-4 mb-4"><h2 class="h5 mb-3">Collections by Payment Method</h2>';
        echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0 bill-table">';
        echo '<thead><tr><th>Method</th><th class="num">Payments</th><th class="num">Amount</th><th class="num">Share</th></tr></thead><tbody>';
        if (!$methodRows) {
            echo '<tr><td colspan="4" class="text-center text-muted py-4">No payments recorded for this period.</td></tr>';
        }
        foreach ($methodRows as $row) {
            $share = $totalCollected > 0 ? ((float) $row['amount'] / $totalCollected) * 100 : 0;
            echo '<tr><td class="fw-semibold">' . hms_e($row['method']) . '</td>';
            echo '<td class="num">' . hms_e($row['tx_count']) . '</td>';
            echo '<td class="num">' . hms_e(hms_money($row['amount'])) . '</td>';
            echo '<td class="num text-muted">' . hms_e(number_format($share, 1)) . '%</td></tr>';
        }
        echo '</tbody><tfoot><tr><td>Total</td><td class="num">' . hms_e($txCount) . '</td><td class="num">'
            . hms_e(hms_money($totalCollected)) . '</td><td class="num">100%</td></tr></tfoot></table></div></div>';

        echo '<div class="hms-card p-4"><h2 class="h5 mb-3">Payment Transactions</h2>';
        if (count($rows) >= $rowCap) {
            echo '<div class="alert alert-info no-print"><i class="bi bi-info-circle me-1"></i>Showing the most recent '
                . number_format($rowCap) . ' payments. The totals above still cover the whole period.</div>';
        }
        echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0 bill-table">';
        echo '<thead><tr><th>Receipt</th><th>Date &amp; Time</th><th>Invoice</th><th>' . hms_billing_ref_label() . '</th><th>' . hms_billing_person_label() . '</th>'
            . '<th>Method</th><th>Reference</th><th>Received By</th><th class="num">Amount</th></tr></thead><tbody>';
        if (!$rows) {
            echo '<tr><td colspan="9" class="text-center text-muted py-4">No payments found for this period.</td></tr>';
        }
        foreach ($rows as $row) {
            echo '<tr>';
            echo '<td class="fw-semibold">RCP-' . hms_e(str_pad((string) $row['id'], 5, '0', STR_PAD_LEFT)) . '</td>';
            echo '<td>' . hms_e(date('d M Y H:i', strtotime($row['paid_at']))) . '</td>';
            echo '<td>' . hms_e($row['invoice_no']) . '</td>';
            echo '<td>' . hms_e($row['patient_number'] !== null && $row['patient_number'] !== '' ? $row['patient_number'] : '—') . '</td>';
            echo '<td>' . hms_e($row['patient_name'] !== '' ? $row['patient_name'] : 'Walk-in') . '</td>';
            echo '<td><span class="badge text-bg-light border">' . hms_e($row['payment_method']) . '</span></td>';
            echo '<td class="small text-muted">' . hms_e($row['reference_no'] !== null && $row['reference_no'] !== '' ? $row['reference_no'] : '—') . '</td>';
            echo '<td>' . hms_e($row['received_by_name'] !== '' ? $row['received_by_name'] : '—') . '</td>';
            echo '<td class="num fw-semibold text-success">' . hms_e(hms_money($row['amount'])) . '</td>';
            echo '</tr>';
        }
        echo '</tbody><tfoot><tr><td colspan="8">Total collected &mdash; ' . hms_e($txCount) . ' payment(s)</td>';
        echo '<td class="num">' . hms_e(hms_money($totalCollected)) . '</td></tr></tfoot></table></div>';
        hms_billing_actions($excelUrl);
        echo '</div>';
        hms_layout_footer();
    }

    /* ================================================================
     * 3. Outstanding Balances (money still owed), with ageing
     * ================================================================ */

    function hms_billing_report_outstanding($con, $role, $active)
    {
        /* Receivables are not a "this month" question - default to everything. */
        list($fromDate, $toDate) = hms_billing_range('2000-01-01', date('Y-m-d'));
        $search = hms_get('q', '');

        $where = 'i.status <> "Cancelled" AND DATE(i.invoice_date) BETWEEN ? AND ?';
        $types = 'ss';
        $params = array($fromDate, $toDate);
        if ($search !== '') {
            $where .= ' AND (i.invoice_no LIKE ? OR p.patient_number LIKE ? OR ' . hms_billing_name_sql() . ' LIKE ?)';
            $types .= 'sss';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $where .= hms_billing_scope_sql('i');

        /* Anything still owing money, however its status reads. */
        $rows = hms_fetch_all(
            $con,
            'SELECT i.id, i.invoice_no, i.invoice_date, i.total_amount, i.status,
                    ' . hms_billing_ref_sql() . ' AS patient_number, p.phone,
                    ' . hms_billing_name_sql() . ' AS patient_name,
                    COALESCE(pay.paid_amount, 0) AS paid_amount,
                    (i.total_amount - COALESCE(pay.paid_amount, 0)) AS balance,
                    DATEDIFF(CURDATE(), DATE(i.invoice_date)) AS age_days
             FROM invoices i
             LEFT JOIN patients p ON p.id = i.patient_id
             LEFT JOIN (SELECT invoice_id, SUM(amount) AS paid_amount FROM payments GROUP BY invoice_id) pay ON pay.invoice_id = i.id
             WHERE ' . $where . '
               AND (i.total_amount - COALESCE(pay.paid_amount, 0)) > 0
             ORDER BY age_days DESC, balance DESC
             LIMIT 5000',
            $types,
            $params
        );

        /* Ageing buckets - the standard receivables view. */
        $buckets = array(
            '0-7 days' => 0.0, '8-30 days' => 0.0, '31-60 days' => 0.0, '61-90 days' => 0.0, 'Over 90 days' => 0.0,
        );
        $bucketCounts = array_fill_keys(array_keys($buckets), 0);
        $totalOutstanding = 0.0;
        $totalBilled = 0.0;
        $totalPaid = 0.0;
        $patients = array();
        foreach ($rows as $row) {
            $balance = (float) $row['balance'];
            $age = (int) $row['age_days'];
            $key = $age <= 7 ? '0-7 days' : ($age <= 30 ? '8-30 days' : ($age <= 60 ? '31-60 days' : ($age <= 90 ? '61-90 days' : 'Over 90 days')));
            $buckets[$key] += $balance;
            $bucketCounts[$key]++;
            $totalOutstanding += $balance;
            $totalBilled += (float) $row['total_amount'];
            $totalPaid += (float) $row['paid_amount'];
            if ($row['patient_number'] !== null && $row['patient_number'] !== '') {
                $patients[$row['patient_number']] = true;
            }
        }
        $overdue = $buckets['31-60 days'] + $buckets['61-90 days'] + $buckets['Over 90 days'];

        $excelUrl = hms_billing_qs(array('format' => 'excel'));
        if (hms_get('format') === 'excel') {
            $columns = array(
                'invoice_no' => 'Invoice No', 'invoice_date' => 'Invoice Date', 'age_days' => 'Age (days)',
                'bucket' => 'Ageing Bucket', 'patient_number' => hms_billing_ref_label(), 'patient_name' => hms_billing_person_label(), 'phone' => 'Phone',
                'total_amount' => 'Total Billed', 'paid_amount' => 'Paid So Far', 'balance' => 'Outstanding', 'status' => 'Status',
            );
            $excelRows = array();
            foreach ($rows as $row) {
                $age = (int) $row['age_days'];
                $bucket = $age <= 7 ? '0-7 days' : ($age <= 30 ? '8-30 days' : ($age <= 60 ? '31-60 days' : ($age <= 90 ? '61-90 days' : 'Over 90 days')));
                $excelRows[] = array(
                    'invoice_no' => $row['invoice_no'],
                    'invoice_date' => date('d M Y', strtotime($row['invoice_date'])),
                    'age_days' => $age, 'bucket' => $bucket,
                    'patient_number' => $row['patient_number'] !== null ? $row['patient_number'] : '-',
                    'patient_name' => $row['patient_name'] !== '' ? $row['patient_name'] : 'Walk-in',
                    'phone' => $row['phone'] !== null && $row['phone'] !== '' ? $row['phone'] : '-',
                    'total_amount' => hms_money($row['total_amount']),
                    'paid_amount' => hms_money($row['paid_amount']),
                    'balance' => hms_money($row['balance']),
                    'status' => $row['status'],
                );
            }
            $excelRows[] = array(
                'invoice_no' => 'TOTAL OUTSTANDING', 'invoice_date' => '', 'age_days' => '', 'bucket' => '',
                'patient_number' => '', 'patient_name' => count($rows) . ' invoice(s)', 'phone' => '',
                'total_amount' => hms_money($totalBilled), 'paid_amount' => hms_money($totalPaid),
                'balance' => hms_money($totalOutstanding), 'status' => '',
            );
            hms_report_excel('outstanding-balances-' . date('Y-m-d') . '.xls',
                'Outstanding Balances as at ' . date('d M Y'), $columns, $excelRows);
        }

        $defs = hms_billing_report_defs();
        hms_layout_header(hms_billing_title($defs['outstanding']['title']), $role, $active);
        hms_billing_styles();
        echo '<div class="hms-page-title"><div><h1>' . hms_e(hms_billing_title($defs['outstanding']['title'])) . '</h1>';
        echo '<p class="text-muted mb-0">' . hms_e($defs['outstanding']['desc']) . '</p></div></div>';

        hms_billing_scope_note();
        hms_billing_filter_bar($fromDate, $toDate, array(
            array('name' => 'q', 'label' => 'Search', 'type' => 'search', 'placeholder' => 'Invoice no, MRN or patient'),
        ), true, 'Invoice date');

        hms_billing_stat_cards(array(
            array('label' => 'Total Outstanding', 'value' => hms_money($totalOutstanding), 'tone' => $totalOutstanding > 0 ? 'danger' : 'success'),
            array('label' => 'Unpaid Invoices', 'value' => count($rows)),
            array('label' => 'Patients Owing', 'value' => count($patients)),
            array('label' => 'Overdue (30+ days)', 'value' => hms_money($overdue), 'tone' => $overdue > 0 ? 'warning' : 'success'),
        ));

        hms_billing_brand_header(hms_billing_title($defs['outstanding']['title']), array(
            'As At' => date('d M Y'),
            'Invoice Period' => date('d M Y', strtotime($fromDate)) . ' to ' . date('d M Y', strtotime($toDate)),
            'Total Outstanding' => hms_money($totalOutstanding),
            'Unpaid Invoices' => count($rows),
        ));

        echo '<div class="hms-card p-4 mb-4"><h2 class="h5 mb-3">Ageing Summary</h2>';
        echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0 bill-table">';
        echo '<thead><tr><th>Age of Debt</th><th class="num">Invoices</th><th class="num">Amount Outstanding</th><th class="num">Share</th></tr></thead><tbody>';
        foreach ($buckets as $label => $amount) {
            $share = $totalOutstanding > 0 ? ($amount / $totalOutstanding) * 100 : 0;
            echo '<tr><td class="fw-semibold">' . hms_e($label) . '</td>';
            echo '<td class="num">' . hms_e($bucketCounts[$label]) . '</td>';
            echo '<td class="num">' . hms_e(hms_money($amount)) . '</td>';
            echo '<td class="num text-muted">' . hms_e(number_format($share, 1)) . '%</td></tr>';
        }
        echo '</tbody><tfoot><tr><td>Total</td><td class="num">' . hms_e(count($rows)) . '</td><td class="num">'
            . hms_e(hms_money($totalOutstanding)) . '</td><td class="num">100%</td></tr></tfoot></table></div></div>';

        echo '<div class="hms-card p-4"><h2 class="h5 mb-3">Invoices Still Owing</h2>';
        echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0 bill-table">';
        echo '<thead><tr><th>Invoice</th><th>Date</th><th class="num">Age</th><th>' . hms_billing_ref_label() . '</th><th>' . hms_billing_person_label() . '</th><th>Phone</th>'
            . '<th class="num">Total Billed</th><th class="num">Paid So Far</th><th class="num">Outstanding</th><th>Status</th></tr></thead><tbody>';
        if (!$rows) {
            echo '<tr><td colspan="10" class="text-center text-muted py-4">Nothing outstanding &mdash; every invoice in this period is fully paid.</td></tr>';
        }
        foreach ($rows as $row) {
            $age = (int) $row['age_days'];
            $ageTone = $age > 60 ? 'text-danger fw-semibold' : ($age > 30 ? 'text-warning-emphasis' : 'text-muted');
            echo '<tr>';
            echo '<td class="fw-semibold">' . hms_e($row['invoice_no']) . '</td>';
            echo '<td>' . hms_e(date('d M Y', strtotime($row['invoice_date']))) . '</td>';
            echo '<td class="num ' . $ageTone . '">' . hms_e($age) . 'd</td>';
            echo '<td>' . hms_e($row['patient_number'] !== null && $row['patient_number'] !== '' ? $row['patient_number'] : '—') . '</td>';
            echo '<td>' . hms_e($row['patient_name'] !== '' ? $row['patient_name'] : 'Walk-in') . '</td>';
            echo '<td class="small text-muted">' . hms_e($row['phone'] !== null && $row['phone'] !== '' ? $row['phone'] : '—') . '</td>';
            echo '<td class="num">' . hms_e(hms_money($row['total_amount'])) . '</td>';
            echo '<td class="num text-success">' . hms_e(hms_money($row['paid_amount'])) . '</td>';
            echo '<td class="num text-danger fw-semibold">' . hms_e(hms_money($row['balance'])) . '</td>';
            echo '<td>' . hms_billing_status_badge($row['status']) . '</td>';
            echo '</tr>';
        }
        echo '</tbody><tfoot><tr><td colspan="6">Total owed to the ' . hms_facility_word() . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalBilled)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalPaid)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalOutstanding)) . '</td><td></td></tr></tfoot></table></div>';
        hms_billing_actions($excelUrl);
        echo '</div>';
        hms_layout_footer();
    }

    /* ================================================================
     * 4. Daily Collection Summary - the reconciliation report
     * ================================================================ */

    function hms_billing_report_daily($con, $role, $active)
    {
        list($fromDate, $toDate) = hms_billing_range();

        /* Payments join invoices so a scoped role sees only its own collections. */
        $scopeSql = hms_billing_scope_sql('i');

        $billedRows = hms_fetch_all(
            $con,
            'SELECT DATE(i.invoice_date) AS d, COUNT(*) AS invoice_count,
                    COALESCE(SUM(CASE WHEN i.status <> "Cancelled" THEN i.total_amount ELSE 0 END), 0) AS billed
             FROM invoices i
             WHERE DATE(i.invoice_date) BETWEEN ? AND ?' . $scopeSql . '
             GROUP BY DATE(i.invoice_date)',
            'ss',
            array($fromDate, $toDate)
        );
        $collectedRows = hms_fetch_all(
            $con,
            'SELECT DATE(py.paid_at) AS d, COUNT(*) AS tx_count, COALESCE(SUM(py.amount), 0) AS collected
             FROM payments py
             JOIN invoices i ON i.id = py.invoice_id
             WHERE DATE(py.paid_at) BETWEEN ? AND ?' . $scopeSql . '
             GROUP BY DATE(py.paid_at)',
            'ss',
            array($fromDate, $toDate)
        );

        $byDate = array();
        foreach ($billedRows as $row) {
            $byDate[$row['d']] = array('billed' => (float) $row['billed'], 'invoice_count' => (int) $row['invoice_count'], 'collected' => 0.0, 'tx_count' => 0);
        }
        foreach ($collectedRows as $row) {
            if (!isset($byDate[$row['d']])) {
                $byDate[$row['d']] = array('billed' => 0.0, 'invoice_count' => 0, 'collected' => 0.0, 'tx_count' => 0);
            }
            $byDate[$row['d']]['collected'] = (float) $row['collected'];
            $byDate[$row['d']]['tx_count'] = (int) $row['tx_count'];
        }

        /* Walk every day in the range so quiet days show as zero, not as gaps. */
        $days = array();
        $chartLabels = array();
        $chartBilled = array();
        $chartCollected = array();
        $cursor = new DateTime($fromDate);
        $end = new DateTime($toDate);
        $guard = 0;
        while ($cursor <= $end && $guard < 3660) {
            $key = $cursor->format('Y-m-d');
            $entry = isset($byDate[$key]) ? $byDate[$key] : array('billed' => 0.0, 'invoice_count' => 0, 'collected' => 0.0, 'tx_count' => 0);
            $entry['date'] = $key;
            $days[] = $entry;
            $chartLabels[] = $cursor->format('d M');
            $chartBilled[] = round($entry['billed'], 2);
            $chartCollected[] = round($entry['collected'], 2);
            $cursor->modify('+1 day');
            $guard++;
        }
        $days = array_reverse($days); /* newest first in the table, oldest first in the chart */

        $totalBilled = 0.0;
        $totalCollected = 0.0;
        $totalInvoices = 0;
        $totalTx = 0;
        foreach ($days as $day) {
            $totalBilled += $day['billed'];
            $totalCollected += $day['collected'];
            $totalInvoices += $day['invoice_count'];
            $totalTx += $day['tx_count'];
        }
        $bestDay = null;
        foreach ($days as $day) {
            if ($bestDay === null || $day['collected'] > $bestDay['collected']) {
                $bestDay = $day;
            }
        }

        $methodRows = hms_fetch_all(
            $con,
            'SELECT py.payment_method AS method, COUNT(*) AS tx_count, COALESCE(SUM(py.amount), 0) AS amount
             FROM payments py
             JOIN invoices i ON i.id = py.invoice_id
             WHERE DATE(py.paid_at) BETWEEN ? AND ?' . $scopeSql . '
             GROUP BY py.payment_method ORDER BY amount DESC',
            'ss',
            array($fromDate, $toDate)
        );

        $excelUrl = hms_billing_qs(array('format' => 'excel'));
        if (hms_get('format') === 'excel') {
            $columns = array(
                'date' => 'Date', 'invoice_count' => 'Invoices Raised', 'billed' => 'Amount Billed',
                'tx_count' => 'Payments Taken', 'collected' => 'Amount Collected', 'variance' => 'Billed - Collected',
            );
            $excelRows = array();
            foreach ($days as $day) {
                $excelRows[] = array(
                    'date' => date('d M Y', strtotime($day['date'])),
                    'invoice_count' => $day['invoice_count'],
                    'billed' => hms_money($day['billed']),
                    'tx_count' => $day['tx_count'],
                    'collected' => hms_money($day['collected']),
                    'variance' => hms_money($day['billed'] - $day['collected']),
                );
            }
            $excelRows[] = array(
                'date' => 'TOTAL', 'invoice_count' => $totalInvoices, 'billed' => hms_money($totalBilled),
                'tx_count' => $totalTx, 'collected' => hms_money($totalCollected),
                'variance' => hms_money($totalBilled - $totalCollected),
            );
            hms_report_excel('daily-collection-' . $fromDate . '-to-' . $toDate . '.xls',
                'Daily Collection Summary - ' . $fromDate . ' to ' . $toDate, $columns, $excelRows);
        }

        $defs = hms_billing_report_defs();
        hms_layout_header(hms_billing_title($defs['daily']['title']), $role, $active);
        hms_billing_styles();
        echo '<div class="hms-page-title"><div><h1>' . hms_e(hms_billing_title($defs['daily']['title'])) . '</h1>';
        echo '<p class="text-muted mb-0">' . hms_e($defs['daily']['desc']) . '</p></div></div>';

        hms_billing_scope_note();
        hms_billing_filter_bar($fromDate, $toDate);

        $dayCount = max(1, count($days));
        hms_billing_stat_cards(array(
            array('label' => 'Total Billed', 'value' => hms_money($totalBilled), 'hint' => $totalInvoices . ' invoice(s)'),
            array('label' => 'Total Collected', 'value' => hms_money($totalCollected), 'tone' => 'success', 'hint' => $totalTx . ' payment(s)'),
            array('label' => 'Daily Average Collected', 'value' => hms_money($totalCollected / $dayCount), 'hint' => $dayCount . ' day(s)'),
            array('label' => 'Best Day', 'value' => $bestDay && $bestDay['collected'] > 0 ? hms_money($bestDay['collected']) : '0.00',
                  'hint' => $bestDay && $bestDay['collected'] > 0 ? date('d M Y', strtotime($bestDay['date'])) : 'No collections'),
        ));

        hms_billing_brand_header(hms_billing_title($defs['daily']['title']), array(
            'Period' => date('d M Y', strtotime($fromDate)) . ' to ' . date('d M Y', strtotime($toDate)),
            'Total Billed' => hms_money($totalBilled),
            'Total Collected' => hms_money($totalCollected),
            'Difference' => hms_money($totalBilled - $totalCollected),
        ));

        echo '<div class="hms-card p-4 mb-4"><h2 class="h5 mb-3">Billed against Collected</h2>';
        echo '<canvas id="dailyCollectionChart" height="90"></canvas></div>';

        echo '<div class="row g-4"><div class="col-xl-8"><div class="hms-card p-4 h-100"><h2 class="h5 mb-3">Day by Day</h2>';
        echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0 bill-table">';
        echo '<thead><tr><th>Date</th><th class="num">Invoices</th><th class="num">Billed</th>'
            . '<th class="num">Payments</th><th class="num">Collected</th><th class="num">Difference</th></tr></thead><tbody>';
        if (!$days) {
            echo '<tr><td colspan="6" class="text-center text-muted py-4">No activity in this period.</td></tr>';
        }
        foreach ($days as $day) {
            $variance = $day['billed'] - $day['collected'];
            $quiet = ($day['invoice_count'] === 0 && $day['tx_count'] === 0);
            echo '<tr' . ($quiet ? ' class="text-muted"' : '') . '>';
            echo '<td class="fw-semibold">' . hms_e(date('D d M Y', strtotime($day['date']))) . '</td>';
            echo '<td class="num">' . hms_e($day['invoice_count']) . '</td>';
            echo '<td class="num">' . hms_e(hms_money($day['billed'])) . '</td>';
            echo '<td class="num">' . hms_e($day['tx_count']) . '</td>';
            echo '<td class="num text-success">' . hms_e(hms_money($day['collected'])) . '</td>';
            echo '<td class="num' . (abs($variance) >= 0.01 ? ' text-danger' : ' text-muted') . '">' . hms_e(hms_money($variance)) . '</td>';
            echo '</tr>';
        }
        echo '</tbody><tfoot><tr><td>Period total</td><td class="num">' . hms_e($totalInvoices) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalBilled)) . '</td>';
        echo '<td class="num">' . hms_e($totalTx) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalCollected)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalBilled - $totalCollected)) . '</td></tr></tfoot></table></div>';
        echo '<p class="text-muted small mt-3 mb-0">A difference is normal: an invoice raised near the end of the period may be paid after it, '
            . 'and a payment here may settle an invoice raised earlier. Use the Outstanding Balances report for the money actually still owed.</p>';
        echo '</div></div>';

        echo '<div class="col-xl-4"><div class="hms-card p-4 h-100"><h2 class="h5 mb-3">Collected by Method</h2>';
        echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0 bill-table">';
        echo '<thead><tr><th>Method</th><th class="num">Count</th><th class="num">Amount</th></tr></thead><tbody>';
        if (!$methodRows) {
            echo '<tr><td colspan="3" class="text-center text-muted py-4">No payments in this period.</td></tr>';
        }
        foreach ($methodRows as $row) {
            echo '<tr><td>' . hms_e($row['method']) . '</td><td class="num">' . hms_e($row['tx_count']) . '</td>';
            echo '<td class="num">' . hms_e(hms_money($row['amount'])) . '</td></tr>';
        }
        echo '</tbody><tfoot><tr><td>Total</td><td class="num">' . hms_e($totalTx) . '</td><td class="num">'
            . hms_e(hms_money($totalCollected)) . '</td></tr></tfoot></table></div></div></div></div>';

        echo '<div class="hms-card p-4 mt-4">';
        hms_billing_actions($excelUrl);
        echo '</div>';

        $script = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById("dailyCollectionChart"), {
    type: "bar",
    data: {
        labels: ' . json_encode($chartLabels) . ',
        datasets: [
            { label: "Billed", data: ' . json_encode($chartBilled) . ', backgroundColor: "rgba(15,138,126,0.55)", borderColor: "#0f8a7e", borderWidth: 1 },
            { label: "Collected", data: ' . json_encode($chartCollected) . ', backgroundColor: "rgba(18,104,60,0.55)", borderColor: "#12683c", borderWidth: 1 }
        ]
    },
    options: { responsive: true, plugins: { legend: { position: "bottom" } }, scales: { y: { beginAtZero: true } } }
});
</script>';
        hms_layout_footer($script);
    }

    /* ================================================================
     * 5. Billed Services Detail - what the money was charged for
     * ================================================================ */

    function hms_billing_report_services($con, $role, $active)
    {
        list($fromDate, $toDate) = hms_billing_range();
        $scope = hms_billing_scope();
        $category = hms_get('category', '');
        $categoryOptions = array('' => 'All categories');
        foreach (hms_billing_category_labels() as $key => $label) {
            $categoryOptions[$key] = $label;
        }
        if (!array_key_exists($category, $categoryOptions)) {
            $category = '';
        }
        /*
         * An "only" role has no category choice at all - the scope is the
         * category. An "except" role keeps the choice, minus the category it is
         * not entitled to, so it cannot pick its way back into that money.
         */
        if ($scope['mode'] === 'only') {
            $category = $scope['category'];
            $categoryOptions = array($scope['category'] => hms_billing_category_label($scope['category']));
        } elseif ($scope['mode'] === 'except') {
            unset($categoryOptions[$scope['category']]);
            if ($category === $scope['category']) {
                $category = '';
            }
        }

        $where = 'DATE(i.invoice_date) BETWEEN ? AND ? AND i.status <> "Cancelled"';
        $types = 'ss';
        $params = array($fromDate, $toDate);
        if ($category !== '') {
            $where .= ' AND ii.item_type = ?';
            $types .= 's';
            $params[] = $category;
        }
        $where .= hms_billing_scope_sql('i');

        $rows = hms_fetch_all(
            $con,
            'SELECT ii.item_type AS category, ii.description AS service,
                    COUNT(*) AS times_billed,
                    COALESCE(SUM(ii.quantity), 0) AS quantity,
                    COALESCE(SUM(ii.total_price), 0) AS billed,
                    COALESCE(SUM(CASE WHEN i.status = "Paid" THEN ii.total_price ELSE 0 END), 0) AS paid_amount,
                    COALESCE(SUM(CASE WHEN i.status = "Pending" THEN ii.total_price ELSE 0 END), 0) AS pending_amount
             FROM invoice_items ii
             JOIN invoices i ON i.id = ii.invoice_id
             WHERE ' . $where . '
             GROUP BY ii.item_type, ii.description
             ORDER BY billed DESC
             LIMIT 3000',
            $types,
            $params
        );

        $categoryTotals = array();
        $totalBilled = 0.0;
        $totalPaid = 0.0;
        $totalPending = 0.0;
        $totalQty = 0;
        $totalLines = 0;
        foreach ($rows as $row) {
            $key = $row['category'];
            if (!isset($categoryTotals[$key])) {
                $categoryTotals[$key] = array('billed' => 0.0, 'paid' => 0.0, 'services' => 0, 'times' => 0);
            }
            $categoryTotals[$key]['billed'] += (float) $row['billed'];
            $categoryTotals[$key]['paid'] += (float) $row['paid_amount'];
            $categoryTotals[$key]['services']++;
            $categoryTotals[$key]['times'] += (int) $row['times_billed'];
            $totalBilled += (float) $row['billed'];
            $totalPaid += (float) $row['paid_amount'];
            $totalPending += (float) $row['pending_amount'];
            $totalQty += (int) $row['quantity'];
            $totalLines += (int) $row['times_billed'];
        }
        arsort($categoryTotals);

        $excelUrl = hms_billing_qs(array('format' => 'excel'));
        if (hms_get('format') === 'excel') {
            $columns = array(
                'category' => 'Category', 'service' => 'Service', 'times_billed' => 'Times Billed',
                'quantity' => 'Quantity', 'billed' => 'Amount Billed', 'paid_amount' => 'Paid', 'pending_amount' => 'Pending',
            );
            $excelRows = array();
            foreach ($rows as $row) {
                $excelRows[] = array(
                    'category' => hms_billing_category_label($row['category']),
                    'service' => $row['service'],
                    'times_billed' => $row['times_billed'],
                    'quantity' => $row['quantity'],
                    'billed' => hms_money($row['billed']),
                    'paid_amount' => hms_money($row['paid_amount']),
                    'pending_amount' => hms_money($row['pending_amount']),
                );
            }
            $excelRows[] = array(
                'category' => 'TOTAL', 'service' => count($rows) . ' service(s)', 'times_billed' => $totalLines,
                'quantity' => $totalQty, 'billed' => hms_money($totalBilled),
                'paid_amount' => hms_money($totalPaid), 'pending_amount' => hms_money($totalPending),
            );
            hms_report_excel('billed-services-' . $fromDate . '-to-' . $toDate . '.xls',
                'Billed Services Detail - ' . $fromDate . ' to ' . $toDate, $columns, $excelRows);
        }

        $defs = hms_billing_report_defs();
        hms_layout_header(hms_billing_title($defs['services']['title']), $role, $active);
        hms_billing_styles();
        echo '<div class="hms-page-title"><div><h1>' . hms_e(hms_billing_title($defs['services']['title'])) . '</h1>';
        echo '<p class="text-muted mb-0">' . hms_e($defs['services']['desc']) . '</p></div></div>';

        hms_billing_scope_note();
        hms_billing_filter_bar($fromDate, $toDate, $scope['mode'] === 'only' ? array() : array(
            array('name' => 'category', 'label' => 'Service category', 'options' => $categoryOptions),
        ), true);

        hms_billing_stat_cards(array(
            array('label' => 'Total Billed', 'value' => hms_money($totalBilled), 'hint' => $totalLines . ' line(s)'),
            array('label' => 'Already Paid', 'value' => hms_money($totalPaid), 'tone' => 'success'),
            array('label' => 'Still Pending', 'value' => hms_money($totalPending), 'tone' => $totalPending > 0 ? 'warning' : 'success'),
            array('label' => 'Distinct Services', 'value' => count($rows)),
        ));

        hms_billing_brand_header(hms_billing_title($defs['services']['title']), array(
            'Period' => date('d M Y', strtotime($fromDate)) . ' to ' . date('d M Y', strtotime($toDate)),
            'Category Filter' => $category !== '' ? hms_billing_category_label($category) : 'All',
            'Total Billed' => hms_money($totalBilled),
            'Services' => count($rows),
        ));

        echo '<div class="hms-card p-4 mb-4"><h2 class="h5 mb-3">Summary by Category</h2>';
        echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0 bill-table">';
        echo '<thead><tr><th>Category</th><th class="num">Services</th><th class="num">Times Billed</th>'
            . '<th class="num">Amount Billed</th><th class="num">Paid</th><th class="num">Share</th></tr></thead><tbody>';
        if (!$categoryTotals) {
            echo '<tr><td colspan="6" class="text-center text-muted py-4">Nothing was billed in this period.</td></tr>';
        }
        foreach ($categoryTotals as $key => $totals) {
            $share = $totalBilled > 0 ? ($totals['billed'] / $totalBilled) * 100 : 0;
            echo '<tr><td class="fw-semibold">' . hms_e(hms_billing_category_label($key)) . '</td>';
            echo '<td class="num">' . hms_e($totals['services']) . '</td>';
            echo '<td class="num">' . hms_e($totals['times']) . '</td>';
            echo '<td class="num">' . hms_e(hms_money($totals['billed'])) . '</td>';
            echo '<td class="num text-success">' . hms_e(hms_money($totals['paid'])) . '</td>';
            echo '<td class="num text-muted">' . hms_e(number_format($share, 1)) . '%</td></tr>';
        }
        echo '</tbody><tfoot><tr><td>Total</td><td class="num">' . hms_e(count($rows)) . '</td>';
        echo '<td class="num">' . hms_e($totalLines) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalBilled)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalPaid)) . '</td>';
        echo '<td class="num">100%</td></tr></tfoot></table></div></div>';

        echo '<div class="hms-card p-4"><h2 class="h5 mb-3">Service by Service</h2>';
        echo '<div class="table-responsive"><table class="table table-hover align-middle mb-0 bill-table">';
        echo '<thead><tr><th>Category</th><th>Service</th><th class="num">Times Billed</th><th class="num">Qty</th>'
            . '<th class="num">Amount Billed</th><th class="num">Paid</th><th class="num">Pending</th></tr></thead><tbody>';
        if (!$rows) {
            echo '<tr><td colspan="7" class="text-center text-muted py-4">Nothing was billed in this period.</td></tr>';
        }
        foreach ($rows as $row) {
            echo '<tr><td><span class="badge text-bg-light border">' . hms_e(hms_billing_category_label($row['category'])) . '</span></td>';
            echo '<td class="fw-semibold">' . hms_e($row['service']) . '</td>';
            echo '<td class="num">' . hms_e($row['times_billed']) . '</td>';
            echo '<td class="num">' . hms_e($row['quantity']) . '</td>';
            echo '<td class="num fw-semibold">' . hms_e(hms_money($row['billed'])) . '</td>';
            echo '<td class="num text-success">' . hms_e(hms_money($row['paid_amount'])) . '</td>';
            echo '<td class="num' . ((float) $row['pending_amount'] > 0 ? ' text-danger' : ' text-muted') . '">' . hms_e(hms_money($row['pending_amount'])) . '</td></tr>';
        }
        echo '</tbody><tfoot><tr><td colspan="2">Period total</td>';
        echo '<td class="num">' . hms_e($totalLines) . '</td>';
        echo '<td class="num">' . hms_e($totalQty) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalBilled)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalPaid)) . '</td>';
        echo '<td class="num">' . hms_e(hms_money($totalPending)) . '</td></tr></tfoot></table></div>';
        hms_billing_actions($excelUrl);
        echo '</div>';
        hms_layout_footer();
    }

    /* ================================================================
     * The hub - one card per separate billing report
     * ================================================================ */

    function hms_billing_report_hub($con, $role, $active)
    {
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        $scopeSql = hms_billing_scope_sql('i');

        $todayCollected = (float) hms_scalar($con,
            'SELECT COALESCE(SUM(py.amount), 0) FROM payments py JOIN invoices i ON i.id = py.invoice_id
             WHERE DATE(py.paid_at) = ?' . $scopeSql, 's', array($today));
        $monthCollected = (float) hms_scalar($con,
            'SELECT COALESCE(SUM(py.amount), 0) FROM payments py JOIN invoices i ON i.id = py.invoice_id
             WHERE DATE(py.paid_at) BETWEEN ? AND ?' . $scopeSql, 'ss', array($monthStart, $today));
        $monthBilled = (float) hms_scalar($con,
            'SELECT COALESCE(SUM(i.total_amount), 0) FROM invoices i
             WHERE i.status <> "Cancelled" AND DATE(i.invoice_date) BETWEEN ? AND ?' . $scopeSql, 'ss', array($monthStart, $today));
        $outstanding = (float) hms_scalar(
            $con,
            'SELECT COALESCE(SUM(i.total_amount - COALESCE(pay.paid_amount, 0)), 0)
             FROM invoices i
             LEFT JOIN (SELECT invoice_id, SUM(amount) AS paid_amount FROM payments GROUP BY invoice_id) pay ON pay.invoice_id = i.id
             WHERE i.status <> "Cancelled" AND (i.total_amount - COALESCE(pay.paid_amount, 0)) > 0' . $scopeSql
        );

        hms_layout_header(hms_billing_title('Billing & Finance Reports'), $role, $active);
        hms_billing_styles();
        ?>
        <style>
            .report-hub-card{transition:.18s ease;border:1px solid #d3ebe4}
            .report-hub-card:hover{transform:translateY(-3px);box-shadow:0 18px 40px rgba(5,59,58,.12);border-color:#0f8a7e}
            .hms-stat-icon{width:48px;height:48px;border-radius:13px;background:#dff5ee;color:#0f8a7e;display:flex;align-items:center;justify-content:center;font-size:21px}
        </style>
        <div class="hms-page-title">
            <div>
                <h1><?php echo hms_e(hms_billing_title('Billing & Finance Reports')); ?></h1>
                <p class="text-muted mb-0"><?php
                $hubScope = hms_billing_scope();
                if ($hubScope['mode'] === 'only') {
                    echo 'Money reports for ' . hms_e(strtolower(hms_billing_category_label($hubScope['category']))) . ' billing.';
                } elseif ($hubScope['mode'] === 'except') {
                    echo 'Money reports for every counter except the ' . hms_e(strtolower(hms_billing_scope_name())) . '.';
                } else {
                    echo 'Every report the ' . hms_facility_word() . ' needs to account for its money.';
                }
                echo ' Each one filters to any date range and prints or exports to Excel.';
                ?></p>
            </div>
        </div>
        <?php
        hms_billing_scope_note();
        hms_billing_stat_cards(array(
            array('label' => 'Collected Today', 'value' => hms_money($todayCollected), 'tone' => 'success', 'hint' => date('d M Y')),
            array('label' => 'Billed This Month', 'value' => hms_money($monthBilled), 'hint' => date('F Y')),
            array('label' => 'Collected This Month', 'value' => hms_money($monthCollected), 'tone' => 'success', 'hint' => date('F Y')),
            array('label' => 'Outstanding (All Time)', 'value' => hms_money($outstanding), 'tone' => $outstanding > 0 ? 'danger' : 'success', 'hint' => 'Money still owed'),
        ));

        echo '<div class="row g-4">';
        foreach (hms_billing_report_defs() as $def) {
            echo '<div class="col-md-6 col-xl-4"><a href="' . hms_e($def['file']) . '" class="text-decoration-none">';
            echo '<div class="hms-card h-100 p-4 report-hub-card"><div class="d-flex align-items-center gap-3">';
            echo '<div class="hms-stat-icon"><i class="bi ' . hms_e($def['icon']) . '"></i></div>';
            echo '<div><h2 class="h5 mb-1">' . hms_e(hms_billing_title($def['title'])) . '</h2>';
            echo '<p class="text-muted mb-0 small">' . hms_e($def['card']) . '</p></div></div>';
            echo '<div class="mt-3 small fw-semibold text-primary">Open report <i class="bi bi-arrow-right ms-1"></i></div>';
            echo '</div></a></div>';
        }
        /* Admins also get the category-level revenue report that already exists. */
        if ($role === 'admin') {
            echo '<div class="col-md-6 col-xl-4"><a href="report-revenue.php" class="text-decoration-none">';
            echo '<div class="hms-card h-100 p-4 report-hub-card"><div class="d-flex align-items-center gap-3">';
            echo '<div class="hms-stat-icon"><i class="bi bi-cash-stack"></i></div>';
            echo '<div><h2 class="h5 mb-1">' . hms_e(hms_facility_word(true)) . ' Revenue</h2>';
            echo '<p class="text-muted mb-0 small">Total revenue by service category, with a daily trend</p></div></div>';
            echo '<div class="mt-3 small fw-semibold text-primary">Open report <i class="bi bi-arrow-right ms-1"></i></div>';
            echo '</div></a></div>';
        }
        echo '</div>';

        echo '<div class="hms-card p-4 mt-4"><h2 class="h5 mb-2">How these reports fit together</h2>';
        if ($hubScope['mode'] === 'only') {
            echo '<p class="text-muted mb-2">These reports cover '
                . hms_e(strtolower(hms_billing_category_label($hubScope['category'])))
                . ' invoices only, not the ' . hms_facility_word() . '-wide totals. Within that, the three money words mean exactly one thing:</p>';
        } elseif ($hubScope['mode'] === 'except') {
            echo '<p class="text-muted mb-2">These reports cover the ' . hms_facility_word() . '\'s money apart from '
                . hms_e(strtolower(hms_billing_category_label($hubScope['category'])))
                . ', which the ' . hms_e(strtolower(hms_billing_scope_name()))
                . ' accounts for in its own reports. Within that, the three money words mean exactly one thing:</p>';
        } else {
            echo '<p class="text-muted mb-2">All ' . hms_facility_word() . ' money - consultation, laboratory, imaging, procedures, ' . (hms_inpatient_enabled() ? 'admissions and ' : '') . 'pharmacy - is billed through one shared invoice trail, so these reports always agree with each other:</p>';
        }
        echo '<ul class="text-muted mb-0"><li><strong>Billed</strong> is what was invoiced. Cancelled invoices are never counted.</li>';
        echo '<li><strong>Collected</strong> is what was actually received against those invoices.</li>';
        echo '<li><strong>Outstanding</strong> is Billed minus Collected &mdash; the money still owed.</li></ul></div>';

        hms_layout_footer();
    }
}

if (!function_exists('hms_billing_name_sql')) {
    /*
     * Who an invoice was for. A clinical invoice names the patient; a
     * pharmacy counter sale has no patient and keeps the customer's name and
     * phone on the invoice itself (pharmacy edition). These keep every money
     * report showing the right person in either case.
     */
    function hms_billing_has_customer()
    {
        global $con;
        static $has = null;
        if ($has === null) {
            $has = $con && hms_column_exists($con, 'invoices', 'customer_name');
        }
        return $has;
    }

    function hms_billing_name_sql()
    {
        $patient = 'TRIM(CONCAT_WS(" ", p.first_name, p.middle_name, p.last_name))';
        return hms_billing_has_customer() ? 'COALESCE(NULLIF(' . $patient . ', ""), i.customer_name, "")' : $patient;
    }

    function hms_billing_ref_sql()
    {
        return hms_billing_has_customer() ? 'COALESCE(p.patient_number, i.customer_phone)' : 'p.patient_number';
    }

    /* Column headings: MRN / Patient, or Phone / Customer in the pharmacy edition. */
    function hms_billing_ref_label()
    {
        return (function_exists('hms_is_pharmacy') && hms_is_pharmacy()) ? 'Phone' : 'MRN';
    }

    function hms_billing_person_label()
    {
        return (function_exists('hms_is_pharmacy') && hms_is_pharmacy()) ? 'Customer' : 'Patient';
    }
}
