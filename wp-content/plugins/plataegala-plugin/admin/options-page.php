<?php
function plataegala_options_init() {

    // Register settings - două setări separate
    register_setting(
            'plataegala_options_group',
            'plataegala_db_functions',       // Pentru dropdown-uri
            'plataegala_sanitize_dropdown_options'
    );

    register_setting(
            'plataegala_options_group',
            'plataegala_options',             // Pentru editor content
            'plataegala_sanitize_editor_options'
    );

    // ========== TAB ROMÂNĂ ==========
    add_settings_section(
            'plataegala_ro_section',
            'Setări Limba Română',
            '__return_false',
            'plataegala-options-ro'
    );

    add_settings_field(
            'import_file',
            __('Importă fișierul cu funcții în limba română (XLSX/CSV/XML)'),
            'plataegala_import_field_callback',
            'plataegala-options-ro',
            'plataegala_ro_section'
    );

    add_settings_field(
            'selected_function',
            __('Vezi funcțiile disponibile', 'plataegala'),
            'plataegala_function_dropdown_callback',
            'plataegala-options-ro',
            'plataegala_ro_section'
    );

    // ========== TAB ENGLEZĂ ==========
    add_settings_section(
            'plataegala_en_section',
            'English Settings',
            '__return_false',
            'plataegala-options-en'
    );

    add_settings_field(
            'import_en_file',
            __('Importă fișierul cu funcții în limba engleza (XLSX/CSV/XML)'),
            'plataegala_import_en_field_callback',
            'plataegala-options-en',
            'plataegala_en_section'
    );

    add_settings_field(
            'selected_en_function',
            __('See attached functions', 'plataegala'),
            'plataegala_function_en_dropdown_callback',
            'plataegala-options-en',
            'plataegala_en_section'
    );

    // ========== TAB RUSĂ ==========
    add_settings_section(
            'plataegala_ru_section',
            'Настройки на русском языке',
            '__return_false',
            'plataegala-options-ru'
    );

    add_settings_field(
            'import_ru_file',
            __('Importă fișierul cu funcții în limba rusă (XLSX/CSV/XML)'),
            'plataegala_import_ru_field_callback',
            'plataegala-options-ru',
            'plataegala_ru_section'
    );

    add_settings_field(
            'selected_ru_function',
            __('См. загруженные функции', 'plataegala'),
            'plataegala_function_ru_dropdown_callback',
            'plataegala-options-ru',
            'plataegala_ru_section'
    );

}
add_action('admin_init', 'plataegala_options_init');

// ========== CALLBACKS PENTRU TAB ROMÂNĂ ==========

function plataegala_import_field_callback() {
    ?>
    <input type="file" name="import_file" id="import_file" accept=".csv,.xml,.xlsx" />
    <p class="description"><?php _e('Încărcați un fișier CSV sau XLSX cu coloanele ID și Nume. ID-urile existente vor fi omise.', 'plataegala'); ?></p>

    <?php
    // Display import results if available
    if (isset($_GET['import_status_ro'])) {
        $status = sanitize_text_field(wp_unslash($_GET['import_status_ro']));
        $imported = isset($_GET['imported']) ? intval($_GET['imported']) : 0;
        $skipped = isset($_GET['skipped']) ? intval($_GET['skipped']) : 0;

        if ($status === 'success') {
            echo '<div class="notice notice-success"><p>';
            echo sprintf(__('Fisier importat cu success!!! Importat %d câmpuri, omis %d dublicate.', 'plataegala'), $imported, $skipped);
            echo '</p></div>';
        } elseif ($status === 'error') {
            echo '<div class="notice notice-error"><p>'.__("Eroare!. Vă rugăm sa verificați formatul fișierului dvs.", "plataegala").'</p></div>';
        }
    }
}

/**
 * Render the imported functions for a given language table as a 4-column grid
 * with a live search box. Sorted ASC by name.
 *
 * @param string $table_suffix '' for RO, '_en' for English, '_ru' for Russian.
 * @param string $empty_msg    Message shown when no rows exist.
 */
