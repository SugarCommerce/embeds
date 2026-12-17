<?php
/**
 * The platforms' logos: the files in assets/logos.
 *
 * @package   SugarCommerce\Embeds
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Embeds;

use SugarCommerce\Embeds\Models\Platform;

/**
 * One SVG a platform, named by its value: `youtube.svg`, `apple-music.svg`. A
 * 24 grid and one shape, filled with the platform's own colour, so a file is
 * its logo as it stands in an `<img>`; written into a page (svg()) it takes
 * the colour of the text around it instead.
 *
 * They ship with the package, so a page showing one asks nobody else for it.
 * `bin/update-logos.php` fetches them; where they are from is in
 * assets/logos/README.md.
 *
 * @since 1.0.0
 */
final class Logos {

	/**
	 * Each shape read from its file, by platform.
	 *
	 * @since 1.0.0
	 *
	 * @var array<string, string>
	 */
	private static array $shapes = array();

	/**
	 * The folder they are in.
	 *
	 * @since 1.0.0
	 *
	 * @return string An absolute path, no trailing slash.
	 */
	public static function dir(): string {
		return dirname( __DIR__ ) . '/assets/logos';
	}

	/**
	 * A platform's logo.
	 *
	 * @since 1.0.0
	 *
	 * @param Platform $platform The platform.
	 *
	 * @return string Its file's path, or '' for none.
	 */
	public static function file( Platform $platform ): string {
		$path = self::dir() . '/' . $platform->value . '.svg';

		return is_readable( $path ) ? $path : '';
	}

	/**
	 * A platform's logo as markup, in the colour of the text around it.
	 *
	 * @since 1.0.0
	 *
	 * @param Platform $platform   The platform.
	 * @param string   $class_name Classes, or '' for none.
	 *
	 * @return string The `<svg>` element, its attributes escaped, or ''.
	 */
	public static function svg( Platform $platform, string $class_name = '' ): string {
		$shape = self::shape( $platform );

		return '' === $shape ? '' : sprintf(
			'<svg%s viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="%s"/></svg>',
			'' === $class_name ? '' : ' class="' . esc_attr( $class_name ) . '"',
			esc_attr( $shape )
		);
	}

	/**
	 * The shape in a platform's file.
	 *
	 * @since 1.0.0
	 *
	 * @param Platform $platform The platform.
	 *
	 * @return string The path's `d`, or ''.
	 */
	private static function shape( Platform $platform ): string {
		if ( ! isset( self::$shapes[ $platform->value ] ) ) {
			$file = self::file( $platform );
			$svg  = '' === $file ? '' : (string) file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A file of this package's own.

			self::$shapes[ $platform->value ] = 1 === preg_match( '/<path d="([^"]+)"/', $svg, $found ) ? $found[1] : '';
		}

		return self::$shapes[ $platform->value ];
	}
}
