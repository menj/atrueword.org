<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Editorial anonymity safeguards from the blueprint. These reduce what the
 * site itself leaks; they cannot make anyone anonymous on their own, and the
 * site must not promise that they do.
 */
final class Privacy
{
	public static function register(): void
	{
		if ( Settings::enabled( 'mask_authors' ) ) {
			add_filter( 'the_author', array( self::class, 'publicAuthor' ), 99 );
			add_filter( 'get_the_author_display_name', array( self::class, 'publicAuthor' ), 99 );
			add_filter( 'get_the_author_nickname', array( self::class, 'publicAuthor' ), 99 );
			add_filter( 'get_the_author_first_name', '__return_empty_string', 99 );
			add_filter( 'get_the_author_last_name', '__return_empty_string', 99 );
			add_filter( 'get_the_author_description', '__return_empty_string', 99 );
			add_filter( 'get_the_author_user_url', '__return_empty_string', 99 );
			add_filter( 'get_the_author_user_email', array( self::class, 'maskAuthorEmail' ), 99 );
			add_filter( 'author_link', array( self::class, 'authorLink' ), 99 );
			add_filter( 'oembed_response_data', array( self::class, 'oembedAuthor' ), 99 );
		}
		if ( Settings::enabled( 'block_user_enum' ) ) {
			add_action( 'template_redirect', array( self::class, 'closeAuthorArchives' ), 1 );
			add_filter( 'rest_endpoints', array( self::class, 'restrictUserEndpoints' ) );
			add_filter( 'wp_sitemaps_add_provider', array( self::class, 'dropUserSitemap' ), 10, 2 );
		}
		if ( Settings::enabled( 'strip_image_meta' ) ) {
			add_filter( 'wp_handle_upload', array( ImageScrubber::class, 'onUpload' ) );
			add_filter( 'wp_read_image_metadata', array( ImageScrubber::class, 'blankMetadata' ), 99 );
			add_filter( 'image_strip_meta', '__return_true' );
		}
		if ( Settings::enabled( 'local_avatars' ) ) {
			add_filter( 'pre_get_avatar_data', array( self::class, 'localAvatar' ), 99 );
		}
		if ( Settings::enabled( 'block_google_fonts' ) ) {
			add_action( 'wp_enqueue_scripts', array( self::class, 'dequeueGoogleFonts' ), PHP_INT_MAX );
			add_action( 'wp_print_styles', array( self::class, 'dequeueGoogleFonts' ), PHP_INT_MAX );
			add_filter( 'wp_resource_hints', array( self::class, 'dropFontHints' ), 99 );
		}
		if ( Settings::enabled( 'no_commenter_ip' ) ) {
			add_filter( 'pre_comment_user_ip', '__return_empty_string' );
			add_filter( 'pre_comment_user_agent', '__return_empty_string' );
		}
		if ( Settings::enabled( 'no_pingbacks' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'xmlrpc_methods', '__return_empty_array' );
			add_filter( 'wp_headers', array( self::class, 'dropPingbackHeader' ) );
			add_action( 'pre_ping', array( self::class, 'cancelPings' ) );
			remove_action( 'wp_head', 'rsd_link' );
			// Some themes (Newspaper among them) print the pingback link directly.
			add_filter( 'bloginfo_url', array( self::class, 'blankPingbackUrl' ), 10, 2 );
		}
		if ( Settings::enabled( 'hide_generator' ) ) {
			remove_action( 'wp_head', 'wp_generator' );
			add_filter( 'the_generator', '__return_empty_string' );
		}
		add_action( 'admin_notices', array( self::class, 'timezoneNotice' ) );
	}

	public static function publicAuthor(): string
	{
		return Settings::text( 'public_author' );
	}

	/** Themes pass this to get_avatar(); a non-address keeps it from reaching Gravatar. */
	public static function maskAuthorEmail(): string
	{
		return 'editorial-desk@invalid.invalid';
	}

