<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Activation, the Settings → ATW Core screen, and its one-click seeding tools.
 */
final class Setup
{
	private const PAGE = 'atw-core';

	public static function activate(): void
	{
		ContentTypes::registerTypes();
		Seeder::terms();
		flush_rewrite_rules();
	}

	public static function register(): void
	{
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_init', array( self::class, 'registerSetting' ) );
		add_action( 'admin_post_atw_seed', array( self::class, 'handleSeed' ) );
	}

	public static function menu(): void
	{
		add_options_page( __( 'ATW Core', 'atw-core' ), __( 'ATW Core', 'atw-core' ), 'manage_options', self::PAGE, array( self::class, 'render' ) );
	}

	public static function registerSetting(): void
	{
		register_setting( self::PAGE, Settings::OPTION, array( 'sanitize_callback' => array( Settings::class, 'sanitize' ) ) );
	}

	public static function render(): void
	{
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only flag set by our own redirect.
		$seeded = isset( $_GET['atw_seeded'] ) ? sanitize_key( wp_unslash( $_GET['atw_seeded'] ) ) : '';
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'ATW Core', 'atw-core' ); ?></h1>
			<?php if ( $seeded !== '' ) : ?>
				<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: %s: what was created */ __( 'Done: %s. Existing items were left unchanged.', 'atw-core' ), $seeded === 'pages' ? __( 'draft pages created', 'atw-core' ) : __( 'draft organisation dossiers created', 'atw-core' ) ) ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="options.php">
				<?php settings_fields( self::PAGE ); ?>
				<h2><?php esc_html_e( 'Privacy safeguards', 'atw-core' ); ?></h2>
				<table class="form-table"><tbody>
				<?php foreach ( Settings::toggles() as $key => $toggle ) : ?>
					<?php
					$input_id = 'atw_toggle_' . $key;
					$help_id  = $input_id . '_help';
					?>
					<tr>
						<th scope="row"><label for="<?php echo esc_attr( $input_id ); ?>"><?php echo esc_html( $toggle['label'] ); ?></label></th>
						<td>
							<input type="checkbox" id="<?php echo esc_attr( $input_id ); ?>" name="<?php echo esc_attr( Settings::OPTION . '[' . $key . ']' ); ?>" value="1" <?php checked( Settings::enabled( $key ) ); ?><?php echo $toggle['help'] !== '' ? ' aria-describedby="' . esc_attr( $help_id ) . '"' : ''; ?> />
							<?php if ( $toggle['help'] !== '' ) : ?><p class="description" id="<?php echo esc_attr( $help_id ); ?>"><?php echo esc_html( $toggle['help'] ); ?></p><?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody></table>
				<h2><?php esc_html_e( 'Publishing', 'atw-core' ); ?></h2>
				<table class="form-table"><tbody>
					<tr>
						<th scope="row"><label for="atw_public_author"><?php esc_html_e( 'Public author name', 'atw-core' ); ?></label></th>
						<td><input type="text" id="atw_public_author" class="regular-text" name="<?php echo esc_attr( Settings::OPTION . '[public_author]' ); ?>" value="<?php echo esc_attr( Settings::text( 'public_author' ) ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="atw_satire_category"><?php esc_html_e( 'Satire category slug', 'atw-core' ); ?></label></th>
						<td><input type="text" id="atw_satire_category" class="regular-text" name="<?php echo esc_attr( Settings::OPTION . '[satire_category]' ); ?>" value="<?php echo esc_attr( Settings::text( 'satire_category' ) ); ?>" />
						<p class="description"><?php esc_html_e( 'Posts in this category and its sub-categories are labelled as satire.', 'atw-core' ); ?></p></td>
					</tr>
				</tbody></table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'Starter content', 'atw-core' ); ?></h2>
			<p><?php esc_html_e( 'Creates drafts only. Nothing is published, and anything that already exists is skipped.', 'atw-core' ); ?></p>
			<?php self::seedButton( 'pages', __( 'Create draft pages (charter, policies, satire)', 'atw-core' ) ); ?>
			<?php self::seedButton( 'organisations', __( 'Create draft organisation dossiers from the monitoring register', 'atw-core' ) ); ?>
		</div>
		<?php
	}

	private static function seedButton( string $what, string $label ): void
	{
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:1em">
			<input type="hidden" name="action" value="atw_seed" />
			<input type="hidden" name="what" value="<?php echo esc_attr( $what ); ?>" />
			<?php wp_nonce_field( 'atw_seed_' . $what ); ?>
			<?php submit_button( $label, 'secondary', 'submit', false ); ?>
		</form>
		<?php
	}

	public static function handleSeed(): void
	{
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'atw-core' ), 403 );
		}
		$what = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : '';
		check_admin_referer( 'atw_seed_' . $what );

		match ( $what ) {
			'pages'         => Seeder::pages(),
			'organisations' => Seeder::organisations(),
			default         => wp_die( esc_html__( 'Unknown action.', 'atw-core' ), 400 ),
		};
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'atw_seeded' => $what ), admin_url( 'options-general.php' ) ) );
		exit;
	}
}
