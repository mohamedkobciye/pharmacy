<?php
/**
 * Structured laboratory result templates.
 *
 * A result used to be two free-text boxes - one "result" and one "remarks" -
 * for every test in the catalogue, from a Full Blood Count with twenty
 * parameters down to a pregnancy test that is simply positive or negative.
 * Everything the hospital's own reporting forms carry (units, reference
 * ranges, the Low/Normal/High flag, the Negative/Positive wording) had to be
 * typed out by hand every single time, which is slow and easy to get wrong.
 *
 * A template describes how one test is reported:
 *
 *   - its parameters, in the order the hospital's form lists them
 *   - for a numeric parameter: the unit and the reference range
 *   - for a qualitative parameter: the exact answers allowed (Negative /
 *     Positive, or Non-Reactive / Reactive / Strong-Reactive) and which of
 *     them count as normal
 *   - for a narrative report (stool, high vaginal swab, blood film): a free
 *     text area, because those are written up in prose
 *
 * The flag is never typed. It is worked out from the value against the
 * reference range, exactly as the request forms specify: "the system has to
 * pick either Low, Normal or High based on the reference values given", and
 * "Normal value or Abnormal Value depending whether the test is Negative
 * (Normal) or Positive (Abnormal)".
 *
 * Everything is data, not code: the templates live in tables and can be
 * edited from the admin screen when a reference range changes.
 *
 * Backwards compatibility: whatever is entered is also written back into
 * lab_results.result_value as readable text, so the doctor's screens, the
 * lab reports and anything else already reading that column keep working
 * without being touched.
 */

