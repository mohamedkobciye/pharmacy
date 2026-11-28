<?php
/**
 * The hospital's own reporting forms, as data.
 *
 * Every template below is transcribed from a Word document supplied by the
 * laboratory - parameter names, reference ranges, units and the allowed
 * answers are theirs, not invented here. Where a form left the reference
 * column blank, it is left blank here too: a missing range simply means no
 * flag is calculated for that parameter until the lab fills it in on the
 * template editor. Nothing is guessed.
 *
 * "match" is a list of words to look for in a test's name. On first run each
 * template is attached to every laboratory test in the catalogue whose name
 * contains one of them as a whole word, so the templates land on the right
 * tests whatever their ids happen to be. Whole-word matching matters: "LH"
 * must not attach itself to "Health", and a test that already has a template
 * is never reassigned.
 *
 * A template marked "fallback" is matched on the specimen rather than on a
 * named analyte - stool, high vaginal swab, blood film - so it is attached
 * last, after the named tests have taken theirs. Without that ordering a
 * rapid antigen test performed on stool would be handed a narrative
 * microscopy form instead of its Negative/Positive answer.
 *
 * A panel marked "single_param" is also orderable one test at a time - TSH,
 * LH and HBsAg are each their own line in the catalogue - so each of its
 * parameters additionally becomes a one-parameter template of its own,
 * attached by that parameter's own match words.
 */

