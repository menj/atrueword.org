<?php
/**
 * The ATW footer, shown in place of Newspaper's default sub-footer unless a
 * tagDiv Composer footer template or footer page is assigned.
 *
 * @package ATW\NewspaperChild
 */

declare(strict_types=1);

namespace ATW\NewspaperChild;

$columns = array(
	__( 'Transparency', 'atw-newspaper-child' ) => page_links(
		array(
			'transparency/editorial-standards'  => __( 'Editorial Standards', 'atw-newspaper-child' ),
			'transparency/corrections-register' => __( 'Corrections Register', 'atw-newspaper-child' ),
			'transparency/right-of-reply'       => __( 'Right of Reply', 'atw-newspaper-child' ),
			'transparency/research-disclosures' => __( 'Research Disclosures', 'atw-newspaper-child' ),
		)
	),
	__( 'About', 'atw-newspaper-child' )        => page_links(
		array(
			'about-us'                 => __( 'About Us', 'atw-newspaper-child' ),
			'about-us/our-methodology' => __( 'Our Methodology', 'atw-newspaper-child' ),
			'about-us/our-charter'     => __( 'Our Charter', 'atw-newspaper-child' ),
			'transparency/site-privacy' => __( 'Site Privacy', 'atw-newspaper-child' ),
		)
	),
);
?>
<footer class="atw-footer" role="contentinfo">
	<div class="atw-wrap atw-footer__grid">
		<div class="atw-footer__brand">
			<p class="atw-wordmark"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
			<p><?php esc_html_e( 'Anonymous authors. Verifiable sources. Inconvenient conclusions.', 'atw-newspaper-child' ); ?></p>
		</div>
		<?php if ( has_nav_menu( 'footer-menu' ) ) : ?>
			<nav class="atw-footer__col" aria-label="<?php esc_attr_e( 'Footer', 'atw-newspaper-child' ); ?>">
				<?php wp_nav_menu( array( 'theme_location' => 'footer-menu', 'container' => false, 'depth' => 1 ) ); ?>
			</nav>
		<?php else : ?>
			<?php foreach ( $columns as $title => $links ) : ?>
				<?php if ( $links === array() ) { continue; } ?>
				<nav class="atw-footer__col" aria-label="<?php echo esc_attr( $title ); ?>">
					<h2><?php echo esc_html( $title ); ?></h2>
					<ul>
						<?php foreach ( $links as $url => $label ) : ?>
							<li><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>
</footer>
