<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Renders and saves a list of Field definitions as one meta box.
 * Used by the claim and organisation editors.
 */
final class MetaBox
{
	/** @param list<Field> $fields */
	public function __construct(
		private readonly string $id,
		private readonly string $title,
		private readonly string $post_type,
		private readonly string $meta_prefix,
		private readonly array $fields,
	) {
	}

	public function hook(): void
	{
		add_action( 'init', $this->registerMeta( ... ) );
		add_action( 'add_meta_boxes_' . $this->post_type, $this->add( ... ) );
		add_action( 'save_post_' . $this->post_type, $this->save( ... ), 10, 2 );
	}

	public function registerMeta(): void
	{
		foreach ( $this->fields as $field ) {
			register_post_meta(
				$this->post_type,
				$this->meta_prefix . $field->key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => true,
					'sanitize_callback' => static fn ( mixed $value ): string => $field->type->sanitize( $value ),
					'auth_callback'     => static fn ( bool $allowed, string $meta_key, int $post_id ): bool => current_user_can( 'edit_post', $post_id ),
				)
			);
		}
	}

	public function add(): void
	{
		add_meta_box( $this->id, $this->title, $this->render( ... ), $this->post_type, 'normal', 'high' );
	}

	public function render( \WP_Post $post ): void
	{
		wp_nonce_field( $this->id . '_save', $this->id . '_nonce' );
		echo '<table class="form-table atw-fields"><tbody>';
		foreach ( $this->fields as $field ) {
			$name  = $this->id . '[' . $field->key . ']';
			$value = (string) get_post_meta( $post->ID, $this->meta_prefix . $field->key, true );
			?>
			<tr>
				<th scope="row"><label for="<?php echo esc_attr( $this->id . '_' . $field->key ); ?>"><?php echo esc_html( $field->label ); ?></label></th>
				<td>
					<?php $this->renderInput( $field, $name, $value ); ?>
					<?php if ( $field->help !== '' ) : ?>
						<p class="description"><?php echo esc_html( $field->help ); ?></p>
					<?php endif; ?>
				</td>
			</tr>
			<?php
		}
		echo '</tbody></table>';
	}

	private function renderInput( Field $field, string $name, string $value ): void
	{
		$id = $this->id . '_' . $field->key;

		match ( $field->type ) {
			FieldType::Text, FieldType::Url, FieldType::Date => printf(
				'<input type="%1$s" class="large-text" id="%2$s" name="%3$s" value="%4$s" />',
				esc_attr( $field->type === FieldType::Text ? 'text' : $field->type->value ),
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( $value )
			),
			FieldType::Textarea, FieldType::Html => printf(
				'<textarea class="large-text" rows="5" id="%1$s" name="%2$s">%3$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_textarea( $value )
			),
			FieldType::Arabic => printf(
				'<textarea class="large-text atw-arabic" rows="5" dir="rtl" lang="ar" id="%1$s" name="%2$s">%3$s</textarea>',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_textarea( $value )
			),
			FieldType::PostLink   => $this->renderPostSelect( $field, $id, $name, (int) $value ),
			FieldType::FindingSel => $this->renderFindingSelect( $id, $name, $value ),
		};
	}

	private function renderPostSelect( Field $field, string $id, string $name, int $selected_id ): void
	{
		$post_ids = get_posts(
			array(
				'post_type'      => $field->link_type,
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => 500,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'fields'         => 'ids',
			)
		);
		?>
		<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
			<option value=""><?php esc_html_e( '— None —', 'atw-core' ); ?></option>
			<?php foreach ( $post_ids as $post_id ) : ?>
				<option value="<?php echo esc_attr( (string) $post_id ); ?>" <?php selected( $selected_id, $post_id ); ?>><?php echo esc_html( get_the_title( $post_id ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	private function renderFindingSelect( string $id, string $name, string $value ): void
	{
		?>
		<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
			<option value=""><?php esc_html_e( '— Not yet assessed —', 'atw-core' ); ?></option>
			<?php foreach ( Finding::cases() as $finding ) : ?>
				<option value="<?php echo esc_attr( $finding->value ); ?>" <?php selected( $value, $finding->value ); ?>><?php echo esc_html( $finding->label() ); ?></option>
			<?php endforeach; ?>
		</select>
		<?php
	}

	public function save( int $post_id, \WP_Post $post ): void
	{
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		$nonce = isset( $_POST[ $this->id . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $this->id . '_nonce' ] ) ) : '';
		if ( $nonce === '' || wp_verify_nonce( $nonce, $this->id . '_save' ) === false ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is sanitized by its field type below.
		$submitted = isset( $_POST[ $this->id ] ) && is_array( $_POST[ $this->id ] ) ? wp_unslash( $_POST[ $this->id ] ) : array();

		foreach ( $this->fields as $field ) {
			if ( ! array_key_exists( $field->key, $submitted ) ) {
				continue;
			}
			$clean = $field->type->sanitize( $submitted[ $field->key ] );
			if ( $clean === '' ) {
				delete_post_meta( $post_id, $this->meta_prefix . $field->key );
			} else {
				update_post_meta( $post_id, $this->meta_prefix . $field->key, $clean );
			}
		}
	}
}
