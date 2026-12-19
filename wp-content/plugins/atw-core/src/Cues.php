<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Front-page and sidebar pieces drawn from the reference sites the editor
 * chose: a dual Gregorian/Hijri dateline, an "In Focus" topic strip, a dated
 * latest list, a numbered "Start Here" box, a subject index, a dated updates
 * log that names who each response answers, section headings with a rule,
 * and the bilingual masthead lockup. Each is a shortcode, so it can be placed
 * in tagDiv Composer's Shortcode block or any editor.
 *
 * Privacy: lists show dates only, never times of day, because posting times
 * would hint at the editors' time zone. Nothing here counts page views.
 */
final class Cues
{
	public static function register(): void
	{
		add_shortcode( 'atw_dateline', array( self::class, 'dateline' ) );
		add_shortcode( 'atw_topic_pills', array( self::class, 'topicPills' ) );
		add_shortcode( 'atw_latest', array( self::class, 'latest' ) );
		add_shortcode( 'atw_start_here', array( self::class, 'startHere' ) );
		add_shortcode( 'atw_subject_index', array( self::class, 'subjectIndex' ) );
		add_shortcode( 'atw_updates', array( self::class, 'updates' ) );
		add_shortcode( 'atw_section_heading', array( self::class, 'sectionHeading' ) );
		add_shortcode( 'atw_masthead', array( self::class, 'masthead' ) );
	}

	/** "Saturday, December 19, 2026 · Rajab 10, 1448 AH", in UTC. */
	public static function dateline(): string
	{
		return sprintf(
			'<p class="atw-dateline"><span class="atw-dateline__greg">%1$s</span> <span class="atw-dateline__sep" aria-hidden="true">·</span> <span class="atw-dateline__hijri">%2$s</span></p>',
			esc_html( Dates::today( 'l, F j, Y' ) ),
			esc_html( Dates::hijriToday() )
		);
	}

