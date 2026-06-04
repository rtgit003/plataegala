<?php

use Shuchkin\SimpleXLSX;

/**
 * Handle file import
 *
 * @return void
 */

function handle_file_import() {
    // Verify nonce and permissions FIRST
    if (!current_user_can('manage_options')) {
        return;
    }

    if ( !isset($_POST['plataegala_import_nonce']) || !wp_verify_nonce($_POST['plataegala_import_nonce'], 'plataegala_import') ) {
        return;
    }

    // CORECȚIE: Verificăm care fișier a fost efectiv uploadat cu succes
    // Nu folosim doar isset() pentru că asta verifică doar dacă key-ul există în array
    // Trebuie să verificăm și dacă error === UPLOAD_ERR_OK

    $file = null;
    $file_lang = null;

    if( isset($_FILES['import_ru_file']) && $_FILES['import_ru_file']['error'] === UPLOAD_ERR_OK ) {
        $file = $_FILES['import_ru_file'];
        $file_lang = 'ru';
    } elseif ( isset($_FILES['import_en_file']) && $_FILES['import_en_file']['error'] === UPLOAD_ERR_OK ) {
        $file = $_FILES['import_en_file'];
        $file_lang = 'en';
    } elseif ( isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK ) {
        $file = $_FILES['import_file'];
        $file_lang = 'ro';
    }

    // Dacă niciun fișier valid nu a fost uploadat, ieșim
    if ($file === null || $file_lang === null) {
        return;
    }

    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    $imported = 0;
    $skipped = 0;

    try {
        if ($file_extension === 'csv') {
            list($imported, $skipped) = import_csv_file($file['tmp_name'], $file_lang);
        } elseif ($file_extension === 'xml') {
            list($imported, $skipped) = import_xml_file($file['tmp_name'], $file_lang);
        } elseif ($file_extension === 'xlsx') {
            list($imported, $skipped) = import_xlsx_file($file['tmp_name'], $file_lang);
        } else {
            wp_redirect(add_query_arg('import_status_'.$file_lang, 'error', wp_get_referer()));
            exit;
        }

        // Invalidate Select2 AJAX cache after successful import
        if (function_exists('plataegala_clear_functions_cache')) {
            plataegala_clear_functions_cache();
        }

        // Redirect with success message
        wp_redirect(add_query_arg(array(
            'import_status_'.$file_lang => 'success',
            'imported' => $imported,
            'skipped' => $skipped
        ), wp_get_referer()));
        exit;

    } catch (Exception $e) {
        wp_redirect(add_query_arg('import_status_'.$file_lang, 'error', wp_get_referer()));
        exit;
    }
}
add_action('admin_init', 'handle_file_import');

function import_csv_file($file_path, $file_lang = 'ro') {
    global $wpdb;
    $table_name = plataegala_get_table_name($file_lang);

    $imported = 0;
    $skipped = 0;

    if (($handle = fopen($file_path, 'r')) !== FALSE) {
        // Skip header row if exists
        $first_row = fgetcsv($handle, 1000, ',');

        // Check if first row is header (non-numeric ID)
        if (!is_numeric($first_row[0])) {
            // It's a header, continue to next row
        } else {
            // It's data, process it
            $id = sanitize_text_field($first_row[0]);
            $name = sanitize_text_field($first_row[1]);

            if (!empty($id) && !empty($name)) {
                // Check if ID exists
                $exists = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM $table_name WHERE id = %d",
                    $id
                ));

                if ($exists == 0) {
                    $wpdb->insert(
                        $table_name,
                        array('id' => $id, 'name' => $name),
                        array('%d', '%s')
                    );
                    $imported++;
                } else {
                    $skipped++;
                }
            }
        }

        // Process remaining rows
        while (($data = fgetcsv($handle, 1000, ',')) !== FALSE) {
            $id = sanitize_text_field($data[0]);
            $name = sanitize_text_field($data[1]);

            if (empty($id) || empty($name)) {
                continue;
            }

            // Check if ID exists
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE id = %d",
                $id
            ));

            if ($exists == 0) {
                $result = $wpdb->insert(
                    $table_name,
                    array(
                        'id' => $id,
                        'name' => $name
                    ),
                    array('%d', '%s')
                );

                if ($result) {
                    $imported++;
                }
            } else {
                $skipped++;
            }
        }
        fclose($handle);
    }

    return array($imported, $skipped);
}

