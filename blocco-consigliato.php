<?php
/**
 * Plugin Name:  Cross-posting Cards
 * Description:  Gutenberg dynamic block for cross-post summaries/cards. Select the target in the block or via an ACF relationship field; excerpt fields configurable under Settings → Cross-posting Cards.
 * Version:  1.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: advanced-custom-fields
 * Author: Angelo Cicchiello
 * Author URI: https://angelocicchiello.dev
 * License: GPLv2 or later
 * Text Domain:  cross-posting-cards
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** Polyfill per PHP < 8 (str_starts_with) */
if ( ! function_exists( 'str_starts_with' ) ) {
	function str_starts_with( $haystack, $needle ) {
		$haystack = (string) $haystack;
		$needle   = (string) $needle;
		if ( $needle === '' ) return true;
		return strpos( $haystack, $needle ) === 0;
	}
}

/** Traduzioni */
add_action( 'init', function() {
	load_plugin_textdomain( 'cross-posting-cards', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

/** Compatibilità se manca ACF PRO */
if ( ! function_exists( 'acf_register_block_type' ) ) {
	function acf_register_block_type( $args ) {}
}

/** Opzioni */
function cpc_get_options() {
	$opt = get_option( 'cpc_options' );
	if ( ! is_array( $opt ) ) $opt = [];
	$defaults = [
		'show_published'     => 1,
		'show_author'        => 1,
		'show_category'      => 1,
		'excerpt_chars'      => 240,
		'acf_selectors'      => [],
		'fallback_selector'  => '',
		'placeholder_author' => '',
		'placeholder_date'   => '',
		'placeholder_terms'  => '',
	];
	return wp_parse_args( $opt, $defaults );
}

/** Selettori ACF */
if ( ! function_exists( 'cpc_get_acf_selectors' ) ) {
	function cpc_get_acf_selectors() {
		$opt = cpc_get_options();
		$selectors = [];
		if ( isset( $opt['acf_selectors'] ) ) $selectors = (array) $opt['acf_selectors'];
		if ( ! empty( $opt['fallback_selector'] ) && is_string( $opt['fallback_selector'] ) ) {
			$selectors[] = $opt['fallback_selector'];
		}
		$selectors = array_map( 'trim', array_filter( array_unique( $selectors ) ) );
		return array_values( $selectors );
	}
}

/** Helpers i18n */
function cpc__( $text ) { return __( $text, 'cross-posting-cards' ); }
function cpc_e( $text ) { echo esc_html( __( $text, 'cross-posting-cards' ) ); }

/** Plain text */
function cpc_plain_text( $html ) {
	$html = wp_kses_post( (string) $html );
	$html = strip_shortcodes( $html );
	return trim( wp_strip_all_tags( $html ) );
}

/** Snippet con ellissi */
function cpc_snippet( $plain, $chars = null ) {
	$plain = (string) $plain;
	if ( $chars === null ) $chars = (int) cpc_get_options()['excerpt_chars'];
	$chars    = (int) apply_filters( 'cpc_excerpt_chars', $chars );
	$ellipsis = (string) apply_filters( 'cpc_excerpt_ellipsis', '…' );

	$len = function_exists( 'mb_strlen' ) ? mb_strlen( $plain ) : strlen( $plain );
	if ( $len > $chars && $chars > 0 ) {
		$snippet = function_exists( 'mb_substr' ) ? mb_substr( $plain, 0, $chars ) : substr( $plain, 0, $chars );
		return rtrim( $snippet ) . $ellipsis;
	}
	return $plain;
}

/** Immagine */
function cpc_get_square_image_html( $post_id ) {
	if ( ! has_post_thumbnail( $post_id ) ) return '';
	$thumb = get_the_post_thumbnail( $post_id, 'cpc-square', [
		'class'    => 'cpc-card__image',
		'loading'  => 'lazy',
		'decoding' => 'async',
	] );
	return $thumb ?: '';
}

/** Titolo con link */
function cpc_get_title_link_html( $post_id ) {
	$title = get_the_title( $post_id );
	if ( $title === '' ) $title = cpc__( 'Untitled' );
	$url = get_permalink( $post_id );
	return $url ? sprintf( '<a class="cpc-card__title" href="%s">%s</a>', esc_url( $url ), esc_html( $title ) ) : esc_html( $title );
}

/** Meta autore/data/termini */
function cpc_get_meta_html( $post_id ) {
	$opt = cpc_get_options();
	$parts = [];

	if ( $opt['show_author'] ) {
		$author = get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $post_id ) );
		if ( ! $author ) $author = (string) $opt['placeholder_author'];
		if ( $author ) $parts[] = '<span class="cpc-card__author">' . esc_html( $author ) . '</span>';
	}

	if ( $opt['show_published'] ) {
		$date = get_the_date( '', $post_id );
		if ( ! $date ) $date = (string) $opt['placeholder_date'];
		if ( $date ) $parts[] = '<time class="cpc-card__date" datetime="' . esc_attr( get_post_time( 'c', true, $post_id ) ) . '">' . esc_html( $date ) . '</time>';
	}

	if ( $opt['show_category'] ) {
		$tax = get_object_taxonomies( get_post_type( $post_id ), 'objects' );
		$first_tax = null;
		foreach ( $tax as $t ) if ( $t->hierarchical ) { $first_tax = $t; break; }
		if ( ! $first_tax && ! empty( $tax ) ) $first_tax = reset( $tax );
		$terms_html = '';
		if ( $first_tax ) {
			$terms = get_the_terms( $post_id, $first_tax->name );
			if ( $terms && ! is_wp_error( $terms ) ) {
				$names = wp_list_pluck( $terms, 'name' );
				$terms_html = esc_html( implode( ', ', array_slice( $names, 0, 3 ) ) );
			}
		}
		if ( ! $terms_html ) $terms_html = (string) $opt['placeholder_terms'];
		if ( $terms_html ) $parts[] = '<span class="cpc-card__terms">' . $terms_html . '</span>';
	}

	return $parts ? '<div class="cpc-card__meta">' . implode( ' · ', $parts ) . '</div>' : '';
}

/** Sorgente contenuto (solo testo: mai valori relazione/ID come estratto) */
function cpc_get_source_content( $post_id ) {
	$selectors = cpc_get_acf_selectors();
	foreach ( $selectors as $sel ) {
		$val = function_exists( 'get_field' ) ? get_field( $sel, $post_id, false ) : '';
		if ( is_string( $val ) && trim( $val ) !== '' && ! is_numeric( trim( $val ) ) ) return $val;
		if ( is_array( $val ) ) {
			// Accetta solo array di stringhe testuali: array di ID/oggetti sono relazioni, non estratto.
			$flat = [];
			foreach ( $val as $item ) {
				if ( ! is_string( $item ) ) { $flat = []; break; }
				if ( trim( $item ) !== '' && ! is_numeric( trim( $item ) ) ) $flat[] = $item;
			}
			if ( $flat ) return implode( "\n\n", $flat );
		}
	}
	$post = get_post( $post_id );
	return $post ? (string) $post->post_content : '';
}

/** URL → post_id */
function cpc_post_id_from_url( $url ) {
	$id = url_to_postid( $url );
	if ( $id ) return (int) $id;
	$path = trim( wp_parse_url( $url, PHP_URL_PATH ) ?? '', '/' );
	if ( ! $path ) return 0;
	$home_path = trim( wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( $home_path && str_starts_with( $path, $home_path ) ) {
		$path = trim( substr( $path, strlen( $home_path ) ), '/' );
	}
	$post_types = get_post_types( [ 'public' => true ] );
	$post = get_page_by_path( $path, OBJECT, $post_types );
	return $post ? (int) $post->ID : 0;
}

/** Estrae post_id da valore misto */
function cpc_extract_post_id_from_mixed( $val ) {
	if ( empty( $val ) ) return 0;
	if ( is_numeric( $val ) ) return (int) $val;
	if ( is_object( $val ) && isset( $val->ID ) ) return (int) $val->ID;
	if ( is_array( $val ) ) {
		if ( isset( $val[0] ) ) return cpc_extract_post_id_from_mixed( $val[0] );
		if ( isset( $val['ID'] ) ) return (int) $val['ID'];
		if ( isset( $val['url'] ) ) return cpc_post_id_from_url( $val['url'] );
	}
	if ( is_string( $val ) && str_starts_with( $val, 'http' ) ) return cpc_post_id_from_url( $val );
	return 0;
}

/**
 * Risolve il target con precedenza prevedibile:
 * 1) target esplicito nel blocco (target_post_id, poi target_url, poi acf_key);
 * 2) campi ACF del blocco (ACF Pro: postId/url e nomi generici);
 * 3) relazione ACF sul contenuto ospite (selettori configurati);
 * 4) nessun target.
 * Un target esplicito ma non pubblicato/non risolvibile NON ripiega su altre sorgenti.
 *
 * @return array{id:int,reason:string} reason: ok|none|unpublished|invalid
 */
function cpc_resolve_target( $fields, $attributes = [] ) {
	$check = function( $id ) {
		$id = (int) $id;
		if ( $id <= 0 || ! get_post( $id ) ) return [ 'id' => 0, 'reason' => 'invalid' ];
		if ( get_post_status( $id ) !== 'publish' ) return [ 'id' => 0, 'reason' => 'unpublished' ];
		return [ 'id' => $id, 'reason' => 'ok' ];
	};

	// 1) Target esplicito nel blocco (selezione nativa, senza ACF Pro).
	if ( ! empty( $attributes['target_post_id'] ) ) {
		return $check( $attributes['target_post_id'] );
	}
	if ( ! empty( $attributes['target_url'] ) && is_string( $attributes['target_url'] ) ) {
		return $check( cpc_post_id_from_url( trim( $attributes['target_url'] ) ) );
	}
	if ( ! empty( $attributes['acf_key'] ) && is_string( $attributes['acf_key'] ) && function_exists( 'get_field' ) ) {
		$maybe = cpc_extract_post_id_from_mixed( get_field( $attributes['acf_key'] ) );
		if ( $maybe ) return $check( $maybe );
		return [ 'id' => 0, 'reason' => 'invalid' ];
	}

	// 2) Campi ACF del blocco (presenti con ACF Pro) e nomi generici legacy.
	if ( ! empty( $fields['postId'] ) ) {
		return $check( cpc_extract_post_id_from_mixed( $fields['postId'] ) );
	}
	if ( ! empty( $fields['url'] ) && is_string( $fields['url'] ) ) {
		return $check( cpc_post_id_from_url( trim( $fields['url'] ) ) );
	}
	foreach ( [ 'target','target_post','post','linked_post','relation','relationship','link','article' ] as $k ) {
		if ( isset( $fields[ $k ] ) && $fields[ $k ] !== '' && $fields[ $k ] !== null && $fields[ $k ] !== [] ) {
			$maybe = cpc_extract_post_id_from_mixed( $fields[ $k ] );
			if ( $maybe ) return $check( $maybe );
		}
	}

	// 3) Relazione ACF sul contenuto ospite, tramite selettori configurati (compatibilità).
	$selectors = cpc_get_acf_selectors();
	if ( function_exists( 'get_field' ) && $selectors ) {
		foreach ( $selectors as $sel ) {
			$raw = isset( $fields[ $sel ] ) ? $fields[ $sel ] : get_field( $sel );
			$maybe = cpc_extract_post_id_from_mixed( $raw );
			if ( $maybe ) return $check( $maybe );
		}
	}

	return [ 'id' => 0, 'reason' => 'none' ];
}

/** Compatibilità: solo ID pubblicato o 0. */
function cpc_resolve_target_post( $fields, $attributes = [] ) {
	$resolved = cpc_resolve_target( $fields, $attributes );
	return (int) $resolved['id'];
}

/** True in editor/anteprima REST o admin, per utenti che possono modificare contenuti. */
function cpc_is_editor_context() {
	if ( ! current_user_can( 'edit_posts' ) ) return false;
	if ( is_admin() ) return true;
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return true;
	if ( function_exists( 'is_preview' ) && is_preview() ) return true;
	return false;
}

/**
 * Attributi wrapper Gutenberg (align/spacing/className).
 * In editor l'anteprima SSR è già dentro il wrapper di useBlockProps():
 * lì restituiamo solo le classi della card per evitare wrapper annidati.
 */
function cpc_wrapper_attributes( $extra_class ) {
	$is_ssr_edit = defined( 'REST_REQUEST' ) && REST_REQUEST
		&& isset( $_REQUEST['context'] ) && $_REQUEST['context'] === 'edit'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $is_ssr_edit || ! function_exists( 'get_block_wrapper_attributes' ) ) {
		return 'class="' . esc_attr( $extra_class ) . '"';
	}
	return get_block_wrapper_attributes( [ 'class' => $extra_class ] );
}

/** Placeholder editor: chiaro, non sembra una card valida, mai mostrato ai visitatori. */
function cpc_render_placeholder( $reason ) {
	if ( $reason === 'unpublished' ) {
		$message = __( 'Cross-posting Card: the selected target is not published, so nothing is shown to visitors. Publish it or choose another target in the block settings.', 'cross-posting-cards' );
	} elseif ( $reason === 'invalid' ) {
		$message = __( 'Cross-posting Card: the selected target could not be found, so nothing is shown to visitors. Choose a published post or page in the block settings.', 'cross-posting-cards' );
	} else {
		$message = __( 'Cross-posting Card: select a published post or page in the block settings, or set an ACF relationship field on this content. Nothing is shown to visitors until a valid target is selected.', 'cross-posting-cards' );
	}
	return '<div ' . cpc_wrapper_attributes( 'cpc-card cpc-card--empty' ) . '><p class="cpc-card__placeholder">'
		. esc_html( $message ) . '</p></div>';
}

/** Render card */
function cpc_render_card( $post_id, $attributes = [] ) {
	$title_html = cpc_get_title_link_html( $post_id );
	$meta_html  = cpc_get_meta_html( $post_id );
	$raw        = cpc_plain_text( cpc_get_source_content( $post_id ) );
	// excerpt_chars: assente o negativo = impostazione globale; 0 = nessun taglio; >0 = limite.
	$chars      = ( isset( $attributes['excerpt_chars'] ) && (int) $attributes['excerpt_chars'] >= 0 ) ? (int) $attributes['excerpt_chars'] : null;
	$excerpt    = cpc_snippet( $raw, $chars );
	$img        = cpc_get_square_image_html( $post_id );
	$media      = $img ? '<div class="cpc-card__media">' . $img . '</div>' : '';

	$show_btn   = ! empty( $attributes['show_button'] );
	$btn_label  = isset( $attributes['button_label'] ) ? trim( (string) $attributes['button_label'] ) : '';
	$btn_url    = get_permalink( $post_id );
	$button_html = '';
	if ( $show_btn && $btn_url ) {
		// Vuoto (o vecchio default inglese serializzato) = etichetta predefinita tradotta.
		if ( $btn_label === '' || $btn_label === 'Learn more' ) $btn_label = __( 'Learn more', 'cross-posting-cards' );
		$button_html = '<div class="cpc-card__actions"><a class="cpc-card__button" href="' . esc_url( $btn_url ) . '">' . esc_html( $btn_label ) . '</a></div>';
	}

	$html  = '<div ' . cpc_wrapper_attributes( 'cpc-card' ) . '>';
	$html .= $media;
	$html .= '<div class="cpc-card__content">';
	$html .= '<h3 class="cpc-card__heading">' . $title_html . '</h3>';
	if ( $meta_html ) $html .= $meta_html;
	if ( $excerpt !== '' ) $html .= '<p class="cpc-card__excerpt">' . esc_html( $excerpt ) . '</p>';
	$html .= $button_html . '</div></div>';

	return $html;
}

/** Render blocco */
function cpc_render_block( $attributes, $content = '', $block = null ) {
	try {
		$fields   = function_exists( 'get_fields' ) ? (array) get_fields() : [];
		$resolved = cpc_resolve_target( $fields, is_array( $attributes ) ? $attributes : [] );
		if ( ! $resolved['id'] ) {
			// Nessun fallback al contenuto corrente: ai visitatori non mostriamo nulla.
			return cpc_is_editor_context() ? cpc_render_placeholder( $resolved['reason'] ) : '';
		}
		return cpc_render_card( $resolved['id'], $attributes );
	} catch ( Throwable $e ) {
		error_log( '[Cross-posting Cards] Block rendering error: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		if ( ! cpc_is_editor_context() ) return '';
		return '<div ' . cpc_wrapper_attributes( 'cpc-card cpc-card--error' ) . '><p class="cpc-card__placeholder">'
			. esc_html__( 'Cross-posting Card: rendering error. Details are available in the PHP error log.', 'cross-posting-cards' )
			. ' ' . esc_html( $e->getMessage() ) . '</p></div>';
	}
}

/** Init: JS, CSS, localize */
add_action( 'init', function() {
	wp_register_script(
		'cpc-editor',
		plugins_url( 'build/editor.js', __FILE__ ),
		[ 'wp-blocks', 'wp-element', 'wp-i18n', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-api-fetch' ],
		'1.1.0',
		true
	);

	wp_localize_script( 'cpc-editor', 'cpcBlockData', [
		'acfSelectors'       => cpc_get_acf_selectors(),
		'settingsUrl'        => admin_url( 'options-general.php?page=cpc-settings' ),
		'globalExcerptChars' => (int) cpc_get_options()['excerpt_chars'],
	] );

	if ( function_exists( 'wp_set_script_translations' ) ) {
		wp_set_script_translations( 'cpc-editor', 'cross-posting-cards', plugin_dir_path( __FILE__ ) . 'languages' );
	}

	register_block_type( __DIR__, [ 'render_callback' => 'cpc_render_block' ] );

	$css = "
.cpc-card{display:grid;grid-template-columns:120px 1fr;gap:16px;align-items:start}
.cpc-card__media img{width:120px;height:120px;object-fit:cover;border-radius:8px}
.cpc-card__title{font-weight:600;text-decoration:none}
.cpc-card__heading{margin:0 0 .25rem 0;font-size:1.1rem;line-height:1.3}
.cpc-card__meta{opacity:.75;font-size:.9em;margin:.25rem 0}
.cpc-card__excerpt{margin:.5rem 0 0}
.cpc-card__actions{margin-top:.5rem}
.cpc-card__button{display:inline-block;padding:.4rem .75rem;border:1px solid #ccd;border-radius:4px;text-decoration:none}
.cpc-card--empty,.cpc-card--error{display:block;border:1px dashed #ccd;padding:.75rem;border-radius:6px}
.cpc-card__placeholder{margin:0}
@media (max-width:480px){.cpc-card{grid-template-columns:1fr}.cpc-card__media img{width:100%;height:auto}}
";
	wp_register_style( 'cpc-inline', false );
	wp_enqueue_style( 'cpc-inline' );
	wp_add_inline_style( 'cpc-inline', $css );
});

/** Traduzioni JS inline (niente file JSON, niente WP-CLI) */
add_action( 'enqueue_block_editor_assets', function () {
	// Lo script deve essere registrato (handle: cpc-editor)
	if ( ! wp_script_is( 'cpc-editor', 'registered' ) ) {
		return;
	}

	// Mostra le traduzioni solo se l'utente non è in en_US
	$locale = is_admin() ? get_user_locale() : determine_locale();
	if ( stripos( $locale, 'it_' ) !== 0 ) {
		return;
	}

	// Mappa delle stringhe usate in editor.js (e alcune utili del plugin)
	$messages = [
		"" => [
			"domain"        => "messages",
			"lang"          => "it",
			"plural-forms"  => "nplurals=2; plural=(n != 1);"
		],

		// --- Stringhe del blocco nell’editor (editor.js) ---
		"Cross-posting Card" => [ "Card di Cross-posting" ],
		"Target content" => [ "Contenuto di destinazione" ],
		"Target post or page" => [ "Articolo o pagina di destinazione" ],
		"Type at least 2 characters and choose a published post or page. This takes precedence over ACF fields." => [ "Digita almeno 2 caratteri e scegli un articolo o una pagina pubblicati. Questa scelta ha precedenza sui campi ACF." ],
		"Search published content…" => [ "Cerca contenuti pubblicati…" ],
		"Target URL (optional)" => [ "URL di destinazione (opzionale)" ],
		"Used only if no post is selected above. Must point to a local published post or page." => [ "Usato solo se sopra non è selezionato alcun contenuto. Deve puntare a un articolo o una pagina locali pubblicati." ],
		"ACF relationship field on this content (optional)" => [ "Campo relazione ACF su questo contenuto (opzionale)" ],
		"Advanced/legacy: an ACF post object or relationship field on the current content. Used only if no target is selected above." => [ "Avanzato/legacy: campo ACF post object o relazione sul contenuto corrente. Usato solo se sopra non è selezionata alcuna destinazione." ],
		"— Select ACF field —" => [ "— Seleziona campo ACF —" ],
		"No ACF excerpt fields configured. The card will use the target content; you can add excerpt fields in Settings \u2192 Cross-posting Cards." => [ "Nessun campo ACF per l’estratto configurato. La card userà il contenuto di destinazione; puoi aggiungere campi per l’estratto in Impostazioni \u2192 Cross-posting Cards." ],
		"Open settings" => [ "Apri impostazioni" ],
		"Card options" => [ "Opzioni card" ],
		"Excerpt length (characters)" => [ "Lunghezza estratto (caratteri)" ],
		"Empty = global setting (%d characters). 0 = no trimming." => [ "Vuoto = impostazione globale (%d caratteri). 0 = nessun taglio." ],
		"Show button" => [ "Mostra pulsante" ],
		"Button label" => [ "Testo del pulsante" ],
		"Leave empty to use the default label." => [ "Lascia vuoto per usare il testo predefinito." ],
		"Learn more" => [ "Scopri di più" ],

		// --- (Opzionali) stringhe lato PHP, non fanno male anche in JS ---
		"Untitled" => [ "Senza titolo" ],
		"No post selected" => [ "Nessun articolo selezionato" ],
		"Block rendering error:" => [ "Errore nel rendering del blocco:" ],
		"Target Post" => [ "Articolo di destinazione" ],
		"Target URL (optional)" => [ "URL di destinazione (opzionale)" ],
		"If set and points to a local post, the post will be resolved and used." => [ "Se impostato e punta a un contenuto locale, verrà risolto e utilizzato." ],
	];

	// Inietta le traduzioni PRIMA di caricare cpc-editor
	$inline = 'try{ wp.i18n.setLocaleData(' . wp_json_encode( $messages ) . ', "cross-posting-cards"); }catch(e){}';
	wp_add_inline_script( 'cpc-editor', $inline, 'before' );

	// Lascia anche il flusso “ufficiale” in caso in futuro aggiungerai i JSON con hash
	if ( function_exists( 'wp_set_script_translations' ) ) {
		wp_set_script_translations( 'cpc-editor', 'cross-posting-cards', plugin_dir_path( __FILE__ ) . 'languages' );
	}
}, 20 );


/** ACF field group di base */
add_action( 'acf/init', function() {
	if ( ! function_exists( 'acf_add_local_field_group' ) ) return;
	acf_add_local_field_group( [
		'key' => 'group_cpc_card',
		'title' => __( 'Cross-posting Card', 'cross-posting-cards' ),
		'fields' => [
			[
				'key' => 'field_cpc_target_post',
				'label' => __( 'Target Post', 'cross-posting-cards' ),
				'name' => 'postId',
				'type' => 'post_object',
				'post_type' => [ 'post', 'page' ],
				'return_format' => 'id',
				'ui' => 1,
			],
			[
				'key' => 'field_cpc_target_url',
				'label' => __( 'Target URL (optional)', 'cross-posting-cards' ),
				'name' => 'url',
				'type' => 'url',
				'instructions' => __( 'If set and points to a local post, the post will be resolved and used.', 'cross-posting-cards' ),
			],
		],
		'location' => [
			[
				[
					'param'    => 'block',
					'operator' => '==',
					'value'    => 'cpc/cross-posting-card',
				],
			],
		],
	] );
} );

/** Supporto immagine */
add_action( 'after_setup_theme', function() {
	if ( function_exists( 'add_image_size' ) ) {
		add_image_size( 'cpc-square', 400, 400, true );
	}
} );

/** Include pagina opzioni (se esiste) */
if ( file_exists( plugin_dir_path( __FILE__ ) . 'includes/Settings.php' ) ) {
	require_once plugin_dir_path( __FILE__ ) . 'includes/Settings.php';
}
