<?php
/**
 * Investigation and procedure catalogue data.
 *
 * Laboratory entries come from the hospital's own price list
 * ("TEST TAT & Prices"), which supplied names, turnaround times and testing
 * periods but left the price column blank - so every laboratory test is
 * seeded at 0.00 and must be priced in Admin > Investigation Catalogue
 * before a doctor can order it.
 *
 * Imaging, functional, interventional and procedure entries are a standard
 * starter list with placeholder prices, intended to be corrected in the same
 * admin screen. Re-running the seed never overwrites a price already set.
 *
 * GENERATED FILE - edit the catalogue through the admin screen, not here.
 */

if (!function_exists('hms_investigation_catalog_data')) {
    function hms_investigation_catalog_data()
    {
        return array(
        'Laboratory' => array(
            'Parasitology' => array(
                'description' => 'Malaria, urine and stool microscopy for parasites.',
                'tests' => array(
                    array(
                        'name' => 'Malaria Blood Slide (BS)',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8P)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Malaria Rapid Test (MRDT)',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8P)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Urine analysis/ Microscopy',
                        'price' => 0.00,
                        'sample' => 'Urine',
                        'container' => 'Clean-catch urine container',
                        'tat' => '30 min',
                        'period' => 'Sat - Thu (8AM-8P)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Stool for Ova/Cyst (Microscopy)',
                        'price' => 0.00,
                        'sample' => 'Stool',
                        'container' => 'Sterile stool container',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8P)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Haematology and Blood Transfusion' => array(
                'description' => 'Blood counts, morphology, grouping, coagulation and transfusion compatibility.',
                'tests' => array(
                    array(
                        'name' => 'Full Hemogram (FHG)- CBC',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Sickling Test (SCT)',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Sickle Cell Scan',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Hemoglobin Estimation (HB)',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '20 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'HB Electrophoresis',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '24 Hours',
                        'period' => 'Not set',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Erythrocyte Sedimentation Rate (ESR)',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA / ESR tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Peripheral Blood Film (PBF)',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Blood Grouping (ABO & Rhesus)',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '30 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Cross Matching/Compatibility Testing',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA + plain tube',
                        'tat' => '1 Hr 30 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Indirect Coombs Test (ICT)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain tube',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-6PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Direct Coombs Test (DCT)',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-6PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Du Test',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-6PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'CD4',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => 'Not set',
                        'period' => 'Not set',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Prothrombin Time Test/PT/INR',
                        'price' => 0.00,
                        'sample' => 'Plasma',
                        'container' => 'Citrate tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-6PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Activated Partial Thromboblastin Time (APTT)',
                        'price' => 0.00,
                        'sample' => 'Plasma',
                        'container' => 'Citrate tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-6PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Reticulocyte Count (RT)',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => 'Not set',
                        'period' => 'Not set',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'BMA',
                        'price' => 0.00,
                        'sample' => 'Bone marrow aspirate',
                        'container' => 'Slide / EDTA tube',
                        'tat' => 'Not set',
                        'period' => 'Not set',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Biochemistry' => array(
                'description' => 'Liver, renal, metabolic, lipid, electrolyte and bone chemistry.',
                'tests' => array(
                    array(
                        'name' => 'Liver Functions Test (LFTs)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Renal Function Tests (RFTs/UECs)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => 'Sat- Thursday (8AM-8PM)',
                        'period' => 'Not set',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'RBS/FBS/Post Prandial Sugar',
                        'price' => 0.00,
                        'sample' => 'Blood',
                        'container' => 'Fluoride oxalate tube',
                        'tat' => '20 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => 'Fasting sample where a fasting result is requested (8-12 hours).',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Lipid Profile',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => 'Fasting sample where a fasting result is requested (8-12 hours).',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Oral Glucose Tolerance Test (OGTT)',
                        'price' => 0.00,
                        'sample' => 'Blood',
                        'container' => 'Fluoride oxalate tube',
                        'tat' => 'Not set',
                        'period' => 'Sat - Thu',
                        'use' => '',
                        'range' => '',
                        'prep' => 'Fasting sample where a fasting result is requested (8-12 hours).',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Creatinine',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Urea',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Potassium (K)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Sodium (Na)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Chloride (Cl)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Total Protein (TP)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Direct Bilirubin',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Total Bilirubin',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'ASAT (SGOT)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'ALT (SGPT)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Albumin (ALB)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'GGT',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Total Cholesterol',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => 'Fasting sample where a fasting result is requested (8-12 hours).',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Triglycerides (TG)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => 'Fasting sample where a fasting result is requested (8-12 hours).',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'HDL',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => 'Fasting sample where a fasting result is requested (8-12 hours).',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'LDL',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => 'Fasting sample where a fasting result is requested (8-12 hours).',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Bone Profile',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Calcium (Ca)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Phosphorous',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Magnesium (Mg)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Uric Acid (UA)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Alpha- Amylase',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Immunochemistry' => array(
                'description' => 'Hormones, tumour markers, inflammatory markers and vitamin assays.',
                'tests' => array(
                    array(
                        'name' => 'HBA1C',
                        'price' => 0.00,
                        'sample' => 'Whole blood',
                        'container' => 'EDTA tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Thyroid Function Tests (TFTs)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'TSH',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'T3',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'T4',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'PSA Quantitative',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'PSA Qualitative (Rapid Test)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Beta HCG',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Hormonal Profile',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '2 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'FSH',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'LH',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Progesterone Hormone',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Prolactin Hormone (PRL)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'C-Reactive Protein (CRP) Quantitative',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Procalcitonin (PCT)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'AMH',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Seminalysis',
                        'price' => 0.00,
                        'sample' => 'Semen',
                        'container' => 'Sterile wide-mouth container',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Vitamin D3 (VITD3)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain / SST tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Serology' => array(
                'description' => 'Rapid antigen and antibody tests for infectious disease screening.',
                'tests' => array(
                    array(
                        'name' => 'Hepatitis B Surface Antigen (HBsAg)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain tube',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Hepatitis C Virus (HCV)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain tube',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Hepatitis A virus (HAV)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain tube',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'HIV 1/2.',
                        'price' => 0.00,
                        'sample' => 'Whole blood / Serum',
                        'container' => 'Capillary or EDTA',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Syphilis Test (VDRL)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain tube',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Pregnancy Test (HCG Urine)-PDT',
                        'price' => 0.00,
                        'sample' => 'Urine',
                        'container' => 'Clean-catch urine container',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Salmonella Antigen Test (SAT)-Stool',
                        'price' => 0.00,
                        'sample' => 'Stool',
                        'container' => 'Sterile stool container',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Widal Test',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain tube',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Helicobacter Pylori Antigen Test-Stool',
                        'price' => 0.00,
                        'sample' => 'Stool',
                        'container' => 'Sterile stool container',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Rheumatoid Factor (RF)',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain tube',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'ASOT',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain tube',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Crag Test (cryptococcal)',
                        'price' => 0.00,
                        'sample' => 'Serum / CSF',
                        'container' => 'Plain tube / sterile universal',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Toxoplasma',
                        'price' => 0.00,
                        'sample' => 'Serum',
                        'container' => 'Plain tube',
                        'tat' => '40 Mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Microbiology' => array(
                'description' => 'Stains, microscopy, cultures and antibiotic sensitivity testing.',
                'tests' => array(
                    array(
                        'name' => 'ZN for AFB',
                        'price' => 0.00,
                        'sample' => 'Sputum',
                        'container' => 'Sterile sputum container',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Gram Stain',
                        'price' => 0.00,
                        'sample' => 'Swab / fluid',
                        'container' => 'Sterile swab or universal',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Gene Expert',
                        'price' => 0.00,
                        'sample' => 'Sputum',
                        'container' => 'Sterile sputum container',
                        'tat' => 'Not set',
                        'period' => 'Not set',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'HVS Routine Analysis Wet Prep & GS)',
                        'price' => 0.00,
                        'sample' => 'High vaginal swab',
                        'container' => 'Sterile swab',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'TB LAM',
                        'price' => 0.00,
                        'sample' => 'Urine',
                        'container' => 'Sterile urine container',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Pus Swab Microscopy',
                        'price' => 0.00,
                        'sample' => 'Pus swab',
                        'container' => 'Sterile swab',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'CSF/ Body Fluid Analysis',
                        'price' => 0.00,
                        'sample' => 'CSF / body fluid',
                        'container' => 'Sterile universal container',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'CSF Analysis + Crag Test',
                        'price' => 0.00,
                        'sample' => 'Serum / CSF',
                        'container' => 'Plain tube / sterile universal',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'ANC Profile',
                        'price' => 0.00,
                        'sample' => 'Blood / urine',
                        'container' => 'EDTA + plain + urine container',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Blood Culture & Sensitivity',
                        'price' => 0.00,
                        'sample' => 'Blood',
                        'container' => 'Blood culture bottle',
                        'tat' => '72 Hours',
                        'period' => 'Sat - Wed (8AM- 5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Urine Culture & Sensitivity',
                        'price' => 0.00,
                        'sample' => 'Urine',
                        'container' => 'Sterile urine container',
                        'tat' => '72 Hours',
                        'period' => 'Sat - Wed (8AM- 5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Stool Culture & Sensitivity',
                        'price' => 0.00,
                        'sample' => 'Stool',
                        'container' => 'Sterile stool container',
                        'tat' => '72 Hours',
                        'period' => 'Sat - Wed (8AM- 5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Pus Swab Culture & Sensitivity',
                        'price' => 0.00,
                        'sample' => 'Pus swab',
                        'container' => 'Sterile transport swab',
                        'tat' => '72 Hours',
                        'period' => 'Sat - Wed (8AM- 5PM)',
                        'use' => '',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
        ),
        'Imaging' => array(
            'Radiography (X-Ray)' => array(
                'description' => 'Plain film radiography.',
                'tests' => array(
                    array(
                        'name' => 'X-Ray Chest',
                        'price' => 12.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Chest infection, TB screening, trauma, pre-operative assessment.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('PA', null, ''),
                            array('PA and Lateral', 16.00, ''),
                            array('AP Portable', 18.00, ''),
                        )
                    ),
                    array(
                        'name' => 'X-Ray Skull',
                        'price' => 14.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Head trauma and skull fracture assessment.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('AP and Lateral', null, ''),
                            array('Towne view', null, ''),
                        )
                    ),
                    array(
                        'name' => 'X-Ray Cervical Spine',
                        'price' => 14.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Neck trauma, radiculopathy, degenerative disease.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('AP and Lateral', null, ''),
                            array('With obliques', 18.00, ''),
                            array('Flexion / Extension', 18.00, ''),
                        )
                    ),
                    array(
                        'name' => 'X-Ray Thoracic Spine',
                        'price' => 14.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Back pain, trauma, deformity.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('AP and Lateral', null, ''),
                        )
                    ),
                    array(
                        'name' => 'X-Ray Lumbosacral Spine',
                        'price' => 15.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Low back pain, trauma, sciatica.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('AP and Lateral', null, ''),
                            array('With obliques', 19.00, ''),
                        )
                    ),
                    array(
                        'name' => 'X-Ray Abdomen',
                        'price' => 14.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Bowel obstruction, perforation, renal stones.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Supine', null, ''),
                            array('Erect', null, ''),
                            array('Supine and Erect', 18.00, ''),
                        )
                    ),
                    array(
                        'name' => 'X-Ray Pelvis',
                        'price' => 14.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Pelvic trauma, hip pain, dysplasia.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('AP', null, ''),
                            array('AP and Lateral hip', 18.00, ''),
                        )
                    ),
                    array(
                        'name' => 'X-Ray Upper Limb',
                        'price' => 12.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Fracture, dislocation and joint disease of the arm.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Shoulder', null, ''),
                            array('Humerus', null, ''),
                            array('Elbow', null, ''),
                            array('Forearm', null, ''),
                            array('Wrist', null, ''),
                            array('Hand / Fingers', null, ''),
                        )
                    ),
                    array(
                        'name' => 'X-Ray Lower Limb',
                        'price' => 12.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Fracture, dislocation and joint disease of the leg.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Hip', null, ''),
                            array('Femur', null, ''),
                            array('Knee', null, ''),
                            array('Tibia / Fibula', null, ''),
                            array('Ankle', null, ''),
                            array('Foot / Toes', null, ''),
                        )
                    ),
                    array(
                        'name' => 'X-Ray Paranasal Sinuses',
                        'price' => 13.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Chronic sinusitis assessment.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Water\'s view', null, ''),
                            array('Full series', 16.00, ''),
                        )
                    ),
                    array(
                        'name' => 'X-Ray Post-Nasal Space',
                        'price' => 13.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Adenoid hypertrophy in children.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Computed Tomography (CT)' => array(
                'description' => 'Cross-sectional CT imaging, with and without contrast.',
                'tests' => array(
                    array(
                        'name' => 'CT Brain',
                        'price' => 70.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Stroke, head injury, headache, mass lesion.',
                        'range' => '',
                        'prep' => 'Contrast studies need a recent creatinine and a 4-hour fast.',
                        'variants' => array(
                            array('Non-contrast', null, ''),
                            array('With contrast', 95.00, ''),
                            array('Non-contrast and contrast', 115.00, ''),
                        )
                    ),
                    array(
                        'name' => 'CT Paranasal Sinuses',
                        'price' => 70.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Chronic sinusitis and pre-operative FESS planning.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Non-contrast', null, ''),
                            array('With contrast', 95.00, ''),
                        )
                    ),
                    array(
                        'name' => 'CT Neck',
                        'price' => 85.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Neck mass, abscess, lymphadenopathy.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Non-contrast', null, ''),
                            array('With contrast', 110.00, ''),
                        )
                    ),
                    array(
                        'name' => 'CT Chest',
                        'price' => 85.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Lung mass, TB, interstitial disease, trauma.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Non-contrast', null, ''),
                            array('With contrast', 110.00, ''),
                            array('High resolution (HRCT)', 105.00, ''),
                            array('Pulmonary angiography (CTPA)', 140.00, ''),
                        )
                    ),
                    array(
                        'name' => 'CT Abdomen and Pelvis',
                        'price' => 100.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Abdominal pain, mass, trauma, staging.',
                        'range' => '',
                        'prep' => 'Nil by mouth 4 hours. Oral contrast given 1 hour before the scan.',
                        'variants' => array(
                            array('Non-contrast', null, ''),
                            array('With IV contrast', 130.00, ''),
                            array('Triple phase', 165.00, ''),
                        )
                    ),
                    array(
                        'name' => 'CT KUB',
                        'price' => 80.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Renal colic and urinary tract stones.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Non-contrast', null, ''),
                            array('CT Urography', 140.00, ''),
                        )
                    ),
                    array(
                        'name' => 'CT Spine',
                        'price' => 85.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Spinal trauma, degenerative disease, deformity.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Cervical', null, ''),
                            array('Thoracic', null, ''),
                            array('Lumbosacral', null, ''),
                            array('Whole spine', 150.00, ''),
                        )
                    ),
                    array(
                        'name' => 'CT Angiography',
                        'price' => 160.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '3 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Vascular occlusion, aneurysm, dissection.',
                        'range' => '',
                        'prep' => 'Requires a recent creatinine result and a 4-hour fast.',
                        'variants' => array(
                            array('Cerebral', null, ''),
                            array('Carotid', null, ''),
                            array('Aortic', null, ''),
                            array('Peripheral / Lower limb', null, ''),
                        )
                    ),
                    array(
                        'name' => 'CT Extremity',
                        'price' => 80.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Complex fracture and joint assessment.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Upper limb', null, ''),
                            array('Lower limb', null, ''),
                        )
                    ),
                )
            ),
            'Magnetic Resonance Imaging (MRI)' => array(
                'description' => 'MRI studies, with and without gadolinium contrast.',
                'tests' => array(
                    array(
                        'name' => 'MRI Brain',
                        'price' => 150.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Stroke, tumour, epilepsy, demyelination, dementia.',
                        'range' => '',
                        'prep' => 'Screen for pacemaker, metallic implants and pregnancy before booking.',
                        'variants' => array(
                            array('Without contrast', null, ''),
                            array('With contrast', 195.00, ''),
                            array('With MRA', 220.00, ''),
                        )
                    ),
                    array(
                        'name' => 'MRI Spine',
                        'price' => 155.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Disc prolapse, cord compression, infection, tumour.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Cervical', null, ''),
                            array('Thoracic', null, ''),
                            array('Lumbosacral', null, ''),
                            array('Whole spine', 280.00, ''),
                            array('With contrast', 200.00, ''),
                        )
                    ),
                    array(
                        'name' => 'MRI Abdomen',
                        'price' => 175.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Liver, pancreas and renal lesion characterisation.',
                        'range' => '',
                        'prep' => 'Nil by mouth 4 hours before the study.',
                        'variants' => array(
                            array('Without contrast', null, ''),
                            array('With contrast', 220.00, ''),
                            array('MRCP', 210.00, ''),
                        )
                    ),
                    array(
                        'name' => 'MRI Pelvis',
                        'price' => 175.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Gynaecological, prostate and rectal assessment.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Without contrast', null, ''),
                            array('With contrast', 220.00, ''),
                        )
                    ),
                    array(
                        'name' => 'MRI Joint',
                        'price' => 150.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Ligament, meniscal, cartilage and soft-tissue injury.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Knee', null, ''),
                            array('Shoulder', null, ''),
                            array('Hip', null, ''),
                            array('Ankle', null, ''),
                            array('Wrist', null, ''),
                            array('With contrast (arthrogram)', 200.00, ''),
                        )
                    ),
                    array(
                        'name' => 'MRI Angiography (MRA)',
                        'price' => 200.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Vascular assessment without ionising radiation.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Cerebral', null, ''),
                            array('Carotid', null, ''),
                            array('Renal', null, ''),
                        )
                    ),
                )
            ),
            'Ultrasound' => array(
                'description' => 'Diagnostic and Doppler ultrasound.',
                'tests' => array(
                    array(
                        'name' => 'Ultrasound Abdomen',
                        'price' => 25.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Abdominal pain, jaundice, organomegaly, masses.',
                        'range' => '',
                        'prep' => 'Fast 6 hours. Attend with a full bladder where the pelvis is included.',
                        'variants' => array(
                            array('Full abdomen', null, ''),
                            array('Upper abdomen', 20.00, ''),
                            array('Abdomen and Pelvis', 32.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Ultrasound Pelvis',
                        'price' => 25.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Pelvic pain, fibroids, ovarian and bladder assessment.',
                        'range' => '',
                        'prep' => 'Attend with a full bladder for the transabdominal study.',
                        'variants' => array(
                            array('Transabdominal', null, ''),
                            array('Transvaginal', 32.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Obstetric Ultrasound',
                        'price' => 25.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Dating, viability, growth, presentation and liquor volume.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Early pregnancy / Dating', null, ''),
                            array('Anomaly scan', 40.00, ''),
                            array('Growth and Wellbeing', 30.00, ''),
                            array('Biophysical profile', 40.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Ultrasound KUB',
                        'price' => 25.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Renal stones, hydronephrosis, bladder outflow obstruction.',
                        'range' => '',
                        'prep' => 'Attend with a full bladder.',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Ultrasound Thyroid and Neck',
                        'price' => 28.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Thyroid nodule, goitre, cervical lymphadenopathy.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Ultrasound Breast',
                        'price' => 28.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Breast lump and focal breast symptoms.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Unilateral', null, ''),
                            array('Bilateral', 36.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Ultrasound Scrotum',
                        'price' => 28.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Testicular pain, swelling, torsion, varicocele.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Ultrasound Soft Tissue',
                        'price' => 22.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Superficial lump, collection or abscess.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Doppler Ultrasound',
                        'price' => 45.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Vascular flow assessment.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Lower limb venous (DVT)', null, ''),
                            array('Lower limb arterial', null, ''),
                            array('Carotid', null, ''),
                            array('Renal artery', null, ''),
                            array('Obstetric umbilical artery', null, ''),
                        )
                    ),
                    array(
                        'name' => 'Focused Assessment (FAST) Scan',
                        'price' => 22.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '20 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Free fluid in abdominal trauma at the bedside.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Cardiac Imaging' => array(
                'description' => 'Echocardiography and cardiac structural imaging.',
                'tests' => array(
                    array(
                        'name' => 'Echocardiogram',
                        'price' => 55.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Heart failure, murmur, valve disease, cardiomyopathy.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Transthoracic (TTE)', null, ''),
                            array('Transoesophageal (TOE)', 130.00, ''),
                            array('Stress echocardiogram', 120.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Foetal Echocardiogram',
                        'price' => 70.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Suspected congenital heart disease in pregnancy.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Nuclear Medicine and Advanced Imaging' => array(
                'description' => 'PET, mammography and contrast fluoroscopy. Referral service where not available on site.',
                'tests' => array(
                    array(
                        'name' => 'PET Scan',
                        'price' => 600.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '48 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Cancer staging, restaging and treatment response.',
                        'range' => '',
                        'prep' => 'Fast 6 hours. Diabetic patients need glucose control before the study.',
                        'variants' => array(
                            array('PET-CT Whole body', null, ''),
                            array('PET-CT Regional', 480.00, ''),
                            array('PET-CT Brain', 520.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Mammography',
                        'price' => 60.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Breast cancer screening and diagnosis.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Bilateral screening', null, ''),
                            array('Diagnostic with tomosynthesis', 85.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Barium Study',
                        'price' => 55.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Dysphagia, stricture, reflux and bowel transit.',
                        'range' => '',
                        'prep' => 'Nil by mouth from midnight before the study.',
                        'variants' => array(
                            array('Barium swallow', null, ''),
                            array('Barium meal', null, ''),
                            array('Barium follow-through', 70.00, ''),
                            array('Barium enema', 75.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Intravenous Urogram (IVU)',
                        'price' => 65.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Urinary tract anatomy and obstruction.',
                        'range' => '',
                        'prep' => 'Bowel preparation the night before. Requires a recent creatinine.',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Hysterosalpingography (HSG)',
                        'price' => 70.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Tubal patency in infertility assessment.',
                        'range' => '',
                        'prep' => 'Perform in the follicular phase, days 6-11 of the cycle.',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Bone Densitometry (DEXA)',
                        'price' => 55.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Osteoporosis screening and fracture risk.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
        ),
        'Functional' => array(
            'Cardiac Function' => array(
                'description' => 'Electrical and functional assessment of the heart.',
                'tests' => array(
                    array(
                        'name' => 'Electrocardiogram (ECG)',
                        'price' => 10.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '20 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Chest pain, palpitations, arrhythmia, pre-operative screening.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Resting 12-lead', null, ''),
                            array('Rhythm strip', 8.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Exercise Tolerance Test (Treadmill ECG)',
                        'price' => 55.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Inducible ischaemia and exercise capacity.',
                        'range' => '',
                        'prep' => 'Light meal only. Bring comfortable shoes. Withhold beta blockers if advised.',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Holter Monitoring',
                        'price' => 70.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '48 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Intermittent arrhythmia and unexplained syncope.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('24 hour', null, ''),
                            array('48 hour', 95.00, ''),
                            array('7 day', 150.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Ambulatory Blood Pressure Monitoring',
                        'price' => 55.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'White-coat hypertension and nocturnal blood pressure.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Neurophysiology' => array(
                'description' => 'Electrical studies of brain, nerve and muscle.',
                'tests' => array(
                    array(
                        'name' => 'Electroencephalogram (EEG)',
                        'price' => 60.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Seizure disorders, encephalopathy, altered consciousness.',
                        'range' => '',
                        'prep' => 'Wash hair the night before. Avoid hair oil and gel.',
                        'variants' => array(
                            array('Routine awake', null, ''),
                            array('Sleep-deprived', 80.00, ''),
                            array('Video EEG 1 hour', 110.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Electromyography (EMG)',
                        'price' => 75.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Myopathy, motor neurone disease, denervation.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Nerve Conduction Study (NCS)',
                        'price' => 75.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Carpal tunnel, peripheral neuropathy, nerve injury.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Upper limb', null, ''),
                            array('Lower limb', null, ''),
                            array('Four limbs', 130.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Visual Evoked Potentials',
                        'price' => 70.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '24 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Optic nerve and demyelinating disease.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Respiratory Function' => array(
                'description' => 'Lung function and oxygenation studies.',
                'tests' => array(
                    array(
                        'name' => 'Spirometry',
                        'price' => 30.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Asthma, COPD, restrictive lung disease.',
                        'range' => '',
                        'prep' => 'Withhold short-acting bronchodilators for 6 hours where safe.',
                        'variants' => array(
                            array('Basic', null, ''),
                            array('With bronchodilator reversibility', 42.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Peak Expiratory Flow Rate',
                        'price' => 8.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '15 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Asthma monitoring and severity assessment.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Six Minute Walk Test',
                        'price' => 30.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Functional exercise capacity in cardiorespiratory disease.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Pulse Oximetry Study',
                        'price' => 12.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Overnight desaturation and oxygen requirement.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Special Senses and Other' => array(
                'description' => 'Hearing, balance and urodynamic studies.',
                'tests' => array(
                    array(
                        'name' => 'Pure Tone Audiometry',
                        'price' => 25.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Hearing loss assessment and occupational screening.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Tympanometry',
                        'price' => 20.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Middle ear effusion and eustachian tube function.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Urodynamic Study',
                        'price' => 90.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Incontinence, retention and bladder outflow obstruction.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Visual Field Test (Perimetry)',
                        'price' => 35.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Glaucoma and neurological field defects.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
        ),
        'Interventional' => array(
            'Biopsy and Cytology' => array(
                'description' => 'Tissue and cell sampling for histology and cytology.',
                'tests' => array(
                    array(
                        'name' => 'Fine Needle Aspiration Cytology (FNAC)',
                        'price' => 45.00,
                        'sample' => 'Aspirate',
                        'container' => 'Cytology slides and fixative',
                        'tat' => '72 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Thyroid, breast, lymph node and soft-tissue lumps.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Thyroid', null, ''),
                            array('Breast', null, ''),
                            array('Lymph node', null, ''),
                            array('Soft tissue', null, ''),
                            array('Ultrasound guided', 70.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Core Needle Biopsy',
                        'price' => 90.00,
                        'sample' => 'Core tissue',
                        'container' => 'Formalin pot',
                        'tat' => '5 Days',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Histological diagnosis of a solid mass.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Breast', null, ''),
                            array('Liver', 130.00, ''),
                            array('Renal', 140.00, ''),
                            array('Prostate', 150.00, ''),
                            array('Ultrasound guided', 120.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Punch Biopsy (Skin)',
                        'price' => 40.00,
                        'sample' => 'Skin tissue',
                        'container' => 'Formalin pot',
                        'tat' => '5 Days',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Undiagnosed rash, chronic ulcer, skin lesion.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Incisional Biopsy',
                        'price' => 80.00,
                        'sample' => 'Tissue',
                        'container' => 'Formalin pot',
                        'tat' => '5 Days',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Partial sampling of a large or deep lesion.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Excisional Biopsy',
                        'price' => 120.00,
                        'sample' => 'Tissue',
                        'container' => 'Formalin pot',
                        'tat' => '5 Days',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Complete removal of a small lesion for diagnosis.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Bone Marrow Aspiration and Trephine',
                        'price' => 130.00,
                        'sample' => 'Bone marrow',
                        'container' => 'EDTA tube, slides and formalin pot',
                        'tat' => '7 Days',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Leukaemia, lymphoma, unexplained cytopenia.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Endometrial Biopsy',
                        'price' => 70.00,
                        'sample' => 'Endometrial tissue',
                        'container' => 'Formalin pot',
                        'tat' => '5 Days',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Abnormal uterine bleeding and endometrial assessment.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Cervical Smear (Pap)',
                        'price' => 25.00,
                        'sample' => 'Cervical cells',
                        'container' => 'Cytology slide or liquid medium',
                        'tat' => '72 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Cervical cancer screening.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Endoscopy' => array(
                'description' => 'Direct luminal visualisation, with biopsy where indicated.',
                'tests' => array(
                    array(
                        'name' => 'Upper GI Endoscopy (OGD)',
                        'price' => 130.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Dyspepsia, haematemesis, dysphagia, ulcer disease.',
                        'range' => '',
                        'prep' => 'Nil by mouth from midnight. Arrange an escort if sedation is used.',
                        'variants' => array(
                            array('Diagnostic', null, ''),
                            array('With biopsy', 165.00, ''),
                            array('With therapeutic intervention', 220.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Colonoscopy',
                        'price' => 180.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '3 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Rectal bleeding, change in bowel habit, cancer screening.',
                        'range' => '',
                        'prep' => 'Full bowel preparation the day before. Clear fluids only from midday.',
                        'variants' => array(
                            array('Diagnostic', null, ''),
                            array('With biopsy', 215.00, ''),
                            array('With polypectomy', 280.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Flexible Sigmoidoscopy',
                        'price' => 110.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Distal colonic disease and rectal bleeding.',
                        'range' => '',
                        'prep' => 'Enema on the morning of the procedure.',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Bronchoscopy',
                        'price' => 200.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '3 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Haemoptysis, lung mass, persistent infection.',
                        'range' => '',
                        'prep' => 'Nil by mouth 6 hours. Recent chest imaging and clotting profile required.',
                        'variants' => array(
                            array('Diagnostic', null, ''),
                            array('With lavage (BAL)', 240.00, ''),
                            array('With biopsy', 265.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Cystoscopy',
                        'price' => 140.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Haematuria, recurrent UTI, bladder tumour surveillance.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Flexible diagnostic', null, ''),
                            array('Rigid with biopsy', 190.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Hysteroscopy',
                        'price' => 160.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Abnormal uterine bleeding, polyp, adhesion, infertility.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Diagnostic', null, ''),
                            array('With biopsy', 195.00, ''),
                        )
                    ),
                    array(
                        'name' => 'ERCP',
                        'price' => 320.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '4 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Obstructive jaundice, bile duct stones and strictures.',
                        'range' => '',
                        'prep' => 'Nil by mouth from midnight. Clotting profile and antibiotic cover required.',
                        'variants' => array()
                    ),
                )
            ),
            'Aspiration and Drainage' => array(
                'description' => 'Diagnostic and therapeutic fluid sampling.',
                'tests' => array(
                    array(
                        'name' => 'Lumbar Puncture',
                        'price' => 70.00,
                        'sample' => 'CSF',
                        'container' => 'Three sterile universal containers',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Meningitis, subarachnoid haemorrhage, CSF analysis.',
                        'range' => '',
                        'prep' => 'Exclude raised intracranial pressure. Check clotting and platelets first.',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Pleural Aspiration (Thoracentesis)',
                        'price' => 80.00,
                        'sample' => 'Pleural fluid',
                        'container' => 'Sterile universal and culture bottle',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Pleural effusion diagnosis and relief of breathlessness.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Diagnostic', null, ''),
                            array('Therapeutic', 110.00, ''),
                            array('Ultrasound guided', 120.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Ascitic Tap (Paracentesis)',
                        'price' => 75.00,
                        'sample' => 'Ascitic fluid',
                        'container' => 'Sterile universal and culture bottle',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Ascites diagnosis and spontaneous bacterial peritonitis.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Diagnostic', null, ''),
                            array('Therapeutic drainage', 130.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Joint Aspiration (Arthrocentesis)',
                        'price' => 65.00,
                        'sample' => 'Synovial fluid',
                        'container' => 'Sterile universal and EDTA tube',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Septic arthritis, gout, effusion.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Pericardiocentesis',
                        'price' => 220.00,
                        'sample' => 'Pericardial fluid',
                        'container' => 'Sterile universal',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Pericardial effusion and tamponade.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Abscess Aspiration',
                        'price' => 55.00,
                        'sample' => 'Pus',
                        'container' => 'Sterile transport swab and universal',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Deep collection sampling and drainage.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Chest Tube Insertion',
                        'price' => 190.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '2 Hours',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Pneumothorax, empyema, large effusion.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
        ),
        'Procedure' => array(
            'Wound Care and Minor Surgery' => array(
                'description' => 'Wound closure, dressing and minor theatre procedures.',
                'tests' => array(
                    array(
                        'name' => 'Wound Suturing',
                        'price' => 35.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Laceration repair under local anaesthetic.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Simple, under 5 cm', null, ''),
                            array('Complex or multi-layer', 60.00, ''),
                            array('Facial / cosmetic closure', 75.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Wound Dressing',
                        'price' => 12.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Routine and post-operative wound care.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Small', null, ''),
                            array('Large', 20.00, ''),
                            array('Burn dressing', 30.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Wound Debridement',
                        'price' => 60.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Removal of devitalised tissue from a chronic or infected wound.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Removal of Sutures',
                        'price' => 8.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '20 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Post-operative suture removal.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Incision and Drainage of Abscess',
                        'price' => 55.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Localised abscess drainage under local anaesthetic.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Excision of Lipoma or Sebaceous Cyst',
                        'price' => 90.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Minor lump excision under local anaesthetic.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Ingrown Toenail Removal',
                        'price' => 55.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Partial or total nail avulsion.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Partial avulsion', null, ''),
                            array('Total avulsion', 70.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Foreign Body Removal',
                        'price' => 45.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Superficial foreign body extraction.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Soft tissue', null, ''),
                            array('Ear', 35.00, ''),
                            array('Nose', 35.00, ''),
                            array('Eye', 45.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Circumcision',
                        'price' => 110.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Elective or medically indicated circumcision.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Infant', null, ''),
                            array('Child', 130.00, ''),
                            array('Adult', 160.00, ''),
                        )
                    ),
                )
            ),
            'Orthopaedic Procedures' => array(
                'description' => 'Immobilisation and fracture management.',
                'tests' => array(
                    array(
                        'name' => 'Plaster Cast Application',
                        'price' => 55.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Fracture and soft-tissue injury immobilisation.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Upper limb', null, ''),
                            array('Lower limb', 75.00, ''),
                            array('Back slab', 45.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Cast or Splint Removal',
                        'price' => 15.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Removal of plaster or synthetic cast.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Splint or Brace Application',
                        'price' => 30.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Support for sprain, strain or stable injury.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Closed Reduction of Fracture',
                        'price' => 130.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Manipulation of a displaced fracture under analgesia.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Joint Reduction (Dislocation)',
                        'price' => 110.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Reduction of a dislocated joint.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Intra-articular Injection',
                        'price' => 60.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Steroid or hyaluronic acid joint injection.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Injections, Infusions and Tubes' => array(
                'description' => 'Bedside therapeutic procedures.',
                'tests' => array(
                    array(
                        'name' => 'Intramuscular Injection',
                        'price' => 5.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '15 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Administration of a prescribed intramuscular drug.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Intravenous Cannulation',
                        'price' => 8.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '15 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'IV access for fluids or drugs.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Intravenous Infusion',
                        'price' => 15.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Administration of prescribed intravenous fluids.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Per litre', null, ''),
                            array('Blood transfusion set-up', 30.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Nebulisation',
                        'price' => 10.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Bronchodilator delivery in asthma and COPD.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Single', null, ''),
                            array('Per session of three', 25.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Oxygen Therapy',
                        'price' => 12.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Supplemental oxygen, charged per hour.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Urinary Catheterisation',
                        'price' => 35.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Retention, monitoring and bladder drainage.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array(
                            array('Male', null, ''),
                            array('Female', null, ''),
                            array('Change of catheter', 25.00, ''),
                        )
                    ),
                    array(
                        'name' => 'Nasogastric Tube Insertion',
                        'price' => 30.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Feeding, drainage and gastric decompression.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Enema',
                        'price' => 25.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Constipation and bowel preparation.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Ear Syringing',
                        'price' => 20.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Removal of impacted cerumen.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
            'Obstetric and Gynaecological Procedures' => array(
                'description' => 'Outpatient obstetric and gynaecological procedures.',
                'tests' => array(
                    array(
                        'name' => 'IUCD Insertion',
                        'price' => 45.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Long-acting reversible contraception.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'IUCD Removal',
                        'price' => 30.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Removal of an intrauterine device.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Contraceptive Implant Insertion',
                        'price' => 45.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '45 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Subdermal contraceptive implant.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Contraceptive Implant Removal',
                        'price' => 35.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '30 mins',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Removal of a subdermal implant.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Manual Vacuum Aspiration',
                        'price' => 120.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Management of incomplete miscarriage.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Cervical Cauterisation',
                        'price' => 80.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Treatment of cervical erosion.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                    array(
                        'name' => 'Perineal Repair',
                        'price' => 90.00,
                        'sample' => 'Not applicable',
                        'container' => 'Not applicable',
                        'tat' => '1 Hour',
                        'period' => 'Sat - Thu (8AM-8PM)',
                        'use' => 'Repair of perineal tear or episiotomy.',
                        'range' => '',
                        'prep' => '',
                        'variants' => array()
                    ),
                )
            ),
        ),
        );
    }
}

if (!function_exists('hms_investigation_catalog_names')) {
    /** Every catalogue name the seed owns, used to clear out stale demo tests. */
    function hms_investigation_catalog_names()
    {
        $names = array();
        foreach (hms_investigation_catalog_data() as $categories) {
            foreach ($categories as $category) {
                foreach ($category['tests'] as $test) {
                    $names[] = $test['name'];
                }
            }
        }
        return $names;
    }
}