function import_xml_file($file_path, $file_lang = 'ro') {
    global $wpdb;
    $table_name = plataegala_get_table_name($file_lang);

    $imported = 0;
    $skipped = 0;

    // Load XML file (XXE protection: disable external entity loading, no network)
    $xml_prev = null;
    if (\PHP_VERSION_ID < 80000 && function_exists('libxml_disable_entity_loader')) {
        $xml_prev = libxml_disable_entity_loader(true);
    }
    libxml_clear_errors();
    $xml = simplexml_load_file($file_path, 'SimpleXMLElement', LIBXML_NONET);
    if (\PHP_VERSION_ID < 80000 && function_exists('libxml_disable_entity_loader') && $xml_prev !== null) {
        libxml_disable_entity_loader($xml_prev);
    }

    if ($xml === false) {
        throw new Exception('Failed to parse XML file');
    }

    // Process each record
    // Assuming XML structure like: <records><record><id>123</id><name>Name</name></record></records>
    foreach ($xml->record as $record) {
        $id = sanitize_text_field((string)$record->id);
        $name = sanitize_text_field((string)$record->name);

        if (empty($id) || empty($name)) {
            continue;
        }

        // Check if ID exists
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE id = %d",
            $id
        ));

        if ($exists == 0) {
            $result = $wpdb->insert(
                $table_name,
                array(
                    'id' => $id,
                    'name' => $name
                ),
                array('%d', '%s')
            );

            if ($result) {
                $imported++;
            }
        } else {
            $skipped++;
        }
    }

    return array($imported, $skipped);
}

function import_xlsx_file($file_path, $file_lang = 'ro') {
    global $wpdb;
    $table_name = plataegala_get_table_name($file_lang);

    $imported = 0;
    $skipped = 0;

    // Include SimpleXLSX library (lightweight, no Composer needed)
    // Download from: https://github.com/shuchkin/simplexlsx
    require_once PLATAEGALA_PLUGIN_PATH . 'includes/SimpleXLSX.php';

    if ($xlsx = SimpleXLSX::parse($file_path)) {
        $rows = $xlsx->rows();

        // Check if first row is header
        $startIndex = 0;
        if (!is_numeric($rows[0][0])) {
            $startIndex = 1; // Skip header
        }

        for ($i = $startIndex; $i < count($rows); $i++) {
            $row = $rows[$i];

            $id = isset($row[0]) ? sanitize_text_field($row[0]) : '';
            $name = isset($row[1]) ? sanitize_text_field($row[1]) : '';

            if (empty($id) || empty($name)) {
                continue;
            }

            // Check if ID exists
            $exists = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $table_name WHERE id = %d",
                $id
            ));

            if ($exists == 0) {
                $result = $wpdb->insert(
                    $table_name,
                    array(
                        'id' => $id,
                        'name' => $name
                    ),
                    array('%d', '%s')
                );

                if ($result) {
                    $imported++;
                }
            } else {
                $skipped++;
            }
        }
    } else {
        throw new Exception('Failed to parse XLSX file: ' . SimpleXLSX::parseError());
    }

    return array($imported, $skipped);
}

function plataegala_get_table_name($lang = 'ro') {
    global $wpdb;

    $table = $wpdb->prefix . 'plataegala_public_functions';

    if (in_array($lang, ['ru', 'en'], true)) {
        $table .= '_' . $lang;
    }

    return $table;
}