<?php
/**
 * Fetches every platform's logo into assets/logos.
 *
 * From Simple Icons (https://simpleicons.org): its shape, drawn from the
 * platform's own artwork, and the platform's own colour. One file is written
 * for each case of `Platform`, so after adding one, or to bring the logos up
 * to date, run this and commit what changed.
 *
 * Usage:
 *
 *     php bin/update-logos.php <version>
 *     php bin/update-logos.php 16.41.0
 *
 * Arguments:
 *
 *     <version>  a version of the `simple-icons` npm package, read from
 *                jsDelivr. Note it in assets/logos/README.md.
 *
 * Exit status: 0 when every logo is written; 1 when the version is missing or
 * wrong, or when Simple Icons has no logo for a platform (it says which, and
 * leaves the file there is).
 *
 * @package SugarCommerce\Embeds
 */

declare( strict_types=1 );

require dirname( __DIR__ ) . '/vendor/autoload.php';

use SugarCommerce\Embeds\Logos;
use SugarCommerce\Embeds\Models\Platform;

$version = $argv[1] ?? '';

if ( 1 !== preg_match( '/^\d+\.\d+\.\d+\z/', $version ) ) {
	fwrite( STDERR, "Usage: php bin/update-logos.php <version>, such as 16.41.0\n" );
	exit( 1 );
}

$source = "https://cdn.jsdelivr.net/npm/simple-icons@$version";
$listed = json_decode( (string) @file_get_contents( "$source/data/simple-icons.json" ), true );

if ( ! is_array( $listed ) ) {
	fwrite( STDERR, "simple-icons $version could not be read.\n" );
	exit( 1 );
}

$colours = array_column( $listed, 'hex', 'title' );
$missing = array();

foreach ( Platform::cases() as $platform ) {
	$slug   = str_replace( '-', '', $platform->value );
	$svg    = (string) @file_get_contents( "$source/icons/$slug.svg" );
	$colour = $colours[ $platform->label() ] ?? '';

	// The shape alone: its title is the page's to say, and nothing else in
	// somebody else's file belongs in this package.
	if ( 1 !== preg_match( '/<path d="([MmZzLlHhVvCcSsQqTtAa0-9.,\s-]+)"/', $svg, $found ) || 1 !== preg_match( '/^[0-9A-F]{6}\z/', $colour ) ) {
		$missing[] = $platform->label();
		continue;
	}

	file_put_contents(
		Logos::dir() . "/$platform->value.svg",
		sprintf( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="#%s"><path d="%s"/></svg>' . "\n", $colour, $found[1] )
	);
	echo "$platform->value.svg\n";
}

if ( array() !== $missing ) {
	fwrite( STDERR, 'No logo for ' . implode( ', ', $missing ) . ".\n" );
	exit( 1 );
}
