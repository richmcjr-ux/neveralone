<?php
/**
 * Events page template.
 *
 * This template is used automatically for a published page with the "events" slug.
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
$events_ready      = shortcode_exists( 'na_upcoming_events' );
$hangouts_ready    = shortcode_exists( 'na_vr_hangout_spaces' );
$has_events        = false;

if ( post_type_exists( 'na_event' ) ) {
	$event_check = new WP_Query(
		array(
			'post_type'      => 'na_event',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'fields'         => 'ids',
			'meta_query'     => array(
				array(
					'key'     => '_na_event_status',
					'value'   => array( 'upcoming', 'live', 'featured' ),
					'compare' => 'IN',
				),
			),
		)
	);

	$has_events = $event_check->have_posts();
	wp_reset_postdata();
}

$fallback_events = array(
	array(
		'title' => __( 'Tournament Night', 'never-alone' ),
		'copy'  => __( 'Compete, squad up, and test your skills with the Never Alone community.', 'never-alone' ),
		'meta'  => __( 'Competition', 'never-alone' ),
		'label' => __( 'View Lobbies', 'never-alone' ),
		'url'   => $lobbies_url,
		'image' => $theme_image_url . 'contractors-showdown-card.webp',
	),
	array(
		'title' => __( 'Co-op Friday', 'never-alone' ),
		'copy'  => __( 'Find players for co-op missions, raids, quests, and casual squad runs.', 'never-alone' ),
		'meta'  => __( 'Co-op', 'never-alone' ),
		'label' => __( 'Find Players', 'never-alone' ),
		'url'   => $find_players_url,
		'image' => $theme_image_url . 'arc-raiders-card.webp',
	),
	array(
		'title' => __( 'Community Meetup', 'never-alone' ),
		'copy'  => __( 'Meet new players, join hangouts, and connect before your next session.', 'never-alone' ),
		'meta'  => __( 'Social', 'never-alone' ),
		'label' => __( 'Join the App', 'never-alone' ),
		'url'   => $app_url,
		'image' => $theme_image_url . 'vr-general-card.webp',
	),
	array(
		'title' => __( 'New Player Night', 'never-alone' ),
		'copy'  => __( 'A beginner-friendly session for players looking for their first squad.', 'never-alone' ),
		'meta'  => __( 'Beginner Friendly', 'never-alone' ),
		'label' => __( 'Create Account', 'never-alone' ),
		'url'   => $register_url,
		'image' => $theme_image_url . 'cross-platform-card.webp',
	),
);

$event_types = array(
	array(
		'title' => __( 'Tournaments', 'never-alone' ),
		'copy'  => __( 'Compete in structured nights, brackets, and featured community runs.', 'never-alone' ),
		'url'   => home_url( '/events/' ),
	),
	array(
		'title' => __( 'Co-op Sessions', 'never-alone' ),
		'copy'  => __( 'Find squadmates for missions, raids, quests, and casual objectives.', 'never-alone' ),
		'url'   => $lobbies_url,
	),
	array(
		'title' => __( 'VR Hangouts', 'never-alone' ),
		'copy'  => __( 'Drop into social spaces, prep rooms, and community meetups.', 'never-alone' ),
		'url'   => home_url( '/vr-lobby-hub/' ),
	),
	array(
		'title' => __( 'New Player Meetups', 'never-alone' ),
		'copy'  => __( 'Connect with welcoming players and build your first squad.', 'never-alone' ),
		'url'   => $find_players_url,
	),
	array(
		'title' => __( 'Streamer Events', 'never-alone' ),
		'copy'  => __( 'Join creator-led lobbies, live sessions, and community spotlights.', 'never-alone' ),
		'url'   => home_url( '/streamer-program/' ),
	),
);

get_header();
?>

<main class="na-events-page" aria-label="<?php esc_attr_e( 'Never Alone events', 'never-alone' ); ?>">
	<div class="na-events-shell">
		<section class="na-events-hero">
			<div class="na-events-hero-copy">
				<p class="na-events-kicker"><?php esc_html_e( 'Live Sessions', 'never-alone' ); ?></p>
				<h1 class="na-events-title"><?php esc_html_e( 'Events', 'never-alone' ); ?></h1>
				<p class="na-events-copy"><?php esc_html_e( 'Join community nights, squad meetups, tournaments, hangouts, and co-op sessions built for Never Alone players.', 'never-alone' ); ?></p>
				<div class="na-events-actions">
					<a class="na-events-button na-events-button-primary" href="<?php echo esc_url( $lobbies_url ); ?>"><?php echo na_theme_button_content( __( 'View Lobbies', 'never-alone' ), 'eye' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-events-button na-events-button-secondary" href="<?php echo esc_url( $find_players_url ); ?>"><?php echo na_theme_button_content( __( 'Find Players', 'never-alone' ), 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-events-button na-events-button-ghost" href="<?php echo esc_url( $create_lobby_url ); ?>"><?php echo na_theme_button_content( __( 'Create Lobby', 'never-alone' ), 'crosshair' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			</div>
		</section>

		<section class="na-events-section">
			<div class="na-events-section-header">
				<div>
					<p class="na-events-section-kicker"><?php esc_html_e( 'Calendar', 'never-alone' ); ?></p>
					<h2 class="na-events-section-title"><?php esc_html_e( 'Upcoming Events', 'never-alone' ); ?></h2>
					<p class="na-events-section-copy"><?php esc_html_e( 'Plan your next squad night around live community sessions and featured events.', 'never-alone' ); ?></p>
				</div>
			</div>

			<?php if ( $events_ready && $has_events ) : ?>
				<div class="na-events-module-panel">
					<?php echo do_shortcode( '[na_upcoming_events limit="6"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php elseif ( ! $events_ready ) : ?>
				<div class="na-events-module-error">
					<?php
					echo esc_html(
						current_user_can( 'activate_plugins' ) || current_user_can( 'manage_options' )
							? __( 'Events module unavailable: na_upcoming_events shortcode is not registered.', 'never-alone' )
							: __( 'Events are temporarily unavailable.', 'never-alone' )
					);
					?>
				</div>
			<?php else : ?>
				<div class="na-events-grid">
					<?php foreach ( $fallback_events as $event ) : ?>
						<article class="na-event-card">
							<span class="na-event-card-media" style="background-image: url('<?php echo esc_url( $event['image'] ); ?>');"></span>
							<div class="na-event-card-body">
								<span class="na-event-card-meta"><?php echo esc_html( $event['meta'] ); ?></span>
								<h3 class="na-event-card-title"><?php echo esc_html( $event['title'] ); ?></h3>
								<p class="na-event-card-copy"><?php echo esc_html( $event['copy'] ); ?></p>
							</div>
							<div class="na-event-card-actions">
								<a href="<?php echo esc_url( $event['url'] ); ?>"><?php echo esc_html( $event['label'] ); ?></a>
							</div>
						</article>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>

		<section class="na-events-section">
			<div class="na-events-section-header">
				<div>
					<p class="na-events-section-kicker"><?php esc_html_e( 'Session Types', 'never-alone' ); ?></p>
					<h2 class="na-events-section-title"><?php esc_html_e( 'Choose Your Event Type', 'never-alone' ); ?></h2>
					<p class="na-events-section-copy"><?php esc_html_e( 'Jump into the format that fits your night, from competitive runs to chill hangouts.', 'never-alone' ); ?></p>
				</div>
			</div>
			<div class="na-events-type-grid">
				<?php foreach ( $event_types as $event_type ) : ?>
					<a class="na-events-type-card" href="<?php echo esc_url( $event_type['url'] ); ?>">
						<span class="na-events-type-title"><?php echo esc_html( $event_type['title'] ); ?></span>
						<span class="na-events-type-copy"><?php echo esc_html( $event_type['copy'] ); ?></span>
						<span class="na-events-type-link"><?php esc_html_e( 'Explore', 'never-alone' ); ?></span>
					</a>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="na-events-section">
			<div class="na-events-section-header">
				<div>
					<p class="na-events-section-kicker"><?php esc_html_e( 'Social Spaces', 'never-alone' ); ?></p>
					<h2 class="na-events-section-title"><?php esc_html_e( 'VR Hangout Spaces', 'never-alone' ); ?></h2>
					<p class="na-events-section-copy"><?php esc_html_e( 'Drop into casual rooms, prep spaces, social meetups, and themed community areas.', 'never-alone' ); ?></p>
				</div>
			</div>
			<?php if ( $hangouts_ready ) : ?>
				<div class="na-events-module-panel na-events-hangout-panel">
					<?php echo do_shortcode( '[na_vr_hangout_spaces limit="4"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php else : ?>
				<div class="na-events-module-error">
					<?php echo esc_html__( 'VR hangout spaces are temporarily unavailable.', 'never-alone' ); ?>
				</div>
			<?php endif; ?>
		</section>

		<section class="na-events-cta">
			<?php if ( is_user_logged_in() ) : ?>
				<div>
					<p class="na-events-cta-kicker"><?php esc_html_e( 'Command Center', 'never-alone' ); ?></p>
					<h2 class="na-events-cta-title"><?php esc_html_e( 'Ready for the next session?', 'never-alone' ); ?></h2>
					<p class="na-events-cta-copy"><?php esc_html_e( 'Open the app, check your squad status, or create a new lobby.', 'never-alone' ); ?></p>
				</div>
				<div class="na-events-cta-actions">
					<a class="na-events-button na-events-button-primary" href="<?php echo esc_url( $app_url ); ?>"><?php echo na_theme_button_content( __( 'Open App', 'never-alone' ), 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-events-button na-events-button-secondary" href="<?php echo esc_url( $create_lobby_url ); ?>"><?php echo na_theme_button_content( __( 'Create Lobby', 'never-alone' ), 'crosshair' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			<?php else : ?>
				<div>
					<p class="na-events-cta-kicker"><?php esc_html_e( 'Join the Network', 'never-alone' ); ?></p>
					<h2 class="na-events-cta-title"><?php esc_html_e( 'Do not show up solo.', 'never-alone' ); ?></h2>
					<p class="na-events-cta-copy"><?php esc_html_e( 'Create a free account to join events, send friend requests, and find players before the next session.', 'never-alone' ); ?></p>
				</div>
				<div class="na-events-cta-actions">
					<a class="na-events-button na-events-button-primary" href="<?php echo esc_url( $register_url ); ?>"><?php echo na_theme_button_content( __( 'Create Account', 'never-alone' ), 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-events-button na-events-button-secondary" href="<?php echo esc_url( $login_url ); ?>"><?php echo na_theme_button_content( __( 'Log In', 'never-alone' ), 'id-card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			<?php endif; ?>
		</section>
	</div>
</main>

<?php
get_footer();
