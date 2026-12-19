<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Built-in reading features, bundled from the editor's own projects:
 * Read More Gate (folds long posts behind a "Read the full article" button;
 * the full text stays in the HTML) and WP TOC (automatic table of contents
 * with schema.org data). Both run inside ATW Core, so no extra plugins are
 * needed; if a standalone copy is also active, the first one loaded wins.
 */
final class Modules
{
	public static function load(): void
	{
		add_filter( 'wp_toc_auto_insert', array( self::class, 'tocSettings' ) );
		// Before the plugin appends Notes (19) and Cite this (30), so the contents
		// list covers the article itself and not those boxes.
		add_filter( 'wp_toc_content_filter_priority', static fn (): int => 15 );
		add_filter( 'menj_rmf_applies', array( self::class, 'gateApplies' ), 10, 2 );
		add_filter( 'default_option_menj_rmf_settings', array( self::class, 'gateDefaults' ) );

		// Filters first: WP TOC reads its priority filter while it loads.
		require_once PLUGIN_DIR . '/modules/wp-toc/wp-toc.php';
		require_once PLUGIN_DIR . '/modules/read-more-gate/read-more-gate.php';

		// Commons image bridge. It only registers an attachment taxonomy when
		// loaded; downloads happen in SeedImages' background job. Python is
		// found automatically when wp-config.php does not name one.
		if ( ! defined( 'COMMONS_IMAGE_DL_PYTHON' ) ) {
			foreach ( array( '/usr/bin/python3', '/usr/local/bin/python3' ) as $python ) {
				if ( @is_executable( $python ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- open_basedir may forbid the check.
					define( 'COMMONS_IMAGE_DL_PYTHON', $python );
					break;
				}
			}
		}
		if ( ! defined( 'COMMONS_IMAGE_DL_SCRIPT' ) ) {
			define( 'COMMONS_IMAGE_DL_SCRIPT', PLUGIN_DIR . '/modules/commons-image-dl/commons_image_dl.py' );
		}
		require_once PLUGIN_DIR . '/modules/commons-image-dl/wordpress/commons-image-dl.php';
	}

	/**
	 * Until an editor saves Appearance > Read More, fold a little lower than
	 * the module's 600px, so the opening text and the contents list both show
	 * above the button. Saved settings replace this.
	 *
	 * @return array<string, int>
	 */
	public static function gateDefaults(): array
	{
		return array( 'height' => 1200 );
	}

	/**
	 * Long posts, pages and research papers get a contents list. Claims are
	 * left out: the claim report has its own numbered chapter list.
	 *
	 * @param array<string, mixed> $settings
	 * @return array<string, mixed>
	 */
	public static function tocSettings( array $settings ): array
	{
		$settings['post_types'] = array( 'post', 'page', ContentTypes::PAPER );
		$settings['atts']       = array_merge(
			(array) ( $settings['atts'] ?? array() ),
			array(
				'title'       => __( 'Contents', 'atw-core' ),
				'tags'        => 'h2,h3',
				'collapsible' => 'true',
			)
		);
		return $settings;
	}

	/**
	 * Never fold a claim record, a policy document or satire: records and
	 * policies are read whole, and satire is short. Other posts follow the
	 * module's own settings (Appearance > Read More).
	 */
	public static function gateApplies( bool $applies, mixed $post ): bool
	{
		if ( ! $applies || ! $post instanceof \WP_Post ) {
			return $applies;
		}
		if ( $post->post_type === ContentTypes::CLAIM || PolicyDocument::get( $post->ID, 'reference' ) !== '' || Satire::isSatire( $post->ID ) ) {
			return false;
		}
		return true;
	}
}
