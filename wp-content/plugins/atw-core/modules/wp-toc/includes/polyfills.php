<?php
/**
 * ATW change: polyfills for array_any() and array_find() (native in PHP 8.4,
 * and shipped by WordPress 6.8+), so WP TOC runs on ATW's PHP 8.2 minimum.
 *
 * @package WP_TOC
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'array_any' ) ) {
	/**
	 * @param array    $array    Values to test.
	 * @param callable $callback Receives value and key.
	 */
	function array_any( array $array, callable $callback ): bool {
		foreach ( $array as $key => $value ) {
			if ( $callback( $value, $key ) ) {
				return true;
			}
		}
		return false;
	}
}

if ( ! function_exists( 'array_find' ) ) {
	/**
	 * @param array    $array    Values to search.
	 * @param callable $callback Receives value and key.
	 * @return mixed First matching value, or null.
	 */
	function array_find( array $array, callable $callback ): mixed {
		foreach ( $array as $key => $value ) {
			if ( $callback( $value, $key ) ) {
				return $value;
			}
		}
		return null;
	}
}