function plataegala_render_functions_grid( string $table_suffix, string $empty_msg ): void
{
    global $wpdb;
    $table_name = $wpdb->prefix . 'plataegala_public_functions' . $table_suffix;
    $functions  = $wpdb->get_results( "SELECT id, name FROM $table_name ORDER BY id ASC" );
    $total      = is_array( $functions ) ? count( $functions ) : 0;
    $uid        = 'pe-fn-grid-' . ltrim( $table_suffix, '_' ) ?: 'pe-fn-grid-ro';

    if ( ! $total ) {
        echo '<p class="description"><em>' . esc_html( $empty_msg ) . '</em></p>';
        return;
    }
    ?>
    <div class="plataegala-fn-grid-wrap" data-grid="<?php echo esc_attr( $uid ); ?>">
        <p style="margin:0 0 8px;">
            <input type="search" class="regular-text plataegala-fn-search"
                   placeholder="<?php esc_attr_e( 'Caută după ID sau nume…', 'plataegala' ); ?>"
                   autocomplete="off" style="max-width:420px;">
            <span class="plataegala-fn-count" style="margin-left:10px;color:#646970;">
                <?php echo sprintf( esc_html__( 'Total: %s', 'plataegala' ), number_format_i18n( $total ) ); ?>
            </span>
        </p>
        <div class="plataegala-fn-grid" id="<?php echo esc_attr( $uid ); ?>"
             style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:6px 18px;
                    max-height:520px;overflow:auto;padding:12px;border:1px solid #c3c4c7;
                    background:#fff;border-radius:4px;font-size:13px;">
            <?php foreach ( $functions as $function ) :
                $label = $function->id . ' — ' . $function->name; ?>
                <div class="plataegala-fn-cell"
                     data-search="<?php echo esc_attr( mb_strtolower( $function->id . ' ' . $function->name ) ); ?>"
                     style="padding:4px 6px;border-bottom:1px solid #f0f0f1;line-height:1.4;
                            white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"
                     title="<?php echo esc_attr( $label ); ?>">
                    <strong style="color:#2271b1;"><?php echo esc_html( $function->id ); ?></strong>
                    <?php echo ' — ' . esc_html( $function->name ); ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php
}

function plataegala_function_dropdown_callback() {
    plataegala_render_functions_grid( '', __( 'Nicio funcție importată încă.', 'plataegala' ) );
}


/**
 * Render the "Descriere modalitate de calcul" + "Exemplu de calcul" editors
 * for a single language. RO uses the base meta keys; EN/RU use the *_en / *_ru
 * suffixed keys inside the same plataegala_options blob.
 */
function plataegala_render_calculation_editors( string $lang ): void
{
    $options = get_option( 'plataegala_options' );
    $suffix  = $lang === 'ro' ? '' : '_' . $lang;

    $content_key = 'description_editor_content' . $suffix;
    $example_key = 'description_editor_example' . $suffix;

    $content_val = $options[ $content_key ] ?? '';
    $example_val = $options[ $example_key ] ?? '';

    $editor_settings = array(
        'textarea_rows' => 5,
        'media_buttons' => false,
        'tinymce'       => array(
            'wpautop'                 => true,
            'apply_source_formatting' => true,
            'remove_linebreaks'       => false,
            'forced_root_block'       => 'p',
            'verify_html'             => false,
        ),
        'quicktags'     => true,
    );

    echo '<h3>' . esc_html__( 'Descriere modalitate de calcul', 'plataegala' ) . '</h3>';
    wp_editor( $content_val, 'plataegala_calc_content_' . $lang, array_merge( $editor_settings, array(
        'textarea_name' => 'plataegala_options[' . $content_key . ']',
    ) ) );

    echo '<h3 style="margin-top:20px;">' . esc_html__( 'Exemplu de calcul', 'plataegala' ) . '</h3>';
    wp_editor( $example_val, 'plataegala_calc_example_' . $lang, array_merge( $editor_settings, array(
        'textarea_name' => 'plataegala_options[' . $example_key . ']',
    ) ) );
}

function plataegala_function_calculation_methods(): void    { plataegala_render_calculation_editors( 'ro' ); }
function plataegala_function_calculation_methods_en(): void { plataegala_render_calculation_editors( 'en' ); }
function plataegala_function_calculation_methods_ru(): void { plataegala_render_calculation_editors( 'ru' ); }

// ========== CALLBACKS PENTRU TAB ENGLEZĂ ==========

function plataegala_import_en_field_callback()
{
    ?>
    <input type="file" name="import_en_file" id="import_en_file" accept=".csv,.xml,.xlsx" />
    <p class="description"><?php _e('Upload a CSV or XLSX file with columns ID and Name. Existing IDs will be skipped.', 'plataegala'); ?></p>
    <?php
    // Display import results if available
    if (isset($_GET['import_status_en'])) {
        $status = sanitize_text_field(wp_unslash($_GET['import_status_en']));
        $imported = isset($_GET['imported']) ? intval($_GET['imported']) : 0;
        $skipped = isset($_GET['skipped']) ? intval($_GET['skipped']) : 0;

        if ($status === 'success') {
            echo '<div class="notice notice-success"><p>';
            echo sprintf(__('File imported successfully! Imported %d fields, skipped %d duplicates.', 'plataegala'), $imported, $skipped);
            echo '</p></div>';
        } elseif ($status === 'error') {
            echo '<div class="notice notice-error"><p>'.__("Error! Please check your file format.", "plataegala").'</p></div>';
        }
    }
}

