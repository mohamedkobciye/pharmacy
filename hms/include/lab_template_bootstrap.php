<?php
/**
 * Creates the result-template tables and loads the hospital's own reporting
 * forms into them, the same way the investigation and pharmacy catalogues are
 * loaded: idempotent, run on every request, and doing nothing once the work
 * is done.
 *
 * Seeding rules, so nothing the laboratory edits is ever overwritten:
 *   - a template is inserted only when its code is missing
 *   - its parameters are written only when the template itself was just
 *     created, so edited ranges survive
 *   - a template is attached only to a test that has none, so a deliberate
 *     reassignment sticks
 */

if (!function_exists('hms_lab_template_bootstrap')) {

    /* Does this test's name contain the word? Whole words only - "LH" must
       not match "Health", and "T3" must not match "T30". */
    function hms_lab_name_matches($testName, $word)
    {
        $word = trim((string) $word);
        if ($word === '') {
            return false;
        }
        $pattern = '/(^|[^a-z0-9])' . preg_quote($word, '/') . '($|[^a-z0-9])/i';

        return (bool) preg_match($pattern, (string) $testName);
    }

    function hms_lab_template_slug($text)
    {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '_', (string) $text));

        return trim($slug, '_');
    }

    function hms_lab_template_insert($con, $definition)
    {
        hms_execute(
            $con,
            'INSERT INTO lab_result_templates(code, name, specimen, result_note, reference_title, status)
             VALUES(?, ?, ?, ?, ?, "Active")',
            'sssss',
            array(
                $definition['code'],
                $definition['name'],
                isset($definition['specimen']) ? $definition['specimen'] : '',
                isset($definition['result_note']) ? $definition['result_note'] : '',
                isset($definition['reference_title']) ? $definition['reference_title'] : ''
            )
        );
        $templateId = (int) mysqli_insert_id($con);

        $order = 0;
        foreach ($definition['params'] as $param) {
            $order += 10;
            hms_execute(
                $con,
                'INSERT INTO lab_result_params(template_id, section, name, value_type, unit, ref_low, ref_high, ref_text, options, normal_options, sort_order, status)
                 VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "Active")',
                'isssssssssi',
                array(
                    $templateId,
                    isset($param['section']) ? $param['section'] : '',
                    $param['name'],
                    isset($param['value_type']) ? $param['value_type'] : 'text',
                    isset($param['unit']) ? $param['unit'] : '',
                    (isset($param['ref_low']) && $param['ref_low'] !== '') ? $param['ref_low'] : null,
                    (isset($param['ref_high']) && $param['ref_high'] !== '') ? $param['ref_high'] : null,
                    isset($param['ref_text']) ? $param['ref_text'] : '',
                    isset($param['options']) ? $param['options'] : '',
                    isset($param['normal_options']) ? $param['normal_options'] : '',
                    $order
                )
            );
        }

        if (!empty($definition['reference_rows'])) {
            $rowOrder = 0;
            foreach ($definition['reference_rows'] as $row) {
                $rowOrder += 10;
                hms_execute(
                    $con,
                    'INSERT INTO lab_result_reference_rows(template_id, c1, c2, c3, c4, is_heading, sort_order)
                     VALUES(?, ?, ?, ?, ?, ?, ?)',
                    'issssii',
                    array(
                        $templateId,
                        isset($row[0]) ? $row[0] : '',
                        isset($row[1]) ? $row[1] : '',
                        isset($row[2]) ? $row[2] : '',
                        isset($row[3]) ? $row[3] : '',
                        !empty($row[4]) ? 1 : 0,
                        $rowOrder
                    )
                );
            }
        }

        return $templateId;
    }

    function hms_lab_template_bootstrap($con)
    {
        if (!hms_table_exists($con, 'lab_tests')) {
            return;
        }

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS lab_result_templates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(60) NOT NULL,
            name VARCHAR(160) NOT NULL,
            specimen VARCHAR(120) DEFAULT NULL,
            result_note VARCHAR(500) DEFAULT NULL,
            reference_title VARCHAR(160) DEFAULT NULL,
            status ENUM("Active","Inactive") NOT NULL DEFAULT "Active",
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_lab_template_code (code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS lab_result_params (
            id INT AUTO_INCREMENT PRIMARY KEY,
            template_id INT NOT NULL,
            section VARCHAR(120) NOT NULL DEFAULT "",
            name VARCHAR(160) NOT NULL,
            value_type ENUM("numeric","option","text") NOT NULL DEFAULT "numeric",
            unit VARCHAR(60) NOT NULL DEFAULT "",
            ref_low DECIMAL(14,4) NULL DEFAULT NULL,
            ref_high DECIMAL(14,4) NULL DEFAULT NULL,
            ref_text VARCHAR(160) NOT NULL DEFAULT "",
            options VARCHAR(255) NOT NULL DEFAULT "",
            normal_options VARCHAR(255) NOT NULL DEFAULT "",
            sort_order INT NOT NULL DEFAULT 0,
            status ENUM("Active","Inactive") NOT NULL DEFAULT "Active",
            KEY idx_lab_param_template (template_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS lab_result_reference_rows (
            id INT AUTO_INCREMENT PRIMARY KEY,
            template_id INT NOT NULL,
            c1 VARCHAR(160) NOT NULL DEFAULT "",
            c2 VARCHAR(160) NOT NULL DEFAULT "",
            c3 VARCHAR(160) NOT NULL DEFAULT "",
            c4 VARCHAR(160) NOT NULL DEFAULT "",
            is_heading TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            KEY idx_lab_refrow_template (template_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

        /* One row per parameter of one reported result. The parameter name,
           unit and range are copied in rather than joined: a result has to
           keep reading the way it read on the day it was reported, even after
           the template behind it is edited. */
        @mysqli_query($con, 'CREATE TABLE IF NOT EXISTS lab_result_values (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lab_request_id INT NOT NULL,
            param_id INT NULL DEFAULT NULL,
            section VARCHAR(120) NOT NULL DEFAULT "",
            param_name VARCHAR(160) NOT NULL,
            value_type VARCHAR(20) NOT NULL DEFAULT "text",
            value TEXT NULL,
            flag VARCHAR(20) NOT NULL DEFAULT "",
            unit VARCHAR(60) NOT NULL DEFAULT "",
            ref_text VARCHAR(160) NOT NULL DEFAULT "",
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_lab_value_request (lab_request_id),
            KEY idx_lab_value_flag (flag)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci');

        if (!hms_column_exists($con, 'lab_tests', 'template_id')) {
            @mysqli_query($con, 'ALTER TABLE lab_tests ADD COLUMN template_id INT NULL DEFAULT NULL AFTER category_id');
        }
        if (hms_column_exists($con, 'lab_tests', 'template_id') && !hms_index_exists($con, 'lab_tests', 'idx_lab_test_template')) {
            @mysqli_query($con, 'ALTER TABLE lab_tests ADD KEY idx_lab_test_template (template_id)');
        }

        if (!hms_table_exists($con, 'lab_result_templates') || !hms_column_exists($con, 'lab_tests', 'template_id')) {
            return;
        }

        require_once __DIR__ . '/lab_template_data.php';
        $definitions = hms_lab_template_definitions();

        /* Existing codes, so the seed can tell what is already loaded. */
        $known = array();
        foreach (hms_fetch_all($con, 'SELECT id, code FROM lab_result_templates') as $row) {
            $known[$row['code']] = (int) $row['id'];
        }

        /* Every template that should exist, with the words that attach it.
           A single_param panel also yields one template per parameter,
           because TSH, LH and HBsAg are each ordered on their own. */
        $wanted = array();
        $fallbacks = array();
        foreach ($definitions as $definition) {
            $entry = array(
                'def' => $definition,
                'match' => isset($definition['match']) ? $definition['match'] : array(),
                'fallback' => !empty($definition['fallback'])
            );
            if ($entry['fallback']) {
                $fallbacks[] = $entry;
            } else {
                $wanted[] = $entry;
            }

            if (empty($definition['single_param'])) {
                continue;
            }

            foreach ($definition['params'] as $param) {
                if (empty($param['match'])) {
                    continue;
                }
                $child = $definition;
                $child['code'] = $definition['code'] . '_' . hms_lab_template_slug($param['name']);
                $child['name'] = $param['name'];
                $child['params'] = array($param);
                unset($child['single_param']);
                $wanted[] = array('def' => $child, 'match' => $param['match'], 'fallback' => false);
            }
        }

        /* Named analytes first, specimen-based narrative forms afterwards. */
        $wanted = array_merge($wanted, $fallbacks);

        $labTests = hms_fetch_all(
            $con,
            'SELECT id, name, template_id FROM lab_tests WHERE modality = "Laboratory" ORDER BY id'
        );

        foreach ($wanted as $entry) {
            $definition = $entry['def'];

            if (isset($known[$definition['code']])) {
                $templateId = $known[$definition['code']];
            } else {
                $templateId = hms_lab_template_insert($con, $definition);
                $known[$definition['code']] = $templateId;
            }

            if ($templateId <= 0 || !$entry['match']) {
                continue;
            }

            foreach ($labTests as $index => $test) {
                if (!empty($test['template_id'])) {
                    continue;
                }
                /* A rapid antigen or rapid screening test reports an answer,
                   not a microscopy narrative, even when the specimen is
                   stool or a swab. Leave it for a named template or for the
                   laboratory to attach one on the editor. */
                if (!empty($entry['fallback'])
                    && preg_match('/(antigen|rapid)\s+(test|screen)/i', (string) $test['name'])) {
                    continue;
                }
                foreach ($entry['match'] as $word) {
                    if (hms_lab_name_matches($test['name'], $word)) {
                        hms_execute($con, 'UPDATE lab_tests SET template_id = ? WHERE id = ?', 'ii', array($templateId, (int) $test['id']));
                        $labTests[$index]['template_id'] = $templateId;
                        break;
                    }
                }
            }
        }

        hms_lab_category_bootstrap($con);
        hms_lab_four_category_bootstrap($con);

        if (hms_table_exists($con, 'hms_schema_migrations')) {
            @mysqli_query($con, 'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES("20260906_lab_result_templates", "Structured laboratory result templates with reference ranges and automatic flags")');
        }
    }
    /**
     * The four disciplines the hospital browses by - haematology,
     * biochemistry, parasitology and kidney function - are put at the front
     * of the category list, and a Kidney Function category is created if it
     * is missing, with the renal tests moved into it.
     *
     * This runs once. It is recorded in hms_schema_migrations afterwards, so
     * a test the laboratory later moves somewhere else stays where they put
     * it rather than being dragged back on the next page load.
     */
    function hms_lab_category_bootstrap($con)
    {
        if (!hms_table_exists($con, 'lab_categories') || !hms_column_exists($con, 'lab_categories', 'sort_order')) {
            return;
        }

        $done = hms_table_exists($con, 'hms_schema_migrations')
            && (int) hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version = "20260906_lab_categories"') > 0;
        if ($done) {
            return;
        }

        /* Kidney function is not in the seeded catalogue - the renal tests
           sit under Biochemistry - so it is created and they are moved. */
        $kidney = hms_fetch_one($con, 'SELECT id FROM lab_categories WHERE name LIKE "%kidney%" AND modality = "Laboratory" LIMIT 1');
        if (!$kidney) {
            hms_execute(
                $con,
                'INSERT INTO lab_categories(name, modality, description, status, sort_order)
                 VALUES("Kidney Function", "Laboratory", "Renal function tests - urea, creatinine and electrolytes.", "Active", 4)'
            );
            $kidneyId = (int) mysqli_insert_id($con);

            /* Named one by one on purpose. Uric acid is left in Biochemistry:
               it is ordered for gout as often as for renal work, and that is
               the laboratory's call to make, not this seeder's. */
            $renal = array('Urea', 'Creatinine', 'Sodium (Na)', 'Potassium (K)', 'Chloride (Cl)', 'Renal Function Tests (RFTs/UECs)');
            foreach ($renal as $name) {
                hms_execute(
                    $con,
                    'UPDATE lab_tests SET category_id = ? WHERE modality = "Laboratory" AND name = ?',
                    'is',
                    array($kidneyId, $name)
                );
            }
        } else {
            hms_execute($con, 'UPDATE lab_categories SET sort_order = 4 WHERE id = ?', 'i', array((int) $kidney['id']));
        }

        /* The four the hospital asked for lead the list; everything else
           follows alphabetically (sort_order 1-9 is the "pinned" band, see
           hms_lab_categories). */
        $order = array(
            1 => array('%haemat%', '%hemat%'),
            2 => array('%biochem%'),
            3 => array('%parasit%')
        );
        foreach ($order as $position => $patterns) {
            foreach ($patterns as $pattern) {
                hms_execute(
                    $con,
                    'UPDATE lab_categories SET sort_order = ? WHERE modality = "Laboratory" AND name LIKE ?',
                    'is',
                    array($position, $pattern)
                );
            }
        }

        /* Anything else that happens to sit in the pinned band is pushed out
           of it, so only the four lead. */
        @mysqli_query($con, 'UPDATE lab_categories SET sort_order = 50
             WHERE sort_order BETWEEN 1 AND 9
               AND name NOT LIKE "%haemat%" AND name NOT LIKE "%hemat%"
               AND name NOT LIKE "%biochem%" AND name NOT LIKE "%parasit%"
               AND name NOT LIKE "%kidney%"');

        if (hms_table_exists($con, 'hms_schema_migrations')) {
            @mysqli_query($con, 'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES("20260906_lab_categories", "Kidney Function category and the four leading laboratory disciplines")');
        }
    }

    /**
     * Collapse the laboratory catalogue onto the four disciplines the
     * hospital actually works in: Hematology, Biochemistry, Kidney Function
     * and Parasitology.
     *
     * The seeded catalogue arrived with a dozen laboratory categories, several
     * of which held one or two retired tests. That is a long menu for a lab
     * that thinks in four benches, so every laboratory test is moved into one
     * of the four and the emptied categories are switched off.
     *
     * The mapping is by discipline, not by convenience:
     *   Coagulation and Blood      -> Hematology   (PT/INR is haematology work)
     *   Immunochemistry, Serology,
     *   Urinalysis, Clinical Chem. -> Biochemistry
     *   Microbiology               -> Parasitology
     *
     * Only modality = Laboratory is touched. Imaging, functional,
     * interventional and procedure catalogues keep their own categories,
     * which have nothing to do with the four laboratory benches.
     *
     * Runs once and is recorded in hms_schema_migrations, so a test the
     * laboratory later files somewhere else stays where they put it.
     */
    function hms_lab_four_category_bootstrap($con)
    {
        if (!hms_table_exists($con, 'lab_categories') || !hms_table_exists($con, 'lab_tests')) {
            return;
        }

        $done = hms_table_exists($con, 'hms_schema_migrations')
            && (int) hms_scalar($con, 'SELECT COUNT(*) FROM hms_schema_migrations WHERE version = "20260907_lab_four_categories"') > 0;
        if ($done) {
            return;
        }

        /* The four, in the order the hospital lists them. Each is found by a
           word rather than an id, because the seeded names vary
           ("Haematology and Blood Transfusion"), and created if missing. */
        $four = array(
            'Hematology' => array('order' => 1, 'find' => array('%haemat%', '%hemat%'), 'note' => 'Blood counts, films, coagulation and transfusion work.'),
            'Biochemistry' => array('order' => 2, 'find' => array('%biochem%'), 'note' => 'Chemistry, immunoassays, serology and urinalysis.'),
            'Kidney Function' => array('order' => 3, 'find' => array('%kidney%'), 'note' => 'Renal function tests - urea, creatinine and electrolytes.'),
            'Parasitology' => array('order' => 4, 'find' => array('%parasit%'), 'note' => 'Parasites, stool, cultures and microbiology.')
        );

        $ids = array();
        foreach ($four as $name => $spec) {
            $found = null;
            foreach ($spec['find'] as $pattern) {
                $found = hms_fetch_one(
                    $con,
                    'SELECT id FROM lab_categories WHERE modality = "Laboratory" AND name LIKE ? LIMIT 1',
                    's',
                    array($pattern)
                );
                if ($found) {
                    break;
                }
            }

            if ($found) {
                $ids[$name] = (int) $found['id'];
                /* Renamed to exactly what the hospital calls it. */
                hms_execute(
                    $con,
                    'UPDATE lab_categories SET name = ?, description = ?, status = "Active", sort_order = ? WHERE id = ?',
                    'ssii',
                    array($name, $spec['note'], $spec['order'], $ids[$name])
                );
            } else {
                hms_execute(
                    $con,
                    'INSERT INTO lab_categories(name, modality, description, status, sort_order) VALUES(?, "Laboratory", ?, "Active", ?)',
                    'ssi',
                    array($name, $spec['note'], $spec['order'])
                );
                $ids[$name] = (int) mysqli_insert_id($con);
            }
        }

        /* Where everything else goes. */
        $moves = array(
            'Hematology' => array('%coagul%', '%transfus%', '%blood bank%', 'Blood'),
            'Biochemistry' => array('%immuno%', '%serolog%', '%urinal%', '%clinical chem%', '%chemistry%'),
            'Parasitology' => array('%microbio%', '%bacterio%')
        );

        foreach ($moves as $target => $patterns) {
            if (!isset($ids[$target])) {
                continue;
            }
            foreach ($patterns as $pattern) {
                hms_execute(
                    $con,
                    'UPDATE lab_tests t
                     JOIN lab_categories c ON c.id = t.category_id
                     SET t.category_id = ?
                     WHERE t.modality = "Laboratory" AND c.modality = "Laboratory"
                       AND c.name LIKE ? AND c.id NOT IN (?, ?, ?, ?)',
                    'isiiii',
                    array(
                        $ids[$target],
                        $pattern,
                        $ids['Hematology'],
                        $ids['Biochemistry'],
                        $ids['Kidney Function'],
                        $ids['Parasitology']
                    )
                );
            }
        }

        /* Anything still outside the four - an unrecognised category, or no
           category at all - lands in Biochemistry rather than disappearing
           from a four-category menu. */
        hms_execute(
            $con,
            'UPDATE lab_tests SET category_id = ?
             WHERE modality = "Laboratory"
               AND (category_id IS NULL OR category_id NOT IN (?, ?, ?, ?))',
            'iiiii',
            array(
                $ids['Biochemistry'],
                $ids['Hematology'],
                $ids['Biochemistry'],
                $ids['Kidney Function'],
                $ids['Parasitology']
            )
        );

        /* The emptied laboratory categories are switched off, not deleted -
           an old report or an inactive test may still name one. */
        hms_execute(
            $con,
            'UPDATE lab_categories SET status = "Inactive"
             WHERE modality = "Laboratory" AND id NOT IN (?, ?, ?, ?)',
            'iiii',
            array($ids['Hematology'], $ids['Biochemistry'], $ids['Kidney Function'], $ids['Parasitology'])
        );

        if (hms_table_exists($con, 'hms_schema_migrations')) {
            @mysqli_query($con, 'INSERT IGNORE INTO hms_schema_migrations(version, description) VALUES("20260907_lab_four_categories", "Laboratory catalogue collapsed onto Hematology, Biochemistry, Kidney Function and Parasitology")');
        }
    }

}

/* The pharmacy edition has no laboratory to seed. */
if (!function_exists('hms_clinical_enabled') || hms_clinical_enabled()) {
    hms_lab_template_bootstrap($con);
}
