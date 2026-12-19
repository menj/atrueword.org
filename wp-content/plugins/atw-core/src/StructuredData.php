<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * schema.org markup the theme cannot know about: ClaimReview on assessed
 * claims and SatiricalArticle on satire. The theme or an SEO plugin keeps
 * responsibility for general Article/WebSite markup.
 */
final class StructuredData
{
	public static function register(): void
	{
		add_action( 'wp_head', array( self::class, 'output' ), 30 );
	}

	public static function output(): void
	{
		if ( ! is_singular() ) {
			return;
		}
		$post_id = (int) get_queried_object_id();
		$data    = match ( true ) {
			get_post_type( $post_id ) === ContentTypes::CLAIM => self::claimReview( $post_id ),
			Satire::isSatire( $post_id )                      => self::satiricalArticle( $post_id ),
			default                                           => null,
		};
		if ( $data === null ) {
			return;
		}
		printf(
			"<script type=\"application/ld+json\">%s</script>\n",
			wp_json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP )
		);
	}

	/** @return array<string, mixed> */
	private static function publisher(): array
	{
		return array(
			'@type' => 'Organization',
			'name'  => get_bloginfo( 'name' ),
			'url'   => home_url( '/' ),
		);
	}

	/** @return array<string, mixed>|null */
	public static function claimReview( int $post_id ): ?array
	{
		$finding = Finding::forPost( $post_id );
		$claim   = ClaimFields::get( $post_id, 'original_claim' );
		$rating  = $finding?->rating();
		if ( $finding === null || $rating === null || $claim === '' ) {
			return null;
		}

		$appearance = array( '@type' => 'CreativeWork' );
		if ( ClaimFields::get( $post_id, 'source_url' ) !== '' ) {
			$appearance['url'] = ClaimFields::get( $post_id, 'source_url' );
		}
		if ( ClaimFields::get( $post_id, 'publication_date' ) !== '' ) {
			$appearance['datePublished'] = ClaimFields::get( $post_id, 'publication_date' );
		}
		$item = array(
			'@type'      => 'Claim',
			'appearance' => $appearance,
		);
		$claimant = self::claimant( $post_id );
		if ( $claimant !== null ) {
			$item['author'] = $claimant;
		}

		return array(
			'@context'      => 'https://schema.org',
			'@type'         => 'ClaimReview',
			'url'           => get_permalink( $post_id ),
			'identifier'    => ReferenceId::get( $post_id ),
			'claimReviewed' => wp_html_excerpt( $claim, 300, '…' ),
			'datePublished' => get_post_time( 'c', true, $post_id ),
			'author'        => self::publisher(),
			'itemReviewed'  => $item,
			'reviewRating'  => array(
				'@type'         => 'Rating',
				'ratingValue'   => $rating,
				'bestRating'    => 5,
				'worstRating'   => 1,
				'alternateName' => $finding->label(),
			),
		);
	}

	/** @return array<string, string>|null */
	private static function claimant( int $post_id ): ?array
	{
		$commentator = (int) ClaimFields::get( $post_id, 'commentator_id' );
		if ( $commentator > 0 ) {
			return array( '@type' => 'Person', 'name' => get_the_title( $commentator ) );
		}
		$org = (int) ClaimFields::get( $post_id, 'organisation_id' );
		if ( $org > 0 ) {
			return array( '@type' => 'Organization', 'name' => get_the_title( $org ) );
		}
		return null;
	}

	/** @return array<string, mixed> */
	public static function satiricalArticle( int $post_id ): array
	{
		return array(
			'@context'      => 'https://schema.org',
			'@type'         => 'SatiricalArticle',
			'headline'      => get_the_title( $post_id ),
			'url'           => get_permalink( $post_id ),
			'datePublished' => get_post_time( 'c', true, $post_id ),
			'author'        => self::publisher(),
			'publisher'     => self::publisher(),
		);
	}
}
