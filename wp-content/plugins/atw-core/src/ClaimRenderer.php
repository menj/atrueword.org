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

	public static function claim( int $post_id, string $analysis ): string
	{
		$f        = static fn ( string $key ): string => ClaimFields::get( $post_id, $key );
		$finding  = Finding::forPost( $post_id );
		$org_id   = (int) $f( 'organisation_id' );
		$comm_id  = (int) $f( 'commentator_id' );
		$ref      = ReferenceId::get( $post_id );

		ob_start();
		?>
		<div class="atw-claim">
			<header class="atw-claim__header">
				<?php if ( $ref !== '' ) : ?>
					<span class="atw-claim__ref"><?php echo esc_html( $ref ); ?></span>
				<?php endif; ?>
				<?php echo self::findingBadge( $finding ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				<?php if ( $org_id > 0 && get_post_status( $org_id ) === 'publish' ) : ?>
					<span class="atw-claim__org"><?php esc_html_e( 'Source:', 'atw-core' ); ?> <a href="<?php echo esc_url( (string) get_permalink( $org_id ) ); ?>"><?php echo esc_html( get_the_title( $org_id ) ); ?></a></span>
				<?php endif; ?>
				<?php if ( $comm_id > 0 && get_post_status( $comm_id ) === 'publish' ) : ?>
					<span class="atw-claim__commentator"><?php esc_html_e( 'Author of claim:', 'atw-core' ); ?> <a href="<?php echo esc_url( (string) get_permalink( $comm_id ) ); ?>"><?php echo esc_html( get_the_title( $comm_id ) ); ?></a></span>
				<?php endif; ?>
			</header>

			<?php if ( has_excerpt( $post_id ) ) : ?>
				<div class="atw-claim__answer">
					<h2><?php esc_html_e( 'Short answer', 'atw-core' ); ?></h2>
					<?php echo wp_kses_post( wpautop( get_the_excerpt( $post_id ) ) ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $f( 'original_claim' ) !== '' ) : ?>
				<section class="atw-claim__section">
					<h2><?php esc_html_e( 'The claim', 'atw-core' ); ?></h2>
					<blockquote class="atw-claim__quote"<?php echo $f( 'source_url' ) !== '' ? ' cite="' . esc_url( $f( 'source_url' ) ) . '"' : ''; ?>>
						<?php echo wp_kses_post( wpautop( esc_html( $f( 'original_claim' ) ) ) ); ?>
					</blockquote>
					<p class="atw-claim__source">
						<?php if ( $f( 'source_url' ) !== '' ) : ?>
							<a href="<?php echo esc_url( $f( 'source_url' ) ); ?>" rel="nofollow noopener" target="_blank"><?php esc_html_e( 'Original source', 'atw-core' ); ?></a>
						<?php endif; ?>
						<?php if ( $f( 'publication_date' ) !== '' ) : ?>
							<span><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'published %s', 'atw-core' ), wp_date( (string) get_option( 'date_format' ), (int) strtotime( $f( 'publication_date' ) . ' 12:00 UTC' ), new \DateTimeZone( 'UTC' ) ) ) ); ?></span>
						<?php endif; ?>
						<?php if ( $f( 'archived_source' ) !== '' ) : ?>
							<a href="<?php echo esc_url( $f( 'archived_source' ) ); ?>" rel="nofollow noopener" target="_blank"><?php esc_html_e( 'Archived copy', 'atw-core' ); ?></a>
						<?php endif; ?>
					</p>
				</section>
			<?php endif; ?>

			<?php if ( $f( 'arabic_text' ) !== '' || $f( 'translation' ) !== '' ) : ?>
				<section class="atw-claim__section atw-compare">
					<h2><?php esc_html_e( 'Text and translation', 'atw-core' ); ?></h2>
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

			<?php self::htmlSection( __( 'Primary evidence', 'atw-core' ), $f( 'primary_evidence' ) ); ?>

			<section class="atw-claim__section atw-claim__analysis">
				<h2><?php esc_html_e( 'Analysis', 'atw-core' ); ?></h2>
				<?php echo $analysis; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already filtered post content. ?>
			</section>

			<?php self::htmlSection( __( 'Counterarguments considered', 'atw-core' ), $f( 'counterarguments' ) ); ?>

			<?php if ( $finding !== null ) : ?>
				<section class="atw-claim__section atw-claim__finding">
					<h2><?php esc_html_e( 'Finding', 'atw-core' ); ?></h2>
					<p><?php echo self::findingBadge( $finding ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></p>
					<p class="atw-note"><?php esc_html_e( 'This finding applies to the specific claim quoted above. It is not a finding about any organisation or person.', 'atw-core' ); ?></p>
				</section>
			<?php endif; ?>

			<?php echo Endnotes::render( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>

			<?php self::htmlSection( __( 'References', 'atw-core' ), $f( 'references' ) ); ?>

			<?php echo self::revisionHistory( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>

			<p class="atw-claim__reply"><a href="<?php echo esc_url( home_url( '/transparency/right-of-reply/' ) ); ?>"><?php esc_html_e( 'Right of reply and corrections', 'atw-core' ); ?></a></p>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	private static function htmlSection( string $heading, string $html ): void
	{
		if ( trim( $html ) === '' ) {
			return;
		}
		?>
		<section class="atw-claim__section">
			<h2><?php echo esc_html( $heading ); ?></h2>
			<?php echo wp_kses_post( wpautop( $html ) ); ?>
		</section>
		<?php
	}

	public static function findingBadge( ?Finding $finding ): string
	{
		if ( $finding === null ) {
			return '<span class="atw-finding atw-finding--pending">' . esc_html__( 'Under review', 'atw-core' ) . '</span>';
		}
		return sprintf( '<span class="atw-finding atw-finding--%1$s">%2$s</span>', esc_attr( $finding->value ), esc_html( $finding->label() ) );
	}

	public static function revisionHistory( int $post_id ): string
	{
		$entries = RevisionLog::entries( $post_id );
		if ( $entries === array() ) {
			return '';
		}
		ob_start();
		?>
		<section class="atw-revisions">
			<h2><?php esc_html_e( 'Revision history', 'atw-core' ); ?></h2>
			<ol>
				<?php foreach ( array_reverse( $entries ) as $entry ) : ?>
					<li><time datetime="<?php echo esc_attr( $entry['date'] ); ?>"><?php echo esc_html( $entry['date'] ); ?></time> <?php echo esc_html( $entry['note'] ); ?></li>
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
