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
		SeedSync::run();
		flush_rewrite_rules();
	}

	public static function register(): void
	{
		add_action( 'admin_menu', array( self::class, 'menu' ) );
		add_action( 'admin_init', array( self::class, 'registerSetting' ) );
		add_action( 'admin_post_atw_seed', array( self::class, 'handleSeed' ) );
		add_action( 'admin_post_atw_images', array( self::class, 'handleImages' ) );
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
				<div class="notice notice-success"><p><?php echo esc_html( $seeded === 'images' ? __( 'Image job run. See the counts below.', 'atw-core' ) : __( 'Seed files synced. See the report below.', 'atw-core' ) ); ?></p></div>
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
						<p class="description"><?php esc_html_e( 'Posts in this category and its sub-categories are labeled as satire.', 'atw-core' ); ?></p></td>
					</tr>
				</tbody></table>
				<?php submit_button(); ?>
			</form>

			<?php self::seedSection(); ?>
		</div>
		<?php
	}

	/** Seed file status, image queue and the two buttons. */
	private static function seedSection(): void
	{
		$state   = SeedSync::state();
		$report  = (array) ( $state['report'] ?? array() );
		$counts  = SeedImages::counts();
		$problem = SeedImages::bridgeProblem();
		$error   = SeedImages::lastError();
		?>
		<h2><?php esc_html_e( 'Content from seed files', 'atw-core' ); ?></h2>
		<p><?php esc_html_e( 'Pages, dossiers, the front page and any posts listed in the JSON seed files (the plugin\'s content/seed folder and wp-content/atw-seed) are created and kept up to date automatically when a file changes. New items start as drafts unless the file says otherwise. Anything an editor has changed in WordPress is not overwritten.', 'atw-core' ); ?></p>
		<?php if ( isset( $state['time'] ) ) : ?>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: date, 2: created, 3: updated, 4: unchanged, 5: kept */
						__( 'Last sync %1$s: %2$d created, %3$d updated, %4$d unchanged, %5$d kept because they were edited here.', 'atw-core' ),
						wp_date( (string) get_option( 'date_format' ), (int) $state['time'] ),
						count( (array) ( $report['created'] ?? array() ) ),
						count( (array) ( $report['updated'] ?? array() ) ),
						(int) ( $report['unchanged'] ?? 0 ),
						count( (array) ( $report['kept'] ?? array() ) )
					)
				);
				?>
			</p>
			<?php foreach ( array_merge( (array) ( $report['errors'] ?? array() ), (array) ( $report['notes'] ?? array() ) ) as $line ) : ?>
				<p class="description"><?php echo esc_html( (string) $line ); ?></p>
			<?php endforeach; ?>
		<?php endif; ?>
		<?php self::actionButton( 'atw_seed', __( 'Sync seed files now', 'atw-core' ) ); ?>

		<h2><?php esc_html_e( 'Featured images from Wikimedia Commons', 'atw-core' ); ?></h2>
		<p><?php echo esc_html( sprintf( /* translators: 1: waiting, 2: done, 3: failed */ __( 'Images waiting: %1$d. Imported: %2$d. Failed: %3$d. Posts without an image show a designed image for their series meanwhile.', 'atw-core' ), $counts['pending'], $counts['done'], $counts['failed'] ) ); ?></p>
		<?php if ( $problem !== '' ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( $problem ); ?></p></div>
		<?php elseif ( $error !== '' ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( /* translators: %s: error message */ __( 'Last problem: %s', 'atw-core' ), $error ) ); ?></p></div>
		<?php endif; ?>
		<?php self::actionButton( 'atw_images', __( 'Fetch waiting images now', 'atw-core' ) ); ?>
		<?php
	}

	private static function actionButton( string $action, string $label ): void
	{
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:1em">
			<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>" />
			<?php wp_nonce_field( $action ); ?>
			<?php submit_button( $label, 'secondary', 'submit', false ); ?>
		</form>
		<?php
	}

	public static function handleSeed(): void
	{
		self::guard( 'atw_seed' );
		SeedSync::run();
		self::back( 'seed' );
	}

	public static function handleImages(): void
	{
		self::guard( 'atw_images' );
		SeedImages::processQueue();
		self::back( 'images' );
	}

	private static function guard( string $action ): void
	{
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'atw-core' ), 403 );
		}
		check_admin_referer( $action );
	}

	private static function back( string $flag ): never
	{
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE, 'atw_seeded' => $flag ), admin_url( 'options-general.php' ) ) );
		exit;
	}
}
