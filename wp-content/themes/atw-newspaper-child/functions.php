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

const VERSION = '0.1.1';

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
	// Turns card labels into plain text for keyboard users; titles stay links.
	wp_enqueue_script( 'atw-card-labels', get_stylesheet_directory_uri() . '/js/card-labels.js', array(), VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
}

add_action( 'wp_head', __NAMESPACE__ . '\\preload_fonts', 1 );

/** Preloads the faces used above the fold on every page, to avoid a flash of fallback text. */
function preload_fonts(): void
{
	$files = array(
		'fonts/ibm-plex-sans-latin-700-normal.woff2',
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
