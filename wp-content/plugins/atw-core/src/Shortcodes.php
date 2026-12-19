<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Shortcodes work in the block editor, the classic editor and tagDiv
 * Composer's text blocks, so editors can place ATW content anywhere.
 */
final class Shortcodes
{
	public static function register(): void
	{
		add_shortcode( 'atw_claims', array( self::class, 'claims' ) );
		add_shortcode( 'atw_dossier_stats', array( self::class, 'dossierStats' ) );
		add_shortcode( 'atw_corrections_register', array( self::class, 'correctionsRegister' ) );
		add_shortcode( 'atw_microcopy', array( self::class, 'microcopy' ) );
		add_shortcode( 'atw_epigraph', array( self::class, 'epigraph' ) );
		add_shortcode( 'atw_counts', array( self::class, 'counts' ) );
		add_shortcode( 'atw_organizations', array( self::class, 'organisations' ) );
		// British-spelling alias kept so early drafts keep working.
		add_shortcode( 'atw_organisations', array( self::class, 'organisations' ) );
		add_shortcode( 'atw_claim', array( self::class, 'claimCard' ) );
	}

	/**
	 * [atw_claims organization="CSPII" finding="translation-error" limit="20"]
	 *
	 * @param array<string, string>|string $atts
	 */
	public static function claims( array|string $atts ): string
	{
		$atts       = shortcode_atts( array( 'organization' => '', 'organisation' => '', 'finding' => '', 'limit' => '20', 'filterable' => 'no' ), (array) $atts, 'atw_claims' );
		$filterable = in_array( $atts['filterable'], array( 'yes', '1', 'true' ), true );
		$finding    = $atts['finding'];
		$org_input  = $atts['organization'] !== '' ? $atts['organization'] : $atts['organisation'];
		if ( $filterable ) {
			// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public, read-only filter form.
			$finding   = isset( $_GET['atw_finding'] ) ? sanitize_key( wp_unslash( $_GET['atw_finding'] ) ) : $finding;
			$org_input = isset( $_GET['atw_org'] ) ? sanitize_text_field( wp_unslash( $_GET['atw_org'] ) ) : $org_input;
			// phpcs:enable
		}
		$filters = array( 'finding' => sanitize_key( $finding ) );
		$org_id  = self::organisationId( $org_input );
		if ( $org_id > 0 ) {
			$filters['organisation_id'] = $org_id;
		}
		$form = $filterable ? ClaimList::filterForm( $filters['finding'], $org_id ) : '';
		$list = ClaimList::render( $filters, absint( $atts['limit'] ) );
		if ( $list === '' && $filterable ) {
			$list = '<p class="atw-note">' . esc_html__( 'No published claims match these filters.', 'atw-core' ) . '</p>';
		}
		return $form . $list;
	}

	/** @param array<string, string>|string $atts */
	public static function dossierStats( array|string $atts ): string
	{
		// "organization" is the documented attribute; the British spelling still works.
		$atts   = shortcode_atts( array( 'organization' => '', 'organisation' => '' ), (array) $atts, 'atw_dossier_stats' );
		$org_id = self::organisationId( $atts['organization'] !== '' ? $atts['organization'] : $atts['organisation'] );
		return $org_id > 0 ? DossierStats::render( 'organisation_id', $org_id ) : '';
	}

