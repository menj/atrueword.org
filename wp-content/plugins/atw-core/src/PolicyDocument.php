<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Formal document header for policy pages (charter, standards, policies):
 * reference, version, date in force and date last reviewed. Every value is
 * entered by an editor or taken from the page's own publish/modified dates,
 * so the institutional look rests on real, checkable records.
 */
final class PolicyDocument
{
	public const META_PREFIX = 'atw_doc_';

	/** @return list<Field> */
	public static function fields(): array
	{
		return array(
			new Field( 'reference', __( 'Document reference', 'atw-core' ), FieldType::Text, __( 'For example ATW-DOC-008. Leave empty if this page is not a formal policy document.', 'atw-core' ) ),
			new Field( 'version', __( 'Version', 'atw-core' ), FieldType::Text, __( 'Raise it when the substance changes, and add a public revision note.', 'atw-core' ) ),
			new Field( 'effective_date', __( 'In force from', 'atw-core' ), FieldType::Date, __( 'Defaults to the publication date.', 'atw-core' ) ),
			new Field( 'reviewed_date', __( 'Last reviewed', 'atw-core' ), FieldType::Date, __( 'Set only when the document has actually been reviewed.', 'atw-core' ) ),
		);
	}

	public static function register(): void
	{
		( new MetaBox( 'atw_policy_doc', __( 'Policy document', 'atw-core' ), 'page', self::META_PREFIX, self::fields() ) )->hook();
		add_filter( 'the_content', array( self::class, 'header' ), 22 );
		add_filter( 'body_class', array( self::class, 'bodyClass' ) );
	}

	public static function get( int $post_id, string $key ): string
	{
		return (string) get_post_meta( $post_id, self::META_PREFIX . $key, true );
	}

	public static function header( string $content ): string
	{
		$post_id = (int) get_the_ID();
		if ( $post_id < 1 || is_feed() || doing_filter( 'get_the_excerpt' ) || ! is_singular( 'page' ) || (int) get_queried_object_id() !== $post_id ) {
			return $content;
		}
		$reference = self::get( $post_id, 'reference' );
		if ( $reference === '' ) {
			return $content;
		}
		$utc       = new \DateTimeZone( 'UTC' );
		$effective = self::get( $post_id, 'effective_date' );
		$effective = $effective !== '' ? $effective : (string) get_post_time( 'Y-m-d', true, $post_id );
		$reviewed  = self::get( $post_id, 'reviewed_date' );
		$version   = self::get( $post_id, 'version' );
		$format    = static fn ( string $ymd ): string => wp_date( (string) get_option( 'date_format' ), (int) strtotime( $ymd . ' 12:00 UTC' ), $utc );

		ob_start();
		?>
		<dl class="atw-docmeta">
			<div><dt><?php esc_html_e( 'Document', 'atw-core' ); ?></dt><dd class="atw-docmeta__ref"><?php echo esc_html( $reference ); ?></dd></div>
			<?php if ( $version !== '' ) : ?>
				<div><dt><?php esc_html_e( 'Version', 'atw-core' ); ?></dt><dd><?php echo esc_html( $version ); ?></dd></div>
			<?php endif; ?>
			<div><dt><?php esc_html_e( 'In force from', 'atw-core' ); ?></dt><dd><time datetime="<?php echo esc_attr( $effective ); ?>"><?php echo esc_html( $format( $effective ) ); ?></time></dd></div>
			<?php if ( $reviewed !== '' ) : ?>
				<div><dt><?php esc_html_e( 'Last reviewed', 'atw-core' ); ?></dt><dd><time datetime="<?php echo esc_attr( $reviewed ); ?>"><?php echo esc_html( $format( $reviewed ) ); ?></time></dd></div>
			<?php endif; ?>
			<div><dt><?php esc_html_e( 'Issued by', 'atw-core' ); ?></dt><dd><?php echo esc_html( Settings::text( 'public_author' ) ); ?></dd></div>
		</dl>
		<?php
		// Revision history is appended by ClaimRenderer for every singular item.
		return (string) ob_get_clean() . $content;
	}

	/**
	 * @param list<string> $classes
	 * @return list<string>
	 */
	public static function bodyClass( array $classes ): array
	{
		if ( is_singular( 'page' ) && self::get( (int) get_queried_object_id(), 'reference' ) !== '' ) {
			$classes[] = 'atw-policy-document';
		}
		return $classes;
	}
}
