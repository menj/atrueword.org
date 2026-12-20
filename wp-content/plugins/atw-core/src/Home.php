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
		$lead = self::lead();
		$main = self::block( __( 'Latest Responses', 'atw-core' ), self::cards( array( 'limit' => '6' ) ), self::archiveUrl( ContentTypes::CLAIM ), __( 'All responses', 'atw-core' ) )
			. self::block( __( 'Analysis & Commentary', 'atw-core' ), self::feature(), self::categoryUrl( 'publications' ), __( 'All commentary', 'atw-core' ) )
			. Cues::updates( array( 'limit' => '3' ) );
		$side = Cues::latest( array( 'limit' => '5' ), self::$shown )
			. Cues::startHere()
			. Cues::subjectIndex( array( 'title' => __( 'Browse by Subject', 'atw-core' ) ) );
		$series = self::seriesCards();
		$watch  = self::organizationWatch();
		$satire = self::satireCard();

		return '<div class="atw-home">'
			. self::hero()
			. self::stats()
			. self::principles()
			. ( $lead !== '' ? '<div class="atw-home__lead">' . $lead . self::findingsLegend() . '</div>' : '' )
			. '<div class="atw-home__grid"><div class="atw-home__main">' . $main . '</div>'
			. '<aside class="atw-home__side" aria-label="' . esc_attr__( 'More from A True Word', 'atw-core' ) . '">' . $side . '</aside></div>'
			. ( $series !== '' ? '<section class="atw-home__band">' . self::kickerHeading( __( 'Series', 'atw-core' ) ) . $series . '</section>' : '' )
			. ( $watch . $satire !== '' ? '<div class="atw-home__band atw-home__pair">' . $watch . $satire . '</div>' : '' )
			. '</div>';
	}

	/**
	 * The full-width opening band: the site's promise, a claim search and the
	 * methodology link. The front page's featured image, when set, shows behind it.
	 */
	public static function hero(): string
	{
		$front    = (int) get_option( 'page_on_front' );
		$image_id = $front > 0 ? (int) get_post_thumbnail_id( $front ) : 0;
		$image    = $image_id > 0 ? wp_get_attachment_image_url( $image_id, 'atw-wide' ) : false;
		$credit   = $image_id > 0 ? self::credit( $image_id ) : '';
		$method   = self::pageUrl( 'about-us/our-methodology' );
		ob_start();
		?>
		<section class="atw-hero<?php echo $image ? ' atw-hero--photo' : ''; ?>"<?php echo $image ? ' style="--atw-hero-image:url(' . esc_url( $image ) . ')"' : ''; ?>>
			<div class="atw-hero__inner">
				<div class="atw-hero__text">
					<p class="atw-hero__kicker"><?php esc_html_e( 'Independent research · Primary sources · Public corrections', 'atw-core' ); ?></p>
					<h2 class="atw-hero__title no-toc"><?php esc_html_e( 'Our identities are anonymous.', 'atw-core' ); ?><br><?php esc_html_e( 'Our evidence is not.', 'atw-core' ); ?></h2>
					<p class="atw-hero__sub"><?php esc_html_e( 'We read the original texts. We examine the footnotes. We investigate the historical record. We publish our evidence.', 'atw-core' ); ?></p>
				</div>
				<div class="atw-hero__actions">
					<form class="atw-hero__search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
						<label class="screen-reader-text" for="atw-hero-s"><?php esc_html_e( 'Search claims', 'atw-core' ); ?></label>
						<input id="atw-hero-s" type="search" name="s" placeholder="<?php esc_attr_e( 'Search claims, e.g. ATW-CSPII-0001', 'atw-core' ); ?>">
						<button type="submit"><?php esc_html_e( 'Search', 'atw-core' ); ?></button>
					</form>
					<?php if ( $method !== '' ) : ?>
						<a class="atw-hero__link" href="<?php echo esc_url( $method ); ?>"><?php esc_html_e( 'Read our methodology', 'atw-core' ); ?> <span aria-hidden="true">→</span></a>
					<?php endif; ?>
				</div>
			</div>
			<?php if ( $credit !== '' ) : ?><p class="atw-hero__credit"><?php echo esc_html( $credit ); ?></p><?php endif; ?>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Live counts of published records only. Nothing is estimated or rounded up;
	 * the strip is left out until there is something to count.
	 */
	public static function stats(): string
	{
		$claims = (int) ( wp_count_posts( ContentTypes::CLAIM )->publish ?? 0 );
		$orgs   = (int) ( wp_count_posts( ContentTypes::ORGANISATION )->publish ?? 0 );
		if ( $claims === 0 && $orgs === 0 ) {
			return '';
		}
		$audits = get_category_by_slug( 'translation-audits' );
		$cells  = array(
			array( $claims, __( 'claims documented', 'atw-core' ), false ),
			array( $orgs, __( 'organization dossiers', 'atw-core' ), false ),
			array( $audits instanceof \WP_Term ? (int) $audits->count : 0, __( 'translation audits', 'atw-core' ), false ),
			array( count( RevisionLog::allEntries() ), __( 'corrections published, all public', 'atw-core' ), true ),
		);
		$out = '<ul class="atw-stats">';
		foreach ( $cells as [ $count, $label, $is_correction ] ) {
			$out .= '<li><strong' . ( $is_correction ? ' class="atw-stats__red"' : '' ) . '>' . esc_html( number_format_i18n( $count ) ) . '</strong><span>' . esc_html( $label ) . '</span></li>';
		}
		return $out . '</ul>';
	}

	/** Truth, Knowledge, Justice: the three principles from the charter mock-up. */
	public static function principles(): string
	{
		$items = array(
			array( 'الحق', __( 'Truth', 'atw-core' ), __( 'We publish what the evidence shows, including when it is inconvenient.', 'atw-core' ) ),
			array( 'العلم', __( 'Knowledge', 'atw-core' ), __( 'We read the primary sources, in their original languages, before we write a word.', 'atw-core' ) ),
			array( 'العدل', __( 'Justice', 'atw-core' ), __( 'We judge claims, never people, and offer every source a right of reply.', 'atw-core' ) ),
		);
		$out = '<section class="atw-principles">' . self::kickerHeading( __( 'Our Principles', 'atw-core' ) ) . '<div class="atw-principles__grid">';
		foreach ( $items as [ $arabic, $name, $text ] ) {
			$out .= '<div class="atw-principle"><p class="atw-principle__ar" lang="ar" dir="rtl">' . esc_html( $arabic ) . '</p><h3 class="atw-principle__name no-toc">' . esc_html( $name ) . '</h3><p>' . esc_html( $text ) . '</p></div>';
		}
		return $out . '</div></section>';
	}

	/** What each finding means, as the badges readers will meet on every response. */
	public static function findingsLegend(): string
	{
		$out = '<aside class="atw-legend" aria-labelledby="atw-legend-title"><h2 class="atw-legend__title no-toc" id="atw-legend-title">' . esc_html__( 'Findings, explained', 'atw-core' ) . '</h2>'
			. '<p>' . esc_html__( 'Every response grades one specific claim, never a whole organization or person.', 'atw-core' ) . '</p><p class="atw-legend__badges">';
		foreach ( Finding::cases() as $finding ) {
			$out .= ClaimRenderer::findingBadge( $finding ) . ' ';
		}
		$method = self::pageUrl( 'about-us/our-methodology' );
		return $out . '</p>' . ( $method !== '' ? '<a class="atw-legend__more" href="' . esc_url( $method ) . '">' . esc_html__( 'How we grade claims', 'atw-core' ) . ' <span aria-hidden="true">→</span></a>' : '' ) . '</aside>';
	}

	/** Published dossiers with the number of published claims answered from each. */
	public static function organizationWatch(): string
	{
		$orgs = get_posts( array( 'post_type' => ContentTypes::ORGANISATION, 'post_status' => 'publish', 'posts_per_page' => 8, 'orderby' => 'title', 'order' => 'ASC' ) );
		if ( $orgs === array() ) {
			return '';
		}
		$out = '<section class="atw-watch">' . self::kickerHeading( __( 'Organization Watch', 'atw-core' ) ) . '<ul class="atw-watch__list">';
		foreach ( $orgs as $org ) {
			$total = array_sum( DossierStats::counts( 'organisation_id', $org->ID ) );
			$out  .= '<li><a href="' . esc_url( (string) get_permalink( $org ) ) . '">' . esc_html( get_the_title( $org ) ) . '</a><span>'
				. esc_html( sprintf( /* translators: %d: number of claims */ _n( '%d claim', '%d claims', $total, 'atw-core' ), $total ) ) . '</span></li>';
		}
		$all = self::pageUrl( 'organization-watch' );
		return $out . '</ul>' . ( $all !== '' ? '<a class="atw-watch__more" href="' . esc_url( $all ) . '">' . esc_html__( 'All dossiers', 'atw-core' ) . ' <span aria-hidden="true">→</span></a>' : '' ) . '</section>';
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

	private static function kickerHeading( string $title ): string
	{
		return '<h2 class="atw-kicker-heading no-toc">' . esc_html( $title ) . '</h2>';
	}

	/** The address of a published page, or '' so no link leads to a draft. */
	private static function pageUrl( string $path ): string
	{
		$page = get_page_by_path( $path );
		return $page instanceof \WP_Post && $page->post_status === 'publish' ? (string) get_permalink( $page ) : '';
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
