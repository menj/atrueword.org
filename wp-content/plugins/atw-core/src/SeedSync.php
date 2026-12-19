<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Fills and updates the site from JSON seed files.
 *
 * Seed files live in the plugin (content/seed/*.json) and, for site-specific
 * content, in wp-content/atw-seed/*.json. Each item has a stable "key". The
 * first sync creates the item; later syncs update it when its seed entry
 * changes. An item that an editor has changed in WordPress since the last
 * sync is left alone (reported as "kept") unless the sync is forced, so the
 * files never overwrite editorial work by surprise.
 *
 * New items are drafts unless the file says otherwise. A sync never changes
 * the status of an existing item unless its entry names a status.
 *
 * The format is documented in content/seed/README.md.
 */
final class SeedSync
{
	public const KEY_META    = '_atw_seed_key';
	public const HASH_META   = '_atw_seed_hash';
	public const SYNCED_META = '_atw_seed_synced';
	private const STATE      = 'atw_seed_state';
	private const CRON       = 'atw_seed_sync';
	private const FRONT_META = '_atw_seed_front_page';
	private const TYPES      = array( 'post', 'page', ContentTypes::CLAIM, ContentTypes::ORGANISATION, ContentTypes::COMMENTATOR, ContentTypes::SOURCE, ContentTypes::PAPER );
	private const STATUSES   = array( 'draft', 'pending', 'publish', 'private' );

	public static function register(): void
	{
		add_action( 'admin_init', array( self::class, 'syncIfChanged' ) );
		add_action( self::CRON, array( self::class, 'syncIfChanged' ) );
		add_action( 'init', array( self::class, 'schedule' ) );
		add_action( 'publish_page', array( self::class, 'frontPageOnPublish' ) );
	}

	/** A seeded front page that an editor publishes later becomes the front page then. */
	public static function frontPageOnPublish( int $post_id ): void
	{
		if ( get_post_meta( $post_id, self::FRONT_META, true ) === '1' && (int) get_option( 'page_on_front' ) !== $post_id ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $post_id );
		}
	}

	public static function schedule(): void
	{
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 600, 'twicedaily', self::CRON );
		}
	}

	/**
	 * Runs a sync when a seed file or the plugin version changed since the
	 * last one. Cheap when nothing changed: it only hashes the files.
	 */
	public static function syncIfChanged(): void
	{
		if ( wp_doing_ajax() || ( is_admin() && ! current_user_can( 'manage_options' ) && ! wp_doing_cron() ) ) {
			return;
		}
		$state = self::state();
		$failed = ! empty( $state['report']['errors'] );
		// A run with errors is retried at most hourly, so a bad file cannot slow every admin page.
		if ( ( $state['fingerprint'] ?? '' ) === self::fingerprint() && ( ! $failed || time() - (int) ( $state['time'] ?? 0 ) < HOUR_IN_SECONDS ) ) {
			return;
		}
		self::run();
	}

	/** @return list<string> directories searched for *.json seed files */
	public static function directories(): array
	{
		$dirs = array( PLUGIN_DIR . '/content/seed', WP_CONTENT_DIR . '/atw-seed' );
		/** @var list<string> $dirs */
		$dirs = (array) apply_filters( 'atw_seed_directories', $dirs );
		return array_values( array_filter( $dirs, 'is_dir' ) );
	}

	/** @return list<string> */
	public static function files(): array
	{
		$files = array();
		foreach ( self::directories() as $dir ) {
			$found = glob( rtrim( $dir, '/' ) . '/*.json' );
			if ( is_array( $found ) ) {
				sort( $found );
				array_push( $files, ...$found );
			}
		}
		return $files;
	}

	public static function fingerprint(): string
	{
		$parts = array( VERSION );
		foreach ( self::files() as $file ) {
			$parts[] = $file . ':' . (string) sha1_file( $file );
			// Item bodies can come from HTML files next to the seed files.
			foreach ( glob( dirname( $file ) . '/pages/*.html' ) ?: array() as $html ) {
				$parts[] = $html . ':' . (string) sha1_file( $html );
			}
		}
		return sha1( implode( '|', array_unique( $parts ) ) );
	}

	/** @return array{fingerprint?: string, time?: int, report?: array<string, mixed>} */
	public static function state(): array
	{
		$state = get_option( self::STATE, array() );
		return is_array( $state ) ? $state : array();
	}

	/**
	 * @return array{created: list<string>, updated: list<string>, unchanged: int, kept: list<string>, errors: list<string>, notes: list<string>, terms: int, images_queued: int}
	 */
	public static function run( bool $dry_run = false, bool $force = false ): array
	{
		$report = array( 'created' => array(), 'updated' => array(), 'unchanged' => 0, 'kept' => array(), 'errors' => array(), 'notes' => array(), 'terms' => 0, 'images_queued' => 0 );

		/** @var list<array{item: array<string, mixed>, dir: string}> $items */
		$items = array();
		foreach ( self::files() as $file ) {
			try {
				$data = json_decode( (string) file_get_contents( $file ), true, 64, JSON_THROW_ON_ERROR );
			} catch ( \JsonException $e ) {
				$report['errors'][] = basename( $file ) . ': ' . $e->getMessage();
				continue;
			}
			if ( ! is_array( $data ) ) {
				continue;
			}
			if ( isset( $data['terms'] ) && is_array( $data['terms'] ) && ! $dry_run ) {
				$report['terms'] += self::terms( $data['terms'] );
			}
			foreach ( (array) ( $data['items'] ?? array() ) as $item ) {
				if ( is_array( $item ) ) {
					$items[] = array( 'item' => $item, 'dir' => dirname( $file ) );
				}
			}
		}

		if ( ! $dry_run ) {
			SeedImages::ensureFallbacks();
		}

		// Items can name a parent that comes later in the files, so keep
		// passing over the list until nothing more can be placed.
		$ids     = self::knownIds();
		$pending = $items;
		do {
			$deferred = array();
			foreach ( $pending as $entry ) {
				$parent = (string) ( $entry['item']['parent'] ?? '' );
				if ( $parent !== '' && ! isset( $ids[ $parent ] ) && self::inList( $parent, $pending ) ) {
					$deferred[] = $entry;
					continue;
				}
				self::apply( $entry['item'], $entry['dir'], $ids, $report, $dry_run, $force );
			}
			$progress = count( $deferred ) < count( $pending );
			$pending  = $deferred;
		} while ( $pending !== array() && $progress );
		foreach ( $pending as $entry ) {
			$report['errors'][] = sprintf( '%s: parent %s not found', (string) ( $entry['item']['key'] ?? '?' ), (string) $entry['item']['parent'] );
		}

		if ( ! $dry_run ) {
			update_option( self::STATE, array( 'fingerprint' => self::fingerprint(), 'time' => time(), 'report' => $report ), false );
			if ( $report['images_queued'] > 0 ) {
				SeedImages::scheduleSoon();
			}
		}
		return $report;
	}

	/** @param list<array{item: array<string, mixed>, dir: string}> $list */
	private static function inList( string $key, array $list ): bool
	{
		foreach ( $list as $entry ) {
			if ( ( $entry['item']['key'] ?? '' ) === $key ) {
				return true;
			}
		}
		return false;
	}

	/** @return array<string, int> seed key => post ID for everything synced before */
	private static function knownIds(): array
	{
		global $wpdb;
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = %s", self::KEY_META ) );
		$ids  = array();
		foreach ( (array) $rows as $row ) {
			$ids[ (string) $row->meta_value ] = (int) $row->post_id;
		}
		return $ids;
	}

	/**
	 * @param array<string, mixed> $item
	 * @param array<string, int>   $ids
	 * @param array<string, mixed> $report
	 */
	private static function apply( array $item, string $dir, array &$ids, array &$report, bool $dry_run, bool $force ): void
	{
		$key   = is_string( $item['key'] ?? null ) ? trim( $item['key'] ) : '';
		$type  = is_string( $item['type'] ?? null ) ? $item['type'] : 'post';
		$title = is_string( $item['title'] ?? null ) ? $item['title'] : '';
		if ( $key === '' || $title === '' || ! in_array( $type, self::TYPES, true ) ) {
			$report['errors'][] = sprintf( '%s: needs a key, a title and a known type', $key !== '' ? $key : '(no key)' );
			return;
		}

		$content = self::content( $item, $dir );
		if ( $content === null ) {
			$report['errors'][] = $key . ': content_file not found inside the seed folder';
			return;
		}
		$hash = sha1( (string) wp_json_encode( $item ) . $content );

		$post_id = $ids[ $key ] ?? 0;
		if ( $post_id > 0 && ! get_post( $post_id ) instanceof \WP_Post ) {
			$post_id = 0;
		}
		$slug   = is_string( $item['slug'] ?? null ) ? sanitize_title( $item['slug'] ) : sanitize_title( $title );
		$parent = 0;
		if ( isset( $item['parent'] ) ) {
			$parent = (int) ( $ids[ (string) $item['parent'] ] ?? 0 );
			if ( $parent === 0 ) {
				// Never fall back to the top level: that could adopt an unrelated page.
				$report['errors'][] = sprintf( '%s: parent %s not found', $key, (string) $item['parent'] );
				return;
			}
		}
		if ( $post_id === 0 ) {
			$post_id = self::adopt( $type, $slug, $parent );
		}

		if ( $post_id > 0 && get_post_meta( $post_id, self::HASH_META, true ) === $hash ) {
			$ids[ $key ] = $post_id;
			++$report['unchanged'];
			return;
		}
		if ( $post_id > 0 && ! $force && self::editedSinceSync( $post_id ) ) {
			$ids[ $key ]      = $post_id;
			$report['kept'][] = $title;
			return;
		}
		if ( $dry_run ) {
			$report[ $post_id > 0 ? 'updated' : 'created' ][] = $title;
			$ids[ $key ] = $post_id > 0 ? $post_id : -1;
			return;
		}

		$postarr = array(
			'post_type'    => $type,
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
			'post_excerpt' => is_string( $item['excerpt'] ?? null ) ? $item['excerpt'] : '',
			'post_parent'  => $parent,
			'menu_order'   => (int) ( $item['order'] ?? 0 ),
		);
		$status = is_string( $item['status'] ?? null ) && in_array( $item['status'], self::STATUSES, true ) ? $item['status'] : '';
		if ( $status !== '' ) {
			$postarr['post_status'] = $status;
		}
		if ( is_string( $item['date'] ?? null ) && strtotime( $item['date'] ) !== false ) {
			$postarr['post_date_gmt'] = gmdate( 'Y-m-d H:i:s', (int) strtotime( $item['date'] . ' 12:00:00 UTC' ) );
			$postarr['post_date']     = get_date_from_gmt( $postarr['post_date_gmt'] );
		}

		$is_new = $post_id === 0;
		if ( $is_new ) {
			$postarr['post_status'] = $status !== '' ? $status : 'draft';
			$postarr['post_author'] = self::authorId();
			$result                 = wp_insert_post( wp_slash( $postarr ), true );
		} else {
			$postarr['ID'] = $post_id;
			$result        = wp_update_post( wp_slash( $postarr ), true );
		}
		if ( is_wp_error( $result ) ) {
			$report['errors'][] = $key . ': ' . $result->get_error_message();
			return;
		}
		$post_id     = (int) $result;
		$ids[ $key ] = $post_id;

		self::details( $post_id, $item, $ids );
		if ( isset( $item['image'] ) && is_array( $item['image'] ) && SeedImages::queue( $post_id, $item['image'], $dir ) ) {
			++$report['images_queued'];
		}

		update_post_meta( $post_id, self::KEY_META, $key );
		update_post_meta( $post_id, self::HASH_META, $hash );
		clean_post_cache( $post_id );
		update_post_meta( $post_id, self::SYNCED_META, (string) get_post_field( 'post_modified_gmt', $post_id ) );

		if ( ! empty( $item['front_page'] ) && $type === 'page' ) {
			update_post_meta( $post_id, self::FRONT_META, '1' );
			self::frontPage( $post_id, $report );
		}
		$report[ $is_new ? 'created' : 'updated' ][] = $title;
	}

	/** @param array<string, mixed> $item */
	private static function content( array $item, string $dir ): ?string
	{
		if ( is_string( $item['content'] ?? null ) ) {
			return $item['content'];
		}
		if ( ! is_string( $item['content_file'] ?? null ) ) {
			return '';
		}
		$base = realpath( $dir );
		$path = realpath( $dir . '/' . $item['content_file'] );
		// Only files inside the seed folder, never a path that climbs out of it.
		if ( $base === false || $path === false || ! str_starts_with( $path, $base . DIRECTORY_SEPARATOR ) || ! is_file( $path ) ) {
			return null;
		}
		return (string) file_get_contents( $path );
	}

	/** An item created before seed files existed (same type, slug and parent) is taken over rather than duplicated. */
	private static function adopt( string $type, string $slug, int $parent ): int
	{
		$args = array(
			'post_type'      => $type,
			'name'           => $slug,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
		);
		if ( is_post_type_hierarchical( $type ) ) {
			$args['post_parent'] = $parent;
		}
		$found = get_posts( $args );
		if ( $found === array() ) {
			return 0;
		}
		$post_id = (int) $found[0];
		$managed = (string) get_post_meta( $post_id, self::KEY_META, true );
		return $managed === '' ? $post_id : 0;
	}

	private static function editedSinceSync( int $post_id ): bool
	{
		$synced = (string) get_post_meta( $post_id, self::SYNCED_META, true );
		if ( $synced === '' ) {
			// Adopted items were made by hand or by the old starter-content
			// buttons: treat them as edited only if they were changed after creation.
			$post = get_post( $post_id );
			return $post instanceof \WP_Post && $post->post_modified_gmt !== $post->post_date_gmt && $post->post_status !== 'auto-draft' && $post->post_date_gmt !== '0000-00-00 00:00:00';
		}
		return (string) get_post_field( 'post_modified_gmt', $post_id ) !== $synced;
	}

	/**
	 * Meta fields, links to other seeded items, terms and flags.
	 *
	 * @param array<string, mixed> $item
	 * @param array<string, int>   $ids
	 */
	private static function details( int $post_id, array $item, array $ids ): void
	{
		foreach ( (array) ( $item['meta'] ?? array() ) as $field => $value ) {
			if ( ! is_string( $field ) || preg_match( '/^[a-z0-9_]+$/', $field ) !== 1 ) {
				continue;
			}
			$stored = is_array( $value ) ? (string) wp_json_encode( $value ) : ( is_scalar( $value ) ? (string) $value : '' );
			update_post_meta( $post_id, ClaimFields::META_PREFIX . $field, wp_slash( $stored ) );
		}
		// "links": {"organisation_id": "organization:cspii"} stores the ID of another seeded item.
		foreach ( (array) ( $item['links'] ?? array() ) as $field => $target ) {
			if ( is_string( $field ) && preg_match( '/^[a-z0-9_]+$/', $field ) === 1 && isset( $ids[ (string) $target ] ) && $ids[ (string) $target ] > 0 ) {
				update_post_meta( $post_id, ClaimFields::META_PREFIX . $field, (string) $ids[ (string) $target ] );
			}
		}

		$taxonomies = array(
			'categories' => 'category',
			'tags'       => 'post_tag',
			'series'     => ContentTypes::TAX_SERIES,
			'topics'     => ContentTypes::TAX_TOPIC,
		);
		foreach ( $taxonomies as $field => $taxonomy ) {
			if ( ! isset( $item[ $field ] ) || ! is_object_in_taxonomy( (string) get_post_type( $post_id ), $taxonomy ) ) {
				continue;
			}
			$term_ids = array();
			foreach ( (array) $item[ $field ] as $name ) {
				$term_id = self::termId( (string) $name, $taxonomy );
				if ( $term_id > 0 ) {
					$term_ids[] = $term_id;
				}
			}
			wp_set_object_terms( $post_id, $term_ids, $taxonomy );
		}

		if ( isset( $item['satire'] ) ) {
			update_post_meta( $post_id, Satire::META_KEY, (bool) $item['satire'] );
		}
		if ( isset( $item['policy'] ) && is_array( $item['policy'] ) ) {
			foreach ( $item['policy'] as $field => $value ) {
				if ( is_string( $field ) && preg_match( '/^[a-z_]+$/', $field ) === 1 && is_scalar( $value ) ) {
					update_post_meta( $post_id, PolicyDocument::META_PREFIX . $field, (string) $value );
				}
			}
		}
		// A page template from the active theme; WordPress falls back to the default if the theme lacks it.
		if ( is_string( $item['template'] ?? null ) && preg_match( '/^[A-Za-z0-9_\/-]+\.php$/', $item['template'] ) === 1 ) {
			update_post_meta( $post_id, '_wp_page_template', $item['template'] );
		}
		if ( isset( $item['sticky'] ) && get_post_type( $post_id ) === 'post' ) {
			(bool) $item['sticky'] ? stick_post( $post_id ) : unstick_post( $post_id );
		}
	}

	/** Finds a term by name or slug, creating it at the top level if it does not exist yet. */
	private static function termId( string $name, string $taxonomy ): int
	{
		$name = trim( $name );
		if ( $name === '' ) {
			return 0;
		}
		foreach ( array( 'slug' => sanitize_title( $name ), 'name' => $name ) as $field => $value ) {
			$term = get_term_by( $field, $value, $taxonomy );
			if ( $term instanceof \WP_Term ) {
				return $term->term_id;
			}
		}
		$created = wp_insert_term( $name, $taxonomy );
		return is_wp_error( $created ) ? 0 : (int) $created['term_id'];
	}

	/**
	 * "terms": {"category": [{"name": "...", "children": [...]}], "atw_series": [{"name", "description"}], "atw_topic": ["..."]}
	 * Existing terms are left as they are; only missing ones are added.
	 *
	 * @param array<string, mixed> $terms
	 */
	private static function terms( array $terms ): int
	{
		$created = 0;
		foreach ( $terms as $taxonomy => $list ) {
			if ( ! is_string( $taxonomy ) || ! taxonomy_exists( $taxonomy ) || ! is_array( $list ) ) {
				continue;
			}
			foreach ( $list as $entry ) {
				$entry     = is_array( $entry ) ? $entry : array( 'name' => (string) $entry );
				$parent_id = self::ensureTerm( (string) ( $entry['name'] ?? '' ), $taxonomy, 0, (string) ( $entry['description'] ?? '' ), $created );
				foreach ( (array) ( $entry['children'] ?? array() ) as $child ) {
					self::ensureTerm( (string) $child, $taxonomy, $parent_id, '', $created );
				}
			}
		}
		return $created;
	}

	private static function ensureTerm( string $name, string $taxonomy, int $parent_id, string $description, int &$created ): int
	{
		if ( $name === '' ) {
			return 0;
		}
		$existing = get_term_by( 'slug', sanitize_title( $name ), $taxonomy );
		if ( $existing instanceof \WP_Term ) {
			return $existing->term_id;
		}
		$result = wp_insert_term( $name, $taxonomy, array( 'slug' => sanitize_title( $name ), 'parent' => $parent_id, 'description' => $description ) );
		if ( is_wp_error( $result ) ) {
			return 0;
		}
		++$created;
		return (int) $result['term_id'];
	}

	/**
	 * Makes a seeded page the front page, but only once it is published:
	 * a draft front page would show visitors an error.
	 *
	 * @param array<string, mixed> $report
	 */
	private static function frontPage( int $post_id, array &$report ): void
	{
		if ( get_post_status( $post_id ) !== 'publish' ) {
			$report['notes'][] = sprintf( '%s becomes the front page once it is published', get_the_title( $post_id ) );
			return;
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $post_id );
	}

	/** Seeded items need an author; the public never sees it (ATW Core masks author names). */
	private static function authorId(): int
	{
		$current = get_current_user_id();
		if ( $current > 0 ) {
			return $current;
		}
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID', 'orderby' => 'ID' ) );
		return (int) ( $admins[0] ?? 0 );
	}
}
