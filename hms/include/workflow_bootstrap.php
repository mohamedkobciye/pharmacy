<?php
/** Lightweight idempotent schema bootstrap for the clinical workflow. */
if (!function_exists('hms_index_exists')) {
    function hms_index_exists($con, $table, $index)
    {
        $table = preg_replace('/[^A-Za-z0-9_]/', '', (string) $table);
        $index = preg_replace('/[^A-Za-z0-9_]/', '', (string) $index);
        if ($table === '' || $index === '') return false;
        $tableSql = str_replace('`', '``', $table);
        $indexSql = str_replace("'", "''", $index);
        $result = mysqli_query($con, "SHOW INDEX FROM `{$tableSql}` WHERE Key_name = '{$indexSql}'");
        if (!$result) return false;
        $exists = mysqli_num_rows($result) > 0;
        mysqli_free_result($result);
        return $exists;
    }
}
if (!function_exists('hms_seed_lab_catalog_item')) {
    function hms_seed_lab_catalog_item($con, $categoryId, $name, $price, $sampleType, $normalRange, $clinicalUse, $container, $turnaround)
    {
        $existing = hms_fetch_one($con, 'SELECT id, price FROM lab_tests WHERE name = ? LIMIT 1', 's', array($name));
        if ($existing) {
            $sets = array('category_id = ?', 'sample_type = ?', 'status = "Active"');
            $types = 'is';
            $params = array((int) $categoryId, (string) $sampleType);

            if ((float) $existing['price'] <= 0 && (float) $price > 0) {
                $sets[] = 'price = ?';
                $types .= 'd';
                $params[] = (float) $price;
            }
            if (hms_column_exists($con, 'lab_tests', 'normal_range')) {
                $sets[] = 'normal_range = COALESCE(NULLIF(normal_range, ""), ?)';
                $types .= 's';
                $params[] = (string) $normalRange;
            }
            if (hms_column_exists($con, 'lab_tests', 'clinical_use')) {
                $sets[] = 'clinical_use = COALESCE(NULLIF(clinical_use, ""), ?)';
                $types .= 's';
                $params[] = (string) $clinicalUse;
            }
            if (hms_column_exists($con, 'lab_tests', 'specimen_container')) {
                $sets[] = 'specimen_container = COALESCE(NULLIF(specimen_container, ""), ?)';
                $types .= 's';
                $params[] = (string) $container;
            }
            if (hms_column_exists($con, 'lab_tests', 'turnaround_time')) {
                $sets[] = 'turnaround_time = COALESCE(NULLIF(turnaround_time, ""), ?)';
                $types .= 's';
                $params[] = (string) $turnaround;
            }

            $types .= 'i';
            $params[] = (int) $existing['id'];
            hms_execute($con, 'UPDATE lab_tests SET ' . implode(', ', $sets) . ' WHERE id = ?', $types, $params);
            return;
        }

        hms_execute(
            $con,
            'INSERT INTO lab_tests(category_id, name, price, sample_type, normal_range, status, clinical_use, specimen_container, turnaround_time)
             VALUES(?, ?, ?, ?, ?, "Active", ?, ?, ?)',
            'isdsssss',
            array((int) $categoryId, (string) $name, (float) $price, (string) $sampleType, (string) $normalRange, (string) $clinicalUse, (string) $container, (string) $turnaround)
        );
    }
}

