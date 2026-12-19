<?php

declare(strict_types=1);

namespace ATW\Core;

final class OrganisationFields
{
	/** @return list<Field> */
	public static function fields(): array
	{
		return array(
			new Field( 'abbreviation', __( 'Abbreviation', 'atw-core' ), FieldType::Text, __( 'Used in reference IDs, e.g. CSPII gives ATW-CSPII-0001. Letters and digits only. Changing it does not renumber existing claims.', 'atw-core' ) ),
			new Field( 'website', __( 'Official website', 'atw-core' ), FieldType::Url ),
			new Field( 'focus', __( 'Monitoring focus', 'atw-core' ), FieldType::Text ),
			new Field( 'verified_on', __( 'Details last verified on', 'atw-core' ), FieldType::Date, __( 'Leave empty until name, URL, status and affiliations have been checked. Unverified dossiers show a notice.', 'atw-core' ) ),
		);
	}

	public static function register(): void
	{
		( new MetaBox( 'atw_org_record', __( 'Organization details', 'atw-core' ), ContentTypes::ORGANISATION, ClaimFields::META_PREFIX, self::fields() ) )->hook();
	}

	public static function abbreviation( int $org_id ): string
	{
		$raw = (string) get_post_meta( $org_id, ClaimFields::META_PREFIX . 'abbreviation', true );
		// Reference IDs must stay URL- and citation-safe: uppercase letters and digits only.
		return strtoupper( (string) preg_replace( '/[^A-Za-z0-9]/', '', $raw ) );
	}
}
