<?php

declare(strict_types=1);

namespace ATW\Core;

final class Assets
{
	public static function register(): void
	{
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	public static function enqueue(): void
	{
		wp_enqueue_style( 'atw-core', plugins_url( 'assets/atw-core.css', PLUGIN_FILE ), array(), VERSION );
		if ( is_singular() ) {
			wp_enqueue_script( 'atw-core', plugins_url( 'assets/atw-core.js', PLUGIN_FILE ), array(), VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
		}
	}
}
