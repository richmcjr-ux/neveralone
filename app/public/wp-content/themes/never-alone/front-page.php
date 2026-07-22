<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$players = array();

if ( class_exists( 'VR_Game_Lobby_Core' ) && method_exists( 'VR_Game_Lobby_Core', 'get_top_player_rows' ) ) {
	$players = VR_Game_Lobby_Core::get_top_player_rows( 5 );
}

if ( ! function_exists( 'never_alone_render_front_page_shortcode_or_fallback' ) ) {
	function never_alone_render_front_page_shortcode_or_fallback( string $tag, string $shortcode, array $fallback ): string {
		if ( shortcode_exists( $tag ) ) {
			$output = do_shortcode( $shortcode );

			if ( trim( $output ) !== trim( $shortcode ) ) {
				return $output;
			}
		}

		$classes = 'vr-panel na-front-shortcode-fallback';
		if ( ! empty( $fallback['class'] ) ) {
			$classes .= ' ' . sanitize_html_class( (string) $fallback['class'] );
		}

		ob_start();
		?>
		<section class="<?php echo esc_attr( $classes ); ?>">
			<div class="vr-panel-heading">
				<h2><?php echo esc_html( (string) ( $fallback['title'] ?? __( 'Never Alone', 'never-alone' ) ) ); ?></h2>
				<?php if ( ! empty( $fallback['url'] ) && ! empty( $fallback['link'] ) ) : ?>
					<a href="<?php echo esc_url( (string) $fallback['url'] ); ?>"><?php echo esc_html( (string) $fallback['link'] ); ?> &rarr;</a>
				<?php endif; ?>
			</div>
			<div class="na-front-shortcode-fallback__card">
				<strong><?php echo esc_html( (string) ( $fallback['heading'] ?? __( 'Coming soon', 'never-alone' ) ) ); ?></strong>
				<p><?php echo esc_html( (string) ( $fallback['text'] ?? __( 'This section is being prepared.', 'never-alone' ) ) ); ?></p>
			</div>
		</section>
		<?php

		return (string) ob_get_clean();
	}
}

$game_cover_cards = array(
	array(
		'title'    => __( 'Ghosts of Tabor', 'never-alone' ),
		'subtitle' => __( 'Find raid-ready squads', 'never-alone' ),
		'image'    => 'ghosts-of-tabor-card.webp',
		'alt'      => __( 'Ghosts of Tabor lobby card', 'never-alone' ),
		'url'      => add_query_arg( 'game_name', 'ghosts-of-tabor', home_url( '/lobbies/' ) ),
	),
	array(
		'title'    => __( 'ARC Raiders', 'never-alone' ),
		'subtitle' => __( 'Squad up for sci-fi missions', 'never-alone' ),
		'image'    => 'arc-raiders-card.webp',
		'alt'      => __( 'ARC Raiders lobby card', 'never-alone' ),
		'url'      => add_query_arg( 'game_name', 'arc-raiders', home_url( '/lobbies/' ) ),
	),
	array(
		'title'    => __( 'Contractors', 'never-alone' ),
		'subtitle' => __( 'Join tactical VR lobbies', 'never-alone' ),
		'image'    => 'contractors-card.webp',
		'alt'      => __( 'Contractors lobby card', 'never-alone' ),
		'url'      => add_query_arg( 'game_name', 'contractors', home_url( '/lobbies/' ) ),
	),
	array(
		'title'    => __( 'Contractors Showdown', 'never-alone' ),
		'subtitle' => __( 'Drop in with a squad', 'never-alone' ),
		'image'    => 'contractors-showdown-card.webp',
		'alt'      => __( 'Contractors Showdown lobby card', 'never-alone' ),
		'url'      => add_query_arg( 'game_name', 'contractors-showdown', home_url( '/lobbies/' ) ),
	),
	array(
		'title'    => __( 'VR General', 'never-alone' ),
		'subtitle' => __( 'Discover VR players', 'never-alone' ),
		'image'    => 'vr-general-card.webp',
		'alt'      => __( 'VR General lobby card', 'never-alone' ),
		'url'      => home_url( '/vr-lobby-hub/' ),
	),
	array(
		'title'    => __( 'Cross-Platform', 'never-alone' ),
		'subtitle' => __( 'Connect across devices', 'never-alone' ),
		'image'    => 'cross-platform-card.webp',
		'alt'      => __( 'Cross-Platform lobby card', 'never-alone' ),
		'url'      => home_url( '/cross-platform-lobby-hub/' ),
	),
);

