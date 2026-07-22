<?php
/**
 * Never Alone Theme Functions
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once get_template_directory() . '/inc/seo.php';

if ( ! function_exists( 'na_theme_button_content' ) ) {
	function na_theme_button_content( string $label, string $icon_key = '' ): string {
		$label = sanitize_text_field( $label );
		$icon  = '';

		if ( '' !== $icon_key && class_exists( 'VR_Game_Lobby_Core', false ) && is_callable( array( 'VR_Game_Lobby_Core', 'render_icon' ) ) ) {
			$icon = (string) VR_Game_Lobby_Core::render_icon( $icon_key );
		}

		if ( '' === $icon ) {
			return esc_html( $label );
		}

		return sprintf(
			'<span class="na-button__icon">%1$s</span><span class="na-button__label">%2$s</span>',
			$icon,
			esc_html( $label )
		);
	}
}

if ( ! function_exists( 'na_register_never_alone_core_shortcodes_if_available' ) ) {
	function na_register_never_alone_core_shortcodes_if_available(): void {
		if ( ! class_exists( 'VR_Game_Lobby_Core', false ) ) {
			return;
		}

		$shortcodes = array(
			'vr_game_lobbies'              => 'render_lobbies_shortcode',
			'vr_create_lobby_form'         => 'render_create_lobby_form_shortcode',
			'never_alone_lobby_dashboard'  => 'render_lobby_dashboard_shortcode',
			'vr_lobby_dashboard'           => 'render_lobby_dashboard_shortcode',
			'na_user_dashboard'            => 'render_user_dashboard_shortcode',
			'na_lobby_search'              => 'render_lobby_search_shortcode',
			'na_match_profile_form'        => 'render_match_profile_form_shortcode',
			'na_player_matches'            => 'render_player_matches_shortcode',
			'na_recommended_lobbies'       => 'render_recommended_lobbies_shortcode',
			'na_avatar_editor'             => 'render_avatar_editor_shortcode',
			'na_player_status_panel'       => 'render_player_status_panel_shortcode',
			'na_friend_system'             => 'render_friend_system_shortcode',
			'na_friend_notifications'      => 'render_friend_notifications_shortcode',
			'na_rank_progress'             => 'render_rank_progress_shortcode',
			'na_rewards_wallet'            => 'render_rewards_wallet_shortcode',
			'na_platform_invite'           => 'render_platform_invite_shortcode',
			'na_leaderboard'               => 'render_leaderboard_shortcode',
			'na_top_players'               => 'render_top_players_shortcode',
			'na_lobby_chat'                => 'render_lobby_chat_shortcode',
			'na_featured_game_communities' => 'render_featured_game_communities_shortcode',
			'na_vr_hangout_spaces'         => 'render_vr_hangout_spaces_shortcode',
			'na_upcoming_events'           => 'render_upcoming_events_shortcode',
			'na_creator_hub'               => 'render_creator_hub_shortcode',
			'na_creator_dashboard'         => 'render_creator_dashboard_shortcode',
			'na_streamer_program'          => 'render_streamer_program_shortcode',
			'na_creator_application'       => 'render_creator_application_shortcode',
			'na_creator_profile_editor'    => 'render_creator_profile_editor_shortcode',
			'na_featured_streamers'        => 'render_featured_streamers_shortcode',
			'na_creator_gear'              => 'render_creator_gear_shortcode',
			'na_mobile_app'                => 'render_mobile_app_shortcode',
			'na_login_panel'               => 'render_login_panel_shortcode',
			'na_membership_plans'          => 'render_membership_plans_shortcode',
			'na_edit_lobby'                => 'render_edit_lobby_form_shortcode',
			'na_edit_lobby_form'           => 'render_edit_lobby_form_shortcode',
		);

		foreach ( $shortcodes as $tag => $method ) {
			if ( shortcode_exists( $tag ) || ! is_callable( array( 'VR_Game_Lobby_Core', $method ) ) ) {
				continue;
			}

			add_shortcode( $tag, array( 'VR_Game_Lobby_Core', $method ) );
		}
	}
}

if ( ! function_exists( 'na_maybe_bootstrap_never_alone_core' ) ) {
	function na_maybe_bootstrap_never_alone_core(): void {
		if ( shortcode_exists( 'na_user_dashboard' ) && shortcode_exists( 'na_featured_game_communities' ) ) {
			return;
		}

		if ( class_exists( 'VR_Game_Lobby_Core', false ) ) {
			if ( is_callable( array( 'VR_Game_Lobby_Core', 'init' ) ) ) {
				VR_Game_Lobby_Core::init();
			}

			na_register_never_alone_core_shortcodes_if_available();
			return;
		}

		if ( ! defined( 'WP_PLUGIN_DIR' ) ) {
			return;
		}

		$core_plugin_file = trailingslashit( WP_PLUGIN_DIR ) . 'never-alone-core/never-alone-core.php';

		if ( ! file_exists( $core_plugin_file ) ) {
			return;
		}

		include_once $core_plugin_file;

		if ( function_exists( 'never_alone_core_init' ) ) {
			never_alone_core_init();
			na_register_never_alone_core_shortcodes_if_available();
			return;
		}

		if ( class_exists( 'VR_Game_Lobby_Core', false ) && is_callable( array( 'VR_Game_Lobby_Core', 'init' ) ) ) {
			VR_Game_Lobby_Core::init();
		}

		na_register_never_alone_core_shortcodes_if_available();
	}
}
add_action( 'after_setup_theme', 'na_maybe_bootstrap_never_alone_core', 0 );

function na_setup_theme(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	register_nav_menus(
		array(
			'primary'                => __( 'Primary Menu', 'never-alone' ),
			'primary_menu'           => __( 'Primary Menu', 'never-alone' ),
			'logged_in_primary'      => __( 'Logged-In Primary Menu', 'never-alone' ),
			'logged_out_primary'     => __( 'Logged-Out Primary Menu', 'never-alone' ),
			'footer_platform_menu'   => __( 'Footer Platform Menu', 'never-alone' ),
			'footer_player_menu'     => __( 'Footer Player Menu', 'never-alone' ),
			'footer_community_menu'  => __( 'Footer Community Menu', 'never-alone' ),
			'footer_support_menu'    => __( 'Footer Support Menu', 'never-alone' ),
		)
	);
}
add_action( 'after_setup_theme', 'na_setup_theme' );

function na_enqueue_assets(): void {
	$style_path = get_stylesheet_directory() . '/style.css';
	$loader_path = get_stylesheet_directory() . '/assets/na-loader.js';

	wp_enqueue_style(
		'na-style',
		get_stylesheet_uri(),
		array(),
		file_exists( $style_path ) ? (string) filemtime( $style_path ) : wp_get_theme()->get( 'Version' )
	);

	wp_enqueue_script(
		'na-page-loader',
		get_template_directory_uri() . '/assets/na-loader.js',
		array(),
		file_exists( $loader_path ) ? (string) filemtime( $loader_path ) : wp_get_theme()->get( 'Version' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'na_enqueue_assets' );

function na_should_enable_page_loader(): bool {
	if ( is_admin() ) {
		return false;
	}

	$heavy_page_slugs = array(
		'dashboard',
		'lobbies',
		'cross-platform-lobby-hub',
		'vr-lobby-hub',
		'gear',
		'games',
		'match-profile',
		'find-players',
		'recommended-lobbies',
		'friends',
	);

	if ( is_page( $heavy_page_slugs ) ) {
		return true;
	}

	if ( is_singular() ) {
		$post = get_post();

		if ( $post instanceof WP_Post ) {
			$heavy_shortcodes = array(
				'na_user_dashboard',
				'na_lobby_list',
				'vr_game_lobbies',
				'na_gear_store',
				'na_game_updates',
				'na_recommended_games',
				'na_player_matches',
				'na_recommended_lobbies',
				'na_friend_system',
			);

			foreach ( $heavy_shortcodes as $shortcode ) {
				if ( has_shortcode( (string) $post->post_content, $shortcode ) ) {
					return true;
				}
			}
		}
	}

	return false;
}

function na_add_dashboard_body_class( array $classes ): array {
	if ( is_page( 'dashboard' ) || is_page_template( 'page-dashboard.php' ) ) {
		$classes[] = 'na-dashboard-body';
	}

	if ( na_should_enable_page_loader() ) {
		$classes[] = 'na-loader-enabled';
		$classes[] = 'na-heavy-page';
		$classes[] = 'na-is-loading';
	}

	return array_values( array_unique( $classes ) );
}
add_filter( 'body_class', 'na_add_dashboard_body_class' );

function na_print_service_worker_registration(): void {
	if ( is_admin() ) {
		return;
	}
	?>
	<script>
	if ('serviceWorker' in navigator) {
		window.addEventListener('load', function () {
			navigator.serviceWorker.register('<?php echo esc_js( home_url( '/service-worker.js' ) ); ?>', { scope: '/' }).catch(function () {});
		});
	}
	</script>
	<?php
}
add_action( 'wp_footer', 'na_print_service_worker_registration', 20 );

if ( ! function_exists( 'na_user_can_access_wp_admin' ) ) {
	function na_user_can_access_wp_admin( $user = null ): bool {
		$capabilities = array( 'activate_plugins', 'manage_options', 'edit_users', 'edit_posts' );

		foreach ( $capabilities as $capability ) {
			if ( $user instanceof WP_User ) {
				if ( user_can( $user, $capability ) ) {
					return true;
				}
			} elseif ( current_user_can( $capability ) ) {
				return true;
			}
		}

		return false;
	}
}

if ( ! function_exists( 'na_redirect_players_after_login' ) ) {
	function na_redirect_players_after_login( string $redirect_to, string $requested_redirect_to, $user ): string {
		if ( $user instanceof WP_User && na_user_can_access_wp_admin( $user ) ) {
			if ( ! empty( $requested_redirect_to ) ) {
				return $requested_redirect_to;
			}

			return ! empty( $redirect_to ) ? $redirect_to : admin_url();
		}

		return home_url( '/app/' );
	}
}
add_filter( 'login_redirect', 'na_redirect_players_after_login', 10, 3 );

if ( ! function_exists( 'na_redirect_players_from_wp_admin' ) ) {
	function na_redirect_players_from_wp_admin(): void {
		if ( ! is_admin() || ! is_user_logged_in() ) {
			return;
		}

		if ( ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		global $pagenow;
		if ( in_array( $pagenow, array( 'admin-ajax.php', 'admin-post.php', 'async-upload.php' ), true ) ) {
			return;
		}

		if ( na_user_can_access_wp_admin() ) {
			return;
		}

		wp_safe_redirect( home_url( '/app/' ) );
		exit;
	}
}
add_action( 'admin_init', 'na_redirect_players_from_wp_admin' );

function na_serve_root_manifest(): void {
	$request_path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$request_path = strtok( $request_path, '?' );

	if ( '/manifest.json' !== $request_path ) {
		return;
	}

	$manifest_path = get_template_directory() . '/manifest.json';

	if ( ! file_exists( $manifest_path ) ) {
		status_header( 404 );
		exit;
	}

	header( 'Content-Type: application/manifest+json; charset=utf-8' );
	header( 'Cache-Control: no-cache, no-store, must-revalidate' );
	readfile( $manifest_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	exit;
}
add_action( 'template_redirect', 'na_serve_root_manifest', 0 );

function na_serve_root_service_worker(): void {
	$request_path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$request_path = strtok( $request_path, '?' );

	if ( '/service-worker.js' !== $request_path ) {
		return;
	}

	$service_worker_path = get_template_directory() . '/service-worker.js';

	if ( ! file_exists( $service_worker_path ) ) {
		status_header( 404 );
		exit;
	}

	header( 'Content-Type: application/javascript; charset=utf-8' );
	header( 'Service-Worker-Allowed: /' );
	header( 'Cache-Control: no-cache, no-store, must-revalidate' );
	readfile( $service_worker_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
	exit;
}
add_action( 'template_redirect', 'na_serve_root_service_worker', 0 );

function na_serve_digital_asset_links(): void {
	$request_path = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$request_path = strtok( $request_path, '?' );

	if ( '/.well-known/assetlinks.json' !== $request_path ) {
		return;
	}

	$assetlinks_paths = array(
		ABSPATH . '.well-known/assetlinks.json',
		get_template_directory() . '/assetlinks.json',
	);

	foreach ( $assetlinks_paths as $assetlinks_path ) {
		if ( file_exists( $assetlinks_path ) ) {
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Cache-Control: no-cache, no-store, must-revalidate' );
			readfile( $assetlinks_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile
			exit;
		}
	}

	status_header( 404 );
	header( 'Content-Type: application/json; charset=utf-8' );
	echo wp_json_encode( array( 'error' => 'assetlinks.json not configured' ) );
	exit;
}
add_action( 'template_redirect', 'na_serve_digital_asset_links', 0 );

if ( ! function_exists( 'never_alone_theme_image_url' ) ) {
	function never_alone_theme_image_url( string $relative_path ): string {
		$relative_path = ltrim( $relative_path, '/' );
		$file_path     = get_template_directory() . '/' . $relative_path;
		$fallback      = 'assets/images/game-covers/vr-general-card.webp';

		if ( file_exists( $file_path ) ) {
			return get_template_directory_uri() . '/' . $relative_path;
		}

		return get_template_directory_uri() . '/' . $fallback;
	}
}

if ( ! function_exists( 'never_alone_get_players_online_count' ) ) {
	function never_alone_get_players_online_count(): int {
		$minutes         = absint( apply_filters( 'never_alone_players_online_minutes', 15 ) );
		$minutes         = $minutes > 0 ? $minutes : 15;
		$threshold       = current_time( 'timestamp' ) - ( $minutes * MINUTE_IN_SECONDS );
		$online_statuses = array(
			'available',
			'ready_to_invite',
			'looking_for_squad',
			'in_lobby',
			'in_game',
			'in_raid',
			'away',
			'do_not_disturb',
		);
		$users           = get_users(
			array(
				'fields'     => 'ID',
				'number'     => 500,
				'meta_query' => array(
					'relation' => 'AND',
					array(
						'key'     => 'na_status_updated_at',
						'compare' => 'EXISTS',
					),
					array(
						'key'     => 'na_player_status',
						'value'   => $online_statuses,
						'compare' => 'IN',
					),
				),
			)
		);
		$count           = 0;

		foreach ( $users as $user_id ) {
			$updated_at = get_user_meta( absint( $user_id ), 'na_status_updated_at', true );

			if ( is_numeric( $updated_at ) ) {
				$updated_timestamp = absint( $updated_at );
			} else {
				$updated_timestamp = $updated_at ? strtotime( (string) $updated_at ) : 0;
			}

			if ( $updated_timestamp >= $threshold ) {
				$count++;
			}
		}

		return $count;
	}
}

if ( ! function_exists( 'never_alone_get_open_lobbies_count' ) ) {
	function never_alone_get_open_lobbies_count(): int {
		$closed_statuses = array( 'Full', 'Cancelled', 'full', 'cancelled' );
		$query = new WP_Query(
			array(
				'post_type'      => 'game_lobby',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'relation' => 'OR',
						array(
							'key'     => '_lobby_status',
							'value'   => $closed_statuses,
							'compare' => 'NOT IN',
						),
						array(
							'key'     => '_lobby_status',
							'compare' => 'NOT EXISTS',
						),
					),
					array(
						'relation' => 'OR',
						array(
							'key'     => 'lobby_status',
							'value'   => $closed_statuses,
							'compare' => 'NOT IN',
						),
						array(
							'key'     => 'lobby_status',
							'compare' => 'NOT EXISTS',
						),
					),
				),
			)
		);
		$count = 0;

		foreach ( $query->posts as $post_id ) {
			$post_id         = absint( $post_id );
			$current_players = get_post_meta( $post_id, '_current_players', true );
			$max_players     = get_post_meta( $post_id, '_max_players', true );

			if ( '' === $current_players ) {
				$current_players = get_post_meta( $post_id, 'current_players', true );
			}

			if ( '' === $max_players ) {
				$max_players = get_post_meta( $post_id, 'max_players', true );
			}

			if ( '' === $max_players || absint( $max_players ) <= 0 || absint( $current_players ) < absint( $max_players ) ) {
				$count++;
			}
		}

		return $count;
	}
}

if ( ! function_exists( 'never_alone_get_events_this_week_count' ) ) {
	function never_alone_get_events_this_week_count(): int {
		$event_post_types = array_filter(
			array( 'event', 'tribe_events', 'na_event', 'game_event' ),
			'post_type_exists'
		);

		if ( empty( $event_post_types ) ) {
			return 0;
		}

		$week_start = strtotime( 'monday this week', current_time( 'timestamp' ) );
		$week_end   = strtotime( 'sunday this week 23:59:59', current_time( 'timestamp' ) );
		$date_keys  = array( 'event_date', '_event_start_date', 'EventStartDate', '_na_event_date', 'na_event_date', 'start_date' );
		$query      = new WP_Query(
			array(
				'post_type'      => $event_post_types,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$count      = 0;

		foreach ( $query->posts as $post_id ) {
			foreach ( $date_keys as $date_key ) {
				$date_value = get_post_meta( absint( $post_id ), $date_key, true );

				if ( ! $date_value ) {
					continue;
				}

				$timestamp = is_numeric( $date_value ) ? absint( $date_value ) : strtotime( (string) $date_value );

				if ( $timestamp && $timestamp >= $week_start && $timestamp <= $week_end ) {
					$count++;
					break;
				}
			}
		}

		return $count;
	}
}

if ( ! function_exists( 'never_alone_get_squad_finder_label' ) ) {
	function never_alone_get_squad_finder_label(): string {
		return (string) apply_filters( 'never_alone_squad_finder_label', '24/7' );
	}
}

/**
 * Recommended Never Alone pages:
 * Home /, VR Lobby Hub /vr-lobby-hub/, Cross-Platform Hub /cross-platform-lobby-hub/,
 * All Lobbies /lobbies/, Games /games/, Events /events/, Leaderboards /leaderboards/,
 * Avatars /avatars/, Community /community/, Dashboard /dashboard/, Friends /friends/,
 * Find Players /find-players/, Match Profile /match-profile/, Recommended Lobbies /recommended-lobbies/,
 * Create Lobby /create-lobby/, Invite Friends /invite-friends/, Rewards /rewards/,
 * Streamer Program /streamer-program/, Support /support/, Sitemap /sitemap/,
 * Community Guidelines /community-guidelines/, Rewards Rules /rewards-rules/,
 * Privacy Policy /privacy-policy/, Terms of Service /terms-of-service/.
 */