function hms_lab_template_definitions()
{
    /* Repeated answer sets, kept in one place. */
    $negPos = array('options' => 'Negative|Positive', 'normal_options' => 'Negative');
    $reactive = array('options' => 'Non-Reactive|Reactive|Strong-Reactive', 'normal_options' => 'Non-Reactive');

    $templates = array();

    /* ----------------------------------------------------------------
     * Full Blood Count - "FULL BLOOD COUNT (FBC) / COMPLETE BLOOD COUNT
     * (CBC) REPORT". Twenty parameters, each with its own range and unit.
     * ---------------------------------------------------------------- */
    $fbc = array(
        array('Haemoglobin (Hb)', 13.0, 17.0, 'g/dL'),
        array('Red Blood Cell Count (RBC)', 4.50, 5.50, 'x10^12/L'),
        array('Hematocrit (HCT)', 40.0, 50.0, '%'),
        array('Mean Cell Volume (MCV)', 80.0, 100.0, 'fL'),
        array('Mean Cell Haemoglobin (MCH)', 27.0, 32.0, 'pg'),
        array('Mean Cell Haemoglobin Conc. (MCHC)', 32.0, 36.0, 'g/dL'),
        array('Red Cell Distribution Width (RDW)', 11.0, 15.0, '%'),
        array('Platelet Count', 150, 410, 'x10^9/L'),
        array('Mean Platelet Volume (MPV)', 7.4, 10.4, 'fL'),
        array('Total White Blood Cell Count (WBC)', 4.0, 10.0, 'x10^9/L'),
        array('Neutrophils', 40.0, 75.0, '%'),
        array('Lymphocytes', 20.0, 45.0, '%'),
        array('Monocytes', 2.0, 10.0, '%'),
        array('Eosinophils', 1.0, 6.0, '%'),
        array('Basophils', 0.0, 2.0, '%'),
        array('Absolute Neutrophil Count (ANC)', 2.00, 7.50, 'x10^9/L'),
        array('Absolute Lymphocyte Count (ALC)', 1.00, 4.00, 'x10^9/L'),
        array('Absolute Monocyte Count', 0.20, 0.80, 'x10^9/L'),
        array('Absolute Eosinophil Count', 0.04, 0.40, 'x10^9/L'),
        array('Absolute Basophil Count', 0.02, 0.10, 'x10^9/L')
    );
    $fbcParams = array();
    foreach ($fbc as $row) {
        $fbcParams[] = array(
            'name' => $row[0],
            'value_type' => 'numeric',
            'ref_low' => $row[1],
            'ref_high' => $row[2],
            'unit' => $row[3]
        );
    }
    $fbcParams[] = array(
        'name' => 'Laboratory comments / interpretation',
        'value_type' => 'text',
        'section' => 'Interpretation'
    );
    $templates[] = array(
        'code' => 'fbc',
        'name' => 'Full Blood Count (FBC / CBC)',
        'specimen' => 'Whole blood (EDTA)',
        'match' => array('hemogram', 'haemogram', 'blood count', 'FBC', 'CBC'),
        'params' => $fbcParams
    );

    /* ----------------------------------------------------------------
     * Urinalysis - dipstick and macroscopy, then microscopy.
     * ---------------------------------------------------------------- */
    $templates[] = array(
        'code' => 'urinalysis',
        'name' => 'Urinalysis',
        'specimen' => 'Urine',
        'match' => array('urinalysis', 'urine analysis'),
        'params' => array(
            array('name' => 'Appearance', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick', 'ref_text' => 'Clear amber'),
            array('name' => 'pH', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick'),
            array('name' => 'Specific gravity (SG)', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick'),
            array('name' => 'Protein', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick'),
            array('name' => 'Leukocytes', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick'),
            array('name' => 'Blood', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick'),
            array('name' => 'Glucose', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick'),
            array('name' => 'Ketones', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick'),
            array('name' => 'Nitrites', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick'),
            array('name' => 'Bilirubin', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick'),
            array('name' => 'Urobilinogen', 'value_type' => 'text', 'section' => 'Macroscopy & dipstick'),
            array('name' => 'Microscopy findings', 'value_type' => 'text', 'section' => 'Microscopy')
        )
    );

    /* ----------------------------------------------------------------
     * Narrative reports. The form notes that stool, high vaginal swab and
     * peripheral blood film are reported the same way and differ only in
     * the specimen, so they share one shape with their own specimen.
     * ---------------------------------------------------------------- */
    $templates[] = array(
        'code' => 'stool_analysis',
        'fallback' => true,
        'name' => 'Stool Analysis Report',
        'specimen' => 'Stool',
        'match' => array('stool'),
        'params' => array(
            array('name' => 'Macroscopy', 'value_type' => 'text'),
            array('name' => 'Microscopy', 'value_type' => 'text'),
            array('name' => 'Comment', 'value_type' => 'text')
        )
    );
    $templates[] = array(
        'code' => 'hvs_analysis',
        'fallback' => true,
        'name' => 'High Vaginal Swab Report',
        'specimen' => 'HVS',
        'match' => array('vaginal swab', 'HVS'),
        'params' => array(
            array('name' => 'Macroscopy', 'value_type' => 'text'),
            array('name' => 'Microscopy', 'value_type' => 'text'),
            array('name' => 'Comment', 'value_type' => 'text')
        )
    );
    $templates[] = array(
        'code' => 'pbf_analysis',
        'fallback' => true,
        'name' => 'Peripheral Blood Film Report',
        'specimen' => 'Whole blood',
        'match' => array('peripheral blood film', 'blood film', 'PBF'),
        'params' => array(
            array('name' => 'Red cell morphology', 'value_type' => 'text'),
            array('name' => 'White cell morphology', 'value_type' => 'text'),
            array('name' => 'Platelet morphology', 'value_type' => 'text'),
            array('name' => 'Parasites seen', 'value_type' => 'text'),
            array('name' => 'Comment', 'value_type' => 'text')
        )
    );

    /* ----------------------------------------------------------------
     * Serology - "the result is either Non-Reactive, Reactive or
     * Strong-Reactive", and the comment follows from that.
     * ---------------------------------------------------------------- */
    $serologyNames = array(
        'CRP' => array('CRP', 'C-Reactive Protein'),
        'Widal' => array('Widal'),
        'Brucella' => array('Brucella', 'Brucellosis'),
        'ASO' => array('ASO', 'ASOT'),
        'Rheumatoid Factor' => array('Rheumatoid Factor', 'RF')
    );
    $serologyParams = array();
    foreach ($serologyNames as $name => $words) {
        $serologyParams[] = array_merge(array('name' => $name, 'value_type' => 'option', 'match' => $words), $reactive);
    }
    $templates[] = array(
        'code' => 'serology_reactive',
        'name' => 'Serology Panel (Reactive scale)',
        'specimen' => 'Serum',
        'result_note' => 'The result is either Non-Reactive, Reactive or Strong-Reactive. Non-Reactive is reported as Normal, Reactive and Strong-Reactive as Abnormal.',
        'match' => array(),
        'single_param' => true,
        'params' => $serologyParams
    );

    /* ----------------------------------------------------------------
     * The Negative/Positive infection screens.
     * ---------------------------------------------------------------- */
    $tripleNames = array(
        'H. Pylori' => array('Pylori', 'Helicobacter'),
        'HBsAg' => array('HBsAg', 'Hepatitis B'),
        'HCV' => array('HCV', 'Hepatitis C'),
        'HIV1/2' => array('HIV', 'HIV 1/2'),
        'Syphilis' => array('Syphilis', 'VDRL')
    );
    $tripleParams = array();
    foreach ($tripleNames as $name => $words) {
        $tripleParams[] = array_merge(array('name' => $name, 'value_type' => 'option', 'match' => $words), $negPos);
    }
    $templates[] = array(
        'code' => 'serology_negpos',
        'name' => 'Infection Screen (Negative / Positive)',
        'specimen' => 'WB / P / S',
        'result_note' => 'The result is either Negative or Positive. Negative is reported as Normal, Positive as Abnormal.',
        'match' => array(),
        'single_param' => true,
        'params' => $tripleParams
    );

    /* ----------------------------------------------------------------
     * Urine pregnancy test.
     * ---------------------------------------------------------------- */
    $templates[] = array(
        'code' => 'pregnancy_urine',
        'name' => 'Pregnancy Test (Urine)',
        'specimen' => 'Urine',
        'result_note' => 'The result is either Negative or Positive.',
        'match' => array('pregnancy test', 'pregnancy'),
        'params' => array(
            array_merge(array('name' => 'Pregnancy Test', 'value_type' => 'option'), $negPos)
        )
    );

    /* ----------------------------------------------------------------
     * HbA1c - 4.5 to 6.5, flagged Low / Normal / High.
     * ---------------------------------------------------------------- */
    $templates[] = array(
        'code' => 'hba1c',
        'name' => 'HbA1c',
        'specimen' => 'Whole blood',
        'match' => array('HbA1c', 'glycated'),
        'params' => array(
            array('name' => 'HbA1c', 'value_type' => 'numeric', 'ref_low' => 4.5, 'ref_high' => 6.5, 'unit' => '%')
        )
    );

    /* ----------------------------------------------------------------
     * Immunoassays. Each is also orderable on its own, so every parameter
     * becomes its own single-parameter template as well (single_param).
     * ---------------------------------------------------------------- */
    $templates[] = array(
        'code' => 'immunoassay',
        'name' => 'Immunoassay Panel',
        'specimen' => 'Serum / Plasma',
        'result_note' => 'The comment is set to Low, Normal or High from the reference values.',
        'match' => array(),
        'single_param' => true,
        'params' => array(
            array('name' => 'TSH', 'value_type' => 'numeric', 'ref_low' => 0.4, 'ref_high' => 4.0, 'match' => array('TSH')),
            array('name' => 'T3', 'value_type' => 'numeric', 'ref_low' => 0.8, 'ref_high' => 2.01, 'match' => array('T3')),
            array('name' => 'T4', 'value_type' => 'numeric', 'ref_low' => 4.66, 'ref_high' => 9.32, 'match' => array('T4')),
            array('name' => 'PRL', 'value_type' => 'numeric', 'ref_low' => 5, 'ref_high' => 35, 'match' => array('prolactin', 'PRL')),
            array('name' => 'VITAMIN D3', 'value_type' => 'numeric', 'ref_low' => 30, 'ref_high' => 100, 'match' => array('vitamin d', 'VITD3'))
        )
    );

    /* ----------------------------------------------------------------
     * Beta HCG. No single range applies - the form carries a table by
     * gestational age, shown beside the entry box.
     * ---------------------------------------------------------------- */
    $templates[] = array(
        'code' => 'bhcg',
        'name' => 'Beta HCG',
        'specimen' => 'WB / Serum',
        'match' => array('beta hcg', 'bhcg'),
        'reference_title' => 'Total BhCG by gestational age',
        'params' => array(
            array('name' => 'BHCG', 'value_type' => 'numeric', 'unit' => 'mIU/ml', 'ref_text' => 'See gestational age table')
        ),
        'reference_rows' => array(
            array('Gestational Age (Weeks Since LMP)', 'Total BhCG Range (mIU/ml)', '', '', 1),
            array('3 Weeks', '5 - 50 mIU/ml'),
            array('4 Weeks', '5 - 426 mIU/ml'),
            array('5 Weeks', '18 - 7,340 mIU/ml'),
            array('6 Weeks', '1,080 - 56,500 mIU/ml'),
            array('7 to 8 Weeks', '7,650 - 229,000 mIU/ml'),
            array('9-12 Weeks', '25,700 - 288,000 mIU/ml'),
            array('13-16 Weeks', '13,300 - 254,000 mIU/ml'),
            array('17-24 Weeks', '4,060 - 165,400 mIU/ml'),
            array('25-40 Weeks', '3,640 - 117,000 mIU/ml')
        )
    );

    /* ----------------------------------------------------------------
     * FSH / LH / Progesterone. The range depends on the cycle phase, so
     * the phase table travels with the template and no automatic flag is
     * calculated - the reporting officer reads it off the table.
     * ---------------------------------------------------------------- */
    $cycleRows = array(
        array('Reference Values', 'LH', 'FSH', 'PROGESTERONE', 1),
        array('Follicular Phase', '2.12 to 10.89', '3.85 to 8.75', '0.69'),
        array('Mid-Cycle', '19.18 to 103.03', '4.54 to 22.51', '11.42'),
        array('Luteal Phase', '1.20 to 12.86', '1.79 to 5.12', '11.4'),
        array('Post-Menopausal Phase', '10.87 to 58.64', '16.74 to 113.59', '0.25'),
        array('Preg 1st Trimester', 'NA', 'NA', '22.17'),
        array('Preg. 2nd Trimester', 'NA', 'NA', '29.73')
    );
    $templates[] = array(
        'code' => 'fsh_lh',
        'name' => 'FSH / LH / Progesterone',
        'specimen' => 'Plasma / Serum',
        'match' => array(),
        'single_param' => true,
        'reference_title' => 'Reference values by cycle phase',
        'params' => array(
            array('name' => 'FSH', 'value_type' => 'numeric', 'ref_text' => 'See cycle phase table', 'match' => array('FSH')),
            array('name' => 'LH', 'value_type' => 'numeric', 'ref_text' => 'See cycle phase table', 'match' => array('LH')),
            array('name' => 'Progesterone', 'value_type' => 'numeric', 'ref_text' => 'See cycle phase table', 'match' => array('progesterone')),
            array('name' => 'Cycle phase / clinical note', 'value_type' => 'text')
        ),
        'reference_rows' => $cycleRows
    );

    /* ----------------------------------------------------------------
     * Renal function. The parameter list comes from the panel's own name
     * (urea, electrolytes, creatinine); no reference ranges were supplied
     * for it, so they are left empty for the laboratory to set on the
     * template editor, and no flag is calculated until they do.
     * ---------------------------------------------------------------- */
    $templates[] = array(
        'code' => 'renal_panel',
        'name' => 'Renal Function Tests (RFTs / UECs)',
        'specimen' => 'Serum / Plasma',
        'result_note' => 'Reference ranges for this panel have not been set yet - add them on the template editor and the Low/Normal/High flag starts working.',
        'match' => array('renal function', 'RFT', 'RFTs', 'UEC', 'UECs', 'kidney function'),
        'params' => array(
            array('name' => 'Urea', 'value_type' => 'numeric', 'unit' => 'mmol/L'),
            array('name' => 'Creatinine', 'value_type' => 'numeric', 'unit' => 'umol/L'),
            array('name' => 'Sodium (Na+)', 'value_type' => 'numeric', 'unit' => 'mmol/L'),
            array('name' => 'Potassium (K+)', 'value_type' => 'numeric', 'unit' => 'mmol/L'),
            array('name' => 'Chloride (Cl-)', 'value_type' => 'numeric', 'unit' => 'mmol/L'),
            array('name' => 'Comment', 'value_type' => 'text')
        )
    );

    return $templates;
}
