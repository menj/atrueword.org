<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Plugin options. Every privacy safeguard defaults to on; an editor can turn
 * one off from Settings → ATW Core if it conflicts with something on the site.
 */
final class Settings
{
	public const OPTION = 'atw_core_settings';

	/** @return array<string, array{label: string, help: string}> */
	public static function toggles(): array
	{
		return array(
			'mask_authors'      => array(
				'label' => __( 'Show every author as the public author name', 'atw-core' ),
				'help'  => __( 'Replaces author names, bios and author links everywhere, including feeds and embeds.', 'atw-core' ),
			),
			'block_user_enum'   => array(
				'label' => __( 'Hide user accounts from the public', 'atw-core' ),
				'help'  => __( 'Closes author archives, ?author= lookups, the REST users list and the users sitemap.', 'atw-core' ),
			),
			'strip_image_meta'  => array(
				'label' => __( 'Strip EXIF and other metadata from uploaded images', 'atw-core' ),
				'help'  => __( 'Removes camera, GPS, time and software data from JPEG, PNG and WebP uploads.', 'atw-core' ),
			),
			'local_avatars'     => array(
				'label' => __( 'Do not load Gravatar images', 'atw-core' ),
				'help'  => __( 'Avoids sending hashed email addresses of editors and commenters to Gravatar.', 'atw-core' ),
			),
			'block_google_fonts' => array(
				'label' => __( 'Block Google Fonts requests', 'atw-core' ),
				'help'  => __( 'Removes any stylesheet loaded from fonts.googleapis.com. Use self-hosted fonts instead.', 'atw-core' ),
			),
			'no_commenter_ip'   => array(
				'label' => __( 'Do not store commenter IP addresses or browser strings', 'atw-core' ),
				'help'  => '',
			),
			'no_pingbacks'      => array(
				'label' => __( 'Disable XML-RPC and outgoing pingbacks', 'atw-core' ),
				'help'  => __( 'Stops the server announcing itself to every site an article links to.', 'atw-core' ),
			),
			'hide_generator'    => array(
				'label' => __( 'Hide the WordPress version', 'atw-core' ),
				'help'  => '',
			),
		);
	}

	/** @return array{public_author: string, satire_category: string} */
	public static function textDefaults(): array
	{
		return array(
			'public_author'   => 'ATW Editorial Desk',
			'satire_category' => 'satire',
		);
	}

	public static function enabled( string $toggle ): bool
	{
		$saved = (array) get_option( self::OPTION, array() );
		return ! isset( $saved[ $toggle ] ) || $saved[ $toggle ] === '1';
	}

	public static function text( string $key ): string
	{
		$saved    = (array) get_option( self::OPTION, array() );
		$defaults = self::textDefaults();
		$value    = isset( $saved[ $key ] ) ? (string) $saved[ $key ] : '';
		return $value !== '' ? $value : ( $defaults[ $key ] ?? '' );
	}

	/**
	 * @param mixed $input Raw option value from the settings form.
	 * @return array<string, string>
	 */
	public static function sanitize( mixed $input ): array
	{
		$input = is_array( $input ) ? $input : array();
		$clean = array();
		foreach ( array_keys( self::toggles() ) as $toggle ) {
			$clean[ $toggle ] = ! empty( $input[ $toggle ] ) ? '1' : '0';
		}
		$clean['public_author']   = sanitize_text_field( (string) ( $input['public_author'] ?? '' ) );
		$clean['satire_category'] = sanitize_title( (string) ( $input['satire_category'] ?? '' ) );
		return $clean;
	}
}
