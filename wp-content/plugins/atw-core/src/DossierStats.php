<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Live counts only. The blueprint forbids publishing estimated or target
 * figures as if they were achieved, so every number here is a query result.
 */
final class DossierStats
{
	/** @return array<string, int> finding value (or 'pending') => number of published claims */
	public static function counts( string $relation_key, int $related_id ): array
	{
		global $wpdb;
		// One grouped query instead of one query per finding.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT COALESCE(f.meta_value, 'pending') AS finding, COUNT(*) AS total
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} rel ON rel.post_id = p.ID AND rel.meta_key = %s AND rel.meta_value = %s
				LEFT JOIN {$wpdb->postmeta} f ON f.post_id = p.ID AND f.meta_key = %s
				WHERE p.post_type = %s AND p.post_status = 'publish'
				GROUP BY finding",
				ClaimFields::META_PREFIX . $relation_key,
				(string) $related_id,
				ClaimFields::META_PREFIX . 'finding',
				ContentTypes::CLAIM
			),
			ARRAY_A
		);
		$counts = array();
		foreach ( (array) $rows as $row ) {
			$counts[ (string) $row['finding'] ] = (int) $row['total'];
		}
		return $counts;
	}

	public static function render( string $relation_key, int $related_id ): string
	{
		$counts = self::counts( $relation_key, $related_id );
		$total  = array_sum( $counts );
		if ( $total === 0 ) {
			return '';
		}
		ob_start();
		?>
		<section class="atw-stats">
			<h2 class="no-toc"><?php esc_html_e( 'Claims reviewed', 'atw-core' ); ?></h2>
			<p class="atw-stats__total"><?php echo esc_html( sprintf( /* translators: %d: number of claims */ _n( '%d published claim review', '%d published claim reviews', $total, 'atw-core' ), $total ) ); ?></p>
			<ul class="atw-stats__list">
				<?php foreach ( Finding::cases() as $finding ) : ?>
					<?php if ( ( $counts[ $finding->value ] ?? 0 ) > 0 ) : ?>
						<li><?php echo ClaimRenderer::findingBadge( $finding ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?> <?php echo esc_html( (string) $counts[ $finding->value ] ); ?></li>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ( ( $counts['pending'] ?? 0 ) > 0 ) : ?>
					<li><?php echo ClaimRenderer::findingBadge( null ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?> <?php echo esc_html( (string) $counts['pending'] ); ?></li>
				<?php endif; ?>
			</ul>
			<p class="atw-note"><?php echo esc_html( sprintf( /* translators: %s: date */ __( 'Published claim records only, counted live on %s.', 'atw-core' ), wp_date( (string) get_option( 'date_format' ), null, new \DateTimeZone( 'UTC' ) ) ) ); ?></p>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}