	public static function authorLink(): string
	{
		$about = get_page_by_path( 'about-us' );
		return $about instanceof \WP_Post && $about->post_status === 'publish' ? (string) get_permalink( $about ) : home_url( '/' );
	}

	/**
	 * @param array<string, mixed> $data
	 * @return array<string, mixed>
	 */
	public static function oembedAuthor( array $data ): array
	{
		$data['author_name'] = self::publicAuthor();
		$data['author_url']  = home_url( '/' );
		return $data;
	}

	public static function closeAuthorArchives(): void
	{
		if ( is_user_logged_in() && current_user_can( 'list_users' ) ) {
			return;
		}
		// ?author=1 normally redirects to /author/username/, revealing the login name.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check.
		if ( is_author() || isset( $_GET['author'] ) ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
		}
	}

	/**
	 * @param array<string, mixed> $endpoints
	 * @return array<string, mixed>
	 */
	public static function restrictUserEndpoints( array $endpoints ): array
	{
		if ( current_user_can( 'list_users' ) ) {
			return $endpoints;
		}
		foreach ( array_keys( $endpoints ) as $route ) {
			if ( str_starts_with( $route, '/wp/v2/users' ) ) {
				unset( $endpoints[ $route ] );
			}
		}
		return $endpoints;
	}

	public static function dropUserSitemap( mixed $provider, string $name ): mixed
	{
		return $name === 'users' ? false : $provider;
	}

	/**
	 * @param array<string, mixed> $args
	 * @return array<string, mixed>
	 */
	public static function localAvatar( array $args ): array
	{
		$args['url']          = plugins_url( 'assets/avatar.svg', PLUGIN_FILE );
		$args['found_avatar'] = true;
		return $args;
	}

	public static function dequeueGoogleFonts(): void
	{
		$styles = wp_styles();
		foreach ( $styles->registered as $handle => $dependency ) {
			$src = is_string( $dependency->src ) ? $dependency->src : '';
			if ( str_contains( $src, 'fonts.googleapis.com' ) || str_contains( $src, 'fonts.gstatic.com' ) ) {
				wp_dequeue_style( $handle );
				wp_deregister_style( $handle );
			}
		}
	}

	/**
	 * @param array<int, mixed> $urls
	 * @return array<int, mixed>
	 */
	public static function dropFontHints( array $urls ): array
	{
		return array_values(
			array_filter(
				$urls,
				static function ( mixed $hint ): bool {
					$href = is_array( $hint ) ? (string) ( $hint['href'] ?? '' ) : (string) $hint;
					return ! str_contains( $href, 'fonts.googleapis.com' ) && ! str_contains( $href, 'fonts.gstatic.com' );
				}
			)
		);
	}

	/**
	 * @param array<string, string> $headers
	 * @return array<string, string>
	 */
	public static function dropPingbackHeader( array $headers ): array
	{
		unset( $headers['X-Pingback'] );
		return $headers;
	}

	/** @param array<int, string> $links Passed by reference by core. */
	public static function cancelPings( array &$links ): void
	{
		$links = array();
	}

	public static function blankPingbackUrl( string $url, string $show ): string
	{
		return $show === 'pingback_url' ? '' : $url;
	}

	public static function timezoneNotice(): void
	{
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$zone = (string) get_option( 'timezone_string' );
		$utc  = ( $zone === 'UTC' || $zone === '' ) && (float) get_option( 'gmt_offset' ) === 0.0;
		if ( $utc ) {
			return;
		}
		$url = admin_url( 'options-general.php' );
		printf(
			'<div class="notice notice-warning"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'ATW Core: the site time zone is not UTC. Post times shown in the theme and feeds can reveal a local time zone.', 'atw-core' ),
			esc_url( $url ),
			esc_html__( 'Set Timezone to UTC', 'atw-core' )
		);
	}
}
