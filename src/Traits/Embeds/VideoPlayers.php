<?php
/**
 * A player for each video site, rebuilt from the id in a URL.
 *
 * @package   SugarCommerce\Embeds
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Embeds\Traits\Embeds;

use SugarCommerce\Embeds\Models\Embed;
use SugarCommerce\Embeds\Models\Platform;

/**
 * Each pulls an id out of a URL, checks it against a strict pattern and
 * builds a fresh source from it: nothing pasted reaches an `src`.
 *
 * @since 1.0.0
 */
trait VideoPlayers {

	/**
	 * A YouTube watch, share, embed, short or live URL.
	 *
	 * Built against youtube-nocookie.com, which serves the same player
	 * without writing tracking cookies until somebody presses play. On a page
	 * that shows a preview nobody asked for, that is the difference between
	 * showing a player and setting a third party's cookie on every visitor.
	 *
	 * @since 1.0.0
	 *
	 * @param string                $host  The normalised host.
	 * @param string                $path  The URL's path.
	 * @param array<string, string> $query The decoded query.
	 *
	 * @return Embed|null Null when no valid video id can be found.
	 */
	private static function youtube( string $host, string $path, array $query ): ?Embed {
		$segments = self::segments( $path );
		$first    = $segments[0] ?? '';

		$id = match ( true ) {
			'youtu.be' === $host                                             => $first,
			'watch' === $first                                               => $query['v'] ?? '',
			in_array( $first, array( 'embed', 'shorts', 'live', 'v' ), true ) => $segments[1] ?? '',
			default                                                          => '',
		};

		if ( 1 !== preg_match( '/^[A-Za-z0-9_-]{11}$/D', $id ) ) {
			return null;
		}

		return new Embed(
			Platform::YouTube,
			'https://www.youtube-nocookie.com/embed/' . $id,
			'https://www.youtube.com/watch?v=' . $id,
			ratio: '16 / 9',
		);
	}

	/**
	 * A Vimeo video, including the unlisted kind.
	 *
	 * An unlisted video carries a hash, either as a second path segment or
	 * as `?h=`. Without it the player answers "private", so it is kept.
	 *
	 * @since 1.0.0
	 *
	 * @param string                $path  The URL's path.
	 * @param array<string, string> $query The decoded query.
	 *
	 * @return Embed|null Null when the id or hash does not fit its pattern.
	 */
	private static function vimeo( string $path, array $query ): ?Embed {
		$segments = self::segments( $path );

		if ( 'video' === ( $segments[0] ?? '' ) ) {
			array_shift( $segments );
		}

		$id   = $segments[0] ?? '';
		$hash = $segments[1] ?? ( $query['h'] ?? '' );

		if ( 1 !== preg_match( '/^[0-9]{6,12}$/D', $id ) ) {
			return null;
		}

		if ( '' !== $hash && 1 !== preg_match( '/^[A-Za-z0-9]{6,32}$/D', $hash ) ) {
			return null;
		}

		$suffix = '' === $hash ? '' : '?h=' . $hash;

		return new Embed(
			Platform::Vimeo,
			'https://player.vimeo.com/video/' . $id . $suffix,
			'https://vimeo.com/' . $id . ( '' === $hash ? '' : '/' . $hash ),
			ratio: '16 / 9',
		);
	}

	/**
	 * A TikTok video.
	 *
	 * The links its app shares (`vm.tiktok.com/…`, `tiktok.com/t/…`) name no
	 * video: only TikTok can say where they go, and nobody is asked here.
	 *
	 * @since 1.0.0
	 *
	 * @param string $path The URL's path.
	 *
	 * @return Embed|null Null for a profile, a short link or a wrong id.
	 */
	private static function tiktok( string $path ): ?Embed {
		$segments = self::segments( $path );

		[ $user, $id ] = match ( true ) {
			'video' === ( $segments[1] ?? '' )                                    => array( $segments[0], $segments[2] ?? '' ),
			in_array( $segments[0] ?? '', array( 'player', 'embed' ), true ) => array( '', (string) end( $segments ) ),
			default                                                               => array( '', '' ),
		};

		if ( 1 !== preg_match( '/^[0-9]{15,20}$/D', $id ) ) {
			return null;
		}

		return new Embed(
			Platform::TikTok,
			'https://www.tiktok.com/player/v1/' . $id,
			// An embed code says whose it is nowhere in its address.
			1 === preg_match( '/^@[A-Za-z0-9._]{1,32}$/D', $user ) ? 'https://www.tiktok.com/' . $user . '/video/' . $id : '',
			ratio: '9 / 16',
		);
	}

	/**
	 * A Loom recording, with or without its title in the address.
	 *
	 * @since 1.0.0
	 *
	 * @param string $path The URL's path.
	 *
	 * @return Embed|null Null for anything but a recording.
	 */
	private static function loom( string $path ): ?Embed {
		$segments = self::segments( $path );

		if ( ! in_array( $segments[0] ?? '', array( 'share', 'embed' ), true )
			|| 1 !== preg_match( '/^(?:[A-Za-z0-9-]{1,200}-)?([0-9a-f]{32})$/D', $segments[1] ?? '', $found ) ) {
			return null;
		}

		return new Embed(
			Platform::Loom,
			'https://www.loom.com/embed/' . $found[1],
			'https://www.loom.com/share/' . $found[1],
			ratio: '16 / 9',
		);
	}

	/**
	 * A TED talk.
	 *
	 * @since 1.0.0
	 *
	 * @param string $path The URL's path.
	 *
	 * @return Embed|null Null for anything but a talk.
	 */
	private static function ted( string $path ): ?Embed {
		$segments = self::segments( $path );
		$talk     = $segments[1] ?? '';

		if ( 'talks' !== ( $segments[0] ?? '' ) || 1 !== preg_match( '/^[a-z0-9_]{3,200}$/D', $talk ) ) {
			return null;
		}

		return new Embed(
			Platform::TED,
			'https://embed.ted.com/talks/' . $talk,
			'https://www.ted.com/talks/' . $talk,
			ratio: '16 / 9',
		);
	}
}
