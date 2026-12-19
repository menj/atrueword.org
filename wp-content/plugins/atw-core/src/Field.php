<?php

declare(strict_types=1);

namespace ATW\Core;

final readonly class Field
{
	public function __construct(
		public string $key,
		public string $label,
		public FieldType $type,
		public string $help = '',
		public string $link_type = '',
	) {
	}

	/** Sanitizes by type; a post link must also point at a post of the expected type. */
	public function sanitize( mixed $input ): string
	{
		$clean = $this->type->sanitize( $input );
		if ( $clean === '' || $this->type !== FieldType::PostLink || $this->link_type === '' ) {
			return $clean;
		}
		return get_post_type( (int) $clean ) === $this->link_type ? $clean : '';
	}
}
