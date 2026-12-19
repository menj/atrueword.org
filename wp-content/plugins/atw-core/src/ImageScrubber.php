<?php

declare(strict_types=1);

namespace ATW\Core;

/**
 * Re-encodes uploaded images with GD, which writes no EXIF, XMP, IPTC or
 * text chunks. JPEG orientation is applied first so photos stay upright.
 */
final class ImageScrubber
{
	/**
	 * @param array{file: string, url: string, type: string} $upload
	 * @return array{file: string, url: string, type: string}
	 */
	public static function onUpload( array $upload ): array
	{
		if ( isset( $upload['error'] ) || ! extension_loaded( 'gd' ) ) {
			return $upload;
		}
		self::scrub( $upload['file'], $upload['type'] );
		return $upload;
	}

	public static function scrub( string $path, string $mime ): bool
	{
		if ( ! is_readable( $path ) || ! is_writable( $path ) ) {
			return false;
		}
		return match ( $mime ) {
			'image/jpeg' => self::scrubJpeg( $path ),
			'image/png'  => self::scrubPng( $path ),
			'image/webp' => self::scrubWebp( $path ),
			default      => false,
		};
	}

	private static function scrubJpeg( string $path ): bool
	{
		$image = imagecreatefromjpeg( $path );
		if ( $image === false ) {
			return false;
		}
		$image = self::applyOrientation( $image, $path );
		$ok    = imagejpeg( $image, $path, 90 );
		imagedestroy( $image );
		return $ok;
	}

	private static function scrubPng( string $path ): bool
	{
		$image = imagecreatefrompng( $path );
		if ( $image === false ) {
			return false;
		}
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		$ok = imagepng( $image, $path, 9 );
		imagedestroy( $image );
		return $ok;
	}

	private static function scrubWebp( string $path ): bool
	{
		if ( ! function_exists( 'imagecreatefromwebp' ) ) {
			return false;
		}
		$image = imagecreatefromwebp( $path );
		if ( $image === false ) {
			return false;
		}
		imagesavealpha( $image, true );
		$ok = imagewebp( $image, $path, 90 );
		imagedestroy( $image );
		return $ok;
	}

	private static function applyOrientation( \GdImage $image, string $path ): \GdImage
	{
		if ( ! function_exists( 'exif_read_data' ) ) {
			return $image;
		}
		$exif        = exif_read_data( $path );
		$orientation = is_array( $exif ) ? (int) ( $exif['Orientation'] ?? 1 ) : 1;

		// EXIF orientation values: 3 = upside down, 6 = rotated right, 8 = rotated left.
		$rotated = match ( $orientation ) {
			3       => imagerotate( $image, 180, 0 ),
			6       => imagerotate( $image, -90, 0 ),
			8       => imagerotate( $image, 90, 0 ),
			default => $image,
		};
		return $rotated instanceof \GdImage ? $rotated : $image;
	}

	/**
	 * Stops WordPress copying camera, credit, copyright or capture time into
	 * the attachment record. Width/height data is not part of this array.
	 *
	 * @param array<string, mixed> $meta
	 * @return array<string, mixed>
	 */
	public static function blankMetadata( array $meta ): array
	{
		foreach ( array_keys( $meta ) as $key ) {
			$meta[ $key ] = in_array( $key, array( 'orientation' ), true ) ? 0 : ( is_array( $meta[ $key ] ) ? array() : '' );
		}
		return $meta;
	}
}
