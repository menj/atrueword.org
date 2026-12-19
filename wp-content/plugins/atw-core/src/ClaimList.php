<?php

declare(strict_types=1);

namespace ATW\Core;

final class ClaimList
{
	/**
	 * @param array{organisation_id?: int, commentator_id?: int, finding?: string} $filters
	 */
	public static function query( array $filters, int $limit ): \WP_Query
	{
		$meta_query = array();
		foreach ( array( 'organisation_id', 'commentator_id' ) as $key ) {
			if ( ! empty( $filters[ $key ] ) ) {
				$meta_query[] = array(
					'key'   => ClaimFields::META_PREFIX . $key,
					'value' => (string) $filters[ $key ],
				);
			}
		}
		$finding = Finding::tryFrom( $filters['finding'] ?? '' );
		if ( $finding !== null ) {
			$meta_query[] = array(
				'key'   => ClaimFields::META_PREFIX . 'finding',
				'value' => $finding->value,
			);
		}

		return new \WP_Query(
			array(
				'post_type'           => ContentTypes::CLAIM,
				'post_status'         => 'publish',
				'posts_per_page'      => max( 1, min( $limit, 200 ) ),
				'meta_query'          => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
	}

	/** @param array{organisation_id?: int, commentator_id?: int, finding?: string} $filters */
	public static function render( array $filters, int $limit = 20 ): string
	{
		$query = self::query( $filters, $limit );
		if ( ! $query->have_posts() ) {
			return '';
		}
		ob_start();
		?>
		<section class="atw-claim-list">
			<h2 class="no-toc"><?php esc_html_e( 'Documented claims', 'atw-core' ); ?></h2>
			<div class="atw-table-scroll"><table>
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Reference', 'atw-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Claim', 'atw-core' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Finding', 'atw-core' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $query->posts as $claim ) : ?>
					<tr>
						<td><?php echo esc_html( ReferenceId::get( $claim->ID ) ); ?></td>
						<td><a href="<?php echo esc_url( (string) get_permalink( $claim ) ); ?>"><?php echo esc_html( get_the_title( $claim ) ); ?></a></td>
						<td><?php echo ClaimRenderer::findingBadge( Finding::forPost( $claim->ID ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table></div>
		</section>
		<?php
		return (string) ob_get_clean();
	}

	public static function filterForm( string $finding, int $org_id ): string
	{
		$org_ids = get_posts(
			array(
				'post_type'      => ContentTypes::ORGANISATION,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'fields'         => 'ids',
			)
		);
		ob_start();
		?>
		<form class="atw-claim-filter" method="get" action="">
			<label><?php esc_html_e( 'Finding', 'atw-core' ); ?>
				<select name="atw_finding">
					<option value=""><?php esc_html_e( 'All findings', 'atw-core' ); ?></option>
					<?php foreach ( Finding::cases() as $case ) : ?>
						<option value="<?php echo esc_attr( $case->value ); ?>" <?php selected( $finding, $case->value ); ?>><?php echo esc_html( $case->label() ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Organization', 'atw-core' ); ?>
				<select name="atw_org">
					<option value=""><?php esc_html_e( 'All organizations', 'atw-core' ); ?></option>
					<?php foreach ( $org_ids as $id ) : ?>
						<option value="<?php echo esc_attr( (string) $id ); ?>" <?php selected( $org_id, $id ); ?>><?php echo esc_html( get_the_title( $id ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<button type="submit"><?php esc_html_e( 'Filter', 'atw-core' ); ?></button>
		</form>
		<?php
		return (string) ob_get_clean();
	}
}
