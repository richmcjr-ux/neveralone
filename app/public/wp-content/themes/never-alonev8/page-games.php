<?php
/**
 * Games page template.
 *
 * This template is used automatically for a published page with the "games" slug.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$lobbies_url       = home_url( '/lobbies/' );
$find_players_url  = home_url( '/find-players/' );
$create_lobby_url  = home_url( '/create-lobby/' );
$register_url      = home_url( '/register/' );
$login_url         = home_url( '/login/' );
$app_url           = home_url( '/app/' );
$theme_image_url   = trailingslashit( get_template_directory_uri() ) . 'assets/images/game-covers/';
$shortcode_name    = 'na_featured_game_communities';
$shortcode_ready   = shortcode_exists( $shortcode_name );
$has_communities   = false;

if ( post_type_exists( 'na_game_community' ) ) {
	$community_check = new WP_Query(
		array(
			'post_type'      => 'na_game_community',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'     => '_na_game_status',
					'value'   => array( 'hot', 'open', 'new', 'live' ),
					'compare' => 'IN',
				),
			),
		)
	);

	$has_communities = $community_check->have_posts();
	wp_reset_postdata();
}

$game_actions = array(
	array(
		'label' => __( 'View Lobbies', 'never-alone' ),
		'url'   => $lobbies_url,
	),
	array(
		'label' => __( 'Find Players', 'never-alone' ),
		'url'   => $find_players_url,
	),
	array(
		'label' => __( 'Create Lobby', 'never-alone' ),
		'url'   => $create_lobby_url,
	),
);

$fallback_games = array(
	array(
		'title' => __( 'Ghosts of Tabor', 'never-alone' ),
		'copy'  => __( 'Extract, loot, and survive with tactical VR squads.', 'never-alone' ),
		'mode'  => __( 'VR', 'never-alone' ),
		'image' => $theme_image_url . 'ghosts-of-tabor-card.webp',
	),
	array(
		'title' => __( 'Contractors Showdown', 'never-alone' ),
		'copy'  => __( 'Drop into large-scale VR firefights with coordinated teams.', 'never-alone' ),
		'mode'  => __( 'VR', 'never-alone' ),
		'image' => $theme_image_url . 'contractors-showdown-card.webp',
	),
	array(
		'title' => __( 'ARC Raiders', 'never-alone' ),
		'copy'  => __( 'Form squads for extraction runs and high-pressure co-op missions.', 'never-alone' ),
		'mode'  => __( 'Cross-Platform', 'never-alone' ),
		'image' => $theme_image_url . 'arc-raiders-card.webp',
	),
	array(
		'title' => __( 'VRChat', 'never-alone' ),
		'copy'  => __( 'Find social worlds, events, and hangout crews.', 'never-alone' ),
		'mode'  => __( 'VR', 'never-alone' ),
		'image' => $theme_image_url . 'vr-general-card.webp',
	),
	array(
		'title' => __( 'Fortnite', 'never-alone' ),
		'copy'  => __( 'Squad up for zero build, casual runs, and creator maps.', 'never-alone' ),
		'mode'  => __( 'Cross-Platform', 'never-alone' ),
		'image' => $theme_image_url . 'cross-platform-card.webp',
	),
	array(
		'title' => __( 'Helldivers 2', 'never-alone' ),
		'copy'  => __( 'Coordinate co-op drops, objectives, and mission clears.', 'never-alone' ),
		'mode'  => __( 'Cross-Platform', 'never-alone' ),
		'image' => $theme_image_url . 'cross-platform-card.webp',
	),
);

$categories = array(
	array(
		'title' => __( 'VR Games', 'never-alone' ),
		'copy'  => __( 'Jump into immersive worlds built for headset players.', 'never-alone' ),
		'url'   => home_url( '/vr-lobby-hub/' ),
	),
	array(
		'title' => __( 'Cross-Platform Games', 'never-alone' ),
		'copy'  => __( 'Connect across PC, console, and VR.', 'never-alone' ),
		'url'   => home_url( '/cross-platform-lobby-hub/' ),
	),
	array(
		'title' => __( 'Tactical Shooters', 'never-alone' ),
		'copy'  => __( 'Squad up for raids, extractions, and competitive sessions.', 'never-alone' ),
		'url'   => $lobbies_url,
	),
	array(
		'title' => __( 'Social Hangouts', 'never-alone' ),
		'copy'  => __( 'Find chill rooms, meetups, and community spaces.', 'never-alone' ),
		'url'   => home_url( '/events/' ),
	),
	array(
		'title' => __( 'Co-op Missions', 'never-alone' ),
		'copy'  => __( 'Team up for objectives, quests, and squad runs.', 'never-alone' ),
		'url'   => $lobbies_url,
	),
);

get_header();
?>

<main class="na-games-page" aria-label="<?php esc_attr_e( 'Never Alone games', 'never-alone' ); ?>">
	<div class="na-games-shell">
		<section class="na-games-hero">
			<div class="na-games-hero-copy">
				<p class="na-games-kicker"><?php esc_html_e( 'Supported Worlds', 'never-alone' ); ?></p>
				<h1 class="na-games-title"><?php esc_html_e( 'Games', 'never-alone' ); ?></h1>
				<p class="na-games-copy"><?php esc_html_e( 'Find lobbies, squad up, and connect with players across VR and cross-platform games.', 'never-alone' ); ?></p>
				<div class="na-games-actions">
					<a class="na-games-button na-games-button-primary" href="<?php echo esc_url( $lobbies_url ); ?>"><?php echo na_theme_button_content( __( 'Browse Lobbies', 'never-alone' ), 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-games-button na-games-button-secondary" href="<?php echo esc_url( $find_players_url ); ?>"><?php echo na_theme_button_content( __( 'Find Players', 'never-alone' ), 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-games-button na-games-button-ghost" href="<?php echo esc_url( $create_lobby_url ); ?>"><?php echo na_theme_button_content( __( 'Create Lobby', 'never-alone' ), 'crosshair' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			</div>
			<div class="na-games-hero-stats" aria-label="<?php esc_attr_e( 'Never Alone games highlights', 'never-alone' ); ?>">
				<div class="na-games-hero-stat">
					<span class="na-games-hero-stat-value"><?php esc_html_e( '6', 'never-alone' ); ?></span>
					<span class="na-games-hero-stat-label"><?php esc_html_e( 'Supported Worlds', 'never-alone' ); ?></span>
				</div>
				<div class="na-games-hero-stat">
					<span class="na-games-hero-stat-value"><?php esc_html_e( 'VR +', 'never-alone' ); ?></span>
					<span class="na-games-hero-stat-label"><?php esc_html_e( 'Cross-Platform', 'never-alone' ); ?></span>
				</div>
				<div class="na-games-hero-stat">
					<span class="na-games-hero-stat-value"><?php esc_html_e( 'Live', 'never-alone' ); ?></span>
					<span class="na-games-hero-stat-label"><?php esc_html_e( 'Public Lobbies', 'never-alone' ); ?></span>
				</div>
				<div class="na-games-hero-stat">
					<span class="na-games-hero-stat-value"><?php esc_html_e( 'Squad', 'never-alone' ); ?></span>
					<span class="na-games-hero-stat-label"><?php esc_html_e( 'Finder', 'never-alone' ); ?></span>
				</div>
			</div>
		</section>

		<section class="na-games-section na-games-section-supported">
			<div class="na-games-section-header">
				<div>
					<p class="na-games-section-kicker"><?php esc_html_e( 'Live Communities', 'never-alone' ); ?></p>
					<h2 class="na-games-section-title"><?php esc_html_e( 'Supported Games', 'never-alone' ); ?></h2>
					<p class="na-games-section-copy"><?php esc_html_e( 'Browse the worlds where Never Alone players are already forming squads.', 'never-alone' ); ?></p>
				</div>
				<a class="na-games-section-link" href="<?php echo esc_url( home_url( '/games/' ) ); ?>"><?php esc_html_e( 'View All', 'never-alone' ); ?></a>
			</div>

			<?php if ( $shortcode_ready && $has_communities ) : ?>
				<div class="na-games-community-panel na-games-community-module">
					<?php echo do_shortcode( '[na_featured_game_communities limit="12"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php elseif ( ! $shortcode_ready ) : ?>
				<div class="na-games-module-error">
					<?php
					echo esc_html(
						current_user_can( 'activate_plugins' ) || current_user_can( 'manage_options' )
							? __( 'Games module unavailable: na_featured_game_communities shortcode is not registered.', 'never-alone' )
							: __( 'Games are temporarily unavailable.', 'never-alone' )
					);
					?>
				</div>
			<?php else : ?>
				<div class="na-games-grid">
					<?php foreach ( $fallback_games as $game ) : ?>
						<article class="na-game-card">
							<span class="na-game-card-media" style="background-image: url('<?php echo esc_url( $game['image'] ); ?>');"></span>
							<div class="na-game-card-body">
								<span class="na-game-card-meta"><?php echo esc_html( $game['mode'] ); ?></span>
								<h3 class="na-game-card-title"><?php echo esc_html( $game['title'] ); ?></h3>
								<p class="na-game-card-copy"><?php echo esc_html( $game['copy'] ); ?></p>
							</div>
							<div class="na-game-card-actions">
								<?php foreach ( $game_actions as $action ) : ?>
									<a href="<?php echo esc_url( $action['url'] ); ?>"><?php echo esc_html( $action['label'] ); ?></a>
								<?php endforeach; ?>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>

		<section class="na-games-section na-games-section-intel">
			<div class="na-games-section-header">
				<div>
					<p class="na-games-section-kicker"><?php esc_html_e( 'Live Intel', 'never-alone' ); ?></p>
					<h2 class="na-games-section-title"><?php esc_html_e( 'Latest Game Updates', 'never-alone' ); ?></h2>
					<p class="na-games-section-copy"><?php esc_html_e( 'Patch notes, releases, events, and squad-worthy news from the supported game catalog.', 'never-alone' ); ?></p>
				</div>
				<a class="na-games-section-link" href="<?php echo esc_url( home_url( '/game-updates/' ) ); ?>"><?php esc_html_e( 'View Updates', 'never-alone' ); ?></a>
			</div>
			<?php if ( shortcode_exists( 'na_game_updates' ) ) : ?>
				<?php echo do_shortcode( '[na_game_updates limit="6"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php else : ?>
				<div class="na-games-module-error">
					<?php echo esc_html( current_user_can( 'activate_plugins' ) || current_user_can( 'manage_options' ) ? __( 'Games module unavailable: na_game_updates shortcode is not registered.', 'never-alone' ) : __( 'Game updates are temporarily unavailable.', 'never-alone' ) ); ?>
				</div>
			<?php endif; ?>
		</section>

		<section class="na-games-section na-games-section-intel">
			<div class="na-games-section-header">
				<div>
					<p class="na-games-section-kicker"><?php esc_html_e( 'For Your Squad', 'never-alone' ); ?></p>
					<h2 class="na-games-section-title"><?php esc_html_e( 'Recommended Games for You', 'never-alone' ); ?></h2>
					<p class="na-games-section-copy"><?php esc_html_e( 'Plus and Pro players get picks based on platforms, games, play style, and creator opportunities.', 'never-alone' ); ?></p>
				</div>
				<a class="na-games-section-link" href="<?php echo esc_url( home_url( '/recommended-games/' ) ); ?>"><?php esc_html_e( 'Open Picks', 'never-alone' ); ?></a>
			</div>
			<?php if ( shortcode_exists( 'na_recommended_games' ) ) : ?>
				<?php echo do_shortcode( '[na_recommended_games limit="3"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php else : ?>
				<div class="na-games-module-error">
					<?php echo esc_html( current_user_can( 'activate_plugins' ) || current_user_can( 'manage_options' ) ? __( 'Games module unavailable: na_recommended_games shortcode is not registered.', 'never-alone' ) : __( 'Recommended games are temporarily unavailable.', 'never-alone' ) ); ?>
				</div>
			<?php endif; ?>
		</section>

		<section class="na-games-section">
			<div class="na-games-section-header">
				<div>
					<p class="na-games-section-kicker"><?php esc_html_e( 'Choose Your Arena', 'never-alone' ); ?></p>
					<h2 class="na-games-section-title"><?php esc_html_e( 'Choose Your Arena', 'never-alone' ); ?></h2>
					<p class="na-games-section-copy"><?php esc_html_e( 'Filter into the kind of squad session you want to play next.', 'never-alone' ); ?></p>
				</div>
			</div>
			<div class="na-games-category-grid">
				<?php foreach ( $categories as $category ) : ?>
					<a class="na-games-category-card" href="<?php echo esc_url( $category['url'] ); ?>">
						<span class="na-games-category-title"><?php echo esc_html( $category['title'] ); ?></span>
						<span class="na-games-category-copy"><?php echo esc_html( $category['copy'] ); ?></span>
						<span class="na-games-category-link"><?php esc_html_e( 'Explore', 'never-alone' ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="na-games-cta">
			<?php if ( is_user_logged_in() ) : ?>
				<div>
					<p class="na-games-cta-kicker"><?php esc_html_e( 'Command Center', 'never-alone' ); ?></p>
					<h2 class="na-games-cta-title"><?php esc_html_e( 'Jump Back In', 'never-alone' ); ?></h2>
					<p class="na-games-cta-copy"><?php esc_html_e( 'Open your app hub or create a fresh lobby for the next squad.', 'never-alone' ); ?></p>
				</div>
				<div class="na-games-cta-actions">
					<a class="na-games-button na-games-button-primary" href="<?php echo esc_url( $app_url ); ?>"><?php echo na_theme_button_content( __( 'Open App', 'never-alone' ), 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-games-button na-games-button-secondary" href="<?php echo esc_url( $create_lobby_url ); ?>"><?php echo na_theme_button_content( __( 'Create Lobby', 'never-alone' ), 'crosshair' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			<?php else : ?>
				<div>
					<p class="na-games-cta-kicker"><?php esc_html_e( 'Join the Network', 'never-alone' ); ?></p>
					<h2 class="na-games-cta-title"><?php esc_html_e( 'Ready to Find Your Squad?', 'never-alone' ); ?></h2>
					<p class="na-games-cta-copy"><?php esc_html_e( 'Create a free account to join lobbies, send friend requests, and save your favorite games.', 'never-alone' ); ?></p>
				</div>
				<div class="na-games-cta-actions">
					<a class="na-games-button na-games-button-primary" href="<?php echo esc_url( $register_url ); ?>"><?php echo na_theme_button_content( __( 'Create Account', 'never-alone' ), 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-games-button na-games-button-secondary" href="<?php echo esc_url( $login_url ); ?>"><?php echo na_theme_button_content( __( 'Log In', 'never-alone' ), 'id-card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			<?php endif; ?>
		</section>
	</div>
</main>

<?php
get_footer();
