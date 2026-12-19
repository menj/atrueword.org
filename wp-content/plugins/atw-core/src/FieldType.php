<?php

declare(strict_types=1);

namespace ATW\Core;

enum FieldType: string
{
	case Text       = 'text';
	case Url        = 'url';
	case Date       = 'date';
	case Textarea   = 'textarea';
	case Html       = 'html';
	case Arabic     = 'arabic';
	case PostLink   = 'post_link';
	case FindingSel = 'finding';

	/** Sanitizes a raw (already unslashed) request value for storage. */
	public function sanitize( mixed $input ): string
	{
		$value = is_scalar( $input ) ? (string) $input : '';

		return match ( $this ) {
			self::Text       => sanitize_text_field( $value ),
			self::Url        => esc_url_raw( trim( $value ), array( 'http', 'https' ) ),
			self::Date       => self::sanitizeDate( $value ),
			self::Textarea   => sanitize_textarea_field( $value ),
			self::Arabic     => sanitize_textarea_field( $value ),
			self::Html       => wp_kses_post( $value ),
			self::PostLink   => absint( $value ) > 0 ? (string) absint( $value ) : '',
			self::FindingSel => Finding::tryFrom( $value )?->value ?? '',
		};
	}

	private static function sanitizeDate( string $value ): string
	{
		// Only a full ISO date (YYYY-MM-DD) is accepted; anything else is dropped.
		$value = trim( $value );
		$date  = \DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
		// Round-trip check rejects overflow dates such as 2025-13-45, which PHP would roll forward.
		return $date !== false && $date->format( 'Y-m-d' ) === $value ? $value : '';
	}
}
