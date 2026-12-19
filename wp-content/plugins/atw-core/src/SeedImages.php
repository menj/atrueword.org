<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Featured images for seeded content, and the designed fallback images.
 *
 * A seed item can ask for an image three ways:
 *   "image": {"commons": "Library of Congress Main Reading Room"}  a Wikimedia Commons search
 *   "image": {"commons_page_id": 12345}                             one exact Commons file
 *   "image": {"file": "images/lead.jpg"}                            a file next to the seed file
 * Optional: "alt" (alt text), "licenses" (allowed Commons license names).
 *
 * Commons images are fetched by the bundled commons-image-dl bridge, which
 * runs its Python core on the server. That is slow, so requests wait in a
 * queue and a background job imports a few at a time. Until an image
 * arrives, and for any post without one, a designed image for the post's
 * series or section is shown instead, so no card is ever blank.
 */
final class SeedImages
{
	private const SPEC_META     = '_atw_seed_image';
	private const STATE_META    = '_atw_seed_image_state';
	private const FALLBACKS     = 'atw_fallback_images';
	private const COMMONS_MAP   = 'atw_commons_attachments';
	private const STATUS_OPTION = 'atw_commons_status';
	private const CRON          = 'atw_seed_images';
	private const PER_RUN       = 3;
	/** Prefix for problems worth retrying later (network, rate limits) rather than marking the image failed. */
	private const RETRY         = 'retry: ';
	/** Post types that get a fallback image when they have none of their own. */
	private const FALLBACK_TYPES = array( 'post', ContentTypes::CLAIM, ContentTypes::PAPER );

	public static function register(): void
	{
		add_action( 'after_setup_theme', array( self::class, 'imageSizes' ), 20 );
		add_action( self::CRON, array( self::class, 'processQueue' ) );
		add_filter( 'post_thumbnail_id', array( self::class, 'fallbackId' ), 10, 2 );
	}

	public static function imageSizes(): void
	{
		add_image_size( 'atw-wide', 1600, 900, true );
		add_image_size( 'atw-card', 800, 450, true );
	}

	/**
	 * Posts without a featured image show their series image (or their
	 * section's, or the general one) on the public site. The editor still
	 * sees "no featured image", so nothing is stored on the post.
	 */
	public static function fallbackId( int|false $thumbnail_id, mixed $post ): int|false
	{
		if ( $thumbnail_id || is_admin() || ! $post instanceof \WP_Post || ! in_array( $post->post_type, self::FALLBACK_TYPES, true ) ) {
			return $thumbnail_id;
		}
		$map = get_option( self::FALLBACKS, array() );
		if ( ! is_array( $map ) || $map === array() ) {
			return $thumbnail_id;
		}
		foreach ( self::fallbackKeys( $post ) as $key ) {
			if ( isset( $map[ $key ] ) && (int) $map[ $key ] > 0 ) {
				return (int) $map[ $key ];
			}
		}
		return $thumbnail_id;
	}

	/** @return list<string> fallback image names to try, most specific first */
	private static function fallbackKeys( \WP_Post $post ): array
	{
		$keys   = array();
		$series = get_the_terms( $post, ContentTypes::TAX_SERIES );
		if ( is_array( $series ) ) {
			foreach ( $series as $term ) {
				$keys[] = $term->slug;
			}
		}
		if ( Satire::isSatire( $post->ID ) ) {
			$keys[] = 'the-basement-dispatch';
		}
		$categories = get_the_terms( $post, 'category' );
		if ( is_array( $categories ) ) {
			foreach ( $categories as $term ) {
				$keys[] = $term->slug;
				foreach ( get_ancestors( $term->term_id, 'category' ) as $ancestor_id ) {
					$ancestor = get_term( $ancestor_id, 'category' );
					if ( $ancestor instanceof \WP_Term ) {
						$keys[] = $ancestor->slug;
					}
				}
			}
		}
		if ( $post->post_type === ContentTypes::PAPER ) {
			$keys[] = 'publications';
		}
		$keys[] = 'default';
		return array_values( array_unique( $keys ) );
	}

	/** Adds the designed images in assets/fallback/ to the Media Library once, and again if one was deleted. */
	public static function ensureFallbacks(): void
	{
		$map     = get_option( self::FALLBACKS, array() );
		$map     = is_array( $map ) ? $map : array();
		$changed = false;
		foreach ( glob( PLUGIN_DIR . '/assets/fallback/*.jpg' ) ?: array() as $file ) {
			$key = basename( $file, '.jpg' );
			if ( isset( $map[ $key ] ) && get_post( (int) $map[ $key ] ) instanceof \WP_Post ) {
				continue;
			}
			$id = self::importLocal( $file, 'ATW ' . ucwords( str_replace( '-', ' ', $key ) ), 0 );
			if ( $id > 0 ) {
				$map[ $key ] = $id;
				$changed     = true;
			}
		}
		if ( $changed ) {
			update_option( self::FALLBACKS, $map, false );
		}
	}

