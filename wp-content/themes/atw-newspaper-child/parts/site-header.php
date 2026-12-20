<?php
/**
 * The ATW header, shown in place of Newspaper's default header unless a
 * tagDiv Composer header template is assigned. Navy utility bar (dateline,
 * Editorial Standards, Corrections Register, Right of Reply), then the
 * bilingual lockup and the main menu, then the "In Focus" topic band.
 *
 * @package ATW\NewspaperChild
 */

declare(strict_types=1);

namespace ATW\NewspaperChild;

$has_core = class_exists( '\ATW\Core\Cues' );
$links    = page_links(
	array(
		'transparency/editorial-standards' => __( 'Editorial Standards', 'atw-newspaper-child' ),
		'transparency/corrections-register' => __( 'Corrections Register', 'atw-newspaper-child' ),
		'transparency/right-of-reply'      => __( 'Right of Reply', 'atw-newspaper-child' ),
	)
);
?>
<div class="atw-site-header">
	<div class="atw-utility">
		<div class="atw-wrap atw-utility__row">
			<div class="atw-utility__left">
				<?php echo $has_core ? \ATW\Core\Cues::dateline() : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				<span class="atw-utility__strap"><?php esc_html_e( 'Anonymous authors. Verifiable sources. Inconvenient conclusions.', 'atw-newspaper-child' ); ?></span>
			</div>
			<?php if ( $links !== array() ) : ?>
				<nav class="atw-utility__links" aria-label="<?php esc_attr_e( 'Standards', 'atw-newspaper-child' ); ?>">
					<?php foreach ( $links as $url => $label ) : ?>
						<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</nav>
			<?php endif; ?>
		</div>
	</div>

	<header class="atw-header" role="banner">
		<div class="atw-wrap atw-header__row">
			<?php
			if ( $has_core ) {
				echo \ATW\Core\Cues::masthead(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
			} else {
				echo '<a class="atw-wordmark" href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . esc_html( get_bloginfo( 'name' ) ) . '</a>';
			}
			?>
		</div>
		<nav class="atw-wrap atw-nav" aria-label="<?php esc_attr_e( 'Main', 'atw-newspaper-child' ); ?>">
			<?php
			if ( has_nav_menu( 'header-menu' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'header-menu',
						'container'      => false,
						'menu_class'     => 'atw-nav__list',
						'depth'          => 1,
					)
				);
			} else {
				$items = default_menu();
				if ( $items !== array() ) {
					echo '<ul class="atw-nav__list">';
					foreach ( $items as $url => $label ) {
						echo '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
					}
					echo '</ul>';
				}
			}
			?>
		</nav>
	</header>

	<?php $pills = $has_core ? \ATW\Core\Cues::topicPills() : ''; ?>
	<?php if ( $pills !== '' ) : ?>
		<div class="atw-focus-band"><div class="atw-wrap"><?php echo $pills; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></div></div>
	<?php endif; ?>
</div>
