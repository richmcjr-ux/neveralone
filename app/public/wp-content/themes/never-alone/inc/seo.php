<?php
/**
 * Lightweight SEO foundations for the Never Alone theme.
 *
 * This layer intentionally backs off when a major SEO plugin is present.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'na_get_detected_major_seo_plugin_name' ) ) {
	function na_get_detected_major_seo_plugin_name(): string {
		if ( defined( 'WPSEO_VERSION' ) || class_exists( 'WPSEO_Frontend' ) ) {
			return 'Yoast SEO';
		}

		if ( defined( 'RANK_MATH_VERSION' ) || function_exists( 'rank_math' ) || class_exists( 'RankMath' ) ) {
			return 'Rank Math';
		}

		if ( defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' ) || class_exists( 'AIOSEO\\Plugin\\AIOSEO' ) ) {
			return 'All in One SEO';
		}

		if ( defined( 'SEOPRESS_VERSION' ) || function_exists( 'seopress_init' ) || class_exists( 'SEOPress' ) ) {
			return 'SEOPress';
		}

		return '';
	}
}

if ( ! function_exists( 'na_has_major_seo_plugin' ) ) {
	function na_has_major_seo_plugin(): bool {
		return (bool) apply_filters( 'na_has_major_seo_plugin', '' !== na_get_detected_major_seo_plugin_name() );
	}
}

if ( ! function_exists( 'na_get_page_seo_meta' ) ) {
	function na_get_page_seo_meta(): array {
		$slug = na_get_current_seo_slug();
		$map  = array(
			'home'                 => array(
				'title'       => 'Never Alone Gaming | Find VR Squads, Lobbies & Gaming Friends',
				'description' => 'Join Never Alone Gaming to find VR players, create lobbies, meet squadmates, customize your avatar, and never jump into multiplayer alone again.',
			),
			'lobbies'              => array(
				'title'       => 'Gaming Lobbies | Join VR & Cross-Platform Squads',
				'description' => 'Browse public gaming lobbies for VR and cross-platform games. Join squads, find players, and jump into your next session with Never Alone.',
			),
			'create-lobby'         => array(
				'title'       => 'Create a Gaming Lobby | Host Your Next Squad Session',
				'description' => 'Start a VR or cross-platform gaming lobby, invite squadmates, add voice links, and connect with players ready to join your next match.',
			),
			'games'                => array(
				'title'       => 'Supported Games | VR & Cross-Platform Game Communities',
				'description' => 'Explore Never Alone game communities for Ghosts of Tabor, Contractors Showdown, ARC Raiders, VRChat, Fortnite, Helldivers 2, and more.',
			),
			'events'               => array(
				'title'       => 'Gaming Events | Tournaments, Meetups & VR Hangouts',
				'description' => 'Join Never Alone events, tournaments, co-op nights, VR hangouts, and squad meetups built for players who want to connect before they play.',
			),
			'find-players'         => array(
				'title'       => 'Find Gaming Friends | Match with VR & Cross-Platform Players',
				'description' => 'Find squadmates for VR, tactical shooters, co-op games, and cross-platform sessions. Match with players who fit your games, style, and comms.',
			),
			'matchmaking'          => array(
				'title'       => 'Gaming Matchmaking | Find Better Squadmates Faster',
				'description' => 'Use Never Alone matchmaking to discover compatible players based on games, platforms, play style, communication preferences, and squad fit.',
			),
			'match-profile'        => array(
				'title'       => 'Match Profile | Set Your Games, Platforms & Squad Preferences',
				'description' => 'Build your Never Alone match profile with your favorite games, platforms, play style, comms preferences, and availability to improve squad matches.',
			),
			'friends'              => array(
				'title'       => 'Gaming Friends | Manage Friend Requests & Squad Connections',
				'description' => 'Send friend requests, accept squad invites, manage your gaming friends, and stay connected with players across the Never Alone community.',
			),
			'dashboard'            => array(
				'title'       => 'Player Dashboard | Status, XP, Friends & Squad Activity',
				'description' => 'Track your Never Alone player profile, update your status, view XP and points, manage friend alerts, and see available squadmates.',
			),
			'app'                  => array(
				'title'       => 'Never Alone App | Mobile Squad Hub for Gamers',
				'description' => 'Open the Never Alone app to manage your status, find lobbies, connect with friends, customize your avatar, and launch your next squad session.',
			),
			'avatars'              => array(
				'title'       => 'Gaming Avatars | Customize Your Never Alone Player Profile',
				'description' => 'Customize your Never Alone avatar, unlock profile cosmetics, show your status, and build a player identity that stands out in the lobby.',
			),
			'rewards'              => array(
				'title'       => 'Rewards & Squad Points | Earn XP, Badges and Avatar Unlocks',
				'description' => 'Earn XP, Squad Points, badges, and avatar unlocks as you join lobbies, connect with players, attend events, and grow your Never Alone profile.',
			),
			'points-rules'         => array(
				'title'       => 'XP & Squad Points Rules | Never Alone Gaming Rewards',
				'description' => 'Learn how Never Alone players earn XP, Squad Points, badges, lobby perks, avatar cosmetics, merch rewards, and community achievements.',
			),
			'leaderboards'         => array(
				'title'       => 'Gaming Leaderboards | Top Players, XP Rankings & Squad Points',
				'description' => 'See top Never Alone players, XP leaders, squad point rankings, badges, and community achievements across VR and cross-platform games.',
			),
			'leaderboard'          => array(
				'title'       => 'Gaming Leaderboards | Top Players, XP Rankings & Squad Points',
				'description' => 'See top Never Alone players, XP leaders, squad point rankings, badges, and community achievements across VR and cross-platform games.',
			),
			'streamer-program'     => array(
				'title'       => 'Streamer Program | Never Alone Gaming',
				'description' => 'Join the Never Alone Creator Program to host lobbies, grow your squad, earn rewards, share clips, promote creator gear, and get featured in the gaming community.',
			),
			'creator-hub'          => array(
				'title'       => 'Creator Hub | Never Alone Gaming',
				'description' => 'Tools for streamers, squad leaders, and gaming creators to host lobbies, grow communities, promote gear, and build squads on Never Alone.',
			),
			'streamer-rules'       => array(
				'title'       => 'Streamer Rewards Rules | Never Alone Creator Program',
				'description' => 'Learn how Never Alone streamers and creators earn XP, Squad Points, merch credit, featured placement, badges, and creator rewards.',
			),
			'community-guidelines' => array(
				'title'       => 'Community Guidelines | Safe, Respectful Gaming Starts Here',
				'description' => 'Read the Never Alone community guidelines for respectful play, lobby conduct, reporting, moderation, and building safer gaming connections.',
			),
			'support'              => array(
				'title'       => 'Support | Get Help with Never Alone Gaming',
				'description' => 'Need help with your account, lobbies, friends, avatars, reports, or the Never Alone app? Visit support for answers and community assistance.',
			),
			'sitemap'              => array(
				'title'       => 'Sitemap | Never Alone Gaming',
				'description' => 'Browse the Never Alone public sitemap for lobbies, games, events, rewards, squads, trophy clips, community pages, support, and XML sitemap access.',
			),
			'register'             => array(
				'title'       => 'Create Account | Join Never Alone Gaming',
				'description' => 'Create your free Never Alone account to find squadmates, join lobbies, customize your avatar, earn XP, and connect with the gaming community.',
			),
			'login'                => array(
				'title'       => 'Login | Access Your Never Alone Gaming Account',
				'description' => 'Log in to Never Alone Gaming to manage your profile, update your status, join lobbies, connect with friends, and open your squad hub.',
			),
			'membership'           => array(
				'title'       => 'Never Alone Membership | Free, Plus & Pro Creator Plans',
				'description' => 'Compare Never Alone Free, Plus, and Pro Creator plans for AI matchmaking, voice intros, premium lobby banners, Trophy Clips, squads, creator tools, events, and rewards.',
			),
			'trophy-clips'         => array(
				'title'       => 'Trophy Clips | Submit Raid Highlights & Vote for Best Clips',
				'description' => 'Submit trophy clips, vote on the best raid highlights, celebrate squad wins, and compete for XP, Squad Points, badges, and merch rewards.',
			),
			'merch'                => array(
				'title'       => 'Never Alone Merch | VR Gaming Hoodies, Shirts & Squad Gear',
				'description' => 'Shop Never Alone merch for VR gamers, squadmates, streamers, and community members. Gear up with hoodies, shirts, stickers, and more.',
			),
		);

		$fallback = array(
			'title'       => 'Never Alone Gaming | Find Your Squad',
			'description' => 'Find VR and cross-platform players, join lobbies, build your profile, and never play alone again with Never Alone Gaming.',
		);

		$meta = $map[ $slug ] ?? $fallback;

		return apply_filters( 'na_page_seo_meta', $meta, $slug );
	}
}

if ( ! function_exists( 'na_get_current_seo_slug' ) ) {
	function na_get_current_seo_slug(): string {
		if ( is_front_page() ) {
			return 'home';
		}

		if ( is_page() ) {
			$post_id = get_queried_object_id();
			$slug    = $post_id ? get_post_field( 'post_name', $post_id ) : '';

			return sanitize_title( (string) $slug );
		}

		if ( is_post_type_archive( 'game_lobby' ) ) {
			return 'lobbies';
		}

		return '';
	}
}

if ( ! function_exists( 'na_filter_document_title' ) ) {
	function na_filter_document_title( string $title ): string {
		if ( is_admin() || is_feed() || na_has_major_seo_plugin() ) {
			return $title;
		}

		$meta = na_get_page_seo_meta();

		return wp_strip_all_tags( $meta['title'] ?? $title );
	}
}

if ( ! function_exists( 'na_get_seo_canonical_url' ) ) {
	function na_get_seo_canonical_url(): string {
		if ( is_front_page() ) {
			return home_url( '/' );
		}

		if ( is_singular() ) {
			$permalink = get_permalink( get_queried_object_id() );

			return $permalink ? $permalink : home_url( '/' );
		}

		if ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			$post_type = is_array( $post_type ) ? reset( $post_type ) : $post_type;
			$link      = $post_type ? get_post_type_archive_link( (string) $post_type ) : '';

			if ( $link ) {
				return $link;
			}
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$term = get_queried_object();
			$link = $term instanceof WP_Term ? get_term_link( $term ) : '';

			if ( is_string( $link ) && '' !== $link ) {
				return $link;
			}
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		$path        = wp_parse_url( $request_uri, PHP_URL_PATH );

		return home_url( is_string( $path ) && '' !== $path ? $path : '/' );
	}
}

if ( ! function_exists( 'na_get_seo_image_url' ) ) {
	function na_get_seo_image_url(): string {
		$candidates = array(
			'assets/images/social-preview.webp',
			'assets/images/home-hero-collage.webp',
			'assets/images/app-icon-512.png',
		);

		foreach ( $candidates as $relative_path ) {
			if ( file_exists( get_template_directory() . '/' . $relative_path ) ) {
				return get_template_directory_uri() . '/' . $relative_path;
			}
		}

		return get_template_directory_uri() . '/assets/images/app-icon-512.png';
	}
}

if ( ! function_exists( 'na_get_seo_logo_url' ) ) {
	function na_get_seo_logo_url(): string {
		$custom_logo_id = absint( get_theme_mod( 'custom_logo' ) );

		if ( $custom_logo_id ) {
			$logo_url = wp_get_attachment_image_url( $custom_logo_id, 'full' );

			if ( $logo_url ) {
				return $logo_url;
			}
		}

		if ( file_exists( get_template_directory() . '/assets/images/app-icon-512.png' ) ) {
			return get_template_directory_uri() . '/assets/images/app-icon-512.png';
		}

		return na_get_seo_image_url();
	}
}

if ( ! function_exists( 'na_get_seo_og_type' ) ) {
	function na_get_seo_og_type(): string {
		return is_front_page() ? 'website' : 'article';
	}
}

if ( ! function_exists( 'na_output_seo_meta' ) ) {
	function na_output_seo_meta(): void {
		if ( is_admin() || is_feed() || is_robots() || na_has_major_seo_plugin() ) {
			return;
		}

		$meta        = na_get_page_seo_meta();
		$title       = wp_strip_all_tags( $meta['title'] ?? 'Never Alone Gaming | Find Your Squad' );
		$description = wp_strip_all_tags( $meta['description'] ?? 'Find VR and cross-platform players, join lobbies, build your profile, and never play alone again with Never Alone Gaming.' );
		$canonical   = na_get_seo_canonical_url();
		$image       = na_get_seo_image_url();
		$site_name   = 'Never Alone Gaming';
		?>
		<meta name="description" content="<?php echo esc_attr( $description ); ?>">
		<link rel="canonical" href="<?php echo esc_url( $canonical ); ?>">
		<meta property="og:locale" content="<?php echo esc_attr( get_locale() ); ?>">
		<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
		<meta property="og:description" content="<?php echo esc_attr( $description ); ?>">
		<meta property="og:url" content="<?php echo esc_url( $canonical ); ?>">
		<meta property="og:site_name" content="<?php echo esc_attr( $site_name ); ?>">
		<meta property="og:type" content="<?php echo esc_attr( na_get_seo_og_type() ); ?>">
		<meta property="og:image" content="<?php echo esc_url( $image ); ?>">
		<meta property="og:image:alt" content="<?php esc_attr_e( 'Never Alone Gaming', 'never-alone' ); ?>">
		<meta name="twitter:card" content="summary_large_image">
		<meta name="twitter:title" content="<?php echo esc_attr( $title ); ?>">
		<meta name="twitter:description" content="<?php echo esc_attr( $description ); ?>">
		<meta name="twitter:image" content="<?php echo esc_url( $image ); ?>">
		<?php
	}
}

if ( ! function_exists( 'na_output_seo_schema' ) ) {
	function na_output_seo_schema(): void {
		if ( is_admin() || is_feed() || is_robots() || na_has_major_seo_plugin() ) {
			return;
		}

		$schema = array(
			array(
				'@context' => 'https://schema.org',
				'@type'    => 'Organization',
				'name'     => 'Never Alone Gaming',
				'url'      => home_url( '/' ),
				'logo'     => na_get_seo_logo_url(),
				'sameAs'   => array(),
			),
			array(
				'@context'        => 'https://schema.org',
				'@type'           => 'WebSite',
				'name'            => 'Never Alone Gaming',
				'url'             => home_url( '/' ),
				'potentialAction' => array(
					'@type'       => 'SearchAction',
					'target'      => array(
						'@type'       => 'EntryPoint',
						'urlTemplate' => home_url( '/?s={search_term_string}' ),
					),
					'query-input' => 'required name=search_term_string',
				),
			),
		);

		foreach ( apply_filters( 'na_seo_schema_graph', $schema ) as $item ) {
			if ( ! is_array( $item ) || empty( $item ) ) {
				continue;
			}

			echo '<script type="application/ld+json">' . wp_json_encode( $item, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
		}
	}
}

if ( ! function_exists( 'na_setup_seo_output' ) ) {
	function na_setup_seo_output(): void {
		if ( is_admin() || na_has_major_seo_plugin() ) {
			return;
		}

		remove_action( 'wp_head', 'rel_canonical' );
		add_filter( 'pre_get_document_title', 'na_filter_document_title', 20 );
		add_action( 'wp_head', 'na_output_seo_meta', 2 );
		add_action( 'wp_head', 'na_output_seo_schema', 3 );
	}
}
add_action( 'wp', 'na_setup_seo_output' );
