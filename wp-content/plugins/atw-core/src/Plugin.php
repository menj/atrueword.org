<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Wires every module to WordPress. Nothing here depends on the active theme:
 * output reaches the page through the_content, shortcodes and wp_head, which
 * every theme (Newspaper included) calls.
 */
final class Plugin
{
	public static function boot(): void
	{
		Modules::load();
		ContentTypes::register();
		ClaimFields::register();
		OrganisationFields::register();
		PolicyDocument::register();
		ReferenceId::register();
		RevisionLog::register();
		ClaimRenderer::register();
		Shortcodes::register();
		Cues::register();
		Endnotes::register();
		Citation::register();
		StructuredData::register();
		Satire::register();
		Privacy::register();
		Assets::register();
		SeedSync::register();
		SeedImages::register();
		Home::register();
		Setup::register();

		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'atw', Cli::class );
		}
	}
}
