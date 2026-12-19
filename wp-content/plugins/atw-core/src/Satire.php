<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Keeps institutional satire separate from research with one small label at
 * the top of the item (on the page and in feeds) and SatiricalArticle markup.
 * The user asked for no repeated "Satire" markers, so there is exactly one.
 * A post is satire if it sits in the satire category (or a child of it), or
 * if an editor ticks "Mark as satire" on a post or page.
 */
final class Satire
{
	public const META_KEY = 'atw_is_satire';

	public static function register(): void
	{
		add_action( 'init', array( self::class, 'registerMeta' ) );
		add_action( 'add_meta_boxes', array( self::class, 'addBox' ) );
		add_action( 'save_post', array( self::class, 'save' ), 10, 2 );
		add_filter( 'the_content', array( self::class, 'label' ), 25 );
		add_filter( 'post_class', array( self::class, 'postClass' ), 10, 3 );
		add_filter( 'body_class', array( self::class, 'bodyClass' ) );
	}

	public static function registerMeta(): void
	{
		foreach ( array( 'post', 'page' ) as $type ) {
			register_post_meta(
				$type,
				self::META_KEY,
				array(
					'type'          => 'boolean',
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => static fn ( bool $allowed, string $key, int $post_id ): bool => current_user_can( 'edit_post', $post_id ),
				)
			);
		}
	}

	public static function isSatire( int $post_id ): bool
	{
		if ( (bool) get_post_meta( $post_id, self::META_KEY, true ) ) {
			return true;
		}
		if ( get_post_type( $post_id ) !== 'post' ) {
			return false;
		}
		$satire = get_category_by_slug( Settings::text( 'satire_category' ) );
		if ( ! $satire instanceof \WP_Term ) {
			return false;
		}
		foreach ( wp_get_post_categories( $post_id ) as $cat_id ) {
			if ( (int) $cat_id === $satire->term_id || cat_is_ancestor_of( $satire->term_id, (int) $cat_id ) ) {
				return true;
			}
		}
		return false;
	}

	public static function addBox(): void
	{
		add_meta_box( 'atw_satire', __( 'Satire', 'atw-core' ), array( self::class, 'renderBox' ), array( 'post', 'page' ), 'side' );
	}

	public static function renderBox( \WP_Post $post ): void
	{
		wp_nonce_field( 'atw_satire_save', 'atw_satire_nonce' );
		?>
		<label><input type="checkbox" name="atw_is_satire" value="1" <?php checked( (bool) get_post_meta( $post->ID, self::META_KEY, true ) ); ?> /> <?php esc_html_e( 'Mark as satire', 'atw-core' ); ?></label>
		<p class="description"><?php esc_html_e( 'Posts in the Satire category are labelled automatically.', 'atw-core' ); ?></p>
		<?php
	}

	public static function save( int $post_id, \WP_Post $post ): void
	{
		$nonce = isset( $_POST['atw_satire_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['atw_satire_nonce'] ) ) : '';
		if ( $nonce === '' || wp_verify_nonce( $nonce, 'atw_satire_save' ) === false || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( isset( $_POST['atw_is_satire'] ) ) {
			update_post_meta( $post_id, self::META_KEY, true );
		} else {
			delete_post_meta( $post_id, self::META_KEY );
		}
	}

	public static function label( string $content ): string
	{
		$post_id = (int) get_the_ID();
		if ( $post_id < 1 || is_admin() || doing_filter( 'get_the_excerpt' ) || ! self::isSatire( $post_id ) ) {
			return $content;
		}
		if ( is_feed() ) {
			return '<p><strong>' . esc_html( Microcopy::get( 'satire_label' ) ) . '</strong></p>' . $content;
		}
		if ( ! is_singular() || (int) get_queried_object_id() !== $post_id ) {
			return $content;
		}
		return '<p class="atw-satire-label" role="note">' . esc_html( Microcopy::get( 'satire_label' ) ) . '</p>' . $content;
	}


	/**
	 * Lets the child theme give satire its own "basement" look.
	 *
	 * @param list<string> $classes
	 * @return list<string>
	 */
	public static function bodyClass( array $classes ): array
	{
		if ( is_singular() && self::isSatire( (int) get_queried_object_id() ) ) {
			$classes[] = 'atw-satire-page';
		}
		if ( is_category() ) {
			$satire = get_category_by_slug( Settings::text( 'satire_category' ) );
			$term   = get_queried_object();
			if ( $satire instanceof \WP_Term && $term instanceof \WP_Term && ( $term->term_id === $satire->term_id || cat_is_ancestor_of( $satire->term_id, $term->term_id ) ) ) {
				$classes[] = 'atw-satire-page';
			}
		}
		return $classes;
	}

	/**
	 * @param list<string> $classes
	 * @param list<string> $extra
	 * @return list<string>
	 */
	public static function postClass( array $classes, array|string $extra, int $post_id ): array
	{
		if ( self::isSatire( $post_id ) ) {
			$classes[] = 'atw-is-satire';
		}
		return $classes;
	}
}
