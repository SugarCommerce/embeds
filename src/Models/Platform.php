<?php
/**
 * The platforms this library knows by name.
 *
 * @package   SugarCommerce\Embeds
 * @copyright Copyright (c) 2026, ArrayPress Limited
 * @license   GPL-2.0-or-later
 * @since     1.0.0
 */

declare( strict_types=1 );

namespace SugarCommerce\Embeds\Models;

use SugarCommerce\Embeds\Logos;

/**
 * A closed list, and that is the feature. Anything not named here is not a
 * platform as far as this library is concerned, which is what lets a caller
 * put the result in an iframe or behind an icon without wondering where it
 * points.
 *
 * Some of these can be embedded and some can only be linked to. Both are
 * useful — an icon in a page footer needs the same host matching as a player
 * does — so link-only platforms are cases here rather than a second list
 * somewhere else.
 *
 * @since 1.0.0
 */
enum Platform: string {

	case YouTube       = 'youtube';
	case Vimeo         = 'vimeo';
	case SoundCloud    = 'soundcloud';
	case Bandcamp      = 'bandcamp';
	case Spotify       = 'spotify';
	case X             = 'x';
	case Instagram     = 'instagram';
	case TikTok        = 'tiktok';
	case Kick          = 'kick';
	case Twitch        = 'twitch';
	case Facebook      = 'facebook';
	case Threads       = 'threads';
	case Bluesky       = 'bluesky';
	case GitHub        = 'github';
	case Discord       = 'discord';
	case Loom          = 'loom';
	case TED           = 'ted';
	case Mixcloud      = 'mixcloud';
	case AppleMusic    = 'apple-music';
	case ApplePodcasts = 'apple-podcasts';
	case Deezer        = 'deezer';

	/**
	 * The hosts that belong to this platform.
	 *
	 * Exact hosts, compared with `===` after a `www.` prefix is removed.
	 * Never a suffix test: `str_ends_with( $host, 'youtube.com' )` is true
	 * of `notyoutube.com`, and that one line is how an allow-list becomes a
	 * redirect to anywhere.
	 *
	 * Subdomains that genuinely vary — a Bandcamp artist page — are handled
	 * in Embeds::match_host(), not by loosening anything here.
	 *
	 * @since 1.0.0
	 *
	 * @return list<string> Lower-case hosts without a `www.` prefix.
	 */
	public function hosts(): array {
		return match ( $this ) {
			self::YouTube       => array( 'youtube.com', 'm.youtube.com', 'youtu.be', 'youtube-nocookie.com' ),
			self::Vimeo         => array( 'vimeo.com', 'player.vimeo.com' ),
			self::SoundCloud    => array( 'soundcloud.com', 'm.soundcloud.com', 'on.soundcloud.com' ),
			self::Bandcamp      => array( 'bandcamp.com' ),
			self::Spotify       => array( 'open.spotify.com', 'play.spotify.com' ),
			self::X             => array( 'x.com', 'twitter.com' ),
			self::Instagram     => array( 'instagram.com' ),
			self::TikTok        => array( 'tiktok.com', 'm.tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com' ),
			self::Kick          => array( 'kick.com' ),
			self::Twitch        => array( 'twitch.tv' ),
			self::Facebook      => array( 'facebook.com', 'fb.com' ),
			self::Threads       => array( 'threads.net', 'threads.com' ),
			self::Bluesky       => array( 'bsky.app' ),
			self::GitHub        => array( 'github.com' ),
			self::Discord       => array( 'discord.gg', 'discord.com' ),
			self::Loom          => array( 'loom.com' ),
			self::TED           => array( 'ted.com', 'embed.ted.com' ),
			self::Mixcloud      => array( 'mixcloud.com', 'm.mixcloud.com', 'player-widget.mixcloud.com' ),
			self::AppleMusic    => array( 'music.apple.com', 'embed.music.apple.com' ),
			self::ApplePodcasts => array( 'podcasts.apple.com', 'embed.podcasts.apple.com' ),
			self::Deezer        => array( 'deezer.com', 'widget.deezer.com', 'link.deezer.com' ),
		};
	}

