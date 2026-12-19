<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Creates starter content. Every method is safe to run more than once:
 * anything that already exists (matched by slug) is skipped, never changed.
 */
final class Seeder
{
	/** @return int number of terms created */
	public static function terms(): int
	{
		/** @var array{category: array<string, list<string>>, atw_series: array<string, string>, atw_topic: list<string>} $config */
		$config  = require PLUGIN_DIR . '/content/taxonomy.php';
		$created = 0;

		foreach ( $config['category'] as $parent_name => $children ) {
			$parent_id = self::ensureTerm( $parent_name, 'category', 0, '', $created );
			foreach ( $children as $child_name ) {
				self::ensureTerm( $child_name, 'category', $parent_id, '', $created );
			}
		}
		foreach ( $config['atw_series'] as $name => $description ) {
			self::ensureTerm( $name, ContentTypes::TAX_SERIES, 0, $description, $created );
		}
		foreach ( $config['atw_topic'] as $name ) {
			self::ensureTerm( $name, ContentTypes::TAX_TOPIC, 0, '', $created );
		}
		return $created;
	}

	private static function ensureTerm( string $name, string $taxonomy, int $parent_id, string $description, int &$created ): int
	{
		$slug     = sanitize_title( $name );
		$existing = get_term_by( 'slug', $slug, $taxonomy );
		if ( $existing instanceof \WP_Term ) {
			return $existing->term_id;
		}
		$result = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug, 'parent' => $parent_id, 'description' => $description ) );
		if ( is_wp_error( $result ) ) {
			return 0;
		}
		++$created;
		return (int) $result['term_id'];
	}

	/** @return array{created: list<string>, skipped: list<string>} */
	public static function pages(): array
	{
		/** @var list<array{0: string, 1: string, 2: string, 3: string, 4: bool, 5: string}> $pages */
		$pages  = require PLUGIN_DIR . '/content/pages.php';
		$report = array( 'created' => array(), 'skipped' => array() );
		$ids    = array();

		foreach ( $pages as [ $slug, $title, $parent_slug, $file, $is_satire, $doc_ref ] ) {
			$parent_id = $parent_slug !== '' ? ( $ids[ $parent_slug ] ?? 0 ) : 0;
			$existing  = get_posts(
				array(
					'post_type'      => 'page',
					'name'           => $slug,
					'post_parent'    => $parent_id,
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
				)
			);
			if ( $existing !== array() ) {
				$ids[ $slug ]        = (int) $existing[0];
				$report['skipped'][] = $title;
				continue;
			}
			$body = (string) file_get_contents( PLUGIN_DIR . '/content/pages/' . $file );
			$new_id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => $title,
					'post_name'    => $slug,
					'post_parent'  => $parent_id,
					'post_content' => $body,
					'post_author'  => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $new_id ) ) {
				continue;
			}
			if ( $is_satire ) {
				update_post_meta( $new_id, Satire::META_KEY, true );
			}
			if ( $doc_ref !== '' ) {
				update_post_meta( $new_id, PolicyDocument::META_PREFIX . 'reference', $doc_ref );
				update_post_meta( $new_id, PolicyDocument::META_PREFIX . 'version', '1.0' );
			}
			$ids[ $slug ]        = $new_id;
			$report['created'][] = $title;
		}
		return $report;
	}

	/** @return array{created: list<string>, skipped: list<string>} */
	public static function organisations(): array
	{
		/** @var list<array{0: string, 1: string, 2: string, 3: string}> $orgs */
		$orgs   = require PLUGIN_DIR . '/content/organisations.php';
		$report = array( 'created' => array(), 'skipped' => array() );

		foreach ( $orgs as [ $name, $abbreviation, $website, $focus ] ) {
			$existing = get_page_by_path( sanitize_title( $name ), OBJECT, ContentTypes::ORGANISATION );
			if ( $existing instanceof \WP_Post ) {
				$report['skipped'][] = $name;
				continue;
			}
			$new_id = wp_insert_post(
				array(
					'post_type'    => ContentTypes::ORGANISATION,
					'post_status'  => 'draft',
					'post_title'   => $name,
					'post_name'    => sanitize_title( $name ),
					'post_content' => '',
				),
				true
			);
			if ( is_wp_error( $new_id ) ) {
				continue;
			}
			$meta = array( 'abbreviation' => $abbreviation, 'website' => $website, 'focus' => $focus );
			foreach ( array_filter( $meta ) as $key => $value ) {
				update_post_meta( $new_id, ClaimFields::META_PREFIX . $key, $value );
			}
			$report['created'][] = $name;
		}
		return $report;
	}
}
