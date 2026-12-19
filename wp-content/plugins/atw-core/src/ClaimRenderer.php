<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Adds the structured record around a claim's analysis, and the dossier panel
 * to organisation and commentator pages. Hooked on the_content so it appears
 * in whatever single-post template the theme uses.
 */
final class ClaimRenderer
{
	private static bool $rendering = false;

	public static function register(): void
	{
		add_filter( 'the_content', array( self::class, 'filterContent' ), 20 );
	}

	public static function filterContent( string $content ): string
	{
		if ( self::$rendering || ! self::isMainSingular() ) {
			return $content;
		}
		self::$rendering = true;
		$post_id = (int) get_the_ID();

		$content = match ( get_post_type( $post_id ) ) {
			ContentTypes::CLAIM        => self::claim( $post_id, $content ),
			ContentTypes::ORGANISATION => self::dossier( $post_id, 'organisation_id', $content, self::verificationNotice( $post_id ) . self::organisationFacts( $post_id ) ),
			ContentTypes::COMMENTATOR  => self::dossier( $post_id, 'commentator_id', $content, '' ),
			ContentTypes::PAPER        => self::paperHeader( $post_id ) . $content . self::revisionHistory( $post_id ),
			default                    => $content . self::revisionHistory( $post_id ),
		};

		self::$rendering = false;
		return $content;
	}

	/**
	 * True only for the queried item itself, not for related-post widgets,
	 * excerpts or feeds. Does not rely on in_the_loop(), because page builders
	 * (tagDiv Composer, Elementor) often render content outside the main loop.
	 */
	public static function isMainSingular(): bool
	{
		if ( is_admin() || is_feed() || doing_filter( 'get_the_excerpt' ) || ! is_singular() ) {
			return false;
		}
		return (int) get_the_ID() === (int) get_queried_object_id();
	}

