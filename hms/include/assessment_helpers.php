<?php
/**
 * Inpatient: the Initial Assessment and Doctor's Plan of Care.
 *
 * The paper form the doctor fills in once the patient is in a bed, straight
 * after the Patient Admission Form. It is long - a head-to-toe examination -
 * so everything the hospital already wrote down (patient details, vitals taken
 * at reception or by the nurse, the Outpatient Form's histories, the admission
 * diagnosis) is filled in for the doctor to confirm rather than type again.
 *
 * One assessment per admission. The nurse can open and print it, but only the
 * doctor writes to it. A change of plan during the stay is a separate row in
 * inpatient_care_plan_changes, so the original plan is never overwritten.
 *
 * The whole form - database columns, the screen, the print sheet - is built
 * from hms_assessment_sections() below, so a new field is added in one place.
 *
 * Included from include/config.php.
 */

if (!function_exists('hms_assessment_sections')) {
    /**
     * The form, section by section, in the order the paper has them.
     *
     * type: text | textarea | date | time | select | check | score
     * col:  Bootstrap column width out of 12 (default 3)
     */
    function hms_assessment_sections()
    {
        static $sections = null;
        if ($sections !== null) {
            return $sections;
        }

        $yesNo = array('Yes', 'No');

        $sections = array(

            'header' => array(
                'title' => 'Admission Details',
                'fields' => array(
                    'occupation' => array('label' => 'Occupation', 'type' => 'text', 'col' => 4),
                    'assessment_date' => array('label' => 'Date', 'type' => 'date', 'col' => 4),
                    'assessment_time' => array('label' => 'Time', 'type' => 'time', 'col' => 4),
                    'unit_of_entry' => array('label' => 'Unit of Entry', 'type' => 'select', 'options' => array('Emergency', 'Ward', 'OT'), 'col' => 6),
                    'condition_at_entry' => array('label' => 'Condition at Entry', 'type' => 'select', 'options' => array('Bedridden', 'Walk-in', 'Crutches'), 'col' => 6)
                )
            ),

            'physical' => array(
                'title' => 'Physical Parameters',
                'fields' => array(
                    'height' => array('label' => 'Height', 'type' => 'text', 'unit' => 'cm', 'col' => 4),
                    'weight' => array('label' => 'Weight', 'type' => 'text', 'unit' => 'Kg', 'col' => 4),
                    'bmi' => array('label' => 'BMI', 'type' => 'text', 'unit' => 'Kg/m²', 'col' => 4)
                )
            ),

            'clinical' => array(
                'title' => 'Clinical Examination',
                'fields' => array(
                    'pulse' => array('label' => 'Pulse', 'type' => 'text', 'unit' => '/min', 'col' => 2),
                    'bp' => array('label' => 'BP', 'type' => 'text', 'unit' => 'mmHg', 'col' => 2),
                    'bp_drugs' => array('label' => 'On drugs?', 'type' => 'text', 'col' => 2),
                    'temp' => array('label' => 'Temp', 'type' => 'text', 'unit' => '°C', 'col' => 2),
                    'rr' => array('label' => 'RR', 'type' => 'text', 'col' => 2),
                    'spo2' => array('label' => 'SpO2', 'type' => 'text', 'unit' => '%', 'col' => 2),
                    'o2_therapy' => array('label' => 'O₂ therapy?', 'type' => 'text', 'col' => 3),
                    'pallor' => array('label' => 'Pallor', 'type' => 'text', 'col' => 3),
                    'icterus' => array('label' => 'Icterus', 'type' => 'text', 'col' => 3),
                    'cyanosis' => array('label' => 'Cyanosis', 'type' => 'text', 'col' => 3),
                    'clubbing' => array('label' => 'Clubbing', 'type' => 'text', 'col' => 3),
                    'lymphadenopathy' => array('label' => 'Lymphadenopathy', 'type' => 'text', 'col' => 3),
                    'jvp' => array('label' => 'JVP', 'type' => 'text', 'col' => 3),
                    'edema' => array('label' => 'Edema', 'type' => 'text', 'col' => 3),
                    'peripheral_pulse' => array('label' => 'Peripheral Pulse', 'type' => 'text', 'col' => 3),
                    'peripheral_pulse_drugs' => array('label' => 'On drugs?', 'type' => 'text', 'col' => 3),
                    'neck_stiffness' => array('label' => 'Neck Stiffness', 'type' => 'text', 'col' => 3)
                )
            ),

            'pupil' => array(
                'title' => 'Pupils',
                'fields' => array(
                    'pupil_reaction_l' => array('label' => 'Reaction (L)', 'type' => 'text', 'col' => 2),
                    'pupil_reaction_r' => array('label' => 'Reaction (R)', 'type' => 'text', 'col' => 2),
                    'pupil_pinpoint' => array('label' => 'Pinpoint', 'type' => 'text', 'col' => 2),
                    'pupil_semi_dilated' => array('label' => 'Semi-dilated', 'type' => 'text', 'col' => 2),
                    'pupil_dilated' => array('label' => 'Dilated', 'type' => 'text', 'col' => 2),
                    'pupil_fixed' => array('label' => 'Fixed', 'type' => 'text', 'col' => 2),
                    'pupil_rapd' => array('label' => 'RAPD', 'type' => 'text', 'col' => 3)
                )
            ),

            'scores' => array(
                'title' => 'Glasgow Coma Scale, RASS and Pain',
                'fields' => array(
                    'gcs_eye' => array('label' => 'Eye Opening', 'type' => 'select', 'col' => 4, 'options' => array(
                        '4 - Spontaneous', '3 - To speech', '2 - To pain', '1 - None'
                    )),
                    'gcs_verbal' => array('label' => 'Verbal Response', 'type' => 'select', 'col' => 4, 'options' => array(
                        '5 - Oriented', '4 - Confused', '3 - Inappropriate', '2 - Incomprehensible sounds', '1 - None'
                    )),
                    'gcs_motor' => array('label' => 'Motor Response', 'type' => 'select', 'col' => 4, 'options' => array(
                        '6 - Obeys commands', '5 - Locates pain', '4 - Withdraws to pain', '3 - Flexion to pain', '2 - Extension to pain', '1 - None'
                    )),
                    'gcs_total' => array('label' => 'GCS Total', 'type' => 'score', 'col' => 4),
                    'rass_score' => array('label' => 'RASS Score', 'type' => 'select', 'col' => 4, 'options' => array(
                        '+4 Combative', '+3 Very agitated', '+2 Agitated', '+1 Restless', '0 Alert and calm',
                        '-1 Drowsy', '-2 Light sedation', '-3 Moderate sedation', '-4 Deep sedation', '-5 Unrousable'
                    )),
                    'pain_score' => array('label' => 'Pain Score (Wong-Baker)', 'type' => 'select', 'col' => 4, 'options' => array(
                        '0 - No hurt', '2 - Hurts little bit', '4 - Hurts little more', '6 - Hurts even more', '8 - Hurts whole lot', '10 - Hurts worst'
                    ))
                )
            ),

            'respiratory' => array(
                'title' => 'Respiratory System / Chest',
                'fields' => array(
                    'nasal_anatomy' => array('label' => 'Nasal Anatomy', 'type' => 'text', 'col' => 4),
                    'chest_rise' => array('label' => 'Chest Rise', 'type' => 'text', 'col' => 4),
                    'breath_sounds' => array('label' => 'Breath Sounds', 'type' => 'text', 'col' => 4),
                    'resp_pattern' => array('label' => 'Pattern', 'type' => 'text', 'col' => 4),
                    'vocal_fremitus' => array('label' => 'Vocal Fremitus', 'type' => 'text', 'col' => 4),
                    'vocal_resonance' => array('label' => 'Vocal Resonance', 'type' => 'text', 'col' => 4),
                    'lung_percussion' => array('label' => 'Lung Percussion', 'type' => 'text', 'col' => 4),
                    'trachea_position' => array('label' => 'Trachea Position', 'type' => 'text', 'col' => 4),
                    'breast_symmetry' => array('label' => 'Breast: Symmetry', 'type' => 'text', 'col' => 4),
                    'breast_scars' => array('label' => 'Breast: Scars', 'type' => 'text', 'col' => 4),
                    'breast_dilated_vessels' => array('label' => 'Breast: Dilated Vessels', 'type' => 'text', 'col' => 4)
                )
            ),

            'cardiovascular' => array(
                'title' => 'Cardiovascular System',
                'fields' => array(
                    'heart_s1' => array('label' => 'S1', 'type' => 'text', 'col' => 3),
                    'heart_s2' => array('label' => 'S2', 'type' => 'text', 'col' => 3),
                    'heart_s3' => array('label' => 'S3', 'type' => 'text', 'col' => 3),
                    'heart_s4' => array('label' => 'S4', 'type' => 'text', 'col' => 3),
                    'murmurs' => array('label' => 'Murmurs', 'type' => 'textarea', 'col' => 9, 'rows' => 2),
                    'crt' => array('label' => 'CRT', 'type' => 'text', 'unit' => 'seconds', 'col' => 3),
                    'bp_lying' => array('label' => 'BP Lying', 'type' => 'text', 'unit' => 'mmHg', 'col' => 4),
                    'bp_sitting' => array('label' => 'BP Sitting', 'type' => 'text', 'unit' => 'mmHg', 'col' => 4),
                    'bp_standing' => array('label' => 'BP Standing', 'type' => 'text', 'unit' => 'mmHg', 'col' => 4),
                    'pulse_upper' => array('label' => 'Peripheral Pulse: Upper Limbs', 'type' => 'text', 'col' => 6),
                    'pulse_lower' => array('label' => 'Peripheral Pulse: Lower Limbs', 'type' => 'text', 'col' => 6),
                    'carotid_pulse' => array('label' => 'Carotid Pulse', 'type' => 'text', 'col' => 4),
                    'sacral_oedema' => array('label' => 'Sacral Oedema', 'type' => 'text', 'col' => 4),
                    'apical_beat' => array('label' => 'Apical Beat', 'type' => 'text', 'col' => 4)
                )
            ),

            'integumentary' => array(
                'title' => 'Integumentary System',
                'fields' => array(
                    'skin_temperature' => array('label' => 'Temperature', 'type' => 'text', 'col' => 6),
                    'skin_colour' => array('label' => 'Colour', 'type' => 'text', 'col' => 6)
                )
            ),

            'gi' => array(
                'title' => 'Gastrointestinal System / Abdomen',
                'fields' => array(
                    'abd_size' => array('label' => 'Inspection: Size', 'type' => 'text', 'col' => 3),
                    'abd_distension' => array('label' => 'Distension', 'type' => 'text', 'col' => 3),
                    'abd_symmetry' => array('label' => 'Symmetry', 'type' => 'text', 'col' => 3),
                    'abd_scars' => array('label' => 'Scars', 'type' => 'text', 'col' => 3),
                    'abd_wall_movements' => array('label' => 'Wall Movements', 'type' => 'text', 'col' => 3),
                    'abd_dilated_vessels' => array('label' => 'Dilated Vessels', 'type' => 'text', 'col' => 3),
                    'abd_pulsations' => array('label' => 'Pulsations', 'type' => 'text', 'col' => 3),
                    'abd_visible_peristalsis' => array('label' => 'Visible Peristalsis', 'type' => 'text', 'col' => 3),
                    'abd_pubic_hair' => array('label' => 'Pubic Hair', 'type' => 'text', 'col' => 3),
                    'abd_spider_naevi' => array('label' => 'Spider Naevi', 'type' => 'text', 'col' => 3),
                    'abd_tenderness' => array('label' => 'Palpation: Tenderness', 'type' => 'text', 'col' => 3),
                    'abd_rigidity' => array('label' => 'Rigidity', 'type' => 'text', 'col' => 3),
                    'abd_hyperaesthesia' => array('label' => 'Hyperaesthesia', 'type' => 'text', 'col' => 3),
                    'abd_masses' => array('label' => 'Masses', 'type' => 'text', 'col' => 3),
                    'abd_organomegaly' => array('label' => 'Organomegaly', 'type' => 'text', 'col' => 3),
                    'abd_hernial_orifices' => array('label' => 'Hernial Orifices', 'type' => 'text', 'col' => 3),
                    'abd_lymphadenopathy' => array('label' => 'Lymphadenopathy', 'type' => 'text', 'col' => 3),
                    'genitalia' => array('label' => 'Genitalia', 'type' => 'text', 'col' => 3),
                    'digital_rectal' => array('label' => 'Digital Rectal', 'type' => 'text', 'col' => 3),
                    'abd_percussion' => array('label' => 'Percussion', 'type' => 'textarea', 'col' => 12, 'rows' => 2),
                    'abd_percussion_masses' => array('label' => 'Percussion: Masses', 'type' => 'text', 'col' => 6),
                    'abd_percussion_organomegaly' => array('label' => 'Percussion: Organomegaly', 'type' => 'text', 'col' => 6),
                    'bowel_sounds' => array('label' => 'Auscultation: Bowel Sounds', 'type' => 'text', 'col' => 6),
                    'bruit' => array('label' => 'Bruit', 'type' => 'text', 'col' => 6),
                    'git_notes' => array('label' => 'GIT', 'type' => 'textarea', 'col' => 12, 'rows' => 2)
                )
            ),

            'msk_upper' => array(
                'title' => 'Musculoskeletal: Upper Limbs',
                'fields' => array(
                    'ul_fasciculations' => array('label' => 'Fasciculations', 'type' => 'text', 'col' => 3),
                    'ul_wasting' => array('label' => 'Wasting', 'type' => 'text', 'col' => 3),
                    'ul_ulceration' => array('label' => 'Ulceration', 'type' => 'text', 'col' => 3),
                    'ul_trophic' => array('label' => 'Trophic Changes', 'type' => 'text', 'col' => 3),
                    'ul_muscle_power' => array('label' => 'Muscle Power', 'type' => 'text', 'col' => 3),
                    'ul_tone' => array('label' => 'Tone', 'type' => 'text', 'col' => 3),
                    'ul_reflexes' => array('label' => 'Reflexes', 'type' => 'text', 'col' => 3),
                    'ul_sensation' => array('label' => 'Cutaneous Sensation', 'type' => 'text', 'col' => 3),
                    'ul_coordination' => array('label' => 'Coordination', 'type' => 'text', 'col' => 3)
                )
            ),

            'msk_lower' => array(
                'title' => 'Musculoskeletal: Lower Limbs',
                'fields' => array(
                    'll_fasciculations' => array('label' => 'Fasciculations', 'type' => 'text', 'col' => 3),
                    'll_wasting' => array('label' => 'Wasting', 'type' => 'text', 'col' => 3),
                    'll_ulceration' => array('label' => 'Ulceration', 'type' => 'text', 'col' => 3),
                    'll_trophic' => array('label' => 'Trophic Changes', 'type' => 'text', 'col' => 3),
                    'll_varicose' => array('label' => 'Varicose Veins', 'type' => 'text', 'col' => 3),
                    'll_oedema' => array('label' => 'Oedema', 'type' => 'text', 'col' => 3),
                    'll_power' => array('label' => 'Power', 'type' => 'text', 'col' => 3),
                    'll_sensation' => array('label' => 'Cutaneous Sensation', 'type' => 'text', 'col' => 3),
                    'll_coordination' => array('label' => 'Coordination', 'type' => 'text', 'col' => 3),
                    'll_swelling' => array('label' => 'Swelling', 'type' => 'text', 'col' => 3)
                )
            ),

            'history' => array(
                'title' => 'Complaints and History',
                'fields' => array(
                    'other_findings' => array('label' => 'Other Findings', 'type' => 'textarea', 'col' => 12, 'rows' => 2),
                    'presenting_complaints' => array('label' => 'Presenting Complaints', 'type' => 'textarea', 'col' => 12, 'rows' => 3),
                    'past_htn' => array('label' => 'HTN', 'type' => 'check', 'group' => 'Past History', 'col' => 2),
                    'past_dm' => array('label' => 'DM', 'type' => 'check', 'group' => 'Past History', 'col' => 2),
                    'past_cad' => array('label' => 'CAD', 'type' => 'check', 'group' => 'Past History', 'col' => 2),
                    'past_copd' => array('label' => 'COPD', 'type' => 'check', 'group' => 'Past History', 'col' => 2),
                    'past_tb' => array('label' => 'TB', 'type' => 'check', 'group' => 'Past History', 'col' => 2),
                    'past_others' => array('label' => 'Past History: Others', 'type' => 'text', 'col' => 12),
                    'personal_appetite' => array('label' => 'Appetite', 'type' => 'text', 'col' => 3),
                    'personal_smoking' => array('label' => 'Smoking', 'type' => 'text', 'col' => 3),
                    'personal_alcohol' => array('label' => 'Alcohol', 'type' => 'text', 'col' => 3),
                    'personal_addictions' => array('label' => 'Other Addictions', 'type' => 'text', 'col' => 3),
                    'personal_sleep' => array('label' => 'Sleep Disorders', 'type' => 'text', 'col' => 3),
                    'personal_diet' => array('label' => 'Diet', 'type' => 'text', 'col' => 3),
                    'personal_bowel' => array('label' => 'Bowel', 'type' => 'text', 'col' => 3),
                    'personal_bladder' => array('label' => 'Bladder', 'type' => 'text', 'col' => 3),
                    'personal_other' => array('label' => 'Personal History: Other', 'type' => 'text', 'col' => 12),
                    'family_htn' => array('label' => 'HTN', 'type' => 'check', 'group' => 'Family History', 'col' => 2),
                    'family_dm' => array('label' => 'DM', 'type' => 'check', 'group' => 'Family History', 'col' => 2),
                    'family_cad' => array('label' => 'CAD', 'type' => 'check', 'group' => 'Family History', 'col' => 2),
                    'family_copd' => array('label' => 'COPD', 'type' => 'check', 'group' => 'Family History', 'col' => 2),
                    'family_others' => array('label' => 'Family History: Others', 'type' => 'text', 'col' => 12),
                    'medical_treatment_history' => array('label' => 'Medical Treatment History', 'type' => 'textarea', 'col' => 12, 'rows' => 2),
                    'surgical_treatment_history' => array('label' => 'Surgical Treatment History', 'type' => 'textarea', 'col' => 12, 'rows' => 2),
                    'obstetric_history' => array('label' => 'Obstetric / Gynaecological History', 'type' => 'textarea', 'col' => 12, 'rows' => 2),
                    'lmp' => array('label' => 'LMP', 'type' => 'date', 'col' => 3),
                    'gestation_weeks' => array('label' => 'Gestation (weeks)', 'type' => 'text', 'col' => 2),
                    'gestation_days' => array('label' => 'Gestation (days)', 'type' => 'text', 'col' => 2),
                    'obs_g' => array('label' => 'G', 'type' => 'text', 'col' => 1),
                    'obs_p' => array('label' => 'P', 'type' => 'text', 'col' => 1),
                    'obs_l' => array('label' => 'L', 'type' => 'text', 'col' => 1),
                    'obs_a' => array('label' => 'A', 'type' => 'text', 'col' => 1),
                    'history_presenting_illness' => array('label' => 'History of Presenting Illness', 'type' => 'textarea', 'col' => 12, 'rows' => 6)
                )
            ),

            'plan' => array(
                'title' => "Doctor's Plan of Care",
                'fields' => array(
                    'provisional_diagnosis' => array('label' => 'Provisional Diagnosis', 'type' => 'textarea', 'col' => 12, 'rows' => 2),
                    'care_plan_surgical' => array('label' => 'Care Plan: Surgical', 'type' => 'textarea', 'col' => 6, 'rows' => 2),
                    'care_plan_medical' => array('label' => 'Care Plan: Medical', 'type' => 'textarea', 'col' => 6, 'rows' => 2),
                    'plan_medical_mgmt' => array('label' => 'Plan for Medical Management', 'type' => 'textarea', 'col' => 4, 'rows' => 4),
                    'plan_surgical_mgmt' => array('label' => 'Plan for Surgical Management', 'type' => 'textarea', 'col' => 4, 'rows' => 4),
                    'plan_investigations' => array('label' => 'Investigations Required', 'type' => 'textarea', 'col' => 4, 'rows' => 4),
                    'preventive_measures' => array('label' => 'Preventive Measures / Restrictions / Precautions', 'type' => 'textarea', 'col' => 12, 'rows' => 2, 'hint' => 'e.g. drug interactions'),
                    'rehabilitative_measures' => array('label' => 'Rehabilitative / Promotive Measures', 'type' => 'textarea', 'col' => 12, 'rows' => 2, 'hint' => 'e.g. conservative management')
                )
            )
        );

        return $sections;
    }

    /** Every field name in the form, flat. */
    function hms_assessment_field_names()
    {
        $names = array();
        foreach (hms_assessment_sections() as $section) {
            foreach ($section['fields'] as $name => $meta) {
                if ($meta['type'] !== 'score') {
                    $names[] = $name;
                }
            }
        }
        return $names;
    }

    /** One field's definition, or null. */
    function hms_assessment_field($name)
    {
        foreach (hms_assessment_sections() as $section) {
            if (isset($section['fields'][$name])) {
                return $section['fields'][$name];
            }
        }
        return null;
    }
}

