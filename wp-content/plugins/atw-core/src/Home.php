<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * The front page and its picture-led blocks. Everything is chosen from
 * published content when the page is shown, so the front page fills itself
 * and stays current; a block with nothing to show is left out.
 *
 *   [atw_homepage]                         the whole front page
 *   [atw_lead]                             lead story with a large image
 *   [atw_cards limit="4" columns="2"]      latest responses as image cards
 *   [atw_series_cards]                     one card per research series
 *   [atw_feature category="publications"]  Analysis & Commentary
 *   [atw_satire_card]                      the latest satire item
 *   [atw_image_credits]                    authors and licenses of Commons photos
 *
 * Only headlines are links. Images are decorative (empty alt) because the
 * linked headline beside them already names the item.
 */
final class Home
{
	/** @var list<int> posts already shown on this page, so blocks don't repeat each other */
	private static array $shown = array();

	public static function register(): void
	{
		add_shortcode( 'atw_homepage', array( self::class, 'homepage' ) );
		add_shortcode( 'atw_lead', array( self::class, 'lead' ) );
		add_shortcode( 'atw_cards', array( self::class, 'cards' ) );
		add_shortcode( 'atw_series_cards', array( self::class, 'seriesCards' ) );
		add_shortcode( 'atw_feature', array( self::class, 'feature' ) );
		add_shortcode( 'atw_satire_card', array( self::class, 'satireCard' ) );
		add_shortcode( 'atw_image_credits', array( self::class, 'imageCredits' ) );
	}

	public static function homepage(): string
	{
		self::$shown = array();
		$main = self::lead()
			. self::block( __( 'Latest Responses', 'atw-core' ), self::cards( array( 'limit' => '4' ) ), self::archiveUrl( ContentTypes::CLAIM ), __( 'All responses', 'atw-core' ) )
			. self::block( __( 'Research Series', 'atw-core' ), self::seriesCards(), '', '' )
			. self::block( __( 'Analysis & Commentary', 'atw-core' ), self::feature(), self::categoryUrl( 'publications' ), __( 'All analysis', 'atw-core' ) )
			. Cues::updates( array( 'limit' => '5' ) )
			. self::satireCard();
		$side = Cues::latest( array( 'limit' => '5' ), self::$shown )
			. Cues::startHere()
			. Cues::subjectIndex();

		return '<div class="atw-home">'
			. Cues::topicPills()
			. '<div class="atw-home__grid"><div class="atw-home__main">' . $main . '</div>'
			. '<aside class="atw-home__side" aria-label="' . esc_attr__( 'More from A True Word', 'atw-core' ) . '">' . $side . '</aside></div></div>';
	}