if (!function_exists('hms_seed_common_lab_catalog')) {
    function hms_seed_common_lab_catalog($con)
    {
        if (!hms_table_exists($con, 'lab_categories') || !hms_table_exists($con, 'lab_tests')) {
            return;
        }

        $aliases = array(
            'CBC' => 'Complete Blood Count (CBC)',
            'Blood Sugar' => 'Random Blood Glucose',
            'Malaria' => 'Malaria Rapid Diagnostic Test',
            'HIV' => 'HIV 1/2 Rapid Test'
        );
        foreach ($aliases as $oldName => $newName) {
            $old = hms_fetch_one($con, 'SELECT id FROM lab_tests WHERE name = ? LIMIT 1', 's', array($oldName));
            $new = hms_fetch_one($con, 'SELECT id FROM lab_tests WHERE name = ? LIMIT 1', 's', array($newName));
            if ($old && !$new) {
                hms_execute($con, 'UPDATE lab_tests SET name = ? WHERE id = ?', 'si', array($newName, (int) $old['id']));
            }
        }

        $catalog = array(
            'Hematology' => array(
                'description' => 'Blood counts, morphology, grouping and inflammation markers.',
                'tests' => array(
                    array('Complete Blood Count (CBC)', 8.00, 'Whole blood', 'Age/sex adjusted', 'Anemia, infection, bleeding, admission baseline, antenatal care.', 'EDTA tube', 'Same day'),
                    array('Hemoglobin (Hb)', 4.00, 'Whole blood', 'Adult M 13-17 g/dL, F 12-15 g/dL', 'Screen anemia and monitor bleeding or chronic disease.', 'EDTA tube', 'Same day'),
                    array('Erythrocyte Sedimentation Rate (ESR)', 6.00, 'Whole blood', 'M 0-15 mm/hr, F 0-20 mm/hr', 'Inflammation, infection, autoimmune disease follow-up.', 'EDTA tube', 'Same day'),
                    array('Peripheral Blood Film', 10.00, 'Whole blood', 'Morphology report', 'Malaria confirmation, anemia workup, abnormal CBC review.', 'EDTA tube', 'Same day'),
                    array('Reticulocyte Count', 9.00, 'Whole blood', '0.5-2.5%', 'Bone marrow response in anemia and hemolysis.', 'EDTA tube', 'Same day'),
                    array('Blood Group and Rh', 6.00, 'Whole blood', 'ABO/Rh type', 'Transfusion, pregnancy, surgery, inpatient admission.', 'EDTA tube', 'Same day'),
                    array('Sickle Cell Screen', 8.00, 'Whole blood', 'Negative', 'Sickle cell disease screening in anemia or family history.', 'EDTA tube', 'Same day')
                )
            ),
            'Clinical Chemistry' => array(
                'description' => 'Renal, liver, metabolic, cardiac and electrolyte testing.',
                'tests' => array(
                    array('Random Blood Glucose', 4.00, 'Blood', '< 140 mg/dL typical random', 'Diabetes screening, emergency triage, altered consciousness.', 'Fluoride oxalate tube', 'Same day'),
                    array('Fasting Blood Glucose', 4.00, 'Blood', '70-99 mg/dL', 'Diabetes diagnosis and follow-up.', 'Fluoride oxalate tube', 'Same day'),
                    array('HbA1c', 14.00, 'Whole blood', '< 5.7%', 'Three-month diabetes control and diagnosis support.', 'EDTA tube', 'Same day'),
                    array('Urea', 6.00, 'Serum', '7-20 mg/dL', 'Renal function, dehydration, inpatient monitoring.', 'Plain tube', 'Same day'),
                    array('Creatinine', 6.00, 'Serum', '0.6-1.3 mg/dL', 'Renal function and drug dosing safety.', 'Plain tube', 'Same day'),
                    array('Electrolytes (Na/K/Cl)', 12.00, 'Serum', 'Na 135-145, K 3.5-5.1 mmol/L', 'Dehydration, kidney disease, vomiting, critical care.', 'Plain tube', 'Same day'),
                    array('Liver Function Test (LFT)', 18.00, 'Serum', 'Panel report', 'Jaundice, hepatitis, abdominal pain, drug monitoring.', 'Plain tube', 'Same day'),
                    array('Lipid Profile', 16.00, 'Serum', 'Panel report', 'Cardiovascular risk and chronic disease care.', 'Plain tube', 'Same day'),
                    array('Uric Acid', 8.00, 'Serum', 'M 3.4-7.0, F 2.4-6.0 mg/dL', 'Gout, renal disease, metabolic assessment.', 'Plain tube', 'Same day'),
                    array('Calcium', 8.00, 'Serum', '8.6-10.2 mg/dL', 'Bone, renal, parathyroid and critical care assessment.', 'Plain tube', 'Same day'),
                    array('Magnesium', 9.00, 'Serum', '1.7-2.2 mg/dL', 'Arrhythmia, seizures, electrolyte disturbance.', 'Plain tube', 'Same day'),
                    array('Amylase', 11.00, 'Serum', '30-110 U/L', 'Pancreatitis and acute abdominal pain.', 'Plain tube', 'Same day'),
                    array('Troponin I', 20.00, 'Serum/Plasma', 'Assay dependent', 'Chest pain and suspected myocardial infarction.', 'Plain or heparin tube', 'STAT / same day'),
                    array('C-Reactive Protein (CRP)', 12.00, 'Serum', '< 5 mg/L', 'Acute inflammation, sepsis, pneumonia, treatment response.', 'Plain tube', 'Same day')
                )
            ),
            'Microbiology' => array(
                'description' => 'Microscopy, cultures and infection confirmation tests.',
                'tests' => array(
                    array('Malaria Rapid Diagnostic Test', 7.00, 'Blood', 'Negative', 'Fever workup and malaria screening.', 'Capillary/EDTA blood', 'STAT / same day'),
                    array('Malaria Blood Film', 8.00, 'Blood', 'No parasites seen', 'Confirm malaria and estimate parasite load.', 'EDTA tube', 'Same day'),
                    array('Blood Culture and Sensitivity', 25.00, 'Blood', 'No growth', 'Sepsis, persistent fever, suspected bacteremia.', 'Culture bottle', '2-7 days'),
                    array('Urine Culture and Sensitivity', 18.00, 'Urine', 'No significant growth', 'Recurrent/complicated UTI and antibiotic guidance.', 'Sterile urine container', '2-3 days'),
                    array('Stool Culture', 18.00, 'Stool', 'No enteric pathogen isolated', 'Severe diarrhea, outbreak, dysentery investigation.', 'Sterile stool container', '2-3 days'),
                    array('Wound Swab Culture', 18.00, 'Swab', 'No growth', 'Wound infection and antibiotic selection.', 'Sterile swab', '2-3 days'),
                    array('AFB Smear', 10.00, 'Sputum', 'Negative', 'Tuberculosis screening.', 'Sterile sputum container', 'Same day'),
                    array('GeneXpert MTB/RIF', 35.00, 'Sputum', 'MTB not detected', 'Tuberculosis detection and rifampicin resistance screening.', 'Sterile sputum container', 'Same day')
                )
            ),
            'Serology and Immunology' => array(
                'description' => 'Rapid tests and immune/infectious disease markers.',
                'tests' => array(
                    array('HIV 1/2 Rapid Test', 6.00, 'Blood', 'Non-reactive', 'Routine screening, antenatal care, exposure assessment.', 'Capillary/serum/plasma', 'Same day'),
                    array('HBsAg', 8.00, 'Serum', 'Non-reactive', 'Hepatitis B screening, antenatal and pre-op care.', 'Plain tube', 'Same day'),
                    array('Hepatitis C Antibody', 9.00, 'Serum', 'Non-reactive', 'Hepatitis C screening and risk assessment.', 'Plain tube', 'Same day'),
                    array('VDRL / RPR', 7.00, 'Serum', 'Non-reactive', 'Syphilis screening, antenatal care, STI workup.', 'Plain tube', 'Same day'),
                    array('Widal Test', 8.00, 'Serum', 'Titer report', 'Typhoid fever support when clinically indicated.', 'Plain tube', 'Same day'),
                    array('H. pylori Antigen', 12.00, 'Stool', 'Negative', 'Dyspepsia and peptic ulcer disease assessment.', 'Sterile stool container', 'Same day'),
                    array('Rheumatoid Factor', 10.00, 'Serum', '< 14 IU/mL', 'Inflammatory joint disease workup.', 'Plain tube', 'Same day'),
                    array('ASO Titre', 10.00, 'Serum', '< 200 IU/mL', 'Recent streptococcal infection and rheumatic fever support.', 'Plain tube', 'Same day'),
                    array('Serum Beta-hCG', 12.00, 'Serum', 'Non-pregnant < 5 mIU/mL', 'Pregnancy confirmation and early pregnancy assessment.', 'Plain tube', 'Same day')
                )
            ),
            'Urinalysis' => array(
                'description' => 'Routine urine testing for renal, metabolic and pregnancy care.',
                'tests' => array(
                    array('Urinalysis', 5.00, 'Urine', 'Routine report', 'UTI, renal disease, antenatal checks, diabetes screening.', 'Clean-catch urine container', 'Same day'),
                    array('Urine Pregnancy Test', 5.00, 'Urine', 'Negative', 'Pregnancy screening.', 'Clean-catch urine container', 'Same day'),
                    array('Urine Microalbumin', 12.00, 'Urine', '< 30 mg/g creatinine', 'Early diabetic kidney disease screening.', 'Urine container', 'Same day')
                )
            ),
            'Stool and Parasitology' => array(
                'description' => 'Stool microscopy and gastrointestinal screening.',
                'tests' => array(
                    array('Stool Routine and Microscopy', 6.00, 'Stool', 'No ova/cysts/parasites seen', 'Diarrhea, abdominal pain, parasite screening.', 'Sterile stool container', 'Same day'),
                    array('Stool Occult Blood', 7.00, 'Stool', 'Negative', 'GI bleeding and colorectal screening support.', 'Sterile stool container', 'Same day'),
                    array('Ova and Parasites', 8.00, 'Stool', 'None seen', 'Parasitic infection assessment.', 'Sterile stool container', 'Same day')
                )
            ),
            'Hormones and Fertility' => array(
                'description' => 'Endocrine, fertility and prostate screening tests.',
                'tests' => array(
                    array('TSH', 12.00, 'Serum', '0.4-4.0 mIU/L', 'Thyroid disease screening and monitoring.', 'Plain tube', 'Same day'),
                    array('Free T4', 12.00, 'Serum', '0.8-1.8 ng/dL', 'Thyroid function assessment.', 'Plain tube', 'Same day'),
                    array('Prolactin', 14.00, 'Serum', 'Lab specific', 'Infertility, galactorrhea and pituitary assessment.', 'Plain tube', 'Same day'),
                    array('LH', 14.00, 'Serum', 'Cycle dependent', 'Fertility and menstrual disorder assessment.', 'Plain tube', 'Same day'),
                    array('FSH', 14.00, 'Serum', 'Cycle dependent', 'Fertility and ovarian/testicular function assessment.', 'Plain tube', 'Same day'),
                    array('PSA', 16.00, 'Serum', '< 4 ng/mL', 'Prostate disease screening and follow-up.', 'Plain tube', 'Same day')
                )
            ),
            'Coagulation' => array(
                'description' => 'Bleeding, clotting and anticoagulation tests.',
                'tests' => array(
                    array('PT / INR', 10.00, 'Plasma', 'INR 0.8-1.2 if not anticoagulated', 'Warfarin monitoring, bleeding workup, pre-op assessment.', 'Citrate tube', 'Same day'),
                    array('aPTT', 10.00, 'Plasma', '25-35 seconds', 'Bleeding workup and heparin monitoring.', 'Citrate tube', 'Same day'),
                    array('D-Dimer', 18.00, 'Plasma', '< 500 ng/mL FEU', 'Thrombosis evaluation when clinically indicated.', 'Citrate tube', 'Same day')
                )
            )
        );

        foreach ($catalog as $categoryName => $category) {
            $categoryRow = hms_fetch_one($con, 'SELECT id FROM lab_categories WHERE name = ? LIMIT 1', 's', array($categoryName));
            if (!$categoryRow) {
                hms_execute(
                    $con,
                    'INSERT INTO lab_categories(name, description, status) VALUES(?, ?, "Active")',
                    'ss',
                    array($categoryName, $category['description'])
                );
                $categoryId = (int) mysqli_insert_id($con);
            } else {
                $categoryId = (int) $categoryRow['id'];
                hms_execute(
                    $con,
                    'UPDATE lab_categories SET description = COALESCE(NULLIF(description, ""), ?), status = "Active" WHERE id = ?',
                    'si',
                    array($category['description'], $categoryId)
                );
            }

            foreach ($category['tests'] as $test) {
                hms_seed_lab_catalog_item($con, $categoryId, $test[0], $test[1], $test[2], $test[3], $test[4], $test[5], $test[6]);
            }
        }
    }
}