if (!defined('HMS_LAB_TEMPLATES_LOADED')) {
    define('HMS_LAB_TEMPLATES_LOADED', true);

    /* ------------------------------------------------------------------
     * Reading templates
     * ------------------------------------------------------------------ */

    function hms_lab_template_for_test($con, $testId)
    {
        $testId = (int) $testId;
        if ($testId <= 0 || !hms_table_exists($con, 'lab_result_templates')) {
            return null;
        }
        if (!hms_column_exists($con, 'lab_tests', 'template_id')) {
            return null;
        }

        return hms_fetch_one(
            $con,
            'SELECT tpl.* FROM lab_tests t
             JOIN lab_result_templates tpl ON tpl.id = t.template_id
             WHERE t.id = ? AND tpl.status = "Active"
             LIMIT 1',
            'i',
            array($testId)
        );
    }

    function hms_lab_template_params($con, $templateId)
    {
        if (!hms_table_exists($con, 'lab_result_params')) {
            return array();
        }

        return hms_fetch_all(
            $con,
            'SELECT * FROM lab_result_params WHERE template_id = ? AND status = "Active" ORDER BY sort_order, id',
            'i',
            array((int) $templateId)
        );
    }

    /* The extra reference tables the forms carry - BhCG by gestational age,
       FSH/LH/Progesterone by cycle phase. Shown beside the entry form so the
       technician does not have to look them up on paper. */
    function hms_lab_template_reference_rows($con, $templateId)
    {
        if (!hms_table_exists($con, 'lab_result_reference_rows')) {
            return array();
        }

        return hms_fetch_all(
            $con,
            'SELECT * FROM lab_result_reference_rows WHERE template_id = ? ORDER BY sort_order, id',
            'i',
            array((int) $templateId)
        );
    }

    function hms_lab_saved_values($con, $requestId)
    {
        if (!hms_table_exists($con, 'lab_result_values')) {
            return array();
        }

        return hms_fetch_all(
            $con,
            'SELECT * FROM lab_result_values WHERE lab_request_id = ? ORDER BY sort_order, id',
            'i',
            array((int) $requestId)
        );
    }

    /* ------------------------------------------------------------------
     * The flag
     * ------------------------------------------------------------------ */

    function hms_lab_option_list($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return array();
        }
        $parts = array_map('trim', explode('|', $raw));

        return array_values(array_filter($parts, 'strlen'));
    }

    /**
     * Work out the flag for one entered value.
     *
     * Numeric parameters are compared against the reference range and come
     * back Low, Normal or High. Qualitative parameters come back Normal or
     * Abnormal depending on which answers the template marks as normal.
     * Anything the template cannot judge - a narrative, a numeric parameter
     * with no range on file yet, a value typed as text - comes back empty
     * rather than guessing.
     */
    function hms_lab_flag_for($param, $value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }

        $type = isset($param['value_type']) ? $param['value_type'] : 'text';

        if ($type === 'option') {
            $normal = array_map('strtolower', hms_lab_option_list(isset($param['normal_options']) ? $param['normal_options'] : ''));
            if (!$normal) {
                return '';
            }

            return in_array(strtolower($value), $normal, true) ? 'Normal' : 'Abnormal';
        }

        if ($type === 'numeric') {
            $numeric = str_replace(array(',', ' '), '', $value);
            /* Results are sometimes written "<0.5" or ">1000" - the sign is
               the answer, so treat it as being outside the range. */
            if (preg_match('/^<\s*(-?\d+(\.\d+)?)$/', $numeric, $m)) {
                $numeric = $m[1];
                if (isset($param['ref_low']) && $param['ref_low'] !== null && $param['ref_low'] !== '') {
                    return ((float) $m[1] <= (float) $param['ref_low']) ? 'Low' : 'Normal';
                }
            }
            if (preg_match('/^>\s*(-?\d+(\.\d+)?)$/', $numeric, $m)) {
                $numeric = $m[1];
                if (isset($param['ref_high']) && $param['ref_high'] !== null && $param['ref_high'] !== '') {
                    return ((float) $m[1] >= (float) $param['ref_high']) ? 'High' : 'Normal';
                }
            }
            if (!is_numeric($numeric)) {
                return '';
            }

            $hasLow = isset($param['ref_low']) && $param['ref_low'] !== null && $param['ref_low'] !== '';
            $hasHigh = isset($param['ref_high']) && $param['ref_high'] !== null && $param['ref_high'] !== '';
            if (!$hasLow && !$hasHigh) {
                return '';
            }

            $numeric = (float) $numeric;
            if ($hasLow && $numeric < (float) $param['ref_low']) {
                return 'Low';
            }
            if ($hasHigh && $numeric > (float) $param['ref_high']) {
                return 'High';
            }

            return 'Normal';
        }

        return '';
    }

    /* How the reference range reads on screen and on the printed report. */
    function hms_lab_range_text($param)
    {
        if (!empty($param['ref_text'])) {
            return $param['ref_text'];
        }

        $low = isset($param['ref_low']) ? $param['ref_low'] : null;
        $high = isset($param['ref_high']) ? $param['ref_high'] : null;
        $hasLow = ($low !== null && $low !== '');
        $hasHigh = ($high !== null && $high !== '');

        if ($hasLow && $hasHigh) {
            return hms_lab_trim_number($low) . ' - ' . hms_lab_trim_number($high);
        }
        if ($hasHigh) {
            return 'Up to ' . hms_lab_trim_number($high);
        }
        if ($hasLow) {
            return 'From ' . hms_lab_trim_number($low);
        }

        if (isset($param['value_type']) && $param['value_type'] === 'option') {
            $normal = hms_lab_option_list(isset($param['normal_options']) ? $param['normal_options'] : '');

            return $normal ? implode(' / ', $normal) : '';
        }

        return '';
    }

    /* 13.0000 -> 13.0, 150.0000 -> 150 : the stored decimal without the
       trailing zeros the column adds. */
    function hms_lab_trim_number($value)
    {
        if ($value === null || $value === '') {
            return '';
        }
        $text = rtrim(rtrim(number_format((float) $value, 4, '.', ''), '0'), '.');

        return $text === '' ? '0' : $text;
    }

    function hms_lab_flag_badge($flag)
    {
        $flag = trim((string) $flag);
        if ($flag === '') {
            return '<span class="text-muted">&mdash;</span>';
        }
        $class = 'bg-success-subtle text-success-emphasis';
        if ($flag === 'Low') {
            $class = 'bg-warning-subtle text-warning-emphasis';
        } elseif ($flag === 'High' || $flag === 'Abnormal') {
            $class = 'bg-danger-subtle text-danger-emphasis';
        }

        return '<span class="badge ' . $class . '">' . hms_e($flag) . '</span>';
    }

    /* ------------------------------------------------------------------
     * Saving
     * ------------------------------------------------------------------ */

    /**
     * Store one request's parameter values and return the readable summary
     * that goes into lab_results.result_value.
     *
     * Each row keeps its own copy of the parameter name, unit and reference
     * range. A result is a clinical record: it has to keep reading the way it
     * read on the day it was reported, even if the template is edited later.
     */
    function hms_lab_save_result_values($con, $requestId, $template, $posted)
    {
        $requestId = (int) $requestId;
        if ($requestId <= 0 || !$template || !hms_table_exists($con, 'lab_result_values')) {
            return '';
        }

        $params = hms_lab_template_params($con, (int) $template['id']);
        if (!$params) {
            return '';
        }

        hms_execute($con, 'DELETE FROM lab_result_values WHERE lab_request_id = ?', 'i', array($requestId));

        $lines = array();
        $order = 0;
        foreach ($params as $param) {
            $key = 'p_' . (int) $param['id'];
            $value = isset($posted[$key]) ? trim((string) $posted[$key]) : '';
            if ($value === '') {
                continue;
            }

            $flag = hms_lab_flag_for($param, $value);
            $range = hms_lab_range_text($param);
            $unit = isset($param['unit']) ? (string) $param['unit'] : '';
            $order++;

            hms_execute(
                $con,
                'INSERT INTO lab_result_values(lab_request_id, param_id, section, param_name, value_type, value, flag, unit, ref_text, sort_order)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'iisssssssi',
                array(
                    $requestId,
                    (int) $param['id'],
                    (string) $param['section'],
                    (string) $param['name'],
                    (string) $param['value_type'],
                    $value,
                    $flag,
                    $unit,
                    $range,
                    $order
                )
            );

            $line = $param['name'] . ': ' . $value;
            if ($unit !== '') {
                $line .= ' ' . $unit;
            }
            if ($flag !== '') {
                $line .= ' [' . $flag . ']';
            }
            if ($range !== '') {
                $line .= ' (ref ' . $range . ')';
            }
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    /* Did the technician actually fill anything in? Used to decide whether a
       submitted template counts as a result at all. */
    function hms_lab_posted_has_value($con, $template, $posted)
    {
        foreach (hms_lab_template_params($con, (int) $template['id']) as $param) {
            if (trim((string) (isset($posted['p_' . (int) $param['id']]) ? $posted['p_' . (int) $param['id']] : '')) !== '') {
                return true;
            }
        }

        return false;
    }

    /* ------------------------------------------------------------------
     * Rendering
     * ------------------------------------------------------------------ */

    /**
     * The entry form: one row per parameter, with the reference range and
     * unit shown beside the box so the technician can see immediately whether
     * a value is out of range. The flag itself is filled in on save, and
     * previewed live in the browser.
     */
    function hms_lab_render_result_form($con, $template, $requestId, $idPrefix = '')
    {
        $params = hms_lab_template_params($con, (int) $template['id']);
        if (!$params) {
            return;
        }

        $saved = array();
        foreach (hms_lab_saved_values($con, $requestId) as $row) {
            if (!empty($row['param_id'])) {
                $saved[(int) $row['param_id']] = $row;
            }
        }

        $sections = array();
        foreach ($params as $param) {
            $sections[(string) $param['section']][] = $param;
        }
        ?>
        <div class="lab-template" data-lab-template>
            <?php if (!empty($template['specimen'])) { ?>
                <div class="small text-muted mb-2"><strong>Specimen:</strong> <?php echo hms_e($template['specimen']); ?></div>
            <?php } ?>
            <?php if (!empty($template['result_note'])) { ?>
                <div class="alert alert-light border py-2 small mb-3"><?php echo hms_e($template['result_note']); ?></div>
            <?php } ?>

            <?php foreach ($sections as $sectionName => $sectionParams) { ?>
                <?php if ($sectionName !== '') { ?>
                    <h6 class="text-uppercase text-muted small mt-3 mb-2"><?php echo hms_e($sectionName); ?></h6>
                <?php } ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-2">
                        <thead>
                        <tr>
                            <th style="min-width:190px;">Parameter</th>
                            <th style="min-width:150px;">Result</th>
                            <th style="width:110px;">Flag</th>
                            <th>Reference</th>
                            <th style="width:110px;">Units</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($sectionParams as $param) {
                            $pid = (int) $param['id'];
                            $value = isset($saved[$pid]) ? $saved[$pid]['value'] : '';
                            $flag = isset($saved[$pid]) ? $saved[$pid]['flag'] : '';
                            $range = hms_lab_range_text($param);
                            $field = $idPrefix . 'p_' . $pid;
                            ?>
                            <tr data-param-row
                                data-type="<?php echo hms_e($param['value_type']); ?>"
                                data-low="<?php echo hms_e($param['ref_low']); ?>"
                                data-high="<?php echo hms_e($param['ref_high']); ?>"
                                data-normal="<?php echo hms_e($param['normal_options']); ?>">
                                <td><?php echo hms_e($param['name']); ?></td>
                                <td>
                                    <?php if ($param['value_type'] === 'option') {
                                        $options = hms_lab_option_list($param['options']);
                                        ?>
                                        <select name="p_<?php echo $pid; ?>" id="<?php echo hms_e($field); ?>" class="form-select form-select-sm" data-param-input>
                                            <option value="">Not done</option>
                                            <?php foreach ($options as $option) { ?>
                                                <option value="<?php echo hms_e($option); ?>" <?php echo ($value === $option) ? 'selected' : ''; ?>>
                                                    <?php echo hms_e($option); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    <?php } elseif ($param['value_type'] === 'text') { ?>
                                        <textarea name="p_<?php echo $pid; ?>" id="<?php echo hms_e($field); ?>" rows="3"
                                                  class="form-control form-control-sm" data-param-input><?php echo hms_e($value); ?></textarea>
                                    <?php } else { ?>
                                        <input type="text" inputmode="decimal" name="p_<?php echo $pid; ?>" id="<?php echo hms_e($field); ?>"
                                               class="form-control form-control-sm" value="<?php echo hms_e($value); ?>" data-param-input>
                                    <?php } ?>
                                </td>
                                <td data-flag-cell><?php echo hms_lab_flag_badge($flag); ?></td>
                                <td class="small text-muted"><?php echo $range !== '' ? hms_e($range) : '&mdash;'; ?></td>
                                <td class="small text-muted"><?php echo !empty($param['unit']) ? hms_e($param['unit']) : '&mdash;'; ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>

            <?php hms_lab_render_reference_tables($con, $template); ?>
        </div>
        <?php
    }

    /* The paper form's own reference tables, shown read-only. */
    function hms_lab_render_reference_tables($con, $template)
    {
        $rows = hms_lab_template_reference_rows($con, (int) $template['id']);
        if (!$rows) {
            return;
        }
        ?>
        <details class="mt-2">
            <summary class="small text-primary" style="cursor:pointer;">
                <?php echo hms_e(!empty($template['reference_title']) ? $template['reference_title'] : 'Reference values'); ?>
            </summary>
            <div class="table-responsive mt-2">
                <table class="table table-sm table-bordered small mb-0">
                    <?php foreach ($rows as $row) {
                        $cells = array($row['c1'], $row['c2'], $row['c3'], $row['c4']);
                        $tag = !empty($row['is_heading']) ? 'th' : 'td';
                        ?>
                        <tr>
                            <?php foreach ($cells as $cell) {
                                if ($cell === null || $cell === '') { continue; }
                                echo '<' . $tag . '>' . hms_e($cell) . '</' . $tag . '>';
                            } ?>
                        </tr>
                    <?php } ?>
                </table>
            </div>
        </details>
        <?php
    }

    /**
     * Read-only view of a saved structured result - used on the doctor's
     * screens and on the printed report. Returns false when the request has
     * no structured values, so the caller can fall back to the free-text
     * result it has always shown.
     */
    function hms_lab_render_result_table($con, $requestId, $compact = false)
    {
        $values = hms_lab_saved_values($con, $requestId);
        if (!$values) {
            return false;
        }

        $sections = array();
        foreach ($values as $row) {
            $sections[(string) $row['section']][] = $row;
        }
        ?>
        <div class="lab-result-view">
            <?php foreach ($sections as $sectionName => $rows) { ?>
                <?php if ($sectionName !== '') { ?>
                    <h6 class="text-uppercase text-muted small mt-3 mb-1"><?php echo hms_e($sectionName); ?></h6>
                <?php } ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-2">
                        <thead>
                        <tr>
                            <th>Parameter</th>
                            <th>Result</th>
                            <th>Flag</th>
                            <th>Reference</th>
                            <th>Units</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $row) { ?>
                            <tr>
                                <td><?php echo hms_e($row['param_name']); ?></td>
                                <td class="fw-semibold" style="white-space:pre-wrap;"><?php echo hms_e($row['value']); ?></td>
                                <td><?php echo hms_lab_flag_badge($row['flag']); ?></td>
                                <td class="small text-muted"><?php echo $row['ref_text'] !== '' ? hms_e($row['ref_text']) : '&mdash;'; ?></td>
                                <td class="small text-muted"><?php echo $row['unit'] !== '' ? hms_e($row['unit']) : '&mdash;'; ?></td>
                            </tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </div>
        <?php

        return true;
    }

    /* ------------------------------------------------------------------
     * Printing
     *
     * The hospital's own paper forms (Full Blood Count, the generic
     * "Laboratory Request Form" panels, Urinalysis, Stool) all share the
     * same shape: a title, a patient/specimen details block, a table of
     * what was tested against its reference range, a comment box and a
     * sign-off line. hms_lab_render_print_sheet() reproduces that shape
     * for one test's result using the same structured values the entry
     * screen already saved, so what comes out of the printer reads like
     * the forms the laboratory used before - whether the test has a
     * structured template or is still one of the free-text ones.
     * ------------------------------------------------------------------ */

    function hms_lab_print_styles()
    {
        ?>
        <style>
            .lab-print-sheet { background: #fff; }
            .lab-print-sheet + .lab-print-sheet { margin-top: 24px; }
            .lab-print-title { text-align: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 2px solid #127c8a; }
            .lab-print-title h2 { font-size: 19px; font-weight: 700; margin: 0; text-transform: uppercase; color: #053b3a; }
            .lab-print-title .sub { font-size: 13px; color: #52606d; margin-top: 3px; }
            .lab-print-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2px 28px; border: 1px solid #d9e2ec; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; font-size: 13px; }
            .lab-print-grid div { display: flex; justify-content: space-between; gap: 10px; border-bottom: 1px dotted #e2e8f0; padding: 3px 0; }
            .lab-print-grid div span:first-child { color: #667085; }
            .lab-print-grid div span:last-child { font-weight: 600; color: #1f2937; text-align: right; }
            .lab-print-comment { border: 1px solid #d9e2ec; border-radius: 8px; padding: 10px 14px; margin-top: 14px; font-size: 13px; min-height: 46px; white-space: pre-wrap; }
            .lab-print-sign { display: flex; flex-wrap: wrap; gap: 22px; margin-top: 26px; padding-top: 14px; border-top: 1px solid #d9e2ec; font-size: 13px; }
            .lab-print-sign > div { flex: 1; min-width: 150px; white-space: nowrap; }
            .lab-print-sign .line { display: inline-block; border-bottom: 1px solid #667085; min-width: 130px; margin-left: 6px; }
            @media print {
                .lab-print-sheet { break-inside: avoid; page-break-after: always; }
                .lab-print-sheet:last-child { page-break-after: auto; }
            }
        </style>
        <?php
    }

    /**
     * $request carries the joined fields a print sheet needs: id, request_no,
     * patient_name, patient_number, age, gender, phone, doctorName, test_name,
     * modality, sample_type, requested_at, sample_collected_at,
     * result_entered_at, approved_at, status, result_value, remarks and
     * (when known) visit_number. $template is the row from
     * hms_lab_template_for_test(), or null for a free-text test.
     */
    function hms_lab_render_print_sheet($con, $request, $template = null)
    {
        $title = (!empty($template['name'])) ? $template['name'] : (isset($request['test_name']) ? $request['test_name'] : 'Laboratory Result');
        $reported = !empty($request['approved_at']) ? $request['approved_at'] : (isset($request['result_entered_at']) ? $request['result_entered_at'] : '');
        $specimen = !empty($request['sample_type']) ? $request['sample_type'] : (!empty($template['specimen']) ? $template['specimen'] : '');
        ?>
        <div class="hms-card p-4 lab-print-sheet">
            <div class="lab-print-title">
                <h2><?php echo hms_e($title); ?></h2>
                <div class="sub">Laboratory Report &mdash; <?php echo hms_e(isset($request['request_no']) ? $request['request_no'] : ''); ?></div>
            </div>

            <div class="lab-print-grid">
                <div><span>Patient Name</span><span><?php echo hms_e(trim((string) $request['patient_name'])); ?></span></div>
                <div><span>Lab Reference No</span><span><?php echo hms_e(isset($request['request_no']) ? $request['request_no'] : '&mdash;'); ?></span></div>
                <div><span>Hospital No (MRN)</span><span><?php echo hms_e($request['patient_number']); ?></span></div>
                <div><span>Visit No</span><span><?php echo hms_e(!empty($request['visit_number']) ? $request['visit_number'] : '&mdash;'); ?></span></div>
                <div><span>Age / Gender</span><span><?php echo hms_e($request['age']); ?> / <?php echo hms_e($request['gender']); ?></span></div>
                <div><span>Requesting Doctor</span><span><?php echo hms_e(!empty($request['doctorName']) ? $request['doctorName'] : 'Not assigned'); ?></span></div>
                <div><span>Specimen</span><span><?php echo hms_e($specimen !== '' ? $specimen : '&mdash;'); ?></span></div>
                <div><span>Date &amp; Time Requested</span><span><?php echo hms_e(!empty($request['requested_at']) ? date('d M Y H:i', strtotime($request['requested_at'])) : '&mdash;'); ?></span></div>
                <div><span>Date &amp; Time Collected</span><span><?php echo hms_e(!empty($request['sample_collected_at']) ? date('d M Y H:i', strtotime($request['sample_collected_at'])) : '&mdash;'); ?></span></div>
                <div><span>Date &amp; Time Reported</span><span><?php echo hms_e($reported !== '' ? date('d M Y H:i', strtotime($reported)) : '&mdash;'); ?></span></div>
            </div>

            <?php
            $hadStructured = hms_lab_render_result_table($con, (int) $request['id']);
            if (!$hadStructured) {
                $resultText = (isset($request['result_value']) && $request['result_value'] !== '' && $request['result_value'] !== '—')
                    ? $request['result_value']
                    : 'Pending';
                ?>
                <table class="table table-sm table-bordered mb-0">
                    <thead><tr><th style="width:240px;">Test</th><th>Result</th></tr></thead>
                    <tbody>
                        <tr>
                            <td><?php echo hms_e(isset($request['test_name']) ? $request['test_name'] : ''); ?></td>
                            <td style="white-space:pre-wrap;"><?php echo hms_e($resultText); ?></td>
                        </tr>
                    </tbody>
                </table>
            <?php } ?>

            <div class="lab-print-comment">
                <strong>Comment / Interpretation:</strong><br>
                <?php echo !empty($request['remarks']) ? nl2br(hms_e($request['remarks'])) : '<span class="text-muted">&mdash;</span>'; ?>
            </div>

            <div class="lab-print-sign">
                <div>Test Done By:<span class="line">&nbsp;</span></div>
                <div>Sign:<span class="line">&nbsp;</span></div>
                <div>Date:<span class="line">&nbsp;</span></div>
                <div>Time:<span class="line">&nbsp;</span></div>
            </div>
        </div>
        <?php
    }

    /* How many entered values sit outside their reference range - the short
       summary a doctor scanning a worklist actually wants. */
    function hms_lab_abnormal_count($con, $requestId)
    {
        if (!hms_table_exists($con, 'lab_result_values')) {
            return 0;
        }

        return (int) hms_scalar(
            $con,
            'SELECT COUNT(*) FROM lab_result_values WHERE lab_request_id = ? AND flag IN ("Low", "High", "Abnormal")',
            'i',
            array((int) $requestId)
        );
    }

    /**
     * The live flag preview. Repeats the same rules as hms_lab_flag_for() in
     * the browser so the technician sees Low/High as they type; the value
     * stored is always the one the server works out on save.
     */
    function hms_lab_template_script()
    {
        ?>
        <script>
        (function () {
            function badge(flag) {
                if (!flag) return '<span class="text-muted">&mdash;</span>';
                var cls = 'bg-success-subtle text-success-emphasis';
                if (flag === 'Low') cls = 'bg-warning-subtle text-warning-emphasis';
                else if (flag === 'High' || flag === 'Abnormal') cls = 'bg-danger-subtle text-danger-emphasis';
                return '<span class="badge ' + cls + '">' + flag + '</span>';
            }

            function flagFor(row, raw) {
                var value = (raw || '').trim();
                if (!value) return '';
                var type = row.getAttribute('data-type');

                if (type === 'option') {
                    var normal = (row.getAttribute('data-normal') || '').split('|')
                        .map(function (s) { return s.trim().toLowerCase(); })
                        .filter(function (s) { return s.length; });
                    if (!normal.length) return '';
                    return normal.indexOf(value.toLowerCase()) !== -1 ? 'Normal' : 'Abnormal';
                }

                if (type !== 'numeric') return '';

                var low = row.getAttribute('data-low');
                var high = row.getAttribute('data-high');
                var hasLow = low !== null && low !== '';
                var hasHigh = high !== null && high !== '';
                if (!hasLow && !hasHigh) return '';

                var cleaned = value.replace(/[, ]/g, '');
                var lt = cleaned.match(/^<\s*(-?\d+(\.\d+)?)$/);
                if (lt) return (hasLow && parseFloat(lt[1]) <= parseFloat(low)) ? 'Low' : 'Normal';
                var gt = cleaned.match(/^>\s*(-?\d+(\.\d+)?)$/);
                if (gt) return (hasHigh && parseFloat(gt[1]) >= parseFloat(high)) ? 'High' : 'Normal';

                var num = parseFloat(cleaned);
                if (isNaN(num) || !/^-?\d*\.?\d+$/.test(cleaned)) return '';
                if (hasLow && num < parseFloat(low)) return 'Low';
                if (hasHigh && num > parseFloat(high)) return 'High';
                return 'Normal';
            }

            function refresh(input) {
                var row = input.closest('[data-param-row]');
                if (!row) return;
                var cell = row.querySelector('[data-flag-cell]');
                if (cell) cell.innerHTML = badge(flagFor(row, input.value));
            }

            document.addEventListener('input', function (e) {
                if (e.target.matches('[data-param-input]')) refresh(e.target);
            });
            document.addEventListener('change', function (e) {
                if (e.target.matches('[data-param-input]')) refresh(e.target);
            });
        })();
        </script>
        <?php
    }

    /* ------------------------------------------------------------------
     * Browsing the catalogue by category
     *
     * The laboratory works in disciplines - haematology, biochemistry,
     * parasitology, kidney function - not in one flat list of two hundred
     * tests. These helpers give the worklist, the catalogue and the doctor's
     * ordering screen the same set of category cards, so a category means
     * the same thing wherever it is used, and the four the hospital asked
     * for lead the list.
     * ------------------------------------------------------------------ */

    function hms_lab_categories($con, $modality = 'Laboratory')
    {
        if (!hms_table_exists($con, 'lab_categories')) {
            return array();
        }

        return hms_fetch_all(
            $con,
            'SELECT lc.id, lc.name, lc.description, COUNT(lt.id) AS test_count
             FROM lab_categories lc
             LEFT JOIN lab_tests lt ON lt.category_id = lc.id AND lt.status = "Active" AND lt.modality = ?
             WHERE lc.status = "Active"
             GROUP BY lc.id, lc.name, lc.description
             HAVING test_count > 0
             ORDER BY CASE WHEN lc.sort_order BETWEEN 1 AND 9 THEN 0 ELSE 1 END,
                      CASE WHEN lc.sort_order BETWEEN 1 AND 9 THEN lc.sort_order ELSE 0 END,
                      lc.name',
            's',
            array($modality)
        );
    }

    /* An icon per discipline. Falls back to a neutral one, so a category the
       hospital adds later still looks right without a code change. */
    function hms_lab_category_icon($name)
    {
        $name = strtolower((string) $name);
        $icons = array(
            'haemat' => 'bi-droplet-half',
            'hemat' => 'bi-droplet-half',
            'blood' => 'bi-droplet-half',
            'biochem' => 'bi-thermometer-half',
            'chemistry' => 'bi-thermometer-half',
            'parasit' => 'bi-bug',
            'kidney' => 'bi-water',
            'renal' => 'bi-water',
            'serolog' => 'bi-shield-plus',
            'immuno' => 'bi-shield-plus',
            'microbio' => 'bi-virus',
            'urinal' => 'bi-moisture',
            'coagul' => 'bi-activity'
        );
        foreach ($icons as $needle => $icon) {
            if (strpos($name, $needle) !== false) {
                return $icon;
            }
        }

        return 'bi-clipboard2-pulse';
    }

    /**
     * The category cards. $baseUrl is the page they link back to; the chosen
     * category comes back as ?category=<id>, and "All tests" clears it.
     */
    function hms_lab_render_category_cards($con, $baseUrl, $activeId = 0, $modality = 'Laboratory', $extraQuery = array())
    {
        $categories = hms_lab_categories($con, $modality);
        if (!$categories) {
            return;
        }

        $link = function ($categoryId) use ($baseUrl, $extraQuery) {
            $query = $extraQuery;
            if ($categoryId > 0) {
                $query['category'] = $categoryId;
            } else {
                unset($query['category']);
            }

            return $baseUrl . ($query ? '?' . http_build_query($query) : '');
        };

        $total = 0;
        foreach ($categories as $category) {
            $total += (int) $category['test_count'];
        }
        $activeId = (int) $activeId;
        ?>
        <div class="row g-2 mb-3 lab-category-cards">
            <div class="col-6 col-md-4 col-xl-3">
                <a class="hms-card p-3 h-100 text-decoration-none d-block <?php echo $activeId === 0 ? 'border-primary border-2' : ''; ?>"
                   href="<?php echo hms_e($link(0)); ?>">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-grid-3x3-gap fs-5 text-primary"></i>
                        <div>
                            <div class="fw-semibold">All tests</div>
                            <div class="small text-muted"><?php echo (int) $total; ?> tests</div>
                        </div>
                    </div>
                </a>
            </div>
            <?php foreach ($categories as $category) {
                $isActive = ($activeId === (int) $category['id']);
                ?>
                <div class="col-6 col-md-4 col-xl-3">
                    <a class="hms-card p-3 h-100 text-decoration-none d-block <?php echo $isActive ? 'border-primary border-2' : ''; ?>"
                       href="<?php echo hms_e($link((int) $category['id'])); ?>">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi <?php echo hms_e(hms_lab_category_icon($category['name'])); ?> fs-5 text-primary"></i>
                            <div>
                                <div class="fw-semibold"><?php echo hms_e($category['name']); ?></div>
                                <div class="small text-muted"><?php echo (int) $category['test_count']; ?> tests</div>
                            </div>
                        </div>
                    </a>
                </div>
            <?php } ?>
        </div>
        <?php
    }

    function hms_lab_category_name($con, $categoryId)
    {
        $categoryId = (int) $categoryId;
        if ($categoryId <= 0) {
            return '';
        }
        $row = hms_fetch_one($con, 'SELECT name FROM lab_categories WHERE id = ?', 'i', array($categoryId));

        return $row ? $row['name'] : '';
    }
}
