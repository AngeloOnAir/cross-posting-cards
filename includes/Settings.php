<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Defaults coerenti con blocco-consigliato.php (cpc_get_options)
 */
function cpc_settings_defaults() {
    return array(
        'acf_selectors'      => array(), // campi ACF sorgente estratto (chiavi/nomi), uno per riga
        'fallback_selector'  => '', // legacy: preservato al salvataggio per non perdere configurazioni esistenti
        'excerpt_chars'      => 240,
        'show_author'        => 1,
        'show_published'     => 1,
        'show_category'      => 1,
        'placeholder_author' => '',
        'placeholder_date'   => '',
        'placeholder_terms'  => '',
    );
}

/**
 * Sanitizzazione dell'opzione principale
 */
function cpc_sanitize_options( $value ) {
    $defaults = cpc_settings_defaults();

    if ( ! is_array( $value ) ) {
        $value = array();
    }

    // acf_selectors: accetta array o stringa multiriga
    $sel = array();
    if ( isset( $value['acf_selectors'] ) ) {
        $raw = $value['acf_selectors'];
        if ( is_string( $raw ) ) {
            $lines = preg_split( '/\r\n|\r|\n/', $raw );
        } elseif ( is_array( $raw ) ) {
            $lines = $raw;
        } else {
            $lines = array();
        }
        foreach ( $lines as $line ) {
            $line = trim( wp_strip_all_tags( (string) $line ) );
            if ( $line !== '' ) $sel[] = $line;
        }
        // massimo 50
        $sel = array_slice( array_values( array_unique( $sel ) ), 0, 50 );
    }

    $existing = get_option( 'cpc_options', array() );
    if ( ! isset( $value['fallback_selector'] ) && is_array( $existing ) && isset( $existing['fallback_selector'] ) ) {
        $value['fallback_selector'] = $existing['fallback_selector'];
    }

    $out = array(
        'acf_selectors'      => $sel,
        'excerpt_chars'      => isset( $value['excerpt_chars'] ) ? max( 0, (int) $value['excerpt_chars'] ) : (int) $defaults['excerpt_chars'],
        'show_author'        => empty( $value['show_author'] ) ? 0 : 1,
        'show_published'     => empty( $value['show_published'] ) ? 0 : 1,
        'show_category'      => empty( $value['show_category'] ) ? 0 : 1,
        'placeholder_author' => isset( $value['placeholder_author'] ) ? sanitize_text_field( $value['placeholder_author'] ) : '',
        'placeholder_date'   => isset( $value['placeholder_date'] ) ? sanitize_text_field( $value['placeholder_date'] ) : '',
        'placeholder_terms'  => isset( $value['placeholder_terms'] ) ? sanitize_text_field( $value['placeholder_terms'] ) : '',
        'fallback_selector'  => isset( $value['fallback_selector'] ) ? sanitize_text_field( $value['fallback_selector'] ) : ( isset( $defaults['fallback_selector'] ) ? $defaults['fallback_selector'] : '' ),
    );

    return wp_parse_args( $out, $defaults );
}

/**
 * Migrazione da vecchie opzioni ypb_* → cpc_options
 */
add_action( 'admin_init', function () {
    $current = get_option( 'cpc_options', null );
    if ( $current !== null ) return; // già configurato

    $migrated = false;
    $defaults = cpc_settings_defaults();
    $out = $defaults;

    // ypb_acf_keys (stringa multiriga)
    $old_keys = get_option( 'ypb_acf_keys', null );
    if ( is_string( $old_keys ) && $old_keys !== '' ) {
        $lines = preg_split( '/\r\n|\r|\n/', $old_keys );
        $clean = array();
        foreach ( $lines as $raw ) {
            $raw = trim( wp_strip_all_tags( (string) $raw ) );
            if ( $raw !== '' ) $clean[] = $raw;
        }
        if ( $clean ) {
            $out['acf_selectors'] = array_slice( array_values( array_unique( $clean ) ), 0, 50 );
            $migrated = true;
        }
    }

    // ypb_options (array legacy, se presente)
    $old_opts = get_option( 'ypb_options', null );
    if ( is_array( $old_opts ) ) {
        if ( isset( $old_opts['excerpt_chars'] ) ) $out['excerpt_chars'] = max( 0, (int) $old_opts['excerpt_chars'] );
        if ( isset( $old_opts['show_author'] ) )   $out['show_author']   = (int) ! empty( $old_opts['show_author'] );
        if ( isset( $old_opts['show_published'] )) $out['show_published']= (int) ! empty( $old_opts['show_published'] );
        if ( isset( $old_opts['show_category'] ) ) $out['show_category'] = (int) ! empty( $old_opts['show_category'] );
        if ( isset( $old_opts['placeholder_author'] ) ) $out['placeholder_author'] = sanitize_text_field( $old_opts['placeholder_author'] );
        if ( isset( $old_opts['placeholder_date'] ) )   $out['placeholder_date']   = sanitize_text_field( $old_opts['placeholder_date'] );
        if ( isset( $old_opts['placeholder_terms'] ) )  $out['placeholder_terms']  = sanitize_text_field( $old_opts['placeholder_terms'] );
        $migrated = true;
    }

    if ( $migrated ) {
        update_option( 'cpc_options', cpc_sanitize_options( $out ), false );
        // non cancelliamo automaticamente le vecchie opzioni per sicurezza
    }
} );

/**
 * Registrazione setting/section/fields
 */
