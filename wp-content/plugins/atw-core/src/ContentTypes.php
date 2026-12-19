<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Research records live in their own post types. Essays, rebuttals and satire
 * stay ordinary posts in categories, so the theme's category blocks, archives
 * and feeds handle them without extra work.
 */
final class ContentTypes
{
	public const CLAIM        = 'atw_claim';
	public const ORGANISATION = 'atw_organisation';
	public const COMMENTATOR  = 'atw_commentator';
	public const SOURCE       = 'atw_source';
	public const PAPER        = 'atw_paper';

	public const TAX_SERIES = 'atw_series';
	public const TAX_TOPIC  = 'atw_topic';

	public static function register(): void
	{
		add_action( 'init', array( self::class, 'registerTypes' ) );
	}

	/** @return list<string> */
	public static function researchTypes(): array
	{
		return array( self::CLAIM, self::ORGANISATION, self::COMMENTATOR, self::SOURCE, self::PAPER );
	}

	public static function registerTypes(): void
	{
		self::registerType( self::CLAIM, 'claims', __( 'Claims', 'atw-core' ), __( 'Claim', 'atw-core' ), 'dashicons-search', array( 'title', 'editor', 'excerpt', 'revisions' ) );
		self::registerType( self::ORGANISATION, 'organisations', __( 'Organisations', 'atw-core' ), __( 'Organisation', 'atw-core' ), 'dashicons-building', array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ) );
		self::registerType( self::COMMENTATOR, 'commentators', __( 'Commentators', 'atw-core' ), __( 'Commentator', 'atw-core' ), 'dashicons-megaphone', array( 'title', 'editor', 'excerpt', 'revisions' ) );
		self::registerType( self::SOURCE, 'primary-sources', __( 'Primary Sources', 'atw-core' ), __( 'Primary Source', 'atw-core' ), 'dashicons-book-alt', array( 'title', 'editor', 'excerpt', 'revisions' ) );
		self::registerType( self::PAPER, 'research-papers', __( 'Research Papers', 'atw-core' ), __( 'Research Paper', 'atw-core' ), 'dashicons-media-document', array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ) );

		register_taxonomy(
			self::TAX_SERIES,
			array( 'post', self::CLAIM, self::PAPER ),
			array(
				'labels'            => array(
					'name'          => __( 'Series', 'atw-core' ),
					'singular_name' => __( 'Series', 'atw-core' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'series' ),
			)
		);

		register_taxonomy(
			self::TAX_TOPIC,
			array( 'post', self::CLAIM, self::PAPER, self::SOURCE ),
			array(
				'labels'            => array(
					'name'          => __( 'Topics', 'atw-core' ),
					'singular_name' => __( 'Topic', 'atw-core' ),
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'rewrite'           => array( 'slug' => 'topic' ),
			)
		);
	}

	/** @param list<string> $supports */
	private static function registerType( string $type, string $slug, string $plural, string $singular, string $icon, array $supports ): void
	{
		register_post_type(
			$type,
			array(
				'labels'        => array(
					'name'          => $plural,
					'singular_name' => $singular,
					/* translators: %s: singular post type name */
					'add_new_item'  => sprintf( __( 'Add new %s', 'atw-core' ), $singular ),
					/* translators: %s: singular post type name */
					'edit_item'     => sprintf( __( 'Edit %s', 'atw-core' ), $singular ),
				),
				'public'        => true,
				'has_archive'   => $slug,
				'rewrite'       => array( 'slug' => $slug, 'with_front' => false ),
				'show_in_rest'  => true,
				'menu_icon'     => $icon,
				'menu_position' => 21,
				// No 'author' support: records are published as the Editorial Desk.
				'supports'      => $supports,
			)
		);
	}
}
