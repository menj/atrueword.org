<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Journal-style numbered endnotes with back-links:
 *   ...a claim.[atw_note]Ibn Kathir, Tafsir, vol. 2, p. 14.[/atw_note]
 * Notes are collected while the shortcodes run, then printed as one list.
 */
final class Endnotes
{
	/** @var array<int, list<string>> post ID => note HTML, in order */
	private static array $notes = array();

	public static function register(): void
	{
		add_shortcode( 'atw_note', array( self::class, 'shortcode' ) );
		// After shortcodes (11), before the claim/revision wrappers (20).
		add_filter( 'the_content', array( self::class, 'appendForNonClaims' ), 19 );
	}

	/** @param array<string, string>|string $atts */
	public static function shortcode( array|string $atts, ?string $content = null ): string
	{
		$post_id = (int) get_the_ID();
		$note    = trim( (string) $content );
		if ( $post_id < 1 || $note === '' ) {
			return '';
		}
		self::$notes[ $post_id ][] = wp_kses_post( do_shortcode( $note ) );
		$number                    = count( self::$notes[ $post_id ] );

		return sprintf(
			'<sup class="atw-noteref" id="atw-ref-%1$d-%2$d"><a href="#atw-note-%1$d-%2$d" aria-describedby="atw-notes-heading-%1$d">%2$d</a></sup>',
			$post_id,
			$number
		);
	}

	/** Takes the collected notes for a post, so they print once. */
	public static function render( int $post_id, string $heading_tag = 'h2' ): string
	{
		$notes       = self::$notes[ $post_id ] ?? array();
		$heading_tag = $heading_tag === 'h3' ? 'h3' : 'h2';
		unset( self::$notes[ $post_id ] );
		if ( $notes === array() ) {
			return '';
		}
		ob_start();
		?>
		<section class="atw-endnotes">
			<<?php echo $heading_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h2 or h3 only. ?> id="<?php echo esc_attr( "atw-notes-heading-{$post_id}" ); ?>"><?php esc_html_e( 'Notes', 'atw-core' ); ?></<?php echo $heading_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- h2 or h3 only. ?>>
			<ol>
				<?php foreach ( $notes as $index => $note ) : ?>
					<?php $number = $index + 1; ?>
					<li id="<?php echo esc_attr( "atw-note-{$post_id}-{$number}" ); ?>"><?php echo $note; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitized with wp_kses_post when collected. ?> <a href="<?php echo esc_attr( "#atw-ref-{$post_id}-{$number}" ); ?>" class="atw-backref" aria-label="<?php esc_attr_e( 'Back to text', 'atw-core' ); ?>">↩</a></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	public static function appendForNonClaims( string $content ): string
	{
		$post_id = (int) get_the_ID();
		if ( $post_id < 1 ) {
			return $content;
		}
		if ( get_post_type( $post_id ) !== ContentTypes::CLAIM ) {
			// Posts and pages print their notes wherever their full content is shown.
			return $content . self::render( $post_id );
		}
		if ( ! ClaimRenderer::isMainSingular() ) {
			// A claim shown outside its own page gets no record, so drop its notes:
			// otherwise a later full render would continue numbering from them.
			unset( self::$notes[ $post_id ] );
		}
		// On the claim's own page the claim record prints the notes itself.
		return $content;
	}
}