if (!function_exists('hms_assessment_bootstrap')) {
    /** The column type behind each field type. */
    function hms_assessment_column_type($meta)
    {
        switch ($meta['type']) {
            case 'textarea':
                return 'TEXT NULL';
            case 'date':
                return 'DATE NULL';
            case 'time':
                return 'TIME NULL';
            case 'check':
                return 'TINYINT(1) NOT NULL DEFAULT 0';
            case 'select':
                return 'VARCHAR(60) NOT NULL DEFAULT \'\'';
            default:
                /* Short answers. Kept narrow on purpose: this form has over a
                   hundred of them, and MySQL caps a row at 65,535 bytes. */
                return 'VARCHAR(100) NULL';
        }
    }

    function hms_assessment_bootstrap($con)
    {
        hms_assessment_bootstrap_changes($con);

        if (!hms_table_exists($con, 'inpatient_assessments')) {
            @mysqli_query(
                $con,
                'CREATE TABLE IF NOT EXISTS inpatient_assessments (
                    id INT NOT NULL AUTO_INCREMENT,
                    assessment_no VARCHAR(40) NULL,
                    admission_id INT NOT NULL,
                    visit_id INT NULL,
                    patient_id INT NOT NULL,
                    doctor_id INT NULL,
                    gcs_total INT NULL,
                    status VARCHAR(20) NOT NULL DEFAULT \'Draft\',
                    doctor_signed_by INT NULL,
                    doctor_signed_at DATETIME NULL,
                    created_by INT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_ia_admission (admission_id),
                    KEY idx_ia_patient (patient_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'
            );
        }

        /* Form fields are added as columns; a new field in the definition
           becomes a column on the next page load. One column that will not add
           must not stop the rest. */
        if (hms_table_exists($con, 'inpatient_assessments')) {
            foreach (hms_assessment_sections() as $section) {
                foreach ($section['fields'] as $name => $meta) {
                    if ($meta['type'] === 'score' || hms_column_exists($con, 'inpatient_assessments', $name)) {
                        continue;
                    }
                    try {
                        @mysqli_query($con, 'ALTER TABLE inpatient_assessments ADD COLUMN `' . $name . '` ' . hms_assessment_column_type($meta));
                    } catch (Throwable $e) {
                        if (function_exists('error_log')) {
                            error_log('[HMS] Assessment column ' . $name . ' deferred: ' . $e->getMessage());
                        }
                    }
                }
            }
        }

        if (hms_table_exists($con, 'hms_schema_migrations')) {
            @mysqli_query(
                $con,
                "INSERT IGNORE INTO hms_schema_migrations(version, description)
                 VALUES('20260922_inpatient_initial_assessment', 'Initial Assessment and Doctor Plan of Care: inpatient_assessments, inpatient_care_plan_changes')"
            );
        }
    }

    /** The change-of-plan log, created on its own so a column failure elsewhere cannot skip it. */
    function hms_assessment_bootstrap_changes($con)
    {
        if (!hms_table_exists($con, 'inpatient_care_plan_changes')) {
            @mysqli_query(
                $con,
                'CREATE TABLE IF NOT EXISTS inpatient_care_plan_changes (
                    id INT NOT NULL AUTO_INCREMENT,
                    assessment_id INT NOT NULL,
                    admission_id INT NOT NULL,
                    change_date DATE NULL,
                    plan_type VARCHAR(30) NOT NULL DEFAULT \'\',
                    reason TEXT NULL,
                    plan_medical TEXT NULL,
                    plan_surgical TEXT NULL,
                    plan_investigations TEXT NULL,
                    doctor_id INT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_cpc_assessment (assessment_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci'
            );
        }
    }
}

/* Bootstrap must never be able to take the hospital offline. */
try {
    hms_assessment_bootstrap($con);
} catch (Throwable $e) {
    if (function_exists('error_log')) {
        error_log('[HMS] Assessment bootstrap deferred: ' . $e->getMessage());
    }
}

if (!function_exists('hms_assessment_plan_types')) {
    function hms_assessment_plan_types()
    {
        return array('Medical', 'Surgical', 'Rehabilitative', 'Preventive');
    }
}

if (!function_exists('hms_assessment_prefill')) {
    /**
     * What the hospital already knows, ready for the doctor to confirm.
     *
     * Vitals come from the newest nursing observation first, then from the
     * Outpatient Form (which holds the readings reception took at check-in).
     * Histories come from the Outpatient Form, the diagnosis from the Patient
     * Admission Form, and the rest from the patient record.
     */
    function hms_assessment_prefill($con, $admission)
    {
        $visitId = (int) $admission['visit_id'];
        $patientId = (int) $admission['patient_id'];

        $opd = ($visitId > 0 && hms_table_exists($con, 'outpatient_forms'))
            ? hms_fetch_one($con, 'SELECT * FROM outpatient_forms WHERE visit_id = ? LIMIT 1', 'i', array($visitId))
            : null;

        $admForm = ($visitId > 0 && hms_table_exists($con, 'inpatient_admission_forms'))
            ? hms_fetch_one($con, 'SELECT * FROM inpatient_admission_forms WHERE visit_id = ? LIMIT 1', 'i', array($visitId))
            : null;

        $consult = ($visitId > 0 && hms_table_exists($con, 'consultations'))
            ? hms_fetch_one($con, 'SELECT * FROM consultations WHERE visit_id = ? ORDER BY id DESC LIMIT 1', 'i', array($visitId))
            : null;

        $obs = hms_table_exists($con, 'nurse_notes')
            ? hms_fetch_one($con, 'SELECT * FROM nurse_notes WHERE admission_id = ? ORDER BY id DESC LIMIT 1', 'i', array((int) $admission['id']))
            : null;

        $pick = function ($first, $second = '') {
            $first = trim((string) $first);
            return $first !== '' ? $first : trim((string) $second);
        };

        $data = array(
            'assessment_date' => date('Y-m-d'),
            'assessment_time' => date('H:i'),
            'height' => $pick($obs ? $obs['height'] : '', ''),
            'weight' => $pick($obs ? $obs['weight'] : '', $opd ? $opd['vital_weight'] : ''),
            'bmi' => $opd ? (string) $opd['anthro_bmi'] : '',
            'pulse' => $pick($obs ? $obs['pulse'] : '', $opd ? $opd['vital_pulse'] : ''),
            'bp' => $pick($obs ? $obs['blood_pressure'] : '', $opd ? $opd['vital_bp'] : ''),
            'temp' => $pick($obs ? $obs['temperature'] : '', $opd ? $opd['vital_temp'] : ''),
            'rr' => $pick($obs && isset($obs['respiration']) ? $obs['respiration'] : '', $opd ? $opd['vital_rr'] : ''),
            'spo2' => $pick($obs && isset($obs['spo2']) ? $obs['spo2'] : '', $opd ? $opd['vital_spo2'] : ''),
            'presenting_complaints' => $opd ? (string) $opd['presenting_complaints'] : '',
            'medical_treatment_history' => $opd ? (string) $opd['mh_details'] : '',
            'surgical_treatment_history' => $opd ? (string) $opd['surgical_history'] : '',
            'obstetric_history' => $opd ? (string) $opd['obstetric_history'] : '',
            'personal_appetite' => $opd ? (string) $opd['appetite'] : '',
            'personal_diet' => $opd ? (string) $opd['dietary_requirements'] : '',
            'history_presenting_illness' => $consult ? (string) $consult['history'] : ''
        );

        if ($opd) {
            $data['past_htn'] = (int) $opd['mh_hypertension'];
            $data['past_dm'] = (int) $opd['mh_diabetes'];
            $data['past_cad'] = (int) $opd['mh_ihd'];
            $data['past_tb'] = (int) $opd['mh_tuberculosis'];
            $data['family_htn'] = (int) $opd['fh_htn'];
            $data['family_dm'] = (int) $opd['fh_dm'];
            $data['family_cad'] = (int) $opd['fh_ihd'];
            $data['family_copd'] = (int) $opd['fh_copd'];
            $data['family_others'] = (string) $opd['fh_other'];
            $data['lmp'] = $opd['obs_lmp'] ? (string) $opd['obs_lmp'] : null;
            $data['gestation_weeks'] = (string) $opd['obs_ga'];
            $data['obs_g'] = (string) $opd['obs_g'];
            $data['obs_p'] = (string) $opd['obs_p'];
            $data['obs_a'] = (string) $opd['obs_a'];
            $data['care_plan_medical'] = !empty($opd['plan_medical']) ? trim((string) $opd['plan_notes']) : '';
            $data['care_plan_surgical'] = !empty($opd['plan_surgical']) ? trim((string) $opd['plan_notes']) : '';
        }

        /* Where the patient came in: the admission form's "Admission from". */
        if ($admForm) {
            $map = array('Emergency' => 'Emergency', 'OT' => 'OT', 'Routine Admission' => 'Ward');
            $from = (string) $admForm['admission_from'];
            $data['unit_of_entry'] = isset($map[$from]) ? $map[$from] : '';
            $data['provisional_diagnosis'] = $pick($admForm['provisional_diagnosis'], $admForm['diagnosis_on_admission']);
        } else {
            $data['provisional_diagnosis'] = (string) $admission['admission_diagnosis'];
        }

        if (trim((string) $data['presenting_complaints']) === '' && $consult) {
            $data['presenting_complaints'] = (string) $consult['chief_complaint'];
        }

        return $data;
    }
}

if (!function_exists('hms_assessment_by_admission')) {
    function hms_assessment_by_admission($con, $admissionId)
    {
        if (!hms_table_exists($con, 'inpatient_assessments')) {
            return null;
        }
        return hms_fetch_one($con, 'SELECT * FROM inpatient_assessments WHERE admission_id = ? LIMIT 1', 'i', array((int) $admissionId));
    }

    /** The assessment for an admission, created from the prefill on first open. */
    function hms_assessment_ensure($con, $admission, $userId = 0)
    {
        $existing = hms_assessment_by_admission($con, (int) $admission['id']);
        if ($existing) {
            return $existing;
        }

        $data = hms_assessment_prefill($con, $admission);
        $no = 'IA-' . date('Ymd') . '-' . str_pad((string) ((int) hms_scalar($con, 'SELECT COUNT(*) + 1 FROM inpatient_assessments WHERE DATE(created_at) = CURDATE()')), 4, '0', STR_PAD_LEFT);

        $columns = array('assessment_no', 'admission_id', 'visit_id', 'patient_id', 'doctor_id', 'created_by');
        $types = 'siiiii';
        $values = array(
            $no, (int) $admission['id'], (int) $admission['visit_id'], (int) $admission['patient_id'],
            (int) $admission['doctor_id'] > 0 ? (int) $admission['doctor_id'] : null,
            (int) $userId > 0 ? (int) $userId : null
        );

        foreach ($data as $column => $value) {
            if (!hms_column_exists($con, 'inpatient_assessments', $column)) {
                continue;
            }
            $meta = hms_assessment_field($column);
            $columns[] = $column;
            $types .= ($meta && $meta['type'] === 'check') ? 'i' : 's';
            $values[] = $value;
        }

        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        hms_execute($con, 'INSERT INTO inpatient_assessments(`' . implode('`, `', $columns) . '`) VALUES(' . $placeholders . ')', $types, $values);

        return hms_assessment_by_admission($con, (int) $admission['id']);
    }
}

if (!function_exists('hms_assessment_clean')) {
    /** Read the posted form, validated field by field against the definition. */
    function hms_assessment_clean($source)
    {
        $data = array();
        foreach (hms_assessment_sections() as $section) {
            foreach ($section['fields'] as $name => $meta) {
                if ($meta['type'] === 'score') {
                    continue;
                }
                if ($meta['type'] === 'check') {
                    $data[$name] = isset($source[$name]) && $source[$name] !== '' ? 1 : 0;
                    continue;
                }
                if (!array_key_exists($name, $source)) {
                    continue;
                }
                $value = trim((string) $source[$name]);
                if ($meta['type'] === 'date') {
                    $value = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false) ? $value : null;
                } elseif ($meta['type'] === 'time') {
                    $value = preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value) ? substr($value, 0, 5) : null;
                } elseif ($meta['type'] === 'select' && $value !== '' && !in_array($value, $meta['options'], true)) {
                    $value = '';
                }
                $data[$name] = $value;
            }
        }
        return $data;
    }

    /** The GCS total, from the three chosen responses. */
    function hms_assessment_gcs_total($data)
    {
        $total = 0;
        $any = false;
        foreach (array('gcs_eye', 'gcs_verbal', 'gcs_motor') as $field) {
            $value = isset($data[$field]) ? (string) $data[$field] : '';
            if ($value !== '' && preg_match('/^(\d+)/', $value, $m)) {
                $total += (int) $m[1];
                $any = true;
            }
        }
        return $any ? $total : null;
    }

    function hms_assessment_save($con, $assessmentId, $data)
    {
        if (!$data) {
            return;
        }
        $set = array();
        $types = '';
        $values = array();
        foreach ($data as $column => $value) {
            if (!hms_column_exists($con, 'inpatient_assessments', $column)) {
                continue;
            }
            $set[] = '`' . $column . '` = ?';
            $types .= is_int($value) ? 'i' : 's';
            $values[] = $value;
        }
        if (!$set) {
            return;
        }
        $types .= 'i';
        $values[] = (int) $assessmentId;
        hms_execute($con, 'UPDATE inpatient_assessments SET ' . implode(', ', $set) . ' WHERE id = ?', $types, $values);
    }

    function hms_assessment_changes($con, $assessmentId)
    {
        if (!hms_table_exists($con, 'inpatient_care_plan_changes')) {
            return array();
        }
        return hms_fetch_all(
            $con,
            'SELECT c.*, d.doctorName FROM inpatient_care_plan_changes c
             LEFT JOIN doctors d ON d.id = c.doctor_id
             WHERE c.assessment_id = ? ORDER BY c.id DESC',
            'i',
            array((int) $assessmentId)
        );
    }
}