	/** The newest sticky post, else the newest response or publication (never satire). */
	public static function lead(): string
	{
		$sticky = array_map( 'intval', (array) get_option( 'sticky_posts', array() ) );
		$post   = null;
		if ( $sticky !== array() ) {
			$found = self::query( array( 'post_type' => array( 'post', ContentTypes::CLAIM ), 'post__in' => $sticky, 'posts_per_page' => 1 ) );
			$post  = $found[0] ?? null;
		}
		$post ??= self::query( array( 'post_type' => array( 'post', ContentTypes::CLAIM, ContentTypes::PAPER ), 'posts_per_page' => 1 ) )[0] ?? null;
		if ( ! $post instanceof \WP_Post ) {
			return '';
		}
		self::$shown[] = $post->ID;

		$excerpt = has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 40 );
		ob_start();
		?>
		<article class="atw-lead">
			<?php echo self::figure( $post, 'atw-wide', 'atw-lead__media', true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
			<div class="atw-lead__body">
				<?php echo self::meta( $post ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				<h2 class="atw-lead__title no-toc"><a href="<?php echo esc_url( (string) get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></h2>
				<?php if ( $excerpt !== '' ) : ?><p class="atw-lead__excerpt"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
				<p class="atw-lead__byline"><?php echo esc_html( Settings::text( 'public_author' ) ); ?> · <time datetime="<?php echo esc_attr( (string) get_the_date( 'Y-m-d', $post ) ); ?>"><?php echo esc_html( (string) get_the_date( '', $post ) ); ?></time></p>
			</div>
		</article>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Image cards. Defaults to claims and Critical Responses posts together.
	 *
	 * @param array<string, string>|string $atts
	 */
	public static function cards( array|string $atts = array() ): string
	{
		$atts  = shortcode_atts( array( 'limit' => '4', 'columns' => '2', 'category' => '', 'post_type' => '' ), (array) $atts, 'atw_cards' );
		$limit = max( 1, min( 12, absint( $atts['limit'] ) ) );
		if ( $atts['post_type'] !== '' || $atts['category'] !== '' ) {
			$args = array( 'posts_per_page' => $limit, 'post_type' => $atts['post_type'] !== '' ? array_map( 'sanitize_key', explode( ',', $atts['post_type'] ) ) : array( 'post' ) );
			if ( $atts['category'] !== '' ) {
				$args['category_name'] = sanitize_title( $atts['category'] );
			}
			$posts = self::query( $args );
		} else {
			$claims    = self::query( array( 'post_type' => ContentTypes::CLAIM, 'posts_per_page' => $limit ) );
			$responses = self::query( array( 'post_type' => 'post', 'category_name' => 'critical-responses', 'posts_per_page' => $limit ) );
			$posts     = array_merge( $claims, $responses );
			usort( $posts, static fn ( \WP_Post $a, \WP_Post $b ): int => strcmp( $b->post_date_gmt, $a->post_date_gmt ) );
			$posts = array_slice( $posts, 0, $limit );
		}
		if ( $posts === array() ) {
			return '';
		}
		$columns = max( 1, min( 4, absint( $atts['columns'] ) ) );
		$out     = '<div class="atw-cq"><div class="atw-cards" style="--atw-cards-columns:' . $columns . '">';
		foreach ( $posts as $post ) {
			self::$shown[] = $post->ID;
			$series        = self::firstTerm( $post->ID, ContentTypes::TAX_SERIES );
			$out          .= '<article class="atw-card">'
				. self::figure( $post, 'atw-card', 'atw-card__media', false )
				. '<div class="atw-card__body">' . self::meta( $post )
				. '<h3 class="atw-card__title no-toc"><a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h3>'
				. '<p class="atw-card__foot">' . ( $series instanceof \WP_Term ? esc_html( $series->name ) . ' · ' : '' )
				. '<time datetime="' . esc_attr( (string) get_the_date( 'Y-m-d', $post ) ) . '">' . esc_html( (string) get_the_date( '', $post ) ) . '</time></p>'
				. '</div></article>';
		}
		return $out . '</div></div>';
	}

	/** One card per research series, with its image band and description. Satire's series is left out. */
	public static function seriesCards(): string
	{
		$terms = get_terms( array( 'taxonomy' => ContentTypes::TAX_SERIES, 'hide_empty' => false, 'exclude' => self::satireSeriesIds() ) );
		if ( ! is_array( $terms ) || $terms === array() ) {
			return '';
		}
		$fallbacks = get_option( 'atw_fallback_images', array() );
		$fallbacks = is_array( $fallbacks ) ? $fallbacks : array();
		$out       = '<div class="atw-series">';
		foreach ( $terms as $term ) {
			$image_id = (int) ( $fallbacks[ $term->slug ] ?? $fallbacks['default'] ?? 0 );
			$link     = get_term_link( $term );
			$out     .= '<article class="atw-series__card">'
				. ( $image_id > 0 ? '<div class="atw-series__media">' . wp_get_attachment_image( $image_id, 'atw-card', false, array( 'alt' => '', 'loading' => 'lazy' ) ) . '</div>' : '' )
				. '<div class="atw-series__body"><h3 class="atw-series__name no-toc">'
				. ( is_string( $link ) && $term->count > 0 ? '<a href="' . esc_url( $link ) . '">' . esc_html( $term->name ) . '</a>' : esc_html( $term->name ) )
				. '</h3>'
				. ( $term->description !== '' ? '<p class="atw-series__desc">' . esc_html( $term->description ) . '</p>' : '' )
				. ( $term->count > 0 ? '<p class="atw-series__count">' . esc_html( sprintf( /* translators: %d: number of items */ _n( '%d item', '%d items', $term->count, 'atw-core' ), $term->count ) ) . '</p>' : '' )
				. '</div></article>';
		}
		return $out . '</div>';
	}

	/**
	 * The newest item in a category with a landscape image, plus a short list of the next few.
	 *
	 * @param array<string, string>|string $atts
	 */
	public static function feature( array|string $atts = array() ): string
	{
		$atts  = shortcode_atts( array( 'category' => 'publications', 'limit' => '4' ), (array) $atts, 'atw_feature' );
		$posts = self::query( array( 'post_type' => array( 'post', ContentTypes::PAPER ), 'category_name' => sanitize_title( $atts['category'] ), 'posts_per_page' => max( 1, min( 8, absint( $atts['limit'] ) ) ) ) );
		if ( $posts === array() ) {
			return '';
		}
		$first = array_shift( $posts );
		self::$shown[] = $first->ID;
		$out = '<div class="atw-cq"><div class="atw-feature"><article class="atw-feature__main">'
			. self::figure( $first, 'atw-card', 'atw-feature__media', false )
			. '<div>' . self::meta( $first )
			. '<h3 class="atw-feature__title no-toc"><a href="' . esc_url( (string) get_permalink( $first ) ) . '">' . esc_html( get_the_title( $first ) ) . '</a></h3>'
			. ( has_excerpt( $first ) ? '<p class="atw-feature__excerpt">' . esc_html( get_the_excerpt( $first ) ) . '</p>' : '' )
			. '<p class="atw-card__foot">' . esc_html( Settings::text( 'public_author' ) ) . '</p></div></article>';
		if ( $posts !== array() ) {
			$out .= '<ul class="atw-feature__list">';
			foreach ( $posts as $post ) {
				self::$shown[] = $post->ID;
				$out .= '<li><a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a>'
					. '<time datetime="' . esc_attr( (string) get_the_date( 'Y-m-d', $post ) ) . '">' . esc_html( (string) get_the_date( '', $post ) ) . '</time></li>';
			}
			$out .= '</ul>';
		}
		return $out . '</div></div>';
	}

	/** The newest satire item, carrying its one SATIRE label. */
	public static function satireCard(): string
	{
		$slug  = Settings::text( 'satire_category' );
		$posts = self::query( array( 'post_type' => 'post', 'category_name' => $slug !== '' ? $slug : 'satire', 'posts_per_page' => 1 ) );
		$post  = $posts[0] ?? null;
		if ( ! $post instanceof \WP_Post ) {
			return '';
		}
		return '<div class="atw-cq"><section class="atw-satire-card" aria-labelledby="atw-satire-card-title">'
			. self::figure( $post, 'atw-card', 'atw-satire-card__media', false )
			. '<div class="atw-satire-card__body"><p class="atw-kicker">' . esc_html__( 'From the Basement', 'atw-core' ) . ' <span class="atw-satire-label">' . esc_html( Microcopy::get( 'satire_label' ) ) . '</span></p>'
			. '<h2 class="atw-satire-card__title no-toc" id="atw-satire-card-title"><a href="' . esc_url( (string) get_permalink( $post ) ) . '">' . esc_html( get_the_title( $post ) ) . '</a></h2>'
			. ( has_excerpt( $post ) ? '<p>' . esc_html( get_the_excerpt( $post ) ) . '</p>' : '' )
			. '</div></section></div>';
	}

	/** Every Commons photo in use, with author, license and source page (their licenses require it). */
	public static function imageCredits(): string
	{
		$attachments = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 200, 'meta_key' => '_commons_image_dl' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one page, rarely viewed.
		if ( $attachments === array() ) {
			return '<p>' . esc_html__( 'No Commons photographs are in use yet.', 'atw-core' ) . '</p>';
		}
		$out = '<ul class="atw-credits">';
		foreach ( $attachments as $attachment ) {
			$meta = get_post_meta( $attachment->ID, '_commons_image_dl', true );
			if ( ! is_array( $meta ) ) {
				continue;
			}
			$out .= '<li>' . wp_get_attachment_image( $attachment->ID, 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) )
				. '<div><strong>' . esc_html( (string) preg_replace( '/^File:/', '', (string) ( $meta['title'] ?? $attachment->post_title ) ) ) . '</strong><br>'
				. esc_html( self::credit( $attachment->ID ) );
			if ( ! empty( $meta['description_url'] ) ) {
				$out .= '<br><a href="' . esc_url( (string) $meta['description_url'] ) . '">' . esc_html__( 'Source on Wikimedia Commons', 'atw-core' ) . '</a>';
			}
			if ( ! empty( $meta['license_url'] ) ) {
				$out .= ' · <a href="' . esc_url( (string) $meta['license_url'] ) . '">' . esc_html__( 'License', 'atw-core' ) . '</a>';
			}
			$out .= '</div></li>';
		}
		return $out . '</ul>';
	}

	/** "Photo: Author / License" for a Commons image, '' for anything else. */
	public static function credit( int $attachment_id ): string
	{
		$meta = get_post_meta( $attachment_id, '_commons_image_dl', true );
		if ( ! is_array( $meta ) ) {
			return '';
		}
		$parts = array_filter( array( trim( wp_strip_all_tags( (string) ( $meta['author'] ?? '' ) ) ), trim( (string) ( $meta['license'] ?? '' ) ) ) );
		return $parts === array() ? '' : sprintf( /* translators: %s: author and license */ __( 'Photo: %s', 'atw-core' ), implode( ' / ', $parts ) );
	}

	private static function figure( \WP_Post $post, string $size, string $class, bool $with_credit ): string
	{
		$image_id = (int) get_post_thumbnail_id( $post );
		if ( $image_id === 0 ) {
			return '';
		}
		$credit = $with_credit ? self::credit( $image_id ) : '';
		return '<figure class="' . esc_attr( $class ) . '">'
			. wp_get_attachment_image( $image_id, $size, false, array( 'alt' => '', 'loading' => $with_credit ? 'eager' : 'lazy', 'sizes' => $with_credit ? '(min-width: 1024px) 760px, 100vw' : '(min-width: 1024px) 380px, 100vw' ) )
			. ( $credit !== '' ? '<figcaption class="atw-credit">' . esc_html( $credit ) . '</figcaption>' : '' )
			. '</figure>';
	}

	/** Claim ID and finding for claims, the section name for everything else. */
	private static function meta( \WP_Post $post ): string
	{
		if ( $post->post_type === ContentTypes::CLAIM ) {
			$ref = ReferenceId::get( $post->ID );
			return '<p class="atw-card__meta">' . ( $ref !== '' ? '<span class="atw-claim__ref">' . esc_html( $ref ) . '</span> ' : '' )
				. ClaimRenderer::findingBadge( Finding::forPost( $post->ID ) ) . '</p>';
		}
		$term = self::firstTerm( $post->ID, 'category' );
		return $term instanceof \WP_Term ? '<p class="atw-card__meta"><span class="atw-kicker">' . esc_html( $term->name ) . '</span></p>' : '';
	}

	/**
	 * Published items, newest first, skipping what this page already showed and satire
	 * (satire appears only in its own clearly labeled block).
	 *
	 * @param array<string, mixed> $args
	 * @return list<\WP_Post>
	 */
	private static function query( array $args ): array
	{
		$satire = get_category_by_slug( Settings::text( 'satire_category' ) !== '' ? Settings::text( 'satire_category' ) : 'satire' );
		$is_satire_query = $satire instanceof \WP_Term && isset( $args['category_name'] ) && $args['category_name'] === $satire->slug;
		$args += array(
			'post_status'         => 'publish',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'post__not_in'        => self::$shown,
		);
		if ( $satire instanceof \WP_Term && ! $is_satire_query ) {
			$children = get_term_children( $satire->term_id, 'category' );
			$args['category__not_in'] = array_merge( array( $satire->term_id ), is_array( $children ) ? array_map( 'intval', $children ) : array() );
		}
		// Satire can also be marked per post, which the query cannot see, so ask for a few
		// extra items and cut back to the requested number after filtering.
		$limit = (int) ( $args['posts_per_page'] ?? 10 );
		$args['posts_per_page'] = $limit + 10;
		$query = new \WP_Query( $args );
		/** @var list<\WP_Post> $posts */
		$posts = array_values( array_filter( $query->posts, static fn ( mixed $p ): bool => $p instanceof \WP_Post && ( $is_satire_query || ! Satire::isSatire( $p->ID ) ) ) );
		return array_slice( $posts, 0, max( 1, $limit ) );
	}

	private static function block( string $title, string $body, string $url, string $link_text ): string
	{
		if ( $body === '' ) {
			return '';
		}
		$atts = array( 'title' => $title );
		if ( $url !== '' ) {
			$atts['url']       = $url;
			$atts['link_text'] = $link_text;
		}
		return '<section class="atw-home__section">' . Cues::sectionHeading( $atts ) . $body . '</section>';
	}

	private static function firstTerm( int $post_id, string $taxonomy ): ?\WP_Term
	{
		$terms = get_the_terms( $post_id, $taxonomy );
		return is_array( $terms ) && $terms !== array() ? $terms[0] : null;
	}

	/** @return list<int> */
	private static function satireSeriesIds(): array
	{
		$term = get_term_by( 'slug', 'the-basement-dispatch', ContentTypes::TAX_SERIES );
		return $term instanceof \WP_Term ? array( $term->term_id ) : array();
	}

	private static function archiveUrl( string $type ): string
	{
		$url = get_post_type_archive_link( $type );
		return is_string( $url ) ? $url : '';
	}

	private static function categoryUrl( string $slug ): string
	{
		$term = get_category_by_slug( $slug );
		$url  = $term instanceof \WP_Term ? get_category_link( $term ) : '';
		return is_string( $url ) ? $url : '';
	}
}
