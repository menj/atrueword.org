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
}
