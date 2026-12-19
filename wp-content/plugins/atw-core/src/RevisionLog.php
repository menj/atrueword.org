<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Public revision history. Editors add a short note when they change the
 * substance of a published item; the note is shown on the item and in the
 * Corrections Register. Only the date (UTC) is stored, never the editor.
 */
final class RevisionLog
{
	public const META_KEY = 'atw_revision_log';
	private const FIELD   = 'atw_revision_note';
	private const NONCE   = 'atw_revision_nonce';

	/** @return list<string> */
	public static function postTypes(): array
	{
		return array( 'post', 'page', ContentTypes::CLAIM, ContentTypes::ORGANISATION, ContentTypes::PAPER, ContentTypes::SOURCE );
	}

	public static function register(): void
	{
		add_action( 'add_meta_boxes', array( self::class, 'addBox' ) );
		foreach ( self::postTypes() as $type ) {
			add_action( 'save_post_' . $type, array( self::class, 'save' ), 30, 2 );
		}
	}

	public static function addBox(): void
	{
		foreach ( self::postTypes() as $type ) {
			add_meta_box( 'atw_revision', __( 'Public revision note', 'atw-core' ), array( self::class, 'render' ), $type, 'side' );
		}
	}

	public static function render( \WP_Post $post ): void
	{
		wp_nonce_field( 'atw_revision_save', self::NONCE );
		?>
		<p><label for="atw_revision_note"><?php esc_html_e( 'If this update changes a fact, finding, quotation or citation, describe it here. Leave empty for typo fixes.', 'atw-core' ); ?></label></p>
		<textarea id="atw_revision_note" name="<?php echo esc_attr( self::FIELD ); ?>" rows="3" class="widefat"></textarea>
		<?php
		$entries = self::entries( $post->ID );
		if ( $entries !== array() ) {
			echo '<p><strong>' . esc_html__( 'Logged so far', 'atw-core' ) . '</strong></p><ul>';
			foreach ( $entries as $entry ) {
				echo '<li>' . esc_html( $entry['date'] . ': ' . $entry['note'] ) . '</li>';
			}
			echo '</ul>';
		}
	}

	public static function save( int $post_id, \WP_Post $post ): void
	{
		if ( wp_is_post_revision( $post_id ) !== false || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) ) {
			return;
		}
		$nonce = isset( $_POST[ self::NONCE ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ) : '';
		if ( $nonce === '' || wp_verify_nonce( $nonce, 'atw_revision_save' ) === false || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$note = isset( $_POST[ self::FIELD ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ self::FIELD ] ) ) : '';
		if ( $note !== '' && $post->post_status === 'publish' ) {
			self::append( $post_id, $note );
		}
	}

	public static function append( int $post_id, string $note ): void
	{
		$entries   = self::entries( $post_id );
		$entries[] = array(
			'date' => gmdate( 'Y-m-d' ),
			'note' => $note,
		);
		update_post_meta( $post_id, self::META_KEY, wp_slash( (string) wp_json_encode( $entries ) ) );
	}

	/** @return list<array{date: string, note: string}> */
	public static function entries( int $post_id ): array
	{
		$raw = (string) get_post_meta( $post_id, self::META_KEY, true );
		if ( $raw === '' ) {
			return array();
		}
		try {
			$decoded = json_decode( $raw, true, 4, JSON_THROW_ON_ERROR );
		} catch ( \JsonException ) {
			return array();
		}
		$entries = array();
		foreach ( is_array( $decoded ) ? $decoded : array() as $item ) {
			if ( is_array( $item ) && isset( $item['date'], $item['note'] ) ) {
				$entries[] = array(
					'date' => (string) $item['date'],
					'note' => (string) $item['note'],
				);
			}
		}
		return $entries;
	}

	/**
	 * Every logged entry on published items, newest first.
	 *
	 * @return list<array{date: string, note: string, post_id: int}>
	 */
	public static function allEntries( int $limit = 200 ): array
	{
		$post_ids = get_posts(
			array(
				'post_type'      => self::postTypes(),
				'post_status'    => 'publish',
				'posts_per_page' => -1, // Every post with a log; the limit applies to entries below.
				'fields'         => 'ids',
				'meta_key'       => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
		$all = array();
		foreach ( $post_ids as $post_id ) {
			foreach ( self::entries( $post_id ) as $entry ) {
				$all[] = $entry + array( 'post_id' => $post_id );
			}
		}
		usort( $all, static fn ( array $a, array $b ): int => strcmp( $b['date'], $a['date'] ) );
		return array_slice( $all, 0, $limit );
	}
}