function plataegala_function_en_dropdown_callback() {
    plataegala_render_functions_grid( '_en', __( 'No functions imported yet.', 'plataegala' ) );
}

// ========== CALLBACKS PENTRU TAB RUSĂ ==========

function plataegala_import_ru_field_callback() {
    ?>
    <input type="file" name="import_ru_file" id="import_ru_file" accept=".csv,.xml,.xlsx" />
    <p class="description"><?php _e('Загрузите файл CSV или XLSX со столбцами ID и Имя. Существующие ID будут пропущены.', 'plataegala'); ?></p>

    <?php
    // Display import results if available
    if (isset($_GET['import_status_ru'])) {
        $status = sanitize_text_field(wp_unslash($_GET['import_status_ru']));
        $imported = isset($_GET['imported']) ? intval($_GET['imported']) : 0;
        $skipped = isset($_GET['skipped']) ? intval($_GET['skipped']) : 0;

        if ($status === 'success') {
            echo '<div class="notice notice-success"><p>';
            echo sprintf(__('Файл успешно импортирован! Импортировано %d полей, пропущено %d дубликатов.', 'plataegala'), $imported, $skipped);
            echo '</p></div>';
        } elseif ($status === 'error') {
            echo '<div class="notice notice-error"><p>'.__("Ошибка! Пожалуйста, проверьте формат файла.", "plataegala").'</p></div>';
        }
    }
}

function plataegala_function_ru_dropdown_callback() {
    plataegala_render_functions_grid( '_ru', __( 'Функции еще не импортированы.', 'plataegala' ) );
}

// ========== FUNCȚII DE SANITIZARE ==========

function plataegala_sanitize_dropdown_options($input): array
{
    $sanitized = array();

    if (isset($input['selected_function'])) {
        $sanitized['selected_function'] = sanitize_text_field($input['selected_function']);
    }

    if (isset($input['selected_ru_function'])) {
        $sanitized['selected_ru_function'] = sanitize_text_field($input['selected_ru_function']);
    }

    if (isset($input['selected_en_function'])) {
        $sanitized['selected_en_function'] = sanitize_text_field($input['selected_en_function']);
    }

    return $sanitized;
}

function plataegala_sanitize_editor_options($input): array
{
    // Start from existing stored values so unrelated keys are never lost.
    $existing  = get_option( 'plataegala_options' );
    $sanitized = is_array( $existing ) ? $existing : array();

    // All editable rich-text keys: RO base + per-language variants.
    $keys = array(
        'description_editor_content',
        'description_editor_example',
        'description_editor_content_en',
        'description_editor_example_en',
        'description_editor_content_ru',
        'description_editor_example_ru',
    );

    foreach ( $keys as $key ) {
        if ( isset( $input[ $key ] ) ) {
            $sanitized[ $key ] = wp_kses_post( $input[ $key ] );
        }
    }

    return $sanitized;
}

/**
 * Inline JS for the functions grid live search. Only printed on the
 * "PlataEgala Date" options page.
 */
function plataegala_functions_grid_admin_js() {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || strpos( (string) $screen->id, 'plataegala-options' ) === false ) {
        return;
    }
    ?>
    <script>
    (function(){
        function bindGrid(wrap){
            var input = wrap.querySelector('.plataegala-fn-search');
            var grid  = wrap.querySelector('.plataegala-fn-grid');
            var count = wrap.querySelector('.plataegala-fn-count');
            if (!input || !grid) return;
            var cells = grid.querySelectorAll('.plataegala-fn-cell');
            var total = cells.length;
            var totalLabel = count ? count.textContent : '';
            var timer;
            function apply(){
                var q = (input.value || '').trim().toLowerCase();
                var visible = 0;
                for (var i = 0; i < cells.length; i++){
                    var match = !q || cells[i].dataset.search.indexOf(q) !== -1;
                    cells[i].style.display = match ? '' : 'none';
                    if (match) visible++;
                }
                if (count) {
                    count.textContent = q
                        ? (visible + ' / ' + total)
                        : totalLabel;
                }
            }
            input.addEventListener('input', function(){
                clearTimeout(timer);
                timer = setTimeout(apply, 80);
            });
        }
        document.querySelectorAll('.plataegala-fn-grid-wrap').forEach(bindGrid);
    })();
    </script>
    <?php
}
add_action( 'admin_footer', 'plataegala_functions_grid_admin_js' );