	/**
	 * Records an image request for a post. Local files are added at once;
	 * Commons requests wait for the background job.
	 *
	 * @param array<string, mixed> $spec
	 * @return bool true when a Commons request was queued
	 */
	public static function queue( int $post_id, array $spec, string $seed_dir ): bool
	{
		$normalized = array_filter(
			array(
				'commons'         => is_string( $spec['commons'] ?? null ) ? trim( $spec['commons'] ) : '',
				'commons_page_id' => absint( $spec['commons_page_id'] ?? 0 ),
				'file'            => is_string( $spec['file'] ?? null ) ? $spec['file'] : '',
				'alt'             => is_string( $spec['alt'] ?? null ) ? $spec['alt'] : '',
				'licenses'        => array_values( array_filter( array_map( 'strval', (array) ( $spec['licenses'] ?? array() ) ) ) ),
			)
		);
		$encoded = (string) wp_json_encode( $normalized );
		if ( get_post_meta( $post_id, self::SPEC_META, true ) === $encoded && has_post_thumbnail( $post_id ) ) {
			return false;
		}
		update_post_meta( $post_id, self::SPEC_META, wp_slash( $encoded ) );

		if ( isset( $normalized['file'] ) ) {
			$base = realpath( $seed_dir );
			$path = realpath( $seed_dir . '/' . $normalized['file'] );
			if ( $base === false || $path === false || ! str_starts_with( $path, $base . DIRECTORY_SEPARATOR ) ) {
				update_post_meta( $post_id, self::STATE_META, 'failed: file not found inside the seed folder' );
				return false;
			}
			$id = self::importLocal( $path, get_the_title( $post_id ), $post_id );
			if ( $id > 0 ) {
				self::attach( $post_id, $id, $normalized['alt'] ?? '' );
				update_post_meta( $post_id, self::STATE_META, 'done' );
			}
			return false;
		}
		if ( ! isset( $normalized['commons'] ) && ! isset( $normalized['commons_page_id'] ) ) {
			return false;
		}
		update_post_meta( $post_id, self::STATE_META, 'pending' );
		return true;
	}

