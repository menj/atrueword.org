<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Gives each claim a permanent identifier such as ATW-CSPII-0001 the first
 * time it is published, and uses it as the claim's URL slug so citations
 * never break. Numbers are never reused, even if a claim is deleted.
 */
final class ReferenceId
{
	public const META_KEY      = 'atw_reference_id';
	private const COUNTER_OPTION = 'atw_reference_counters';
	private const GENERAL_PREFIX = 'GEN';

	public static function register(): void
	{
		add_action( 'init', array( self::class, 'registerMeta' ) );
		// Priority 20 runs after the claim fields are saved, so the organisation is known.
		add_action( 'save_post_' . ContentTypes::CLAIM, array( self::class, 'maybeAssign' ), 20, 2 );
		add_action( 'save_post_' . ContentTypes::PAPER, array( self::class, 'maybeAssignPaper' ), 20, 2 );
	}

	public static function registerMeta(): void
	{
		foreach ( array( ContentTypes::CLAIM, ContentTypes::PAPER ) as $type ) {
			register_post_meta(
				$type,
				self::META_KEY,
				array(
					'type'          => 'string',
					'single'        => true,
					// Readable over REST but never writable: the ID is assigned here only.
					'show_in_rest'  => array( 'schema' => array( 'readonly' => true ) ),
					'auth_callback' => '__return_false',
				)
			);
		}
	}

	public static function get( int $post_id ): string
	{
		return (string) get_post_meta( $post_id, self::META_KEY, true );
	}

	public static function maybeAssign( int $post_id, \WP_Post $post ): void
	{
		if ( wp_is_post_revision( $post_id ) !== false || $post->post_status !== 'publish' ) {
			return;
		}
		if ( self::get( $post_id ) !== '' ) {
			return;
		}
		$org_id     = (int) ClaimFields::get( $post_id, 'organisation_id' );
		$prefix     = $org_id > 0 ? OrganisationFields::abbreviation( $org_id ) : '';
		$prefix     = $prefix !== '' ? $prefix : self::GENERAL_PREFIX;
		$reference  = sprintf( 'ATW-%s-%04d', $prefix, self::nextNumber( $prefix ) );

		update_post_meta( $post_id, self::META_KEY, $reference );
		self::setSlug( $post_id, strtolower( $reference ) );
	}

	/** Research papers are numbered in one series (ATW-RP-0001) but keep their readable slugs. */
	public static function maybeAssignPaper( int $post_id, \WP_Post $post ): void
	{
		if ( wp_is_post_revision( $post_id ) !== false || $post->post_status !== 'publish' || self::get( $post_id ) !== '' ) {
			return;
		}
		update_post_meta( $post_id, self::META_KEY, sprintf( 'ATW-RP-%04d', self::nextNumber( 'RP' ) ) );
	}

	private static function nextNumber( string $prefix ): int
	{
		/** @var array<string, int> $counters */
		$counters = (array) get_option( self::COUNTER_OPTION, array() );
		$next     = max( (int) ( $counters[ $prefix ] ?? 0 ), self::highestExisting( $prefix ) ) + 1;

		$counters[ $prefix ] = $next;
		update_option( self::COUNTER_OPTION, $counters, false );

		return $next;
	}

	/** Guards against a lost counter option by checking IDs already stored. */
	private static function highestExisting( string $prefix ): int
	{
		global $wpdb;
		$like  = $wpdb->esc_like( 'ATW-' . $prefix . '-' ) . '%';
		$values = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value LIKE %s",
				self::META_KEY,
				$like
			)
		);
		// Compared as numbers in PHP: a text sort would put ATW-GEN-9999 above ATW-GEN-10000.
		$highest = 0;
		foreach ( $values as $value ) {
			$parts   = explode( '-', (string) $value );
			$highest = max( $highest, (int) end( $parts ) );
		}
		return $highest;
	}

	private static function setSlug( int $post_id, string $slug ): void
	{
		global $wpdb;
		// A direct update avoids re-running save_post (wp_update_post would loop back here).
		$wpdb->update( $wpdb->posts, array( 'post_name' => sanitize_title( $slug ) ), array( 'ID' => $post_id ) );
		clean_post_cache( $post_id );
	}
}
