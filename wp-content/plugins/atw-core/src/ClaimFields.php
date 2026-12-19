<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * The claim record fields from the blueprint. "analysis" is the post body;
 * reference_id and revision_history are managed by their own classes.
 */
final class ClaimFields
{
	public const META_PREFIX = 'atw_';

	/** @return list<Field> */
	public static function fields(): array
	{
		return array(
			new Field( 'organisation_id', __( 'Source organization', 'atw-core' ), FieldType::PostLink, __( 'Sets the reference ID prefix. Leave empty for claims not tied to an organization.', 'atw-core' ), ContentTypes::ORGANISATION ),
			new Field( 'commentator_id', __( 'Commentator', 'atw-core' ), FieldType::PostLink, '', ContentTypes::COMMENTATOR ),
			new Field( 'original_claim', __( 'Original claim (quoted exactly)', 'atw-core' ), FieldType::Textarea ),
			new Field( 'source_url', __( 'Source URL', 'atw-core' ), FieldType::Url ),
			new Field( 'publication_date', __( 'Source publication date', 'atw-core' ), FieldType::Date ),
			new Field( 'archived_source', __( 'Archived copy URL', 'atw-core' ), FieldType::Url, __( 'Wayback Machine or archive.today link captured before publication.', 'atw-core' ) ),
			new Field( 'key_takeaways', __( 'Key takeaways', 'atw-core' ), FieldType::Textarea, __( 'Up to three, one per line: the finding in a quotable sentence, the decisive evidence, and what a careful reader should take from it. Without them, the excerpt is shown as the short answer.', 'atw-core' ) ),
			new Field( 'primary_evidence', __( 'Primary evidence', 'atw-core' ), FieldType::Html ),
			new Field( 'arabic_text', __( 'Arabic text', 'atw-core' ), FieldType::Arabic ),
			new Field( 'translation', __( 'Translation', 'atw-core' ), FieldType::Textarea, __( 'Shown beside the Arabic text. Name the translator or say it is an ATW translation.', 'atw-core' ) ),
			new Field( 'counterarguments', __( 'Counterarguments considered', 'atw-core' ), FieldType::Html ),
			new Field( 'finding', __( 'Finding', 'atw-core' ), FieldType::FindingSel, __( 'Applies to this specific factual claim only, never to the organization or person.', 'atw-core' ) ),
			new Field( 'references', __( 'References', 'atw-core' ), FieldType::Html ),
		);
	}

	public static function register(): void
	{
		( new MetaBox( 'atw_claim_record', __( 'Claim record', 'atw-core' ), ContentTypes::CLAIM, self::META_PREFIX, self::fields() ) )->hook();
	}

	public static function get( int $post_id, string $key ): string
	{
		return (string) get_post_meta( $post_id, self::META_PREFIX . $key, true );
	}
}