	/** Accepts an organisation's ID, abbreviation or slug. */
	private static function organisationId( string $input ): int
	{
		$input = trim( $input );
		if ( $input === '' ) {
			return 0;
		}
		if ( ctype_digit( $input ) ) {
			return (int) $input;
		}
		$by_abbr = get_posts(
			array(
				'post_type'      => ContentTypes::ORGANISATION,
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => ClaimFields::META_PREFIX . 'abbreviation', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => strtoupper( $input ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( $by_abbr !== array() ) {
			return (int) $by_abbr[0];
		}
		$by_slug = get_page_by_path( sanitize_title( $input ), OBJECT, ContentTypes::ORGANISATION );
		return $by_slug instanceof \WP_Post ? $by_slug->ID : 0;
	}

	/**
	 * [atw_claim ref="ATW-CSPII-0001"] Embeds a compact claim card in an essay or rebuttal.
	 *
	 * @param array<string, string>|string $atts
	 */
	public static function claimCard( array|string $atts ): string
	{
		$atts = shortcode_atts( array( 'ref' => '', 'id' => '' ), (array) $atts, 'atw_claim' );
		$id   = absint( $atts['id'] );
		if ( $id === 0 && $atts['ref'] !== '' ) {
			$found = get_posts(
				array(
					'post_type'      => ContentTypes::CLAIM,
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_key'       => ReferenceId::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'     => strtoupper( sanitize_text_field( $atts['ref'] ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			$id = $found !== array() ? (int) $found[0] : 0;
		}
		if ( $id === 0 || get_post_type( $id ) !== ContentTypes::CLAIM || get_post_status( $id ) !== 'publish' ) {
			return '';
		}
		$quote = ClaimFields::get( $id, 'original_claim' );
		ob_start();
		?>
		<aside class="atw-claim-card">
			<p class="atw-claim-card__meta"><span class="atw-claim__ref"><?php echo esc_html( ReferenceId::get( $id ) ); ?></span> <?php echo ClaimRenderer::findingBadge( Finding::forPost( $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></p>
			<p class="atw-claim-card__title"><a href="<?php echo esc_url( (string) get_permalink( $id ) ); ?>"><?php echo esc_html( get_the_title( $id ) ); ?></a></p>
			<?php if ( $quote !== '' ) : ?>
				<blockquote class="atw-claim__quote"><?php echo esc_html( wp_html_excerpt( $quote, 280, '…' ) ); ?></blockquote>
			<?php endif; ?>
		</aside>
		<?php
		return (string) ob_get_clean();
	}

	public static function correctionsRegister(): string
	{
		$entries = RevisionLog::allEntries();
		if ( $entries === array() ) {
			return '<p class="atw-note">' . esc_html__( 'No corrections or substantive revisions have been logged yet.', 'atw-core' ) . '</p>';
		}
		ob_start();
		?>
		<div class="atw-table-scroll"><table class="atw-corrections">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Date', 'atw-core' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Item', 'atw-core' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Change', 'atw-core' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $entries as $entry ) : ?>
				<?php $ref = ReferenceId::get( $entry['post_id'] ); ?>
				<tr>
					<td><time datetime="<?php echo esc_attr( $entry['date'] ); ?>"><?php echo esc_html( Dates::format( $entry['date'] ) !== '' ? Dates::format( $entry['date'] ) : $entry['date'] ); ?></time></td>
					<td><a href="<?php echo esc_url( (string) get_permalink( $entry['post_id'] ) ); ?>"><?php echo esc_html( $ref !== '' ? $ref : get_the_title( $entry['post_id'] ) ); ?></a></td>
					<td><?php echo esc_html( $entry['note'] ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table></div>
		<?php
		return (string) ob_get_clean();
	}

	/** @param array<string, string>|string $atts */
	public static function microcopy( array|string $atts ): string
	{
		$atts = shortcode_atts( array( 'key' => 'footer' ), (array) $atts, 'atw_microcopy' );
		return esc_html( Microcopy::get( sanitize_key( $atts['key'] ) ) );
	}

	/** The epigraph, deliberately without attribution or explanation (blueprint branding rule). */
	public static function epigraph(): string
	{
		return '<figure class="atw-epigraph"><p class="atw-epigraph__ar" lang="ar" dir="rtl">أفضل الجهاد كلمة حق عند سلطان جائر</p>'
			. '<p class="atw-epigraph__en">' . esc_html__( 'The best jihad is a true word before an unjust ruler.', 'atw-core' ) . '</p></figure>';
	}

	/**
	 * [atw_counts] Real published totals, for an "our work so far" panel.
	 * Never shows targets.
	 */
	public static function counts(): string
	{
		$rows = array(
			ContentTypes::ORGANISATION => __( 'Organization dossiers', 'atw-core' ),
			ContentTypes::CLAIM        => __( 'Documented claims', 'atw-core' ),
			ContentTypes::PAPER        => __( 'Research papers', 'atw-core' ),
			ContentTypes::SOURCE       => __( 'Primary sources', 'atw-core' ),
		);
		ob_start();
		echo '<ul class="atw-counts">';
		foreach ( $rows as $type => $label ) {
			$count = (int) ( wp_count_posts( $type )->publish ?? 0 );
			echo '<li><strong>' . esc_html( number_format_i18n( $count ) ) . '</strong> ' . esc_html( $label ) . '</li>';
		}
		echo '</ul>';
		echo '<p class="atw-note">' . esc_html( sprintf( /* translators: %s: date */ __( 'Published records only, counted live on %s.', 'atw-core' ), wp_date( (string) get_option( 'date_format' ), null, new \DateTimeZone( 'UTC' ) ) ) ) . '</p>';
		return (string) ob_get_clean();
	}

	/** @param array<string, string>|string $atts [atw_organisations style="tiles"] */
	public static function organisations( array|string $atts = array() ): string
	{
		$orgs = get_posts(
			array(
				'post_type'      => ContentTypes::ORGANISATION,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		if ( $orgs === array() ) {
			return '';
		}
		$atts  = shortcode_atts( array( 'style' => 'list' ), (array) $atts, 'atw_organisations' );
		$tiles = $atts['style'] === 'tiles';
		ob_start();
		echo '<ul class="' . ( $tiles ? 'atw-org-tiles' : 'atw-org-list' ) . '">';
		if ( $tiles ) {
			foreach ( $orgs as $org ) {
				$total = array_sum( DossierStats::counts( 'organisation_id', $org->ID ) );
				// Only the organisation's name is a link; the count is plain text.
				echo '<li><h3 class="atw-org-tiles__name no-toc"><a href="' . esc_url( (string) get_permalink( $org ) ) . '">' . esc_html( get_the_title( $org ) ) . '</a></h3>'
					/* translators: %d: number of claims */
					. '<span class="atw-org-tiles__count">' . esc_html( sprintf( _n( '%d claim examined', '%d claims examined', $total, 'atw-core' ), $total ) ) . '</span></li>';
			}
			echo '</ul>';
			return (string) ob_get_clean();
		}
		foreach ( $orgs as $org ) {
			$abbr = OrganisationFields::abbreviation( $org->ID );
			echo '<li><a href="' . esc_url( (string) get_permalink( $org ) ) . '">' . esc_html( get_the_title( $org ) ) . '</a>'
				. ( $abbr !== '' ? ' <span class="atw-abbr">(' . esc_html( $abbr ) . ')</span>' : '' ) . '</li>';
		}
		echo '</ul>';
		return (string) ob_get_clean();
	}
}