	/**
	 * The claim as a research report: header strip, the claim under review, key
	 * takeaways, numbered chapters with a sidebar chapter list, collapsible
	 * references, revision history, right of reply, "Prepared by" and a
	 * "More in [series]" band. Chapters without content are left out and the
	 * rest renumbered, so an unfinished record never shows empty headings.
	 */
	public static function claim( int $post_id, string $analysis ): string
	{
		$f       = static fn ( string $key ): string => ClaimFields::get( $post_id, $key );
		$finding = Finding::forPost( $post_id );
		$org_id  = (int) $f( 'organisation_id' );
		$comm_id = (int) $f( 'commentator_id' );
		$ref     = ReferenceId::get( $post_id );
		$series  = self::primaryTerm( $post_id, ContentTypes::TAX_SERIES );

		$chapters = array();
		if ( $f( 'arabic_text' ) !== '' || $f( 'translation' ) !== '' ) {
			$chapters['text'] = __( 'The text and its translation', 'atw-core' );
		}
		if ( trim( $f( 'primary_evidence' ) ) !== '' ) {
			$chapters['evidence'] = __( 'Primary evidence', 'atw-core' );
		}
		$chapters['analysis'] = __( 'Analysis', 'atw-core' );
		if ( $finding !== null ) {
			$chapters['finding'] = __( 'Finding', 'atw-core' );
		}
		$notes = Endnotes::render( $post_id, 'h3' );
		if ( $notes !== '' || trim( $f( 'references' ) ) !== '' ) {
			$chapters['references'] = __( 'References', 'atw-core' );
		}
		$revisions = self::revisionHistory( $post_id, false );
		if ( $revisions !== '' ) {
			$chapters['revisions'] = __( 'Revision history', 'atw-core' );
		}
		$anchor = static fn ( string $key ): string => 'atw-ch-' . $key;
		$number = static fn ( string $key ): int => (int) array_search( $key, array_keys( $chapters ), true ) + 1;
		$heading = static function ( string $key ) use ( $chapters, $anchor, $number ): void {
			printf( '<h2 class="atw-report__chapter" id="%1$s"><span class="atw-report__num">%2$d.</span> %3$s</h2>', esc_attr( $anchor( $key ) ), (int) $number( $key ), esc_html( $chapters[ $key ] ) );
		};

		ob_start();
		?>
		<div class="atw-claim atw-report">
			<div class="atw-report__meta">
				<?php if ( $ref !== '' ) : ?>
					<span class="atw-claim__ref"><?php echo esc_html( $ref ); ?></span>
				<?php endif; ?>
				<?php echo self::findingBadge( $finding ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				<span class="atw-report__dates">
					<?php if ( $series !== null ) : ?>
						<span><?php echo esc_html( $series->name ); ?></span>
					<?php endif; ?>
					<span><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Published %s', 'atw-core' ), get_the_date( '', $post_id ) ) ); ?></span>
					<?php if ( get_the_modified_date( 'Y-m-d', $post_id ) !== get_the_date( 'Y-m-d', $post_id ) ) : ?>
						<span><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Revised %s', 'atw-core' ), get_the_modified_date( '', $post_id ) ) ); ?></span>
					<?php endif; ?>
				</span>
			</div>
			<p class="atw-report__byline"><?php echo esc_html( sprintf( /* translators: %s: public author name */ __( 'By %s', 'atw-core' ), Settings::text( 'public_author' ) ) ); ?></p>

			<div class="atw-report__layout">
				<div class="atw-report__body">
					<?php if ( $f( 'original_claim' ) !== '' ) : ?>
						<section class="atw-report__claim" aria-label="<?php esc_attr_e( 'The claim under review', 'atw-core' ); ?>">
							<p class="atw-kicker"><?php esc_html_e( 'The claim under review', 'atw-core' ); ?></p>
							<blockquote class="atw-claim__quote"<?php echo $f( 'source_url' ) !== '' ? ' cite="' . esc_url( $f( 'source_url' ) ) . '"' : ''; ?>>
								<?php echo wp_kses_post( wpautop( esc_html( $f( 'original_claim' ) ) ) ); ?>
							</blockquote>
							<p class="atw-claim__source">
								<?php if ( $org_id > 0 && get_post_status( $org_id ) === 'publish' ) : ?>
									<span><?php esc_html_e( 'Source:', 'atw-core' ); ?> <a href="<?php echo esc_url( (string) get_permalink( $org_id ) ); ?>"><?php echo esc_html( get_the_title( $org_id ) ); ?></a></span>
								<?php endif; ?>
								<?php if ( $comm_id > 0 && get_post_status( $comm_id ) === 'publish' ) : ?>
									<span><?php esc_html_e( 'Author of claim:', 'atw-core' ); ?> <a href="<?php echo esc_url( (string) get_permalink( $comm_id ) ); ?>"><?php echo esc_html( get_the_title( $comm_id ) ); ?></a></span>
								<?php endif; ?>
								<?php if ( Dates::format( $f( 'publication_date' ) ) !== '' ) : ?>
									<span><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Published %s', 'atw-core' ), Dates::format( $f( 'publication_date' ) ) ) ); ?></span>
								<?php endif; ?>
								<?php if ( $f( 'source_url' ) !== '' ) : ?>
									<a href="<?php echo esc_url( $f( 'source_url' ) ); ?>" rel="nofollow noopener" target="_blank"><?php esc_html_e( 'Original page', 'atw-core' ); ?></a>
								<?php endif; ?>
								<?php if ( $f( 'archived_source' ) !== '' ) : ?>
									<a href="<?php echo esc_url( $f( 'archived_source' ) ); ?>" rel="nofollow noopener" target="_blank"><?php esc_html_e( 'Archived copy', 'atw-core' ); ?></a>
								<?php endif; ?>
							</p>
						</section>
					<?php endif; ?>

					<?php echo self::takeaways( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>

					<?php if ( isset( $chapters['text'] ) ) : ?>
						<section class="atw-compare">
							<?php $heading( 'text' ); ?>
							<div class="atw-compare__grid">
								<?php if ( $f( 'arabic_text' ) !== '' ) : ?>
									<div class="atw-compare__ar" lang="ar" dir="rtl"><?php echo wp_kses_post( wpautop( esc_html( $f( 'arabic_text' ) ) ) ); ?></div>
								<?php endif; ?>
								<?php if ( $f( 'translation' ) !== '' ) : ?>
									<div class="atw-compare__en"><?php echo wp_kses_post( wpautop( esc_html( $f( 'translation' ) ) ) ); ?></div>
								<?php endif; ?>
							</div>
						</section>
					<?php endif; ?>

					<?php if ( isset( $chapters['evidence'] ) ) : ?>
						<section>
							<?php $heading( 'evidence' ); ?>
							<?php echo wp_kses_post( wpautop( $f( 'primary_evidence' ) ) ); ?>
						</section>
					<?php endif; ?>

					<section class="atw-claim__analysis">
						<?php $heading( 'analysis' ); ?>
						<?php echo $analysis; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already filtered post content. ?>
						<?php if ( trim( $f( 'counterarguments' ) ) !== '' ) : ?>
							<aside class="atw-report__box">
								<h3><?php esc_html_e( 'Strongest counterarguments', 'atw-core' ); ?></h3>
								<?php echo wp_kses_post( wpautop( $f( 'counterarguments' ) ) ); ?>
							</aside>
						<?php endif; ?>
					</section>

					<?php if ( isset( $chapters['finding'] ) ) : ?>
						<section class="atw-claim__finding">
							<?php $heading( 'finding' ); ?>
							<p><?php echo self::findingBadge( $finding ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></p>
							<p class="atw-note"><?php esc_html_e( 'This finding applies to the specific claim quoted above. It is not a finding about any organization or person.', 'atw-core' ); ?></p>
						</section>
					<?php endif; ?>

					<?php if ( isset( $chapters['references'] ) ) : ?>
						<section>
							<?php $heading( 'references' ); ?>
							<details class="atw-report__refs" open>
								<summary><?php esc_html_e( 'Show or hide references', 'atw-core' ); ?></summary>
								<?php echo $notes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
								<?php echo trim( $f( 'references' ) ) !== '' ? wp_kses_post( wpautop( $f( 'references' ) ) ) : ''; ?>
							</details>
						</section>
					<?php endif; ?>

					<?php if ( isset( $chapters['revisions'] ) ) : ?>
						<section>
							<?php $heading( 'revisions' ); ?>
							<?php echo $revisions; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
						</section>
					<?php endif; ?>

					<section class="atw-report__reply">
						<p><strong><?php esc_html_e( 'Right of reply.', 'atw-core' ); ?></strong> <?php esc_html_e( 'The author or organization concerned may respond. Any reply we receive is published here in full or fairly summarized.', 'atw-core' ); ?> <a href="<?php echo esc_url( home_url( '/transparency/right-of-reply/' ) ); ?>"><?php esc_html_e( 'Request a correction or reply', 'atw-core' ); ?></a></p>
					</section>

					<footer class="atw-report__prepared">
						<span class="atw-mark" lang="ar" dir="rtl" aria-hidden="true">كلمة حق</span>
						<div>
							<p class="atw-kicker"><?php esc_html_e( 'Prepared by', 'atw-core' ); ?></p>
							<p class="atw-report__desk"><?php echo esc_html( Settings::text( 'public_author' ) ); ?></p>
							<?php if ( $series !== null ) : ?>
								<p class="atw-report__unit"><?php echo esc_html( $series->name ); ?></p>
							<?php endif; ?>
						</div>
					</footer>
				</div>

				<aside class="atw-report__aside">
					<nav class="atw-report__toc" aria-label="<?php esc_attr_e( 'In this response', 'atw-core' ); ?>">
						<p class="atw-kicker"><?php esc_html_e( 'In this response', 'atw-core' ); ?></p>
						<ol>
							<?php foreach ( $chapters as $key => $label ) : ?>
								<li><a href="#<?php echo esc_attr( $anchor( $key ) ); ?>"><?php echo esc_html( $number( $key ) . '. ' . $label ); ?></a></li>
							<?php endforeach; ?>
						</ol>
					</nav>
					<?php echo Citation::box( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
					<?php if ( $org_id > 0 && get_post_status( $org_id ) === 'publish' ) : ?>
						<div class="atw-report__dossier">
							<p class="atw-kicker"><?php esc_html_e( 'More on this claim’s source', 'atw-core' ); ?></p>
							<a href="<?php echo esc_url( (string) get_permalink( $org_id ) ); ?>"><?php echo esc_html( sprintf( /* translators: %s: organization abbreviation or name */ __( '%s dossier', 'atw-core' ), OrganisationFields::abbreviation( $org_id ) !== '' ? OrganisationFields::abbreviation( $org_id ) : get_the_title( $org_id ) ) ); ?> <span aria-hidden="true">→</span></a>
						</div>
					<?php endif; ?>
				</aside>
			</div>
		</div>
		<?php echo self::moreInSeries( $post_id, $series ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
		<?php
		return (string) ob_get_clean();
	}

	/** Key takeaways (one per line, at most three), or the excerpt as a short answer. */
	private static function takeaways( int $post_id ): string
	{
		$lines = array_values( array_filter( array_map( 'trim', explode( "\n", ClaimFields::get( $post_id, 'key_takeaways' ) ) ) ) );
		if ( $lines !== array() ) {
			$items = '';
			foreach ( array_slice( $lines, 0, 3 ) as $line ) {
				$items .= '<li>' . esc_html( $line ) . '</li>';
			}
			return '<section class="atw-report__takeaways"><h2 class="no-toc">' . esc_html__( 'Key takeaways', 'atw-core' ) . '</h2><ul>' . $items . '</ul></section>';
		}
		if ( has_excerpt( $post_id ) ) {
			return '<section class="atw-report__takeaways"><h2 class="no-toc">' . esc_html__( 'Short answer', 'atw-core' ) . '</h2>' . wp_kses_post( wpautop( get_the_excerpt( $post_id ) ) ) . '</section>';
		}
		return '';
	}

	private static function primaryTerm( int $post_id, string $taxonomy ): ?\WP_Term
	{
		$terms = get_the_terms( $post_id, $taxonomy );
		return is_array( $terms ) && $terms !== array() ? $terms[0] : null;
	}

	/** Three other published claims from the same series, newest first. */
	private static function moreInSeries( int $post_id, ?\WP_Term $series ): string
	{
		if ( $series === null ) {
			return '';
		}
		$related = get_posts(
			array(
				'post_type'      => ContentTypes::CLAIM,
				'post_status'    => 'publish',
				'posts_per_page' => 3,
				'post__not_in'   => array( $post_id ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- three posts, one exclusion.
				'tax_query'      => array( array( 'taxonomy' => ContentTypes::TAX_SERIES, 'terms' => $series->term_id ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
			)
		);
		if ( $related === array() ) {
			return '';
		}
		ob_start();
		?>
		<section class="atw-more">
			<div class="atw-more__head">
				<p class="atw-kicker"><?php esc_html_e( 'More in', 'atw-core' ); ?></p>
				<h2><a href="<?php echo esc_url( (string) get_term_link( $series ) ); ?>"><?php echo esc_html( $series->name ); ?></a></h2>
			</div>
			<ul class="atw-more__list">
				<?php foreach ( $related as $item ) : ?>
					<li>
						<span class="atw-more__ref"><?php echo esc_html( ReferenceId::get( $item->ID ) ); ?></span>
						<h3><a href="<?php echo esc_url( (string) get_permalink( $item ) ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></a></h3>
						<span class="atw-more__date"><?php echo esc_html( get_the_date( '', $item ) ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	public static function findingBadge( ?Finding $finding ): string
	{
		if ( $finding === null ) {
			return '<span class="atw-finding atw-finding--pending">' . esc_html__( 'Under review', 'atw-core' ) . '</span>';
		}
		return sprintf( '<span class="atw-finding atw-finding--%1$s">%2$s</span>', esc_attr( $finding->value ), esc_html( $finding->label() ) );
	}

	public static function revisionHistory( int $post_id, bool $with_heading = true ): string
	{
		$entries = RevisionLog::entries( $post_id );
		if ( $entries === array() ) {
			return '';
		}
		ob_start();
		?>
		<section class="atw-revisions">
			<?php if ( $with_heading ) : ?>
				<h2 class="no-toc"><?php esc_html_e( 'Revision history', 'atw-core' ); ?></h2>
			<?php endif; ?>
			<ol>
				<?php foreach ( array_reverse( $entries ) as $entry ) : ?>
					<li><time datetime="<?php echo esc_attr( $entry['date'] ); ?>"><?php echo esc_html( Dates::format( $entry['date'] ) !== '' ? Dates::format( $entry['date'] ) : $entry['date'] ); ?></time> <?php echo esc_html( $entry['note'] ); ?></li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	private static function paperHeader( int $post_id ): string
	{
		$ref = ReferenceId::get( $post_id );
		if ( $ref === '' ) {
			return '';
		}
		return '<p class="atw-claim__header atw-paper__header"><span class="atw-paper__label">' . esc_html__( 'Research Paper', 'atw-core' ) . '</span> <span class="atw-claim__ref">' . esc_html( $ref ) . '</span></p>';
	}

	private static function verificationNotice( int $org_id ): string
	{
		if ( ClaimFields::get( $org_id, 'verified_on' ) !== '' ) {
			return '';
		}
		return '<p class="atw-notice">' . esc_html__( 'Dossier in preparation: the details of this entry have not yet been independently verified.', 'atw-core' ) . '</p>';
	}

	private static function organisationFacts( int $org_id ): string
	{
		$website = ClaimFields::get( $org_id, 'website' );
		$focus   = ClaimFields::get( $org_id, 'focus' );
		if ( $website === '' && $focus === '' ) {
			return '';
		}
		ob_start();
		?>
		<dl class="atw-facts">
			<?php if ( $website !== '' ) : ?>
				<dt><?php esc_html_e( 'Website', 'atw-core' ); ?></dt>
				<dd><a href="<?php echo esc_url( $website ); ?>" rel="nofollow noopener" target="_blank"><?php echo esc_html( (string) wp_parse_url( $website, PHP_URL_HOST ) ); ?></a></dd>
			<?php endif; ?>
			<?php if ( $focus !== '' ) : ?>
				<dt><?php esc_html_e( 'Focus of our review', 'atw-core' ); ?></dt>
				<dd><?php echo esc_html( $focus ); ?></dd>
			<?php endif; ?>
		</dl>
		<?php
		return (string) ob_get_clean();
	}

	private static function dossier( int $post_id, string $relation_key, string $content, string $before ): string
	{
		$panel = DossierStats::render( $relation_key, $post_id ) . ClaimList::render( array( $relation_key => $post_id ), 100 );
		$note  = '<p class="atw-note">' . esc_html__( 'Inclusion in our monitoring is not a finding of misconduct. We examine published arguments, not private lives, and offer a right of reply.', 'atw-core' ) . '</p>';
		return $before . $content . $panel . $note . self::revisionHistory( $post_id );
	}
}
