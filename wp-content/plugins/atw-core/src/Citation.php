<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * "Cite this" box for research (claims, papers, and posts outside satire).
 * Satire never gets a citation, so it cannot be cited as research.
 */
final class Citation
{
	public static function register(): void
	{
		add_filter( 'the_content', array( self::class, 'append' ), 30 );
	}

	public static function appliesTo( int $post_id ): bool
	{
		$type = get_post_type( $post_id );
		if ( ! in_array( $type, array( 'post', ContentTypes::CLAIM, ContentTypes::PAPER ), true ) ) {
			return false;
		}
		return ! Satire::isSatire( $post_id );
	}

	public static function text( int $post_id ): string
	{
		$ref   = ReferenceId::get( $post_id );
		$title = wp_strip_all_tags( html_entity_decode( get_the_title( $post_id ), ENT_QUOTES, 'UTF-8' ) );
		// Titles ending in ? or ! keep their own punctuation instead of gaining a full stop.
		$title = preg_match( '/[.?!]$/u', $title ) === 1 ? $title : $title . '.';
		$parts = array(
			Settings::text( 'public_author' ) . '.',
			'“' . $title . '”',
			get_bloginfo( 'name' ) . ',',
		);
		if ( $ref !== '' ) {
			$parts[] = $ref . ',';
		}
		$parts[] = get_post_time( 'j F Y', true, $post_id ) . '.';
		$parts[] = (string) get_permalink( $post_id );
		return implode( ' ', $parts );
	}

	public static function append( string $content ): string
	{
		$post_id = (int) get_the_ID();
		if ( $post_id < 1 || is_feed() || doing_filter( 'get_the_excerpt' ) || ! is_singular() || (int) get_queried_object_id() !== $post_id || ! self::appliesTo( $post_id ) ) {
			return $content;
		}
		ob_start();
		?>
		<aside class="atw-cite" aria-labelledby="atw-cite-heading-<?php echo esc_attr( (string) $post_id ); ?>">
			<h2 id="atw-cite-heading-<?php echo esc_attr( (string) $post_id ); ?>"><?php esc_html_e( 'Cite this', 'atw-core' ); ?></h2>
			<p class="atw-cite__text"><?php echo esc_html( self::text( $post_id ) ); ?></p>
			<button type="button" class="atw-cite__copy" data-atw-copy hidden><?php esc_html_e( 'Copy citation', 'atw-core' ); ?></button>
		</aside>
		<?php
		return $content . (string) ob_get_clean();
	}
}