if (!function_exists('hms_bootstrap_workflow_schema')) {
    function hms_bootstrap_workflow_schema($con)
    {
        if (hms_table_exists($con, 'patients') && !hms_column_exists($con, 'patients', 'age')) {
            @mysqli_query($con, 'ALTER TABLE patients ADD COLUMN age INT NULL AFTER dob');
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS patient_visits (
          id INT NOT NULL AUTO_INCREMENT, patient_id INT NOT NULL, visit_number VARCHAR(50) NOT NULL,
          visit_type ENUM("Outpatient","Emergency","Inpatient") NOT NULL DEFAULT "Outpatient",
          appointment_id INT NULL, department_id INT NULL, doctor_id INT NULL, visit_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          priority ENUM("Normal","Urgent","Critical") NOT NULL DEFAULT "Normal",
          status ENUM("Checked-in","Waiting","With Doctor","Awaiting Payment","Lab Pending","In Laboratory","Results Ready","Completed","Cancelled") NOT NULL DEFAULT "Checked-in",
          chief_complaint TEXT NULL, created_by INT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY(id), UNIQUE KEY uq_visit_number(visit_number),
          KEY idx_patient_visit(patient_id,visit_date), KEY idx_doctor_visit(doctor_id,status,visit_date), KEY idx_visit_status(status,visit_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        if (hms_table_exists($con, 'patient_visits')) {
            @mysqli_query($con, 'ALTER TABLE patient_visits MODIFY COLUMN status ENUM("Checked-in","Waiting","With Doctor","Awaiting Payment","Lab Pending","In Laboratory","Results Ready","Completed","Cancelled") NOT NULL DEFAULT "Checked-in"');
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS lab_categories (
          id INT NOT NULL AUTO_INCREMENT, name VARCHAR(120) NOT NULL, description TEXT DEFAULT NULL,
          status ENUM("Active","Inactive") NOT NULL DEFAULT "Active", created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          PRIMARY KEY(id), UNIQUE KEY lab_categories_name_unique(name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS lab_tests (
          id INT NOT NULL AUTO_INCREMENT, category_id INT DEFAULT NULL, name VARCHAR(160) NOT NULL,
          price DECIMAL(12,2) NOT NULL DEFAULT 0.00, sample_type VARCHAR(80) DEFAULT NULL, normal_range VARCHAR(160) DEFAULT NULL,
          status ENUM("Active","Inactive") NOT NULL DEFAULT "Active", created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          clinical_use TEXT NULL, specimen_container VARCHAR(120) NULL, turnaround_time VARCHAR(80) NULL,
          PRIMARY KEY(id), UNIQUE KEY lab_tests_name_unique(name), KEY lab_tests_category_id(category_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        if (hms_table_exists($con, 'lab_tests')) {
            if (!hms_column_exists($con, 'lab_tests', 'clinical_use')) @mysqli_query($con, 'ALTER TABLE lab_tests ADD COLUMN clinical_use TEXT NULL AFTER normal_range');
            if (!hms_column_exists($con, 'lab_tests', 'specimen_container')) @mysqli_query($con, 'ALTER TABLE lab_tests ADD COLUMN specimen_container VARCHAR(120) NULL AFTER clinical_use');
            if (!hms_column_exists($con, 'lab_tests', 'turnaround_time')) @mysqli_query($con, 'ALTER TABLE lab_tests ADD COLUMN turnaround_time VARCHAR(80) NULL AFTER specimen_container');
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS invoices (
          id INT NOT NULL AUTO_INCREMENT, invoice_no VARCHAR(80) NOT NULL, patient_id INT DEFAULT NULL,
          visit_id INT NULL, invoice_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00, discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
          tax DECIMAL(12,2) NOT NULL DEFAULT 0.00, total_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
          status ENUM("Pending","Paid","Cancelled") NOT NULL DEFAULT "Pending",
          PRIMARY KEY(id), UNIQUE KEY invoices_invoice_no_unique(invoice_no), KEY fk_invoices_patient(patient_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        if (hms_table_exists($con, 'invoices') && !hms_column_exists($con, 'invoices', 'visit_id')) {
            @mysqli_query($con, 'ALTER TABLE invoices ADD COLUMN visit_id INT NULL AFTER patient_id');
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS invoice_items (
          id INT NOT NULL AUTO_INCREMENT, invoice_id INT NOT NULL,
          item_type ENUM("Consultation","Laboratory","Imaging","Functional","Interventional","Medicine","Admission","Procedure","Surgery","Other") NOT NULL,
          description VARCHAR(255) NOT NULL, quantity INT NOT NULL DEFAULT 1,
          unit_price DECIMAL(12,2) NOT NULL DEFAULT 0.00, total_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
          lab_request_id INT NULL, PRIMARY KEY(id), KEY invoice_items_invoice_id(invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        if (hms_table_exists($con, 'invoice_items')) {
            @mysqli_query($con, 'ALTER TABLE invoice_items MODIFY COLUMN item_type ENUM("Consultation","Laboratory","Imaging","Functional","Interventional","Medicine","Admission","Procedure","Surgery","Other") NOT NULL');
            if (!hms_column_exists($con, 'invoice_items', 'lab_request_id')) @mysqli_query($con, 'ALTER TABLE invoice_items ADD COLUMN lab_request_id INT NULL AFTER total_price');
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS payments (
          id INT NOT NULL AUTO_INCREMENT, invoice_id INT NOT NULL, amount DECIMAL(12,2) NOT NULL,
          payment_method ENUM("Cash","Telesom","Somtel","Bank Account") NOT NULL DEFAULT "Cash",
          reference_no VARCHAR(120) DEFAULT NULL, paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          received_by INT NULL, notes VARCHAR(255) NULL, PRIMARY KEY(id), KEY payments_invoice_id(invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        if (hms_table_exists($con, 'payments')) {
            if (!hms_column_exists($con, 'payments', 'received_by')) @mysqli_query($con, 'ALTER TABLE payments ADD COLUMN received_by INT NULL AFTER paid_at');
            if (!hms_column_exists($con, 'payments', 'notes')) @mysqli_query($con, 'ALTER TABLE payments ADD COLUMN notes VARCHAR(255) NULL AFTER received_by');
        }

        /* 2026-09-09: the hospital takes money four ways - Cash, Telesom,
         * Somtel and Bank Account (hms_payment_methods()). The column used to
         * carry seven values, two of them the old names for those same two
         * mobile-money channels. Narrowing an ENUM blanks any row still
         * holding a dropped value, so rename the history FIRST and only
         * narrow once nothing outside the four is left - otherwise the wider
         * ENUM simply stays and the screens still offer only the four. */
        if (hms_table_exists($con, 'payments')) {
            $methodType = (string) hms_scalar(
                $con,
                'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = "payments" AND COLUMN_NAME = "payment_method"'
            );
            if (stripos($methodType, "'Somtel'") === false || stripos($methodType, "'Telesom USD'") !== false) {
                @mysqli_query($con, 'ALTER TABLE payments MODIFY COLUMN payment_method ENUM("Cash","Telesom","Somtel","Bank Account","Telesom USD","Edahab USD","Card","Bank","Mobile Money") NOT NULL DEFAULT "Cash"');
                @mysqli_query($con, 'UPDATE payments SET payment_method = "Telesom" WHERE payment_method IN ("Telesom USD","Mobile Money")');
                @mysqli_query($con, 'UPDATE payments SET payment_method = "Somtel" WHERE payment_method = "Edahab USD"');
                @mysqli_query($con, 'UPDATE payments SET payment_method = "Bank Account" WHERE payment_method IN ("Bank","Card")');
                $stragglers = (int) hms_scalar($con, 'SELECT COUNT(*) FROM payments WHERE payment_method NOT IN ("Cash","Telesom","Somtel","Bank Account")');
                if ($stragglers === 0) {
                    @mysqli_query($con, 'ALTER TABLE payments MODIFY COLUMN payment_method ENUM("Cash","Telesom","Somtel","Bank Account") NOT NULL DEFAULT "Cash"');
                }
            }
        }
        if (hms_table_exists($con, 'hms_schema_migrations')) {
            $pharmacyFix=(int)hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version="20260822_pharmacy_workflow_fix"');
            if ($pharmacyFix===0 && hms_table_exists($con, 'medicines')) {
                $common=array(
                    array('Paracetamol 500mg','Paracetamol','Tablet',0.20,0.30,100,20),
                    array('Amoxicillin 500mg','Amoxicillin','Capsule',0.50,0.75,100,20),
                    array('Ibuprofen 400mg','Ibuprofen','Tablet',0.30,0.50,100,20),
                    array('Metronidazole 400mg','Metronidazole','Tablet',0.25,0.40,100,20),
                    array('Omeprazole 20mg','Omeprazole','Capsule',0.35,0.50,100,20),
                    array('Cetirizine 10mg','Cetirizine','Tablet',0.20,0.35,100,20),
                    array('Diclofenac 50mg','Diclofenac','Tablet',0.25,0.40,100,20),
                    array('Azithromycin 500mg','Azithromycin','Tablet',0.80,1.20,100,20),
                    array('Cefixime 200mg','Cefixime','Tablet',0.80,1.20,100,20),
                    array('ORS Sachet','Oral Rehydration Salts','Sachet',0.15,0.25,100,20),
                    array('Salbutamol 4mg','Salbutamol','Tablet',0.25,0.40,100,20),
                    array('Hydrocortisone Cream','Hydrocortisone','Tube',0.60,0.90,50,10)
                );
                // Use explicit inserts so this migration remains compatible with strict mysqli binding.
                foreach($common as $m){
                    $exists=(int)hms_scalar($con,'SELECT COUNT(*) FROM medicines WHERE name=?','s',array($m[0]));
                    if($exists===0){
                        hms_execute($con,'INSERT INTO medicines(name,generic_name,unit,purchase_price,sale_price,stock_quantity,reorder_level,status) VALUES(?,?,?,?,?,?,?,"Active")','sssddii',array($m[0],$m[1],$m[2],$m[3],$m[4],$m[5],$m[6]));
                    }
                }
                hms_execute($con,'INSERT INTO hms_schema_migrations(version,description) VALUES("20260822_pharmacy_workflow_fix","Pharmacy billing, payment methods and common medicine catalog")','',array());
            }
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS lab_requests (
          id INT NOT NULL AUTO_INCREMENT, patient_id INT NOT NULL, doctor_id INT DEFAULT NULL, appointment_id INT DEFAULT NULL,
          invoice_id INT NULL, visit_id INT NULL, test_id INT NOT NULL,
          status ENUM("Payment Pending","Payment Approved","Sample Collected","Processing","Result Entered","Approved","Reviewed","Cancelled","Requested","Received") NOT NULL DEFAULT "Payment Pending",
          priority ENUM("Normal","Urgent","Critical") NOT NULL DEFAULT "Normal",
          requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, paid_at DATETIME NULL, sample_collected_at DATETIME NULL,
          result_entered_at DATETIME NULL, approved_at DATETIME NULL, doctor_reviewed_at DATETIME NULL,
          updated_at DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY(id), KEY lab_requests_patient_id(patient_id), KEY lab_requests_test_id(test_id), KEY lab_requests_invoice_id(invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        if (hms_table_exists($con, 'lab_requests')) {
            if (!hms_column_exists($con, 'lab_requests', 'visit_id')) @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN visit_id INT NULL AFTER appointment_id');
            if (!hms_column_exists($con, 'lab_requests', 'invoice_id')) @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN invoice_id INT NULL AFTER appointment_id');
            if (!hms_column_exists($con, 'lab_requests', 'priority')) @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN priority ENUM("Normal","Urgent","Critical") NOT NULL DEFAULT "Normal" AFTER status');
            if (!hms_column_exists($con, 'lab_requests', 'paid_at')) @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN paid_at DATETIME NULL AFTER requested_at');
            if (!hms_column_exists($con, 'lab_requests', 'sample_collected_at')) @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN sample_collected_at DATETIME NULL AFTER paid_at');
            if (!hms_column_exists($con, 'lab_requests', 'result_entered_at')) @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN result_entered_at DATETIME NULL AFTER sample_collected_at');
            if (!hms_column_exists($con, 'lab_requests', 'approved_at')) @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN approved_at DATETIME NULL AFTER result_entered_at');
            if (!hms_column_exists($con, 'lab_requests', 'doctor_reviewed_at')) @mysqli_query($con, 'ALTER TABLE lab_requests ADD COLUMN doctor_reviewed_at DATETIME NULL AFTER approved_at');
            @mysqli_query($con, 'ALTER TABLE lab_requests MODIFY COLUMN status ENUM("Payment Pending","Payment Approved","Sample Collected","Processing","Result Entered","Approved","Reviewed","Cancelled","Requested","Received") NOT NULL DEFAULT "Payment Pending"');
            @mysqli_query($con, 'UPDATE lab_requests SET status = "Payment Pending" WHERE status = "Requested"');
            @mysqli_query($con, 'UPDATE lab_requests SET status = "Payment Approved" WHERE status = "Received"');
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS lab_results (
          id INT NOT NULL AUTO_INCREMENT, lab_request_id INT NOT NULL, result_value TEXT DEFAULT NULL,
          remarks TEXT DEFAULT NULL, approved_by INT DEFAULT NULL, approved_at DATETIME DEFAULT NULL,
          created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
          PRIMARY KEY(id), KEY lab_results_lab_request_id(lab_request_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        if (hms_table_exists($con, 'lab_results') && !hms_column_exists($con, 'lab_results', 'updated_at')) {
            @mysqli_query($con, 'ALTER TABLE lab_results ADD COLUMN updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP AFTER created_at');
        }

        if (hms_table_exists($con, 'consultations') && !hms_column_exists($con, 'consultations', 'visit_id')) @mysqli_query($con, 'ALTER TABLE consultations ADD COLUMN visit_id INT NULL AFTER id');

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS wards (id INT NOT NULL AUTO_INCREMENT, name VARCHAR(120) NOT NULL, code VARCHAR(40) DEFAULT NULL, gender_type ENUM("Mixed","Male","Female") NOT NULL DEFAULT "Mixed", floor VARCHAR(40) DEFAULT NULL, status ENUM("Active","Inactive") NOT NULL DEFAULT "Active", created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP, PRIMARY KEY(id), UNIQUE KEY uq_ward_name(name)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        if (hms_table_exists($con, 'rooms') && !hms_column_exists($con, 'rooms', 'ward_id')) @mysqli_query($con, 'ALTER TABLE rooms ADD COLUMN ward_id INT NULL AFTER id');
        if (hms_table_exists($con, 'admissions')) {
            if (!hms_column_exists($con, 'admissions', 'admission_no')) @mysqli_query($con, 'ALTER TABLE admissions ADD COLUMN admission_no VARCHAR(50) NULL AFTER id');
            if (!hms_column_exists($con, 'admissions', 'visit_id')) @mysqli_query($con, 'ALTER TABLE admissions ADD COLUMN visit_id INT NULL AFTER patient_id');
            if (!hms_column_exists($con, 'admissions', 'ward_id')) @mysqli_query($con, 'ALTER TABLE admissions ADD COLUMN ward_id INT NULL AFTER bed_id');
            if (!hms_column_exists($con, 'admissions', 'admission_diagnosis')) @mysqli_query($con, 'ALTER TABLE admissions ADD COLUMN admission_diagnosis TEXT NULL AFTER status');
            if (!hms_column_exists($con, 'admissions', 'discharge_diagnosis')) @mysqli_query($con, 'ALTER TABLE admissions ADD COLUMN discharge_diagnosis TEXT NULL AFTER admission_diagnosis');
            if (!hms_column_exists($con, 'admissions', 'discharge_summary')) @mysqli_query($con, 'ALTER TABLE admissions ADD COLUMN discharge_summary TEXT NULL AFTER discharge_diagnosis');
            if (!hms_column_exists($con, 'admissions', 'discharge_instructions')) @mysqli_query($con, 'ALTER TABLE admissions ADD COLUMN discharge_instructions TEXT NULL AFTER discharge_summary');
            if (!hms_column_exists($con, 'admissions', 'discharged_by')) @mysqli_query($con, 'ALTER TABLE admissions ADD COLUMN discharged_by INT NULL AFTER discharge_instructions');
        }
        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS inpatient_transfers (id INT NOT NULL AUTO_INCREMENT, admission_id INT NOT NULL, from_bed_id INT NULL, to_bed_id INT NOT NULL, reason TEXT NULL, transferred_by INT NULL, transferred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id), KEY idx_transfer_admission(admission_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS inpatient_discharge (id INT NOT NULL AUTO_INCREMENT, admission_id INT NOT NULL, discharge_diagnosis TEXT NULL, summary TEXT NULL, instructions TEXT NULL, follow_up_date DATE NULL, discharged_by INT NULL, discharged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id), UNIQUE KEY uq_discharge_admission(admission_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS inpatient_progress_notes (id INT NOT NULL AUTO_INCREMENT, admission_id INT NOT NULL, note_type ENUM("Doctor Round","Nursing Note","General") NOT NULL DEFAULT "General", note TEXT NOT NULL, recorded_by INT NULL, recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id), KEY idx_progress_admission(admission_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS inpatient_medications (id INT NOT NULL AUTO_INCREMENT, admission_id INT NOT NULL, medicine_id INT NULL, medicine_name VARCHAR(180) NOT NULL, dose VARCHAR(80) DEFAULT NULL, route VARCHAR(80) DEFAULT NULL, frequency VARCHAR(80) DEFAULT NULL, duration VARCHAR(80) DEFAULT NULL, status ENUM("Ordered","Administered","Stopped") NOT NULL DEFAULT "Ordered", ordered_by INT NULL, ordered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id), KEY idx_inpatient_med(admission_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        /* No placeholder ward in the clinic edition - it has no wards at all. */
        if (hms_inpatient_enabled()) {
            @mysqli_query($con, "INSERT INTO wards(name,code,gender_type,status) SELECT 'General Ward','GW','Mixed','Active' WHERE NOT EXISTS (SELECT 1 FROM wards WHERE code='GW')");
        }

        if (hms_table_exists($con, 'permissions')) {
            $perms = array(
                array('Inpatient Management','inpatient','inpatient'), array('Wards','wards','inpatient'), array('Nursing','nursing','inpatient'),
                array('Inpatient - View','inpatient.view','inpatient'), array('Inpatient - Create','inpatient.create','inpatient'), array('Inpatient - Edit','inpatient.edit','inpatient'),
                array('Nursing - View','nursing.view','inpatient'), array('Nursing - Create','nursing.create','inpatient'),
                array('Laboratory Payments','lab_payments','billing'), array('Laboratory Catalog','lab_catalog','laboratory')
            );
            foreach ($perms as $perm) {
                $name = mysqli_real_escape_string($con, $perm[0]);
                $slug = mysqli_real_escape_string($con, $perm[1]);
                $module = mysqli_real_escape_string($con, $perm[2]);
                @mysqli_query($con, "INSERT INTO permissions(name,slug,module) SELECT '$name','$slug','$module' WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug='$slug')");
            }
        }
        if (hms_table_exists($con, 'roles') && hms_table_exists($con, 'role_permissions') && hms_table_exists($con, 'permissions')) {
            @mysqli_query($con, "INSERT IGNORE INTO role_permissions(role_id,permission_id) SELECT r.id,p.id FROM roles r JOIN permissions p WHERE r.slug='nurse' AND p.slug IN ('inpatient','inpatient.view','inpatient.create','inpatient.edit','nursing','nursing.view','nursing.create')");
            @mysqli_query($con, "INSERT IGNORE INTO role_permissions(role_id,permission_id) SELECT r.id,p.id FROM roles r JOIN permissions p WHERE r.slug='pharmacist' AND p.slug IN ('invoices','payments','invoices.view','payments.view','payments.create','lab_payments')");
            @mysqli_query($con, "INSERT IGNORE INTO role_permissions(role_id,permission_id) SELECT r.id,p.id FROM roles r JOIN permissions p WHERE r.slug='laboratory-technician' AND p.slug IN ('laboratory','lab_tests','lab_categories','lab_tests.view','lab_categories.view','lab_catalog')");
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS sms_logs (
          id INT NOT NULL AUTO_INCREMENT, patient_id INT NULL, phone VARCHAR(40) NOT NULL, message TEXT NOT NULL,
          provider VARCHAR(40) NOT NULL DEFAULT "custom", status ENUM("Pending","Sent","Failed") NOT NULL DEFAULT "Pending",
          response TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id), KEY idx_sms_patient(patient_id), KEY idx_sms_status(status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        /*
         * The generic demo laboratory catalogue is no longer seeded. The
         * hospital's own price list ("TEST TAT & Prices") is the authoritative
         * catalogue and is installed by include/investigation_bootstrap.php.
         *
         * Leaving the call here re-created the demo tests on every single page
         * load, which both re-introduced tests the hospital had removed and
         * cost ~200 queries a request. hms_seed_common_lab_catalog() is kept
         * only so older deployments that call it directly do not fatal.
         */
    }
}
hms_bootstrap_workflow_schema($con);

// Clinical prescription, pharmacy, and admission workflow extension.
if (!function_exists('hms_bootstrap_clinical_flow')) {
    function hms_bootstrap_clinical_flow($con)
    {
        // Clinical disposition is separate from the visit workflow status.
        // Reception creates/checks in visits; doctors record the clinical outcome.
        if (hms_table_exists($con, 'patient_visits')) {
            $dispositionColumns = array(
                'clinical_disposition' => 'ALTER TABLE patient_visits ADD COLUMN clinical_disposition ENUM("Pending","Patient In","Patient Out","Refer","Follow-up") NOT NULL DEFAULT "Pending" AFTER status',
                'disposition_notes' => 'ALTER TABLE patient_visits ADD COLUMN disposition_notes TEXT NULL AFTER clinical_disposition',
                'referred_department_id' => 'ALTER TABLE patient_visits ADD COLUMN referred_department_id INT NULL AFTER disposition_notes',
                'referred_doctor_id' => 'ALTER TABLE patient_visits ADD COLUMN referred_doctor_id INT NULL AFTER referred_department_id',
                'disposition_by' => 'ALTER TABLE patient_visits ADD COLUMN disposition_by INT NULL AFTER referred_doctor_id',
                'disposition_at' => 'ALTER TABLE patient_visits ADD COLUMN disposition_at DATETIME NULL AFTER disposition_by',
                'follow_up_date' => 'ALTER TABLE patient_visits ADD COLUMN follow_up_date DATE NULL AFTER disposition_at'
            );
            foreach ($dispositionColumns as $column => $sql) {
                if (!hms_column_exists($con, 'patient_visits', $column)) {
                    @mysqli_query($con, $sql);
                }
            }
        }

        // The cashier counter is gone: reception takes consultation,
        // investigation and admission money, the pharmacy takes medicine.
        // Any staff member left on the old cashier role is moved to the
        // pharmacy so nobody is stranded, and the role is switched off here -
        // hms_bootstrap_retire_cashier() removes it once it is empty.
        if (hms_table_exists($con, 'roles')) {
            if (function_exists('hms_is_pharmacy') && hms_is_pharmacy()) {
                @mysqli_query($con, 'UPDATE roles SET name="Pharmacist", description="Counter sales, receiving stock, stock adjustments and pharmacy reports" WHERE slug="pharmacist"');
            } else {
                @mysqli_query($con, 'UPDATE roles SET name="Pharmacy", description="Pharmacy billing, dispensing and medicine payments" WHERE slug="pharmacist"');
            }
            $pharmacistRole = hms_fetch_one($con, 'SELECT id FROM roles WHERE slug="pharmacist" LIMIT 1');
            $cashierRole = hms_fetch_one($con, 'SELECT id FROM roles WHERE slug="cashier" LIMIT 1');
            if ($pharmacistRole && $cashierRole && hms_table_exists($con, 'staff')) {
                @mysqli_query($con, 'UPDATE staff SET role_id=' . (int)$pharmacistRole['id'] . ' WHERE role_id=' . (int)$cashierRole['id']);
                @mysqli_query($con, 'UPDATE roles SET is_active=0 WHERE id=' . (int)$cashierRole['id']);
            }
        }

        if (hms_table_exists($con, 'prescriptions')) {
            if (!hms_column_exists($con, 'prescriptions', 'visit_id')) @mysqli_query($con, 'ALTER TABLE prescriptions ADD COLUMN visit_id INT NULL AFTER id');
            @mysqli_query($con, 'ALTER TABLE prescriptions MODIFY COLUMN appointment_id INT NULL');
            @mysqli_query($con, 'ALTER TABLE prescriptions MODIFY COLUMN patient_user_id INT NULL');
            if (!hms_column_exists($con, 'prescriptions', 'invoice_id')) @mysqli_query($con, 'ALTER TABLE prescriptions ADD COLUMN invoice_id INT NULL AFTER followup_date');
            if (!hms_column_exists($con, 'prescriptions', 'status')) @mysqli_query($con, 'ALTER TABLE prescriptions ADD COLUMN status ENUM("Pending Payment","Paid","Partially Dispensed","Dispensed","Cancelled") NOT NULL DEFAULT "Pending Payment" AFTER invoice_id');
            @mysqli_query($con, 'ALTER TABLE prescriptions MODIFY COLUMN status ENUM("Pending Payment","Paid","Partially Dispensed","Dispensed","Cancelled") NOT NULL DEFAULT "Pending Payment"');
            if (!hms_index_exists($con, 'prescriptions', 'idx_prescription_visit')) {
                mysqli_query($con, 'ALTER TABLE prescriptions ADD KEY idx_prescription_visit (visit_id)');
            }
            if (!hms_index_exists($con, 'prescriptions', 'idx_prescription_invoice')) {
                mysqli_query($con, 'ALTER TABLE prescriptions ADD KEY idx_prescription_invoice (invoice_id)');
            }
        }
        if (hms_table_exists($con, 'prescription_items')) {
            if (!hms_column_exists($con, 'prescription_items', 'quantity')) @mysqli_query($con, 'ALTER TABLE prescription_items ADD COLUMN quantity INT NOT NULL DEFAULT 1 AFTER duration');
            if (!hms_column_exists($con, 'prescription_items', 'route')) @mysqli_query($con, 'ALTER TABLE prescription_items ADD COLUMN route VARCHAR(80) NULL AFTER dose');
            if (!hms_column_exists($con, 'prescription_items', 'frequency')) @mysqli_query($con, 'ALTER TABLE prescription_items ADD COLUMN frequency VARCHAR(80) NULL AFTER route');
            if (!hms_column_exists($con, 'prescription_items', 'dispensed_quantity')) @mysqli_query($con, 'ALTER TABLE prescription_items ADD COLUMN dispensed_quantity INT NOT NULL DEFAULT 0 AFTER quantity');
            if (!hms_column_exists($con, 'prescription_items', 'status')) @mysqli_query($con, 'ALTER TABLE prescription_items ADD COLUMN status ENUM("Pending","Dispensed","Partial","Unavailable") NOT NULL DEFAULT "Pending" AFTER dispensed_quantity');
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS admission_requests (
          id INT NOT NULL AUTO_INCREMENT, request_no VARCHAR(60) NOT NULL, patient_id INT NOT NULL, visit_id INT NOT NULL,
          doctor_id INT NOT NULL, diagnosis TEXT NOT NULL, reason TEXT NULL, priority ENUM("Normal","Urgent","Critical") NOT NULL DEFAULT "Normal",
          status ENUM("Requested","Payment Pending","Paid","Admitted","Cancelled") NOT NULL DEFAULT "Requested",
          invoice_id INT NULL, requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, processed_at DATETIME NULL,
          processed_by INT NULL, notes TEXT NULL, PRIMARY KEY(id), UNIQUE KEY uq_admission_request_no(request_no),
          KEY idx_admission_req_visit(visit_id), KEY idx_admission_req_status(status), KEY idx_admission_req_invoice(invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        if (hms_table_exists($con, 'admissions')) {
            @mysqli_query($con, 'ALTER TABLE admissions MODIFY COLUMN bed_id INT NULL');
            @mysqli_query($con, 'ALTER TABLE admissions MODIFY COLUMN status ENUM("Pending","Admitted","Transferred","Discharged","Cancelled") NOT NULL DEFAULT "Admitted"');
            if (!hms_index_exists($con, 'admissions', 'idx_admissions_visit')) {
                mysqli_query($con, 'ALTER TABLE admissions ADD KEY idx_admissions_visit (visit_id)');
            }
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS pharmacy_dispensing (
          id INT NOT NULL AUTO_INCREMENT, prescription_id INT NOT NULL, patient_id INT NOT NULL, pharmacist_id INT NOT NULL,
          dispensed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, status ENUM("Dispensed","Partial","Cancelled") NOT NULL DEFAULT "Dispensed",
          notes TEXT NULL, PRIMARY KEY(id), KEY idx_dispensing_prescription(prescription_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        // Permissions are intentionally additive and idempotent.
        @mysqli_query($con, 'INSERT INTO permissions(name, slug, module) SELECT "Pharmacy Prescriptions", "pharmacy.prescriptions", "pharmacy" WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug="pharmacy.prescriptions")');
        @mysqli_query($con, 'INSERT INTO permissions(name, slug, module) SELECT "Medicine Payments", "billing.medicine", "billing" WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug="billing.medicine")');
        @mysqli_query($con, 'INSERT INTO permissions(name, slug, module) SELECT "Admission Requests", "admission.requests", "inpatient" WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug="admission.requests")');
        @mysqli_query($con, 'INSERT IGNORE INTO role_permissions(role_id, permission_id) SELECT r.id,p.id FROM roles r JOIN permissions p WHERE r.slug="pharmacist" AND p.slug="pharmacy.prescriptions"');
        /* The cashier's medicine-payment grant is gone with the role. */
        @mysqli_query($con, 'INSERT IGNORE INTO role_permissions(role_id, permission_id) SELECT r.id,p.id FROM roles r JOIN permissions p WHERE r.slug IN ("doctor","super-admin") AND p.slug="admission.requests"');

        /* ----------------------------------------------------------------
         * 2026-08-28 outpatient workflow
         * Reception intake -> consultation fee -> doctor outpatient form.
         * Mirrors "SQL File/hms_outpatient_workflow.sql".
         * ---------------------------------------------------------------- */

        /* Next of kin relationship completes the reception block of the paper form. */
        if (hms_table_exists($con, 'patients') && !hms_column_exists($con, 'patients', 'emergency_contact_relationship')) {
            @mysqli_query($con, 'ALTER TABLE patients ADD COLUMN emergency_contact_relationship VARCHAR(80) NULL AFTER emergency_contact_phone');
        }

        /* The consultation-fee invoice that unlocks the visit for the doctor. */
        if (hms_table_exists($con, 'patient_visits') && !hms_column_exists($con, 'patient_visits', 'consultation_invoice_id')) {
            @mysqli_query($con, 'ALTER TABLE patient_visits ADD COLUMN consultation_invoice_id INT NULL AFTER chief_complaint');
            @mysqli_query($con, 'ALTER TABLE patient_visits ADD KEY idx_visit_consultation_invoice (consultation_invoice_id)');
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS outpatient_forms (
          id INT NOT NULL AUTO_INCREMENT,
          visit_id INT NOT NULL, patient_id INT NOT NULL, doctor_id INT NULL,
          consultant_doctor VARCHAR(160) DEFAULT NULL,
          department_unit ENUM("","Surgical","Medical","OBGYN") NOT NULL DEFAULT "",
          vital_pulse VARCHAR(30) DEFAULT NULL, vital_bp VARCHAR(30) DEFAULT NULL,
          vital_rr VARCHAR(30) DEFAULT NULL, vital_spo2 VARCHAR(30) DEFAULT NULL,
          vital_temp VARCHAR(30) DEFAULT NULL, vital_pain_score VARCHAR(30) DEFAULT NULL,
          presenting_complaints TEXT DEFAULT NULL,
          mh_diabetes TINYINT(1) NOT NULL DEFAULT 0, mh_hypertension TINYINT(1) NOT NULL DEFAULT 0,
          mh_tuberculosis TINYINT(1) NOT NULL DEFAULT 0, mh_ihd TINYINT(1) NOT NULL DEFAULT 0,
          mh_stroke TINYINT(1) NOT NULL DEFAULT 0, mh_allergy TINYINT(1) NOT NULL DEFAULT 0,
          mh_infection TINYINT(1) NOT NULL DEFAULT 0, mh_details TEXT DEFAULT NULL,
          surgical_history TEXT DEFAULT NULL,
          obs_g VARCHAR(10) DEFAULT NULL, obs_p VARCHAR(10) DEFAULT NULL, obs_a VARCHAR(10) DEFAULT NULL,
          obs_lmp DATE DEFAULT NULL, obs_ga VARCHAR(40) DEFAULT NULL,
          obs_menopause ENUM("","Yes","No") NOT NULL DEFAULT "", obstetric_history TEXT DEFAULT NULL,
          fh_dm TINYINT(1) NOT NULL DEFAULT 0, fh_htn TINYINT(1) NOT NULL DEFAULT 0,
          fh_ihd TINYINT(1) NOT NULL DEFAULT 0, fh_tb TINYINT(1) NOT NULL DEFAULT 0,
          fh_cva TINYINT(1) NOT NULL DEFAULT 0, fh_asthma TINYINT(1) NOT NULL DEFAULT 0,
          fh_carcinoma TINYINT(1) NOT NULL DEFAULT 0, fh_scd TINYINT(1) NOT NULL DEFAULT 0,
          fh_copd TINYINT(1) NOT NULL DEFAULT 0, fh_other TEXT DEFAULT NULL,
          diet_normal TINYINT(1) NOT NULL DEFAULT 0, diet_low_salt TINYINT(1) NOT NULL DEFAULT 0,
          diet_low_fat TINYINT(1) NOT NULL DEFAULT 0, diet_high_calorie TINYINT(1) NOT NULL DEFAULT 0,
          diet_diabetic TINYINT(1) NOT NULL DEFAULT 0, diet_renal TINYINT(1) NOT NULL DEFAULT 0,
          appetite ENUM("","Normal","Increased","Decreased") NOT NULL DEFAULT "",
          anthro_mac VARCHAR(30) DEFAULT NULL, anthro_tsf VARCHAR(30) DEFAULT NULL,
          anthro_bmi VARCHAR(30) DEFAULT NULL, anthro_cachexia VARCHAR(60) DEFAULT NULL,
          weight_change ENUM("","None","Loss","Gain") NOT NULL DEFAULT "",
          dietary_requirements TEXT DEFAULT NULL, dietary_restrictions TEXT DEFAULT NULL,
          food_drug_allergies TEXT DEFAULT NULL,
          clinical_findings TEXT DEFAULT NULL, investigations_labs TEXT DEFAULT NULL,
          investigations_imaging TEXT DEFAULT NULL,
          plan_surgical TINYINT(1) NOT NULL DEFAULT 0, plan_medical TINYINT(1) NOT NULL DEFAULT 0,
          plan_notes TEXT DEFAULT NULL,
          to_admit ENUM("","Yes","No") NOT NULL DEFAULT "",
          admit_unit ENUM("","Surgical","Medical","Ob/Gyn","Ward","ICU") NOT NULL DEFAULT "",
          admitting_doctor VARCHAR(160) DEFAULT NULL,
          status ENUM("Draft","Completed") NOT NULL DEFAULT "Draft",
          created_by INT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
          completed_at DATETIME NULL DEFAULT NULL,
          PRIMARY KEY(id), UNIQUE KEY uq_outpatient_visit(visit_id),
          KEY idx_outpatient_patient(patient_id), KEY idx_outpatient_doctor(doctor_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

        /* Weight vital, added after the original paper-form vitals set (2026-09-04). */
        if (hms_table_exists($con, 'outpatient_forms') && !hms_column_exists($con, 'outpatient_forms', 'vital_weight')) {
            @mysqli_query($con, 'ALTER TABLE outpatient_forms ADD COLUMN vital_weight VARCHAR(30) DEFAULT NULL AFTER vital_bp');
        }

        /*
         * Receipts, payer phone, discounts and waivers (2026-09-06).
         *
         * reference_no is deliberately left alone: it holds the Telesom/Somtel
         * or bank transaction id the money is reconciled against, so the
         * hospital's own receipt number is a separate, generated column.
         *
         * invoices.discount already existed and every invoice wrote a literal 0
         * into it, so the money model (total = subtotal - discount) needs no
         * change - only a reason, an author and a stamp, plus a Waived status so
         * a free patient is never counted as money collected.
         */
        if (hms_table_exists($con, 'payments')) {
            if (!hms_column_exists($con, 'payments', 'receipt_no')) {
                @mysqli_query($con, 'ALTER TABLE payments ADD COLUMN receipt_no VARCHAR(60) NULL AFTER id');
            }
            if (!hms_column_exists($con, 'payments', 'payer_phone')) {
                @mysqli_query($con, 'ALTER TABLE payments ADD COLUMN payer_phone VARCHAR(30) NULL AFTER reference_no');
            }
            /* Payments taken before this change still get a number, so every
               payment on file can be quoted by receipt. */
            @mysqli_query($con, 'UPDATE payments SET receipt_no = CONCAT("RCP-", LPAD(id, 6, "0")) WHERE receipt_no IS NULL OR receipt_no = ""');
            if (!hms_index_exists($con, 'payments', 'uq_payment_receipt_no')) {
                @mysqli_query($con, 'ALTER TABLE payments ADD UNIQUE KEY uq_payment_receipt_no (receipt_no)');
            }
        }

        if (hms_table_exists($con, 'invoices')) {
            if (!hms_column_exists($con, 'invoices', 'discount_reason')) {
                @mysqli_query($con, 'ALTER TABLE invoices ADD COLUMN discount_reason VARCHAR(255) NULL AFTER discount');
            }
            if (!hms_column_exists($con, 'invoices', 'discount_type')) {
                @mysqli_query($con, 'ALTER TABLE invoices ADD COLUMN discount_type VARCHAR(20) NULL AFTER discount_reason');
            }
            if (!hms_column_exists($con, 'invoices', 'discount_by')) {
                @mysqli_query($con, 'ALTER TABLE invoices ADD COLUMN discount_by INT NULL AFTER discount_type');
            }
            if (!hms_column_exists($con, 'invoices', 'discount_at')) {
                @mysqli_query($con, 'ALTER TABLE invoices ADD COLUMN discount_at DATETIME NULL AFTER discount_by');
            }
            /* Waived sits alongside Paid: the bill is settled, but by forgiveness
               rather than by money, and the reports must tell them apart. */
            @mysqli_query($con, 'ALTER TABLE invoices MODIFY COLUMN status ENUM("Pending","Paid","Cancelled","Waived") NOT NULL DEFAULT "Pending"');
        }

        /*
         * Vitals provenance (2026-09-06): reception records the vitals at
         * check-in and the doctor sees them already filled on the Outpatient
         * Form. Stamping who took them, and when, is what lets the doctor tell
         * a reading taken at the desk an hour ago from one they took themselves.
         */
        if (hms_table_exists($con, 'outpatient_forms')) {
            if (!hms_column_exists($con, 'outpatient_forms', 'vitals_recorded_by')) {
                @mysqli_query($con, 'ALTER TABLE outpatient_forms ADD COLUMN vitals_recorded_by INT NULL AFTER vital_pain_score');
            }
            if (!hms_column_exists($con, 'outpatient_forms', 'vitals_recorded_at')) {
                @mysqli_query($con, 'ALTER TABLE outpatient_forms ADD COLUMN vitals_recorded_at DATETIME NULL AFTER vitals_recorded_by');
            }
            if (!hms_column_exists($con, 'outpatient_forms', 'vitals_recorded_role')) {
                @mysqli_query($con, 'ALTER TABLE outpatient_forms ADD COLUMN vitals_recorded_role VARCHAR(40) NULL AFTER vitals_recorded_at');
            }
        }

        /*
         * "Manager" role (2026-09-06): an administrator in every respect except
         * money. It passes every admin page and permission check through
         * hms_admin_equivalent_roles(), and is turned away by
         * hms_require_billing_reports() on the Billing & Finance reports alone.
         * Created here so the role is usable without running any SQL by hand.
         */
        if (hms_table_exists($con, 'roles')) {
            @mysqli_query($con, 'INSERT INTO roles(name, slug, description, is_active)
                SELECT "Manager", "manager", "Full system access except billing and finance reports.", 1
                FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM roles WHERE slug = "manager")');
        }

        @mysqli_query($con, 'INSERT INTO permissions(name, slug, module) SELECT "Consultation Payments", "billing.consultation", "billing" WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug="billing.consultation")');
        @mysqli_query($con, 'INSERT INTO permissions(name, slug, module) SELECT "Outpatient Form", "clinical.outpatient_form", "clinical" WHERE NOT EXISTS (SELECT 1 FROM permissions WHERE slug="clinical.outpatient_form")');
        @mysqli_query($con, 'INSERT IGNORE INTO role_permissions(role_id, permission_id) SELECT r.id,p.id FROM roles r JOIN permissions p WHERE r.slug="receptionist" AND p.slug="billing.consultation"');
        @mysqli_query($con, 'INSERT IGNORE INTO role_permissions(role_id, permission_id) SELECT r.id,p.id FROM roles r JOIN permissions p WHERE r.slug IN ("doctor","super-admin") AND p.slug="clinical.outpatient_form"');

        /*
         * Doctor identity (2026-09-06).
         *
         * Clinical records key off doctors.id, but a doctor registered through
         * Staff Management only produced a staff row - so they never appeared
         * in reception's Doctor list and could not be given a patient. Each
         * staff doctor now gets a linked mirror row in `doctors`; see
         * hms_sync_staff_doctor() in hms_helpers.php.
         */
        if (hms_table_exists($con, 'staff') && !hms_column_exists($con, 'staff', 'doctor_id')) {
            @mysqli_query($con, 'ALTER TABLE staff ADD COLUMN doctor_id INT NULL DEFAULT NULL AFTER role_id');
        }
        if (hms_table_exists($con, 'staff') && hms_column_exists($con, 'staff', 'doctor_id')
            && !hms_index_exists($con, 'staff', 'idx_staff_doctor')) {
            @mysqli_query($con, 'ALTER TABLE staff ADD KEY idx_staff_doctor (doctor_id)');
        }

        if (hms_table_exists($con, 'doctors')) {
            if (!hms_column_exists($con, 'doctors', 'staff_id')) {
                @mysqli_query($con, 'ALTER TABLE doctors ADD COLUMN staff_id INT NULL DEFAULT NULL');
            }
            if (hms_column_exists($con, 'doctors', 'staff_id') && !hms_index_exists($con, 'doctors', 'uq_doctor_staff')) {
                @mysqli_query($con, 'ALTER TABLE doctors ADD UNIQUE KEY uq_doctor_staff (staff_id)');
            }
            /* Retiring a doctor cannot mean deleting the row - consultations,
               lab requests and admissions all point at it - so they are
               deactivated instead and drop out of every pick list. */
            if (!hms_column_exists($con, 'doctors', 'status')) {
                @mysqli_query($con, 'ALTER TABLE doctors ADD COLUMN status ENUM("Active","Inactive") NOT NULL DEFAULT "Active"');
            }
        }

        /* Mirror any staff doctor that is not linked yet. The query inside
           does nothing once everyone has a row, so this is cheap per request. */
        if (function_exists('hms_sync_all_staff_doctors')) {
            hms_sync_all_staff_doctors($con);
        }

        if (hms_table_exists($con, 'hms_schema_migrations')) {
            @mysqli_query($con, 'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES("20260828_outpatient_workflow", "Reception outpatient intake, consultation fee invoice and doctor outpatient form")');
        }

        hms_bootstrap_retire_cashier($con);
        hms_bootstrap_manager_permissions($con);
        hms_bootstrap_notification_targets($con);
        hms_bootstrap_second_administrator($con);
    }
}

/**
 * 2026-09-10: the cashier is gone.
 *
 * The hospital settled on two counters - reception takes consultation,
 * investigation and admission money, the pharmacy takes medicine - so the
 * standalone Cashier role has nothing left to do. Its screens were always a
 * second copy of reception's and the pharmacy's.
 *
 * The role is only deleted when nobody holds it. If a staff member is still
 * assigned, it is switched off instead: deleting it would leave that person
 * signing in to a role that no longer exists.
 */
function hms_bootstrap_retire_cashier($con)
{
    if (!hms_table_exists($con, 'roles') || !hms_table_exists($con, 'hms_schema_migrations')) {
        return;
    }
    if ((int) hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version = "20260910_retire_cashier"') > 0) {
        return;
    }

    /* The pharmacy counter kept "& Cashier" in its name from the old split. */
    @mysqli_query($con, 'UPDATE roles SET name = "Pharmacy" WHERE slug = "pharmacist" AND name LIKE "%Cashier%"');

    $cashier = hms_fetch_one($con, 'SELECT id FROM roles WHERE slug = "cashier" LIMIT 1');
    if ($cashier) {
        $roleId = (int) $cashier['id'];
        $holders = hms_table_exists($con, 'staff')
            ? (int) hms_scalar($con, 'SELECT COUNT(*) FROM staff WHERE role_id = ?', 'i', array($roleId))
            : 0;

        if ($holders === 0) {
            @mysqli_query($con, 'DELETE FROM role_permissions WHERE role_id = ' . $roleId);
            @mysqli_query($con, 'DELETE FROM roles WHERE id = ' . $roleId);
        } else {
            @mysqli_query($con, 'UPDATE roles SET is_active = 0 WHERE id = ' . $roleId);
        }
    }

    /* Medicine money is the pharmacy's now, and that grant sat with the
       cashier, so it moves across with the work. */
    $pharmacy = hms_fetch_one($con, 'SELECT id FROM roles WHERE slug = "pharmacist" LIMIT 1');
    if ($pharmacy && hms_table_exists($con, 'permissions') && hms_table_exists($con, 'role_permissions')) {
        foreach (array('billing.medicine', 'pharmacy.billing', 'pharmacy.prescriptions', 'pharmacy.price_list') as $slug) {
            $permission = hms_fetch_one($con, 'SELECT id FROM permissions WHERE slug = ? LIMIT 1', 's', array($slug));
            if ($permission) {
                hms_execute(
                    $con,
                    'INSERT IGNORE INTO role_permissions(role_id, permission_id) VALUES(?, ?)',
                    'ii',
                    array((int) $pharmacy['id'], (int) $permission['id'])
                );
            }
        }
    }

    /*
     * The doctor's own screens are gated by hms_require_role('doctor'), so the
     * role ran with only four permission rows on file and the Roles &
     * Permissions screen showed almost nothing against it. Record the tasks the
     * doctor already performs, so what is on screen matches what the role can
     * actually do and can be tightened from there.
     */
    /* Make sure the task rows exist first - they are normally created the next
       time someone opens Roles & Permissions, which may be after this runs. */
    if (function_exists('hms_sync_module_permissions')) {
        hms_sync_module_permissions($con);
    }

    $doctor = hms_fetch_one($con, 'SELECT id FROM roles WHERE slug = "doctor" LIMIT 1');
    if ($doctor && hms_table_exists($con, 'permissions') && hms_table_exists($con, 'role_permissions')) {
        $doctorTasks = array(
            'clinical.outpatient_form',
            'clinical.consultation',
            'clinical.prescribing',
            'investigations',
            'investigations.order',
            'admission.requests',
            'reports.clinical',
            'patients.view'
        );
        foreach ($doctorTasks as $slug) {
            $permission = hms_fetch_one($con, 'SELECT id FROM permissions WHERE slug = ? LIMIT 1', 's', array($slug));
            if ($permission) {
                hms_execute(
                    $con,
                    'INSERT IGNORE INTO role_permissions(role_id, permission_id) VALUES(?, ?)',
                    'ii',
                    array((int) $doctor['id'], (int) $permission['id'])
                );
            }
        }
    }

    @mysqli_query($con, 'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES("20260910_retire_cashier", "Cashier role retired - reception and pharmacy are the two payment counters")');
}

/**
 * 2026-09-12: a second full administrator account.
 *
 * Added at the hospital's request so administration is not tied to one login.
 * The password is stored only as a bcrypt hash - the plain text is never in
 * this file, in the database, or in any log.
 *
 * It is created ONLY if the username is free. That matters: once the password
 * is changed from the console, a later run must not quietly reset it back.
 */
function hms_bootstrap_second_administrator($con)
{
    if (!hms_table_exists($con, 'admin') || !hms_table_exists($con, 'hms_schema_migrations')) {
        return;
    }
    if ((int) hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version = "20260912_second_admin"') > 0) {
        return;
    }

    $existing = hms_fetch_one($con, 'SELECT id FROM admin WHERE username = ? LIMIT 1', 's', array('admin'));
    if (!$existing) {
        hms_execute(
            $con,
            'INSERT INTO admin(username, password, updationDate) VALUES(?, ?, ?)',
            'sss',
            array(
                'admin',
                /* bcrypt of the password the hospital chose; change it from
                   Change Password after the first sign-in. */
                '$2y$12$LN2sYzPBiTIHZxVESpTb3OimbrDcvERHKZ456yqwyj.Ov8BEJxE6q',
                date('d-m-Y h:i:s A')
            )
        );
    }

    @mysqli_query($con, 'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES("20260912_second_admin", "Second full administrator account")');
}

/**
 * 2026-09-10: alerts could never reach the laboratory.
 *
 * notifications.user_type was VARCHAR(20) and the role slug
 * "laboratory-technician" is 21 characters, so every alert addressed to the
 * laboratory was silently stored one letter short and could never match the
 * role it was meant for. Widen the column and repair the truncated rows.
 */
function hms_bootstrap_notification_targets($con)
{
    if (!hms_table_exists($con, 'notifications')) {
        return;
    }
    $type = (string) hms_scalar(
        $con,
        'SELECT COLUMN_TYPE FROM information_schema.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = "notifications" AND COLUMN_NAME = "user_type"'
    );
    if (stripos($type, 'varchar(20)') !== false) {
        @mysqli_query($con, 'ALTER TABLE notifications MODIFY COLUMN user_type VARCHAR(60) NOT NULL');
    }
    /* Cheap and idempotent: after the widening these rows can be addressed properly. */
    @mysqli_query($con, 'UPDATE notifications SET user_type = "laboratory-technician" WHERE user_type = "laboratory-technicia"');
}

/**
 * 2026-09-10: the Manager becomes a role whose access can be managed.
 *
 * Manager used to be an administrator in code - it answered yes to every
 * permission question, so Roles & Permissions could only show it as
 * "Unrestricted" with nothing to tick. It now reaches the admin area but is
 * granted screen by screen like any other role.
 *
 * The starting grant is exactly what the Manager can do today: everything in
 * the catalogue except money. Nothing it currently uses stops working on the
 * day this ships - the super administrator tightens it from the screen
 * afterwards.
 */
function hms_bootstrap_manager_permissions($con)
{
    if (!hms_table_exists($con, 'roles') || !hms_table_exists($con, 'permissions')
        || !hms_table_exists($con, 'role_permissions') || !hms_table_exists($con, 'hms_schema_migrations')) {
        return;
    }
    if ((int) hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version = "20260910_manager_permissions"') > 0) {
        return;
    }

    $manager = hms_fetch_one($con, 'SELECT id FROM roles WHERE slug = "manager" LIMIT 1');
    if ($manager && function_exists('hms_permission_tasks')) {

        if (function_exists('hms_sync_module_permissions')) {
            hms_sync_module_permissions($con);
        }

        /* Money stays out - the Manager has never been allowed to read it,
           and hms_role_sees_billing_reports() blocks the reports separately. */
        $withheld = array('invoices', 'payments', 'consultation_payments', 'investigation_payments',
                          'admission_payments', 'medicine_payments', 'laboratory_payments',
                          'billing_discounts', 'reports_billing', 'reports_revenue');

        foreach (hms_permission_tasks() as $slug => $task) {
            if (in_array($task['module'], $withheld, true)) {
                continue;
            }
            $permission = hms_fetch_one($con, 'SELECT id FROM permissions WHERE slug = ? LIMIT 1', 's', array($slug));
            if ($permission) {
                hms_execute(
                    $con,
                    'INSERT IGNORE INTO role_permissions(role_id, permission_id) VALUES(?, ?)',
                    'ii',
                    array((int) $manager['id'], (int) $permission['id'])
                );
            }
        }
    }

    @mysqli_query($con, 'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES("20260910_manager_permissions", "Manager is a restricted role - its access is granted from Roles and Permissions")');
}

hms_bootstrap_clinical_flow($con);

/*
 * Clinic edition (HMS_EDITION = 'clinic' in brand.php). Outpatient only, so
 * the Nurse role - whose whole job is the wards - is switched off once, but
 * only when no active staff member still holds it: an account is never left
 * without a role it can sign in with. Wards, rooms and beds are not touched;
 * the clinic simply never shows them, so a hospital database switched to
 * the clinic edition keeps all of its history.
 */
function hms_bootstrap_clinic_edition($con)
{
    if (!function_exists('hms_inpatient_enabled') || hms_inpatient_enabled()) {
        return;
    }
    if (!hms_table_exists($con, 'hms_schema_migrations') || !hms_table_exists($con, 'roles')) {
        return;
    }
    $version = '20261027_clinic_edition';
    if ((int) hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version = ?', 's', array($version)) > 0) {
        return;
    }
    $nurse = hms_fetch_one($con, 'SELECT id FROM roles WHERE slug = "nurse" LIMIT 1');
    if ($nurse) {
        $holders = hms_table_exists($con, 'staff')
            ? (int) hms_scalar($con, 'SELECT COUNT(*) FROM staff WHERE role_id = ? AND status = "Active"', 'i', array((int) $nurse['id']))
            : 0;
        if ($holders === 0) {
            hms_execute($con, 'UPDATE roles SET is_active = 0 WHERE id = ?', 'i', array((int) $nurse['id']));
        }
    }
    hms_execute(
        $con,
        'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES(?, ?)',
        'ss',
        array($version, 'Clinic edition: outpatient only - Nurse role switched off, inpatient screens hidden')
    );
}

try {
    hms_bootstrap_clinic_edition($con);
} catch (Throwable $e) {
    if (function_exists('error_log')) {
        error_log('[HMS] Clinic edition migration deferred: ' . $e->getMessage());
    }
}
?>
