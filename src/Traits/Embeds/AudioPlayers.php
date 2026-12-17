<?php
/**
 * A player for each audio site, rebuilt from the id in a URL.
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
use SugarCommerce\Embeds\Models\Theme;

/**
 * As VideoPlayers: an id, checked, and a fresh source. A player here is drawn
 * at a height of its own, for one track or for a list.
 *
 * @since 1.0.0
 */
trait AudioPlayers {

	/**
	 * A SoundCloud track or set.
	 *
	 * The player takes the page URL rather than an id, so this is the one
	 * platform where a URL is passed on — after being rebuilt segment by
	 * segment from parts that each matched a pattern, and encoded into a
	 * query parameter rather than a path.
	 *
	 * @since 1.0.0
	 *
	 * @param string $path The URL's path.
	 *
	 * @return Embed|null Null for anything but a track or a set.
	 */
	private static function soundcloud( string $path ): ?Embed {
		$segments = self::segments( $path );
		$count    = count( $segments );

		if ( 2 !== $count && 3 !== $count ) {
			return null;
		}

		if ( 3 === $count && 'sets' !== $segments[1] ) {
			return null;
		}

		foreach ( $segments as $segment ) {
			if ( 1 !== preg_match( '/^[A-Za-z0-9_-]{1,80}$/D', $segment ) ) {
				return null;
			}
		}

		$url = 'https://soundcloud.com/' . implode( '/', $segments );

		return new Embed(
			Platform::SoundCloud,
			// No colour parameter: the accent is the only thing the widget
			// takes and its default is SoundCloud's own, which is the one
			// colour guaranteed to look deliberate on their white player.
			'https://w.soundcloud.com/player/?url=' . rawurlencode( $url )
				. '&visual=false&hide_related=true&show_comments=false&show_teaser=false',
			$url,
			// SoundCloud's compact player is 166px and does not reflow. A set
			// needs room for the track list.
			height: 3 === $count ? 450 : 166,
		);
	}

	/**
	 * A Spotify track, album, playlist, show, episode or artist.
	 *
	 * @since 1.0.0
	 *
	 * @param string $path The URL's path.
	 *
	 * @return Embed|null Null for any other kind, or an id of the wrong shape.
	 */
	private static function spotify( string $path ): ?Embed {
		$segments = self::segments( $path );

		// open.spotify.com/intl-de/track/… — a localised share link.
		if ( 1 === preg_match( '/^intl-[a-z]{2}$/D', $segments[0] ?? '' ) ) {
			array_shift( $segments );
		}

		if ( 'embed' === ( $segments[0] ?? '' ) ) {
			array_shift( $segments );
		}

		$kind = $segments[0] ?? '';
		$id   = $segments[1] ?? '';

		if ( ! in_array( $kind, array( 'track', 'album', 'playlist', 'episode', 'show', 'artist' ), true ) ) {
			return null;
		}

		if ( 1 !== preg_match( '/^[A-Za-z0-9]{22}$/D', $id ) ) {
			return null;
		}

		return new Embed(
			Platform::Spotify,
			'https://open.spotify.com/embed/' . $kind . '/' . $id,
			'https://open.spotify.com/' . $kind . '/' . $id,
			height: in_array( $kind, array( 'track', 'episode' ), true ) ? 152 : 352,
		);
	}

	/**
	 * A Bandcamp player, and only a player.
	 *
	 * An artist page cannot be turned into an embed: the player is addressed
	 * by a numeric album or track id that appears nowhere in the page URL,
	 * only in the page's HTML. So this accepts the URL Bandcamp's own "Share
	 * / Embed" panel produces, and rebuilds it from the two values that
	 * matter — everything else in that URL is styling we choose ourselves.
	 *
	 * @since 1.0.0
	 *
	 * @param string $host  The normalised host.
	 * @param string $path  The URL's path.
	 * @param Theme  $theme The page the player will land on.
	 *
	 * @return Embed|null Null for anything but an album or track player URL.
	 */
	private static function bandcamp( string $host, string $path, Theme $theme = Theme::Light ): ?Embed {
		if ( 'bandcamp.com' !== $host ) {
			return null;
		}

		$segments = self::segments( $path );

		if ( 'EmbeddedPlayer' !== array_shift( $segments ) ) {
			return null;
		}

		$options = array();

		foreach ( $segments as $segment ) {
			if ( 1 !== preg_match( '/^([a-z]+)=([A-Za-z0-9]+)$/D', $segment, $found ) ) {
				return null;
			}

			$options[ $found[1] ] = $found[2];
		}

		$kind = match ( true ) {
			isset( $options['album'] ) => 'album',
			isset( $options['track'] ) => 'track',
			default                    => '',
		};

		if ( '' === $kind || 1 !== preg_match( '/^[0-9]{1,20}$/D', $options[ $kind ] ) ) {
			return null;
		}

		return new Embed(
			Platform::Bandcamp,
			'https://bandcamp.com/EmbeddedPlayer/' . $kind . '=' . $options[ $kind ]
				. '/size=large/bgcol=' . $theme->background() . '/linkcol=' . $theme->accent()
				. '/tracklist=false/transparent=true/',
			// The page this player belongs to is not derivable from it.
			'',
			height: 'album' === $kind ? 470 : 120,
		);
	}