	public static function scheduleSoon(): void
	{
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_single_event( time() + 30, self::CRON );
		}
	}

	/** @return array{pending: int, done: int, failed: int} */
	public static function counts(): array
	{
		global $wpdb;
		$rows   = $wpdb->get_results( $wpdb->prepare( "SELECT meta_value, COUNT(*) AS n FROM {$wpdb->postmeta} WHERE meta_key = %s GROUP BY meta_value", self::STATE_META ) );
		$counts = array( 'pending' => 0, 'done' => 0, 'failed' => 0 );
		foreach ( (array) $rows as $row ) {
			$state = str_starts_with( (string) $row->meta_value, 'failed' ) ? 'failed' : (string) $row->meta_value;
			if ( isset( $counts[ $state ] ) ) {
				$counts[ $state ] += (int) $row->n;
			}
		}
		return $counts;
	}

	/** Why Commons imports cannot run on this server, or '' when they can. */
	public static function bridgeProblem(): string
	{
		if ( ! function_exists( '\MENJ\CommonsImageDL\import_image' ) ) {
			return __( 'The Commons bridge is not loaded.', 'atw-core' );
		}
		if ( ! function_exists( 'proc_open' ) ) {
			return __( 'This server has proc_open disabled, so it cannot run the Python downloader.', 'atw-core' );
		}
		if ( ! defined( 'COMMONS_IMAGE_DL_PYTHON' ) || ! is_executable( (string) COMMONS_IMAGE_DL_PYTHON ) ) {
			return __( 'No Python found. Set COMMONS_IMAGE_DL_PYTHON in wp-config.php to a Python 3.10+ that has requests and Pillow installed.', 'atw-core' );
		}
		return '';
	}

	/** @return string the last Commons error, '' if the last run went well */
	public static function lastError(): string
	{
		return (string) get_option( self::STATUS_OPTION, '' );
	}

	/**
	 * Imports up to a few queued Commons images. Runs from WP-Cron, from
	 * `wp atw images`, and from the Settings screen button.
	 *
	 * @return array{imported: int, failed: int, remaining: int, problem: string}
	 */
	public static function processQueue( int $limit = self::PER_RUN, bool $retry_failed = false ): array
	{
		if ( $retry_failed ) {
			global $wpdb;
			$wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = 'pending' WHERE meta_key = %s AND meta_value LIKE %s", self::STATE_META, 'failed%' ) );
		}
		$result  = array( 'imported' => 0, 'failed' => 0, 'remaining' => 0, 'problem' => self::bridgeProblem() );
		$pending = get_posts(
			array(
				'post_type'      => 'any',
				'post_status'    => 'any',
				'posts_per_page' => $limit,
				'fields'         => 'ids',
				'meta_key'       => self::STATE_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- small, indexed admin job.
				'meta_value'     => 'pending', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( $result['problem'] !== '' ) {
			update_option( self::STATUS_OPTION, $result['problem'], false );
			$result['remaining'] = self::counts()['pending'];
			return $result;
		}

		// The bridge normally requires a logged-in user who can upload; this
		// background job is trusted, so it is allowed for its own duration only.
		$allow = static fn (): bool => true;
		add_filter( 'commons_image_dl_allowed', $allow );
		try {
			foreach ( $pending as $post_id ) {
				$message = self::importCommons( (int) $post_id );
				if ( str_starts_with( $message, self::RETRY ) ) {
					// Leave it waiting and stop: the next run tries again.
					update_option( self::STATUS_OPTION, substr( $message, strlen( self::RETRY ) ), false );
					break;
				}
				if ( $message === '' ) {
					++$result['imported'];
					update_post_meta( (int) $post_id, self::STATE_META, 'done' );
				} else {
					++$result['failed'];
					update_post_meta( (int) $post_id, self::STATE_META, 'failed: ' . $message );
					update_option( self::STATUS_OPTION, $message, false );
				}
			}
		} finally {
			remove_filter( 'commons_image_dl_allowed', $allow );
		}
		if ( $result['failed'] === 0 && $result['imported'] > 0 ) {
			update_option( self::STATUS_OPTION, '', false );
		}
		$result['remaining'] = self::counts()['pending'];
		if ( $result['remaining'] > 0 ) {
			wp_schedule_single_event( time() + 120, self::CRON );
		}
		return $result;
	}

	/** @return string '' on success, otherwise what went wrong */
	private static function importCommons( int $post_id ): string
	{
		$spec = json_decode( (string) get_post_meta( $post_id, self::SPEC_META, true ), true );
		if ( ! is_array( $spec ) ) {
			return 'no image request stored';
		}
		$page_id = absint( $spec['commons_page_id'] ?? 0 );
		if ( $page_id === 0 ) {
			$page_id = self::search( (string) ( $spec['commons'] ?? '' ), (array) ( $spec['licenses'] ?? array() ) );
			if ( is_string( $page_id ) ) {
				return $page_id;
			}
		}

		// One Commons file is imported once and reused by every post that asks for it.
		$map = get_option( self::COMMONS_MAP, array() );
		$map = is_array( $map ) ? $map : array();
		$id  = (int) ( $map[ $page_id ] ?? 0 );
		if ( $id === 0 || ! get_post( $id ) instanceof \WP_Post ) {
			$id = \MENJ\CommonsImageDL\import_image( $page_id, $post_id );
			if ( is_wp_error( $id ) ) {
				$transient = in_array( $id->get_error_code(), array( 'commons_timeout', 'commons_download', 'commons_core' ), true );
				return ( $transient ? self::RETRY : '' ) . $id->get_error_message();
			}
			$id = (int) $id;
			// The bridge keeps only the full-size original; cards need the smaller sizes.
			require_once ABSPATH . 'wp-admin/includes/image.php';
			$file = get_attached_file( $id );
			if ( is_string( $file ) && $file !== '' ) {
				wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
			}
			$map[ $page_id ] = $id;
			update_option( self::COMMONS_MAP, $map, false );
		}
		self::attach( $post_id, $id, (string) ( $spec['alt'] ?? '' ) );
		return '';
	}

	/**
	 * First search result that is wide enough and, if licenses were named, carries one of them.
	 *
	 * @param list<string> $licenses
	 * @return int|string page ID, or what went wrong
	 */
	private static function search( string $query, array $licenses ): int|string
	{
		if ( $query === '' ) {
			return 'empty Commons search';
		}
		$report = \MENJ\CommonsImageDL\search( $query, 10, 'en' );
		if ( is_wp_error( $report ) ) {
			return self::RETRY . $report->get_error_message();
		}
		$images = (array) ( $report['images'] ?? array() );
		if ( $images === array() && ! empty( $report['error'] ) ) {
			// Commons could not be reached or refused the request: try again later.
			return self::RETRY . (string) $report['error'];
		}
		$allowed = array_map( 'strtolower', $licenses );
		foreach ( $images as $image ) {
			if ( ! is_array( $image ) || (int) ( $image['width'] ?? 0 ) < 1200 ) {
				continue;
			}
			if ( $allowed !== array() && ! in_array( strtolower( (string) ( $image['license'] ?? '' ) ), $allowed, true ) ) {
				continue;
			}
			$page_id = absint( $image['page_id'] ?? 0 );
			if ( $page_id > 0 ) {
				return $page_id;
			}
		}
		return sprintf( 'no suitable Commons image for "%s"', $query );
	}

	private static function attach( int $post_id, int $attachment_id, string $alt ): void
	{
		set_post_thumbnail( $post_id, $attachment_id );
		// One Commons photo can serve several posts: the first alt text stays, so a later
		// post cannot change how the image is described everywhere else.
		if ( $alt !== '' && (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) === '' ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', wp_slash( $alt ) );
		}
	}

	/** Copies a local image into the uploads folder and the Media Library, with all sizes. */
	private static function importLocal( string $path, string $title, int $post_id ): int
	{
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$temp = wp_tempnam( basename( $path ) );
		if ( $temp === '' || ! copy( $path, $temp ) ) {
			return 0;
		}
		$id = media_handle_sideload( array( 'name' => 'atw-' . basename( $path ), 'tmp_name' => $temp ), $post_id, $title );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $temp );
			return 0;
		}
		return (int) $id;
	}
}