	/**
	 * [atw_topic_pills label="In Focus" terms="political-islam,jihad" limit="8"]
	 *
	 * @param array<string, string>|string $atts
	 */
	public static function topicPills( array|string $atts = array() ): string
	{
		$atts  = shortcode_atts( array( 'label' => __( 'In Focus', 'atw-core' ), 'terms' => '', 'taxonomy' => ContentTypes::TAX_TOPIC, 'limit' => '8' ), (array) $atts, 'atw_topic_pills' );
		$terms = self::terms( $atts['taxonomy'], $atts['terms'], absint( $atts['limit'] ) );
		if ( $terms === array() ) {
			return '';
		}
		ob_start();
		?>
		<nav class="atw-pills" aria-label="<?php echo esc_attr( $atts['label'] ); ?>">
			<span class="atw-pills__label"><?php echo esc_html( $atts['label'] ); ?></span>
			<ul>
				<?php foreach ( $terms as $term ) : ?>
					<li><a href="<?php echo esc_url( (string) get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * [atw_latest title="Latest" limit="5" more_url="/critical-responses/"]
	 *
	 * @param array<string, string>|string $atts
	 */
	/**
	 * @param list<int> $exclude posts already shown elsewhere on the page
	 */
	public static function latest( array|string $atts = array(), array $exclude = array() ): string
	{
		$atts  = shortcode_atts( array( 'title' => __( 'Latest', 'atw-core' ), 'limit' => '5', 'more_url' => '', 'more_text' => __( 'See all', 'atw-core' ) ), (array) $atts, 'atw_latest' );
		$posts = get_posts( array( 'post_type' => array( 'post', ContentTypes::CLAIM, ContentTypes::PAPER ), 'post_status' => 'publish', 'posts_per_page' => max( 1, min( 20, absint( $atts['limit'] ) ) ), 'post__not_in' => array_map( 'intval', $exclude ) ) );
		if ( $posts === array() ) {
			return '';
		}
		ob_start();
		?>
		<section class="atw-panel atw-latest">
			<?php echo self::panelHeading( $atts['title'], $atts['more_url'], $atts['more_text'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			<ul>
				<?php foreach ( $posts as $item ) : ?>
					<li>
						<time datetime="<?php echo esc_attr( get_the_date( 'Y-m-d', $item ) ); ?>"><?php echo esc_html( get_the_date( 'M j', $item ) ); ?></time>
						<a href="<?php echo esc_url( (string) get_permalink( $item ) ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * A numbered reading list chosen by the editors ("Start Here"). ATW does not
	 * count page views, so this replaces a "Most Read" box. Uses the ids given,
	 * or the site's sticky posts.
	 *
	 * [atw_start_here title="Start Here" ids="12,40,7"]
	 *
	 * @param array<string, string>|string $atts
	 */
	public static function startHere( array|string $atts = array() ): string
	{
		$atts = shortcode_atts( array( 'title' => __( 'Start Here', 'atw-core' ), 'ids' => '' ), (array) $atts, 'atw_start_here' );
		$ids  = $atts['ids'] !== '' ? array_filter( array_map( 'absint', explode( ',', $atts['ids'] ) ) ) : array_map( 'absint', (array) get_option( 'sticky_posts', array() ) );
		if ( $ids === array() ) {
			return '';
		}
		$posts = get_posts( array( 'post_type' => 'any', 'post_status' => 'publish', 'post__in' => array_values( $ids ), 'orderby' => 'post__in', 'posts_per_page' => 5 ) );
		if ( $posts === array() ) {
			return '';
		}
		ob_start();
		?>
		<section class="atw-panel atw-ranked">
			<?php echo self::panelHeading( $atts['title'], '', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			<ol>
				<?php foreach ( $posts as $index => $item ) : ?>
					<li><span class="atw-ranked__num" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', $index + 1 ) ); ?></span> <a href="<?php echo esc_url( (string) get_permalink( $item ) ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></a></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * [atw_subject_index title="Subjects" taxonomy="atw_topic"]
	 *
	 * @param array<string, string>|string $atts
	 */
	public static function subjectIndex( array|string $atts = array() ): string
	{
		$atts  = shortcode_atts( array( 'title' => __( 'Subjects', 'atw-core' ), 'taxonomy' => ContentTypes::TAX_TOPIC, 'terms' => '' ), (array) $atts, 'atw_subject_index' );
		$terms = self::terms( $atts['taxonomy'], $atts['terms'], 30 );
		if ( $terms === array() ) {
			return '';
		}
		ob_start();
		?>
		<nav class="atw-panel atw-index" aria-label="<?php echo esc_attr( $atts['title'] ); ?>">
			<?php echo self::panelHeading( $atts['title'], '', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			<ul>
				<?php foreach ( $terms as $term ) : ?>
					<li><a href="<?php echo esc_url( (string) get_term_link( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></a> <span class="atw-index__count"><?php echo esc_html( number_format_i18n( (int) $term->count ) ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</nav>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * A dated log of new responses, naming the organization or writer each one
	 * answers. [atw_updates title="Recent Updates" limit="5"]
	 *
	 * @param array<string, string>|string $atts
	 */
	public static function updates( array|string $atts = array() ): string
	{
		$atts  = shortcode_atts( array( 'title' => __( 'Recent Updates', 'atw-core' ), 'limit' => '5' ), (array) $atts, 'atw_updates' );
		$posts = get_posts( array( 'post_type' => array( 'post', ContentTypes::CLAIM, ContentTypes::PAPER ), 'post_status' => 'publish', 'posts_per_page' => max( 1, min( 20, absint( $atts['limit'] ) ) ) ) );
		if ( $posts === array() ) {
			return '';
		}
		$total = count( $posts );
		ob_start();
		?>
		<section class="atw-updates">
			<?php echo self::panelHeading( $atts['title'], '', '' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			<ol reversed>
				<?php foreach ( $posts as $index => $item ) : ?>
					<?php $answers = self::answers( $item->ID ); ?>
					<li>
						<p class="atw-updates__head"><span class="atw-updates__num"><?php echo esc_html( sprintf( /* translators: %s: two-digit number */ __( 'Update %s', 'atw-core' ), sprintf( '%02d', $total - $index ) ) ); ?></span> <span class="atw-updates__date"><?php echo esc_html( get_the_date( '', $item ) ); ?></span></p>
						<p class="atw-updates__title"><a href="<?php echo esc_url( (string) get_permalink( $item ) ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></a></p>
						<?php if ( $answers !== '' ) : ?>
							<p class="atw-updates__answers"><?php echo esc_html( sprintf( /* translators: %s: organization or writer */ __( 'Responds to %s', 'atw-core' ), $answers ) ); ?></p>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * A section heading with a red rule and an optional "see all" link.
	 * [atw_section_heading title="Opinion & Analysis" url="/publications/" link_text="All analysis"]
	 *
	 * @param array<string, string>|string $atts
	 */
	public static function sectionHeading( array|string $atts = array() ): string
	{
		$atts = shortcode_atts( array( 'title' => '', 'url' => '', 'link_text' => __( 'See all', 'atw-core' ) ), (array) $atts, 'atw_section_heading' );
		if ( $atts['title'] === '' ) {
			return '';
		}
		$link = $atts['url'] !== '' ? sprintf( '<a class="atw-section-heading__more" href="%1$s">%2$s <span aria-hidden="true">→</span></a>', esc_url( $atts['url'] ), esc_html( $atts['link_text'] ) ) : '';
		return sprintf( '<div class="atw-section-heading"><h2 class="no-toc">%1$s</h2><span class="atw-section-heading__rule" aria-hidden="true"></span>%2$s</div>', esc_html( $atts['title'] ), $link );
	}

	/** The bilingual lockup: Arabic mark on a navy tile beside the English name and tagline. */
	public static function masthead(): string
	{
		return sprintf(
			'<a class="atw-lockup" href="%1$s" rel="home"><span class="atw-mark" lang="ar" dir="rtl" aria-hidden="true">كلمة حق</span><span class="atw-lockup__text"><span class="atw-wordmark">%2$s</span><span class="atw-lockup__tagline">%3$s</span></span></a>',
			esc_url( home_url( '/' ) ),
			esc_html( get_bloginfo( 'name' ) ),
			esc_html( get_bloginfo( 'description' ) )
		);
	}

	private static function panelHeading( string $title, string $url, string $link_text ): string
	{
		$link = $url !== '' ? sprintf( '<a href="%1$s">%2$s <span aria-hidden="true">→</span></a>', esc_url( $url ), esc_html( $link_text ) ) : '';
		return sprintf( '<div class="atw-panel__head"><h2 class="no-toc">%1$s</h2>%2$s</div>', esc_html( $title ), $link );
	}

	/** Names of the organization and writer a response is about, if recorded. */
	private static function answers( int $post_id ): string
	{
		$names = array();
		foreach ( array( 'organisation_id', 'commentator_id' ) as $key ) {
			$linked = (int) ClaimFields::get( $post_id, $key );
			if ( $linked > 0 && get_post_status( $linked ) === 'publish' ) {
				$names[] = get_the_title( $linked );
			}
		}
		return implode( ', ', $names );
	}

	/** @return list<\WP_Term> */
	private static function terms( string $taxonomy, string $slugs, int $limit ): array
	{
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return array();
		}
		$args = array( 'taxonomy' => $taxonomy, 'number' => max( 1, $limit ) );
		if ( $slugs !== '' ) {
			$args['slug']       = array_map( 'sanitize_title', explode( ',', $slugs ) );
			$args['orderby']    = 'slug__in';
			$args['hide_empty'] = false;
		} else {
			// Only subjects that have published items, so no link leads to an empty page.
			$args['hide_empty'] = true;
			$args['orderby']    = 'count';
			$args['order']      = 'DESC';
		}
		$terms = get_terms( $args );
		return is_array( $terms ) ? array_values( $terms ) : array();
	}
}