if (!function_exists('hms_assessment_context')) {
    /** The assessment plus the patient, admission and signature around it. */
    function hms_assessment_context($con, $assessment)
    {
        if (!$assessment) {
            return null;
        }
        $ctx = $assessment;

        $ctx['patient'] = hms_fetch_one(
            $con,
            'SELECT patient_number, first_name, middle_name, last_name, age, dob, gender, address, phone, allergies, blood_group
             FROM patients WHERE id = ? LIMIT 1',
            'i',
            array((int) $assessment['patient_id'])
        );
        $p = $ctx['patient'];
        $ctx['patient_name'] = $p ? trim($p['first_name'] . ' ' . $p['middle_name'] . ' ' . $p['last_name']) : '';

        $ctx['admission'] = hms_fetch_one(
            $con,
            'SELECT a.*, w.name AS ward_name, r.room_no, b.bed_no, d.doctorName
             FROM admissions a
             LEFT JOIN beds b ON b.id = a.bed_id
             LEFT JOIN rooms r ON r.id = b.room_id
             LEFT JOIN wards w ON w.id = r.ward_id
             LEFT JOIN doctors d ON d.id = a.doctor_id
             WHERE a.id = ? LIMIT 1',
            'i',
            array((int) $assessment['admission_id'])
        );

        $ctx['marital_status'] = '';
        if ((int) $assessment['visit_id'] > 0 && hms_table_exists($con, 'inpatient_admission_forms')) {
            $ctx['marital_status'] = (string) hms_scalar($con, 'SELECT marital_status FROM inpatient_admission_forms WHERE visit_id = ? LIMIT 1', 'i', array((int) $assessment['visit_id']));
        }

        $ctx['signed_by_name'] = '';
        if ((int) $assessment['doctor_signed_by'] > 0) {
            $ctx['signed_by_name'] = (string) hms_scalar($con, 'SELECT doctorName FROM doctors WHERE id = ? LIMIT 1', 'i', array((int) $assessment['doctor_signed_by']));
        }

        $ctx['changes'] = hms_assessment_changes($con, (int) $assessment['id']);
        return $ctx;
    }

    /** Age from the patient record, falling back to date of birth. */
    function hms_assessment_age($patient)
    {
        if (!empty($patient['age'])) {
            return (string) $patient['age'];
        }
        if (!empty($patient['dob']) && strtotime($patient['dob'])) {
            return (string) (int) floor((time() - strtotime($patient['dob'])) / 31557600);
        }
        return '';
    }
}

