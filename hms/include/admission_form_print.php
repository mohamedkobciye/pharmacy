<?php
/**
 * Printable Patient Admission Form, laid out like the hospital's paper
 * original. Shared by the doctor and nurse print pages.
 *
 * Expects $ctx (from hms_admission_form_context) and $backUrl in scope.
 */

$apf = $ctx;
$apPatient = $apf['patient'];
$apOptions = hms_admission_form_options();
$apAssetBase = rtrim(dirname(rtrim(hms_base_url(), '/')), '/');

if (!function_exists('apf_boxes')) {
    function apf_boxes($value, $choices, $labels = array())
    {
        $out = '';
        foreach ($choices as $choice) {
            $label = isset($labels[$choice]) ? $labels[$choice] : $choice;
            $out .= '<span class="cb">' . hms_e($label) . ':<span class="box' . ((string) $value === $choice ? ' on' : '') . '"></span></span>';
        }
        return $out;
    }

    function apf_line($value, $width = '100%')
    {
        $value = trim((string) $value);
        return '<span class="line" style="min-width:' . hms_e($width) . '">' . ($value === '' ? '&nbsp;' : nl2br(hms_e($value))) . '</span>';
    }

    function apf_date($value, $format = 'd/m/Y')
    {
        return ($value && strtotime($value)) ? date($format, strtotime($value)) : '';
    }
}

