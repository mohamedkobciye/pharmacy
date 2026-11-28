<?php
/**
 * Pharmacy catalogue data, from the hospital's own Pharmacy Price List.
 *
 * The template supplied product names, strengths and dosage forms but left
 * the Price column blank throughout, so every product is seeded at 0.00 and
 * has to be priced by the pharmacy on the Price List screen before it can be
 * billed. Re-running the seed never overwrites a price or a stock figure.
 *
 * Dosage forms are normalised on the way in: the template writes the same
 * form as "Tabs", "Tablets" and "Tablet", which would otherwise become three
 * separate things in the dropdowns.
 *
 * GENERATED FILE - maintain the catalogue on the Price List screen, not here.
 */

if (!function_exists('hms_pharmacy_catalog_data')) {
    function hms_pharmacy_catalog_data()
    {
        return array(
            'Oral Medicines' => array(
                'description' => 'Tablets, capsules, syrups and oral powders.',
                'items' => array(
                    array('code' => '007', 'name' => 'Ova care Caps', 'strength' => '', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '008', 'name' => 'Glomid', 'strength' => '50mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '010', 'name' => 'Amlodipine', 'strength' => '10mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '011', 'name' => 'Omeprazole', 'strength' => '40mg', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '013', 'name' => 'Azithromycin', 'strength' => '500mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '014', 'name' => 'Paracetamol', 'strength' => '500mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '015', 'name' => 'Acetaminophen/Paracetamol', 'strength' => '500 mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '023', 'name' => 'Water for Injection', 'strength' => '', 'form' => 'Liquid', 'unit' => 'Bottle'),
                    array('code' => '024', 'name' => 'Ibuprofen', 'strength' => '400mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '025', 'name' => 'Vitamin D3', 'strength' => '1000 IU', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '026', 'name' => 'Diclofenac', 'strength' => '50MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '027', 'name' => 'Diclofenac', 'strength' => '100MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '031', 'name' => 'Augmentin', 'strength' => '625 mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '032', 'name' => 'Amoxyclav', 'strength' => '625mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '034', 'name' => 'Vitamin B complex', 'strength' => '', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '041', 'name' => 'Tramadol', 'strength' => '50MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '045', 'name' => 'Ciprofloxacin', 'strength' => '500mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '048', 'name' => 'Clindamycin', 'strength' => '300mg', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '050', 'name' => 'Rifampicin', 'strength' => '300mg', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '051', 'name' => 'Amitriptyline', 'strength' => '25mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '052', 'name' => 'Duphaston', 'strength' => '10mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '061', 'name' => 'Vadzole Forte', 'strength' => '40mg', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '062', 'name' => 'Vesium', 'strength' => '40MG', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '063', 'name' => 'Vesium', 'strength' => '20MG', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '065', 'name' => 'Ampicillin', 'strength' => '500mg', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '066', 'name' => 'Doxycycline', 'strength' => '100MG', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '067', 'name' => 'Minivit Tab', 'strength' => '', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '068', 'name' => 'Feroglobin', 'strength' => '', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '069', 'name' => 'Folic Acid', 'strength' => '', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '070', 'name' => 'Refcon/Gaviscon', 'strength' => '200ml', 'form' => 'Syrup', 'unit' => 'Bottle'),
                    array('code' => '071', 'name' => 'Vadzi/Azithromycin', 'strength' => '500mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '087', 'name' => 'Levathrocin', 'strength' => '25MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '088', 'name' => 'Levathrocin', 'strength' => '50MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '089', 'name' => 'Levathrocin', 'strength' => '100MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '091', 'name' => 'Progesterone', 'strength' => '400 mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '092', 'name' => 'Primolut-N (Norethisterone)', 'strength' => '5MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '093', 'name' => 'Clomid', 'strength' => '50MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '094', 'name' => 'Pregnacare Breastfeeding', 'strength' => '', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '095', 'name' => 'Misoprostol', 'strength' => '200MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '096', 'name' => 'Choice Oral Contraceptive Pills', 'strength' => '', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '097', 'name' => 'Defstone/ Dydrogesterone', 'strength' => '10mg', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '098', 'name' => 'Naphroxen', 'strength' => '500MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '099', 'name' => 'Coldsan', 'strength' => '', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '101', 'name' => 'Enalapril', 'strength' => '5MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '102', 'name' => 'Sefal (Sinnarizin)', 'strength' => '', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '108', 'name' => 'Diamide', 'strength' => '500MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '109', 'name' => 'Glibenclamide', 'strength' => '5MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '110', 'name' => 'Metformin', 'strength' => '500MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '111', 'name' => 'Loperamide', 'strength' => '2MG', 'form' => 'Capsule', 'unit' => 'Capsule'),
                    array('code' => '112', 'name' => 'Cystone', 'strength' => '60s', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '114', 'name' => 'Doramycin', 'strength' => '3MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '116', 'name' => 'Refcon', 'strength' => '200Ml', 'form' => 'Syrup', 'unit' => 'Bottle'),
                    array('code' => '117', 'name' => 'Renal S-N (Hexamine)', 'strength' => '500mg', 'form' => 'Sachet', 'unit' => 'Sachet'),
                    array('code' => '118', 'name' => 'Zinc Sulfate', 'strength' => '20MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '119', 'name' => 'Navidoxine (Meclizine, B6)', 'strength' => '', 'form' => 'Tablet', 'unit' => 'Tablet'),
                    array('code' => '121', 'name' => 'Cefuxime', 'strength' => '400MG', 'form' => 'Tablet', 'unit' => 'Tablet'),
                )
            ),
            'Injections and Infusions' => array(
                'description' => 'Parenteral medicines and IV fluids.',
                'items' => array(
                    array('code' => '001', 'name' => 'Ceftriaxone Inj.', 'strength' => '1G', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '003', 'name' => 'Avil', 'strength' => '45/5mg', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '009', 'name' => 'Vitamin B complex', 'strength' => '10ml', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '012', 'name' => 'Metronidazole/Flagyl', 'strength' => '500MG', 'form' => 'Infusion', 'unit' => 'Bottle'),
                    array('code' => '016', 'name' => 'Paracetamol', 'strength' => '1G', 'form' => 'Infusion', 'unit' => 'Bottle'),
                    array('code' => '019', 'name' => 'Hydrocortisone inj.', 'strength' => '', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '020', 'name' => 'Buscopan', 'strength' => '', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '022', 'name' => 'Furosemide', 'strength' => '', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '036', 'name' => 'RL', 'strength' => '500 ml', 'form' => 'Infusion', 'unit' => 'Bottle'),
                    array('code' => '037', 'name' => 'NS', 'strength' => '500 ml', 'form' => 'Infusion', 'unit' => 'Bottle'),
                    array('code' => '038', 'name' => 'NS', 'strength' => '100ML', 'form' => 'Infusion', 'unit' => 'Bottle'),
                    array('code' => '039', 'name' => 'Dextrose 5% Glucose', 'strength' => '500ML', 'form' => 'Infusion', 'unit' => 'Bottle'),
                    array('code' => '040', 'name' => 'Tramadol', 'strength' => '', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '042', 'name' => 'Gentamycin', 'strength' => '80MG', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '046', 'name' => 'Ciprofloxacin', 'strength' => '500MG', 'form' => 'Infusion', 'unit' => 'Bottle'),
                    array('code' => '047', 'name' => 'Clindamycin', 'strength' => '500MG', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '054', 'name' => 'Human Albumin', 'strength' => '', 'form' => 'Infusion', 'unit' => 'Bottle'),
                    array('code' => '055', 'name' => 'Enoxaparin', 'strength' => '4000 IU', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '056', 'name' => 'Dexamethasone', 'strength' => '4MG', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '057', 'name' => 'Calcium Gluconate', 'strength' => '', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '059', 'name' => 'Diclofenac', 'strength' => '', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '060', 'name' => 'Vadzole', 'strength' => '40MG', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '064', 'name' => 'Acephan', 'strength' => '1G / 100 ml', 'form' => 'Infusion', 'unit' => 'Bottle'),
                    array('code' => '072', 'name' => 'Morphine', 'strength' => '10MG', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '073', 'name' => 'Diazepam', 'strength' => '', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '084', 'name' => 'Ephidrine', 'strength' => '', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '086', 'name' => 'Buvacain/Lignocaine', 'strength' => '', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '090', 'name' => 'Hydroxyprogesterone', 'strength' => '250mg', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '100', 'name' => 'Largopen (Ampicillin)', 'strength' => '1G', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '115', 'name' => 'Vankomisin', 'strength' => '1000000IU', 'form' => 'Injection', 'unit' => 'Vial'),
                    array('code' => '122', 'name' => 'Aminophylline', 'strength' => '', 'form' => 'Injection', 'unit' => 'Vial'),
                )
            ),
            'Topical and Rectal Preparations' => array(
                'description' => 'Creams, gels, suppositories and solutions.',
                'items' => array(
                    array('code' => '002', 'name' => 'Enema', 'strength' => '135 ml', 'form' => 'Solution', 'unit' => 'Bottle'),
                    array('code' => '017', 'name' => 'Catheter', 'strength' => '16', 'form' => 'Tube', 'unit' => 'Tube'),
                    array('code' => '018', 'name' => 'Catheter', 'strength' => '14', 'form' => 'Tube', 'unit' => 'Tube'),
                    array('code' => '028', 'name' => 'Diclofenac Gel', 'strength' => '', 'form' => 'Gel', 'unit' => 'Tube'),
                    array('code' => '029', 'name' => 'Diclofenac Suppositories', 'strength' => '100mg', 'form' => 'Suppository', 'unit' => 'Suppository'),
                    array('code' => '030', 'name' => 'Suppository', 'strength' => '', 'form' => 'Suppository', 'unit' => 'Suppository'),
                    array('code' => '033', 'name' => 'Tot Hema', 'strength' => '', 'form' => 'Solution', 'unit' => 'Bottle'),
                    array('code' => '049', 'name' => 'Vaddic Gel', 'strength' => '30G', 'form' => 'Gel', 'unit' => 'Tube'),
                    array('code' => '058', 'name' => 'Gvagzole', 'strength' => '', 'form' => 'Suppository', 'unit' => 'Suppository'),
                    array('code' => '076', 'name' => 'Feeding Tube', 'strength' => '16G', 'form' => 'Tube', 'unit' => 'Tube'),
                    array('code' => '078', 'name' => 'Povidine Iodine', 'strength' => '200ml', 'form' => 'Solution', 'unit' => 'Bottle'),
                    array('code' => '103', 'name' => 'Scaro Plus Cream', 'strength' => '', 'form' => 'Cream', 'unit' => 'Tube'),
                    array('code' => '104', 'name' => 'Peano Cream', 'strength' => '30MG', 'form' => 'Cream', 'unit' => 'Tube'),
                    array('code' => '105', 'name' => 'Vadson', 'strength' => '20MG', 'form' => 'Cream', 'unit' => 'Tube'),
                    array('code' => '106', 'name' => 'Betamethasone', 'strength' => '20MG', 'form' => 'Cream', 'unit' => 'Tube'),
                    array('code' => '107', 'name' => 'Ketoconazole', 'strength' => '20MG', 'form' => 'Cream', 'unit' => 'Tube'),
                )
            ),
            'Medical Consumables' => array(
                'description' => 'Syringes, cannulae, dressings and other single-use items.',
                'items' => array(
                    array('code' => '004', 'name' => 'Syringes', 'strength' => '22G', 'form' => 'Syringe', 'unit' => 'Piece'),
                    array('code' => '005', 'name' => 'Syringes', 'strength' => '22 G', 'form' => 'Syringe', 'unit' => 'Piece'),
                    array('code' => '006', 'name' => 'Syringes', 'strength' => '23G', 'form' => 'Syringe', 'unit' => 'Piece'),
                    array('code' => '021', 'name' => 'Urine Bags', 'strength' => '', 'form' => 'Bag', 'unit' => 'Bag'),
                    array('code' => '035', 'name' => 'Adhesive Plaster Kit', 'strength' => '', 'form' => 'Kit', 'unit' => 'Kit'),
                    array('code' => '043', 'name' => 'Non-Sterile Gloves', 'strength' => '', 'form' => 'Gloves', 'unit' => 'Pair'),
                    array('code' => '044', 'name' => 'Sterile Gloves', 'strength' => '', 'form' => 'Gloves', 'unit' => 'Pair'),
                    array('code' => '053', 'name' => 'Gauze Roll', 'strength' => '1.5KG', 'form' => 'Gauze', 'unit' => 'Piece'),
                    array('code' => '074', 'name' => 'Polyglactin', 'strength' => '75cm size', 'form' => 'Kit', 'unit' => 'Kit'),
                    array('code' => '075', 'name' => 'Hand Sanitizer', 'strength' => '', 'form' => 'Sanitizer', 'unit' => 'Bottle'),
                    array('code' => '077', 'name' => 'Facemask', 'strength' => '', 'form' => 'Kit', 'unit' => 'Kit'),
                    array('code' => '079', 'name' => 'Elastic Bandage', 'strength' => '10CM', 'form' => 'Bandage', 'unit' => 'Piece'),
                    array('code' => '080', 'name' => 'Canula', 'strength' => '22G', 'form' => 'Cannula', 'unit' => 'Piece'),
                    array('code' => '081', 'name' => 'Canula', 'strength' => '24G', 'form' => 'Cannula', 'unit' => 'Piece'),
                    array('code' => '082', 'name' => 'Canula', 'strength' => '18G', 'form' => 'Cannula', 'unit' => 'Piece'),
                    array('code' => '083', 'name' => 'Canula', 'strength' => '20G', 'form' => 'Cannula', 'unit' => 'Piece'),
                    array('code' => '085', 'name' => 'Alcohol Solution', 'strength' => '1L', 'form' => 'Sanitizer', 'unit' => 'Bottle'),
                )
            ),
            'Unclassified' => array(
                'description' => 'Products whose dosage form was left blank on the price list. Set the form and move them into the right category.',
                'items' => array(
                    array('code' => '113', 'name' => 'Tamsulosin Hydrochloride', 'strength' => '400MG', 'form' => '', 'unit' => 'Unit'),
                    array('code' => '120', 'name' => 'Fexofenadine Hydrochloride', 'strength' => '180MG', 'form' => '', 'unit' => 'Unit'),
                )
            ),
        );
    }
}

if (!function_exists('hms_pharmacy_catalog_codes')) {
    /** Every product code the seed owns. */
    function hms_pharmacy_catalog_codes()
    {
        $codes = array();
        foreach (hms_pharmacy_catalog_data() as $category) {
            foreach ($category['items'] as $item) {
                $codes[] = $item['code'];
            }
        }
        return $codes;
    }
}
