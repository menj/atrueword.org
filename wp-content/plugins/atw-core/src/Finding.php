<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * The editorial findings from the blueprint. A finding applies to one
 * specific factual claim, never to an organisation or a person.
 */
enum Finding: string
{
	case Supported            = 'supported';
	case PartiallySupported   = 'partially-supported';
	case MisleadingContext    = 'misleading-context';
	case TranslationError     = 'translation-error';
	case Unsupported          = 'unsupported';
	case ContradictedByEvidence = 'contradicted-by-evidence';
	case Unresolved           = 'unresolved';

	public function label(): string
	{
		return match ( $this ) {
			self::Supported              => __( 'Supported', 'atw-core' ),
			self::PartiallySupported     => __( 'Partially Supported', 'atw-core' ),
			self::MisleadingContext      => __( 'Misleading Context', 'atw-core' ),
			self::TranslationError       => __( 'Translation Error', 'atw-core' ),
			self::Unsupported            => __( 'Unsupported', 'atw-core' ),
			self::ContradictedByEvidence => __( 'Contradicted by Evidence', 'atw-core' ),
			self::Unresolved             => __( 'Unresolved', 'atw-core' ),
		};
	}

	/**
	 * Rating on schema.org ClaimReview's 1 (false) to 5 (true) scale.
	 * Unresolved claims get no rating, so no ClaimReview is emitted for them.
	 */
	public function rating(): ?int
	{
		return match ( $this ) {
			self::Supported              => 5,
			self::PartiallySupported     => 4,
			self::MisleadingContext      => 3,
			self::TranslationError       => 2,
			self::Unsupported            => 2,
			self::ContradictedByEvidence => 1,
			self::Unresolved             => null,
		};
	}

	public static function forPost( int $post_id ): ?self
	{
		return self::tryFrom( (string) get_post_meta( $post_id, ClaimFields::META_PREFIX . 'finding', true ) );
	}
}