$na_login_url = home_url( '/login/' );
$na_create_account_url = home_url( '/register/' );

get_header();
?>

<main class="vr-home-shell">
	<section class="vr-hero">
		<div class="vr-hero-content">
			<h1><?php esc_html_e( 'Find Your Squad.', 'never-alone' ); ?><br><?php esc_html_e( 'Jump Into', 'never-alone' ); ?> <span class="vr-gradient-text"><?php esc_html_e( 'VR.', 'never-alone' ); ?></span></h1>
			<p><?php esc_html_e( 'Join multiplayer VR game lobbies, compete, hang out, and make new friends in immersive worlds built for players like you.', 'never-alone' ); ?></p>

			<div class="vr-hero-actions">
				<?php if ( ! is_user_logged_in() ) : ?>
					<a href="<?php echo esc_url( $na_create_account_url ); ?>" class="vr-btn vr-btn-primary">
						<?php esc_html_e( 'Create Account / Join Free', 'never-alone' ); ?>
					</a>
				<?php endif; ?>

				<a href="<?php echo esc_url( home_url( '/lobbies/' ) ); ?>" class="vr-btn vr-btn-primary">
					<?php esc_html_e( 'Browse Lobbies', 'never-alone' ); ?> <span aria-hidden="true">&rarr;</span>
				</a>
				<a href="<?php echo esc_url( add_query_arg( 'hub', 'vr', home_url( '/create-lobby/' ) ) ); ?>" class="vr-btn">
					<?php esc_html_e( 'Create VR Lobby', 'never-alone' ); ?> â†’
				</a>
			</div>

			<div class="vr-stats">
				<div class="vr-stat"><strong><?php echo esc_html( number_format_i18n( function_exists( 'never_alone_get_players_online_count' ) ? never_alone_get_players_online_count() : 0 ) ); ?></strong><span><?php esc_html_e( 'Players Online', 'never-alone' ); ?></span></div>
				<div class="vr-stat"><strong><?php echo esc_html( number_format_i18n( function_exists( 'never_alone_get_open_lobbies_count' ) ? never_alone_get_open_lobbies_count() : 0 ) ); ?></strong><span><?php esc_html_e( 'Open Lobbies', 'never-alone' ); ?></span></div>
				<div class="vr-stat"><strong><?php echo esc_html( number_format_i18n( function_exists( 'never_alone_get_events_this_week_count' ) ? never_alone_get_events_this_week_count() : 0 ) ); ?></strong><span><?php esc_html_e( 'Events This Week', 'never-alone' ); ?></span></div>
				<div class="vr-stat"><strong><?php echo esc_html( function_exists( 'never_alone_get_squad_finder_label' ) ? never_alone_get_squad_finder_label() : '24/7' ); ?></strong><span><?php esc_html_e( 'Squad Finder', 'never-alone' ); ?></span></div>
			</div>
		</div>

		<div class="vr-hero-visual">
			<img
				src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/home-hero-collage.webp' ); ?>"
				alt="<?php esc_attr_e( 'Multiplayer VR and cross-platform gaming collage showing squads, avatars, and connected players.', 'never-alone' ); ?>"
				width="1600"
				height="900"
				loading="eager"
				decoding="async"
				fetchpriority="high"
			>
		</div>
	</section>

	<section class="na-hub-switcher" aria-label="<?php esc_attr_e( 'Choose a lobby hub', 'never-alone' ); ?>">
		<a class="na-hub-card na-hub-card-vr" href="<?php echo esc_url( home_url( '/vr-lobby-hub/' ) ); ?>">
			<span><?php esc_html_e( 'Hub 01', 'never-alone' ); ?></span>
			<strong><?php esc_html_e( 'VR Lobby Hub', 'never-alone' ); ?></strong>
			<em><?php esc_html_e( 'Quest, SteamVR, PS VR2, PC VR, social worlds, and headset-first squads.', 'never-alone' ); ?></em>
		</a>

		<a class="na-hub-card na-hub-card-cross" href="<?php echo esc_url( home_url( '/cross-platform-lobby-hub/' ) ); ?>">
			<span><?php esc_html_e( 'Hub 02', 'never-alone' ); ?></span>
			<strong><?php esc_html_e( 'Cross-Platform Lobby Hub', 'never-alone' ); ?></strong>
			<em><?php esc_html_e( 'Console, PC, mobile, cloud, and mixed-platform groups playing together.', 'never-alone' ); ?></em>
		</a>
	</section>

	<section class="na-game-covers-section">
		<div class="na-game-covers-inner">
			<div class="na-game-covers-copy">
				<span class="na-section-kicker"><?php esc_html_e( 'Choose Your Arena', 'never-alone' ); ?></span>
				<h2 class="na-section-title"><?php esc_html_e( 'Find squads by game or platform', 'never-alone' ); ?></h2>
				<p class="na-section-copy"><?php esc_html_e( 'Jump into VR raids, tactical lobbies, cross-platform squads, and community matchmaking built for players who do not want to run alone.', 'never-alone' ); ?></p>
			</div>

			<div class="na-game-cover-grid">
				<?php foreach ( $game_cover_cards as $card ) : ?>
					<a class="na-game-cover-card" href="<?php echo esc_url( $card['url'] ); ?>">
						<img
							src="<?php echo esc_url( never_alone_theme_image_url( 'assets/images/game-covers/' . $card['image'] ) ); ?>"
							alt="<?php echo esc_attr( $card['alt'] ); ?>"
							width="640"
							height="420"
							loading="lazy"
							decoding="async"
						>
						<span class="na-game-cover-overlay">
							<strong><?php echo esc_html( $card['title'] ); ?></strong>
							<em><?php echo esc_html( $card['subtitle'] ); ?></em>
						</span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="vr-search-panel" aria-label="<?php esc_attr_e( 'Lobby search filters', 'never-alone' ); ?>">
		<label class="vr-search-field">
			<span><?php esc_html_e( 'Search', 'never-alone' ); ?></span>
			<input type="search" placeholder="<?php esc_attr_e( 'Search lobbies, games, or tags...', 'never-alone' ); ?>">
		</label>
		<label>
			<span><?php esc_html_e( 'VR Game', 'never-alone' ); ?></span>
			<select>
				<option><?php esc_html_e( 'All Games', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Ghosts of Tabor', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Contractors Showdown', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Contractors', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'VRChat', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Population: One', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Rec Room', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Gorilla Tag', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Breachers', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Forefront', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Demeo', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Walkabout Mini Golf', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Among Us VR', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Pavlov', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Onward', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Zenith: The Last City', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Arizona Sunshine 2', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Other VR Game', 'never-alone' ); ?></option>
			</select>
		</label>
		<label>
			<span><?php esc_html_e( 'Cross-Platform Game', 'never-alone' ); ?></span>
			<select>
				<option><?php esc_html_e( 'All Games', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'ARC Raiders', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Fortnite', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Call of Duty / Warzone', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Apex Legends', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Marvel Rivals', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Helldivers 2', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Overwatch 2', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Rainbow Six Siege', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'The Finals', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Destiny 2', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Minecraft', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Roblox', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Rocket League', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'EA Sports FC', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'NBA 2K', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Madden NFL', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'GTA Online', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Sea of Thieves', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'No ManÃ¢â‚¬â„¢s Sky', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Warframe', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Phasmophobia', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Lethal Company', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'BaldurÃ¢â‚¬â„¢s Gate 3', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Counter-Strike 2', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Dota 2', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Valorant', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'League of Legends', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Other PC / Console Game', 'never-alone' ); ?></option>
			</select>
		</label>
		<label>
			<span><?php esc_html_e( 'Platform', 'never-alone' ); ?></span>
			<select>
				<option><?php esc_html_e( 'All Platforms', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Meta Quest', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'PC VR / SteamVR', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'PlayStation VR2', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'PICO', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'PC', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Xbox Series X/S', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Xbox One', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'PlayStation 5', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'PlayStation 4', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Nintendo Switch', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Mobile', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Cross-platform', 'never-alone' ); ?></option>
			</select>
		</label>
		<label>
			<span><?php esc_html_e( 'Category', 'never-alone' ); ?></span>
			<select>
				<option><?php esc_html_e( 'All Categories', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'VR Shooters', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'VR Social Worlds', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'VR Sports & Casual', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'VR Co-op Adventures', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Extraction Shooters', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Battle Royale', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Tactical Shooters', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Hero Shooters', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Co-op PvE', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Sports', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'MMO / RPG', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Sandbox / Survival', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Horror Co-op', 'never-alone' ); ?></option>
				<option><?php esc_html_e( 'Party Games', 'never-alone' ); ?></option>
			</select>
		</label>
		<label>
			<span><?php esc_html_e( 'Skill Level', 'never-alone' ); ?></span>
			<select><option><?php esc_html_e( 'Any', 'never-alone' ); ?></option></select>
		</label>
		<label>
			<span><?php esc_html_e( 'Time', 'never-alone' ); ?></span>
			<select><option><?php esc_html_e( 'Any Time', 'never-alone' ); ?></option></select>
		</label>
		<button type="button"><?php esc_html_e( 'Search', 'never-alone' ); ?></button>
	</section>

	<?php
	echo never_alone_render_front_page_shortcode_or_fallback(
		'na_featured_game_communities',
		'[na_featured_game_communities limit="6"]',
		array(
			'class'   => 'na-featured-game-communities',
			'title'   => __( 'Featured Game Communities', 'never-alone' ),
			'url'     => home_url( '/games/' ),
			'link'    => __( 'View All', 'never-alone' ),
			'heading' => __( 'Game communities are loading in.', 'never-alone' ),
			'text'    => __( 'Featured squads and game hubs will appear here once Never Alone Core is active.', 'never-alone' ),
		)
	);
	?>

	<section class="vr-panel vr-my-lobbies">
		<div class="vr-panel-heading">
			<h2><?php esc_html_e( 'My Lobby Dashboard', 'never-alone' ); ?></h2>
			<a href="<?php echo esc_url( add_query_arg( 'hub', 'vr', home_url( '/create-lobby/' ) ) ); ?>"><?php esc_html_e( 'Create VR Lobby', 'never-alone' ); ?> â†’</a>
		</div>
		<?php echo do_shortcode( '[never_alone_lobby_dashboard]' ); ?>
	</section>

	<div class="vr-dashboard-grid">
		<?php
		echo never_alone_render_front_page_shortcode_or_fallback(
			'na_vr_hangout_spaces',
			'[na_vr_hangout_spaces limit="4"]',
			array(
				'class'   => 'na-hangout-spaces',
				'title'   => __( 'VR Hangout Spaces', 'never-alone' ),
				'url'     => home_url( '/vr-lobby-hub/' ),
				'link'    => __( 'View All', 'never-alone' ),
				'heading' => __( 'Hangout spaces are almost ready.', 'never-alone' ),
				'text'    => __( 'Social VR rooms and chill community spaces will appear here soon.', 'never-alone' ),
			)
		);
		?>

		<section class="vr-panel vr-avatar-panel">
			<div class="vr-panel-heading">
				<h2><?php esc_html_e( 'Customize Your Avatar', 'never-alone' ); ?></h2>
				<a href="<?php echo esc_url( home_url( '/avatars/' ) ); ?>"><?php esc_html_e( 'Edit Style', 'never-alone' ); ?> &rarr;</a>
			</div>
			<?php if ( class_exists( 'VR_Game_Lobby_Core' ) && method_exists( 'VR_Game_Lobby_Core', 'render_front_page_avatar_card' ) ) : ?>
				<?php echo VR_Game_Lobby_Core::render_front_page_avatar_card(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php else : ?>
				<div class="vr-avatar-card is-logged-out">
					<div class="vr-avatar-card__portrait">
						<img src="<?php echo esc_url( content_url( 'plugins/never-alone-core/assets/avatars/tactical.png' ) ); ?>" alt="<?php esc_attr_e( 'Sample tactical avatar', 'never-alone' ); ?>" width="220" height="220" loading="lazy" decoding="async">
					</div>
					<div class="vr-avatar-card__body">
						<span class="vr-avatar-card__status na-status-looking-for-squad"><?php esc_html_e( 'Looking for squad', 'never-alone' ); ?></span>
						<h3><?php esc_html_e( 'Future Squadmate', 'never-alone' ); ?></h3>
						<p><?php esc_html_e( 'Create your player identity before you squad up.', 'never-alone' ); ?></p>
						<div class="vr-avatar-card__actions">
							<a class="vr-btn vr-btn-primary" href="<?php echo esc_url( $na_create_account_url ); ?>"><?php esc_html_e( 'Create Account', 'never-alone' ); ?></a>
							<a class="vr-btn" href="<?php echo esc_url( $na_login_url ); ?>"><?php esc_html_e( 'Log In', 'never-alone' ); ?></a>
						</div>
					</div>
				</div>
			<?php endif; ?>
		</section>

		<?php
		echo never_alone_render_front_page_shortcode_or_fallback(
			'na_upcoming_events',
			'[na_upcoming_events limit="3"]',
			array(
				'class'   => 'na-upcoming-events',
				'title'   => __( 'Upcoming Events', 'never-alone' ),
				'url'     => home_url( '/events/' ),
				'link'    => __( 'View Calendar', 'never-alone' ),
				'heading' => __( 'No event feed yet.', 'never-alone' ),
				'text'    => __( 'Raids, community nights, and creator events will show here when available.', 'never-alone' ),
			)
		);
		?>
	</div>

	<section class="vr-panel">
		<div class="vr-panel-heading">
			<h2><?php esc_html_e( 'Top Players', 'never-alone' ); ?></h2>
		</div>
		<div class="vr-player-row">
			<?php if ( $players ) : ?>
				<?php foreach ( $players as $placement => $player ) : ?>
					<?php $player_user_id = absint( $player['user_id'] ?? 0 ); ?>
					<article class="vr-player-card">
						<strong><?php echo esc_html( (string) ( $placement + 1 ) ); ?></strong>
						<div class="vr-player-avatar">
							<?php if ( $player_user_id && class_exists( 'VR_Game_Lobby_Core' ) && method_exists( 'VR_Game_Lobby_Core', 'render_top_player_avatar' ) ) : ?>
								<?php echo VR_Game_Lobby_Core::render_top_player_avatar( $player_user_id, 'small' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<?php endif; ?>
						</div>
						<div>
							<h3><?php echo esc_html( $player['display_name'] ); ?></h3>
							<p><?php echo esc_html( sprintf( __( '%s XP', 'never-alone' ), number_format_i18n( absint( $player['xp'] ) ) ) ); ?></p>
						</div>
					</article>
				<?php endforeach; ?>
			<?php else : ?>
				<p class="vr-player-empty"><?php esc_html_e( 'No ranked players yet.', 'never-alone' ); ?></p>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php
get_footer();