if (!function_exists('hms_assessment_input')) {
    /** One field as an editable control, laid out on the Bootstrap grid. */
    function hms_assessment_input($name, $meta, $value, $gcsTotal = null)
    {
        $col = isset($meta['col']) ? (int) $meta['col'] : 3;
        $label = hms_e($meta['label']) . (isset($meta['unit']) ? ' <span class="text-muted">(' . hms_e($meta['unit']) . ')</span>' : '');
        $out = '<div class="col-12 col-md-6 col-lg-' . $col . '">';

        if ($meta['type'] === 'check') {
            $out .= '<div class="form-check mt-4">'
                . '<input class="form-check-input" type="checkbox" value="1" name="' . hms_e($name) . '" id="ia_' . hms_e($name) . '"' . (!empty($value) ? ' checked' : '') . '>'
                . '<label class="form-check-label" for="ia_' . hms_e($name) . '">' . hms_e($meta['label']) . '</label></div></div>';
            return $out;
        }

        $out .= '<label class="form-label" for="ia_' . hms_e($name) . '">' . $label . '</label>';

        if ($meta['type'] === 'textarea') {
            $rows = isset($meta['rows']) ? (int) $meta['rows'] : 2;
            $out .= '<textarea class="form-control" name="' . hms_e($name) . '" id="ia_' . hms_e($name) . '" rows="' . $rows . '">' . hms_e($value) . '</textarea>';
        } elseif ($meta['type'] === 'select') {
            $out .= '<select class="form-select" name="' . hms_e($name) . '" id="ia_' . hms_e($name) . '"' . (strpos($name, 'gcs_') === 0 ? ' data-gcs="1"' : '') . '>';
            $out .= '<option value="">—</option>';
            foreach ($meta['options'] as $option) {
                $out .= '<option value="' . hms_e($option) . '"' . ((string) $value === $option ? ' selected' : '') . '>' . hms_e($option) . '</option>';
            }
            $out .= '</select>';
        } elseif ($meta['type'] === 'score') {
            $out .= '<div class="form-control bg-light fw-semibold" id="ia_gcs_total">' . ($gcsTotal !== null ? (int) $gcsTotal : '—') . '</div>';
        } else {
            $type = $meta['type'] === 'date' ? 'date' : ($meta['type'] === 'time' ? 'time' : 'text');
            $out .= '<input type="' . $type . '" class="form-control" name="' . hms_e($name) . '" id="ia_' . hms_e($name) . '" value="' . hms_e($value) . '">';
        }

        if (isset($meta['hint'])) {
            $out .= '<div class="form-text">' . hms_e($meta['hint']) . '</div>';
        }
        return $out . '</div>';
    }

    /** One field as read-only text, for the nurse's view. */
    function hms_assessment_read_value($name, $meta, $value, $gcsTotal = null)
    {
        if ($meta['type'] === 'check') {
            return '<span class="me-1"><i class="bi ' . (!empty($value) ? 'bi-check-square-fill' : 'bi-square') . '"></i></span>' . hms_e($meta['label']);
        }
        if ($meta['type'] === 'score') {
            return $gcsTotal !== null ? (string) (int) $gcsTotal : '—';
        }
        $value = trim((string) $value);
        if ($value === '') {
            return '<span class="text-muted">—</span>';
        }
        if ($meta['type'] === 'date' && strtotime($value)) {
            $value = date('d M Y', strtotime($value));
        }
        if ($meta['type'] === 'time') {
            $value = substr($value, 0, 5);
        }
        return nl2br(hms_e($value)) . (isset($meta['unit']) ? ' <span class="text-muted">' . hms_e($meta['unit']) . '</span>' : '');
    }

    /** The small script that keeps the GCS total in step with the three selects. */
    function hms_assessment_gcs_script()
    {
        return '<script>(function(){'
            . 'var box=document.getElementById("ia_gcs_total");'
            . 'if(!box){return;}'
            . 'var sels=document.querySelectorAll("[data-gcs]");'
            . 'function calc(){var t=0,any=false;sels.forEach(function(s){var m=/^([0-9]+)/.exec(s.value||"");if(m){t+=parseInt(m[1],10);any=true;}});box.textContent=any?String(t):"—";}'
            . 'sels.forEach(function(s){s.addEventListener("change",calc);});'
            . '})();</script>';
    }
}
