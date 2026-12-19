<?php
/**
 * Template Name: ATW full width (no sidebar, no title)
 *
 * Used by the front page: the ATW Core front page brings its own sidebar
 * and headings, so the theme's page title and sidebar would only repeat
 * them. The page title stays in the document for screen readers.
 *
 * @package ATW\NewspaperChild
 */

declare(strict_types=1);

get_header();
?>
<div class="td-main-content-wrap td-container-wrap atw-full" role="main">
	<div class="td-container">
		<?php
		while ( have_posts() ) :
			the_post();
			?>
			<h1 class="screen-reader-text"><?php echo esc_html( is_front_page() ? get_bloginfo( 'name' ) : get_the_title() ); ?></h1>
			<div class="td-page-content tagdiv-type">
				<?php the_content(); ?>
			</div>
			<?php
		endwhile;
		?>
	</div>
</div>
<?php
get_footer();
