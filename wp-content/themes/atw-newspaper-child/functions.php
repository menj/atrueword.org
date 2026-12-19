<?php
/**
 * ATW child theme for Newspaper. Styling only: every ATW feature lives in
 * the ATW Core plugin, so it keeps working if the theme ever changes.
 */

declare(strict_types=1);

namespace ATW\NewspaperChild;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION = '0.3.0';

// Priority 11 claims the 'td-theme' handle for the parent stylesheet before
// Newspaper (priority 1001) would point it at this child's style.css instead.
// This is tagDiv's documented child-theme method.
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_parent_style', 11 );

// tagDiv Composer enqueues its CSS at priorities 1000-1003; 1100 puts ATW styles after them.
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_child_styles', 1100 );

function enqueue_parent_style(): void
{
	$parent_version = defined( 'TD_THEME_VERSION' ) ? (string) TD_THEME_VERSION : VERSION;
	wp_enqueue_style( 'td-theme', get_template_directory_uri() . '/style.css', array(), $parent_version );
}

/** Self-hosted fonts, then the ATW overrides, after every Newspaper and plugin stylesheet. */
function enqueue_child_styles(): void
{
	$dependencies = array( 'td-theme' );
	foreach ( array( 'td-legacy-framework-front-style', 'tdb_style_cloud_templates_front', 'atw-core' ) as $handle ) {
		if ( wp_style_is( $handle, 'registered' ) ) {
			$dependencies[] = $handle;
		}
	}
	wp_enqueue_style( 'atw-fonts', get_stylesheet_directory_uri() . '/fonts.css', array(), VERSION );
	$dependencies[] = 'atw-fonts';
	wp_enqueue_style( 'td-theme-child', get_stylesheet_uri(), $dependencies, VERSION );
	$logo_font = logo_font_css();
	if ( $logo_font !== '' ) {
		wp_add_inline_style( 'atw-fonts', $logo_font );
	}
	// Turns card labels into plain text for keyboard users; titles stay links.
	wp_enqueue_script( 'atw-card-labels', get_stylesheet_directory_uri() . '/js/card-labels.js', array(), VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}

add_action( 'wp_head', __NAMESPACE__ . '\\preload_fonts', 1 );

/** Preloads the faces used above the fold on every page, to avoid a flash of fallback text. */
function preload_fonts(): void
{
	$files = array(
		'fonts/montserrat-latin-wght-normal.woff2',
		'fonts/source-serif-4-latin-wght-normal.woff2',
		'fonts/libre-franklin-latin-800-normal.woff2',
	);
	foreach ( $files as $file ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_stylesheet_directory_uri() . '/' . $file )
		);
	}
}

/**
 * The Arabic logo mark (كلمة حق) can use the editor's own logo font. Its licence
 * is unconfirmed, so it is never committed or shipped: drop the file into this
 * theme's fonts/ folder on the server as atw-logo.woff2, atw-logo.otf or
 * atw-logo.ttf (or any file whose name contains "narm"), and it is used for the
 * mark only. Without it the mark falls back to Amiri.
 */
function logo_font_css(): string
{
	$dir   = get_stylesheet_directory() . '/fonts/';
	$files = array();
	foreach ( array( 'woff2', 'otf', 'ttf' ) as $ext ) {
		$files = array_merge( $files, (array) glob( $dir . 'atw-logo.' . $ext ), (array) glob( $dir . '*narm*.' . $ext ) );
	}
	$file = (string) ( $files[0] ?? '' );
	if ( $file === '' || ! is_readable( $file ) ) {
		return '';
	}
	$formats = array( 'woff2' => 'woff2', 'otf' => 'opentype', 'ttf' => 'truetype' );
	$format  = $formats[ strtolower( pathinfo( $file, PATHINFO_EXTENSION ) ) ] ?? 'truetype';
	$url     = get_stylesheet_directory_uri() . '/fonts/' . rawurlencode( basename( $file ) );
	return sprintf(
		"@font-face{font-family:'ATW Logo';src:url(%s) format('%s');font-display:swap}\n:root{--atw-logo-font:'ATW Logo',var(--atw-arabic-font)}",
		esc_url_raw( $url ),
		$format
	);
}

add_filter( 'option_td_011', __NAMESPACE__ . '\\reader_privacy_options' );

/**
 * Newspaper settings that would expose readers or invite false authority are
 * forced off, whatever the theme panel says:
 * - Facebook "Like" buttons above and below posts load an iframe from
 *   facebook.com on every article, which tells Facebook who reads ATW.
 * - Article view counts are not shown: ATW publishes measured counts only
 *   where they are documented, and a reader count is not one of them.
 * - On a satire post the SATIRE label above the text is the one label, so
 *   the "Satire" category tag is hidden in the post header (Newspaper's
 *   per-category "hide on post" setting). Cards still show it.
 * Only these keys change; the rest of the theme settings pass through.
 *
 * @param mixed $options Newspaper's settings array (option td_011).
 * @return mixed
 */
function reader_privacy_options( mixed $options ): mixed
{
	if ( ! is_array( $options ) ) {
		return $options;
	}
	$options['tds_top_like_show']    = 'hide';
	$options['tds_bottom_like_show'] = 'hide';
	$options['tds_p_show_views']     = 'hide';

	$satire_slug = class_exists( '\\ATW\\Core\\Settings' ) ? \ATW\Core\Settings::text( 'satire_category' ) : 'satire';
	$satire      = get_category_by_slug( $satire_slug !== '' ? $satire_slug : 'satire' );
	if ( $satire instanceof \WP_Term ) {
		$category_options = is_array( $options['category_options'] ?? null ) ? $options['category_options'] : array();
		$category_options[ $satire->term_id ]['tdc_hide_on_post'] = 'hide';
		$options['category_options'] = $category_options;
	}
	return $options;
}