add_action( 'admin_init', function() {

    register_setting(
        'cpc_settings',
        'cpc_options',
        array(
            'type'              => 'array',
            'sanitize_callback' => 'cpc_sanitize_options',
            'show_in_rest'      => false,
        )
    );

    add_settings_section(
        'cpc_main_section',
        __( 'Cross-posting Cards – Options', 'cross-posting-cards' ),
        function () {
            echo '<p>'. esc_html__( 'Select the target post or page directly in the block. These settings control the excerpt source fields and the card metadata.', 'cross-posting-cards' ) .'</p>';
        },
        'cpc_settings_page'
    );

    // ACF selectors (textarea)
    add_settings_field(
        'cpc_acf_selectors',
        __( 'ACF excerpt fields (one per line)', 'cross-posting-cards' ),
        function () {
            $opts = get_option( 'cpc_options', cpc_settings_defaults() );
            $value = '';
            if ( ! empty( $opts['acf_selectors'] ) && is_array( $opts['acf_selectors'] ) ) {
                $value = implode( "\n", array_map( 'sanitize_text_field', $opts['acf_selectors'] ) );
            }
            printf(
                '<textarea name="cpc_options[acf_selectors]" rows="6" cols="60" class="large-text code" placeholder="%s">%s</textarea><p class="description">%s</p>',
                esc_attr__( "example:\nfield_summary\ncustom_excerpt", 'cross-posting-cards' ),
                esc_textarea( $value ),
                esc_html__( 'Text fields read from the target content, in order: the first non-empty one becomes the excerpt. If none matches, the target content is used. For compatibility, an ACF relationship field on the host content listed here can still provide the target when none is selected in the block.', 'cross-posting-cards' )
            );
        },
        'cpc_settings_page',
        'cpc_main_section'
    );

    // Excerpt chars
    add_settings_field(
        'cpc_excerpt_chars',
        __( 'Excerpt length (characters)', 'cross-posting-cards' ),
        function () {
            $opts = get_option( 'cpc_options', cpc_settings_defaults() );
            $val  = isset( $opts['excerpt_chars'] ) ? (int) $opts['excerpt_chars'] : 240;
            printf(
                '<input type="number" min="0" step="1" name="cpc_options[excerpt_chars]" value="%d" class="small-text" />',
                $val
            );
            echo ' <p class="description">'. esc_html__( 'Default for blocks without their own excerpt length. 0 disables trimming.', 'cross-posting-cards' ) .'</p>';
        },
        'cpc_settings_page',
        'cpc_main_section'
    );

    // Show toggles
    add_settings_field(
        'cpc_show_toggles',
        __( 'Show elements', 'cross-posting-cards' ),
        function () {
            $opts = get_option( 'cpc_options', cpc_settings_defaults() );
            $fields = array(
                'show_author'    => __( 'Author', 'cross-posting-cards' ),
                'show_published' => __( 'Date', 'cross-posting-cards' ),
                'show_category'  => __( 'Category/terms', 'cross-posting-cards' ),
            );
            echo '<fieldset>';
            foreach ( $fields as $key => $label ) {
                $checked = ! empty( $opts[ $key ] ) ? 'checked' : '';
                printf(
                    '<label style="display:block;margin:2px 0;"><input type="checkbox" name="cpc_options[%1$s]" value="1" %3$s /> %2$s</label>',
                    esc_attr( $key ),
                    esc_html( $label ),
                    $checked
                );
            }
            echo '</fieldset>';
        },
        'cpc_settings_page',
        'cpc_main_section'
    );

    // Placeholders
    add_settings_field(
        'cpc_placeholders',
        __( 'Placeholders (optional)', 'cross-posting-cards' ),
        function () {
            $opts = get_option( 'cpc_options', cpc_settings_defaults() );
            $pa = isset( $opts['placeholder_author'] ) ? $opts['placeholder_author'] : '';
            $pd = isset( $opts['placeholder_date'] )   ? $opts['placeholder_date']   : '';
            $pt = isset( $opts['placeholder_terms'] )  ? $opts['placeholder_terms']  : '';
            ?>
            <table class="form-table" role="presentation" style="margin:0">
                <tr>
                    <th scope="row" style="padding-left:0"><?php echo esc_html__( 'Author', 'cross-posting-cards' ); ?></th>
                    <td><input type="text" class="regular-text" name="cpc_options[placeholder_author]" value="<?php echo esc_attr( $pa ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row" style="padding-left:0"><?php echo esc_html__( 'Date', 'cross-posting-cards' ); ?></th>
                    <td><input type="text" class="regular-text" name="cpc_options[placeholder_date]" value="<?php echo esc_attr( $pd ); ?>" /></td>
                </tr>
                <tr>
                    <th scope="row" style="padding-left:0"><?php echo esc_html__( 'Category/terms', 'cross-posting-cards' ); ?></th>
                    <td><input type="text" class="regular-text" name="cpc_options[placeholder_terms]" value="<?php echo esc_attr( $pt ); ?>" /></td>
                </tr>
            </table>
            <p class="description"><?php echo esc_html__( 'Used only when the real value is missing.', 'cross-posting-cards' ); ?></p>
            <?php
        },
        'cpc_settings_page',
        'cpc_main_section'
    );
} );

/**
 * Pagina "Impostazioni → Cross-posting Cards"
 */
add_action( 'admin_menu', function () {
    add_options_page(
        __( 'Cross-posting Cards', 'cross-posting-cards' ),
        __( 'Cross-posting Cards', 'cross-posting-cards' ),
        'manage_options',
        'cpc-settings',
        function () {
            if ( ! current_user_can( 'manage_options' ) ) {
                return;
            }
            echo '<div class="wrap">';
            echo '<h1>'. esc_html__( 'Cross-posting Cards – Settings', 'cross-posting-cards' ) .'</h1>';
            echo '<form method="post" action="options.php">';
            settings_fields( 'cpc_settings' );
            do_settings_sections( 'cpc_settings_page' );
            submit_button();
            echo '</form>';
            echo '</div>';
        }
    );
} );