	/**
	 * A Mixcloud show or playlist, by its page or its player.
	 *
	 * The player takes the page's path, as SoundCloud's takes its URL, and
	 * it is rebuilt the same way: from segments that each matched a pattern.
	 *
	 * @since 1.0.0
	 *
	 * @param string                $path  The URL's path.
	 * @param array<string, string> $query The decoded query.
	 *
	 * @return Embed|null Null for a profile, or one of its tabs.
	 */
	private static function mixcloud( string $path, array $query ): ?Embed {
		$segments = self::segments( $path );

		if ( 'widget' === ( $segments[0] ?? '' ) ) {
			$segments = self::segments( (string) preg_replace( '~^https://www\.mixcloud\.com(?=/)~', '', $query['feed'] ?? '' ) );
		}

		$list = 3 === count( $segments ) && 'playlists' === $segments[1];

		if ( ! $list && ( 2 !== count( $segments ) || in_array( $segments[1], array( 'uploads', 'favorites', 'listens', 'playlists', 'posts', 'stream', 'followers', 'following' ), true ) ) ) {
			return null;
		}

		foreach ( $segments as $segment ) {
			if ( 1 !== preg_match( '/^(?:[A-Za-z0-9_-]|%[0-9A-Fa-f]{2}){1,200}$/D', $segment ) ) {
				return null;
			}
		}

		$page = '/' . implode( '/', $segments ) . '/';

		return new Embed(
			Platform::Mixcloud,
			'https://player-widget.mixcloud.com/widget/iframe/?hide_cover=1&feed=' . rawurlencode( $page ),
			'https://www.mixcloud.com' . $page,
			height: 120,
		);
	}

	/**
	 * An Apple Music song, album or playlist.
	 *
	 * A song is `?i=` on its album as often as a page of its own. The name in
	 * the address is for reading, and is left out.
	 *
	 * @since 1.0.0
	 *
	 * @param string                $path  The URL's path.
	 * @param array<string, string> $query The decoded query.
	 *
	 * @return Embed|null Null for an artist, a video or a station.
	 */
	private static function apple_music( string $path, array $query ): ?Embed {
		$segments = self::segments( $path );
		$country  = $segments[0] ?? '';
		$kind     = $segments[1] ?? '';
		$id       = count( $segments ) > 2 ? (string) end( $segments ) : '';
		$song     = 'album' === $kind ? self::apple_item( $query ) : '';

		if ( 1 !== preg_match( '/^[a-z]{2}$/D', $country )
			|| ! in_array( $kind, array( 'song', 'album', 'playlist' ), true )
			|| 1 !== preg_match( 'playlist' === $kind ? '/^pl\.[A-Za-z0-9-]{5,60}$/D' : '/^[0-9]{5,15}$/D', $id ) ) {
			return null;
		}

		$page = '/' . $country . '/' . $kind . '/' . $id . $song;

		return new Embed(
			Platform::AppleMusic,
			'https://embed.music.apple.com' . $page,
			'https://music.apple.com' . $page,
			height: 'song' === $kind || '' !== $song ? 175 : 450,
		);
	}

	/**
	 * An Apple Podcasts show, or one episode of it.
	 *
	 * @since 1.0.0
	 *
	 * @param string                $path  The URL's path.
	 * @param array<string, string> $query The decoded query.
	 *
	 * @return Embed|null Null for anything but a podcast.
	 */
	private static function apple_podcasts( string $path, array $query ): ?Embed {
		$segments = self::segments( $path );
		$country  = $segments[0] ?? '';
		$id       = (string) end( $segments );

		if ( 1 !== preg_match( '/^[a-z]{2}$/D', $country ) || 'podcast' !== ( $segments[1] ?? '' ) || 1 !== preg_match( '/^id[0-9]{5,15}$/D', $id ) ) {
			return null;
		}

		$page = '/' . $country . '/podcast/' . $id . self::apple_item( $query );

		return new Embed(
			Platform::ApplePodcasts,
			'https://embed.podcasts.apple.com' . $page,
			'https://podcasts.apple.com' . $page,
			height: 175,
		);
	}

	/**
	 * The one song or episode an Apple address is to, on its album's or
	 * show's page.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, string> $query The decoded query.
	 *
	 * @return string `?i=…`, or '' for the whole of it.
	 */
	private static function apple_item( array $query ): string {
		return 1 === preg_match( '/^[0-9]{5,15}$/D', $query['i'] ?? '' ) ? '?i=' . $query['i'] : '';
	}

	/**
	 * A Deezer track, album, playlist, podcast or episode, by its page or
	 * its player.
	 *
	 * @since 1.0.0
	 *
	 * @param string $path  The URL's path.
	 * @param Theme  $theme The page the player will land on.
	 *
	 * @return Embed|null Null for any other kind, and for a short link, which
	 *                    only Deezer can follow.
	 */
	private static function deezer( string $path, Theme $theme = Theme::Light ): ?Embed {
		$segments = self::segments( $path );

		// widget.deezer.com/widget/dark/…, then deezer.com/fr/….
		if ( 'widget' === ( $segments[0] ?? '' ) ) {
			$segments = array_slice( $segments, 2 );
		} elseif ( 1 === preg_match( '/^[a-z]{2}$/D', $segments[0] ?? '' ) ) {
			array_shift( $segments );
		}

		$kind = $segments[0] ?? '';
		$id   = $segments[1] ?? '';

		if ( ! in_array( $kind, array( 'track', 'album', 'playlist', 'show', 'episode' ), true ) || 1 !== preg_match( '/^[0-9]{1,15}$/D', $id ) ) {
			return null;
		}

		return new Embed(
			Platform::Deezer,
			'https://widget.deezer.com/widget/' . ( Theme::Dark === $theme ? 'dark' : 'light' ) . '/' . $kind . '/' . $id,
			'https://www.deezer.com/' . $kind . '/' . $id,
			height: in_array( $kind, array( 'track', 'episode' ), true ) ? 150 : 300,
		);
	}
}
