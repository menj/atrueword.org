<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * WP-CLI commands: `wp atw seed` and `wp atw images`.
 */
final class Cli
{
	/**
	 * Creates and updates content from the JSON seed files.
	 *
	 * ## OPTIONS
	 *
	 * [--dry-run]
	 * : Report what would change without changing anything.
	 *
	 * [--force]
	 * : Also overwrite items that an editor has changed in WordPress.
	 *
	 * @param list<string>          $args
	 * @param array<string, string> $assoc_args
	 */
	public function seed( array $args, array $assoc_args ): void
	{
		$dry_run = isset( $assoc_args['dry-run'] );
		$report  = SeedSync::run( $dry_run, isset( $assoc_args['force'] ) );
		foreach ( array( 'created', 'updated', 'kept' ) as $key ) {
			foreach ( $report[ $key ] as $title ) {
				\WP_CLI::log( sprintf( '%-8s %s', $key, $title ) );
			}
		}
		foreach ( $report['notes'] as $line ) {
			\WP_CLI::log( 'note     ' . $line );
		}
		foreach ( $report['errors'] as $line ) {
			\WP_CLI::warning( $line );
		}
		\WP_CLI::success(
			sprintf(
				'%s%d created, %d updated, %d unchanged, %d kept (edited in WordPress), %d terms added, %d images queued.',
				$dry_run ? 'Dry run: ' : '',
				count( $report['created'] ),
				count( $report['updated'] ),
				$report['unchanged'],
				count( $report['kept'] ),
				$report['terms'],
				$report['images_queued']
			)
		);
	}

	/**
	 * Imports queued Wikimedia Commons images now instead of waiting for WP-Cron.
	 *
	 * ## OPTIONS
	 *
	 * [--limit=<limit>]
	 * : How many to import in this run.
	 * ---
	 * default: 10
	 * ---
	 *
	 * [--retry-failed]
	 * : Put failed images back in the queue first.
	 *
	 * @param list<string>          $args
	 * @param array<string, string> $assoc_args
	 */
	public function images( array $args, array $assoc_args ): void
	{
		$result = SeedImages::processQueue( max( 1, absint( $assoc_args['limit'] ?? 10 ) ), isset( $assoc_args['retry-failed'] ) );
		if ( $result['problem'] !== '' ) {
			\WP_CLI::error( $result['problem'] );
		}
		\WP_CLI::success( sprintf( '%d imported, %d failed, %d still waiting.', $result['imported'], $result['failed'], $result['remaining'] ) );
	}
}
