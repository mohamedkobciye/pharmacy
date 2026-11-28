<?php
/**
 * Printable Initial Assessment and Doctor's Plan of Care, laid out like the
 * hospital's paper original. Shared by the doctor and nurse print pages.
 *
 * Expects $ctx (from hms_assessment_context) and $backUrl in scope.
 */

$ia = $ctx;
$iaPatient = $ia['patient'];
$iaAdm = $ia['admission'];
$iaSections = hms_assessment_sections();
$iaAssetBase = rtrim(dirname(rtrim(hms_base_url(), '/')), '/');
$iaGcs = ($ia['gcs_total'] !== null && $ia['gcs_total'] !== '') ? (int) $ia['gcs_total'] : null;

if (!function_exists('iap_val')) {
    /** A field's value on a dotted rule, the way the paper reads. */
    function iap_val($name, $meta, $value, $gcs = null)
    {
        if ($meta['type'] === 'check') {
            return '<span class="cb">' . hms_e($meta['label']) . ':<span class="box' . (!empty($value) ? ' on' : '') . '"></span></span>';
        }
        if ($meta['type'] === 'score') {
            $text = $gcs !== null ? (string) $gcs : '';
        } else {
            $text = trim((string) $value);
            if ($meta['type'] === 'date' && $text !== '' && strtotime($text)) {
                $text = date('d/m/Y', strtotime($text));
            }
            if ($meta['type'] === 'time' && $text !== '') {
                $text = substr($text, 0, 5);
            }
        }
        $unit = isset($meta['unit']) ? ' ' . hms_e($meta['unit']) : '';
        return '<span class="f"><span class="lbl">' . hms_e($meta['label']) . ':</span>'
            . '<span class="v">' . ($text === '' ? '&nbsp;' : nl2br(hms_e($text))) . '</span>' . $unit . '</span>';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Initial Assessment — <?php echo hms_e($iaPatient['patient_number'] ?? ''); ?></title>
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #eef2f7; margin: 0; padding: 20px; font-size: 11.5px; line-height: 1.5; }
    .sheet { background: #fff; max-width: 820px; margin: 0 auto 18px; padding: 28px 34px; box-shadow: 0 8px 26px rgba(0,0,0,.09); }
    .hdr { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 12px; }
    .hdr img { height: 46px; margin-bottom: 4px; }
    .hdr .org { font-size: 14px; font-weight: bold; letter-spacing: .5px; }
    .hdr .tag { font-size: 10px; color: #444; }
    h1 { text-align: center; font-size: 15px; letter-spacing: .6px; margin: 10px 0 14px; }
    h2 { font-size: 12px; text-transform: uppercase; letter-spacing: .5px; margin: 14px 0 6px; padding-bottom: 3px; border-bottom: 1px solid #000; }
    table { width: 100%; border-collapse: collapse; }
    td, th { border: 1px solid #000; padding: 5px 7px; vertical-align: top; text-align: left; }
    th { background: #f3f3f3; font-weight: bold; }
    .f { display: inline-block; margin: 0 14px 5px 0; }
    .lbl { font-weight: bold; margin-right: 4px; }
    .v { display: inline-block; border-bottom: 1px dotted #333; min-width: 70px; padding: 0 3px; }
    .wide .v { min-width: 320px; }
    .full { display: block; margin-bottom: 6px; }
    .full .v { display: block; min-height: 16px; }
    .cb { display: inline-block; margin-right: 12px; white-space: nowrap; }
    .box { display: inline-block; width: 10px; height: 10px; border: 1px solid #000; margin-left: 3px; vertical-align: -1px; }
    .box.on { background: #000; }
    .grp { font-weight: bold; margin: 6px 0 3px; }
    .sign { margin-top: 18px; }
    .meta { text-align: center; color: #666; font-size: 10px; margin-top: 16px; border-top: 1px dashed #aaa; padding-top: 8px; }
    .actions { max-width: 820px; margin: 0 auto 14px; text-align: right; }
    .actions button, .actions a { font: inherit; padding: 7px 15px; border-radius: 5px; border: 1px solid #0f8a7e; background: #0f8a7e; color: #fff; cursor: pointer; text-decoration: none; display: inline-block; }
    .actions a { background: #fff; color: #0f8a7e; }
    @media print {
        body { background: #fff; padding: 0; font-size: 10.5px; }
        .sheet { box-shadow: none; max-width: none; padding: 0; margin: 0; }
        .actions { display: none; }
        h2, th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .box.on { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
</head>
<body>

<div class="actions">
    <a href="<?php echo hms_e($backUrl); ?>">Back</a>
    <button type="button" onclick="window.print()">Print</button>
</div>

<div class="sheet">
    <div class="hdr">
        <img src="<?php echo hms_e($iaAssetBase . '/assets/images/baynax-logo-full-light.png'); ?>" alt="" onerror="this.style.display='none'">
        <div class="org"><?php echo hms_e(strtoupper(HMS_BRAND_NAME)); ?></div>
        <div class="tag"><?php echo hms_e(HMS_BRAND_SLOGAN); ?></div>
    </div>

    <h1>INITIAL ASSESSMENT AND DOCTOR'S PLAN OF CARE FORM</h1>

    <table>
        <tr>
            <td style="width:55%"><span class="lbl">Patient Name:</span> <strong><?php echo hms_e($ia['patient_name']); ?></strong></td>
            <td><span class="lbl">Patient ID:</span> <?php echo hms_e($iaPatient['patient_number'] ?? ''); ?></td>
        </tr>
        <tr>
            <td><span class="lbl">Age:</span> <?php echo hms_e(trim(hms_assessment_age($iaPatient) . ' / ' . ($iaPatient['gender'] ?? ''), ' /')); ?></td>
            <td><span class="lbl">Occupation:</span> <?php echo hms_e($ia['occupation']); ?></td>
        </tr>
        <tr>
            <td><span class="lbl">Address:</span> <?php echo hms_e($iaPatient['address'] ?? ''); ?></td>
            <td><span class="lbl">Date:</span> <?php echo hms_e($ia['assessment_date'] && strtotime($ia['assessment_date']) ? date('d/m/Y', strtotime($ia['assessment_date'])) : ''); ?></td>
        </tr>
        <tr>
            <td><span class="lbl">Marital Status:</span> <?php echo hms_e($ia['marital_status']); ?></td>
            <td><span class="lbl">Time:</span> <?php echo hms_e(substr((string) $ia['assessment_time'], 0, 5)); ?></td>
        </tr>
        <tr>
            <td><span class="lbl">Unit of entry:</span> <?php echo hms_e($ia['unit_of_entry']); ?></td>
            <td><span class="lbl">Ward / Bed:</span> <?php echo hms_e(trim(($iaAdm['ward_name'] ?: '') . ' / ' . ($iaAdm['bed_no'] ?: ''), ' /')); ?></td>
        </tr>
        <tr>
            <td colspan="2"><span class="lbl">Condition at entry:</span> <?php echo hms_e($ia['condition_at_entry']); ?></td>
        </tr>
    </table>

    <?php foreach ($iaSections as $key => $section) {
        if ($key === 'header') { continue; } ?>
        <h2><?php echo hms_e($section['title']); ?></h2>
        <div>
            <?php
            $lastGroup = '';
            foreach ($section['fields'] as $name => $meta) {
                $group = isset($meta['group']) ? $meta['group'] : '';
                if ($group !== $lastGroup && $group !== '') {
                    echo '<div class="grp">' . hms_e($group) . '</div>';
                }
                $lastGroup = $group;
                $value = isset($ia[$name]) ? $ia[$name] : '';
                $wide = $meta['type'] === 'textarea';
                echo '<span class="' . ($wide ? 'full' : '') . '">' . iap_val($name, $meta, $value, $iaGcs) . '</span>';
            }
            ?>
        </div>
    <?php } ?>

    <div class="sign">
        <span class="f"><span class="lbl">Doctor in charge:</span><span class="v" style="min-width:200px"><?php echo hms_e($ia['signed_by_name'] ?: ($iaAdm['doctorName'] ?: '')); ?></span></span>
        <span class="f"><span class="lbl">Signature:</span><span class="v" style="min-width:140px">&nbsp;</span></span>
        <span class="f"><span class="lbl">Date &amp; Time:</span><span class="v" style="min-width:140px"><?php echo hms_e($ia['doctor_signed_at'] ? date('d/m/Y H:i', strtotime($ia['doctor_signed_at'])) : ''); ?></span></span>
    </div>

    <?php if ($ia['changes']) { ?>
        <h2>Change of Plan of Care During Hospital Stay</h2>
        <?php foreach ($ia['changes'] as $change) { ?>
            <table style="margin-bottom:10px">
                <tr>
                    <td style="width:33%"><span class="lbl">Date of change:</span> <?php echo hms_e($change['change_date'] ? date('d/m/Y', strtotime($change['change_date'])) : ''); ?></td>
                    <td><span class="lbl">Change of plan:</span> <?php echo hms_e($change['plan_type']); ?></td>
                </tr>
                <tr><td colspan="2"><span class="lbl">Reason:</span> <?php echo nl2br(hms_e($change['reason'])); ?></td></tr>
                <tr>
                    <th style="width:33%">Plan for Medical Management</th>
                    <th>Plan Surgical Management</th>
                </tr>
                <tr>
                    <td><?php echo nl2br(hms_e($change['plan_medical'])); ?></td>
                    <td><?php echo nl2br(hms_e($change['plan_surgical'])); ?></td>
                </tr>
                <tr><th colspan="2">Investigations required</th></tr>
                <tr><td colspan="2"><?php echo nl2br(hms_e($change['plan_investigations'])); ?></td></tr>
                <tr>
                    <td colspan="2"><span class="lbl">Doctor in charge:</span> <?php echo hms_e($change['doctorName'] ?: ''); ?>
                        &nbsp; <span class="lbl">Date &amp; Time:</span> <?php echo hms_e(date('d/m/Y H:i', strtotime($change['created_at']))); ?></td>
                </tr>
            </table>
        <?php } ?>
    <?php } ?>

    <div class="meta">
        <?php echo hms_e($ia['assessment_no']); ?> &middot; Admission <?php echo hms_e($iaAdm['admission_no']); ?>
        &middot; Printed <?php echo hms_e(date('d M Y H:i')); ?>
    </div>
</div>

<?php if (isset($_GET['autoprint'])) { ?>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
<?php } ?>
</body>
</html>
