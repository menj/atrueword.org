<?php
/**
 * Plugin Name:       ATW Core
 * Description:       Claim database, organization dossiers, satire labeling, privacy safeguards, table of contents and read-more fold for A True Word. Works with any theme.
 * Version:           0.4.1
 * Requires at least: 6.5
 * Requires PHP:      8.2
 * Author:            ATW Editorial Desk
 * License:           GPL-3.0-or-later
 * License note:      GPL-3.0 because the bundled WP TOC module is GPL-3.0-or-later; see modules/README.md.
 * Text Domain:       atw-core
 */

declare(strict_types=1);

namespace ATW\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const VERSION     = '0.4.1';
const PLUGIN_FILE = __FILE__;
const PLUGIN_DIR  = __DIR__;

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = __NAMESPACE__ . '\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		}
		$relative = substr( $class_name, strlen( $prefix ) );
		$path     = PLUGIN_DIR . '/src/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $path ) ) {
			require $path;
		}
	}
);

register_activation_hook( __FILE__, array( Setup::class, 'activate' ) );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