	/**
	 * What to call it on screen.
	 *
	 * @since 1.0.0
	 *
	 * @return string The platform's own spelling of its name.
	 */
	public function label(): string {
		return match ( $this ) {
			self::YouTube       => 'YouTube',
			self::Vimeo         => 'Vimeo',
			self::SoundCloud    => 'SoundCloud',
			self::Bandcamp      => 'Bandcamp',
			self::Spotify       => 'Spotify',
			self::X             => 'X',
			self::Instagram     => 'Instagram',
			self::TikTok        => 'TikTok',
			self::Kick          => 'Kick',
			self::Twitch        => 'Twitch',
			self::Facebook      => 'Facebook',
			self::Threads       => 'Threads',
			self::Bluesky       => 'Bluesky',
			self::GitHub        => 'GitHub',
			self::Discord       => 'Discord',
			self::Loom          => 'Loom',
			self::TED           => 'TED',
			self::Mixcloud      => 'Mixcloud',
			self::AppleMusic    => 'Apple Music',
			self::ApplePodcasts => 'Apple Podcasts',
			self::Deezer        => 'Deezer',
		};
	}

	/**
	 * Whether this platform has a player worth framing.
	 *
	 * X, Instagram, Facebook, Threads and Bluesky frame a post, not a player:
	 * words and replies at a height only their own script knows. Twitch's
	 * player has to be told every domain it will appear on, and one told wrong
	 * is a black box rather than an error. All are recognised, and linked to.
	 *
	 * @since 1.0.0
	 *
	 * @return bool True when Embeds::embed() can build a player for it.
	 */
	public function embeddable(): bool {
		return match ( $this ) {
			self::YouTube, self::Vimeo, self::TikTok, self::Loom, self::TED,
			self::SoundCloud, self::Bandcamp, self::Spotify, self::Mixcloud, self::AppleMusic, self::ApplePodcasts, self::Deezer => true,
			default => false,
		};
	}

	/**
	 * Whether this platform's player plays sound alone: a track, an album, an
	 * episode, a mix -- no picture moving. With origins(), the places a
	 * script that frames only audio players may frame from.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function audio(): bool {
		return match ( $this ) {
			self::SoundCloud, self::Bandcamp, self::Spotify, self::Mixcloud, self::AppleMusic, self::ApplePodcasts, self::Deezer => true,
			default => false,
		};
	}

	/**
	 * The origin an embed for this platform is served from.
	 *
	 * This is what belongs in a `frame-src` content security policy
	 * directive. It is not always a host the caller pasted: a SoundCloud
	 * track lives on soundcloud.com and its player on w.soundcloud.com.
	 *
	 * @since 1.0.0
	 *
	 * @return string The origin, or '' when the platform has no embed.
	 */
	public function origin(): string {
		return match ( $this ) {
			self::YouTube       => 'https://www.youtube-nocookie.com',
			self::Vimeo         => 'https://player.vimeo.com',
			self::SoundCloud    => 'https://w.soundcloud.com',
			self::Bandcamp      => 'https://bandcamp.com',
			self::Spotify       => 'https://open.spotify.com',
			self::TikTok        => 'https://www.tiktok.com',
			self::Loom          => 'https://www.loom.com',
			self::TED           => 'https://embed.ted.com',
			self::Mixcloud      => 'https://player-widget.mixcloud.com',
			self::AppleMusic    => 'https://embed.music.apple.com',
			self::ApplePodcasts => 'https://embed.podcasts.apple.com',
			self::Deezer        => 'https://widget.deezer.com',
			default             => '',
		};
	}

	/**
	 * The platform's logo, as a file, in its own colour.
	 *
	 * For an `<img>`, or to hand to another icon renderer.
	 *
	 * @since 1.0.0
	 *
	 * @return string An absolute path, or '' when there is no file for it.
	 */
	public function logo(): string {
		return Logos::file( $this );
	}

	/**
	 * The platform's logo as an inline SVG element.
	 *
	 * `currentColor` and no stroke, so it takes the colour of the link around
	 * it and a hover state needs no second rule. Hidden from screen readers:
	 * the link it sits in carries the name, and a reader announcing "image"
	 * before it is noise.
	 *
	 * @since 1.0.0
	 *
	 * @param string $class Classes for sizing and colour, e.g. `h-5 w-5`.
	 *                      '' for none.
	 *
	 * @return string The `<svg>` element, its attributes escaped, or '' when
	 *                there is no file for it.
	 */
	public function icon( string $class = '' ): string {
		return Logos::svg( $this, $class );
	}

	/**
	 * Every embed origin, for a content security policy.
	 *
	 * Generated from the cases rather than written out again, so adding a
	 * platform cannot leave a policy behind.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, self> $only Limit to these platforms. Empty means all.
	 *
	 * @return list<string> Distinct origins, each `https://` and no path.
	 */
	public static function origins( array $only = array() ): array {
		$cases = $only ?: self::cases();

		return array_values( array_unique( array_filter( array_map(
			static fn( self $platform ): string => $platform->origin(),
			$cases
		) ) ) );
	}
}