$apAgeGender = trim(hms_admission_form_age($apPatient) . ' / ' . ($apPatient['gender'] ?? ''), ' /');
$apAdmittedAt = $apf['admitted_at'] ? date('H:i  d/m/Y', strtotime($apf['admitted_at'])) : '';
$apDoctor = $apf['signed_by_name'] !== '' ? $apf['signed_by_name'] : '';
$apDoctorDate = $apf['doctor_signed_at'] ? apf_date($apf['doctor_signed_at']) : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Patient Admission Form — <?php echo hms_e($apPatient['patient_number'] ?? ''); ?></title>
<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #eef2f7; margin: 0; padding: 20px; font-size: 12px; line-height: 1.5; }
    .sheet { background: #fff; max-width: 800px; margin: 0 auto 18px; padding: 30px 36px; box-shadow: 0 8px 26px rgba(0,0,0,.09); }
    .hdr { text-align: center; border-bottom: 2px solid #000; padding-bottom: 10px; margin-bottom: 12px; }
    .hdr img { height: 46px; margin-bottom: 4px; }
    .hdr .org { font-size: 14px; font-weight: bold; letter-spacing: .5px; }
    .hdr .tag { font-size: 10px; color: #444; }
    h1 { text-align: center; font-size: 16px; letter-spacing: 1px; margin: 10px 0 14px; }
    table { width: 100%; border-collapse: collapse; }
    td, th { border: 1px solid #000; padding: 6px 8px; vertical-align: top; text-align: left; }
    th { font-weight: bold; background: #f3f3f3; }
    .strip td { width: 25%; }
    .strip .v { min-height: 18px; font-weight: bold; }
    .cb { display: inline-block; margin-right: 10px; white-space: nowrap; }
    .box { display: inline-block; width: 11px; height: 11px; border: 1px solid #000; margin-left: 3px; vertical-align: -2px; }
    .box.on { background: #000; }
    .line { display: inline-block; border-bottom: 1px dotted #333; padding: 0 3px; min-height: 16px; }
    .fld { margin-bottom: 8px; }
    .lbl { font-weight: bold; }
    .gap { height: 12px; }
    .hosp td { padding: 7px 8px; }
    .hosp .title { text-align: center; font-weight: bold; letter-spacing: .5px; background: #f3f3f3; }
    .obs td { text-align: center; }
    .sign .fld { margin-top: 14px; }
    .meta { text-align: center; color: #666; font-size: 10px; margin-top: 18px; border-top: 1px dashed #aaa; padding-top: 8px; }
    .actions { max-width: 800px; margin: 0 auto 14px; text-align: right; }
    .actions button, .actions a { font: inherit; padding: 7px 15px; border-radius: 5px; border: 1px solid #0f8a7e; background: #0f8a7e; color: #fff; cursor: pointer; text-decoration: none; display: inline-block; }
    .actions a { background: #fff; color: #0f8a7e; }
    @media print {
        body { background: #fff; padding: 0; font-size: 11px; }
        .sheet { box-shadow: none; max-width: none; padding: 0; margin: 0; }
        .actions { display: none; }
        th, .hosp .title { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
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
        <img src="<?php echo hms_e($apAssetBase . '/assets/images/baynax-logo-full-light.png'); ?>" alt="" onerror="this.style.display='none'">
        <div class="org"><?php echo hms_e(strtoupper(HMS_BRAND_NAME)); ?></div>
        <div class="tag"><?php echo hms_e(HMS_BRAND_SLOGAN); ?></div>
    </div>

    <h1>PATIENT ADMISSION FORM</h1>

    <table class="strip">
        <tr>
            <th>Previous Registered:</th>
            <th>Patient ID</th>
            <th>Ward/Bed Number</th>
            <th>Time/Date of Admission</th>
        </tr>
        <tr>
            <td class="v"><?php echo apf_boxes($apf['previously_registered'], $apOptions['previously_registered']); ?></td>
            <td class="v"><?php echo hms_e($apPatient['patient_number'] ?? ''); ?></td>
            <td class="v"><?php echo hms_e($apf['ward_bed']); ?></td>
            <td class="v"><?php echo hms_e($apAdmittedAt); ?></td>
        </tr>
    </table>

    <div class="gap"></div>
    <table>
        <tr><td style="width:120px" class="lbl">Patient Name:</td><td><strong><?php echo hms_e($apf['patient_name']); ?></strong></td></tr>
    </table>

    <div class="gap"></div>
    <table>
        <tr>
            <td style="width:50%">
                <div class="fld"><span class="lbl">Age/Gender:</span> <?php echo apf_line($apAgeGender, '220px'); ?></div>
                <div class="fld"><span class="lbl">Marital Status:</span> <?php echo apf_boxes($apf['marital_status'], $apOptions['marital_status']); ?></div>
                <div class="fld"><span class="lbl">Address:</span> <?php echo apf_line($apf['address'], '260px'); ?></div>
                <div class="fld"><span class="lbl">Next of Kin:</span> <?php echo apf_line($apf['next_of_kin'], '250px'); ?></div>
                <div class="fld"><span class="lbl">Number:</span> <?php echo apf_line($apf['next_of_kin_phone'], '270px'); ?></div>
            </td>
            <td>
                <div class="fld"><span class="lbl">Admission from:</span> <?php echo apf_boxes($apf['admission_from'], array('OT', 'Emergency')); ?></div>
                <div class="fld"><?php echo apf_boxes($apf['admission_from'], array('Routine Admission')); ?></div>
                <div class="fld"><span class="lbl">Referred:</span> <?php echo apf_boxes($apf['referred'], $apOptions['referred']); ?></div>
                <div class="fld"><span class="lbl">Department of Admission:</span><br><?php echo apf_boxes($apf['department'], $apOptions['department']); ?></div>
                <div class="fld"><span class="lbl">Consultant Doctor:</span> <?php echo apf_line($apf['consultant_doctor'], '200px'); ?></div>
            </td>
        </tr>
    </table>

    <div class="gap"></div>
    <table class="hosp">
        <tr><td class="title">FOR HOSPITAL USE ONLY</td></tr>
        <tr><td><span class="lbl">Diagnosis on admission:</span> <?php echo hms_e($apf['diagnosis_on_admission']); ?></td></tr>
        <tr><td><span class="lbl">Provisional diagnosis:</span> <?php echo hms_e($apf['provisional_diagnosis']); ?>
            <span style="float:right"><span class="lbl">ICD Code:</span> <?php echo apf_line($apf['provisional_icd'], '90px'); ?></span></td></tr>
        <tr><td><span class="lbl">Differential diagnosis:</span> <?php echo hms_e($apf['differential_diagnosis']); ?>
            <span style="float:right"><span class="lbl">ICD Code:</span> <?php echo apf_line($apf['differential_icd'], '90px'); ?></span></td></tr>
        <tr><td>
            <div><span class="lbl">Surgery (if any):</span> <?php echo hms_e($apf['surgery']); ?>
                <span style="float:right"><span class="lbl">ICD Code:</span> <?php echo apf_line($apf['surgery_icd'], '90px'); ?></span></div>
            <div style="margin-top:6px"><span class="lbl">Anaesthesia type:</span> <?php echo apf_line($apf['anaesthesia_type'], '200px'); ?>
                <span style="margin-left:24px" class="lbl">Date:</span> <?php echo apf_line(apf_date($apf['surgery_date']), '110px'); ?></div>
        </td></tr>
        <tr><td><span class="lbl">Date of Discharge:</span> <?php echo apf_line(apf_date($apf['discharged_at']), '130px'); ?>
            <span style="margin-left:40px" class="lbl">Days hospitalised:</span> <?php echo apf_line($apf['days_hospitalised'], '80px'); ?></td></tr>
        <tr><td><span class="lbl">Outcome:</span> <?php echo apf_boxes($apf['outcome'], $apOptions['outcome']); ?></td></tr>
    </table>

    <div class="gap"></div>
    <table class="obs">
        <tr><th colspan="3" style="text-align:center">OBSTETRIC DATA</th></tr>
        <tr>
            <td><?php echo apf_boxes($apf['obs_delivery_type'], array('Normal')); ?></td>
            <td><?php echo apf_boxes($apf['obs_birth_outcome'], array('Live Birth')); ?></td>
            <td>Date: <?php echo hms_e(apf_date($apf['obs_delivery_date'])); ?></td>
        </tr>
        <tr>
            <td><?php echo apf_boxes($apf['obs_delivery_type'], array('Abnormal')); ?></td>
            <td><?php echo apf_boxes($apf['obs_birth_outcome'], array('Twin')); ?></td>
            <td><?php echo apf_boxes($apf['obs_baby_sex'], array('Male')); ?></td>
        </tr>
        <tr>
            <td><?php echo apf_boxes($apf['obs_delivery_type'], array('Right')); ?></td>
            <td><?php echo apf_boxes($apf['obs_birth_outcome'], array('Still Birth')); ?></td>
            <td><?php echo apf_boxes($apf['obs_baby_sex'], array('Female')); ?></td>
        </tr>
    </table>

    <div class="sign">
        <div class="fld"><span class="lbl">Doctor in-charge:</span> <?php echo apf_line($apDoctor, '420px'); ?></div>
        <div class="fld"><span class="lbl">Signature:</span> <?php echo apf_line('', '220px'); ?> <span class="lbl" style="margin-left:18px">Date:</span> <?php echo apf_line($apDoctorDate, '150px'); ?></div>
        <div class="fld" style="margin-top:22px"><span class="lbl">Director:</span> <?php echo apf_line('', '470px'); ?></div>
        <div class="fld"><span class="lbl">Signature:</span> <?php echo apf_line('', '220px'); ?> <span class="lbl" style="margin-left:18px">Date:</span> <?php echo apf_line('', '150px'); ?></div>
    </div>

    <div class="meta">
        <?php echo hms_e($apf['form_no']); ?> &middot; Visit <?php echo hms_e($apf['visit']['visit_number'] ?? ''); ?>
        <?php if (!empty($apf['admission']['admission_no'])) { ?> &middot; Admission <?php echo hms_e($apf['admission']['admission_no']); ?><?php } ?>
        &middot; Printed <?php echo hms_e(date('d M Y H:i')); ?>
    </div>
</div>

<?php if (isset($_GET['autoprint'])) { ?>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });</script>
<?php } ?>
</body>
</html>
