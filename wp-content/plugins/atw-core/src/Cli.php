<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * WP-CLI commands: `wp atw seed`.
 */
final class Cli
{
	/**
	 * Creates draft starter content. Existing items are skipped.
	 *
	 * ## OPTIONS
	 *
	 * [--what=<what>]
	 * : terms, pages, organizations or all.
	 * ---
	 * default: all
	 * ---
	 *
	 * @param list<string>          $args
	 * @param array<string, string> $assoc_args
	 */
	public function seed( array $args, array $assoc_args ): void
	{
		$what = $assoc_args['what'] ?? 'all';
		if ( $what === 'terms' || $what === 'all' ) {
			\WP_CLI::log( sprintf( 'Terms created: %d', Seeder::terms() ) );
		}
		if ( $what === 'pages' || $what === 'all' ) {
			$this->report( 'Pages', Seeder::pages() );
		}
		if ( in_array( $what, array( 'organizations', 'organisations', 'all' ), true ) ) {
			$this->report( 'Organisations', Seeder::organisations() );
		}
		\WP_CLI::success( 'Done. Everything created is a draft.' );
	}

	/** @param array{created: list<string>, skipped: list<string>} $report */
	private function report( string $label, array $report ): void
	{
		\WP_CLI::log( sprintf( '%s created: %d, skipped: %d', $label, count( $report['created'] ), count( $report['skipped'] ) ) );
	}
}
