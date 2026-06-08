<?php
/**
 * Plugin Name: Never Alone Core
 * Description: Registers VR game lobbies, lobby creation forms, lobby pages, and join handling.
 * Version: 1.0.0
 * Author: VR Game Lobby Core
 * Text Domain: never-alone-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class VR_Game_Lobby_Core {
	private const POST_TYPE = 'game_lobby';
	private const CHAT_POST_TYPE = 'na_chat_message';
	private const GAME_COMMUNITY_POST_TYPE = 'na_game_community';
	private const HANGOUT_SPACE_POST_TYPE = 'na_hangout_space';
	private const EVENT_POST_TYPE = 'na_event';
	private const HUB_TAXONOMY = 'hub_type';
	private const NONCE_ACTION = 'vr_game_lobby_save_meta';
	private const NONCE_NAME = 'vr_game_lobby_meta_nonce';
	private const FORM_ACTION = 'vr_create_lobby';
	private const FORM_NONCE_ACTION = 'vr_create_lobby_form';
	private const FORM_NONCE_NAME = 'vr_create_lobby_nonce';
	private const JOIN_ACTION = 'vr_join_lobby';
	private const JOIN_NONCE_NAME = 'vr_join_lobby_nonce';
	private const MANAGE_BADGES_CAPABILITY = 'manage_never_alone_badges';

	private static $form_errors = array();
	private static $form_values = array();
	private static $join_errors = array();

	private const META_FIELDS = array(
		'game_name'       => 'text',
		'platform'        => 'text',
		'max_players'     => 'number',
		'current_players' => 'number',
		'start_time'      => 'datetime',
		'lobby_status'    => 'select',
		'skill_level'     => 'text',
		'invite_link'     => 'text',
	);

	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		add_action( 'init', array( __CLASS__, 'register_chat_message_post_type' ) );
		add_action( 'init', array( __CLASS__, 'register_managed_content_post_types' ) );
		add_action( 'init', array( __CLASS__, 'register_hub_taxonomy' ) );
		add_action( 'init', array( __CLASS__, 'register_meta_fields' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_create_lobby_form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_join_lobby_action' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_edit_lobby_form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_match_profile_form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_avatar_editor_form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_player_status_form' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_join_hangout_space_action' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_friend_actions' ) );
		add_action( 'template_redirect', array( __CLASS__, 'capture_referral_code_cookie' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'handle_platform_invite_form' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_managed_content_meta_boxes' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( __CLASS__, 'save_meta_fields' ) );
		add_action( 'save_post_' . self::GAME_COMMUNITY_POST_TYPE, array( __CLASS__, 'save_managed_content_meta_fields' ) );
		add_action( 'save_post_' . self::HANGOUT_SPACE_POST_TYPE, array( __CLASS__, 'save_managed_content_meta_fields' ) );
		add_action( 'save_post_' . self::EVENT_POST_TYPE, array( __CLASS__, 'save_managed_content_meta_fields' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'map_meta_cap', array( __CLASS__, 'map_never_alone_badges_capability' ), 10, 4 );
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_ranks_badges_user_search' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_ranks_badges_admin_page_save' ) );
		add_action( 'admin_post_na_save_ranks_badges', array( __CLASS__, 'handle_ranks_badges_admin_save' ) );
		add_action( 'admin_post_na_update_player_rewards', array( __CLASS__, 'handle_ranks_badges_admin_save' ) );
		add_action( 'admin_post_na_save_social_integrations', array( __CLASS__, 'handle_social_integrations_save' ) );
		add_action( 'user_register', array( __CLASS__, 'handle_referral_user_register' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_filter( 'manage_' . self::CHAT_POST_TYPE . '_posts_columns', array( __CLASS__, 'filter_chat_message_admin_columns' ) );
		add_action( 'manage_' . self::CHAT_POST_TYPE . '_posts_custom_column', array( __CLASS__, 'render_chat_message_admin_column' ), 10, 2 );
		add_filter( 'template_include', array( __CLASS__, 'load_single_lobby_template' ) );
		add_shortcode( 'vr_game_lobbies', array( __CLASS__, 'render_lobbies_shortcode' ) );
		add_shortcode( 'vr_create_lobby_form', array( __CLASS__, 'render_create_lobby_form_shortcode' ) );
		add_shortcode( 'never_alone_lobby_dashboard', array( __CLASS__, 'render_lobby_dashboard_shortcode' ) );
		add_shortcode( 'vr_lobby_dashboard', array( __CLASS__, 'render_lobby_dashboard_shortcode' ) );
		add_shortcode( 'na_user_dashboard', array( __CLASS__, 'render_user_dashboard_shortcode' ) );
		add_shortcode( 'na_lobby_search', array( __CLASS__, 'render_lobby_search_shortcode' ) );
		add_shortcode( 'na_match_profile_form', array( __CLASS__, 'render_match_profile_form_shortcode' ) );
		add_shortcode( 'na_player_matches', array( __CLASS__, 'render_player_matches_shortcode' ) );
		add_shortcode( 'na_recommended_lobbies', array( __CLASS__, 'render_recommended_lobbies_shortcode' ) );
		add_shortcode( 'na_avatar_editor', array( __CLASS__, 'render_avatar_editor_shortcode' ) );
		add_shortcode( 'na_player_status_panel', array( __CLASS__, 'render_player_status_panel_shortcode' ) );
		add_shortcode( 'na_friend_system', array( __CLASS__, 'render_friend_system_shortcode' ) );
		add_shortcode( 'na_friend_notifications', array( __CLASS__, 'render_friend_notifications_shortcode' ) );
		add_shortcode( 'na_rank_progress', array( __CLASS__, 'render_rank_progress_shortcode' ) );
		add_shortcode( 'na_rewards_wallet', array( __CLASS__, 'render_rewards_wallet_shortcode' ) );
		add_shortcode( 'na_platform_invite', array( __CLASS__, 'render_platform_invite_shortcode' ) );
		add_shortcode( 'na_leaderboard', array( __CLASS__, 'render_leaderboard_shortcode' ) );
		add_shortcode( 'na_top_players', array( __CLASS__, 'render_top_players_shortcode' ) );
		add_shortcode( 'na_lobby_chat', array( __CLASS__, 'render_lobby_chat_shortcode' ) );
		add_shortcode( 'na_featured_game_communities', array( __CLASS__, 'render_featured_game_communities_shortcode' ) );
		add_shortcode( 'na_vr_hangout_spaces', array( __CLASS__, 'render_vr_hangout_spaces_shortcode' ) );
		add_shortcode( 'na_upcoming_events', array( __CLASS__, 'render_upcoming_events_shortcode' ) );
		
		add_shortcode( 'na_edit_lobby_form', array( __CLASS__, 'render_edit_lobby_form_shortcode' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_cancel_lobby_action' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_reopen_lobby_action' ) );
		add_action( 'template_redirect', array( __CLASS__, 'handle_edit_lobby_form' ) );
		
	}

	public static function activate(): void {
		self::register_post_type();
		self::register_chat_message_post_type();
		self::register_managed_content_post_types();
		self::register_hub_taxonomy();
		self::seed_managed_content_defaults();
		flush_rewrite_rules();
	}

	public static function deactivate(): void {
	}

	private static function seed_managed_content_defaults(): void {
		self::seed_post_type_if_empty(
			self::GAME_COMMUNITY_POST_TYPE,
			array(
				array( 'title' => 'Ghosts of Tabor', 'menu_order' => 1, 'meta' => array( '_na_game_subtitle' => 'VR Extraction Shooter', '_na_game_players' => '18.4K players', '_na_game_platform' => 'Meta Quest / PC VR', '_na_game_status' => 'hot', '_na_game_slug_key' => 'ghosts-of-tabor' ) ),
				array( 'title' => 'Contractors Showdown', 'menu_order' => 2, 'meta' => array( '_na_game_subtitle' => 'VR Battle Royale', '_na_game_players' => '12.9K players', '_na_game_platform' => 'Meta Quest / PC VR', '_na_game_status' => 'open', '_na_game_slug_key' => 'contractors-showdown' ) ),
				array( 'title' => 'ARC Raiders', 'menu_order' => 3, 'meta' => array( '_na_game_subtitle' => 'Extraction Shooter', '_na_game_players' => '24.1K players', '_na_game_platform' => 'Cross-platform', '_na_game_status' => 'new', '_na_game_slug_key' => 'arc-raiders' ) ),
				array( 'title' => 'VRChat', 'menu_order' => 4, 'meta' => array( '_na_game_subtitle' => 'VR Social World', '_na_game_players' => '42.7K players', '_na_game_platform' => 'Quest / PC VR', '_na_game_status' => 'live', '_na_game_slug_key' => 'vrchat' ) ),
				array( 'title' => 'Fortnite', 'menu_order' => 5, 'meta' => array( '_na_game_subtitle' => 'Battle Royale', '_na_game_players' => '68.2K players', '_na_game_platform' => 'Cross-platform', '_na_game_status' => 'open', '_na_game_slug_key' => 'fortnite' ) ),
				array( 'title' => 'Helldivers 2', 'menu_order' => 6, 'meta' => array( '_na_game_subtitle' => 'Co-op PvE', '_na_game_players' => '21.6K players', '_na_game_platform' => 'PC / PlayStation 5', '_na_game_status' => 'open', '_na_game_slug_key' => 'helldivers-2' ) ),
			)
		);

		self::seed_post_type_if_empty(
			self::HANGOUT_SPACE_POST_TYPE,
			array(
				array( 'title' => 'Chill Lounge', 'menu_order' => 1, 'meta' => array( '_na_hangout_people_count' => '136 people', '_na_hangout_icon' => 'lounge', '_na_hangout_color' => 'magenta', '_na_hangout_status' => 'featured' ) ),
				array( 'title' => 'Tournament Prep Room', 'menu_order' => 2, 'meta' => array( '_na_hangout_people_count' => '42 people', '_na_hangout_icon' => 'trophy', '_na_hangout_color' => 'cyan', '_na_hangout_status' => 'open' ) ),
				array( 'title' => 'Dance Club', 'menu_order' => 3, 'meta' => array( '_na_hangout_people_count' => '78 people', '_na_hangout_icon' => 'music', '_na_hangout_color' => 'purple', '_na_hangout_status' => 'live' ) ),
				array( 'title' => 'New Player Meetup', 'menu_order' => 4, 'meta' => array( '_na_hangout_people_count' => '95 people', '_na_hangout_icon' => 'new-player', '_na_hangout_color' => 'blue', '_na_hangout_status' => 'open' ) ),
			)
		);

		$timestamp = current_time( 'timestamp' );
		self::seed_post_type_if_empty(
			self::EVENT_POST_TYPE,
			array(
				array( 'title' => 'Tournament Night', 'menu_order' => 1, 'meta' => array( '_na_event_date' => date( 'Y-m-d', strtotime( '+7 days', $timestamp ) ), '_na_event_time' => '20:00', '_na_event_subtitle' => '5v5 Championship', '_na_event_player_count' => '128 players', '_na_event_status' => 'featured' ) ),
				array( 'title' => 'Co-op Friday', 'menu_order' => 2, 'meta' => array( '_na_event_date' => date( 'Y-m-d', strtotime( '+14 days', $timestamp ) ), '_na_event_time' => '19:00', '_na_event_subtitle' => 'Co-op Challenges & Prizes', '_na_event_player_count' => '64 players', '_na_event_status' => 'upcoming' ) ),
				array( 'title' => 'Community Meetup', 'menu_order' => 3, 'meta' => array( '_na_event_date' => date( 'Y-m-d', strtotime( '+21 days', $timestamp ) ), '_na_event_time' => '18:00', '_na_event_subtitle' => 'Meet, Chat & Play', '_na_event_player_count' => '96 players', '_na_event_status' => 'upcoming' ) ),
			)
		);
	}

	private static function seed_post_type_if_empty( string $post_type, array $items ): void {
		$existing = new WP_Query(
			array(
				'post_type'      => $post_type,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		if ( ! empty( $existing->posts ) ) {
			return;
		}

		foreach ( $items as $item ) {
			$post_id = wp_insert_post(
				array(
					'post_type'    => $post_type,
					'post_status'  => 'publish',
					'post_title'   => sanitize_text_field( $item['title'] ?? '' ),
					'post_content' => '',
					'menu_order'   => absint( $item['menu_order'] ?? 0 ),
				)
			);

			if ( ! $post_id || is_wp_error( $post_id ) ) {
				continue;
			}

			foreach ( (array) ( $item['meta'] ?? array() ) as $meta_key => $meta_value ) {
				update_post_meta( absint( $post_id ), sanitize_key( $meta_key ), sanitize_text_field( $meta_value ) );
			}
		}
	}

	public static function enqueue_assets(): void {
		wp_enqueue_style(
			'never-alone-lobby',
			plugin_dir_url( __FILE__ ) . 'assets/lobby.css',
			array(),
			'1.0.0'
		);

		if ( ! is_admin() ) {
			wp_enqueue_script(
				'never-alone-chat',
				plugin_dir_url( __FILE__ ) . 'assets/chat.js',
				array(),
				'1.0.0',
				true
			);

			wp_enqueue_script(
				'never-alone-social',
				plugin_dir_url( __FILE__ ) . 'assets/social.js',
				array(),
				'1.0.0',
				true
			);
		}
	}

	public static function register_admin_menu(): void {
		add_menu_page(
			__( 'Never Alone', 'never-alone-core' ),
			__( 'Never Alone', 'never-alone-core' ),
			'activate_plugins',
			'never-alone',
			array( __CLASS__, 'render_admin_dashboard_page' ),
			'dashicons-groups',
			26
		);

		add_submenu_page(
			'never-alone',
			__( 'Dashboard', 'never-alone-core' ),
			__( 'Dashboard', 'never-alone-core' ),
			'activate_plugins',
			'never-alone',
			array( __CLASS__, 'render_admin_dashboard_page' )
		);

		add_submenu_page(
			'never-alone',
			__( 'Ranks & Badges', 'never-alone-core' ),
			__( 'Ranks & Badges', 'never-alone-core' ),
			'activate_plugins',
			'never-alone-ranks-badges',
			array( __CLASS__, 'render_ranks_badges_admin_page' )
		);

		add_submenu_page(
			'never-alone',
			__( 'Social Integrations', 'never-alone-core' ),
			__( 'Social Integrations', 'never-alone-core' ),
			'manage_options',
			'never-alone-social-integrations',
			array( __CLASS__, 'render_social_integrations_admin_page' )
		);
	}

	public static function render_admin_dashboard_page(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'never-alone' ) );
		}
		?>
		<div class="wrap na-ranks-badges-admin">
			<h1><?php esc_html_e( 'Never Alone', 'never-alone-core' ); ?></h1>
			<div class="na-ranks-badges-panel">
				<h2><?php esc_html_e( 'Admin Dashboard', 'never-alone-core' ); ?></h2>
				<p><?php esc_html_e( 'Manage player rewards, badges, social integrations, and Never Alone settings.', 'never-alone-core' ); ?></p>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=never-alone-ranks-badges' ) ); ?>"><?php esc_html_e( 'Open Ranks & Badges', 'never-alone-core' ); ?></a>
					<?php if ( current_user_can( 'manage_options' ) ) : ?>
						<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=never-alone-social-integrations' ) ); ?>"><?php esc_html_e( 'Open Social Integrations', 'never-alone-core' ); ?></a>
					<?php endif; ?>
				</p>
			</div>
		</div>
		<?php
	}

	public static function render_never_alone_admin_dashboard_page(): void {
		self::render_admin_dashboard_page();
	}
	public static function handle_social_integrations_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage social integrations.', 'never-alone-core' ) );
		}

		if (
			! isset( $_POST['na_social_integrations_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['na_social_integrations_nonce'] ) ), 'na_social_integrations_save' )
		) {
			wp_die( esc_html__( 'Security check failed.', 'never-alone-core' ) );
		}

		update_option( 'na_discord_webhook_url', isset( $_POST['na_discord_webhook_url'] ) ? esc_url_raw( wp_unslash( $_POST['na_discord_webhook_url'] ) ) : '' );

		foreach ( self::get_social_integration_checkbox_options() as $option_name => $label ) {
			unset( $label );
			update_option( $option_name, isset( $_POST[ $option_name ] ) ? '1' : '0' );
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => 'never-alone-social-integrations',
					'updated'  => '1',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	public static function render_social_integrations_admin_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage social integrations.', 'never-alone-core' ) );
		}

		$webhook_url = (string) get_option( 'na_discord_webhook_url', '' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Never Alone Social Integrations', 'never-alone-core' ); ?></h1>
			<?php if ( isset( $_GET['updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['updated'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Social integration settings saved.', 'never-alone-core' ); ?></p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'na_social_integrations_save', 'na_social_integrations_nonce' ); ?>
				<input type="hidden" name="action" value="na_save_social_integrations">

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="na-discord-webhook-url"><?php esc_html_e( 'Discord Webhook URL', 'never-alone-core' ); ?></label></th>
						<td>
							<input id="na-discord-webhook-url" class="regular-text" type="url" name="na_discord_webhook_url" value="<?php echo esc_attr( $webhook_url ); ?>" autocomplete="off">
							<p class="description"><?php esc_html_e( 'Stored privately in WordPress options and never shown on the frontend.', 'never-alone-core' ); ?></p>
						</td>
					</tr>
					<?php foreach ( self::get_social_integration_checkbox_options() as $option_name => $label ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $option_name ); ?>" value="1" <?php checked( self::is_social_option_enabled( $option_name ) ); ?>>
									<?php esc_html_e( 'Enabled', 'never-alone-core' ); ?>
								</label>
							</td>
						</tr>
					<?php endforeach; ?>
				</table>

				<?php submit_button( __( 'Save Social Integrations', 'never-alone-core' ) ); ?>
			</form>
		</div>
		<?php
	}

	private static function get_social_integration_checkbox_options(): array {
		return array(
			'na_discord_lobby_alerts_enabled'  => __( 'Discord new lobby alerts', 'never-alone-core' ),
			'na_discord_ready_alerts_enabled'  => __( 'Discord ready-to-invite alerts', 'never-alone-core' ),
			'na_social_share_buttons_enabled'  => __( 'Lobby social share buttons', 'never-alone-core' ),
			'na_facebook_share_enabled'        => __( 'Facebook share button', 'never-alone-core' ),
			'na_discord_share_enabled'         => __( 'Discord copy message button', 'never-alone-core' ),
		);
	}

	private static function is_social_option_enabled( string $option_name ): bool {
		return '1' === (string) get_option( $option_name, '0' );
	}

	private static function send_discord_webhook_message( $message, $embeds = array() ): bool {
		$webhook_url = esc_url_raw( (string) get_option( 'na_discord_webhook_url', '' ) );

		if ( '' === $webhook_url ) {
			return false;
		}

		$payload = array(
			'content' => sanitize_textarea_field( (string) $message ),
		);

		if ( is_array( $embeds ) && ! empty( $embeds ) ) {
			$payload['embeds'] = $embeds;
		}

		$response = wp_remote_post(
			$webhook_url,
			array(
				'headers' => array(
					'Content-Type' => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
				'timeout' => 8,
			)
		);

		if ( is_wp_error( $response ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Never Alone Discord webhook failed: ' . $response->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}

			return false;
		}

		$status_code = absint( wp_remote_retrieve_response_code( $response ) );
		$success     = $status_code >= 200 && $status_code < 300;

		if ( ! $success && defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( 'Never Alone Discord webhook returned HTTP ' . $status_code ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}

		return $success;
	}

	private static function maybe_send_new_lobby_discord_alert( int $post_id ): void {
		if ( ! self::is_social_option_enabled( 'na_discord_lobby_alerts_enabled' ) || self::POST_TYPE !== get_post_type( $post_id ) ) {
			return;
		}

		$author_id       = absint( get_post_field( 'post_author', $post_id ) );
		$host            = $author_id ? get_user_by( 'id', $author_id ) : false;
		$host_name       = $host ? sanitize_text_field( $host->display_name ?: $host->user_login ) : __( 'Unknown host', 'never-alone-core' );
		$game_name       = self::get_lobby_meta_value( $post_id, '_game_name', 'game_name' );
		$hub_type        = self::get_lobby_hub_type( $post_id );
		$platform        = self::get_lobby_meta_value( $post_id, '_platform', 'platform' );
		$skill_level     = self::get_lobby_meta_value( $post_id, '_skill_level', 'skill_level' );
		$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );
		$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );
		$title           = get_the_title( $post_id );
		$permalink       = get_permalink( $post_id );
		$message         = sprintf(
			"New Never Alone Lobby Created\n\n**%s**\nGame: %s\nHub: %s\nPlatform: %s\nSkill: %s\nPlayers: %s\nHost: %s\n\nJoin the squad:\n%s",
			$title,
			self::get_option_label( $game_name, self::get_game_options() ) ?: __( 'Game TBD', 'never-alone-core' ),
			self::get_option_label( $hub_type, self::get_hub_type_options() ) ?: __( 'Unassigned Hub', 'never-alone-core' ),
			self::get_option_label( $platform, self::get_platform_options() ) ?: __( 'Platform TBD', 'never-alone-core' ),
			self::get_option_label( $skill_level, self::get_skill_level_options() ) ?: __( 'Not set', 'never-alone-core' ),
			$max_players ? sprintf( '%1$d/%2$d', $current_players, $max_players ) : (string) $current_players,
			$host_name,
			$permalink
		);

		self::send_discord_webhook_message( $message );
	}

	private static function maybe_send_ready_status_discord_alert( int $user_id, string $status, string $game ): void {
		if ( ! self::is_social_option_enabled( 'na_discord_ready_alerts_enabled' ) || ! in_array( $status, array( 'ready_to_invite', 'looking_for_squad' ), true ) ) {
			return;
		}

		$rate_key = 'na_discord_ready_' . absint( $user_id ) . '_' . sanitize_key( $status ) . '_' . sanitize_key( $game );

		if ( get_transient( $rate_key ) ) {
			return;
		}

		$user = get_user_by( 'id', $user_id );

		if ( ! $user ) {
			return;
		}

		$game_label   = $game ? self::get_option_label( $game, self::get_game_options() ) : __( 'Not set', 'never-alone-core' );
		$status_label = self::get_player_status_label( $status );
		$message      = sprintf(
			"Player Looking for Squad\n\n%s is ready to play.\nGame: %s\nStatus: %s\n\nFind them on Never Alone:\n%s",
			sanitize_text_field( $user->display_name ?: $user->user_login ),
			$game_label,
			$status_label,
			home_url( '/find-players/' )
		);

		if ( self::send_discord_webhook_message( $message ) ) {
			set_transient( $rate_key, 1, 15 * MINUTE_IN_SECONDS );
		}
	}

	public static function handle_ranks_badges_user_search(): void {
		if ( ! is_admin() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'never-alone-ranks-badges' !== $page || empty( $_GET['na_user_search'] ) ) {
			return;
		}

		$search = sanitize_text_field( wp_unslash( $_GET['na_user_search'] ) );
		if ( '' === $search ) {
			return;
		}

		$users = self::get_ranks_badges_user_search_results( $search );
		if ( 1 !== count( $users ) ) {
			return;
		}

		$matched_user_id = absint( $users[0]->ID ?? 0 );
		if ( ! $matched_user_id ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=never-alone-ranks-badges&user_id=' . $matched_user_id ) );
		exit;
	}

	public static function handle_ranks_badges_admin_page_save(): void {
		if ( ! is_admin() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'never-alone-ranks-badges' !== $page ) {
			return;
		}

		$form_action = isset( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
		if ( ! in_array( $form_action, array( 'na_update_player_rewards', 'na_save_ranks_badges' ), true ) ) {
			return;
		}

		self::handle_ranks_badges_admin_save();
	}

	private static function get_ranks_badges_user_search_results( string $search ): array {
		$users       = array();
		$found_by_id = false;

		if ( is_numeric( $search ) ) {
			$found_by_id = get_userdata( absint( $search ) );
		}

		$searched_users = get_users(
			array(
				'number'         => 12,
				'search'         => '*' . $search . '*',
				'search_columns' => array( 'user_login', 'user_email', 'display_name', 'user_nicename' ),
				'fields'         => array( 'ID', 'display_name', 'user_login', 'user_email', 'user_nicename' ),
			)
		);

		if ( $found_by_id ) {
			$searched_users = array_merge( array( $found_by_id ), $searched_users );
		}

		foreach ( $searched_users as $found_user ) {
			$found_user_id = absint( $found_user->ID ?? 0 );

			if ( $found_user_id ) {
				$users[ $found_user_id ] = $found_user;
			}
		}

		return array_values( $users );
	}

	public static function handle_ranks_badges_admin_save(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'never-alone' ) );
		}

		if (
			! isset( $_POST['na_ranks_badges_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['na_ranks_badges_nonce'] ) ), 'na_ranks_badges_save' )
		) {
			wp_die( esc_html__( 'Security check failed.', 'never-alone-core' ) );
		}

		$user_id = isset( $_POST['na_user_id'] ) ? absint( wp_unslash( $_POST['na_user_id'] ) ) : 0;
		$user    = $user_id ? get_userdata( $user_id ) : false;

		if ( ! $user ) {
			wp_die( esc_html__( 'User not found.', 'never-alone-core' ) );
		}

		$available_badges = self::get_available_badges();
		$submitted_badges = isset( $_POST['na_user_badges'] ) && is_array( $_POST['na_user_badges'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['na_user_badges'] ) )
			: array();
		$valid_badges = array_values( array_intersect( $submitted_badges, array_keys( $available_badges ) ) );
		update_user_meta( $user_id, 'na_user_badges', $valid_badges );

		$featured_badge = isset( $_POST['na_featured_badge'] ) ? sanitize_key( wp_unslash( $_POST['na_featured_badge'] ) ) : '';
		self::set_featured_badge( $user_id, $featured_badge );

		$streamer_status_options = array( 'none', 'applicant', 'approved', 'verified', 'partner' );
		$streamer_status = isset( $_POST['na_streamer_status'] ) ? sanitize_key( wp_unslash( $_POST['na_streamer_status'] ) ) : 'none';
		if ( ! in_array( $streamer_status, $streamer_status_options, true ) ) {
			$streamer_status = 'none';
		}

		$streamer_tiers = self::get_streamer_tiers();
		$streamer_tier  = isset( $_POST['na_streamer_tier'] ) ? absint( wp_unslash( $_POST['na_streamer_tier'] ) ) : 0;
		if ( ! array_key_exists( $streamer_tier, $streamer_tiers ) ) {
			$streamer_tier = 0;
		}

		update_user_meta( $user_id, 'na_streamer_status', $streamer_status );
		update_user_meta( $user_id, 'na_streamer_tier', $streamer_tier );
		update_user_meta( $user_id, 'na_streamer_channel_url', isset( $_POST['na_streamer_channel_url'] ) ? esc_url_raw( wp_unslash( $_POST['na_streamer_channel_url'] ) ) : '' );
		update_user_meta( $user_id, 'na_streamer_referral_code', isset( $_POST['na_streamer_referral_code'] ) ? sanitize_text_field( wp_unslash( $_POST['na_streamer_referral_code'] ) ) : '' );

		$xp_adjustment = isset( $_POST['na_xp_adjustment'] ) ? intval( wp_unslash( $_POST['na_xp_adjustment'] ) ) : 0;
		if ( $xp_adjustment > 0 ) {
			self::award_user_xp(
				$user_id,
				$xp_adjustment,
				'admin_xp_adjustment',
				array(
					'admin_user_id' => get_current_user_id(),
				)
			);
		}

		$points_adjustment = isset( $_POST['na_points_adjustment'] ) ? intval( wp_unslash( $_POST['na_points_adjustment'] ) ) : 0;
		if ( 0 !== $points_adjustment ) {
			if ( $points_adjustment > 0 ) {
				self::award_user_points(
					$user_id,
					$points_adjustment,
					'admin_points_adjustment',
					array(
						'admin_user_id' => get_current_user_id(),
					)
				);
			} else {
				$current_balance = absint( get_user_meta( $user_id, 'na_points_balance', true ) );
				$new_balance     = max( 0, $current_balance + $points_adjustment );
				update_user_meta( $user_id, 'na_points_balance', $new_balance );
				self::add_reward_log_entry(
					$user_id,
					array(
						'type'    => 'points',
						'amount'  => $points_adjustment,
						'reason'  => 'admin_points_adjustment',
						'context' => array(
							'admin_user_id' => get_current_user_id(),
						),
					)
				);
			}
		}

		$admin_tiers = self::get_admin_tiers();
		$admin_tier  = isset( $_POST['na_admin_tier'] ) ? absint( wp_unslash( $_POST['na_admin_tier'] ) ) : 0;
		if ( ! array_key_exists( $admin_tier, $admin_tiers ) ) {
			$admin_tier = 0;
		}

		update_user_meta( $user_id, 'na_admin_tier', $admin_tier );

		wp_safe_redirect(
			admin_url( 'admin.php?page=never-alone-ranks-badges&updated=1&user_id=' . absint( $user_id ) )
		);
		exit;
	}

	public static function render_ranks_badges_admin_page(): void {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.', 'never-alone' ) );
		}

		$search   = sanitize_text_field( wp_unslash( $_GET['na_user_search'] ?? '' ) );
		$user_id  = isset( $_GET['user_id'] ) ? absint( wp_unslash( $_GET['user_id'] ) ) : 0;
		$user_id  = $user_id ?: ( isset( $_GET['na_user_id'] ) ? absint( wp_unslash( $_GET['na_user_id'] ) ) : 0 );
		$users    = array();
		$user     = $user_id ? get_userdata( $user_id ) : false;
		if ( $user ) {
			self::sync_user_rank_level( $user_id );
		}

		if ( $search ) {
			$users = self::get_ranks_badges_user_search_results( $search );
		}

		$badges            = self::get_available_badges();
		$user_badges       = $user ? self::get_user_badges( $user_id ) : array();
		$featured_badge    = $user ? self::get_featured_badge_key( $user_id ) : '';
		$streamer_tiers    = self::get_streamer_tiers();
		$admin_tiers       = self::get_admin_tiers();
		$streamer_statuses = array(
			'none'      => __( 'None', 'never-alone-core' ),
			'applicant' => __( 'Applicant', 'never-alone-core' ),
			'approved'  => __( 'Approved', 'never-alone-core' ),
			'verified'  => __( 'Verified', 'never-alone-core' ),
			'partner'   => __( 'Partner', 'never-alone-core' ),
		);
		?>
		<div class="wrap na-ranks-badges-admin">
			<?php self::render_ranks_badges_admin_styles(); ?>
			<h1><?php esc_html_e( 'Never Alone Ranks & Badges', 'never-alone-core' ); ?></h1>
			<?php self::render_ranks_badges_diagnostic_notice(); ?>

			<?php if ( isset( $_GET['updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['updated'] ) ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Never Alone player rewards updated.', 'never-alone-core' ); ?></p></div>
			<?php endif; ?>

			<div class="na-ranks-badges-panel">
				<h2><?php esc_html_e( 'Search Users', 'never-alone-core' ); ?></h2>
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
					<input type="hidden" name="page" value="never-alone-ranks-badges">
					<input type="search" name="na_user_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'User ID, username, display name, or email', 'never-alone-core' ); ?>">
					<button class="button button-primary" type="submit"><?php esc_html_e( 'Search', 'never-alone-core' ); ?></button>
				</form>

				<?php if ( $search ) : ?>
					<div class="na-ranks-badges-user-results">
						<?php if ( $users ) : ?>
							<?php foreach ( $users as $found_user ) : ?>
								<a class="na-ranks-badges-user-card" href="<?php echo esc_url( add_query_arg( array( 'page' => 'never-alone-ranks-badges', 'user_id' => absint( $found_user->ID ) ), admin_url( 'admin.php' ) ) ); ?>">
									<strong><?php echo esc_html( $found_user->display_name ?: $found_user->user_login ); ?></strong>
									<span><?php echo esc_html( '#' . absint( $found_user->ID ) . ' | ' . $found_user->user_login ); ?></span>
									<small><?php echo esc_html( $found_user->user_email ); ?></small>
									<em class="button button-primary"><?php esc_html_e( 'Edit Rewards', 'never-alone-core' ); ?></em>
								</a>
							<?php endforeach; ?>
						<?php else : ?>
							<div class="notice notice-warning inline"><p><?php esc_html_e( 'No matching users found.', 'never-alone-core' ); ?></p></div>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ( ! $user ) : ?>
				<div class="notice notice-info"><p><?php esc_html_e( 'Search for a user to edit rewards.', 'never-alone-core' ); ?></p></div>
			<?php endif; ?>

			<?php if ( $user ) : ?>
				<div class="na-ranks-badges-panel">
					<h2><?php echo esc_html( $user->display_name ?: $user->user_login ); ?></h2>
					<p>
						<?php echo esc_html( '#' . $user_id ); ?> |
						<?php echo esc_html( $user->user_email ); ?>
					</p>
					<div class="na-ranks-badges-grid">
						<div class="na-ranks-badges-field">
							<span><?php esc_html_e( 'User ID', 'never-alone-core' ); ?></span>
							<strong><?php echo esc_html( absint( $user_id ) ); ?></strong>
						</div>
						<div class="na-ranks-badges-field">
							<span><?php esc_html_e( 'Display Name', 'never-alone-core' ); ?></span>
							<strong><?php echo esc_html( $user->display_name ?: $user->user_login ); ?></strong>
						</div>
						<div class="na-ranks-badges-field">
							<span><?php esc_html_e( 'Email', 'never-alone-core' ); ?></span>
							<strong><?php echo esc_html( $user->user_email ); ?></strong>
						</div>
						<div class="na-ranks-badges-field">
							<span><?php esc_html_e( 'Featured Badge', 'never-alone-core' ); ?></span>
							<strong><?php echo esc_html( $featured_badge && isset( $badges[ $featured_badge ] ) ? $badges[ $featured_badge ]['label'] : __( 'None', 'never-alone-core' ) ); ?></strong>
						</div>
						<div class="na-ranks-badges-field">
							<span><?php esc_html_e( 'Streamer Tier', 'never-alone-core' ); ?></span>
							<?php $summary_streamer_tier = absint( get_user_meta( $user_id, 'na_streamer_tier', true ) ); ?>
							<strong><?php echo esc_html( $streamer_tiers[ $summary_streamer_tier ]['label'] ?? __( 'None', 'never-alone-core' ) ); ?></strong>
						</div>
						<div class="na-ranks-badges-field">
							<span><?php esc_html_e( 'Admin Tier', 'never-alone-core' ); ?></span>
							<?php $summary_admin_tier = absint( get_user_meta( $user_id, 'na_admin_tier', true ) ); ?>
							<strong><?php echo esc_html( $admin_tiers[ $summary_admin_tier ] ?? __( 'None', 'never-alone-core' ) ); ?></strong>
						</div>
					</div>
					<?php self::render_featured_badge( $user_id ); ?>
					<?php self::render_user_badges( $user_id, 12 ); ?>
					<?php self::render_streamer_tier_badge( $user_id ); ?>
					<?php $current_selected_admin_tier = absint( get_user_meta( $user_id, 'na_admin_tier', true ) ); ?>
					<?php if ( isset( $admin_tiers[ $current_selected_admin_tier ] ) && $current_selected_admin_tier > 0 ) : ?>
						<span class="na-admin-tier-label"><?php echo esc_html( $admin_tiers[ $current_selected_admin_tier ] ); ?></span>
					<?php endif; ?>
					<?php echo self::render_user_rank_progress( $user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo self::render_user_points_wallet( $user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<div class="na-ranks-badges-panel na-referral-admin-panel">
						<h3><?php esc_html_e( 'Referral Details', 'never-alone-core' ); ?></h3>
						<?php
						$referral_code = self::get_user_referral_code( $user_id );
						$invites       = self::get_platform_invites_sent( $user_id );
						?>
						<p><strong><?php esc_html_e( 'Referral Code:', 'never-alone-core' ); ?></strong> <?php echo esc_html( $referral_code ); ?></p>
						<p><strong><?php esc_html_e( 'Signup URL:', 'never-alone-core' ); ?></strong> <code><?php echo esc_html( self::get_user_referral_signup_url( $user_id ) ); ?></code></p>
						<p><strong><?php esc_html_e( 'Referred By User ID:', 'never-alone-core' ); ?></strong> <?php echo esc_html( absint( get_user_meta( $user_id, 'na_referred_by_user_id', true ) ) ); ?></p>
						<p><strong><?php esc_html_e( 'Successful Signups:', 'never-alone-core' ); ?></strong> <?php echo esc_html( number_format_i18n( absint( get_user_meta( $user_id, 'na_referral_signup_count', true ) ) ) ); ?></p>
						<p><strong><?php esc_html_e( 'Platform Invites Sent:', 'never-alone-core' ); ?></strong> <?php echo esc_html( number_format_i18n( count( $invites ) ) ); ?></p>
						<?php if ( $invites ) : ?>
							<div class="na-reward-log-list">
								<?php foreach ( array_slice( array_reverse( $invites ), 0, 8 ) as $invite ) : ?>
									<div class="na-reward-log-item">
										<span><?php echo esc_html( sanitize_text_field( $invite['status'] ?? 'sent' ) ); ?></span>
										<strong><?php echo esc_html( substr( sanitize_text_field( $invite['email_hash'] ?? '' ), 0, 14 ) ); ?></strong>
										<small><?php echo esc_html( sanitize_text_field( $invite['sent_at'] ?? '' ) ); ?></small>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>

					<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=never-alone-ranks-badges' ) ); ?>">
						<?php wp_nonce_field( 'na_ranks_badges_save', 'na_ranks_badges_nonce' ); ?>
						<input type="hidden" name="action" value="na_update_player_rewards">
						<input type="hidden" name="na_user_id" value="<?php echo esc_attr( $user_id ); ?>">

						<h3><?php esc_html_e( 'Assigned Badges', 'never-alone-core' ); ?></h3>
						<div class="na-ranks-badges-checkbox-grid na-ranks-badges-badge-list">
							<?php foreach ( $badges as $badge_key => $badge ) : ?>
								<label>
									<input type="checkbox" name="na_user_badges[]" value="<?php echo esc_attr( $badge_key ); ?>" <?php checked( in_array( $badge_key, $user_badges, true ) ); ?>>
									<span><?php echo esc_html( $badge['icon'] . ' ' . $badge['label'] ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>

						<label class="na-ranks-badges-field">
							<span><?php esc_html_e( 'Featured Badge', 'never-alone-core' ); ?></span>
							<select name="na_featured_badge">
								<option value=""><?php esc_html_e( 'Auto-select first assigned badge', 'never-alone-core' ); ?></option>
								<?php foreach ( $badges as $badge_key => $badge ) : ?>
									<option value="<?php echo esc_attr( $badge_key ); ?>" <?php selected( $featured_badge, $badge_key ); ?>><?php echo esc_html( $badge['label'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>

						<h3><?php esc_html_e( 'Streamer', 'never-alone-core' ); ?></h3>
						<div class="na-ranks-badges-grid">
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'Streamer Status', 'never-alone-core' ); ?></span>
								<select name="na_streamer_status">
									<?php $streamer_status = sanitize_key( get_user_meta( $user_id, 'na_streamer_status', true ) ?: 'none' ); ?>
									<?php foreach ( $streamer_statuses as $status_key => $status_label ) : ?>
										<option value="<?php echo esc_attr( $status_key ); ?>" <?php selected( $streamer_status, $status_key ); ?>><?php echo esc_html( $status_label ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'Streamer Tier', 'never-alone-core' ); ?></span>
								<select name="na_streamer_tier">
									<?php $streamer_tier = absint( get_user_meta( $user_id, 'na_streamer_tier', true ) ); ?>
									<?php foreach ( $streamer_tiers as $tier_key => $tier ) : ?>
										<option value="<?php echo esc_attr( $tier_key ); ?>" <?php selected( $streamer_tier, $tier_key ); ?>><?php echo esc_html( $tier['label'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</label>
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'Channel URL', 'never-alone-core' ); ?></span>
								<input type="url" name="na_streamer_channel_url" value="<?php echo esc_url( get_user_meta( $user_id, 'na_streamer_channel_url', true ) ); ?>">
							</label>
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'Referral Code', 'never-alone-core' ); ?></span>
								<input type="text" name="na_streamer_referral_code" value="<?php echo esc_attr( get_user_meta( $user_id, 'na_streamer_referral_code', true ) ); ?>">
							</label>
						</div>

						<h3><?php esc_html_e( 'XP & Squad Points', 'never-alone-core' ); ?></h3>
						<div class="na-ranks-badges-grid">
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'XP Total', 'never-alone-core' ); ?></span>
								<input type="text" value="<?php echo esc_attr( number_format_i18n( absint( get_user_meta( $user_id, 'na_xp_total', true ) ) ) ); ?>" readonly>
							</label>
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'Current Level', 'never-alone-core' ); ?></span>
								<input type="text" value="<?php echo esc_attr( number_format_i18n( absint( get_user_meta( $user_id, 'na_player_level', true ) ) ) ); ?>" readonly>
							</label>
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'Current Rank', 'never-alone-core' ); ?></span>
								<input type="text" value="<?php echo esc_attr( sanitize_text_field( (string) get_user_meta( $user_id, 'na_player_rank', true ) ) ); ?>" readonly>
							</label>
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'Add XP', 'never-alone-core' ); ?></span>
								<input type="number" name="na_xp_adjustment" min="0" step="1" value="0">
							</label>
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'Points Balance', 'never-alone-core' ); ?></span>
								<input type="text" value="<?php echo esc_attr( number_format_i18n( absint( get_user_meta( $user_id, 'na_points_balance', true ) ) ) ); ?>" readonly>
							</label>
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'Adjust Points', 'never-alone-core' ); ?></span>
								<input type="number" name="na_points_adjustment" step="1" value="0">
							</label>
							<label class="na-ranks-badges-field">
								<span><?php esc_html_e( 'Lifetime Points', 'never-alone-core' ); ?></span>
								<input type="text" value="<?php echo esc_attr( number_format_i18n( absint( get_user_meta( $user_id, 'na_points_lifetime', true ) ) ) ); ?>" readonly>
							</label>
						</div>

						<h3><?php esc_html_e( 'Never Alone Admin Tier', 'never-alone-core' ); ?></h3>
						<label class="na-ranks-badges-field">
							<span><?php esc_html_e( 'Admin Tier', 'never-alone-core' ); ?></span>
							<select name="na_admin_tier">
								<?php $admin_tier = absint( get_user_meta( $user_id, 'na_admin_tier', true ) ); ?>
								<?php foreach ( $admin_tiers as $tier_key => $tier_label ) : ?>
									<option value="<?php echo esc_attr( $tier_key ); ?>" <?php selected( $admin_tier, $tier_key ); ?>><?php echo esc_html( $tier_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>

						<p><button class="button button-primary button-large" type="submit"><?php esc_html_e( 'Save Ranks & Badges', 'never-alone-core' ); ?></button></p>
					</form>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function render_ranks_badges_admin_styles(): void {
		?>
		<style>
			.na-ranks-badges-admin {
				color: #1d2327;
				max-width: 1180px;
			}
			.na-ranks-badges-admin h1,
			.na-ranks-badges-admin h2,
			.na-ranks-badges-admin h3,
			.na-ranks-badges-admin label,
			.na-ranks-badges-admin p,
			.na-ranks-badges-admin td,
			.na-ranks-badges-admin th,
			.na-ranks-badges-admin strong,
			.na-ranks-badges-admin small {
				color: #1d2327;
			}
			.na-ranks-badges-panel {
				background: #fff;
				border: 1px solid #dcdcde;
				border-radius: 8px;
				box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
				color: #1d2327;
				margin: 16px 0;
				padding: 16px;
			}
			.na-ranks-badges-grid,
			.na-ranks-badges-user-results,
			.na-ranks-badges-badge-list {
				display: grid;
				gap: 12px;
				grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
			}
			.na-ranks-badges-field,
			.na-ranks-badges-user-card,
			.na-ranks-badges-badge-list label {
				background: #fff;
				border: 1px solid #dcdcde;
				border-radius: 6px;
				color: #1d2327;
				display: grid;
				gap: 6px;
				padding: 12px;
				text-decoration: none;
			}
			.na-ranks-badges-badge-list label {
				background: #f6f7f7;
			}
			.na-ranks-badges-field strong,
			.na-ranks-badges-field span,
			.na-ranks-badges-badge-list label span,
			.na-ranks-badges-user-card strong,
			.na-ranks-badges-user-card span,
			.na-ranks-badges-user-card small {
				color: #1d2327;
			}
			.na-ranks-badges-field input,
			.na-ranks-badges-field select,
			.na-ranks-badges-panel input[type="search"],
			.na-ranks-badges-panel input[type="text"],
			.na-ranks-badges-panel input[type="number"],
			.na-ranks-badges-panel input[type="url"] {
				color: #1d2327;
				max-width: 100%;
				width: 100%;
			}
			.na-ranks-badges-user-card .button {
				color: #fff;
				font-style: normal;
				justify-self: start;
				margin-top: 4px;
			}
			.na-ranks-badges-panel .na-rank-progress,
			.na-ranks-badges-panel .na-rewards-wallet,
			.na-ranks-badges-panel .na-reward-log-list,
			.na-ranks-badges-panel .na-reward-log-item {
				color: #fff;
			}
			.na-ranks-badges-panel .na-rank-progress *,
			.na-ranks-badges-panel .na-rewards-wallet *,
			.na-ranks-badges-panel .na-reward-log-list *,
			.na-ranks-badges-panel .na-reward-log-item * {
				color: inherit;
			}
			.na-ranks-badges-admin .na-ranks-badges-field input[type="text"],
			.na-ranks-badges-admin .na-ranks-badges-field input[type="url"],
			.na-ranks-badges-admin .na-ranks-badges-field input[readonly],
			.na-ranks-badges-admin .na-ranks-badges-field select,
			.na-ranks-badges-admin .na-ranks-badges-panel input[type="search"] {
				background: #27324a;
				border-color: #3b4b6f;
				color: #f5f7ff;
			}
			.na-ranks-badges-admin .na-ranks-badges-field input::placeholder,
			.na-ranks-badges-admin .na-ranks-badges-panel input[type="search"]::placeholder {
				color: #aab6cf;
				opacity: 1;
			}
			.na-ranks-badges-admin .na-ranks-badges-field input[type="number"] {
				background: #fff;
				border-color: #8c8f94;
				color: #1d2327;
			}
			.na-ranks-badges-user-card:hover,
			.na-ranks-badges-user-card:focus {
				border-color: #2271b1;
				box-shadow: 0 0 0 1px #2271b1;
			}
		</style>
		<?php
	}

	private static function get_available_badges(): array {
		return array(
			'founder'           => array( 'label' => __( 'Founder', 'never-alone-core' ), 'description' => __( 'One of the original Never Alone community members.', 'never-alone-core' ), 'type' => 'founder', 'icon' => '🌌', 'color' => 'purple', 'rarity' => 'legendary' ),
			'first_wave'        => array( 'label' => __( 'First Wave', 'never-alone-core' ), 'description' => __( 'Joined during the first wave of Never Alone players.', 'never-alone-core' ), 'type' => 'founder', 'icon' => '⚡', 'color' => 'cyan', 'rarity' => 'epic' ),
			'signal_pioneer'    => array( 'label' => __( 'Signal Pioneer', 'never-alone-core' ), 'description' => __( 'Helped grow the early Never Alone signal.', 'never-alone-core' ), 'type' => 'founder', 'icon' => '📡', 'color' => 'magenta', 'rarity' => 'epic' ),
			'original_squad'    => array( 'label' => __( 'Original Squad', 'never-alone-core' ), 'description' => __( 'A founding squad member.', 'never-alone-core' ), 'type' => 'founder', 'icon' => '◈', 'color' => 'purple', 'rarity' => 'rare' ),
			'beta_vanguard'     => array( 'label' => __( 'Beta Vanguard', 'never-alone-core' ), 'description' => __( 'Tested early Never Alone features.', 'never-alone-core' ), 'type' => 'founder', 'icon' => '▲', 'color' => 'cyan', 'rarity' => 'rare' ),
			'streamer'          => array( 'label' => __( 'Streamer', 'never-alone-core' ), 'description' => __( 'Streams Never Alone games or lobbies.', 'never-alone-core' ), 'type' => 'streamer', 'icon' => '▶', 'color' => 'magenta', 'rarity' => 'common' ),
			'verified_streamer' => array( 'label' => __( 'Verified Streamer', 'never-alone-core' ), 'description' => __( 'A verified Never Alone creator.', 'never-alone-core' ), 'type' => 'streamer', 'icon' => '🎥', 'color' => 'magenta', 'rarity' => 'rare' ),
			'featured_streamer' => array( 'label' => __( 'Featured Streamer', 'never-alone-core' ), 'description' => __( 'Featured by the Never Alone community.', 'never-alone-core' ), 'type' => 'streamer', 'icon' => '◉', 'color' => 'magenta', 'rarity' => 'epic' ),
			'partner_creator'   => array( 'label' => __( 'Partner Creator', 'never-alone-core' ), 'description' => __( 'An official Never Alone creator partner.', 'never-alone-core' ), 'type' => 'partner', 'icon' => '🚀', 'color' => 'purple', 'rarity' => 'legendary' ),
			'raid_host'         => array( 'label' => __( 'Raid Host', 'never-alone-core' ), 'description' => __( 'Hosts raid-ready squads.', 'never-alone-core' ), 'type' => 'achievement', 'icon' => '⚔', 'color' => 'orange', 'rarity' => 'rare' ),
			'clip_maker'        => array( 'label' => __( 'Clip Maker', 'never-alone-core' ), 'description' => __( 'Shares standout community clips.', 'never-alone-core' ), 'type' => 'achievement', 'icon' => '●', 'color' => 'pink', 'rarity' => 'common' ),
			'community_guide'   => array( 'label' => __( 'Community Guide', 'never-alone-core' ), 'description' => __( 'Helps new players find squads and get connected.', 'never-alone-core' ), 'type' => 'community', 'icon' => '🧭', 'color' => 'cyan', 'rarity' => 'rare' ),
			'event_host'        => array( 'label' => __( 'Event Host', 'never-alone-core' ), 'description' => __( 'Runs Never Alone events.', 'never-alone-core' ), 'type' => 'event', 'icon' => '◆', 'color' => 'purple', 'rarity' => 'rare' ),
			'top_inviter'       => array( 'label' => __( 'Top Inviter', 'never-alone-core' ), 'description' => __( 'Brings squads together.', 'never-alone-core' ), 'type' => 'achievement', 'icon' => '+', 'color' => 'cyan', 'rarity' => 'rare' ),
			'lobby_legend'      => array( 'label' => __( 'Lobby Legend', 'never-alone-core' ), 'description' => __( 'Known for great lobby leadership.', 'never-alone-core' ), 'type' => 'achievement', 'icon' => '★', 'color' => 'gold', 'rarity' => 'legendary' ),
			'moderator'         => array( 'label' => __( 'Moderator', 'never-alone-core' ), 'description' => __( 'Community moderation team.', 'never-alone-core' ), 'type' => 'moderator', 'icon' => '◆', 'color' => 'blue', 'rarity' => 'epic' ),
			'admin'             => array( 'label' => __( 'Admin', 'never-alone-core' ), 'description' => __( 'Never Alone admin team.', 'never-alone-core' ), 'type' => 'admin', 'icon' => '■', 'color' => 'red', 'rarity' => 'legendary' ),
			'developer'         => array( 'label' => __( 'Developer', 'never-alone-core' ), 'description' => __( 'Builds Never Alone.', 'never-alone-core' ), 'type' => 'admin', 'icon' => '</>', 'color' => 'cyan', 'rarity' => 'legendary' ),
		);
	}

	private static function get_user_badges( $user_id ): array {
		$user_id = absint( $user_id );
		$badges  = get_user_meta( $user_id, 'na_user_badges', true );

		if ( ! is_array( $badges ) ) {
			return array();
		}

		$available_badges = self::get_available_badges();
		$badges           = array_map( 'sanitize_key', $badges );

		return array_values( array_intersect( array_unique( $badges ), array_keys( $available_badges ) ) );
	}

	private static function user_has_badge( $user_id, $badge_key ): bool {
		return in_array( sanitize_key( $badge_key ), self::get_user_badges( absint( $user_id ) ), true );
	}

	private static function assign_user_badge( $user_id, $badge_key ): bool {
		$user_id          = absint( $user_id );
		$badge_key        = sanitize_key( $badge_key );
		$available_badges = self::get_available_badges();

		if ( ! $user_id || ! isset( $available_badges[ $badge_key ] ) ) {
			return false;
		}

		$badges = self::get_user_badges( $user_id );
		if ( ! in_array( $badge_key, $badges, true ) ) {
			$badges[] = $badge_key;
			update_user_meta( $user_id, 'na_user_badges', array_values( $badges ) );
		}

		return true;
	}

	private static function remove_user_badge( $user_id, $badge_key ): bool {
		$user_id   = absint( $user_id );
		$badge_key = sanitize_key( $badge_key );

		if ( ! $user_id ) {
			return false;
		}

		$badges = array_values( array_diff( self::get_user_badges( $user_id ), array( $badge_key ) ) );
		update_user_meta( $user_id, 'na_user_badges', $badges );

		if ( $badge_key === sanitize_key( get_user_meta( $user_id, 'na_featured_badge', true ) ) ) {
			delete_user_meta( $user_id, 'na_featured_badge' );
		}

		return true;
	}

	private static function set_featured_badge( $user_id, $badge_key ): bool {
		$user_id   = absint( $user_id );
		$badge_key = sanitize_key( $badge_key );

		if ( ! $user_id ) {
			return false;
		}

		if ( ! $badge_key ) {
			delete_user_meta( $user_id, 'na_featured_badge' );
			return true;
		}

		if ( self::user_has_badge( $user_id, $badge_key ) ) {
			update_user_meta( $user_id, 'na_featured_badge', $badge_key );
			return true;
		}

		delete_user_meta( $user_id, 'na_featured_badge' );
		return false;
	}

	private static function get_featured_badge_key( $user_id ): string {
		$user_id          = absint( $user_id );
		$available_badges = self::get_available_badges();
		$user_badges      = self::get_user_badges( $user_id );
		$featured_badge   = sanitize_key( get_user_meta( $user_id, 'na_featured_badge', true ) );

		if ( $featured_badge && isset( $available_badges[ $featured_badge ] ) && in_array( $featured_badge, $user_badges, true ) ) {
			return $featured_badge;
		}

		return $user_badges[0] ?? '';
	}

	private static function render_user_badges( $user_id, $limit = 3 ): void {
		$available_badges = self::get_available_badges();
		$user_badges      = array_slice( self::get_user_badges( absint( $user_id ) ), 0, max( 1, absint( $limit ) ) );

		if ( ! $user_badges ) {
			return;
		}
		?>
		<div class="na-badge-row">
			<?php foreach ( $user_badges as $badge_key ) : ?>
				<?php
				if ( ! isset( $available_badges[ $badge_key ] ) ) {
					continue;
				}
				$badge = $available_badges[ $badge_key ];
				?>
				<span class="na-badge-pill na-badge-<?php echo esc_attr( sanitize_html_class( $badge['type'] ) ); ?> na-badge-rarity-<?php echo esc_attr( sanitize_html_class( $badge['rarity'] ) ); ?>" title="<?php echo esc_attr( $badge['description'] ); ?>">
					<span aria-hidden="true"><?php echo esc_html( $badge['icon'] ); ?></span>
					<span><?php echo esc_html( $badge['label'] ); ?></span>
				</span>
			<?php endforeach; ?>
		</div>
		<?php
	}

	private static function render_featured_badge( $user_id ): void {
		$badge_key        = self::get_featured_badge_key( absint( $user_id ) );
		$available_badges = self::get_available_badges();

		if ( ! $badge_key || ! isset( $available_badges[ $badge_key ] ) ) {
			return;
		}

		$badge = $available_badges[ $badge_key ];
		?>
		<span class="na-badge-featured na-badge-<?php echo esc_attr( sanitize_html_class( $badge['type'] ) ); ?> na-badge-rarity-<?php echo esc_attr( sanitize_html_class( $badge['rarity'] ) ); ?>" title="<?php echo esc_attr( $badge['description'] ); ?>">
			<span aria-hidden="true"><?php echo esc_html( $badge['icon'] ); ?></span>
			<span><?php echo esc_html( $badge['label'] ); ?></span>
		</span>
		<?php
	}

	private static function get_streamer_tiers(): array {
		return array(
			0 => array( 'label' => __( 'None', 'never-alone-core' ), 'description' => __( 'No streamer tier assigned.', 'never-alone-core' ), 'benefits' => array() ),
			1 => array( 'label' => __( 'Rising Creator', 'never-alone-core' ), 'description' => __( 'Emerging Never Alone creator.', 'never-alone-core' ), 'benefits' => array( __( 'Streamer badge eligibility', 'never-alone-core' ) ) ),
			2 => array( 'label' => __( 'Squad Host', 'never-alone-core' ), 'description' => __( 'Builds recurring squads.', 'never-alone-core' ), 'benefits' => array( __( 'Squad discovery boosts', 'never-alone-core' ) ) ),
			3 => array( 'label' => __( 'Featured Streamer', 'never-alone-core' ), 'description' => __( 'Creator featured by Never Alone.', 'never-alone-core' ), 'benefits' => array( __( 'Featured streamer badge', 'never-alone-core' ) ) ),
			4 => array( 'label' => __( 'Partner Creator', 'never-alone-core' ), 'description' => __( 'Official Never Alone partner creator.', 'never-alone-core' ), 'benefits' => array( __( 'Partner creator features', 'never-alone-core' ) ) ),
			5 => array( 'label' => __( 'Never Alone Ambassador', 'never-alone-core' ), 'description' => __( 'Top community creator and ambassador.', 'never-alone-core' ), 'benefits' => array( __( 'Ambassador recognition', 'never-alone-core' ) ) ),
		);
	}

	private static function render_streamer_tier_badge( $user_id ): void {
		$tier  = absint( get_user_meta( absint( $user_id ), 'na_streamer_tier', true ) );
		$tiers = self::get_streamer_tiers();

		if ( ! $tier || ! isset( $tiers[ $tier ] ) ) {
			return;
		}
		?>
		<span class="na-streamer-tier-badge">
			<span aria-hidden="true">▶</span>
			<span><?php echo esc_html( $tiers[ $tier ]['label'] ); ?></span>
		</span>
		<?php
	}

	private static function get_admin_tiers(): array {
		return array(
			0 => __( 'None', 'never-alone-core' ),
			1 => __( 'Support', 'never-alone-core' ),
			2 => __( 'Moderator', 'never-alone-core' ),
			3 => __( 'Senior Moderator', 'never-alone-core' ),
			4 => __( 'Admin', 'never-alone-core' ),
			5 => __( 'Super Admin', 'never-alone-core' ),
		);
	}

	public static function map_never_alone_badges_capability( array $caps, string $cap, int $user_id, array $args ): array {
		unset( $args );

		if ( self::MANAGE_BADGES_CAPABILITY !== $cap ) {
			return $caps;
		}

		if ( user_can( $user_id, 'manage_options' ) || absint( get_user_meta( $user_id, 'na_admin_tier', true ) ) >= 5 ) {
			return array( 'exist' );
		}

		return array( 'do_not_allow' );
	}

	private static function current_user_can_manage_na_badges(): bool {
		return current_user_can( 'activate_plugins' );
	}

	private static function render_ranks_badges_diagnostic_notice(): void {
		if ( ! is_admin() || ! self::current_user_can_manage_na_badges() ) {
			return;
		}

		$user        = wp_get_current_user();
		$roles       = $user instanceof WP_User ? array_map( 'sanitize_key', (array) $user->roles ) : array();
		$roles_label = $roles ? implode( ', ', $roles ) : __( 'none', 'never-alone-core' );
		?>
		<div class="notice notice-info">
			<p>
				<strong><?php esc_html_e( 'Never Alone admin diagnostics:', 'never-alone-core' ); ?></strong>
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: user ID, 2: role list, 3: manage_options result. */
						__( 'User ID %1$d. Roles: %2$s. manage_options: %3$s.', 'never-alone-core' ),
						get_current_user_id(),
						$roles_label,
						current_user_can( 'manage_options' ) ? 'true' : 'false'
					)
				);
				?>
			</p>
		</div>
		<?php
	}

	private static function get_user_referral_code( $user_id ): string {
		$user_id = absint( $user_id );
		$user    = $user_id ? get_userdata( $user_id ) : false;

		if ( ! $user ) {
			return '';
		}

		$existing = sanitize_key( get_user_meta( $user_id, 'na_referral_code', true ) );
		if ( $existing ) {
			return $existing;
		}

		$base = sanitize_title( $user->user_login ?: $user->display_name ?: 'player' );
		$base = $base ?: 'player';

		for ( $attempt = 0; $attempt < 8; $attempt++ ) {
			$suffix = strtolower( wp_generate_password( 4, false, false ) );
			$code   = sanitize_key( $base . '-' . $suffix );

			if ( ! self::get_user_by_referral_code( $code ) ) {
				update_user_meta( $user_id, 'na_referral_code', $code );
				return $code;
			}
		}

		$code = sanitize_key( $base . '-' . $user_id . '-' . time() );
		update_user_meta( $user_id, 'na_referral_code', $code );

		return $code;
	}

	private static function get_user_by_referral_code( $code ): int {
		$code = sanitize_key( $code );

		if ( ! $code ) {
			return 0;
		}

		$users = get_users(
			array(
				'number'     => 1,
				'fields'     => 'ids',
				'meta_key'   => 'na_referral_code',
				'meta_value' => $code,
			)
		);

		return $users ? absint( $users[0] ) : 0;
	}

	private static function get_user_referral_signup_url( $user_id ): string {
		$code = self::get_user_referral_code( absint( $user_id ) );

		return add_query_arg( 'na_ref', rawurlencode( $code ), wp_registration_url() );
	}

	public static function capture_referral_code_cookie(): void {
		if ( empty( $_GET['na_ref'] ) ) {
			return;
		}

		$code = sanitize_key( wp_unslash( $_GET['na_ref'] ) );
		if ( ! $code ) {
			return;
		}

		setcookie( 'na_referral_code', $code, time() + ( 30 * DAY_IN_SECONDS ), COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
		$_COOKIE['na_referral_code'] = $code;
	}

	private static function get_platform_invites_sent( int $user_id ): array {
		$invites = get_user_meta( $user_id, 'na_platform_invites_sent', true );

		return is_array( $invites ) ? $invites : array();
	}

	private static function get_user_referral_points_earned( int $user_id ): int {
		$log   = get_user_meta( $user_id, 'na_rewards_log', true );
		$total = 0;

		if ( ! is_array( $log ) ) {
			return 0;
		}

		foreach ( $log as $entry ) {
			if ( ! is_array( $entry ) || 'points' !== ( $entry['type'] ?? '' ) ) {
				continue;
			}

			$reason = sanitize_key( $entry['reason'] ?? '' );
			if ( 0 === strpos( $reason, 'referral_' ) ) {
				$total += max( 0, intval( $entry['amount'] ?? 0 ) );
			}
		}

		return $total;
	}

	private static function get_invite_email_hash( string $email ): string {
		$email = strtolower( sanitize_email( $email ) );

		return function_exists( 'wp_hash' ) ? wp_hash( $email ) : hash_hmac( 'sha256', $email, wp_salt( 'auth' ) );
	}

	private static function has_recent_platform_invite( int $user_id, string $email_hash ): bool {
		foreach ( self::get_platform_invites_sent( $user_id ) as $invite ) {
			if ( ( $invite['email_hash'] ?? '' ) !== $email_hash ) {
				continue;
			}

			$sent_at = isset( $invite['sent_at'] ) ? strtotime( $invite['sent_at'] ) : 0;
			if ( $sent_at && $sent_at > ( time() - DAY_IN_SECONDS ) ) {
				return true;
			}
		}

		return false;
	}

	public static function handle_platform_invite_form(): void {
		$action = isset( $_POST['na_platform_invite_action'] ) ? sanitize_key( wp_unslash( $_POST['na_platform_invite_action'] ) ) : '';
		if ( 'na_send_platform_invite' !== $action ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			return;
		}

		if (
			! isset( $_POST['na_platform_invite_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['na_platform_invite_nonce'] ) ), 'na_platform_invite' )
		) {
			return;
		}

		$user_id = get_current_user_id();
		$user    = wp_get_current_user();
		$email   = isset( $_POST['invitee_email'] ) ? sanitize_email( wp_unslash( $_POST['invitee_email'] ) ) : '';
		$message = isset( $_POST['invite_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['invite_message'] ) ) : '';
		$status  = 'sent';

		if ( ! is_email( $email ) || strtolower( $email ) === strtolower( $user->user_email ) ) {
			$status = 'invalid';
		} else {
			$email_hash = self::get_invite_email_hash( $email );
			if ( self::has_recent_platform_invite( $user_id, $email_hash ) ) {
				$status = 'duplicate';
			} else {
				$referral_code = self::get_user_referral_code( $user_id );
				$signup_url    = self::get_user_referral_signup_url( $user_id );
				$display_name  = $user->display_name ?: $user->user_login;
				$body          = sprintf(
					"%s\n\n%s\n\n%s\n%s",
					sprintf( __( '%s invited you to join Never Alone - a futuristic multiplayer lobby and squad-finder platform for VR and cross-platform games.', 'never-alone-core' ), $display_name ),
					__( 'Create your player profile, find squads, join lobbies, and stop gaming solo.', 'never-alone-core' ),
					__( 'Join here:', 'never-alone-core' ),
					$signup_url
				);

				if ( $message ) {
					$body .= "\n\n" . __( 'Personal message:', 'never-alone-core' ) . "\n" . $message;
				}

				$mail_sent = wp_mail( $email, __( 'You\'re invited to join Never Alone', 'never-alone-core' ), $body );

				if ( $mail_sent ) {
					$invites   = self::get_platform_invites_sent( $user_id );
					$invites[] = array(
						'email_hash'     => $email_hash,
						'sent_at'        => current_time( 'mysql' ),
						'referral_code'  => $referral_code,
						'status'         => 'sent',
						'invite_token'   => wp_generate_password( 20, false, false ),
						'signup_user_id' => 0,
						'rewarded'       => false,
					);
					update_user_meta( $user_id, 'na_platform_invites_sent', array_slice( $invites, -100 ) );
					self::award_user_xp(
						$user_id,
						10,
						'platform_invite_sent',
						array(
							'invited_email_hash' => $email_hash,
							'referral_code'      => $referral_code,
						)
					);
				} else {
					$status = 'failed';
				}
			}
		}

		$redirect_url = wp_get_referer() ?: self::get_current_page_url();
		$redirect_url = remove_query_arg( 'platform_invite', $redirect_url );
		$redirect_url = add_query_arg( 'platform_invite', $status, $redirect_url );

		wp_safe_redirect( esc_url_raw( $redirect_url ) );
		exit;
	}

	public static function handle_referral_user_register( int $user_id ): void {
		$code = '';
		if ( isset( $_GET['na_ref'] ) ) {
			$code = sanitize_key( wp_unslash( $_GET['na_ref'] ) );
		} elseif ( isset( $_COOKIE['na_referral_code'] ) ) {
			$code = sanitize_key( wp_unslash( $_COOKIE['na_referral_code'] ) );
		}

		$referrer_id = self::get_user_by_referral_code( $code );
		if ( ! $referrer_id || $referrer_id === absint( $user_id ) || get_user_meta( $user_id, 'na_referral_signup_rewarded', true ) ) {
			return;
		}

		update_user_meta( $user_id, 'na_referred_by_user_id', $referrer_id );
		update_user_meta( $user_id, 'na_referral_signup_rewarded', '1' );
		update_user_meta( $referrer_id, 'na_referral_signup_count', absint( get_user_meta( $referrer_id, 'na_referral_signup_count', true ) ) + 1 );

		self::award_user_xp( $referrer_id, 500, 'referral_signup', array( 'new_user_id' => $user_id, 'referrer_id' => $referrer_id, 'referral_code' => $code ) );
		self::award_user_points( $referrer_id, 100, 'referral_signup', array( 'new_user_id' => $user_id, 'referrer_id' => $referrer_id, 'referral_code' => $code ) );
		self::award_user_xp( $user_id, 100, 'referral_signup', array( 'new_user_id' => $user_id, 'referrer_id' => $referrer_id, 'referral_code' => $code ) );
		self::add_friend_notification( $referrer_id, 'referral_signup', $user_id, __( 'Your invite joined Never Alone. You earned 500 XP and 100 Squad Points.', 'never-alone-core' ) );
		self::mark_referral_invite_signup( $referrer_id, $code, $user_id );
	}

	private static function mark_referral_invite_signup( int $referrer_id, string $code, int $signup_user_id ): void {
		$invites = self::get_platform_invites_sent( $referrer_id );
		foreach ( $invites as &$invite ) {
			if ( ( $invite['referral_code'] ?? '' ) === $code && empty( $invite['signup_user_id'] ) ) {
				$invite['signup_user_id'] = $signup_user_id;
				$invite['status']         = 'signed_up';
				$invite['rewarded']       = true;
				break;
			}
		}
		unset( $invite );
		update_user_meta( $referrer_id, 'na_platform_invites_sent', $invites );
	}

	private static function user_has_completed_match_profile( $user_id ): bool {
		$user_id = absint( $user_id );

		return ! empty( self::sanitize_match_array_field( get_user_meta( $user_id, 'na_game_collection', true ), self::get_match_game_options() ) )
			&& ! empty( self::sanitize_match_array_field( get_user_meta( $user_id, 'na_platforms', true ), self::get_match_platform_options() ) )
			&& ! empty( self::sanitize_match_array_field( get_user_meta( $user_id, 'na_play_styles', true ), self::get_match_play_style_options() ) )
			&& '' !== self::get_saved_match_select_value( $user_id, 'na_skill_level', self::get_match_skill_options() )
			&& '' !== self::get_saved_match_select_value( $user_id, 'na_region', self::get_match_region_options() )
			&& '' !== self::get_saved_match_select_value( $user_id, 'na_voice_preference', self::get_match_voice_options() );
	}

	private static function maybe_award_referral_profile_completed( int $user_id ): void {
		$referrer_id = absint( get_user_meta( $user_id, 'na_referred_by_user_id', true ) );
		if ( ! $referrer_id || get_user_meta( $user_id, 'na_referral_profile_rewarded', true ) || ! self::user_has_completed_match_profile( $user_id ) ) {
			return;
		}

		update_user_meta( $user_id, 'na_referral_profile_rewarded', '1' );
		self::award_user_xp( $referrer_id, 250, 'referral_profile_completed', array( 'referred_user_id' => $user_id ) );
		self::award_user_points( $referrer_id, 25, 'referral_profile_completed', array( 'referred_user_id' => $user_id ) );
		self::award_user_xp( $user_id, 150, 'referral_profile_completed', array( 'referrer_id' => $referrer_id ) );
		self::add_friend_notification( $referrer_id, 'referral_profile_completed', $user_id, __( 'Your referral completed their profile. You earned 250 XP and 25 Squad Points.', 'never-alone-core' ) );
	}

	private static function maybe_award_referral_first_lobby_joined( int $user_id ): void {
		$referrer_id = absint( get_user_meta( $user_id, 'na_referred_by_user_id', true ) );
		if ( ! $referrer_id || get_user_meta( $user_id, 'na_referral_first_lobby_rewarded', true ) ) {
			return;
		}

		update_user_meta( $user_id, 'na_referral_first_lobby_rewarded', '1' );
		self::award_user_xp( $referrer_id, 500, 'referral_first_lobby_joined', array( 'referred_user_id' => $user_id ) );
		self::award_user_points( $referrer_id, 100, 'referral_first_lobby_joined', array( 'referred_user_id' => $user_id ) );
		self::award_user_xp( $user_id, 200, 'referral_first_lobby_joined', array( 'referrer_id' => $referrer_id ) );
		self::add_friend_notification( $referrer_id, 'referral_first_lobby_joined', $user_id, __( 'Your referral joined their first lobby. You earned 500 XP and 100 Squad Points.', 'never-alone-core' ) );
	}

	public static function register_rest_routes(): void {
		register_rest_route(
			'never-alone/v1',
			'/lobbies',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'rest_get_lobbies' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'status'      => array(
						'sanitize_callback' => 'sanitize_text_field',
						'default'           => 'Open',
					),
					'hub_type'    => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'game_name'   => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'platform'    => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'skill_level' => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
					'limit'       => array(
						'sanitize_callback' => 'absint',
						'default'           => 20,
					),
				),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/lobbies',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'rest_create_lobby' ),
				'permission_callback' => static function (): bool {
					return is_user_logged_in();
				},
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/lobbies/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'rest_get_lobby' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id' => array(
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/lobbies/(?P<id>\d+)/join',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'rest_join_lobby' ),
				'permission_callback' => static function (): bool {
					return is_user_logged_in();
				},
				'args'                => array(
					'id' => array(
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/lobbies/(?P<id>\d+)/edit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'rest_edit_lobby' ),
				'permission_callback' => array( __CLASS__, 'rest_can_manage_lobby' ),
				'args'                => array(
					'id' => array(
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/lobbies/(?P<id>\d+)/cancel',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'rest_cancel_lobby' ),
				'permission_callback' => array( __CLASS__, 'rest_can_manage_lobby' ),
				'args'                => array(
					'id' => array(
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/lobbies/(?P<id>\d+)/reopen',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'rest_reopen_lobby' ),
				'permission_callback' => array( __CLASS__, 'rest_can_manage_lobby' ),
				'args'                => array(
					'id' => array(
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/lobbies/(?P<id>\d+)/chat',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'rest_get_lobby_chat_messages' ),
					'permission_callback' => array( __CLASS__, 'rest_lobby_chat_permission' ),
					'args'                => array(
						'id'       => array(
							'sanitize_callback' => 'absint',
						),
						'after_id' => array(
							'sanitize_callback' => 'absint',
						),
						'limit'    => array(
							'sanitize_callback' => 'absint',
							'default'           => 30,
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'rest_send_lobby_chat_message' ),
					'permission_callback' => array( __CLASS__, 'rest_lobby_chat_permission' ),
					'args'                => array(
						'id' => array(
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/chat/(?P<message_id>\d+)/delete',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'rest_delete_lobby_chat_message' ),
				'permission_callback' => array( __CLASS__, 'rest_logged_in_permission' ),
				'args'                => array(
					'message_id' => array(
						'sanitize_callback' => 'absint',
					),
				),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/auth-check',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'rest_auth_check' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/me/dashboard',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'rest_get_my_dashboard' ),
				'permission_callback' => array( __CLASS__, 'rest_logged_in_permission' ),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/me/match-profile',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'rest_get_my_match_profile' ),
					'permission_callback' => array( __CLASS__, 'rest_logged_in_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'rest_update_my_match_profile' ),
					'permission_callback' => array( __CLASS__, 'rest_logged_in_permission' ),
				),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/me/player-matches',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'rest_get_my_player_matches' ),
				'permission_callback' => array( __CLASS__, 'rest_logged_in_permission' ),
			)
		);

		register_rest_route(
			'never-alone/v1',
			'/me/recommended-lobbies',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'rest_get_my_recommended_lobbies' ),
				'permission_callback' => array( __CLASS__, 'rest_logged_in_permission' ),
			)
		);
	}

	public static function rest_logged_in_permission( WP_REST_Request $request ) {
		unset( $request );

		if ( is_user_logged_in() && get_current_user_id() > 0 ) {
			return true;
		}

		return new WP_Error(
			'rest_forbidden',
			__( 'You must be logged in to access this endpoint.', 'never-alone-core' ),
			array( 'status' => 401 )
		);
	}

	public static function rest_auth_check( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );

		$user_id = get_current_user_id();
		$user    = $user_id ? get_user_by( 'id', $user_id ) : false;

		return new WP_REST_Response(
			array(
				'is_user_logged_in' => is_user_logged_in(),
				'current_user_id'   => $user_id,
				'display_name'      => $user ? sanitize_text_field( $user->display_name ?: $user->user_login ) : '',
				'rest_nonce'        => $user ? wp_create_nonce( 'wp_rest' ) : '',
			),
			200
		);
	}

	public static function rest_get_lobbies( WP_REST_Request $request ) {
		$status      = self::normalize_lobby_status( $request->get_param( 'status' ) ?: 'Open' );
		$hub_type    = self::normalize_hub_type( $request->get_param( 'hub_type' ) );
		$game_name   = sanitize_text_field( (string) $request->get_param( 'game_name' ) );
		$platform    = sanitize_text_field( (string) $request->get_param( 'platform' ) );
		$skill_level = sanitize_text_field( (string) $request->get_param( 'skill_level' ) );
		$limit       = max( 1, min( 100, absint( $request->get_param( 'limit' ) ?: 20 ) ) );
		$query       = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => max( $limit * 5, 100 ),
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$lobbies     = array();

		foreach ( $query->posts as $post_id ) {
			$post_id = absint( $post_id );

			if ( $status && self::get_lobby_status( $post_id ) !== $status ) {
				continue;
			}

			if ( $hub_type && self::get_lobby_hub_type( $post_id ) !== $hub_type ) {
				continue;
			}

			if ( $game_name && self::get_lobby_meta_value( $post_id, '_game_name', 'game_name' ) !== $game_name ) {
				continue;
			}

			if ( $platform && self::get_lobby_meta_value( $post_id, '_platform', 'platform' ) !== $platform ) {
				continue;
			}

			if ( $skill_level && self::get_lobby_meta_value( $post_id, '_skill_level', 'skill_level' ) !== $skill_level ) {
				continue;
			}

			$lobbies[] = self::rest_prepare_lobby_response( $post_id );

			if ( count( $lobbies ) >= $limit ) {
				break;
			}
		}

		return rest_ensure_response( $lobbies );
	}

	public static function rest_get_lobby( WP_REST_Request $request ) {
		$post_id = absint( $request->get_param( 'id' ) );

		if ( ! $post_id || self::POST_TYPE !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
			return new WP_Error( 'na_lobby_not_found', __( 'Lobby not found.', 'never-alone-core' ), array( 'status' => 404 ) );
		}

		$include_private            = self::rest_current_user_can_view_invite_link( $post_id );
		$response                   = self::rest_prepare_lobby_response( $post_id, $include_private );
		$response['description']    = wp_strip_all_tags( get_post_field( 'post_content', $post_id ) );
		$response['joined_players'] = self::rest_get_joined_player_names( $post_id );
		$response['can_join']       = self::rest_current_user_can_join_lobby( $post_id );
		$response['can_manage']     = is_user_logged_in() ? self::current_user_can_manage_lobby( $post_id ) : false;

		return rest_ensure_response( $response );
	}

	public static function rest_create_lobby( WP_REST_Request $request ) {
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'na_rest_forbidden', __( 'You must be logged in to create a lobby.', 'never-alone-core' ), array( 'status' => 401 ) );
		}

		$values = self::rest_get_lobby_request_values( $request );

		if ( '' === $values['lobby_status'] ) {
			$values['lobby_status'] = 'Open';
		}

		$errors = self::validate_lobby_form_values( $values );

		if ( $errors ) {
			return new WP_Error( 'na_lobby_validation_failed', __( 'Please fix the lobby details.', 'never-alone-core' ), array( 'status' => 400, 'errors' => $errors ) );
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => self::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => $values['lobby_title'],
				'post_content' => $values['description'],
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			return new WP_Error( 'na_lobby_create_failed', $post_id->get_error_message(), array( 'status' => 500 ) );
		}

		self::save_lobby_values( absint( $post_id ), $values );
		self::maybe_send_new_lobby_discord_alert( absint( $post_id ) );

		return new WP_REST_Response( self::rest_prepare_lobby_response( absint( $post_id ), true ), 201 );
	}

	public static function rest_join_lobby( WP_REST_Request $request ) {
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'na_rest_forbidden', __( 'You must be logged in to join this lobby.', 'never-alone-core' ), array( 'status' => 401 ) );
		}

		$post_id = absint( $request->get_param( 'id' ) );

		if ( ! self::rest_is_valid_lobby( $post_id ) ) {
			return new WP_Error( 'na_lobby_not_found', __( 'Lobby not found.', 'never-alone-core' ), array( 'status' => 404 ) );
		}

		$result = self::join_lobby_user( $post_id, get_current_user_id() );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( self::rest_prepare_lobby_response( $post_id, true ), 200 );
	}

	public static function rest_edit_lobby( WP_REST_Request $request ) {
		$post_id = absint( $request->get_param( 'id' ) );

		if ( ! self::rest_is_valid_lobby( $post_id ) ) {
			return new WP_Error( 'na_lobby_not_found', __( 'Lobby not found.', 'never-alone-core' ), array( 'status' => 404 ) );
		}

		if ( ! self::current_user_can_manage_lobby( $post_id ) ) {
			return new WP_Error( 'na_rest_forbidden', __( 'You do not have permission to manage this lobby.', 'never-alone-core' ), array( 'status' => 403 ) );
		}

		$values = self::rest_get_lobby_request_values( $request );
		$errors = self::validate_lobby_form_values( $values );

		if ( $errors ) {
			return new WP_Error( 'na_lobby_validation_failed', __( 'Please fix the lobby details.', 'never-alone-core' ), array( 'status' => 400, 'errors' => $errors ) );
		}

		$result = wp_update_post(
			array(
				'ID'           => $post_id,
				'post_title'   => $values['lobby_title'],
				'post_content' => $values['description'],
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'na_lobby_update_failed', $result->get_error_message(), array( 'status' => 500 ) );
		}

		self::save_lobby_values( $post_id, $values );

		return new WP_REST_Response( self::rest_prepare_lobby_response( $post_id, true ), 200 );
	}

	public static function rest_cancel_lobby( WP_REST_Request $request ) {
		$post_id = absint( $request->get_param( 'id' ) );

		if ( ! self::rest_is_valid_lobby( $post_id ) ) {
			return new WP_Error( 'na_lobby_not_found', __( 'Lobby not found.', 'never-alone-core' ), array( 'status' => 404 ) );
		}

		if ( ! self::current_user_can_manage_lobby( $post_id ) ) {
			return new WP_Error( 'na_rest_forbidden', __( 'You do not have permission to manage this lobby.', 'never-alone-core' ), array( 'status' => 403 ) );
		}

		self::set_lobby_status( $post_id, 'Cancelled' );

		return new WP_REST_Response( self::rest_prepare_lobby_response( $post_id, true ), 200 );
	}

	public static function rest_reopen_lobby( WP_REST_Request $request ) {
		$post_id = absint( $request->get_param( 'id' ) );

		if ( ! self::rest_is_valid_lobby( $post_id ) ) {
			return new WP_Error( 'na_lobby_not_found', __( 'Lobby not found.', 'never-alone-core' ), array( 'status' => 404 ) );
		}

		if ( ! self::current_user_can_manage_lobby( $post_id ) ) {
			return new WP_Error( 'na_rest_forbidden', __( 'You do not have permission to manage this lobby.', 'never-alone-core' ), array( 'status' => 403 ) );
		}

		$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );
		$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );

		if ( $max_players > 0 && $current_players >= $max_players ) {
			return new WP_Error( 'na_lobby_full', __( 'This lobby cannot be reopened because it is already full.', 'never-alone-core' ), array( 'status' => 409 ) );
		}

		self::set_lobby_status( $post_id, 'Open' );

		return new WP_REST_Response( self::rest_prepare_lobby_response( $post_id, true ), 200 );
	}

	public static function rest_can_manage_lobby( WP_REST_Request $request ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$post_id = absint( $request->get_param( 'id' ) );

		if ( ! self::rest_is_valid_lobby( $post_id ) ) {
			return true;
		}

		return self::current_user_can_manage_lobby( $post_id );
	}

	public static function rest_lobby_chat_permission( WP_REST_Request $request ) {
		$lobby_id = absint( $request->get_param( 'id' ) );

		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'na_chat_login_required', __( 'You must be logged in to use lobby chat.', 'never-alone-core' ), array( 'status' => 401 ) );
		}

		if ( ! $lobby_id || self::POST_TYPE !== get_post_type( $lobby_id ) ) {
			return new WP_Error( 'na_chat_lobby_not_found', __( 'Lobby not found.', 'never-alone-core' ), array( 'status' => 404 ) );
		}

		if ( ! self::current_user_can_use_lobby_chat( $lobby_id ) ) {
			return new WP_Error( 'na_chat_forbidden', __( 'Join this lobby to access squad chat.', 'never-alone-core' ), array( 'status' => 403 ) );
		}

		return true;
	}

	public static function rest_get_lobby_chat_messages( WP_REST_Request $request ) {
		$lobby_id  = absint( $request->get_param( 'id' ) );
		$after_id  = absint( $request->get_param( 'after_id' ) );
		$limit     = min( 50, max( 1, absint( $request->get_param( 'limit' ) ?: 30 ) ) );
		$query_max = $after_id ? 100 : $limit;
		$messages  = get_posts(
			array(
				'post_type'      => self::CHAT_POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => $query_max,
				'fields'         => 'ids',
				'orderby'        => 'meta_value_num',
				'meta_key'       => '_na_chat_created_at',
				'order'          => $after_id ? 'ASC' : 'DESC',
				'no_found_rows'  => true,
				'meta_query'     => array(
					'relation' => 'AND',
					array(
						'key'     => '_na_chat_context_type',
						'value'   => 'lobby',
						'compare' => '=',
					),
					array(
						'key'     => '_na_chat_context_id',
						'value'   => $lobby_id,
						'compare' => '=',
						'type'    => 'NUMERIC',
					),
					array(
						'relation' => 'OR',
						array(
							'key'     => '_na_chat_deleted',
							'value'   => '1',
							'compare' => '!=',
						),
						array(
							'key'     => '_na_chat_deleted',
							'compare' => 'NOT EXISTS',
						),
					),
				),
			)
		);

		if ( ! $after_id ) {
			$messages = array_reverse( $messages );
		}

		$response = array();

		foreach ( $messages as $message_id ) {
			$message_id = absint( $message_id );

			if ( $after_id && $message_id <= $after_id ) {
				continue;
			}

			$response[] = self::rest_prepare_chat_message_response( $message_id );

			if ( count( $response ) >= $limit ) {
				break;
			}
		}

		$rest_response = new WP_REST_Response( $response, 200 );
		$rest_response->header( 'Cache-Control', 'no-cache, no-store, must-revalidate' );

		return $rest_response;
	}

	public static function rest_send_lobby_chat_message( WP_REST_Request $request ) {
		$lobby_id = absint( $request->get_param( 'id' ) );
		$user_id  = get_current_user_id();
		$message  = self::sanitize_chat_message_text( (string) $request->get_param( 'message' ) );

		if ( '' === $message ) {
			return new WP_Error( 'na_chat_empty_message', __( 'Please enter a message.', 'never-alone-core' ), array( 'status' => 400 ) );
		}

		$rate_key = 'na_chat_rate_' . absint( $user_id ) . '_' . absint( $lobby_id );

		if ( get_transient( $rate_key ) ) {
			return new WP_Error( 'na_chat_rate_limited', __( 'Slow down for a moment before sending another message.', 'never-alone-core' ), array( 'status' => 429 ) );
		}

		$created_at = time();
		$message_id = wp_insert_post(
			array(
				'post_type'    => self::CHAT_POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => sprintf(
					/* translators: %d: lobby ID. */
					__( 'Lobby chat message #%d', 'never-alone-core' ),
					$lobby_id
				),
				'post_content' => $message,
				'post_author'  => $user_id,
			),
			true
		);

		if ( is_wp_error( $message_id ) ) {
			return new WP_Error( 'na_chat_send_failed', $message_id->get_error_message(), array( 'status' => 500 ) );
		}

		$message_id = absint( $message_id );
		update_post_meta( $message_id, '_na_chat_context_type', 'lobby' );
		update_post_meta( $message_id, '_na_chat_context_id', $lobby_id );
		update_post_meta( $message_id, '_na_chat_sender_id', $user_id );
		update_post_meta( $message_id, '_na_chat_message', $message );
		update_post_meta( $message_id, '_na_chat_created_at', $created_at );
		update_post_meta( $message_id, '_na_chat_deleted', '0' );
		update_post_meta( $message_id, '_na_chat_parent_id', '0' );
		update_post_meta( $message_id, '_na_chat_reaction_count', '0' );
		set_transient( $rate_key, 1, 3 );

		$rest_response = new WP_REST_Response( self::rest_prepare_chat_message_response( $message_id ), 201 );
		$rest_response->header( 'Cache-Control', 'no-cache, no-store, must-revalidate' );

		return $rest_response;
	}

	public static function rest_delete_lobby_chat_message( WP_REST_Request $request ) {
		$message_id = absint( $request->get_param( 'message_id' ) );

		if ( ! $message_id || self::CHAT_POST_TYPE !== get_post_type( $message_id ) ) {
			return new WP_Error( 'na_chat_message_not_found', __( 'Message not found.', 'never-alone-core' ), array( 'status' => 404 ) );
		}

		if ( ! self::current_user_can_delete_chat_message( $message_id ) ) {
			return new WP_Error( 'na_chat_delete_forbidden', __( 'You cannot delete this message.', 'never-alone-core' ), array( 'status' => 403 ) );
		}

		update_post_meta( $message_id, '_na_chat_deleted', '1' );

		$rest_response = new WP_REST_Response(
			array(
				'success'    => true,
				'message_id' => $message_id,
			),
			200
		);
		$rest_response->header( 'Cache-Control', 'no-cache, no-store, must-revalidate' );

		return $rest_response;
	}

	private static function rest_prepare_chat_message_response( $message_id ): array {
		$message_id = absint( $message_id );
		$lobby_id   = absint( get_post_meta( $message_id, '_na_chat_context_id', true ) );
		$sender_id  = absint( get_post_meta( $message_id, '_na_chat_sender_id', true ) );
		$user       = $sender_id ? get_user_by( 'id', $sender_id ) : false;
		$message    = self::sanitize_chat_message_text( (string) get_post_meta( $message_id, '_na_chat_message', true ) );
		$created_at = absint( get_post_meta( $message_id, '_na_chat_created_at', true ) );

		if ( ! $message ) {
			$message = self::sanitize_chat_message_text( (string) get_post_field( 'post_content', $message_id ) );
		}

		if ( ! $created_at ) {
			$created_at = absint( get_post_time( 'U', true, $message_id ) );
		}

		$avatar_html = '';

		if ( $sender_id ) {
			ob_start();
			self::render_user_avatar_preview( $sender_id, 'leaderboard' );
			$avatar_html = ob_get_clean();
		}

		return array(
			'id'                 => $message_id,
			'lobby_id'           => $lobby_id,
			'sender_id'          => $sender_id,
			'sender_name'        => $user ? sanitize_text_field( $user->display_name ?: $user->user_login ) : __( 'Unknown player', 'never-alone-core' ),
			'sender_avatar_html' => $avatar_html,
			'message'            => $message,
			'created_at'         => $created_at,
			'created_at_display' => $created_at ? date_i18n( get_option( 'time_format' ), $created_at ) : '',
			'can_delete'         => self::current_user_can_delete_chat_message( $message_id ),
		);
	}

	private static function sanitize_chat_message_text( string $message ): string {
		$message = trim( wp_strip_all_tags( sanitize_textarea_field( $message ) ) );

		if ( function_exists( 'mb_strlen' ) && function_exists( 'mb_substr' ) ) {
			if ( mb_strlen( $message ) > 500 ) {
				$message = mb_substr( $message, 0, 500 );
			}
		} elseif ( strlen( $message ) > 500 ) {
			$message = substr( $message, 0, 500 );
		}

		return trim( $message );
	}

	private static function current_user_can_delete_chat_message( int $message_id ): bool {
		if ( ! is_user_logged_in() || self::CHAT_POST_TYPE !== get_post_type( $message_id ) ) {
			return false;
		}

		if ( current_user_can( 'manage_options' ) ) {
			return true;
		}

		$current_user_id = get_current_user_id();
		$sender_id       = absint( get_post_meta( $message_id, '_na_chat_sender_id', true ) );
		$lobby_id        = absint( get_post_meta( $message_id, '_na_chat_context_id', true ) );

		if ( $sender_id && $current_user_id === $sender_id ) {
			return true;
		}

		return $lobby_id && self::current_user_can_manage_lobby( $lobby_id );
	}

	public static function rest_get_my_dashboard( WP_REST_Request $request ) {
		unset( $request );

		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'na_rest_forbidden', __( 'You must be logged in to view this dashboard.', 'never-alone-core' ), array( 'status' => 401 ) );
		}

		$user_id       = get_current_user_id();
		$user          = wp_get_current_user();
		$created_query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'author'         => $user_id,
				'posts_per_page' => 20,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$joined_query  = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 20,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => self::get_joined_lobbies_meta_query( $user_id ),
			)
		);

		$created_lobbies = array();
		$joined_lobbies  = array();

		foreach ( $created_query->posts as $post_id ) {
			$created_lobbies[] = self::rest_prepare_lobby_response( absint( $post_id ) );
		}

		foreach ( $joined_query->posts as $post_id ) {
			$joined_lobbies[] = self::rest_prepare_lobby_response( absint( $post_id ) );
		}

		return rest_ensure_response(
			array(
				'display_name'    => $user->display_name ?: $user->user_login,
				'player_xp'       => absint( get_user_meta( $user_id, 'player_xp', true ) ),
				'created_lobbies' => $created_lobbies,
				'joined_lobbies'  => $joined_lobbies,
			)
		);
	}

	public static function rest_get_my_match_profile( WP_REST_Request $request ) {
		unset( $request );

		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'na_rest_forbidden', __( 'You must be logged in to view your match profile.', 'never-alone-core' ), array( 'status' => 401 ) );
		}

		return rest_ensure_response( self::rest_prepare_match_profile_response( get_current_user_id() ) );
	}

	public static function rest_update_my_match_profile( WP_REST_Request $request ) {
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'na_rest_forbidden', __( 'You must be logged in to update your match profile.', 'never-alone-core' ), array( 'status' => 401 ) );
		}

		$user_id = get_current_user_id();
		$params  = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_body_params();
		}

		if ( ! is_array( $params ) ) {
			$params = array();
		}

		$array_fields = array(
			'game_collection' => array(
				'meta_key' => 'na_game_collection',
				'options'  => self::get_match_game_options(),
			),
			'platforms'       => array(
				'meta_key' => 'na_platforms',
				'options'  => self::get_match_platform_options(),
			),
			'play_styles'     => array(
				'meta_key' => 'na_play_styles',
				'options'  => self::get_match_play_style_options(),
			),
			'availability'    => array(
				'meta_key' => 'na_availability',
				'options'  => self::get_match_availability_options(),
			),
		);

		foreach ( $array_fields as $request_key => $field ) {
			if ( array_key_exists( $request_key, $params ) ) {
				update_user_meta(
					$user_id,
					$field['meta_key'],
					self::sanitize_match_array_field( $params[ $request_key ], $field['options'] )
				);
			}
		}

		$select_fields = array(
			'skill_level'               => array(
				'meta_key' => 'na_skill_level',
				'options'  => self::get_match_skill_options(),
			),
			'region'                    => array(
				'meta_key' => 'na_region',
				'options'  => self::get_match_region_options(),
			),
			'voice_preference'          => array(
				'meta_key' => 'na_voice_preference',
				'options'  => self::get_match_voice_options(),
			),
			'age_group'                 => array(
				'meta_key' => 'na_match_age_group',
				'options'  => self::get_match_age_group_options(),
			),
			'language_preference'       => array(
				'meta_key' => 'na_match_language_preference',
				'options'  => self::get_match_language_preference_options(),
			),
			'preferred_mode'            => array(
				'meta_key' => 'na_match_preferred_mode',
				'options'  => self::get_match_preferred_mode_options(),
			),
			'lobby_vibe'                => array(
				'meta_key' => 'na_match_lobby_vibe',
				'options'  => self::get_match_lobby_vibe_options(),
			),
			'friend_request_preference' => array(
				'meta_key' => 'na_friend_request_preference',
				'options'  => self::get_friend_request_preference_options(),
			),
			'contact_visibility'        => array(
				'meta_key' => 'na_contact_visibility',
				'options'  => self::get_contact_visibility_options(),
			),
		);

		$submitted_age_group = array_key_exists( 'age_group', $params )
			? self::sanitize_match_select_field( $params['age_group'], self::get_match_age_group_options() )
			: self::get_saved_match_age_group( $user_id );

		foreach ( $select_fields as $request_key => $field ) {
			if ( array_key_exists( $request_key, $params ) ) {
				$value = self::sanitize_match_select_field( $params[ $request_key ], $field['options'] );

				if ( 'age_group' === $request_key ) {
					$value               = $value ?: 'prefer_not_to_say';
					$submitted_age_group = $value;
				}

				if ( 'language_preference' === $request_key ) {
					$value = self::normalize_match_language_preference_for_age( $value ?: 'casual', $submitted_age_group );
				}

				update_user_meta(
					$user_id,
					$field['meta_key'],
					$value
				);
			}
		}

		if ( 'under_18' === $submitted_age_group ) {
			update_user_meta(
				$user_id,
				'na_match_language_preference',
				self::normalize_match_language_preference_for_age( self::get_saved_match_language_preference( $user_id ), $submitted_age_group )
			);
		}

		foreach ( self::get_gamertag_field_labels() as $field_key => $field_label ) {
			unset( $field_label );

			if ( array_key_exists( $field_key, $params ) ) {
				update_user_meta( $user_id, $field_key, sanitize_text_field( (string) $params[ $field_key ] ) );
			}
		}

		$response = self::rest_prepare_match_profile_response( $user_id );

		return rest_ensure_response(
			array(
				'success' => true,
				'profile' => $response['profile'],
			)
		);
	}

	public static function rest_get_my_player_matches( WP_REST_Request $request ) {
		unset( $request );

		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'na_rest_forbidden', __( 'You must be logged in to view player matches.', 'never-alone-core' ), array( 'status' => 401 ) );
		}

		$current_user_id = get_current_user_id();
		$users           = get_users(
			array(
				'exclude' => array( $current_user_id ),
				'number'  => 50,
				'fields'  => array( 'ID', 'display_name', 'user_login' ),
			)
		);
		$matches         = array();

		foreach ( $users as $user ) {
			$matched_user_id = absint( $user->ID );
			$match           = self::calculate_player_match_score( $current_user_id, $matched_user_id );

			if ( absint( $match['score'] ) < 25 ) {
				continue;
			}

			$matches[] = array(
				'user'  => $user,
				'match' => $match,
			);
		}

		usort(
			$matches,
			static function ( array $a, array $b ): int {
				return absint( $b['match']['score'] ) <=> absint( $a['match']['score'] );
			}
		);

		$matches  = array_slice( $matches, 0, 12 );
		$response = array();

		foreach ( $matches as $match_result ) {
			$response[] = self::rest_prepare_player_match_response( $current_user_id, absint( $match_result['user']->ID ), $match_result['match'] );
		}

		return new WP_REST_Response( $response, 200 );
	}

	public static function rest_get_my_recommended_lobbies( WP_REST_Request $request ) {
		unset( $request );

		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'na_rest_forbidden', __( 'You must be logged in to view recommended lobbies.', 'never-alone-core' ), array( 'status' => 401 ) );
		}

		$user_id  = get_current_user_id();
		$matches  = self::get_recommended_lobbies_for_user( $user_id, 12 );
		$response = array();

		foreach ( $matches as $match_result ) {
			$response[] = self::rest_prepare_recommended_lobby_response( $user_id, absint( $match_result['lobby_id'] ), $match_result['match'] );
		}

		return new WP_REST_Response( $response, 200 );
	}

	private static function rest_prepare_lobby_response( int $post_id, bool $include_private = false ): array {
		$hub_type        = self::get_lobby_hub_type( $post_id );
		$game_name       = sanitize_text_field( (string) self::get_lobby_meta_value( $post_id, '_game_name', 'game_name' ) );
		$platform        = sanitize_text_field( (string) self::get_lobby_meta_value( $post_id, '_platform', 'platform' ) );
		$skill_level     = sanitize_text_field( (string) self::get_lobby_meta_value( $post_id, '_skill_level', 'skill_level' ) );
		$lobby_status    = self::get_lobby_status( $post_id );
		$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );
		$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );
		$start_time      = sanitize_text_field( (string) self::get_lobby_meta_value( $post_id, '_start_time', 'start_time' ) );
		$host_id         = absint( get_post_field( 'post_author', $post_id ) );
		$host            = $host_id ? get_user_by( 'id', $host_id ) : false;

		$response = array(
			'id'                 => $post_id,
			'title'              => get_the_title( $post_id ),
			'permalink'          => get_permalink( $post_id ),
			'hub_type'           => $hub_type,
			'hub_label'          => self::get_option_label( $hub_type, self::get_hub_type_options() ),
			'game_name'          => $game_name,
			'game_label'         => self::get_option_label( $game_name, self::get_game_options() ),
			'platform'           => $platform,
			'platform_label'     => self::get_option_label( $platform, self::get_platform_options() ),
			'skill_level'        => $skill_level,
			'skill_label'        => self::get_option_label( $skill_level, self::get_skill_level_options() ),
			'lobby_status'       => $lobby_status,
			'current_players'    => $current_players,
			'max_players'        => $max_players,
			'start_time'         => $start_time,
			'start_time_display' => self::format_lobby_start_time( $start_time ),
			'host_id'            => $host_id,
			'host_name'          => $host ? ( $host->display_name ?: $host->user_login ) : '',
		);

		if ( $include_private ) {
			$response['invite_link'] = sanitize_text_field( (string) self::get_lobby_meta_value( $post_id, '_invite_link', 'invite_link' ) );
		}

		return $response;
	}

	private static function rest_get_joined_player_names( int $post_id ): array {
		$names = array();

		foreach ( self::get_joined_users( $post_id ) as $user_id ) {
			$user = get_user_by( 'id', absint( $user_id ) );

			if ( $user ) {
				$names[] = sanitize_text_field( $user->display_name ?: $user->user_login );
			}
		}

		return array_values( array_unique( $names ) );
	}

	private static function rest_current_user_can_join_lobby( int $post_id ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user_id      = get_current_user_id();
		$host_id      = absint( get_post_field( 'post_author', $post_id ) );
		$joined_users = self::get_joined_users( $post_id );

		if ( $user_id === $host_id || in_array( $user_id, $joined_users, true ) ) {
			return false;
		}

		$lobby_status = self::get_lobby_status( $post_id );

		if ( in_array( $lobby_status, array( 'Full', 'Cancelled' ), true ) ) {
			return false;
		}

		$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );
		$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );

		return ! $max_players || $current_players < $max_players;
	}

	private static function rest_current_user_can_view_invite_link( int $post_id ): bool {
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$user_id = get_current_user_id();

		if ( self::current_user_can_manage_lobby( $post_id ) ) {
			return true;
		}

		return in_array( $user_id, self::get_joined_users( $post_id ), true );
	}

	private static function rest_is_valid_lobby( int $post_id ): bool {
		return $post_id > 0 && self::POST_TYPE === get_post_type( $post_id ) && 'publish' === get_post_status( $post_id );
	}

	private static function rest_get_lobby_request_values( WP_REST_Request $request ): array {
		$params = $request->get_json_params();

		if ( ! is_array( $params ) ) {
			$params = $request->get_body_params();
		}

		return self::sanitize_lobby_form_values( is_array( $params ) ? $params : array() );
	}

	private static function save_lobby_values( int $post_id, array $values ): void {
		update_post_meta( $post_id, 'lobby_title', $values['lobby_title'] );
		update_post_meta( $post_id, 'description', $values['description'] );
		self::set_lobby_hub_type( $post_id, $values['hub_type'] );

		foreach ( self::META_FIELDS as $field_key => $field_type ) {
			$value = self::sanitize_field_by_type( $values[ $field_key ], $field_type );

			update_post_meta( $post_id, $field_key, $value );

			if ( 'lobby_status' === $field_key ) {
				update_post_meta( $post_id, '_lobby_status', $value );
			} else {
				update_post_meta( $post_id, '_' . $field_key, $value );
			}
		}
	}

	private static function join_lobby_user( int $post_id, int $user_id ) {
		$post_author_id  = absint( get_post_field( 'post_author', $post_id ) );
		$joined_users    = self::get_joined_users( $post_id );
		$lobby_status    = self::get_lobby_status( $post_id );
		$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );
		$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );

		if ( $post_author_id === $user_id ) {
			return new WP_Error( 'na_lobby_host_cannot_join', __( 'You are the host of this lobby.', 'never-alone-core' ), array( 'status' => 403 ) );
		}

		if ( in_array( $user_id, $joined_users, true ) ) {
			return new WP_Error( 'na_lobby_already_joined', __( 'You are already in this lobby.', 'never-alone-core' ), array( 'status' => 409 ) );
		}

		if ( in_array( $lobby_status, array( 'Full', 'Cancelled' ), true ) ) {
			return new WP_Error( 'na_lobby_closed', self::get_closed_lobby_message( $lobby_status ), array( 'status' => 409 ) );
		}

		if ( $max_players > 0 && $current_players >= $max_players ) {
			self::set_lobby_status( $post_id, 'Full' );

			return new WP_Error( 'na_lobby_full', self::get_closed_lobby_message( 'Full' ), array( 'status' => 409 ) );
		}

		$joined_users[] = $user_id;
		$joined_users   = self::sanitize_joined_users_meta( $joined_users );
		$current_players++;

		self::update_lobby_compat_meta( $post_id, '_joined_users', 'joined_users', $joined_users );
		self::update_lobby_compat_meta( $post_id, '_current_players', 'current_players', $current_players );
		self::award_join_xp( $user_id );
		self::maybe_reward_lobby_invite_acceptance( $user_id, $post_id );
		self::maybe_award_referral_first_lobby_joined( $user_id );

		if ( $max_players > 0 && $current_players >= $max_players ) {
			self::set_lobby_status( $post_id, 'Full' );
		}

		return true;
	}

	private static function rest_prepare_match_profile_response( int $user_id ): array {
		$profile = array(
			'na_game_collection'           => self::sanitize_match_array_field( get_user_meta( $user_id, 'na_game_collection', true ), self::get_match_game_options() ),
			'na_platforms'                 => self::sanitize_match_array_field( get_user_meta( $user_id, 'na_platforms', true ), self::get_match_platform_options() ),
			'na_play_styles'               => self::sanitize_match_array_field( get_user_meta( $user_id, 'na_play_styles', true ), self::get_match_play_style_options() ),
			'na_skill_level'               => self::sanitize_match_select_field( get_user_meta( $user_id, 'na_skill_level', true ), self::get_match_skill_options() ),
			'na_region'                    => self::sanitize_match_select_field( get_user_meta( $user_id, 'na_region', true ), self::get_match_region_options() ),
			'na_voice_preference'          => self::sanitize_match_select_field( get_user_meta( $user_id, 'na_voice_preference', true ), self::get_match_voice_options() ),
			'na_match_age_group'           => self::get_saved_match_age_group( $user_id ),
			'na_match_language_preference' => self::get_saved_match_language_preference( $user_id ),
			'na_match_preferred_mode'      => self::sanitize_match_select_field( get_user_meta( $user_id, 'na_match_preferred_mode', true ), self::get_match_preferred_mode_options() ),
			'na_match_lobby_vibe'          => self::sanitize_match_select_field( get_user_meta( $user_id, 'na_match_lobby_vibe', true ), self::get_match_lobby_vibe_options() ),
			'na_availability'              => self::sanitize_match_array_field( get_user_meta( $user_id, 'na_availability', true ), self::get_match_availability_options() ),
			'na_friend_request_preference' => self::sanitize_match_select_field( get_user_meta( $user_id, 'na_friend_request_preference', true ), self::get_friend_request_preference_options() ),
			'na_contact_visibility'        => self::sanitize_match_select_field( get_user_meta( $user_id, 'na_contact_visibility', true ), self::get_contact_visibility_options() ),
		);

		foreach ( self::get_gamertag_field_labels() as $field_key => $field_label ) {
			unset( $field_label );

			$profile[ $field_key ] = sanitize_text_field( (string) get_user_meta( $user_id, $field_key, true ) );
		}

		return array(
			'profile' => $profile,
			'options' => array(
				'games'                      => self::get_match_game_options(),
				'platforms'                  => self::get_match_platform_options(),
				'play_styles'                => self::get_match_play_style_options(),
				'skill_levels'               => self::get_match_skill_options(),
				'regions'                    => self::get_match_region_options(),
				'voice_preferences'          => self::get_match_voice_options(),
				'age_groups'                 => self::get_match_age_group_options(),
				'language_preferences'       => self::get_match_language_preference_options(),
				'preferred_modes'            => self::get_match_preferred_mode_options(),
				'lobby_vibes'                => self::get_match_lobby_vibe_options(),
				'availability_options'       => self::get_match_availability_options(),
				'friend_request_preferences' => self::get_friend_request_preference_options(),
				'contact_visibility_options' => self::get_contact_visibility_options(),
			),
		);
	}

	private static function rest_prepare_player_match_response( int $viewer_user_id, int $matched_user_id, array $match_data ): array {
		$user               = get_user_by( 'id', $matched_user_id );
		$score              = absint( $match_data['score'] ?? 0 );
		$friend_preference  = self::get_user_match_string_meta( $matched_user_id, 'na_friend_request_preference' );
		$contact_visibility = self::get_user_match_string_meta( $matched_user_id, 'na_contact_visibility' );
		$shared_games       = self::rest_sanitize_match_values( $match_data['shared_games'] ?? array(), self::get_match_game_options() );
		$shared_platforms   = self::rest_sanitize_match_values( $match_data['shared_platforms'] ?? array(), self::get_match_platform_options() );
		$shared_styles      = self::rest_sanitize_match_values( $match_data['shared_play_styles'] ?? array(), self::get_match_play_style_options() );
		$shared_times       = self::rest_sanitize_match_values( $match_data['shared_availability'] ?? array(), self::get_match_availability_options() );
		$summary            = method_exists( __CLASS__, 'generate_match_summary_placeholder' ) ? self::generate_match_summary_placeholder( $viewer_user_id, $matched_user_id, $match_data ) : '';

		return array(
			'user_id'                   => $matched_user_id,
			'display_name'              => $user ? sanitize_text_field( $user->display_name ?: $user->user_login ) : '',
			'score'                     => $score,
			'summary'                   => $summary,
			'shared_games'              => $shared_games,
			'shared_game_labels'        => self::rest_label_match_values( $shared_games, self::get_match_game_options() ),
			'shared_platforms'          => $shared_platforms,
			'shared_platform_labels'    => self::rest_label_match_values( $shared_platforms, self::get_match_platform_options() ),
			'shared_play_styles'        => $shared_styles,
			'shared_play_style_labels'  => self::rest_label_match_values( $shared_styles, self::get_match_play_style_options() ),
			'shared_availability'       => $shared_times,
			'shared_availability_labels' => self::rest_label_match_values( $shared_times, self::get_match_availability_options() ),
			'comfort_tags'              => self::get_player_match_comfort_tags( $matched_user_id ),
			'skill_match'               => ! empty( $match_data['skill_match'] ),
			'region_match'              => ! empty( $match_data['region_match'] ),
			'language_match'            => ! empty( $match_data['language_match'] ),
			'age_group_match'           => ! empty( $match_data['age_group_match'] ),
			'friend_request_preference' => $friend_preference,
			'friend_request_preference_label' => $friend_preference ? self::get_option_label( $friend_preference, self::get_friend_request_preference_options() ) : '',
			'contact_visibility'        => $contact_visibility ?: 'private',
			'visible_handles'           => self::rest_get_visible_player_handles( $viewer_user_id, $matched_user_id, $score ),
		);
	}

	private static function rest_prepare_recommended_lobby_response( int $user_id, int $lobby_id, array $match_data ): array {
		unset( $user_id );

		$lobby           = self::rest_prepare_lobby_response( $lobby_id );

		return array(
			'id'                 => $lobby['id'],
			'title'              => $lobby['title'],
			'permalink'          => $lobby['permalink'],
			'score'              => absint( $match_data['score'] ?? 0 ),
			'hub_type'           => $lobby['hub_type'],
			'hub_label'          => $lobby['hub_label'],
			'game_name'          => $lobby['game_name'],
			'game_label'         => $lobby['game_label'],
			'platform'           => $lobby['platform'],
			'platform_label'     => $lobby['platform_label'],
			'skill_level'        => $lobby['skill_level'],
			'skill_label'        => $lobby['skill_label'],
			'lobby_status'       => $lobby['lobby_status'],
			'current_players'    => $lobby['current_players'],
			'max_players'        => $lobby['max_players'],
			'start_time'         => $lobby['start_time'],
			'start_time_display' => $lobby['start_time_display'],
			'host_name'          => $lobby['host_name'],
			'matched_game'       => sanitize_key( (string) ( $match_data['matched_game'] ?? '' ) ),
			'matched_platform'   => sanitize_key( (string) ( $match_data['matched_platform'] ?? '' ) ),
			'skill_match'        => ! empty( $match_data['skill_match'] ),
			'hub_match'          => ! empty( $match_data['hub_match'] ),
			'reasons'            => array_values( array_map( 'sanitize_text_field', (array) ( $match_data['reasons'] ?? array() ) ) ),
			'reason_slugs'       => array_values( array_map( 'sanitize_key', (array) ( $match_data['reason_slugs'] ?? array() ) ) ),
			'can_join'           => self::rest_current_user_can_join_lobby( $lobby_id ),
			'can_manage'         => self::current_user_can_manage_lobby( $lobby_id ),
		);
	}

	private static function rest_get_visible_player_handles( int $viewer_user_id, int $matched_user_id, int $score ): array {
		if ( ! $viewer_user_id || ! is_user_logged_in() ) {
			return array();
		}

		$visibility = self::get_user_match_string_meta( $matched_user_id, 'na_contact_visibility' );

		// The existing MVP rule treats lobby_members like strong matches until true shared-lobby validation is added.
		return self::get_visible_gamertag_handles( $matched_user_id, $visibility ?: 'private', $score );
	}

	private static function rest_sanitize_match_values( array $values, array $options ): array {
		return self::sanitize_match_array_field( $values, $options );
	}

	private static function rest_label_match_values( array $values, array $options ): array {
		$labels = array();

		foreach ( $values as $value ) {
			$value = sanitize_key( (string) $value );

			if ( '' === $value ) {
				continue;
			}

			$labels[] = self::get_option_label( $value, $options );
		}

		return array_values( array_unique( $labels ) );
	}

	public static function register_post_type(): void {
		$labels = array(
			'name'               => __( 'Game Lobbies', 'never-alone-core' ),
			'singular_name'      => __( 'Game Lobby', 'never-alone-core' ),
			'add_new_item'       => __( 'Add New Game Lobby', 'never-alone-core' ),
			'edit_item'          => __( 'Edit Game Lobby', 'never-alone-core' ),
			'new_item'           => __( 'New Game Lobby', 'never-alone-core' ),
			'view_item'          => __( 'View Game Lobby', 'never-alone-core' ),
			'search_items'       => __( 'Search Game Lobbies', 'never-alone-core' ),
			'not_found'          => __( 'No game lobbies found.', 'never-alone-core' ),
			'not_found_in_trash' => __( 'No game lobbies found in Trash.', 'never-alone-core' ),
			'menu_name'          => __( 'Game Lobbies', 'never-alone-core' ),
		);

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'       => $labels,
				'public'       => true,
				'has_archive'  => true,
				'menu_icon'    => 'dashicons-games',
				'rewrite'      => array( 'slug' => 'game-lobbies' ),
				'show_in_rest' => true,
				'supports' => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
			)
		);
	}

	public static function register_chat_message_post_type(): void {
		register_post_type(
			self::CHAT_POST_TYPE,
			array(
				'labels'                => array(
					'name'               => __( 'Chat Messages', 'never-alone-core' ),
					'singular_name'      => __( 'Chat Message', 'never-alone-core' ),
					'edit_item'          => __( 'View Chat Message', 'never-alone-core' ),
					'search_items'       => __( 'Search Chat Messages', 'never-alone-core' ),
					'not_found'          => __( 'No chat messages found.', 'never-alone-core' ),
					'not_found_in_trash' => __( 'No chat messages found in Trash.', 'never-alone-core' ),
					'menu_name'          => __( 'Chat Messages', 'never-alone-core' ),
				),
				'public'                => false,
				'show_ui'               => true,
				'show_in_menu'          => 'never-alone',
				'exclude_from_search'   => true,
				'publicly_queryable'    => false,
				'show_in_rest'          => false,
				'supports' => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
				'capability_type'       => 'post',
				'map_meta_cap'          => true,
				'capabilities'          => array(
					'edit_post'              => 'manage_options',
					'read_post'              => 'manage_options',
					'delete_post'            => 'manage_options',
					'edit_posts'             => 'manage_options',
					'edit_others_posts'      => 'manage_options',
					'publish_posts'          => 'manage_options',
					'read_private_posts'     => 'manage_options',
					'delete_posts'           => 'manage_options',
					'delete_private_posts'   => 'manage_options',
					'delete_published_posts' => 'manage_options',
					'delete_others_posts'    => 'manage_options',
					'edit_private_posts'     => 'manage_options',
					'edit_published_posts'   => 'manage_options',
				),
			)
		);
	}

	public static function register_managed_content_post_types(): void {
		$types = array(
			self::GAME_COMMUNITY_POST_TYPE => array(
				'name'          => __( 'Game Communities', 'never-alone-core' ),
				'singular_name' => __( 'Game Community', 'never-alone-core' ),
				'menu_name'     => __( 'Game Communities', 'never-alone-core' ),
				'menu_icon'     => 'dashicons-games',
			),
			self::HANGOUT_SPACE_POST_TYPE => array(
				'name'          => __( 'VR Hangout Spaces', 'never-alone-core' ),
				'singular_name' => __( 'VR Hangout Space', 'never-alone-core' ),
				'menu_name'     => __( 'VR Hangout Spaces', 'never-alone-core' ),
				'menu_icon'     => 'dashicons-groups',
			),
			self::EVENT_POST_TYPE => array(
				'name'          => __( 'Never Alone Events', 'never-alone-core' ),
				'singular_name' => __( 'Never Alone Event', 'never-alone-core' ),
				'menu_name'     => __( 'Events', 'never-alone-core' ),
				'menu_icon'     => 'dashicons-calendar-alt',
			),
		);

		foreach ( $types as $post_type => $labels ) {
			register_post_type(
				$post_type,
				array(
					'labels'              => array(
						'name'               => $labels['name'],
						'singular_name'      => $labels['singular_name'],
						'add_new_item'       => sprintf( __( 'Add New %s', 'never-alone-core' ), $labels['singular_name'] ),
						'edit_item'          => sprintf( __( 'Edit %s', 'never-alone-core' ), $labels['singular_name'] ),
						'new_item'           => sprintf( __( 'New %s', 'never-alone-core' ), $labels['singular_name'] ),
						'view_item'          => sprintf( __( 'View %s', 'never-alone-core' ), $labels['singular_name'] ),
						'all_items'          => $labels['name'],
						'add_new'            => __( 'Add New', 'never-alone-core' ),
						'search_items'       => sprintf( __( 'Search %s', 'never-alone-core' ), $labels['name'] ),
						'not_found'          => sprintf( __( 'No %s found.', 'never-alone-core' ), strtolower( $labels['name'] ) ),
						'not_found_in_trash' => sprintf( __( 'No %s found in Trash.', 'never-alone-core' ), strtolower( $labels['name'] ) ),
						'menu_name'          => $labels['menu_name'],
					),
					'public'              => false,
					'show_ui'             => true,
					'show_in_menu'        => true,
					'publicly_queryable'  => false,
					'exclude_from_search' => true,
					'show_in_rest'        => true,
					'menu_icon'           => $labels['menu_icon'],
					'supports'            => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
					'capability_type'     => 'post',
					'map_meta_cap'        => true,
				)
			);
		}
	}

	public static function filter_chat_message_admin_columns( array $columns ): array {
		unset( $columns['date'] );

		return array(
			'cb'              => $columns['cb'] ?? '',
			'title'           => __( 'Message', 'never-alone-core' ),
			'na_chat_lobby'   => __( 'Lobby', 'never-alone-core' ),
			'na_chat_sender'  => __( 'Sender', 'never-alone-core' ),
			'na_chat_created' => __( 'Created', 'never-alone-core' ),
			'na_chat_deleted' => __( 'Deleted', 'never-alone-core' ),
		);
	}

	public static function render_chat_message_admin_column( string $column, int $post_id ): void {
		$post_id = absint( $post_id );

		if ( 'na_chat_lobby' === $column ) {
			$lobby_id = absint( get_post_meta( $post_id, '_na_chat_context_id', true ) );
			echo $lobby_id ? esc_html( get_the_title( $lobby_id ) ) : esc_html__( 'Unknown lobby', 'never-alone-core' );
			return;
		}

		if ( 'na_chat_sender' === $column ) {
			$sender_id = absint( get_post_meta( $post_id, '_na_chat_sender_id', true ) );
			$user      = $sender_id ? get_user_by( 'id', $sender_id ) : false;
			echo $user ? esc_html( $user->display_name ?: $user->user_login ) : esc_html__( 'Unknown sender', 'never-alone-core' );
			return;
		}

		if ( 'na_chat_created' === $column ) {
			$created_at = absint( get_post_meta( $post_id, '_na_chat_created_at', true ) );
			echo $created_at ? esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $created_at ) ) : '';
			return;
		}

		if ( 'na_chat_deleted' === $column ) {
			echo get_post_meta( $post_id, '_na_chat_deleted', true ) ? esc_html__( 'Yes', 'never-alone-core' ) : esc_html__( 'No', 'never-alone-core' );
		}
	}

	public static function register_hub_taxonomy(): void {
		register_taxonomy(
			self::HUB_TAXONOMY,
			self::POST_TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Lobby Hubs', 'never-alone-core' ),
					'singular_name' => __( 'Lobby Hub', 'never-alone-core' ),
					'search_items'  => __( 'Search Lobby Hubs', 'never-alone-core' ),
					'all_items'     => __( 'All Lobby Hubs', 'never-alone-core' ),
					'edit_item'     => __( 'Edit Lobby Hub', 'never-alone-core' ),
					'update_item'   => __( 'Update Lobby Hub', 'never-alone-core' ),
					'add_new_item'  => __( 'Add New Lobby Hub', 'never-alone-core' ),
					'new_item_name' => __( 'New Lobby Hub Name', 'never-alone-core' ),
					'menu_name'     => __( 'Lobby Hubs', 'never-alone-core' ),
				),
				'hierarchical'      => false,
				'public'            => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'lobby-hub' ),
			)
		);

		foreach ( self::get_hub_type_options() as $hub_value => $hub_label ) {
			$term_slug = self::get_hub_term_slug( $hub_value );

			if ( ! term_exists( $term_slug, self::HUB_TAXONOMY ) ) {
				wp_insert_term(
					$hub_label,
					self::HUB_TAXONOMY,
					array( 'slug' => $term_slug )
				);
			}
		}

		self::migrate_legacy_hub_meta_to_taxonomy();
	}

	public static function register_meta_fields(): void {
		foreach ( self::META_FIELDS as $field_key => $field_type ) {
			foreach ( array( $field_key, '_' . $field_key ) as $meta_key ) {
				if ( '_lobby_status' === $meta_key ) {
					continue;
				}

				register_post_meta(
					self::POST_TYPE,
					$meta_key,
					array(
						'type'              => 'number' === $field_type ? 'integer' : 'string',
						'single'            => true,
						'sanitize_callback' => array( __CLASS__, 'sanitize_meta_value' ),
						'auth_callback'     => static function (): bool {
							return current_user_can( 'edit_posts' );
						},
						'show_in_rest'      => true,
					)
				);
			}
		}

		foreach ( array( 'lobby_title', 'description' ) as $field_key ) {
			register_post_meta(
				self::POST_TYPE,
				$field_key,
				array(
					'type'              => 'string',
					'single'            => true,
					'sanitize_callback' => 'wp_kses_post',
					'auth_callback'     => static function (): bool {
						return current_user_can( 'edit_posts' );
					},
					'show_in_rest'      => true,
				)
			);
		}

		register_post_meta(
			self::POST_TYPE,
			'_hub_type',
			array(
				'type'              => 'string',
				'single'            => true,
				'sanitize_callback' => static function ( $value ): string {
					$value = sanitize_key( $value );

					return array_key_exists( $value, self::get_hub_type_options() ) ? $value : '';
				},
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::POST_TYPE,
			'_lobby_status',
			array(
				'type'              => 'string',
				'single'            => true,
				'sanitize_callback' => static function ( $value ): string {
					return self::normalize_lobby_status( $value );
				},
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
				'show_in_rest'      => true,
			)
		);

		register_post_meta(
			self::POST_TYPE,
			'joined_users',
			array(
				'type'              => 'array',
				'single'            => true,
				'sanitize_callback' => array( __CLASS__, 'sanitize_joined_users_meta' ),
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type' => 'integer',
						),
					),
				),
			)
		);

		register_post_meta(
			self::POST_TYPE,
			'_joined_users',
			array(
				'type'              => 'array',
				'single'            => true,
				'sanitize_callback' => array( __CLASS__, 'sanitize_joined_users_meta' ),
				'auth_callback'     => static function (): bool {
					return current_user_can( 'edit_posts' );
				},
				'show_in_rest'      => array(
					'schema' => array(
						'type'  => 'array',
						'items' => array(
							'type' => 'integer',
						),
					),
				),
			)
		);

		foreach ( array( self::GAME_COMMUNITY_POST_TYPE, self::HANGOUT_SPACE_POST_TYPE, self::EVENT_POST_TYPE ) as $managed_post_type ) {
			foreach ( self::get_managed_content_fields( $managed_post_type ) as $meta_key => $field ) {
				register_post_meta(
					$managed_post_type,
					$meta_key,
					array(
						'type'              => 'string',
						'single'            => true,
						'sanitize_callback' => static function ( $value ) {
							return sanitize_text_field( $value );
						},
						'auth_callback'     => static function (): bool {
							return current_user_can( 'edit_posts' );
						},
						'show_in_rest'      => true,
					)
				);
			}
		}
	}

	public static function add_meta_box(): void {
		add_meta_box(
			'vr_game_lobby_details',
			__( 'Lobby Details', 'never-alone-core' ),
			array( __CLASS__, 'render_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	public static function add_managed_content_meta_boxes(): void {
		add_meta_box(
			'na_game_community_details',
			__( 'Game Community Card Details', 'never-alone-core' ),
			array( __CLASS__, 'render_managed_content_meta_box' ),
			self::GAME_COMMUNITY_POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'na_hangout_space_details',
			__( 'Hangout Space Details', 'never-alone-core' ),
			array( __CLASS__, 'render_managed_content_meta_box' ),
			self::HANGOUT_SPACE_POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'na_event_details',
			__( 'Event Details', 'never-alone-core' ),
			array( __CLASS__, 'render_managed_content_meta_box' ),
			self::EVENT_POST_TYPE,
			'normal',
			'high'
		);
	}

	public static function render_managed_content_meta_box( WP_Post $post ): void {
		wp_nonce_field( 'na_managed_content_meta_save', 'na_managed_content_meta_nonce' );

		$fields = self::get_managed_content_fields( $post->post_type );
		?>
		<style>
			.na-managed-content-fields {
				display: grid;
				gap: 16px;
				grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
			}
			.na-managed-content-field label,
			.na-managed-content-field span {
				display: block;
				font-weight: 600;
				margin-bottom: 6px;
			}
			.na-managed-content-field input,
			.na-managed-content-field select {
				width: 100%;
			}
			.na-managed-content-help {
				color: #646970;
				font-size: 12px;
				margin: 4px 0 0;
			}
		</style>
		<div class="na-managed-content-fields">
			<?php foreach ( $fields as $meta_key => $field ) : ?>
				<?php
				$value   = get_post_meta( $post->ID, $meta_key, true );
				$type    = sanitize_key( $field['type'] ?? 'text' );
				$options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
				?>
				<div class="na-managed-content-field">
					<label for="<?php echo esc_attr( $meta_key ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
					<?php if ( 'select' === $type ) : ?>
						<select id="<?php echo esc_attr( $meta_key ); ?>" name="<?php echo esc_attr( $meta_key ); ?>">
							<?php foreach ( $options as $option_value => $option_label ) : ?>
								<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>><?php echo esc_html( $option_label ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input id="<?php echo esc_attr( $meta_key ); ?>" name="<?php echo esc_attr( $meta_key ); ?>" type="<?php echo esc_attr( $type ); ?>" value="<?php echo esc_attr( $value ); ?>">
					<?php endif; ?>
					<?php if ( ! empty( $field['help'] ) ) : ?>
						<p class="na-managed-content-help"><?php echo esc_html( $field['help'] ); ?></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	public static function render_meta_box( WP_Post $post ): void {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$fields = self::get_field_labels();
		?>
		<style>
			.vr-game-lobby-fields {
				display: grid;
				gap: 16px;
				grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
			}
			.vr-game-lobby-field label {
				display: block;
				font-weight: 600;
				margin-bottom: 6px;
			}
			.vr-game-lobby-field input,
			.vr-game-lobby-field select {
				width: 100%;
			}
		</style>
		<div class="vr-game-lobby-fields">
			<?php foreach ( $fields as $field_key => $label ) : ?>
				<?php
				$value = get_post_meta( $post->ID, $field_key, true );
				if ( 'hub_type' === $field_key ) {
					$value = self::get_lobby_hub_type( $post->ID );
				}
				if ( 'start_time' === $field_key && $value ) {
					$value = date( 'Y-m-d\TH:i', strtotime( $value ) );
				}
				?>
				<div class="vr-game-lobby-field">
					<label for="<?php echo esc_attr( $field_key ); ?>"><?php echo esc_html( $label ); ?></label>
					<?php if ( 'hub_type' === $field_key ) : ?>
						<select id="<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $field_key ); ?>">
							<?php foreach ( self::get_hub_type_options() as $hub_value => $hub_label ) : ?>
								<option value="<?php echo esc_attr( $hub_value ); ?>" <?php selected( $value, $hub_value ); ?>>
									<?php echo esc_html( $hub_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					<?php elseif ( 'lobby_status' === $field_key ) : ?>
						<select id="<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $field_key ); ?>">
							<?php foreach ( self::get_lobby_statuses() as $status_value => $status_label ) : ?>
								<option value="<?php echo esc_attr( $status_value ); ?>" <?php selected( $value, $status_value ); ?>>
									<?php echo esc_html( $status_label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input
							type="<?php echo esc_attr( self::get_input_type( $field_key ) ); ?>"
							id="<?php echo esc_attr( $field_key ); ?>"
							name="<?php echo esc_attr( $field_key ); ?>"
							value="<?php echo esc_attr( $value ); ?>"
							<?php echo in_array( $field_key, array( 'max_players', 'current_players' ), true ) ? 'min="0" step="1"' : ''; ?>
						>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	public static function save_meta_fields( int $post_id ): void {
		if (
			! isset( $_POST[ self::NONCE_NAME ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ), self::NONCE_ACTION )
		) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$hub_type = isset( $_POST['hub_type'] ) ? sanitize_key( wp_unslash( $_POST['hub_type'] ) ) : '';
		self::set_lobby_hub_type( $post_id, $hub_type );

		foreach ( self::META_FIELDS as $field_key => $field_type ) {
			if ( ! isset( $_POST[ $field_key ] ) ) {
				delete_post_meta( $post_id, $field_key );
				if ( 'lobby_status' === $field_key ) {
					delete_post_meta( $post_id, '_lobby_status' );
				} else {
					delete_post_meta( $post_id, '_' . $field_key );
				}
				continue;
			}

			$value = wp_unslash( $_POST[ $field_key ] );
			$value = self::sanitize_field_by_type( $value, $field_type );

			if ( '' === $value ) {
				delete_post_meta( $post_id, $field_key );
				if ( 'lobby_status' === $field_key ) {
					delete_post_meta( $post_id, '_lobby_status' );
				} else {
					delete_post_meta( $post_id, '_' . $field_key );
				}
				continue;
			}

			update_post_meta( $post_id, $field_key, $value );

			if ( 'lobby_status' === $field_key ) {
				update_post_meta( $post_id, '_lobby_status', $value );
			} else {
				update_post_meta( $post_id, '_' . $field_key, $value );
			}
		}
	}

	public static function save_managed_content_meta_fields( int $post_id ): void {
		if (
			! isset( $_POST['na_managed_content_meta_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['na_managed_content_meta_nonce'] ) ), 'na_managed_content_meta_save' )
		) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$fields = self::get_managed_content_fields( (string) get_post_type( $post_id ) );

		foreach ( $fields as $meta_key => $field ) {
			$type    = sanitize_key( $field['type'] ?? 'text' );
			$options = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
			$value   = isset( $_POST[ $meta_key ] ) ? wp_unslash( $_POST[ $meta_key ] ) : '';

			if ( 'select' === $type ) {
				$value = sanitize_key( $value );
				if ( ! array_key_exists( $value, $options ) ) {
					$option_keys = array_keys( $options );
					$value       = (string) reset( $option_keys );
				}
			} elseif ( 'url' === $type ) {
				$value = esc_url_raw( $value );
			} else {
				$value = sanitize_text_field( $value );
			}

			if ( '' === $value || null === $value ) {
				delete_post_meta( $post_id, $meta_key );
			} else {
				update_post_meta( $post_id, $meta_key, $value );
			}
		}
	}

	private static function get_managed_content_fields( string $post_type ): array {
		if ( self::GAME_COMMUNITY_POST_TYPE === $post_type ) {
			return array(
				'_na_game_subtitle'   => array( 'label' => __( 'Subtitle', 'never-alone-core' ), 'type' => 'text' ),
				'_na_game_players'    => array( 'label' => __( 'Players', 'never-alone-core' ), 'type' => 'text' ),
				'_na_game_platform'   => array( 'label' => __( 'Platform', 'never-alone-core' ), 'type' => 'text' ),
				'_na_game_status'     => array( 'label' => __( 'Status', 'never-alone-core' ), 'type' => 'select', 'options' => self::get_game_community_status_options() ),
				'_na_game_link_url'   => array( 'label' => __( 'Link URL', 'never-alone-core' ), 'type' => 'url' ),
				'_na_game_slug_key'   => array( 'label' => __( 'Slug Key', 'never-alone-core' ), 'type' => 'select', 'options' => self::get_game_community_slug_options() ),
				'_na_game_card_image' => array( 'label' => __( 'Card Image URL or Attachment ID', 'never-alone-core' ), 'type' => 'text', 'help' => __( 'Featured image is preferred. WebP, 1200x675, 16:9 recommended.', 'never-alone-core' ) ),
			);
		}

		if ( self::HANGOUT_SPACE_POST_TYPE === $post_type ) {
			return array(
				'_na_hangout_people_count' => array( 'label' => __( 'People Count', 'never-alone-core' ), 'type' => 'text' ),
				'_na_hangout_icon'         => array( 'label' => __( 'Icon', 'never-alone-core' ), 'type' => 'select', 'options' => self::get_hangout_icon_options() ),
				'_na_hangout_color'        => array( 'label' => __( 'Color', 'never-alone-core' ), 'type' => 'select', 'options' => self::get_hangout_color_options() ),
				'_na_hangout_link_url'     => array( 'label' => __( 'Link URL', 'never-alone-core' ), 'type' => 'url' ),
				'_na_hangout_status'       => array( 'label' => __( 'Status', 'never-alone-core' ), 'type' => 'select', 'options' => self::get_hangout_status_options() ),
			);
		}

		if ( self::EVENT_POST_TYPE === $post_type ) {
			return array(
				'_na_event_date'         => array( 'label' => __( 'Event Date', 'never-alone-core' ), 'type' => 'date' ),
				'_na_event_time'         => array( 'label' => __( 'Event Time', 'never-alone-core' ), 'type' => 'time' ),
				'_na_event_subtitle'     => array( 'label' => __( 'Subtitle', 'never-alone-core' ), 'type' => 'text' ),
				'_na_event_player_count' => array( 'label' => __( 'Player Count', 'never-alone-core' ), 'type' => 'text' ),
				'_na_event_link_url'     => array( 'label' => __( 'Link URL', 'never-alone-core' ), 'type' => 'url' ),
				'_na_event_status'       => array( 'label' => __( 'Status', 'never-alone-core' ), 'type' => 'select', 'options' => self::get_event_status_options() ),
				'_na_event_badge_text'   => array( 'label' => __( 'Badge Text', 'never-alone-core' ), 'type' => 'text' ),
			);
		}

		return array();
	}

	public static function render_featured_game_communities_shortcode( $atts = array() ): string {
		$atts  = shortcode_atts( array( 'limit' => 6 ), is_array( $atts ) ? $atts : array(), 'na_featured_game_communities' );
		$limit = max( 1, absint( $atts['limit'] ) );
		$query = new WP_Query(
			array(
				'post_type'      => self::GAME_COMMUNITY_POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'meta_query'     => array(
					array(
						'key'     => '_na_game_status',
						'value'   => array( 'hot', 'open', 'new', 'live' ),
						'compare' => 'IN',
					),
				),
			)
		);

		ob_start();
		?>
		<section class="na-featured-game-communities">
			<div class="vr-panel-heading">
				<h2><?php esc_html_e( 'Featured Game Communities', 'never-alone-core' ); ?></h2>
				<a href="<?php echo esc_url( home_url( '/communities' ) ); ?>"><?php esc_html_e( 'View All', 'never-alone-core' ); ?> -&gt;</a>
			</div>
			<?php if ( $query->have_posts() ) : ?>
				<div class="na-game-community-grid">
					<?php while ( $query->have_posts() ) : ?>
						<?php $query->the_post(); ?>
						<?php self::render_game_community_card( get_the_ID() ); ?>
					<?php endwhile; ?>
				</div>
				<?php wp_reset_postdata(); ?>
			<?php else : ?>
				<p class="na-managed-content-empty"><?php esc_html_e( 'No featured game communities yet.', 'never-alone-core' ); ?></p>
			<?php endif; ?>
		</section>
		<?php

		return ob_get_clean();
	}

	public static function render_vr_hangout_spaces_shortcode( $atts = array() ): string {
		$atts  = shortcode_atts( array( 'limit' => 4 ), is_array( $atts ) ? $atts : array(), 'na_vr_hangout_spaces' );
		$limit = max( 1, absint( $atts['limit'] ) );
		$query = new WP_Query(
			array(
				'post_type'      => self::HANGOUT_SPACE_POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
				'meta_query'     => array(
					array(
						'key'     => '_na_hangout_status',
						'value'   => array( 'open', 'live', 'featured' ),
						'compare' => 'IN',
					),
				),
			)
		);

		ob_start();
		?>
		<section class="na-hangout-spaces">
			<div class="vr-panel-heading">
				<h2><?php esc_html_e( 'VR Hangout Spaces', 'never-alone-core' ); ?></h2>
				<a href="<?php echo esc_url( home_url( '/community' ) ); ?>"><?php esc_html_e( 'View All', 'never-alone-core' ); ?> -&gt;</a>
			</div>
			<?php if ( $query->have_posts() ) : ?>
				<div class="na-hangout-grid">
					<?php while ( $query->have_posts() ) : ?>
						<?php $query->the_post(); ?>
						<?php self::render_hangout_space_card( get_the_ID() ); ?>
					<?php endwhile; ?>
				</div>
				<?php wp_reset_postdata(); ?>
			<?php else : ?>
				<p class="na-managed-content-empty"><?php esc_html_e( 'No hangout spaces have been added yet.', 'never-alone-core' ); ?></p>
			<?php endif; ?>
		</section>
		<?php

		return ob_get_clean();
	}

	public static function render_upcoming_events_shortcode( $atts = array() ): string {
		$atts  = shortcode_atts( array( 'limit' => 3 ), is_array( $atts ) ? $atts : array(), 'na_upcoming_events' );
		$limit = max( 1, absint( $atts['limit'] ) );
		$query = new WP_Query(
			array(
				'post_type'      => self::EVENT_POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'no_found_rows'  => true,
				'meta_query'     => array(
					array(
						'key'     => '_na_event_status',
						'value'   => array( 'upcoming', 'live', 'featured' ),
						'compare' => 'IN',
					),
				),
			)
		);
		$event_ids = array_map( 'absint', wp_list_pluck( $query->posts, 'ID' ) );

		usort(
			$event_ids,
			static function ( $a, $b ) {
				$a_stamp = strtotime( trim( get_post_meta( $a, '_na_event_date', true ) . ' ' . get_post_meta( $a, '_na_event_time', true ) ) );
				$b_stamp = strtotime( trim( get_post_meta( $b, '_na_event_date', true ) . ' ' . get_post_meta( $b, '_na_event_time', true ) ) );

				return ( $a_stamp ?: PHP_INT_MAX ) <=> ( $b_stamp ?: PHP_INT_MAX );
			}
		);
		$event_ids = array_slice( $event_ids, 0, $limit );

		ob_start();
		?>
		<section class="na-upcoming-events">
			<div class="vr-panel-heading">
				<h2><?php esc_html_e( 'Upcoming Events', 'never-alone-core' ); ?></h2>
				<a href="<?php echo esc_url( home_url( '/events' ) ); ?>"><?php esc_html_e( 'View Calendar', 'never-alone-core' ); ?> -&gt;</a>
			</div>
			<?php if ( $event_ids ) : ?>
				<div class="na-event-list">
					<?php foreach ( $event_ids as $event_id ) : ?>
						<?php self::render_event_card( $event_id ); ?>
					<?php endforeach; ?>
				</div>
			<?php else : ?>
				<p class="na-managed-content-empty"><?php esc_html_e( 'No upcoming events yet.', 'never-alone-core' ); ?></p>
			<?php endif; ?>
		</section>
		<?php

		return ob_get_clean();
	}

	private static function render_game_community_card( int $post_id ): void {
		$subtitle = get_post_meta( $post_id, '_na_game_subtitle', true );
		$players  = get_post_meta( $post_id, '_na_game_players', true );
		$platform = get_post_meta( $post_id, '_na_game_platform', true );
		$status   = sanitize_key( get_post_meta( $post_id, '_na_game_status', true ) ) ?: 'open';
		$link     = esc_url_raw( get_post_meta( $post_id, '_na_game_link_url', true ) );
		$image    = self::get_game_community_image_url( $post_id );
		$style    = $image ? ' style="background-image: url(' . esc_url( $image ) . ');"' : '';
		?>
		<a class="na-game-community-card" href="<?php echo esc_url( $link ?: home_url( '/lobbies/' ) ); ?>">
			<span class="na-game-community-card__image"<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>></span>
			<span class="na-game-community-card__status na-game-community-card__status--<?php echo esc_attr( sanitize_html_class( $status ) ); ?>"><?php echo esc_html( self::get_option_label( $status, self::get_game_community_status_options() ) ); ?></span>
			<span class="na-game-community-card__content">
				<strong class="na-game-community-card__title"><?php echo esc_html( get_the_title( $post_id ) ); ?></strong>
				<span class="na-game-community-card__subtitle"><?php echo esc_html( $subtitle ); ?></span>
				<span class="na-game-community-card__meta">
					<span><?php echo esc_html( $players ); ?></span>
					<span><?php echo esc_html( $platform ); ?></span>
				</span>
			</span>
		</a>
		<?php
	}
private static function get_active_hangout_player_count( int $hangout_id, int $minutes = 15 ): int {
	$hangout_id = absint( $hangout_id );

	if ( ! $hangout_id ) {
		return 0;
	}

	$cutoff = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, $minutes ) * MINUTE_IN_SECONDS ) );

	$users = get_users(
		array(
			'fields'     => 'ids',
			'number'     => 999,
			'meta_query' => array(
				'relation' => 'AND',
				array(
					'key'     => 'na_current_hangout_id',
					'value'   => $hangout_id,
					'compare' => '=',
					'type'    => 'NUMERIC',
				),
				array(
					'key'     => 'na_status_updated_at',
					'value'   => $cutoff,
					'compare' => '>=',
					'type'    => 'DATETIME',
				),
				array(
					'key'     => 'na_player_status',
					'value'   => array( 'offline', 'away', 'do_not_disturb' ),
					'compare' => 'NOT IN',
				),
			),
		)
	);

	return is_array( $users ) ? count( $users ) : 0;
}
	private static function render_hangout_space_card( int $post_id ): void {
	$icon         = sanitize_key( get_post_meta( $post_id, '_na_hangout_icon', true ) ) ?: 'lounge';
	$color        = sanitize_key( get_post_meta( $post_id, '_na_hangout_color', true ) ) ?: 'magenta';
	$link         = esc_url_raw( get_post_meta( $post_id, '_na_hangout_link_url', true ) );
	$image_url    = get_the_post_thumbnail_url( $post_id, 'large' );
	$active_count = self::get_active_hangout_player_count( $post_id, 15 );
	$count_label  = sprintf(
		_n( '%s active now', '%s active now', $active_count, 'never-alone-core' ),
		number_format_i18n( $active_count )
	);
	$style = $image_url ? ' style="background-image: url(' . esc_url( $image_url ) . ');"' : '';
	?>
	<div
		class="na-hangout-card na-hangout-color-<?php echo esc_attr( sanitize_html_class( $color ) ); ?> <?php echo $image_url ? 'has-image' : ''; ?>"
		<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	>
		<a class="na-hangout-card__main" href="<?php echo esc_url( $link ?: home_url( '/community/' ) ); ?>">
			<span class="na-hangout-card__visual">
				<span class="na-hangout-card__icon"><?php echo esc_html( self::get_hangout_icon_symbol( $icon ) ); ?></span>
			</span>
			<strong class="na-hangout-card__title"><?php echo esc_html( get_the_title( $post_id ) ); ?></strong>
			<span class="na-hangout-card__count"><?php echo esc_html( $count_label ); ?></span>
		</a>

		<?php if ( is_user_logged_in() ) : ?>
			<form class="na-hangout-card__join-form" method="post">
				<?php wp_nonce_field( 'na_join_hangout_space', 'na_hangout_nonce' ); ?>
				<input type="hidden" name="na_hangout_action" value="join_hangout_space">
				<input type="hidden" name="na_hangout_id" value="<?php echo esc_attr( $post_id ); ?>">
				<button type="submit"><?php esc_html_e( 'Enter Hangout', 'never-alone-core' ); ?></button>
			</form>
		<?php else : ?>
			<a class="na-hangout-card__login" href="<?php echo esc_url( wp_login_url( get_permalink() ) ); ?>">
				<?php esc_html_e( 'Log in to enter', 'never-alone-core' ); ?>
			</a>
		<?php endif; ?>
	</div>
	<?php
}

	private static function render_event_card( int $post_id ): void {
	$date       = get_post_meta( $post_id, '_na_event_date', true );
	$time       = get_post_meta( $post_id, '_na_event_time', true );
	$subtitle   = get_post_meta( $post_id, '_na_event_subtitle', true );
	$players    = get_post_meta( $post_id, '_na_event_player_count', true );
	$link       = esc_url_raw( get_post_meta( $post_id, '_na_event_link_url', true ) );
	$badge_text = get_post_meta( $post_id, '_na_event_badge_text', true );
	$image_url  = get_the_post_thumbnail_url( $post_id, 'large' );
	$style      = $image_url ? ' style="background-image: url(' . esc_url( $image_url ) . ');"' : '';

	if ( ! $badge_text && $date ) {
		$badge_text = strtoupper( date_i18n( 'M d', strtotime( $date ) ) );
	}
	?>
	<a
		class="na-event-card <?php echo $image_url ? 'has-image' : ''; ?>"
		href="<?php echo esc_url( $link ?: home_url( '/events/' ) ); ?>"
		<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	>
		<span class="na-event-date-badge"><?php echo esc_html( $badge_text ); ?></span>
		<span>
			<strong class="na-event-card__title"><?php echo esc_html( get_the_title( $post_id ) ); ?></strong>
			<span class="na-event-card__subtitle"><?php echo esc_html( $subtitle ); ?></span>
		</span>
		<span class="na-event-card__meta">
			<?php echo esc_html( $time ? date_i18n( get_option( 'time_format' ), strtotime( $time ) ) : '' ); ?>
			<?php if ( $players ) : ?><br><?php echo esc_html( $players ); ?><?php endif; ?>
		</span>
		<span class="na-event-card__arrow" aria-hidden="true">-&gt;</span>
	</a>
	<?php
}

	private static function get_game_community_image_url( int $post_id ): string {
		$image = get_the_post_thumbnail_url( $post_id, 'large' );

		if ( $image ) {
			return $image;
		}

		$custom_image = get_post_meta( $post_id, '_na_game_card_image', true );

		if ( is_numeric( $custom_image ) ) {
			$attachment_url = wp_get_attachment_image_url( absint( $custom_image ), 'large' );
			if ( $attachment_url ) {
				return $attachment_url;
			}
		}

		if ( filter_var( $custom_image, FILTER_VALIDATE_URL ) ) {
			return esc_url_raw( $custom_image );
		}

		$slug_key = sanitize_file_name( get_post_meta( $post_id, '_na_game_slug_key', true ) );
		if ( $slug_key ) {
			$relative = 'assets/images/game-covers/' . $slug_key . '-card.webp';
			if ( function_exists( 'get_theme_file_path' ) && file_exists( get_theme_file_path( $relative ) ) ) {
				return get_theme_file_uri( $relative );
			}
		}

		return '';
	}

	private static function get_hangout_icon_symbol( string $icon ): string {
		$icons = array(
			'lounge'     => 'LO',
			'trophy'     => 'TR',
			'music'      => 'MX',
			'group'      => 'SQ',
			'raid'       => 'RD',
			'training'   => 'XP',
			'new-player' => 'NP',
		);

		return $icons[ $icon ] ?? $icons['lounge'];
	}
public static function render_lobbies_shortcode( $atts = array() ): string {
	$atts = is_array( $atts ) ? $atts : array();

	$atts = shortcode_atts(
		array(
			'limit'    => 12,
			'status'   => 'Open',
			'hub'      => '',
			'hub_type' => '',
		),
		$atts,
		'vr_game_lobbies'
	);

	$hub_type     = self::normalize_hub_type( $atts['hub_type'] ?: $atts['hub'] );
	$lobby_status = self::normalize_lobby_status( $atts['status'] ?: 'Open' );

	if ( isset( $_GET['hub_type'] ) && '' !== sanitize_key( wp_unslash( $_GET['hub_type'] ) ) ) {
		$hub_type = self::normalize_hub_type( sanitize_key( wp_unslash( $_GET['hub_type'] ) ) );
	}

	if ( isset( $_GET['lobby_status'] ) && '' !== sanitize_text_field( wp_unslash( $_GET['lobby_status'] ) ) ) {
		$lobby_status = self::normalize_lobby_status( sanitize_text_field( wp_unslash( $_GET['lobby_status'] ) ) );
	}

	$search_keyword  = isset( $_GET['keyword'] ) ? sanitize_text_field( wp_unslash( $_GET['keyword'] ) ) : '';
	$search_game     = isset( $_GET['game_name'] ) ? sanitize_key( wp_unslash( $_GET['game_name'] ) ) : '';
	$search_platform = isset( $_GET['platform'] ) ? sanitize_key( wp_unslash( $_GET['platform'] ) ) : '';
	$search_skill    = isset( $_GET['skill_level'] ) ? sanitize_key( wp_unslash( $_GET['skill_level'] ) ) : '';

	$status_query = array(
		'relation' => 'OR',
		array(
			'key'     => '_lobby_status',
			'value'   => $lobby_status,
			'compare' => '=',
		),
		array(
			'key'     => 'lobby_status',
			'value'   => $lobby_status,
			'compare' => '=',
		),
	);

	if ( 'Open' === $lobby_status ) {
		$status_query[] = array(
			'relation' => 'AND',
			array(
				'key'     => '_lobby_status',
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => 'lobby_status',
				'compare' => 'NOT EXISTS',
			),
		);
	}

	$meta_query = array(
		'relation' => 'AND',
		$status_query,
	);

	if ( '' !== $search_game ) {
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_game_name',
				'value'   => $search_game,
				'compare' => '=',
			),
			array(
				'key'     => 'game_name',
				'value'   => $search_game,
				'compare' => '=',
			),
		);
	}

	if ( '' !== $search_platform ) {
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_platform',
				'value'   => $search_platform,
				'compare' => '=',
			),
			array(
				'key'     => 'platform',
				'value'   => $search_platform,
				'compare' => '=',
			),
		);
	}

	if ( '' !== $search_skill ) {
		$meta_query[] = array(
			'relation' => 'OR',
			array(
				'key'     => '_skill_level',
				'value'   => $search_skill,
				'compare' => '=',
			),
			array(
				'key'     => 'skill_level',
				'value'   => $search_skill,
				'compare' => '=',
			),
		);
	}

	$tax_query = array();

	if ( array_key_exists( $hub_type, self::get_hub_type_options() ) ) {
		$tax_query = array(
			array(
				'taxonomy' => self::HUB_TAXONOMY,
				'field'    => 'slug',
				'terms'    => self::get_hub_term_slug( $hub_type ),
			),
		);
	}

	$query_args = array(
		'post_type'      => self::POST_TYPE,
		'post_status'    => 'publish',
		'posts_per_page' => max( 1, absint( $atts['limit'] ) ),
		'orderby'        => 'date',
		'order'          => 'DESC',
		'meta_query'     => $meta_query,
	);

	if ( ! empty( $tax_query ) ) {
		$query_args['tax_query'] = $tax_query;
	}

	if ( '' !== $search_keyword ) {
		$query_args['s'] = $search_keyword;
	}

	$query = new WP_Query( $query_args );

	ob_start();
	self::render_shortcode_styles();
	?>
	<div class="vr-game-lobbies">
		<?php if ( $query->have_posts() ) : ?>
			<?php while ( $query->have_posts() ) : ?>
				<?php
				$query->the_post();

				$post_id         = get_the_ID();
				$hub_type        = self::get_lobby_hub_type( $post_id );
				$game_name       = self::get_lobby_meta_value( $post_id, '_game_name', 'game_name' );
				$platform        = self::get_lobby_meta_value( $post_id, '_platform', 'platform' );
				$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );
				$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );
				$start_time      = self::get_lobby_meta_value( $post_id, '_start_time', 'start_time' );
				$skill_level     = self::get_lobby_meta_value( $post_id, '_skill_level', 'skill_level' );
				$game_label      = self::get_option_label( $game_name, self::get_game_options() );
				$platform_label  = self::get_option_label( $platform, self::get_platform_options() );
				$skill_label     = self::get_option_label( $skill_level, self::get_skill_level_options() );
				$hub_label       = self::get_option_label( $hub_type, self::get_hub_type_options() );
				$lobby_url       = get_permalink( $post_id );
				?>
				<article class="vr-game-lobby-card">
					<div class="vr-game-lobby-card__content">
						<p class="vr-game-lobby-card__eyebrow">
							<?php echo esc_html( $hub_label ?: __( 'Lobby', 'never-alone-core' ) ); ?>
							<?php echo $platform_label ? ' / ' . esc_html( $platform_label ) : ''; ?>
						</p>

						<h3 class="vr-game-lobby-card__title">
							<a href="<?php echo esc_url( $lobby_url ); ?>">
								<?php echo esc_html( $game_label ?: get_the_title() ); ?>
							</a>
						</h3>

						<div class="vr-game-lobby-card__meta">
							<span><?php echo esc_html( self::format_lobby_start_time( $start_time ) ); ?></span>

							<?php if ( $skill_label ) : ?>
								<span><?php echo esc_html( $skill_label ); ?></span>
							<?php endif; ?>

							<?php if ( $max_players ) : ?>
								<span>
									<?php
									printf(
										esc_html__( '%1$d/%2$d players', 'never-alone-core' ),
										$current_players,
										$max_players
									);
									?>
								</span>
							<?php endif; ?>
						</div>

						<?php if ( has_excerpt() ) : ?>
							<p class="vr-game-lobby-card__excerpt"><?php echo esc_html( get_the_excerpt() ); ?></p>
						<?php endif; ?>
					</div>

					<a class="vr-game-lobby-card__button" href="<?php echo esc_url( $lobby_url ); ?>">
						<?php esc_html_e( 'View Lobby', 'never-alone-core' ); ?>
					</a>
				</article>
			<?php endwhile; ?>
			<?php wp_reset_postdata(); ?>
		<?php else : ?>
			<p class="vr-game-lobbies__empty">
				<?php esc_html_e( 'No upcoming public lobbies are available right now.', 'never-alone-core' ); ?>
			</p>
		<?php endif; ?>
	</div>
	<?php

	return ob_get_clean();
}

public static function render_lobby_search_shortcode( $atts = array() ): string {
	$atts = is_array( $atts ) ? $atts : array();

	$atts = shortcode_atts(
		array(
			'action' => '/lobbies/',
		),
		$atts,
		'na_lobby_search'
	);

	$keyword      = isset( $_GET['keyword'] ) ? sanitize_text_field( wp_unslash( $_GET['keyword'] ) ) : '';
	$hub_type     = isset( $_GET['hub_type'] ) ? sanitize_key( wp_unslash( $_GET['hub_type'] ) ) : '';
	$game_name    = isset( $_GET['game_name'] ) ? sanitize_key( wp_unslash( $_GET['game_name'] ) ) : '';
	$platform     = isset( $_GET['platform'] ) ? sanitize_key( wp_unslash( $_GET['platform'] ) ) : '';
	$skill_level  = isset( $_GET['skill_level'] ) ? sanitize_key( wp_unslash( $_GET['skill_level'] ) ) : '';
	$lobby_status = isset( $_GET['lobby_status'] ) ? sanitize_text_field( wp_unslash( $_GET['lobby_status'] ) ) : 'Open';

	$action_url = home_url( $atts['action'] );

	ob_start();
	?>
	<form class="na-lobby-search" method="get" action="<?php echo esc_url( $action_url ); ?>">
		<div class="na-lobby-search__grid">

			<div class="na-lobby-search__field">
				<label for="na-search-keyword"><?php esc_html_e( 'Search', 'never-alone-core' ); ?></label>
				<input id="na-search-keyword" type="search" name="keyword" value="<?php echo esc_attr( $keyword ); ?>" placeholder="<?php esc_attr_e( 'Search lobbies or games...', 'never-alone-core' ); ?>">
			</div>

			<div class="na-lobby-search__field">
				<label for="na-search-hub"><?php esc_html_e( 'Hub Type', 'never-alone-core' ); ?></label>
				<select id="na-search-hub" name="hub_type">
					<option value=""><?php esc_html_e( 'All Hubs', 'never-alone-core' ); ?></option>
					<?php foreach ( self::get_hub_type_options() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $hub_type, $value ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="na-lobby-search__field">
				<label for="na-search-game"><?php esc_html_e( 'Game', 'never-alone-core' ); ?></label>
				<select id="na-search-game" name="game_name">
					<option value=""><?php esc_html_e( 'All Games', 'never-alone-core' ); ?></option>
					<?php foreach ( self::get_game_options() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $game_name, $value ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="na-lobby-search__field">
				<label for="na-search-platform"><?php esc_html_e( 'Platform', 'never-alone-core' ); ?></label>
				<select id="na-search-platform" name="platform">
					<option value=""><?php esc_html_e( 'All Platforms', 'never-alone-core' ); ?></option>
					<?php foreach ( self::get_platform_options() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $platform, $value ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="na-lobby-search__field">
				<label for="na-search-skill"><?php esc_html_e( 'Skill Level', 'never-alone-core' ); ?></label>
				<select id="na-search-skill" name="skill_level">
					<option value=""><?php esc_html_e( 'Any Skill Level', 'never-alone-core' ); ?></option>
					<?php foreach ( self::get_skill_level_options() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $skill_level, $value ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="na-lobby-search__field">
				<label for="na-search-status"><?php esc_html_e( 'Status', 'never-alone-core' ); ?></label>
				<select id="na-search-status" name="lobby_status">
					<option value=""><?php esc_html_e( 'Any Status', 'never-alone-core' ); ?></option>
					<?php foreach ( self::get_lobby_statuses() as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $lobby_status, $value ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="na-lobby-search__field na-lobby-search__field--button">
				<button type="submit"><?php esc_html_e( 'Find Lobbies', 'never-alone-core' ); ?></button>
			</div>

		</div>
	</form>
	<?php

	return ob_get_clean();
}
	public static function render_lobby_dashboard_shortcode( $atts = array() ): string {
		$atts = is_array( $atts ) ? $atts : array();
		$atts = shortcode_atts(
			array(
				'limit' => 6,
			),
			$atts,
			'never_alone_lobby_dashboard'
		);

		if ( ! is_user_logged_in() ) {
			ob_start();
			self::render_dashboard_styles();
			?>
			<div class="na-lobby-dashboard">
				<p class="na-lobby-dashboard__notice"><?php esc_html_e( 'Log in to see your created and joined lobbies.', 'never-alone-core' ); ?></p>
			</div>
			<?php

			return ob_get_clean();
		}

		$user_id = get_current_user_id();
		$limit   = max( 1, absint( $atts['limit'] ) );

		$hosted_query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'author'         => $user_id,
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$joined_query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => self::get_joined_lobbies_meta_query( $user_id ),
			)
		);

		ob_start();
		self::render_dashboard_styles();
		?>
		<section class="na-lobby-dashboard">
			<div class="na-lobby-dashboard__section">
				<div class="na-lobby-dashboard__heading">
					<h2><?php esc_html_e( 'Created Lobbies', 'never-alone-core' ); ?></h2>
					<span><?php echo esc_html( number_format_i18n( $hosted_query->found_posts ) ); ?></span>
				</div>
				<div class="na-lobby-dashboard__list">
					<?php if ( $hosted_query->have_posts() ) : ?>
						<?php while ( $hosted_query->have_posts() ) : ?>
							<?php $hosted_query->the_post(); ?>
							<?php self::render_dashboard_lobby_card( get_the_ID(), __( 'Host', 'never-alone-core' ) ); ?>
						<?php endwhile; ?>
						<?php wp_reset_postdata(); ?>
					<?php else : ?>
						<p class="na-lobby-dashboard__empty"><?php esc_html_e( 'You have not created a lobby yet.', 'never-alone-core' ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="na-lobby-dashboard__section">
				<div class="na-lobby-dashboard__heading">
					<h2><?php esc_html_e( 'Joined Lobbies', 'never-alone-core' ); ?></h2>
					<span><?php echo esc_html( number_format_i18n( $joined_query->found_posts ) ); ?></span>
				</div>
				<div class="na-lobby-dashboard__list">
					<?php if ( $joined_query->have_posts() ) : ?>
						<?php while ( $joined_query->have_posts() ) : ?>
							<?php $joined_query->the_post(); ?>
							<?php self::render_dashboard_lobby_card( get_the_ID(), __( 'Joined', 'never-alone-core' ) ); ?>
						<?php endwhile; ?>
						<?php wp_reset_postdata(); ?>
					<?php else : ?>
						<p class="na-lobby-dashboard__empty"><?php esc_html_e( 'You have not joined a lobby yet.', 'never-alone-core' ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php

		return ob_get_clean();
	}

	private static function render_dashboard_lobby_card( int $post_id, string $role_label ): void {
		$hub_type        = self::get_lobby_hub_type( $post_id );
		$game_name       = self::get_lobby_meta_value( $post_id, '_game_name', 'game_name' );
		$platform        = self::get_lobby_meta_value( $post_id, '_platform', 'platform' );
		$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );
		$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );
		$start_time      = self::get_lobby_meta_value( $post_id, '_start_time', 'start_time' );
		$lobby_status    = self::get_lobby_status( $post_id );
		$hub_label       = self::get_option_label( $hub_type, self::get_hub_type_options() );
		$game_label      = self::get_option_label( $game_name, self::get_game_options() );
		$platform_label  = self::get_option_label( $platform, self::get_platform_options() );
		$status_class    = 'na-lobby-dashboard-card__status--' . sanitize_html_class( strtolower( $lobby_status ) );
		?>
		<article class="na-lobby-dashboard-card">
			<div class="na-lobby-dashboard-card__top">
				<span class="na-lobby-dashboard-card__role"><?php echo esc_html( $role_label ); ?></span>
				<span class="na-lobby-dashboard-card__status <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( self::get_option_label( $lobby_status, self::get_lobby_statuses() ) ); ?></span>
			</div>
			<h3><a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php echo esc_html( get_the_title( $post_id ) ); ?></a></h3>
			<p><?php echo esc_html( $hub_label ?: __( 'Lobby', 'never-alone-core' ) ); ?><?php echo $game_label ? ' / ' . esc_html( $game_label ) : ''; ?></p>
			<div class="na-lobby-dashboard-card__meta">
				<span><?php echo esc_html( $platform_label ?: __( 'Platform TBD', 'never-alone-core' ) ); ?></span>
				<span><?php echo esc_html( self::format_lobby_start_time( $start_time ) ); ?></span>
				<span>
					<?php
					if ( $max_players ) {
						printf(
							esc_html__( '%1$d/%2$d players', 'never-alone-core' ),
							$current_players,
							$max_players
						);
					} else {
						printf(
							esc_html__( '%d players', 'never-alone-core' ),
							$current_players
						);
					}
					?>
				</span>
			</div>
			<a class="na-lobby-dashboard-card__link" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php esc_html_e( 'View Lobby', 'never-alone-core' ); ?></a>
		</article>
		<?php
	}

	public static function render_user_dashboard_shortcode( $atts = array() ): string {
		$atts = is_array( $atts ) ? $atts : array();
		$atts = shortcode_atts(
			array(
				'limit' => 8,
			),
			$atts,
			'na_user_dashboard'
		);

		if ( ! is_user_logged_in() ) {
			ob_start();
			self::render_user_dashboard_styles();
			?>
			<section class="na-user-dashboard na-user-dashboard--logged-out">
				<div class="na-user-dashboard__login">
					<h2><?php esc_html_e( 'Your Never Alone dashboard is waiting.', 'never-alone-core' ); ?></h2>
					<p><?php esc_html_e( 'Log in to view your profile, created lobbies, and joined lobbies.', 'never-alone-core' ); ?></p>
					<a class="na-user-dashboard__button" href="<?php echo esc_url( wp_login_url( self::get_current_page_url() ) ); ?>"><?php esc_html_e( 'Log In', 'never-alone-core' ); ?></a>
				</div>
			</section>
			<?php

			return ob_get_clean();
		}

		$user_id          = get_current_user_id();
		$user             = wp_get_current_user();
		$limit            = max( 1, absint( $atts['limit'] ) );
		$player_xp        = absint( get_user_meta( $user_id, 'na_xp_total', true ) );
		if ( 0 === $player_xp ) {
			$player_xp = absint( get_user_meta( $user_id, 'player_xp', true ) );
			if ( $player_xp > 0 ) {
				update_user_meta( $user_id, 'na_xp_total', $player_xp );
			}
		}
		self::sync_user_rank_level( $user_id );
		$favorite_game    = self::get_user_profile_meta_value( $user_id, array( 'favorite_game', 'player_favorite_game', '_favorite_game' ) );
		$primary_platform = self::get_user_profile_meta_value( $user_id, array( 'primary_platform', 'player_primary_platform', '_primary_platform' ) );
		$favorite_game    = self::get_option_label( $favorite_game, self::get_game_options() );
		$primary_platform = self::get_option_label( $primary_platform, self::get_platform_options() );
		$profile_url      = get_edit_profile_url( $user_id );

		$created_query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'author'         => $user_id,
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);

		$joined_query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => self::get_joined_lobbies_meta_query( $user_id ),
			)
		);

		$dashboard_player_search  = isset( $_GET['dashboard_player_search'] ) ? sanitize_text_field( wp_unslash( $_GET['dashboard_player_search'] ) ) : '';
		$dashboard_player_results = $dashboard_player_search ? self::search_dashboard_player_candidates( $user_id, $dashboard_player_search ) : array();

		ob_start();
		self::render_user_dashboard_styles();
		?>
		<section class="na-user-dashboard">
			<div class="na-user-dashboard__header">
				<div>
					<p class="na-user-dashboard__eyebrow"><?php esc_html_e( 'Never Alone Command Center', 'never-alone-core' ); ?></p>
					<h2><?php esc_html_e( 'Player Dashboard', 'never-alone-core' ); ?></h2>
				</div>
				<div class="na-user-dashboard__xp">
					<span><?php esc_html_e( 'XP', 'never-alone-core' ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( $player_xp ) ); ?></strong>
				</div>
			</div>

			<section class="na-user-dashboard__panel na-user-dashboard__profile">
				<div class="na-user-dashboard__section-heading">
					<h3><?php esc_html_e( 'Profile Summary', 'never-alone-core' ); ?></h3>
				</div>
				<div class="na-user-dashboard__avatar">
					<?php self::render_user_avatar_preview( $user_id ); ?>
				</div>
				<div class="na-user-dashboard__profile-grid">
					<?php self::render_user_dashboard_stat( __( 'Display name', 'never-alone-core' ), $user->display_name ?: $user->user_login ); ?>
					<?php self::render_user_dashboard_stat( __( 'Player XP', 'never-alone-core' ), number_format_i18n( $player_xp ) ); ?>
					<?php self::render_user_dashboard_stat( __( 'Player level', 'never-alone-core' ), (string) self::get_user_level_from_xp( $player_xp ) ); ?>
					<?php self::render_user_dashboard_stat( __( 'Player rank', 'never-alone-core' ), self::get_user_rank_from_xp( $player_xp ) ); ?>
					<?php self::render_user_dashboard_stat( __( 'Favorite game', 'never-alone-core' ), $favorite_game ?: __( 'Not set', 'never-alone-core' ) ); ?>
					<?php self::render_user_dashboard_stat( __( 'Primary platform', 'never-alone-core' ), $primary_platform ?: __( 'Not set', 'never-alone-core' ) ); ?>
				</div>
				<div class="na-user-dashboard__rewards">
					<?php echo self::render_user_rank_progress( $user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo self::render_user_points_wallet( $user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php self::render_next_avatar_unlock_card( $user_id ); ?>
				</div>
				<div class="na-user-dashboard__badges">
					<?php self::render_featured_badge( $user_id ); ?>
					<?php self::render_streamer_tier_badge( $user_id ); ?>
					<?php self::render_user_badges( $user_id, 6 ); ?>
				</div>
			</section>

			<?php echo self::render_platform_invite_card( $user_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<section class="na-user-dashboard__panel na-dashboard-player-search">
				<div class="na-user-dashboard__section-heading">
					<div>
						<h3><?php esc_html_e( 'Find Players', 'never-alone-core' ); ?></h3>
						<p><?php esc_html_e( 'Search by username or display name to add friends, view status, and squad up faster.', 'never-alone-core' ); ?></p>
					</div>
				</div>
				<form class="na-dashboard-player-search__form" method="get">
					<input type="search" name="dashboard_player_search" value="<?php echo esc_attr( $dashboard_player_search ); ?>" placeholder="<?php esc_attr_e( 'Search players...', 'never-alone-core' ); ?>">
					<button class="na-dashboard-player-search__button" type="submit"><?php esc_html_e( 'Find Player', 'never-alone-core' ); ?></button>
				</form>
				<?php if ( $dashboard_player_search ) : ?>
					<div class="na-dashboard-player-search__results">
						<?php if ( $dashboard_player_results ) : ?>
							<?php foreach ( $dashboard_player_results as $player_result ) : ?>
								<?php self::render_dashboard_player_search_card( absint( $player_result->ID ), $user_id ); ?>
							<?php endforeach; ?>
						<?php else : ?>
							<p class="na-dashboard-player-search__empty"><?php esc_html_e( 'No players found. Try a different username or display name.', 'never-alone-core' ); ?></p>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</section>

			<div class="na-user-dashboard__grid">
				<section class="na-user-dashboard__panel">
					<div class="na-user-dashboard__section-heading">
						<h3><?php esc_html_e( 'My Created Lobbies', 'never-alone-core' ); ?></h3>
						<span><?php echo esc_html( number_format_i18n( $created_query->found_posts ) ); ?></span>
					</div>
					<div class="na-user-dashboard__cards">
						<?php if ( $created_query->have_posts() ) : ?>
							<?php while ( $created_query->have_posts() ) : ?>
								<?php $created_query->the_post(); ?>
								<?php self::render_user_dashboard_lobby_card( get_the_ID(), true ); ?>
							<?php endwhile; ?>
							<?php wp_reset_postdata(); ?>
						<?php else : ?>
							<p class="na-user-dashboard__empty"><?php esc_html_e( 'You have not created any lobbies yet.', 'never-alone-core' ); ?></p>
						<?php endif; ?>
					</div>
				</section>

				<section class="na-user-dashboard__panel">
					<div class="na-user-dashboard__section-heading">
						<h3><?php esc_html_e( 'Lobbies I Joined', 'never-alone-core' ); ?></h3>
						<span><?php echo esc_html( number_format_i18n( $joined_query->found_posts ) ); ?></span>
					</div>
					<div class="na-user-dashboard__cards">
						<?php if ( $joined_query->have_posts() ) : ?>
							<?php while ( $joined_query->have_posts() ) : ?>
								<?php $joined_query->the_post(); ?>
								<?php self::render_user_dashboard_lobby_card( get_the_ID(), false ); ?>
							<?php endwhile; ?>
							<?php wp_reset_postdata(); ?>
						<?php else : ?>
							<p class="na-user-dashboard__empty"><?php esc_html_e( 'You have not joined any lobbies yet.', 'never-alone-core' ); ?></p>
						<?php endif; ?>
					</div>
				</section>
			</div>

			<section class="na-user-dashboard__panel na-user-dashboard__actions">
				<div class="na-user-dashboard__section-heading">
					<h3><?php esc_html_e( 'Quick Actions', 'never-alone-core' ); ?></h3>
				</div>
				<div class="na-user-dashboard__action-grid">
					<a class="na-user-dashboard__button" href="<?php echo esc_url( home_url( '/vr-lobby-hub' ) ); ?>"><?php esc_html_e( 'Create VR Lobby', 'never-alone-core' ); ?></a>
					<a class="na-user-dashboard__button" href="<?php echo esc_url( home_url( '/cross-platform-lobby-hub' ) ); ?>"><?php esc_html_e( 'Create Cross-Platform Lobby', 'never-alone-core' ); ?></a>
					<a class="na-user-dashboard__button na-user-dashboard__button--secondary" href="<?php echo esc_url( home_url( '/vr-lobby-hub' ) ); ?>"><?php esc_html_e( 'Browse Open Lobbies', 'never-alone-core' ); ?></a>
					<a class="na-user-dashboard__button na-user-dashboard__button--secondary" href="<?php echo esc_url( $profile_url ); ?>"><?php esc_html_e( 'Edit Profile', 'never-alone-core' ); ?></a>
				</div>
			</section>
		</section>
		<?php

		return ob_get_clean();
	}

	private static function search_dashboard_player_candidates( int $user_id, string $search ): array {
		return get_users(
			array(
				'exclude'        => array( $user_id ),
				'number'         => 8,
				'search'         => '*' . esc_attr( $search ) . '*',
				'search_columns' => array( 'user_login', 'display_name' ),
				'fields'         => array( 'ID', 'display_name', 'user_login' ),
			)
		);
	}

	private static function render_dashboard_player_search_card( int $profile_user_id, int $viewer_user_id ): void {
		$user = get_user_by( 'id', $profile_user_id );

		if ( ! $user ) {
			return;
		}

		$current_game = self::sanitize_match_select_field( get_user_meta( $profile_user_id, 'na_current_game', true ), self::get_game_options() );
		$request_sent = self::has_pending_friend_request( $viewer_user_id, $profile_user_id ) || in_array( $profile_user_id, self::get_outgoing_friend_requests( $viewer_user_id ), true );
		$request_waiting = self::has_pending_friend_request( $profile_user_id, $viewer_user_id ) || in_array( $profile_user_id, self::get_incoming_friend_requests( $viewer_user_id ), true );
		?>
		<article class="na-dashboard-player-search__card">
			<?php if ( method_exists( __CLASS__, 'render_user_avatar_preview' ) ) : ?>
				<?php self::render_user_avatar_preview( $profile_user_id ); ?>
			<?php endif; ?>
			<div class="na-dashboard-player-search__meta">
				<?php if ( method_exists( __CLASS__, 'render_player_status_chip' ) ) : ?>
					<?php self::render_player_status_chip( $profile_user_id ); ?>
				<?php endif; ?>
				<?php if ( $current_game ) : ?>
					<p><?php echo esc_html( self::get_option_label( $current_game, self::get_game_options() ) ); ?></p>
				<?php endif; ?>
			</div>
			<div class="na-dashboard-player-search__actions">
				<?php if ( self::are_users_friends( $viewer_user_id, $profile_user_id ) ) : ?>
					<span class="na-dashboard-player-search__state"><?php esc_html_e( 'Already Friends', 'never-alone-core' ); ?></span>
				<?php elseif ( $request_sent ) : ?>
					<span class="na-dashboard-player-search__state"><?php esc_html_e( 'Request Sent', 'never-alone-core' ); ?></span>
				<?php elseif ( $request_waiting ) : ?>
					<span class="na-dashboard-player-search__state"><?php esc_html_e( 'Respond to Request', 'never-alone-core' ); ?></span>
					<?php self::render_dashboard_friend_action_button( 'accept_friend_request', $profile_user_id, __( 'Accept', 'never-alone-core' ) ); ?>
					<?php self::render_dashboard_friend_action_button( 'decline_friend_request', $profile_user_id, __( 'Decline', 'never-alone-core' ), true ); ?>
				<?php else : ?>
					<?php self::render_dashboard_friend_action_button( 'send_friend_request', $profile_user_id, __( 'Add Friend', 'never-alone-core' ) ); ?>
				<?php endif; ?>
			</div>
		</article>
		<?php
	}

	private static function render_dashboard_friend_action_button( string $action, int $target_user_id, string $label, bool $secondary = false ): void {
		$classes = $secondary ? 'na-dashboard-player-search__button na-dashboard-player-search__button--secondary' : 'na-dashboard-player-search__button';
		?>
		<form method="post">
			<?php wp_nonce_field( 'na_friend_action', 'na_friend_nonce' ); ?>
			<input type="hidden" name="na_friend_action" value="<?php echo esc_attr( $action ); ?>">
			<input type="hidden" name="na_friend_user_id" value="<?php echo esc_attr( $target_user_id ); ?>">
			<button class="<?php echo esc_attr( $classes ); ?>" type="submit"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}

	private static function render_next_avatar_unlock_card( int $user_id ): void {
		$next_unlock = self::get_next_avatar_unlock_for_user( $user_id );

		if ( ! $next_unlock ) {
			return;
		}
		?>
		<div class="na-next-avatar-unlock">
			<strong class="na-next-avatar-unlock-title"><?php esc_html_e( 'Avatar Path', 'never-alone-core' ); ?></strong>
			<p class="na-next-avatar-unlock-meta">
				<?php
				if ( ! empty( $next_unlock['complete'] ) ) {
					esc_html_e( 'Legendary avatar path complete.', 'never-alone-core' );
				} else {
					printf(
						esc_html__( 'Next avatar unlock: %1$s at Level %2$d', 'never-alone-core' ),
						esc_html( $next_unlock['avatar_label'] ),
						absint( $next_unlock['required_level'] )
					);
				}
				?>
			</p>
		</div>
		<?php
	}

	private static function render_user_dashboard_lobby_card( int $post_id, bool $show_edit_button ): void {
		$hub_type        = self::get_lobby_hub_type( $post_id );
		$game_name       = self::get_lobby_meta_value( $post_id, '_game_name', 'game_name' );
		$platform        = self::get_lobby_meta_value( $post_id, '_platform', 'platform' );
		$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );
		$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );
		$start_time      = self::get_lobby_meta_value( $post_id, '_start_time', 'start_time' );
		$lobby_status    = self::get_lobby_status( $post_id );
		$hub_label       = self::get_option_label( $hub_type, self::get_hub_type_options() );
		$game_label      = self::get_option_label( $game_name, self::get_game_options() );
		$platform_label  = self::get_option_label( $platform, self::get_platform_options() );
		$status_label    = self::get_option_label( $lobby_status, self::get_lobby_statuses() );
		$status_class    = 'na-user-dashboard-lobby__status--' . sanitize_html_class( strtolower( $lobby_status ) );
		$edit_url = self::current_user_can_manage_lobby( $post_id ) ? add_query_arg( 'lobby_id', absint( $post_id ), home_url( '/edit-lobby/' ) ) : '';
		?>
		<article class="na-user-dashboard-lobby">
			<div class="na-user-dashboard-lobby__top">
				<h4><?php echo esc_html( get_the_title( $post_id ) ); ?></h4>
				<span class="na-user-dashboard-lobby__status <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_label ); ?></span>
			</div>
			<dl class="na-user-dashboard-lobby__details">
				<div>
					<dt><?php esc_html_e( 'Hub type', 'never-alone-core' ); ?></dt>
					<dd><?php echo esc_html( $hub_label ?: __( 'Not set', 'never-alone-core' ) ); ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Game name', 'never-alone-core' ); ?></dt>
					<dd><?php echo esc_html( $game_label ?: __( 'Not set', 'never-alone-core' ) ); ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Platform', 'never-alone-core' ); ?></dt>
					<dd><?php echo esc_html( $platform_label ?: __( 'Not set', 'never-alone-core' ) ); ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Lobby status', 'never-alone-core' ); ?></dt>
					<dd><?php echo esc_html( $status_label ); ?></dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Players', 'never-alone-core' ); ?></dt>
					<dd>
						<?php
						if ( $max_players ) {
							printf(
								esc_html__( '%1$d / %2$d', 'never-alone-core' ),
								$current_players,
								$max_players
							);
						} else {
							echo esc_html( $current_players );
						}
						?>
					</dd>
				</div>
				<div>
					<dt><?php esc_html_e( 'Start time', 'never-alone-core' ); ?></dt>
					<dd><?php echo esc_html( self::format_lobby_start_time( $start_time ) ); ?></dd>
				</div>
			</dl>
			<div class="na-user-dashboard-lobby__buttons">
				<a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>"><?php esc_html_e( 'View', 'never-alone-core' ); ?></a>
				<?php if ( $show_edit_button && $edit_url ) : ?>
					<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'never-alone-core' ); ?></a>
				<?php endif; ?>
			</div>
		</article>
		<?php
	}

	private static function render_user_dashboard_stat( string $label, string $value ): void {
		?>
		<div class="na-user-dashboard__stat">
			<span><?php echo esc_html( $label ); ?></span>
			<strong><?php echo esc_html( $value ); ?></strong>
		</div>
		<?php
	}

	public static function render_match_profile_form_shortcode( $atts = array() ): string {
		unset( $atts );

		ob_start();
		self::render_match_profile_styles();
		?>
		<div class="na-match-profile">
			<?php if ( ! is_user_logged_in() ) : ?>
				<div class="na-match-profile__notice">
					<p><?php esc_html_e( 'Please log in to build your matchmaking profile.', 'never-alone-core' ); ?></p>
					<a class="na-match-profile__button" href="<?php echo esc_url( wp_login_url( self::get_current_page_url() ) ); ?>"><?php esc_html_e( 'Log In', 'never-alone-core' ); ?></a>
				</div>
			<?php else : ?>
				<?php
				$user_id            = get_current_user_id();
				$game_collection    = self::sanitize_match_array_field( get_user_meta( $user_id, 'na_game_collection', true ), self::get_match_game_options() );
				$platforms          = self::sanitize_match_array_field( get_user_meta( $user_id, 'na_platforms', true ), self::get_match_platform_options() );
				$play_styles        = self::sanitize_match_array_field( get_user_meta( $user_id, 'na_play_styles', true ), self::get_match_play_style_options() );
				$availability       = self::sanitize_match_array_field( get_user_meta( $user_id, 'na_availability', true ), self::get_match_availability_options() );
				$skill_level        = self::get_saved_match_select_value( $user_id, 'na_skill_level', self::get_match_skill_options() );
				$region             = self::get_saved_match_select_value( $user_id, 'na_region', self::get_match_region_options() );
				$voice_preference   = self::get_saved_match_select_value( $user_id, 'na_voice_preference', self::get_match_voice_options() );
				$age_group          = self::get_saved_match_age_group( $user_id );
				$language_preference = self::get_saved_match_language_preference( $user_id );
				$preferred_mode     = self::get_saved_match_select_value( $user_id, 'na_match_preferred_mode', self::get_match_preferred_mode_options() );
				$lobby_vibe         = self::get_saved_match_select_value( $user_id, 'na_match_lobby_vibe', self::get_match_lobby_vibe_options() );
				$friend_preference  = self::get_saved_match_select_value( $user_id, 'na_friend_request_preference', self::get_friend_request_preference_options() );
				$contact_visibility = self::get_saved_match_select_value( $user_id, 'na_contact_visibility', self::get_contact_visibility_options() );
				?>

				<?php if ( isset( $_GET['match_profile_saved'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['match_profile_saved'] ) ) ) : ?>
					<p class="na-match-profile__success"><?php esc_html_e( 'Your matchmaking profile has been saved.', 'never-alone-core' ); ?></p>
				<?php endif; ?>

				<p class="na-match-profile__note"><?php esc_html_e( 'Update your games, platforms, comfort settings, and IDs so Never Alone can recommend better squads.', 'never-alone-core' ); ?></p>

				<form class="na-match-form" method="post">
					<?php wp_nonce_field( 'na_match_profile_form', 'na_match_profile_nonce' ); ?>
					<input type="hidden" name="na_match_profile_action" value="save_match_profile">

					<section class="na-match-section">
						<div class="na-match-section__header">
							<h3 class="na-match-section__title"><?php esc_html_e( 'What You Play', 'never-alone-core' ); ?></h3>
						</div>
						<div class="na-match-grid na-match-grid--three">
							<?php self::render_match_checkbox_field( 'na_game_collection', __( 'Game Collection', 'never-alone-core' ), self::get_match_game_options(), $game_collection ); ?>
							<?php self::render_match_checkbox_field( 'na_platforms', __( 'Platforms', 'never-alone-core' ), self::get_match_platform_options(), $platforms ); ?>
							<?php self::render_match_checkbox_field( 'na_play_styles', __( 'Play Styles', 'never-alone-core' ), self::get_match_play_style_options(), $play_styles ); ?>
						</div>
					</section>

					<section class="na-match-section">
						<div class="na-match-section__header">
							<h3 class="na-match-section__title"><?php esc_html_e( 'Match Preferences', 'never-alone-core' ); ?></h3>
						</div>
						<div class="na-match-grid na-match-grid--preferences">
							<?php self::render_match_select_field( 'na_skill_level', __( 'Skill Level', 'never-alone-core' ), self::get_match_skill_options(), $skill_level ); ?>
							<?php self::render_match_select_field( 'na_region', __( 'Region', 'never-alone-core' ), self::get_match_region_options(), $region ); ?>
							<?php self::render_match_select_field( 'na_voice_preference', __( 'Voice Preference', 'never-alone-core' ), self::get_match_voice_options(), $voice_preference ); ?>
							<?php self::render_match_select_field( 'na_match_age_group', __( 'Age Group', 'never-alone-core' ), self::get_match_age_group_options(), $age_group ); ?>
							<?php self::render_match_select_field( 'na_match_language_preference', __( 'Comms Preference', 'never-alone-core' ), self::get_match_language_preference_options(), $language_preference, 'under_18' === $age_group ? array( 'adult_uncensored' ) : array() ); ?>
							<?php self::render_match_select_field( 'na_match_preferred_mode', __( 'Preferred Mode', 'never-alone-core' ), self::get_match_preferred_mode_options(), $preferred_mode ); ?>
							<?php self::render_match_select_field( 'na_match_lobby_vibe', __( 'Lobby Vibe', 'never-alone-core' ), self::get_match_lobby_vibe_options(), $lobby_vibe ); ?>
						</div>
					</section>

					<section class="na-match-section">
						<div class="na-match-section__header">
							<h3 class="na-match-section__title"><?php esc_html_e( 'Availability', 'never-alone-core' ); ?></h3>
						</div>
						<div class="na-match-grid na-match-grid--availability">
							<?php self::render_match_checkbox_cards( 'na_availability', __( 'Availability', 'never-alone-core' ), self::get_match_availability_options(), $availability ); ?>
						</div>
					</section>

					<section class="na-match-section">
						<div class="na-match-section__header">
							<h3 class="na-match-section__title"><?php esc_html_e( 'Friend & Contact Settings', 'never-alone-core' ); ?></h3>
						</div>
						<div class="na-match-grid na-match-grid--contact">
							<?php self::render_match_select_field( 'na_friend_request_preference', __( 'Friend Request Preference', 'never-alone-core' ), self::get_friend_request_preference_options(), $friend_preference ); ?>
							<?php self::render_match_select_field( 'na_contact_visibility', __( 'Contact Visibility', 'never-alone-core' ), self::get_contact_visibility_options(), $contact_visibility ); ?>
						</div>
					</section>

					<section class="na-match-section">
						<div class="na-match-section__header">
							<h3 class="na-match-section__title"><?php esc_html_e( 'Gamertags & Platform IDs', 'never-alone-core' ); ?></h3>
							<p class="na-match-section__description"><?php esc_html_e( 'Add the platform IDs you want matched players to use when sending friend requests.', 'never-alone-core' ); ?></p>
						</div>
						<div class="na-match-grid na-match-grid--gamertags">
							<?php foreach ( self::get_gamertag_field_labels() as $field_key => $field_label ) : ?>
								<?php self::render_match_text_field( $field_key, $field_label, get_user_meta( $user_id, $field_key, true ) ); ?>
							<?php endforeach; ?>
						</div>
					</section>

					<div class="na-match-save-row">
						<button class="na-match-profile__button" type="submit"><?php esc_html_e( 'Save Match Profile', 'never-alone-core' ); ?></button>
					</div>
				</form>
				<script>
					(function () {
						var ageField = document.getElementById('na_match_age_group');
						var commsField = document.getElementById('na_match_language_preference');

						if (!ageField || !commsField) {
							return;
						}

						function updateCommsOptions() {
							var adultOption = commsField.querySelector('option[value="adult_uncensored"]');

							if (!adultOption) {
								return;
							}

							adultOption.disabled = ageField.value === 'under_18';

							if (adultOption.disabled && commsField.value === 'adult_uncensored') {
								commsField.value = 'casual';
							}
						}

						ageField.addEventListener('change', updateCommsOptions);
						updateCommsOptions();
					}());
				</script>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	public static function handle_match_profile_form(): void {
		$form_action = isset( $_POST['na_match_profile_action'] ) ? sanitize_text_field( wp_unslash( $_POST['na_match_profile_action'] ) ) : '';

		if ( 'save_match_profile' !== $form_action ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			return;
		}

		if (
			! isset( $_POST['na_match_profile_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['na_match_profile_nonce'] ) ), 'na_match_profile_form' )
		) {
			return;
		}

		$user_id = get_current_user_id();

		update_user_meta(
			$user_id,
			'na_game_collection',
			self::sanitize_match_array_field( isset( $_POST['na_game_collection'] ) ? wp_unslash( $_POST['na_game_collection'] ) : array(), self::get_match_game_options() )
		);
		update_user_meta(
			$user_id,
			'na_platforms',
			self::sanitize_match_array_field( isset( $_POST['na_platforms'] ) ? wp_unslash( $_POST['na_platforms'] ) : array(), self::get_match_platform_options() )
		);
		update_user_meta(
			$user_id,
			'na_play_styles',
			self::sanitize_match_array_field( isset( $_POST['na_play_styles'] ) ? wp_unslash( $_POST['na_play_styles'] ) : array(), self::get_match_play_style_options() )
		);
		update_user_meta(
			$user_id,
			'na_availability',
			self::sanitize_match_array_field( isset( $_POST['na_availability'] ) ? wp_unslash( $_POST['na_availability'] ) : array(), self::get_match_availability_options() )
		);

		update_user_meta( $user_id, 'na_skill_level', self::sanitize_match_select_field( $_POST['na_skill_level'] ?? '', self::get_match_skill_options() ) );
		update_user_meta( $user_id, 'na_region', self::sanitize_match_select_field( $_POST['na_region'] ?? '', self::get_match_region_options() ) );
		update_user_meta( $user_id, 'na_voice_preference', self::sanitize_match_select_field( $_POST['na_voice_preference'] ?? '', self::get_match_voice_options() ) );
		$age_group = self::sanitize_match_select_field( $_POST['na_match_age_group'] ?? '', self::get_match_age_group_options() ) ?: 'prefer_not_to_say';
		$language_preference = self::normalize_match_language_preference_for_age(
			self::sanitize_match_select_field( $_POST['na_match_language_preference'] ?? '', self::get_match_language_preference_options() ) ?: 'casual',
			$age_group
		);
		update_user_meta( $user_id, 'na_match_age_group', $age_group );
		update_user_meta( $user_id, 'na_match_language_preference', $language_preference );
		update_user_meta( $user_id, 'na_match_preferred_mode', self::sanitize_match_select_field( $_POST['na_match_preferred_mode'] ?? '', self::get_match_preferred_mode_options() ) );
		update_user_meta( $user_id, 'na_match_lobby_vibe', self::sanitize_match_select_field( $_POST['na_match_lobby_vibe'] ?? '', self::get_match_lobby_vibe_options() ) );
		update_user_meta( $user_id, 'na_friend_request_preference', self::sanitize_match_select_field( $_POST['na_friend_request_preference'] ?? '', self::get_friend_request_preference_options() ) );
		update_user_meta( $user_id, 'na_contact_visibility', self::sanitize_match_select_field( $_POST['na_contact_visibility'] ?? '', self::get_contact_visibility_options() ) );

		foreach ( self::get_gamertag_field_labels() as $field_key => $field_label ) {
			unset( $field_label );

			$value = isset( $_POST[ $field_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field_key ] ) ) : '';
			update_user_meta( $user_id, $field_key, $value );
		}

		self::maybe_award_referral_profile_completed( $user_id );

		$redirect_url = wp_get_referer() ?: self::get_current_page_url();
		$redirect_url = remove_query_arg( 'match_profile_saved', $redirect_url );
		$redirect_url = add_query_arg( 'match_profile_saved', '1', $redirect_url );

		wp_safe_redirect( esc_url_raw( $redirect_url ) );
		exit;
	}

	public static function render_avatar_editor_shortcode( $atts = array() ): string {
		unset( $atts );

		ob_start();
		self::render_avatar_styles();
		?>
		<div class="na-avatar-editor">
			<?php if ( ! is_user_logged_in() ) : ?>
				<p class="na-avatar-editor__notice"><?php esc_html_e( 'Please log in to customize your avatar.', 'never-alone-core' ); ?></p>
			<?php else : ?>
				<?php $user_id = get_current_user_id(); ?>
				<?php
				self::sync_user_rank_level( $user_id );
				$avatar_presets     = self::get_avatar_presets();
				$unlocked_presets   = self::get_user_unlocked_avatar_presets( $user_id );
				$current_avatar_key = self::get_safe_user_avatar_preset_key( $user_id, true );
				$locked_presets     = array_diff_key( $avatar_presets, $unlocked_presets );
				?>
				<?php if ( isset( $_GET['avatar_saved'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['avatar_saved'] ) ) ) : ?>
					<p class="na-avatar-editor__success"><?php esc_html_e( 'Your avatar has been saved.', 'never-alone-core' ); ?></p>
				<?php endif; ?>

				<div class="na-avatar-editor__intro">
					<h2 class="na-avatar-editor__title"><?php esc_html_e( 'Build Your Player Identity', 'never-alone-core' ); ?></h2>
					<p class="na-avatar-editor__subtitle"><?php esc_html_e( 'Customize how you appear across lobbies, matchmaking, leaderboards, and squads.', 'never-alone-core' ); ?></p>
				</div>

				<div class="na-avatar-editor__preview">
					<?php self::render_user_avatar_preview( $user_id ); ?>
				</div>

				<form class="na-avatar-editor__form" method="post">
	<?php wp_nonce_field( 'na_avatar_editor_form', 'na_avatar_editor_nonce' ); ?>
	<input type="hidden" name="na_avatar_editor_action" value="save_avatar">

	<div class="na-avatar-editor__image-section">
		<h3><?php esc_html_e( 'Choose Your Avatar', 'never-alone-core' ); ?></h3>
		<p><?php esc_html_e( 'Pick the visual identity that will appear on your profile, matches, lobbies, and leaderboards.', 'never-alone-core' ); ?></p>

		<h4 class="na-avatar-editor-section-title"><?php esc_html_e( 'Unlocked Avatars', 'never-alone-core' ); ?></h4>
		<div class="na-avatar-unlock-grid">
			<?php foreach ( $unlocked_presets as $value => $option ) : ?>
				<label class="na-avatar-unlock-card is-unlocked <?php echo $current_avatar_key === $value ? 'is-selected' : ''; ?>">
					<input
						type="radio"
						name="na_avatar_image"
						value="<?php echo esc_attr( $value ); ?>"
						<?php checked( $current_avatar_key, $value ); ?>
					>

					<img
						class="na-avatar-unlock-image"
						src="<?php echo esc_url( self::get_avatar_preset_url( $option['filename'] ) ); ?>"
						alt="<?php echo esc_attr( $option['label'] ); ?>"
					>

					<span class="na-avatar-unlock-meta">
						<strong class="na-avatar-unlock-label"><?php echo esc_html( $option['label'] ); ?></strong>
						<span class="na-avatar-unlock-rarity"><?php echo esc_html( ucfirst( $option['rarity'] ) ); ?> / <?php echo esc_html( ucfirst( $option['group'] ) ); ?></span>
						<span class="na-avatar-unlock-requirement"><?php echo esc_html( self::get_avatar_unlock_requirement_label( $option ) ); ?></span>
					</span>
				</label>
			<?php endforeach; ?>
		</div>

		<?php if ( $locked_presets ) : ?>
			<h4 class="na-avatar-editor-section-title"><?php esc_html_e( 'Locked Avatars', 'never-alone-core' ); ?></h4>
			<div class="na-avatar-unlock-grid">
				<?php foreach ( $locked_presets as $value => $option ) : ?>
					<label class="na-avatar-unlock-card is-locked">
						<input type="radio" name="na_avatar_image_locked" value="<?php echo esc_attr( $value ); ?>" disabled>
						<?php if ( self::avatar_preset_file_exists( $option['filename'] ) ) : ?>
							<img
								class="na-avatar-unlock-image"
								src="<?php echo esc_url( self::get_avatar_preset_url( $option['filename'] ) ); ?>"
								alt="<?php echo esc_attr( $option['label'] ); ?>"
							>
						<?php else : ?>
							<span class="na-avatar-unlock-image na-avatar-unlock-image--missing"><?php esc_html_e( 'Coming Soon', 'never-alone-core' ); ?></span>
						<?php endif; ?>
						<span class="na-avatar-locked-overlay"><?php esc_html_e( 'Locked', 'never-alone-core' ); ?></span>
						<span class="na-avatar-unlock-meta">
							<strong class="na-avatar-unlock-label"><?php echo esc_html( $option['label'] ); ?></strong>
							<span class="na-avatar-unlock-rarity"><?php echo esc_html( ucfirst( $option['rarity'] ) ); ?> / <?php echo esc_html( ucfirst( $option['group'] ) ); ?></span>
							<span class="na-avatar-unlock-requirement"><?php echo esc_html( self::get_avatar_unlock_requirement_label( $option ) ); ?></span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>

	<?php self::render_avatar_select_field( 'na_avatar_base', __( 'Avatar Base', 'never-alone-core' ), self::get_avatar_base_options(), $user_id ); ?>
					<?php self::render_avatar_select_field( 'na_avatar_color', __( 'Avatar Color', 'never-alone-core' ), self::get_avatar_color_options(), $user_id ); ?>
					<?php self::render_avatar_select_field( 'na_avatar_style', __( 'Avatar Style', 'never-alone-core' ), self::get_avatar_style_options(), $user_id ); ?>
					<?php self::render_avatar_select_field( 'na_avatar_accessory', __( 'Accessory', 'never-alone-core' ), self::get_avatar_accessory_options(), $user_id ); ?>
					<?php self::render_avatar_select_field( 'na_avatar_badge', __( 'Badge', 'never-alone-core' ), self::get_avatar_badge_options(), $user_id ); ?>
					<?php self::render_avatar_select_field( 'na_avatar_background', __( 'Background', 'never-alone-core' ), self::get_avatar_background_options(), $user_id ); ?>

					<div class="na-avatar-editor__actions">
						<button type="submit"><?php esc_html_e( 'Save Avatar', 'never-alone-core' ); ?></button>
						<button class="na-avatar-editor__randomize" type="button"><?php esc_html_e( 'Randomize Avatar', 'never-alone-core' ); ?></button>
					</div>
				</form>
				<?php self::render_avatar_editor_script(); ?>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	public static function handle_avatar_editor_form(): void {
		$form_action = isset( $_POST['na_avatar_editor_action'] ) ? sanitize_text_field( wp_unslash( $_POST['na_avatar_editor_action'] ) ) : '';

		if ( 'save_avatar' !== $form_action || ! is_user_logged_in() ) {
			return;
		}

		if (
			! isset( $_POST['na_avatar_editor_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['na_avatar_editor_nonce'] ) ), 'na_avatar_editor_form' )
		) {
			return;
		}

		$user_id = get_current_user_id();
		$fields  = array(
			'na_avatar_base'       => self::get_avatar_base_options(),
			'na_avatar_color'      => self::get_avatar_color_options(),
			'na_avatar_style'      => self::get_avatar_style_options(),
			'na_avatar_accessory'  => self::get_avatar_accessory_options(),
			'na_avatar_badge'      => self::get_avatar_badge_options(),
			'na_avatar_background' => self::get_avatar_background_options(),
		);

		foreach ( $fields as $meta_key => $options ) {
			$value = isset( $_POST[ $meta_key ] ) ? wp_unslash( $_POST[ $meta_key ] ) : '';
			update_user_meta( $user_id, $meta_key, self::sanitize_match_select_field( $value, $options ) );
		}

		$avatar_image = isset( $_POST['na_avatar_image'] )
			? self::get_avatar_preset_key_from_stored_value( wp_unslash( $_POST['na_avatar_image'] ) )
			: 'explorer';

		if ( ! self::user_can_use_avatar_preset( $user_id, $avatar_image ) ) {
			$avatar_image = self::get_safe_user_avatar_preset_key( $user_id, false );
		}

		$presets = self::get_avatar_presets();
		if ( ! isset( $presets[ $avatar_image ] ) || ! self::avatar_preset_file_exists( $presets[ $avatar_image ]['filename'] ) ) {
			$avatar_image = 'explorer';
		}

		update_user_meta( $user_id, 'na_avatar_image', $avatar_image );
		$redirect_url = wp_get_referer() ?: self::get_current_page_url();
		$redirect_url = remove_query_arg( 'avatar_saved', $redirect_url );
		$redirect_url = add_query_arg( 'avatar_saved', '1', $redirect_url );

		wp_safe_redirect( esc_url_raw( $redirect_url ) );
		exit;
	}

	public static function render_player_status_panel_shortcode( $atts = array() ): string {
		unset( $atts );

		ob_start();
		self::render_avatar_styles();
		self::render_player_status_panel_styles();
		?>
		<div class="na-player-status-panel">
			<?php if ( ! is_user_logged_in() ) : ?>
				<p class="na-player-status-panel__notice"><?php esc_html_e( 'Please log in to update your player status.', 'never-alone-core' ); ?></p>
			<?php else : ?>
				<?php
				$user_id          = get_current_user_id();
				$current_status   = self::get_user_player_status( $user_id );
				$ready_to_invite  = self::get_user_ready_to_invite( $user_id );
				$current_game     = self::sanitize_match_select_field( get_user_meta( $user_id, 'na_current_game', true ), self::get_game_options() );
				$current_lobby_id = absint( get_user_meta( $user_id, 'na_current_lobby_id', true ) );
				$lobbies          = self::get_user_available_lobbies_for_status( $user_id );
				?>

				<?php if ( isset( $_GET['status_saved'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['status_saved'] ) ) ) : ?>
					<p class="na-player-status-panel__success"><?php esc_html_e( 'Your player status has been saved.', 'never-alone-core' ); ?></p>
				<?php endif; ?>

				<div class="na-player-status-panel__preview">
					<div>
						<span class="na-player-status-panel__eyebrow"><?php esc_html_e( 'Current Status', 'never-alone-core' ); ?></span>
						<?php self::render_player_status_chip( $user_id ); ?>
					</div>
					<?php if ( $current_game ) : ?>
						<span><?php echo esc_html( self::get_option_label( $current_game, self::get_game_options() ) ); ?></span>
					<?php endif; ?>
				</div>

				<form class="na-player-status-panel__form" method="post">
					<?php wp_nonce_field( 'na_player_status_form', 'na_player_status_nonce' ); ?>
					<input type="hidden" name="na_player_status_action" value="save_status">

					<label>
						<span><?php esc_html_e( 'Player Status', 'never-alone-core' ); ?></span>
						<select name="na_player_status">
							<?php foreach ( self::get_player_status_options() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_status, $value ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>

					<label class="na-player-status-panel__checkbox">
						<input type="checkbox" name="na_ready_to_invite" value="1" <?php checked( $ready_to_invite ); ?>>
						<span><?php esc_html_e( 'Ready to be invited', 'never-alone-core' ); ?></span>
					</label>

					<label>
						<span><?php esc_html_e( 'Current Game', 'never-alone-core' ); ?></span>
						<select name="na_current_game">
							<option value=""><?php esc_html_e( 'No game selected', 'never-alone-core' ); ?></option>
							<?php foreach ( self::get_game_options() as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current_game, $value ); ?>>
									<?php echo esc_html( $label ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>

					<?php if ( $lobbies ) : ?>
						<label>
							<span><?php esc_html_e( 'Current Lobby', 'never-alone-core' ); ?></span>
							<select name="na_current_lobby_id">
								<option value="0"><?php esc_html_e( 'No lobby selected', 'never-alone-core' ); ?></option>
								<?php foreach ( $lobbies as $lobby_id ) : ?>
									<option value="<?php echo esc_attr( $lobby_id ); ?>" <?php selected( $current_lobby_id, $lobby_id ); ?>>
										<?php echo esc_html( get_the_title( $lobby_id ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</label>
					<?php endif; ?>

					<button type="submit"><?php esc_html_e( 'Save Status', 'never-alone-core' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	public static function handle_player_status_form(): void {
		$form_action = isset( $_POST['na_player_status_action'] ) ? sanitize_text_field( wp_unslash( $_POST['na_player_status_action'] ) ) : '';

		if ( 'save_status' !== $form_action || ! is_user_logged_in() ) {
			return;
		}

		if (
			! isset( $_POST['na_player_status_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['na_player_status_nonce'] ) ), 'na_player_status_form' )
		) {
			return;
		}

		$user_id          = get_current_user_id();
		$status           = isset( $_POST['na_player_status'] ) ? wp_unslash( $_POST['na_player_status'] ) : '';
		$ready_to_invite  = isset( $_POST['na_ready_to_invite'] ) ? '1' : '0';
		$current_game     = isset( $_POST['na_current_game'] ) ? wp_unslash( $_POST['na_current_game'] ) : '';
		$current_lobby_id = isset( $_POST['na_current_lobby_id'] ) ? absint( wp_unslash( $_POST['na_current_lobby_id'] ) ) : 0;
		$allowed_lobbies  = self::get_user_available_lobbies_for_status( $user_id );

		if ( $current_lobby_id && ! in_array( $current_lobby_id, $allowed_lobbies, true ) ) {
			$current_lobby_id = 0;
		}

		$saved_status = self::sanitize_match_select_field( $status, self::get_player_status_options() ) ?: 'offline';
		$saved_game   = self::sanitize_match_select_field( $current_game, self::get_game_options() );

		update_user_meta( $user_id, 'na_player_status', $saved_status );
		update_user_meta( $user_id, 'na_ready_to_invite', $ready_to_invite );
		update_user_meta( $user_id, 'na_current_game', $saved_game );
		update_user_meta( $user_id, 'na_current_lobby_id', $current_lobby_id );
		update_user_meta( $user_id, 'na_status_updated_at', current_time( 'mysql' ) );

		self::notify_friends_about_ready_status( $user_id, $saved_status, $saved_game );
		self::maybe_send_ready_status_discord_alert( $user_id, $saved_status, $saved_game );

		$redirect_url = wp_get_referer() ?: self::get_current_page_url();
		$redirect_url = remove_query_arg( 'status_saved', $redirect_url );
		$redirect_url = add_query_arg( 'status_saved', '1', $redirect_url );

		wp_safe_redirect( esc_url_raw( $redirect_url ) );
		exit;
	}

	public static function render_friend_system_shortcode( $atts = array() ): string {
		unset( $atts );

		ob_start();
		self::render_avatar_styles();
		self::render_friend_system_styles();
		?>
		<div class="na-friends">
			<?php if ( ! is_user_logged_in() ) : ?>
				<p class="na-friends__notice"><?php esc_html_e( 'Please log in to manage friends.', 'never-alone-core' ); ?></p>
			<?php else : ?>
				<?php
				$user_id   = get_current_user_id();
				$search    = isset( $_GET['na_friend_search'] ) ? sanitize_text_field( wp_unslash( $_GET['na_friend_search'] ) ) : '';
				$results   = $search ? self::search_friend_candidates( $user_id, $search ) : array();
				$incoming  = self::get_incoming_friend_requests( $user_id );
				$outgoing  = self::get_outgoing_friend_requests( $user_id );
				$friends   = self::get_user_friends( $user_id );
				?>
				<form class="na-friends__search" method="get">
					<label>
						<span><?php esc_html_e( 'Search by username or display name', 'never-alone-core' ); ?></span>
						<input type="text" name="na_friend_search" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search players...', 'never-alone-core' ); ?>">
					</label>
					<button class="na-friends__button" type="submit"><?php esc_html_e( 'Search', 'never-alone-core' ); ?></button>
				</form>

				<?php if ( $search ) : ?>
					<section class="na-friends__section">
						<h3><?php esc_html_e( 'Player Search', 'never-alone-core' ); ?></h3>
						<?php if ( $results ) : ?>
							<div class="na-friends__grid">
								<?php foreach ( $results as $candidate ) : ?>
									<?php self::render_friend_user_card( $candidate->ID, 'search', $user_id ); ?>
								<?php endforeach; ?>
							</div>
						<?php else : ?>
							<p class="na-friends__empty"><?php esc_html_e( 'No matching players found.', 'never-alone-core' ); ?></p>
						<?php endif; ?>
					</section>
				<?php endif; ?>

				<section class="na-friends__section">
					<h3><?php esc_html_e( 'Incoming Friend Requests', 'never-alone-core' ); ?></h3>
					<?php if ( $incoming ) : ?>
						<div class="na-friends__grid">
							<?php foreach ( $incoming as $request_user_id ) : ?>
								<?php self::render_friend_user_card( $request_user_id, 'incoming', $user_id ); ?>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="na-friends__empty"><?php esc_html_e( 'No incoming friend requests.', 'never-alone-core' ); ?></p>
					<?php endif; ?>
				</section>

				<section class="na-friends__section">
					<h3><?php esc_html_e( 'Outgoing Friend Requests', 'never-alone-core' ); ?></h3>
					<?php if ( $outgoing ) : ?>
						<div class="na-friends__grid">
							<?php foreach ( $outgoing as $request_user_id ) : ?>
								<?php self::render_friend_user_card( $request_user_id, 'outgoing', $user_id ); ?>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="na-friends__empty"><?php esc_html_e( 'No outgoing friend requests.', 'never-alone-core' ); ?></p>
					<?php endif; ?>
				</section>

				<section class="na-friends__section">
					<h3><?php esc_html_e( 'My Friends', 'never-alone-core' ); ?></h3>
					<?php if ( $friends ) : ?>
						<div class="na-friends__grid">
							<?php foreach ( $friends as $friend_id ) : ?>
								<?php self::render_friend_user_card( $friend_id, 'friend', $user_id ); ?>
							<?php endforeach; ?>
						</div>
					<?php else : ?>
						<p class="na-friends__empty"><?php esc_html_e( 'You have not added friends yet.', 'never-alone-core' ); ?></p>
					<?php endif; ?>
				</section>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	public static function render_friend_notifications_shortcode( $atts = array() ): string {
		$atts = is_array( $atts ) ? $atts : array();
		$atts = shortcode_atts(
			array( 'limit' => 20 ),
			$atts,
			'na_friend_notifications'
		);

		ob_start();
		self::render_friend_system_styles();
		?>
		<div class="na-friend-notifications">
			<?php if ( ! is_user_logged_in() ) : ?>
				<p class="na-friends__notice"><?php esc_html_e( 'Please log in to view friend alerts.', 'never-alone-core' ); ?></p>
			<?php else : ?>
				<?php
				$user_id        = get_current_user_id();
				$notifications  = self::get_friend_notifications( $user_id, absint( $atts['limit'] ) );
				?>
				<div class="na-friend-notifications__top">
					<h3><?php esc_html_e( 'Friend Alerts', 'never-alone-core' ); ?></h3>
					<form method="post">
						<?php wp_nonce_field( 'na_friend_action', 'na_friend_nonce' ); ?>
						<input type="hidden" name="na_friend_action" value="mark_notifications_read">
						<button class="na-friends__button" type="submit"><?php esc_html_e( 'Mark Read', 'never-alone-core' ); ?></button>
					</form>
				</div>
				<?php if ( $notifications ) : ?>
					<?php foreach ( $notifications as $notification ) : ?>
						<?php
						$from_user = get_user_by( 'id', absint( $notification['from_user_id'] ?? 0 ) );
						$classes   = empty( $notification['read'] ) ? 'na-friend-notifications__item na-friend-notifications__item--unread' : 'na-friend-notifications__item';
						$type      = sanitize_key( $notification['type'] ?? '' );
						if ( in_array( $type, array( 'referral_signup', 'referral_profile_completed', 'referral_first_lobby_joined' ), true ) ) {
							$classes .= ' na-notification-referral';
						}
						if ( 'lobby_invite' === $type ) {
							$classes .= ' na-notification-lobby-invite';
						}
						if ( 'level_up' === $type ) {
							$classes .= ' na-notification-level-up';
						}
						?>
						<article class="<?php echo esc_attr( $classes ); ?>">
							<strong><?php echo esc_html( $from_user ? ( $from_user->display_name ?: $from_user->user_login ) : __( 'Never Alone', 'never-alone-core' ) ); ?></strong>
							<?php if ( 'lobby_invite' === $type ) : ?>
								<?php
								$lobby_id       = absint( $notification['lobby_id'] ?? 0 );
								$lobby_title    = sanitize_text_field( $notification['lobby_title'] ?? get_the_title( $lobby_id ) );
								$lobby_url      = $lobby_id ? get_permalink( $lobby_id ) : esc_url_raw( $notification['lobby_url'] ?? '' );
								$game_name      = sanitize_key( $notification['game_name'] ?? '' );
								$game_label     = $game_name ? self::get_option_label( $game_name, self::get_game_options() ) : '';
								$can_join       = $lobby_id
									&& self::lobby_can_receive_invites( $lobby_id )
									&& absint( get_post_field( 'post_author', $lobby_id ) ) !== $user_id
									&& ! in_array( $user_id, self::get_joined_users( $lobby_id ), true );
								?>
								<p>
									<?php
									printf(
										esc_html__( '%1$s invited you to join %2$s.', 'never-alone-core' ),
										esc_html( $from_user ? ( $from_user->display_name ?: $from_user->user_login ) : __( 'A friend', 'never-alone-core' ) ),
										esc_html( $lobby_title ?: __( 'a lobby', 'never-alone-core' ) )
									);
									?>
								</p>
								<?php if ( $game_label ) : ?>
									<p><?php echo esc_html( sprintf( __( 'Game: %s', 'never-alone-core' ), $game_label ) ); ?></p>
								<?php endif; ?>
								<div class="na-friends__actions">
									<?php if ( $lobby_url ) : ?>
										<a class="na-notification-view-lobby" href="<?php echo esc_url( $lobby_url ); ?>"><?php esc_html_e( 'View Lobby', 'never-alone-core' ); ?></a>
									<?php endif; ?>
									<?php if ( $can_join ) : ?>
										<form method="post" action="<?php echo esc_url( $lobby_url ); ?>">
											<?php wp_nonce_field( self::get_join_nonce_action( $lobby_id ), self::JOIN_NONCE_NAME ); ?>
											<input type="hidden" name="vr_join_lobby_action" value="<?php echo esc_attr( self::JOIN_ACTION ); ?>">
											<input type="hidden" name="vr_lobby_id" value="<?php echo esc_attr( $lobby_id ); ?>">
											<button class="na-notification-join-lobby" type="submit"><?php esc_html_e( 'Join Lobby', 'never-alone-core' ); ?></button>
										</form>
									<?php endif; ?>
								</div>
							<?php elseif ( 'level_up' === $type ) : ?>
								<p>
									<?php
									printf(
										esc_html__( 'You reached Level %1$d - %2$s. New avatar choices may be available.', 'never-alone-core' ),
										absint( $notification['new_level'] ?? 0 ),
										esc_html( $notification['new_rank'] ?? self::get_user_rank_from_xp( absint( get_user_meta( $user_id, 'na_xp_total', true ) ) ) )
									);
									?>
								</p>
								<a class="na-friend-notifications__cta" href="<?php echo esc_url( home_url( '/avatars/' ) ); ?>"><?php esc_html_e( 'Customize Avatar', 'never-alone-core' ); ?></a>
							<?php else : ?>
								<p><?php echo esc_html( $notification['message'] ?? '' ); ?></p>
							<?php endif; ?>
							<?php if ( 0 === strpos( $type, 'referral_' ) ) : ?>
								<a class="na-friend-notifications__cta" href="<?php echo esc_url( home_url( '/dashboard' ) ); ?>"><?php esc_html_e( 'View Dashboard', 'never-alone-core' ); ?></a>
							<?php endif; ?>
							<span class="na-friend-notifications__time"><?php echo esc_html( self::format_friend_notification_time( $notification['created_at'] ?? '' ) ); ?></span>
						</article>
					<?php endforeach; ?>
				<?php else : ?>
					<p class="na-friends__empty"><?php esc_html_e( 'No friend alerts yet.', 'never-alone-core' ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	public static function handle_friend_actions(): void {
		$action = isset( $_POST['na_friend_action'] ) ? sanitize_key( wp_unslash( $_POST['na_friend_action'] ) ) : '';

		if ( ! $action ) {
			return;
		}

		if ( ! is_user_logged_in() ) {
			return;
		}

		if (
			! isset( $_POST['na_friend_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['na_friend_nonce'] ) ), 'na_friend_action' )
		) {
			return;
		}

		$user_id        = get_current_user_id();
		$target_user_id = isset( $_POST['na_friend_user_id'] ) ? absint( wp_unslash( $_POST['na_friend_user_id'] ) ) : 0;

		switch ( $action ) {
			case 'send_friend_request':
				self::send_friend_request( $user_id, $target_user_id );
				break;
			case 'invite_friend_to_lobby':
				$lobby_id = isset( $_POST['na_lobby_id'] ) ? absint( wp_unslash( $_POST['na_lobby_id'] ) ) : 0;
				self::invite_friend_to_lobby( $user_id, $target_user_id, $lobby_id );
				break;
			case 'accept_friend_request':
				self::accept_friend_request( $user_id, $target_user_id );
				break;
			case 'decline_friend_request':
				self::decline_friend_request( $user_id, $target_user_id );
				break;
			case 'remove_friend':
				self::remove_friendship( $user_id, $target_user_id );
				break;
			case 'mark_notifications_read':
				self::mark_friend_notifications_read( $user_id );
				break;
		}

		wp_safe_redirect( esc_url_raw( wp_get_referer() ?: self::get_current_page_url() ) );
		exit;
	}

	private static function render_friend_user_card( int $profile_user_id, string $context, int $viewer_user_id ): void {
		$user = get_user_by( 'id', $profile_user_id );

		if ( ! $user ) {
			return;
		}

		$current_game = self::sanitize_match_select_field( get_user_meta( $profile_user_id, 'na_current_game', true ), self::get_game_options() );
		$status       = self::sanitize_match_select_field( get_user_meta( $profile_user_id, 'na_player_status', true ), self::get_player_status_options() ) ?: 'offline';
		?>
		<article class="na-friends__card">
			<?php self::render_user_avatar_preview( $profile_user_id ); ?>
			<?php self::render_player_status_chip( $profile_user_id ); ?>
			<?php if ( $current_game ) : ?>
				<p><?php echo esc_html( self::get_option_label( $current_game, self::get_game_options() ) ); ?></p>
			<?php endif; ?>
			<?php if ( self::get_user_ready_to_invite( $profile_user_id ) ) : ?>
				<span class="na-avatar-preview__ready"><?php esc_html_e( 'Ready to Invite', 'never-alone-core' ); ?></span>
			<?php endif; ?>
			<div class="na-friends__actions">
				<?php if ( 'search' === $context ) : ?>
					<?php if ( self::are_users_friends( $viewer_user_id, $profile_user_id ) ) : ?>
						<span class="na-friends__pill"><?php esc_html_e( 'Friends', 'never-alone-core' ); ?></span>
					<?php elseif ( self::has_pending_friend_request( $viewer_user_id, $profile_user_id ) || self::has_pending_friend_request( $profile_user_id, $viewer_user_id ) ) : ?>
						<span class="na-friends__pill"><?php esc_html_e( 'Pending', 'never-alone-core' ); ?></span>
					<?php else : ?>
						<?php self::render_friend_action_button( 'send_friend_request', $profile_user_id, __( 'Send Friend Request', 'never-alone-core' ) ); ?>
					<?php endif; ?>
				<?php elseif ( 'incoming' === $context ) : ?>
					<?php self::render_friend_action_button( 'accept_friend_request', $profile_user_id, __( 'Accept', 'never-alone-core' ) ); ?>
					<?php self::render_friend_action_button( 'decline_friend_request', $profile_user_id, __( 'Decline', 'never-alone-core' ), true ); ?>
				<?php elseif ( 'outgoing' === $context ) : ?>
					<span class="na-friends__pill"><?php esc_html_e( 'Request Sent', 'never-alone-core' ); ?></span>
				<?php elseif ( 'friend' === $context ) : ?>
					<?php self::render_friend_action_button( 'remove_friend', $profile_user_id, __( 'Remove Friend', 'never-alone-core' ), true ); ?>
				<?php endif; ?>
			</div>
			<?php if ( 'friend' === $context && ! in_array( $status, array( 'offline', 'do_not_disturb' ), true ) ) : ?>
				<?php self::render_lobby_invite_form( $viewer_user_id, $profile_user_id ); ?>
			<?php endif; ?>
		</article>
		<?php
	}

	private static function render_friend_action_button( string $action, int $target_user_id, string $label, bool $danger = false ): void {
		$classes = $danger ? 'na-friends__button na-friends__button--danger' : 'na-friends__button';
		?>
		<form method="post">
			<?php wp_nonce_field( 'na_friend_action', 'na_friend_nonce' ); ?>
			<input type="hidden" name="na_friend_action" value="<?php echo esc_attr( $action ); ?>">
			<input type="hidden" name="na_friend_user_id" value="<?php echo esc_attr( $target_user_id ); ?>">
			<button class="<?php echo esc_attr( $classes ); ?>" type="submit"><?php echo esc_html( $label ); ?></button>
		</form>
		<?php
	}

	private static function render_lobby_invite_form( int $viewer_user_id, int $friend_user_id ): void {
		if ( ! self::are_users_friends( $viewer_user_id, $friend_user_id ) ) {
			return;
		}

		$lobbies = self::get_user_invitable_lobbies( $viewer_user_id );

		if ( ! $lobbies ) {
			return;
		}
		?>
		<form class="na-lobby-invite-form" method="post">
			<?php wp_nonce_field( 'na_friend_action', 'na_friend_nonce' ); ?>
			<input type="hidden" name="na_friend_action" value="invite_friend_to_lobby">
			<input type="hidden" name="na_friend_user_id" value="<?php echo esc_attr( $friend_user_id ); ?>">
			<label>
				<span class="screen-reader-text"><?php esc_html_e( 'Choose lobby to invite friend', 'never-alone-core' ); ?></span>
				<select class="na-lobby-invite-select" name="na_lobby_id">
					<?php foreach ( $lobbies as $lobby ) : ?>
						<option value="<?php echo esc_attr( $lobby['lobby_id'] ); ?>">
							<?php
							printf(
								esc_html__( '%1$s - %2$s (%3$d/%4$d)', 'never-alone-core' ),
								esc_html( $lobby['title'] ),
								esc_html( $lobby['game_label'] ?: __( 'Game TBD', 'never-alone-core' ) ),
								absint( $lobby['current_players'] ),
								absint( $lobby['max_players'] )
							);
							?>
						</option>
					<?php endforeach; ?>
				</select>
			</label>
			<button class="na-lobby-invite-button" type="submit"><?php esc_html_e( 'Invite to Lobby', 'never-alone-core' ); ?></button>
		</form>
		<?php
	}

	private static function search_friend_candidates( int $user_id, string $search ): array {
		$query = new WP_User_Query(
			array(
				'exclude'        => array( $user_id ),
				'number'         => 12,
				'search'         => '*' . esc_attr( $search ) . '*',
				'search_columns' => array( 'user_login', 'display_name' ),
				'fields'         => array( 'ID', 'display_name', 'user_login' ),
			)
		);

		return $query->get_results();
	}

	private static function get_user_friends( int $user_id ): array {
		return self::sanitize_user_id_array( get_user_meta( $user_id, 'na_friends', true ) );
	}

	private static function get_incoming_friend_requests( int $user_id ): array {
		return self::sanitize_user_id_array( get_user_meta( $user_id, 'na_friend_requests_incoming', true ) );
	}

	private static function get_outgoing_friend_requests( int $user_id ): array {
		return self::sanitize_user_id_array( get_user_meta( $user_id, 'na_friend_requests_outgoing', true ) );
	}

	private static function are_users_friends( int $user_a_id, int $user_b_id ): bool {
		return $user_a_id > 0 && $user_b_id > 0 && in_array( $user_b_id, self::get_user_friends( $user_a_id ), true );
	}

	private static function has_pending_friend_request( int $from_user_id, int $to_user_id ): bool {
		return $from_user_id > 0 && $to_user_id > 0 && in_array( $to_user_id, self::get_outgoing_friend_requests( $from_user_id ), true );
	}

	private static function send_friend_request( int $from_user_id, int $to_user_id ): void {
		if ( ! self::can_send_friend_request( $from_user_id, $to_user_id ) ) {
			return;
		}

		self::update_user_id_array_meta( $to_user_id, 'na_friend_requests_incoming', $from_user_id, 'add' );
		self::update_user_id_array_meta( $from_user_id, 'na_friend_requests_outgoing', $to_user_id, 'add' );
		self::add_friend_notification( $to_user_id, 'friend_request', $from_user_id, __( 'sent you a friend request.', 'never-alone-core' ) );
	}

	private static function accept_friend_request( int $user_id, int $from_user_id ): void {
		if ( ! in_array( $from_user_id, self::get_incoming_friend_requests( $user_id ), true ) ) {
			return;
		}

		self::update_user_id_array_meta( $user_id, 'na_friends', $from_user_id, 'add' );
		self::update_user_id_array_meta( $from_user_id, 'na_friends', $user_id, 'add' );
		self::update_user_id_array_meta( $user_id, 'na_friend_requests_incoming', $from_user_id, 'remove' );
		self::update_user_id_array_meta( $from_user_id, 'na_friend_requests_outgoing', $user_id, 'remove' );
		self::add_friend_notification( $from_user_id, 'friend_accept', $user_id, __( 'accepted your friend request.', 'never-alone-core' ) );
	}

	private static function decline_friend_request( int $user_id, int $from_user_id ): void {
		self::update_user_id_array_meta( $user_id, 'na_friend_requests_incoming', $from_user_id, 'remove' );
		self::update_user_id_array_meta( $from_user_id, 'na_friend_requests_outgoing', $user_id, 'remove' );
	}

	private static function remove_friendship( int $user_id, int $friend_id ): void {
		self::update_user_id_array_meta( $user_id, 'na_friends', $friend_id, 'remove' );
		self::update_user_id_array_meta( $friend_id, 'na_friends', $user_id, 'remove' );
	}

	private static function invite_friend_to_lobby( int $from_user_id, int $friend_user_id, int $lobby_id ): void {
		if (
			$from_user_id <= 0
			|| $friend_user_id <= 0
			|| $from_user_id === $friend_user_id
			|| ! get_userdata( $friend_user_id )
			|| ! self::are_users_friends( $from_user_id, $friend_user_id )
			|| ! self::user_can_invite_from_lobby( $from_user_id, $lobby_id )
			|| ! self::lobby_can_receive_invites( $lobby_id )
		) {
			return;
		}

		if ( self::add_lobby_invite_notification( $friend_user_id, $from_user_id, $lobby_id ) ) {
			self::award_user_xp(
				$from_user_id,
				5,
				'lobby_invite_sent',
				array(
					'friend_id' => $friend_user_id,
					'lobby_id'  => $lobby_id,
				)
			);
		}
	}

	private static function get_user_invitable_lobbies( $user_id ): array {
		$user_id = absint( $user_id );

		if ( ! $user_id || ! get_userdata( $user_id ) ) {
			return array();
		}

		$joined_query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'meta_query'     => self::get_joined_lobbies_meta_query( $user_id ),
				'fields'         => 'ids',
			)
		);

		$created_query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'author'         => $user_id,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);

		$lobby_ids = array_values(
			array_unique(
				array_filter(
					array_map(
						'absint',
						array_merge( $created_query->posts, $joined_query->posts )
					)
				)
			)
		);

		$lobbies = array();

		foreach ( $lobby_ids as $lobby_id ) {
			if ( ! self::user_can_invite_from_lobby( $user_id, $lobby_id ) || ! self::lobby_can_receive_invites( $lobby_id ) ) {
				continue;
			}

			$game_name       = self::get_lobby_meta_value( $lobby_id, '_game_name', 'game_name' );
			$current_players = absint( self::get_lobby_meta_value( $lobby_id, '_current_players', 'current_players' ) );
			$max_players     = absint( self::get_lobby_meta_value( $lobby_id, '_max_players', 'max_players' ) );

			$lobbies[] = array(
				'lobby_id'        => $lobby_id,
				'title'           => get_the_title( $lobby_id ),
				'permalink'       => get_permalink( $lobby_id ),
				'game_name'       => $game_name,
				'game_label'      => self::get_option_label( $game_name, self::get_game_options() ),
				'current_players' => $current_players,
				'max_players'     => $max_players,
			);
		}

		return $lobbies;
	}

	private static function user_can_invite_from_lobby( int $user_id, int $lobby_id ): bool {
		$user_id  = absint( $user_id );
		$lobby_id = absint( $lobby_id );

		if ( ! $user_id || ! $lobby_id || self::POST_TYPE !== get_post_type( $lobby_id ) ) {
			return false;
		}

		$post_author_id = absint( get_post_field( 'post_author', $lobby_id ) );

		return $post_author_id === $user_id || in_array( $user_id, self::get_joined_users( $lobby_id ), true );
	}

	private static function lobby_can_receive_invites( int $lobby_id ): bool {
		if ( ! $lobby_id || self::POST_TYPE !== get_post_type( $lobby_id ) || 'publish' !== get_post_status( $lobby_id ) ) {
			return false;
		}

		$lobby_status    = self::get_lobby_status( $lobby_id );
		$current_players = absint( self::get_lobby_meta_value( $lobby_id, '_current_players', 'current_players' ) );
		$max_players     = absint( self::get_lobby_meta_value( $lobby_id, '_max_players', 'max_players' ) );

		return 'Open' === $lobby_status && ( 0 === $max_players || $current_players < $max_players );
	}

	private static function add_lobby_invite_notification( $target_user_id, $from_user_id, $lobby_id ): bool {
		$target_user_id = absint( $target_user_id );
		$from_user_id   = absint( $from_user_id );
		$lobby_id       = absint( $lobby_id );

		if (
			! $target_user_id
			|| ! $from_user_id
			|| ! $lobby_id
			|| ! get_userdata( $target_user_id )
			|| ! get_userdata( $from_user_id )
			|| self::POST_TYPE !== get_post_type( $lobby_id )
		) {
			return false;
		}

		$notifications = self::sanitize_friend_notifications( get_user_meta( $target_user_id, 'na_friend_notifications', true ) );
		$now           = current_time( 'timestamp' );

		foreach ( $notifications as $notification ) {
			$created = strtotime( $notification['created_at'] ?? '' );

			if (
				'lobby_invite' === ( $notification['type'] ?? '' )
				&& $from_user_id === absint( $notification['from_user_id'] ?? 0 )
				&& $lobby_id === absint( $notification['lobby_id'] ?? 0 )
				&& $created
				&& ( $now - $created ) < 10 * MINUTE_IN_SECONDS
			) {
				return false;
			}
		}

		$game_name = self::get_lobby_meta_value( $lobby_id, '_game_name', 'game_name' );

		array_unshift(
			$notifications,
			array(
				'id'           => uniqid( 'na_', true ),
				'type'         => 'lobby_invite',
				'from_user_id' => $from_user_id,
				'message'      => __( 'invited you to join a lobby.', 'never-alone-core' ),
				'lobby_id'     => $lobby_id,
				'lobby_title'  => get_the_title( $lobby_id ),
				'lobby_url'    => get_permalink( $lobby_id ),
				'game_name'    => $game_name,
				'created_at'   => current_time( 'mysql' ),
				'read'         => false,
				'accepted'     => false,
				'rewarded'     => false,
			)
		);

		update_user_meta( $target_user_id, 'na_friend_notifications', array_slice( $notifications, 0, 50 ) );

		return true;
	}

	private static function can_send_friend_request( int $from_user_id, int $to_user_id ): bool {
		return $from_user_id > 0
			&& $to_user_id > 0
			&& $from_user_id !== $to_user_id
			&& get_user_by( 'id', $to_user_id )
			&& ! self::are_users_friends( $from_user_id, $to_user_id )
			&& ! self::has_pending_friend_request( $from_user_id, $to_user_id )
			&& ! self::has_pending_friend_request( $to_user_id, $from_user_id );
	}

	private static function sanitize_user_id_array( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
	}

	private static function update_user_id_array_meta( int $user_id, string $meta_key, int $target_user_id, string $action ): void {
		$values = self::sanitize_user_id_array( get_user_meta( $user_id, $meta_key, true ) );

		if ( 'add' === $action ) {
			$values[] = $target_user_id;
		} else {
			$values = array_diff( $values, array( $target_user_id ) );
		}

		update_user_meta( $user_id, $meta_key, array_values( array_unique( array_filter( array_map( 'absint', $values ) ) ) ) );
	}

	private static function add_friend_notification( int $user_id, string $type, int $from_user_id, string $message ): void {
		if ( $user_id <= 0 || $from_user_id <= 0 || '' === trim( $message ) ) {
			return;
		}

		$type          = sanitize_key( $type );
		$message       = sanitize_text_field( $message );
		$notifications = self::sanitize_friend_notifications( get_user_meta( $user_id, 'na_friend_notifications', true ) );
		$now           = current_time( 'timestamp' );

		foreach ( $notifications as $notification ) {
			$created = strtotime( $notification['created_at'] ?? '' );

			if (
				$type === ( $notification['type'] ?? '' )
				&& $from_user_id === absint( $notification['from_user_id'] ?? 0 )
				&& $message === ( $notification['message'] ?? '' )
				&& $created
				&& ( $now - $created ) < 15 * MINUTE_IN_SECONDS
			) {
				return;
			}
		}

		array_unshift(
			$notifications,
			array(
				'id'           => uniqid( 'na_', true ),
				'type'         => $type,
				'from_user_id' => $from_user_id,
				'message'      => $message,
				'created_at'   => current_time( 'mysql' ),
				'read'         => false,
			)
		);

		update_user_meta( $user_id, 'na_friend_notifications', array_slice( $notifications, 0, 50 ) );
	}

	private static function get_friend_notifications( int $user_id, int $limit = 20 ): array {
		$notifications = self::sanitize_friend_notifications( get_user_meta( $user_id, 'na_friend_notifications', true ) );

		return array_slice( $notifications, 0, max( 1, $limit ) );
	}

	private static function mark_friend_notifications_read( int $user_id ): void {
		$notifications = self::sanitize_friend_notifications( get_user_meta( $user_id, 'na_friend_notifications', true ) );

		foreach ( $notifications as $index => $notification ) {
			$notifications[ $index ]['read'] = true;
		}

		update_user_meta( $user_id, 'na_friend_notifications', $notifications );
	}

	private static function sanitize_friend_notifications( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$notifications = array();

		foreach ( $value as $notification ) {
			if ( ! is_array( $notification ) ) {
				continue;
			}

			$sanitized = array(
				'id'           => sanitize_text_field( (string) ( $notification['id'] ?? uniqid( 'na_', true ) ) ),
				'type'         => sanitize_key( (string) ( $notification['type'] ?? '' ) ),
				'from_user_id' => absint( $notification['from_user_id'] ?? 0 ),
				'message'      => sanitize_text_field( (string) ( $notification['message'] ?? '' ) ),
				'created_at'   => sanitize_text_field( (string) ( $notification['created_at'] ?? '' ) ),
				'read'         => ! empty( $notification['read'] ),
			);

			if ( 'lobby_invite' === $sanitized['type'] ) {
				$sanitized['lobby_id']    = absint( $notification['lobby_id'] ?? 0 );
				$sanitized['lobby_title'] = sanitize_text_field( (string) ( $notification['lobby_title'] ?? '' ) );
				$sanitized['lobby_url']   = esc_url_raw( (string) ( $notification['lobby_url'] ?? '' ) );
				$sanitized['game_name']   = sanitize_key( (string) ( $notification['game_name'] ?? '' ) );
				$sanitized['accepted']    = ! empty( $notification['accepted'] );
				$sanitized['rewarded']    = ! empty( $notification['rewarded'] );
			}

			if ( 'level_up' === $sanitized['type'] ) {
				$sanitized['old_level'] = absint( $notification['old_level'] ?? 0 );
				$sanitized['new_level'] = absint( $notification['new_level'] ?? 0 );
				$sanitized['new_rank']  = sanitize_text_field( (string) ( $notification['new_rank'] ?? '' ) );
			}

			$notifications[] = $sanitized;
		}

		return $notifications;
	}

	private static function notify_friends_about_ready_status( int $user_id, string $status, string $current_game ): void {
		if ( ! in_array( $status, array( 'ready_to_invite', 'looking_for_squad' ), true ) ) {
			return;
		}

		$friends = self::get_user_friends( $user_id );

		if ( ! $friends ) {
			return;
		}

		$user       = get_user_by( 'id', $user_id );
		$name       = $user ? ( $user->display_name ?: $user->user_login ) : __( 'A friend', 'never-alone-core' );
		$game_label = $current_game ? self::get_option_label( $current_game, self::get_game_options() ) : __( 'games', 'never-alone-core' );
		$raid_games = array( 'ghosts_of_tabor', 'arc_raiders', 'contractors_showdown', 'contractors' );
		$game_key   = str_replace( '-', '_', sanitize_key( $current_game ) );
		$message    = in_array( $game_key, $raid_games, true )
			? sprintf(
				/* translators: 1: display name, 2: game label. */
				__( '%1$s is ready for raids in %2$s.', 'never-alone-core' ),
				$name,
				$game_label
			)
			: sprintf(
				/* translators: 1: display name, 2: game label. */
				__( '%1$s is ready to play %2$s.', 'never-alone-core' ),
				$name,
				$game_label
			);

		foreach ( $friends as $friend_id ) {
			self::add_friend_notification( $friend_id, 'ready_alert_' . $status . '_' . $game_key, $user_id, $message );
		}
	}

	private static function format_friend_notification_time( string $created_at ): string {
		$timestamp = strtotime( $created_at );

		if ( ! $timestamp ) {
			return '';
		}

		return human_time_diff( $timestamp, current_time( 'timestamp' ) ) . ' ' . __( 'ago', 'never-alone-core' );
	}

	private static function render_friend_system_styles(): void {
		static $printed = false;

		if ( $printed ) {
			return;
		}

		$printed = true;
		?>
		<style>
			.na-friends,
			.na-friend-notifications {
				background: linear-gradient(145deg, rgba(7, 12, 29, 0.96), rgba(20, 10, 38, 0.92));
				border: 1px solid rgba(0, 229, 255, 0.2);
				border-radius: 18px;
				box-shadow: 0 22px 62px rgba(0, 0, 0, 0.3);
				color: #f8fbff;
				display: grid;
				gap: 20px;
				padding: clamp(18px, 3vw, 28px);
			}

			.na-friends__search,
			.na-friend-notifications__top {
				align-items: end;
				display: grid;
				gap: 12px;
				grid-template-columns: minmax(0, 1fr) auto;
			}

			.na-friends__search label,
			.na-friends__section {
				display: grid;
				gap: 10px;
			}

			.na-friends__search span,
			.na-friends__section h3,
			.na-friend-notifications__top h3 {
				color: #fff;
				font-weight: 900;
				margin: 0;
			}

			.na-friends__search input {
				background: rgba(7, 12, 29, 0.9);
				border: 1px solid rgba(95, 134, 255, 0.32);
				border-radius: 12px;
				color: #fff;
				min-height: 46px;
				padding: 0 13px;
			}

			.na-friends__grid {
				display: grid;
				gap: 14px;
				grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
			}

			.na-friends__card,
			.na-friend-notifications__item {
				background: rgba(255, 255, 255, 0.055);
				border: 1px solid rgba(255, 255, 255, 0.1);
				border-radius: 16px;
				display: grid;
				gap: 10px;
				padding: 14px;
			}

			.na-friends__card h4,
			.na-friends__card p,
			.na-friend-notifications__item p {
				margin: 0;
			}

			.na-friends__actions {
				display: flex;
				flex-wrap: wrap;
				gap: 8px;
			}

			.na-friends__button {
				background: linear-gradient(135deg, #00e5ff, #ff2bd6);
				border: 0;
				border-radius: 12px;
				color: #fff;
				cursor: pointer;
				font-weight: 900;
				min-height: 40px;
				padding: 0 14px;
			}

			.na-friends__button--danger {
				background: rgba(255, 49, 93, 0.16);
				border: 1px solid rgba(255, 49, 93, 0.42);
				color: #ffdbe4;
			}

			.na-friends__pill,
			.na-friends__empty,
			.na-friends__notice {
				color: #b8c7e6;
			}

			.na-friend-notifications__item--unread {
				border-color: rgba(0, 229, 255, 0.38);
				box-shadow: inset 0 0 28px rgba(0, 229, 255, 0.07);
			}

			.na-friend-notifications__time {
				color: #8ea0c7;
				font-size: 0.8rem;
			}

			@media (max-width: 680px) {
				.na-friends__search,
				.na-friend-notifications__top {
					grid-template-columns: 1fr;
				}
			}
		</style>
		<?php
	}

	private static function render_avatar_select_field( string $meta_key, string $label, array $options, int $user_id ): void {
		$value = self::get_saved_match_select_value( $user_id, $meta_key, $options );
		$value = $value ?: (string) array_key_first( $options );
		?>
		<label>
			<span><?php echo esc_html( $label ); ?></span>
			<select name="<?php echo esc_attr( $meta_key ); ?>">
				<?php foreach ( $options as $option_value => $option_label ) : ?>
					<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>>
						<?php echo esc_html( $option_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</label>
		<?php
	}

	private static function render_user_avatar_preview( int $user_id, $context = 'default' ): void {
		self::render_avatar_styles();

		$context    = is_array( $context ) ? sanitize_key( $context['context'] ?? 'default' ) : sanitize_key( (string) $context );
		$user       = get_user_by( 'id', $user_id );
		$name       = $user ? ( $user->display_name ?: $user->user_login ) : __( 'Player', 'never-alone-core' );
		$initials   = self::get_user_initials( $name );
		$base       = self::get_avatar_meta_value( $user_id, 'na_avatar_base', self::get_avatar_base_options(), 'explorer' );
		$color      = self::get_avatar_meta_value( $user_id, 'na_avatar_color', self::get_avatar_color_options(), 'neon_blue' );
		$style      = self::get_avatar_meta_value( $user_id, 'na_avatar_style', self::get_avatar_style_options(), 'futuristic' );
		$accessory  = self::get_avatar_meta_value( $user_id, 'na_avatar_accessory', self::get_avatar_accessory_options(), 'vr_headset' );
		$badge      = self::get_avatar_meta_value( $user_id, 'na_avatar_badge', self::get_avatar_badge_options(), 'beginner_friendly' );
		$background = self::get_avatar_meta_value( $user_id, 'na_avatar_background', self::get_avatar_background_options(), 'neon_grid' );
		$classes    = 'na-avatar-preview na-avatar-preview--color-' . sanitize_html_class( $color ) . ' na-avatar-preview--background-' . sanitize_html_class( $background );
		$avatar_presets       = self::get_avatar_presets();
		$avatar_image         = self::get_safe_user_avatar_preset_key( $user_id, true );
		$avatar_image_url     = '';

		if ( $avatar_image && isset( $avatar_presets[ $avatar_image ] ) ) {
			$avatar_image_url = self::get_avatar_preset_url( $avatar_presets[ $avatar_image ]['filename'] );
		}

		$status       = self::get_user_player_status( $user_id );
		$status_class = 'na-status-' . sanitize_html_class( str_replace( '_', '-', $status ) );

		if ( 'leaderboard' === $context ) {
			?>
			<div class="<?php echo esc_attr( $classes . ' na-avatar-preview--leaderboard' ); ?>">
				<div class="na-avatar-preview__circle">
					<?php if ( $avatar_image_url ) : ?>
						<img
							class="na-avatar-preview__image"
							src="<?php echo esc_url( $avatar_image_url ); ?>"
							alt="<?php echo esc_attr( $name ); ?>"
						>
					<?php else : ?>
						<span class="na-avatar-preview__initials"><?php echo esc_html( $initials ); ?></span>
					<?php endif; ?>

					<span class="na-avatar-preview__status-icon <?php echo esc_attr( $status_class ); ?>" aria-label="<?php echo esc_attr( self::get_player_status_label( $status ) ); ?>">
						<?php echo esc_html( self::get_player_status_icon( $status ) ); ?>
					</span>
				</div>
			</div>
			<?php
			return;
		}
		?>
		<div class="<?php echo esc_attr( $classes ); ?>">
			<span class="na-avatar-preview__preview-label"><?php esc_html_e( 'Live Preview', 'never-alone-core' ); ?></span>
			<div class="na-avatar-preview__circle">
				<?php if ( $avatar_image_url ) : ?>
					<img
						class="na-avatar-preview__image"
						src="<?php echo esc_url( $avatar_image_url ); ?>"
						alt="<?php echo esc_attr( $name ); ?>"
					>
				<?php else : ?>
					<span class="na-avatar-preview__initials"><?php echo esc_html( $initials ); ?></span>
				<?php endif; ?>

				<span class="na-avatar-preview__status-icon <?php echo esc_attr( $status_class ); ?>" aria-label="<?php echo esc_attr( self::get_player_status_label( $status ) ); ?>">
					<?php echo esc_html( self::get_player_status_icon( $status ) ); ?>
				</span>
			</div>
			<strong class="na-avatar-preview__display-name"><?php echo esc_html( $name ); ?></strong>
			<?php self::render_featured_badge( $user_id ); ?>
			<?php self::render_streamer_tier_badge( $user_id ); ?>
			<?php self::render_player_status_chip( $user_id ); ?>
			<span class="na-avatar-preview__badge"><?php echo esc_html( self::get_option_label( $badge, self::get_avatar_badge_options() ) ); ?></span>
			<div class="na-avatar-preview__meta">
				<strong><?php echo esc_html( self::get_option_label( $base, self::get_avatar_base_options() ) ); ?></strong>
				<span><?php echo esc_html( self::get_option_label( $style, self::get_avatar_style_options() ) ); ?></span>
				<span><?php echo esc_html( self::get_option_label( $accessory, self::get_avatar_accessory_options() ) ); ?></span>
			</div>
		</div>
		<?php
	}

	private static function get_user_avatar_image_url( int $user_id ): string {
		$stored_value = (string) get_user_meta( $user_id, 'na_avatar_image', true );
		$selected_key = sanitize_key( $stored_value );
		$options      = self::get_avatar_image_options();

		if ( $selected_key && isset( $options[ $selected_key ]['image'] ) ) {
			return esc_url_raw( $options[ $selected_key ]['image'] );
		}

		$stored_filename = sanitize_file_name( $stored_value );
		if ( $stored_filename ) {
			foreach ( self::get_avatar_presets() as $key => $preset ) {
				if (
					isset( $options[ $key ]['image'], $preset['filename'] )
					&& $stored_filename === sanitize_file_name( $preset['filename'] )
				) {
					return esc_url_raw( $options[ $key ]['image'] );
				}
			}
		}

		if ( isset( $options['tactical']['image'] ) ) {
			return esc_url_raw( $options['tactical']['image'] );
		}

		return self::avatar_preset_file_exists( 'tactical.png' ) ? esc_url_raw( self::get_avatar_preset_url( 'tactical.png' ) ) : '';
	}

	private static function render_compact_user_avatar( int $user_id, string $size = 'small' ): void {
		$user       = get_user_by( 'id', $user_id );
		$name       = $user ? ( $user->display_name ?: $user->user_login ) : __( 'Player', 'never-alone-core' );
		$initials   = self::get_user_initials( $name );
		$image_url  = self::get_user_avatar_image_url( $user_id );
		$size       = in_array( $size, array( 'small', 'medium' ), true ) ? $size : 'small';
		$status     = self::get_user_player_status( $user_id );
		$raw_status = get_user_meta( $user_id, 'na_player_status', true );
		$classes    = 'na-compact-avatar na-compact-avatar--' . sanitize_html_class( $size );
		$classes   .= ' na-status-' . sanitize_html_class( str_replace( '_', '-', $status ) );
		?>
		<span class="<?php echo esc_attr( $classes ); ?>">
			<?php if ( $image_url ) : ?>
				<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $name ); ?>" loading="lazy">
			<?php else : ?>
				<span class="na-compact-avatar__initials"><?php echo esc_html( $initials ); ?></span>
			<?php endif; ?>

			<?php if ( '' !== trim( (string) $raw_status ) ) : ?>
				<span class="na-compact-avatar__status" aria-label="<?php echo esc_attr( self::get_player_status_label( $status ) ); ?>"></span>
			<?php endif; ?>
		</span>
		<?php
	}

	public static function render_top_player_avatar( int $user_id, string $size = 'small' ): string {
		ob_start();
		self::render_compact_user_avatar( $user_id, $size );

		return (string) ob_get_clean();
	}

	public static function render_front_page_avatar_card(): string {
		$is_logged_in = is_user_logged_in();
		$user_id      = $is_logged_in ? get_current_user_id() : 0;
		$user         = $user_id ? get_user_by( 'id', $user_id ) : false;
		$name         = $user ? ( $user->display_name ?: $user->user_login ) : __( 'Future Squadmate', 'never-alone-core' );
		$image_url    = $user_id ? self::get_user_avatar_image_url( $user_id ) : self::get_avatar_preset_url( 'tactical.png' );
		$status       = $user_id ? self::get_user_player_status( $user_id ) : 'looking_for_squad';
		$status_label = self::get_player_status_label( $status );
		$status_class = 'na-status-' . sanitize_html_class( str_replace( '_', '-', $status ) );
		$base         = $user_id ? self::get_avatar_meta_value( $user_id, 'na_avatar_base', self::get_avatar_base_options(), 'explorer' ) : 'tactical';
		$style        = $user_id ? self::get_avatar_meta_value( $user_id, 'na_avatar_style', self::get_avatar_style_options(), 'futuristic' ) : 'esports';
		$accessory    = $user_id ? self::get_avatar_meta_value( $user_id, 'na_avatar_accessory', self::get_avatar_accessory_options(), 'vr_headset' ) : 'gaming_headset';
		$badge        = $user_id ? self::get_avatar_meta_value( $user_id, 'na_avatar_badge', self::get_avatar_badge_options(), 'beginner_friendly' ) : 'tactical_player';
		$base_label   = self::get_option_label( $base, self::get_avatar_base_options() );
		$style_label  = self::get_option_label( $style, self::get_avatar_style_options() );
		$gear_label   = self::get_option_label( $accessory, self::get_avatar_accessory_options() );
		$badge_label  = self::get_option_label( $badge, self::get_avatar_badge_options() );

		ob_start();
		?>
		<div class="vr-avatar-card <?php echo $is_logged_in ? 'is-logged-in' : 'is-logged-out'; ?>">
			<div class="vr-avatar-card__portrait">
				<?php if ( $image_url ) : ?>
					<img src="<?php echo esc_url( $image_url ); ?>" alt="<?php echo esc_attr( $name ); ?>" loading="lazy">
				<?php else : ?>
					<span><?php echo esc_html( self::get_user_initials( $name ) ); ?></span>
				<?php endif; ?>
			</div>
			<div class="vr-avatar-card__body">
				<span class="vr-avatar-card__status <?php echo esc_attr( $status_class ); ?>">
					<?php echo esc_html( $status_label ); ?>
				</span>
				<h3><?php echo esc_html( $name ); ?></h3>
				<p>
					<?php
					echo esc_html(
						$is_logged_in
							? __( 'Your Never Alone identity is ready for lobbies, matches, and squads.', 'never-alone-core' )
							: __( 'Create your player identity before you squad up.', 'never-alone-core' )
					);
					?>
				</p>
				<div class="vr-avatar-card__chips">
					<span><?php echo esc_html( $badge_label ); ?></span>
					<span><?php echo esc_html( $base_label ); ?></span>
					<span><?php echo esc_html( $style_label ); ?></span>
					<span><?php echo esc_html( $gear_label ); ?></span>
				</div>
				<div class="vr-avatar-card__actions">
					<?php if ( $is_logged_in ) : ?>
						<a class="vr-btn vr-btn-primary" href="<?php echo esc_url( home_url( '/avatars/' ) ); ?>"><?php esc_html_e( 'Edit Avatar', 'never-alone-core' ); ?></a>
						<a class="vr-btn" href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>"><?php esc_html_e( 'View Profile', 'never-alone-core' ); ?></a>
					<?php else : ?>
						<a class="vr-btn vr-btn-primary" href="<?php echo esc_url( site_url( 'wp-login.php?action=register' ) ); ?>"><?php esc_html_e( 'Create Account', 'never-alone-core' ); ?></a>
						<a class="vr-btn" href="<?php echo esc_url( site_url( 'wp-login.php' ) ); ?>"><?php esc_html_e( 'Log In', 'never-alone-core' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<?php

		return (string) ob_get_clean();
	}

	private static function render_avatar_editor_script(): void {
		$color_keys      = array_keys( self::get_avatar_color_options() );
		$background_keys = array_keys( self::get_avatar_background_options() );
		?>
		<script>
			(function () {
				var editor = document.querySelector('.na-avatar-editor');
				if (!editor) {
					return;
				}

				var preview = editor.querySelector('.na-avatar-preview');
				var badge = editor.querySelector('.na-avatar-preview__badge');
				var metaStrong = editor.querySelector('.na-avatar-preview__meta strong');
				var metaSpans = editor.querySelectorAll('.na-avatar-preview__meta span');
				var randomizeButton = editor.querySelector('.na-avatar-editor__randomize');
				var colorKeys = <?php echo wp_json_encode( $color_keys ); ?>;
				var backgroundKeys = <?php echo wp_json_encode( $background_keys ); ?>;

				function selectedText(name) {
					var field = editor.querySelector('[name="' + name + '"]');
					if (!field || !field.options[field.selectedIndex]) {
						return '';
					}
					return field.options[field.selectedIndex].text;
				}

				function selectedValue(name) {
					var field = editor.querySelector('[name="' + name + '"]');
					return field ? field.value : '';
				}

				function updatePreview() {
					if (!preview) {
						return;
					}

					colorKeys.forEach(function (key) {
						preview.classList.remove('na-avatar-preview--' + key);
					});
					backgroundKeys.forEach(function (key) {
						preview.classList.remove('na-avatar-preview--' + key);
					});

					preview.classList.add('na-avatar-preview--' + selectedValue('na_avatar_color'));
					preview.classList.add('na-avatar-preview--' + selectedValue('na_avatar_background'));

					if (badge) {
						badge.textContent = selectedText('na_avatar_badge');
					}
					if (metaStrong) {
						metaStrong.textContent = selectedText('na_avatar_base');
					}
					if (metaSpans[0]) {
						metaSpans[0].textContent = selectedText('na_avatar_style');
					}
					if (metaSpans[1]) {
						metaSpans[1].textContent = selectedText('na_avatar_accessory');
					}
				}

				editor.querySelectorAll('.na-avatar-editor__form select').forEach(function (field) {
					field.addEventListener('change', updatePreview);
				});

				if (randomizeButton) {
					randomizeButton.addEventListener('click', function () {
						editor.querySelectorAll('.na-avatar-editor__form select').forEach(function (field) {
							if (!field.options.length) {
								return;
							}

							field.selectedIndex = Math.floor(Math.random() * field.options.length);
							field.dispatchEvent(new Event('change', { bubbles: true }));
						});

						updatePreview();
					});
				}
			})();
		</script>
		<?php
	}

	private static function get_avatar_meta_value( int $user_id, string $meta_key, array $options, string $default ): string {
		$value = self::sanitize_match_select_field( get_user_meta( $user_id, $meta_key, true ), $options );

		return $value ?: $default;
	}

	private static function get_user_player_status( int $user_id ): string {
		$status = sanitize_key( (string) get_user_meta( $user_id, 'na_player_status', true ) );

		return array_key_exists( $status, self::get_player_status_options() ) ? $status : 'offline';
	}

	private static function get_user_ready_to_invite( int $user_id ): bool {
		$value = get_user_meta( $user_id, 'na_ready_to_invite', true );

		return in_array( $value, array( true, 1, '1', 'yes', 'true', 'on' ), true );
	}

	private static function get_player_status_label( string $status ): string {
		$status = sanitize_key( $status );

		return self::get_option_label( $status, self::get_player_status_options() );
	}

	private static function get_player_status_icon( string $status ): string {
		$status = sanitize_key( $status );
		$icons  = array(
			'available'          => '●',
			'ready_to_invite'    => '⚡',
			'looking_for_squad'  => '⌕',
			'in_lobby'           => '◆',
			'in_game'            => '▶',
			'in_raid'            => '▣',
			'away'               => '◐',
			'do_not_disturb'     => '−',
			'offline'            => '●',
		);

		return $icons[ $status ] ?? $icons['offline'];
	}

	private static function render_player_status_chip( int $user_id ): void {
		$status      = self::get_user_player_status( $user_id );
		$ready       = self::get_user_ready_to_invite( $user_id );
		$status_slug = str_replace( '_', '-', $status );
		$classes     = 'na-avatar-preview__status-chip na-status-' . sanitize_html_class( $status_slug );

		if ( $ready ) {
			$classes .= ' na-avatar-preview__status-chip--ready';
		}
		?>
		<div class="<?php echo esc_attr( $classes ); ?>">
			<span aria-hidden="true"><?php echo esc_html( self::get_player_status_icon( $status ) ); ?></span>
			<span class="na-avatar-preview__status-label"><?php echo esc_html( self::get_player_status_label( $status ) ); ?></span>
			<?php if ( $ready ) : ?>
				<span class="na-avatar-preview__ready"><?php esc_html_e( 'Ready to Invite', 'never-alone-core' ); ?></span>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function get_user_available_lobbies_for_status( int $user_id ): array {
		$created_query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'author'         => $user_id,
				'posts_per_page' => 25,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$joined_query  = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 25,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'meta_query'     => self::get_joined_lobbies_meta_query( $user_id ),
			)
		);
		$lobby_ids     = array_merge(
			array_map( 'absint', $created_query->posts ),
			array_map( 'absint', $joined_query->posts )
		);

		return array_values( array_unique( array_filter( $lobby_ids ) ) );
	}

	private static function render_player_status_panel_styles(): void {
		static $printed = false;

		if ( $printed ) {
			return;
		}

		$printed = true;
		?>
		<style>
			.na-player-status-panel {
				background: linear-gradient(145deg, rgba(7, 12, 29, 0.96), rgba(20, 10, 38, 0.92));
				border: 1px solid rgba(0, 229, 255, 0.2);
				border-radius: 18px;
				box-shadow: 0 20px 54px rgba(0, 0, 0, 0.28);
				color: #f8fbff;
				display: grid;
				gap: 18px;
				padding: clamp(18px, 3vw, 26px);
			}

			.na-player-status-panel__preview {
				align-items: center;
				background: rgba(255, 255, 255, 0.05);
				border: 1px solid rgba(255, 255, 255, 0.1);
				border-radius: 14px;
				display: flex;
				flex-wrap: wrap;
				gap: 12px;
				justify-content: space-between;
				padding: 14px;
			}

			.na-player-status-panel__eyebrow {
				color: #7df7ff;
				display: block;
				font-size: 0.74rem;
				font-weight: 900;
				letter-spacing: 0.08em;
				margin-bottom: 8px;
				text-transform: uppercase;
			}

			.na-player-status-panel__form {
				display: grid;
				gap: 14px;
				grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
			}

			.na-player-status-panel__form label {
				color: #b8c7e6;
				display: grid;
				font-size: 0.86rem;
				font-weight: 800;
				gap: 8px;
			}

			.na-player-status-panel__form select {
				background: rgba(7, 12, 29, 0.9);
				border: 1px solid rgba(95, 134, 255, 0.32);
				border-radius: 12px;
				color: #fff;
				min-height: 46px;
				padding: 0 13px;
			}

			.na-player-status-panel__checkbox {
				align-items: center;
				align-self: end;
				background: rgba(255, 255, 255, 0.05);
				border: 1px solid rgba(255, 255, 255, 0.1);
				border-radius: 12px;
				display: flex !important;
				gap: 10px !important;
				min-height: 46px;
				padding: 0 13px;
			}

			.na-player-status-panel__form button {
				align-self: end;
				background: linear-gradient(135deg, #00e5ff, #ff2bd6);
				border: 0;
				border-radius: 12px;
				color: #fff;
				cursor: pointer;
				font-weight: 900;
				min-height: 46px;
				padding: 0 20px;
			}

			.na-player-status-panel__notice,
			.na-player-status-panel__success {
				background: rgba(0, 229, 255, 0.1);
				border: 1px solid rgba(0, 229, 255, 0.25);
				border-radius: 12px;
				color: #dffaff;
				margin: 0;
				padding: 14px 16px;
			}
		</style>
		<?php
	}

	private static function get_user_initials( string $name ): string {
		$words    = preg_split( '/\s+/', trim( wp_strip_all_tags( $name ) ) );
		$initials = '';

		foreach ( is_array( $words ) ? $words : array() as $word ) {
			if ( '' === $word ) {
				continue;
			}

			$initials .= strtoupper( substr( $word, 0, 1 ) );

			if ( strlen( $initials ) >= 2 ) {
				break;
			}
		}

		return $initials ?: 'NA';
	}

	private static function render_avatar_styles(): void {
		if ( ! wp_style_is( 'never-alone-lobby', 'enqueued' ) ) {
			wp_enqueue_style(
				'never-alone-lobby',
				plugin_dir_url( __FILE__ ) . 'assets/lobby.css',
				array(),
				'1.0.0'
			);
		}
	}

	public static function render_player_matches_shortcode( $atts = array() ): string {
		unset( $atts );

		ob_start();
		self::render_player_matches_styles();
		?>
		<section class="na-player-matches">
			<div class="na-matchmaking-intro">
				<h2><?php esc_html_e( 'Find Players Who Play Like You', 'never-alone-core' ); ?></h2>
				<p><?php esc_html_e( 'Never Alone compares your games, platforms, play style, region, and availability to recommend players and lobbies that actually fit.', 'never-alone-core' ); ?></p>
			</div>

			<div class="na-matchmaking-section">
				<div class="na-matchmaking-section__heading">
					<h2><?php esc_html_e( 'Players Who Match Your Style', 'never-alone-core' ); ?></h2>
				</div>
			<?php if ( ! is_user_logged_in() ) : ?>
				<p class="na-player-matches__notice"><?php esc_html_e( 'Please log in to see recommended players.', 'never-alone-core' ); ?></p>
			<?php else : ?>
				<?php
				$current_user_id = get_current_user_id();
				$users           = get_users(
					array(
						'exclude' => array( $current_user_id ),
						'number'  => 50,
						'fields'  => array( 'ID', 'display_name', 'user_login' ),
					)
				);
				$matches         = array();

				foreach ( $users as $user ) {
					$match = self::calculate_player_match_score( $current_user_id, absint( $user->ID ) );

					if ( absint( $match['score'] ) < 25 ) {
						continue;
					}

					$matches[] = array(
						'user'  => $user,
						'match' => $match,
					);
				}

				usort(
					$matches,
					static function ( array $a, array $b ): int {
						return absint( $b['match']['score'] ) <=> absint( $a['match']['score'] );
					}
				);

				$matches = array_slice( $matches, 0, 12 );
				?>

				<?php if ( empty( $matches ) ) : ?>
					<div class="na-player-match-empty">
						<h3><?php esc_html_e( 'No squad matches yet', 'never-alone-core' ); ?></h3>
						<p><?php esc_html_e( 'Complete your match profile, choose your favorite games, and update your availability so Never Alone can recommend better players.', 'never-alone-core' ); ?></p>
						<a href="<?php echo esc_url( home_url( '/match-profile/' ) ); ?>"><?php esc_html_e( 'Update Match Profile', 'never-alone-core' ); ?></a>
					</div>
				<?php else : ?>
					<div class="na-player-match-grid">
						<?php foreach ( $matches as $match_result ) : ?>
							<?php
							$user            = $match_result['user'];
							$matched_user_id = absint( $user->ID );
							$match           = $match_result['match'];
							$display_name    = $user->display_name ?: $user->user_login;
							$score           = absint( $match['score'] );
							$xp              = absint( get_user_meta( $matched_user_id, 'na_xp_total', true ) );
							if ( 0 === $xp ) {
								$xp = absint( get_user_meta( $matched_user_id, 'player_xp', true ) );
							}
							$level = self::get_user_level_from_xp( $xp );
							$rank  = self::get_user_rank_from_xp( $xp );
							?>
							<article class="na-player-match-card">
								<div class="na-player-match-card__header">
									<div class="na-player-match-card__avatar">
										<?php self::render_user_avatar_preview( $matched_user_id ); ?>
									</div>
									<div class="na-player-match-card__identity">
										<h3><?php echo esc_html( $display_name ); ?></h3>
										<span><?php echo esc_html( sprintf( __( 'Level %1$d / %2$s', 'never-alone-core' ), $level, $rank ) ); ?></span>
										<?php self::render_featured_badge( $matched_user_id ); ?>
									</div>
									<div class="na-player-match-card__score">
										<strong><?php echo esc_html( sprintf( __( '%d%%', 'never-alone-core' ), $score ) ); ?></strong>
										<span class="na-player-match-card__quality"><?php echo esc_html( self::get_player_match_quality_label( $score ) ); ?></span>
									</div>
								</div>

								<?php self::render_player_match_chip_summary( $matched_user_id, $match ); ?>
								<?php self::render_player_match_connect_section( $matched_user_id, $match ); ?>
								<?php self::render_player_match_actions( $current_user_id, $matched_user_id ); ?>
							</article>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
			</div>
		</section>
		<?php

		return ob_get_clean();
	}

	private static function render_player_match_tags( string $label, array $values, array $options ): void {
		if ( empty( $values ) ) {
			return;
		}

		?>
		<div class="na-player-match-card__tags">
			<strong><?php echo esc_html( $label ); ?></strong>
			<div>
				<?php foreach ( $values as $value ) : ?>
					<span class="na-match-chip na-match-chip--shared"><?php echo esc_html( self::get_option_label( $value, $options ) ); ?></span>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	private static function render_player_match_chip_summary( int $matched_user_id, array $match ): void {
		?>
		<div class="na-player-match-card__chips">
			<?php self::render_player_match_chip_values( __( 'Shared', 'never-alone-core' ), $match['shared_games'] ?? array(), self::get_match_game_options(), 'shared' ); ?>
			<?php self::render_player_match_chip_values( __( 'Shared', 'never-alone-core' ), $match['shared_platforms'] ?? array(), self::get_match_platform_options(), 'shared' ); ?>
			<?php self::render_player_match_chip_values( __( 'Shared', 'never-alone-core' ), $match['shared_play_styles'] ?? array(), self::get_match_play_style_options(), 'shared' ); ?>
			<?php self::render_player_match_profile_chips( $matched_user_id ); ?>
		</div>
		<?php
	}

	private static function render_player_match_chip_values( string $label, array $values, array $options, string $modifier ): void {
		foreach ( $values as $value ) {
			$value_label = self::get_option_label( $value, $options );

			if ( '' === trim( $value_label ) ) {
				continue;
			}

			self::render_player_match_chip( $label, $value_label, $modifier );
		}
	}

	private static function render_player_match_profile_chips( int $user_id ): void {
		$preferred_mode      = self::get_user_match_string_meta( $user_id, 'na_match_preferred_mode' );
		$lobby_vibe          = self::get_user_match_string_meta( $user_id, 'na_match_lobby_vibe' );
		$language_preference = self::get_saved_match_language_preference( $user_id );
		$age_group           = self::get_saved_match_age_group( $user_id );
		$region              = self::get_user_match_string_meta( $user_id, 'na_region' );
		$voice_preference    = self::get_user_match_string_meta( $user_id, 'na_voice_preference' );

		if ( $preferred_mode ) {
			self::render_player_match_chip( __( 'Mode', 'never-alone-core' ), self::get_option_label( $preferred_mode, self::get_match_preferred_mode_options() ), 'mode' );
		}

		if ( $lobby_vibe ) {
			self::render_player_match_chip( __( 'Vibe', 'never-alone-core' ), self::get_option_label( $lobby_vibe, self::get_match_lobby_vibe_options() ), 'vibe' );
		}

		if ( $language_preference ) {
			$language_label = 'adult_uncensored' === $language_preference
				? __( 'Adult comms', 'never-alone-core' )
				: self::get_option_label( $language_preference, self::get_match_language_preference_options() );
			self::render_player_match_chip( __( 'Comms', 'never-alone-core' ), $language_label, 'comms' );
		}

		if ( $age_group && 'prefer_not_to_say' !== $age_group ) {
			self::render_player_match_chip( __( 'Age', 'never-alone-core' ), self::get_option_label( $age_group, self::get_match_age_group_options() ), 'age' );
		}

		if ( $region ) {
			self::render_player_match_chip( __( 'Region', 'never-alone-core' ), self::get_option_label( $region, self::get_match_region_options() ), 'region' );
		}

		if ( $voice_preference ) {
			self::render_player_match_chip( __( 'Voice', 'never-alone-core' ), self::get_option_label( $voice_preference, self::get_match_voice_options() ), 'voice' );
		}
	}

	private static function render_player_match_chip( string $label, string $value, string $modifier = 'shared' ): void {
		if ( '' === trim( $value ) ) {
			return;
		}

		?>
		<span class="na-match-chip na-match-chip--<?php echo esc_attr( sanitize_html_class( $modifier ) ); ?>">
			<small><?php echo esc_html( $label ); ?>:</small>
			<?php echo esc_html( $value ); ?>
		</span>
		<?php
	}

	private static function get_player_match_quality_label( int $score ): string {
		if ( $score >= 90 ) {
			return __( 'Elite Squad Match', 'never-alone-core' );
		}

		if ( $score >= 75 ) {
			return __( 'Strong Match', 'never-alone-core' );
		}

		if ( $score >= 55 ) {
			return __( 'Good Fit', 'never-alone-core' );
		}

		return __( 'Possible Match', 'never-alone-core' );
	}

	private static function render_player_match_actions( int $viewer_user_id, int $matched_user_id ): void {
		?>
		<div class="na-player-match-card__actions">
			<?php if ( self::are_users_friends( $viewer_user_id, $matched_user_id ) ) : ?>
				<span class="na-player-match-card__status-pill"><?php esc_html_e( 'Friend', 'never-alone-core' ); ?></span>
				<?php self::render_lobby_invite_form( $viewer_user_id, $matched_user_id ); ?>
			<?php elseif ( self::has_pending_friend_request( $viewer_user_id, $matched_user_id ) ) : ?>
				<span class="na-player-match-card__status-pill"><?php esc_html_e( 'Request Sent', 'never-alone-core' ); ?></span>
			<?php elseif ( self::has_pending_friend_request( $matched_user_id, $viewer_user_id ) ) : ?>
				<span class="na-player-match-card__status-pill"><?php esc_html_e( 'Request Sent', 'never-alone-core' ); ?></span>
			<?php else : ?>
				<?php self::render_friend_action_button( 'send_friend_request', $matched_user_id, __( 'Send Friend Request', 'never-alone-core' ) ); ?>
			<?php endif; ?>
			<a class="na-player-match-card__profile-link" href="<?php echo esc_url( get_author_posts_url( $matched_user_id ) ); ?>"><?php esc_html_e( 'View Profile', 'never-alone-core' ); ?></a>
		</div>
		<?php
	}

	private static function render_player_match_comfort_tags( int $matched_user_id ): void {
		$tags = self::get_player_match_comfort_tags( $matched_user_id );

		if ( ! $tags ) {
			return;
		}

		?>
		<div class="na-player-match-card__tags">
			<strong><?php esc_html_e( 'Squad comfort', 'never-alone-core' ); ?></strong>
			<div>
				<?php foreach ( $tags as $tag ) : ?>
					<span><?php echo esc_html( $tag ); ?></span>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	private static function get_player_match_comfort_tags( int $user_id ): array {
		$tags                = array();
		$age_group           = self::get_saved_match_age_group( $user_id );
		$language_preference = self::get_saved_match_language_preference( $user_id );
		$preferred_mode      = self::get_user_match_string_meta( $user_id, 'na_match_preferred_mode' );
		$lobby_vibe          = self::get_user_match_string_meta( $user_id, 'na_match_lobby_vibe' );

		if ( $age_group && 'prefer_not_to_say' !== $age_group ) {
			$tags[] = self::get_option_label( $age_group, self::get_match_age_group_options() );
		}

		if ( $preferred_mode ) {
			$tags[] = self::get_option_label( $preferred_mode, self::get_match_preferred_mode_options() );
		}

		if ( $language_preference ) {
			if ( 'adult_uncensored' === $language_preference ) {
				if ( is_user_logged_in() ) {
					$tags[] = __( 'Adult comms', 'never-alone-core' );
				}
			} else {
				$tags[] = self::get_option_label( $language_preference, self::get_match_language_preference_options() );
			}
		}

		if ( $lobby_vibe ) {
			$tags[] = self::get_option_label( $lobby_vibe, self::get_match_lobby_vibe_options() );
		}

		return array_values( array_filter( $tags ) );
	}

	private static function render_player_match_connect_section( int $matched_user_id, array $match_data ): void {
		$score             = isset( $match_data['score'] ) ? absint( $match_data['score'] ) : 0;
		$visibility        = self::get_user_match_string_meta( $matched_user_id, 'na_contact_visibility' );
		$visibility        = $visibility ?: 'private';
		$friend_preference = self::get_user_match_string_meta( $matched_user_id, 'na_friend_request_preference' );
		$handles           = self::get_visible_gamertag_handles( $matched_user_id, $visibility, $score );
		$preference_label  = $friend_preference ? self::get_option_label( $friend_preference, self::get_friend_request_preference_options() ) : __( 'Friend request preference not set', 'never-alone-core' );

		?>
		<div class="na-player-match-card__connect">
			<strong><?php esc_html_e( 'Connect', 'never-alone-core' ); ?></strong>
			<p class="na-player-match-card__friend-preference"><?php echo esc_html( $preference_label ); ?></p>
			<?php if ( $handles ) : ?>
				<div class="na-player-match-card__handles">
					<?php foreach ( $handles as $handle ) : ?>
						<span class="na-player-match-card__handle">
							<strong><?php echo esc_html( $handle['label'] ); ?></strong>
							<span><?php echo esc_html( $handle['value'] ); ?></span>
						</span>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function get_visible_gamertag_handles( int $user_id, string $visibility, int $match_score ): array {
		if ( 'private' === $visibility ) {
			return array();
		}

		if ( 'matched_players' === $visibility && $match_score < 50 ) {
			return array();
		}

		if ( 'lobby_members' === $visibility && $match_score < 50 ) {
			// TODO: Replace this MVP score gate with true shared lobby-member validation.
			return array();
		}

		if ( ! in_array( $visibility, array( 'everyone', 'logged_in_users', 'matched_players', 'lobby_members' ), true ) ) {
			return array();
		}

		$handles = array();

		foreach ( self::get_gamertag_field_labels() as $field_key => $field_label ) {
			$value = get_user_meta( $user_id, $field_key, true );
			$value = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';

			if ( '' === $value ) {
				continue;
			}

			$handles[] = array(
				'label' => $field_label,
				'value' => $value,
			);
		}

		return $handles;
	}

	public static function render_recommended_lobbies_shortcode( $atts = array() ): string {
		unset( $atts );

		ob_start();
		self::render_recommended_lobbies_styles();
		?>
		<section class="na-recommended-lobbies">
			<div class="na-matchmaking-section">
				<div class="na-matchmaking-section__heading">
					<h2><?php esc_html_e( 'Recommended Lobbies For You', 'never-alone-core' ); ?></h2>
				</div>
			<?php if ( ! is_user_logged_in() ) : ?>
				<p class="na-recommended-lobbies__notice"><?php esc_html_e( 'Please log in to see recommended lobbies.', 'never-alone-core' ); ?></p>
			<?php else : ?>
				<?php
				$user_id         = get_current_user_id();
				$recommendations = self::get_recommended_lobbies_for_user( $user_id, 12 );
				?>

				<?php if ( empty( $recommendations ) ) : ?>
					<div class="na-recommended-lobby-empty">
						<h3><?php esc_html_e( 'No recommended lobbies yet', 'never-alone-core' ); ?></h3>
						<p><?php esc_html_e( 'Complete your match profile or create a lobby so Never Alone can start finding better squad matches for you.', 'never-alone-core' ); ?></p>
						<div class="na-recommended-lobby-card__actions">
							<a href="<?php echo esc_url( home_url( '/match-profile/' ) ); ?>"><?php esc_html_e( 'Update Match Profile', 'never-alone-core' ); ?></a>
							<a href="<?php echo esc_url( home_url( '/create-lobby/' ) ); ?>"><?php esc_html_e( 'Create Lobby', 'never-alone-core' ); ?></a>
						</div>
					</div>
				<?php else : ?>
					<div class="na-recommended-lobby-grid">
						<?php foreach ( $recommendations as $recommendation ) : ?>
							<?php
							$lobby_id        = absint( $recommendation['lobby_id'] );
							$match           = $recommendation['match'];
							$game_name       = self::get_lobby_meta_value( $lobby_id, '_game_name', 'game_name' );
							$platform        = self::get_lobby_meta_value( $lobby_id, '_platform', 'platform' );
							$max_players     = absint( self::get_lobby_meta_value( $lobby_id, '_max_players', 'max_players' ) );
							$current_players = absint( self::get_lobby_meta_value( $lobby_id, '_current_players', 'current_players' ) );
							$start_time      = self::get_lobby_meta_value( $lobby_id, '_start_time', 'start_time' );
							$game_label      = self::get_option_label( $game_name, self::get_game_options() );
							$platform_label  = self::get_option_label( $platform, self::get_platform_options() );
							$host_id         = absint( get_post_field( 'post_author', $lobby_id ) );
							$host            = $host_id ? get_user_by( 'id', $host_id ) : false;
							$host_name       = $host ? $host->display_name : __( 'Unknown host', 'never-alone-core' );
							$score           = absint( $match['score'] ?? 0 );
							$reasons         = array_slice( array_unique( array_map( 'sanitize_text_field', (array) ( $match['reasons'] ?? array() ) ) ), 0, 7 );
							$can_join        = self::rest_current_user_can_join_lobby( $lobby_id );
							?>
							<article class="na-recommended-lobby-card">
								<div class="na-recommended-lobby-card__header">
									<div>
										<h3><?php echo esc_html( get_the_title( $lobby_id ) ); ?></h3>
										<span><?php esc_html_e( 'Recommended for you', 'never-alone-core' ); ?></span>
									</div>
									<strong class="na-recommended-lobby-card__score"><?php echo esc_html( $score ); ?>%</strong>
								</div>
								<div class="na-recommended-lobby-card__meta">
									<span><strong><?php esc_html_e( 'Game', 'never-alone-core' ); ?></strong><?php echo esc_html( $game_label ?: __( 'Game TBD', 'never-alone-core' ) ); ?></span>
									<span><strong><?php esc_html_e( 'Platform', 'never-alone-core' ); ?></strong><?php echo esc_html( $platform_label ?: __( 'Platform TBD', 'never-alone-core' ) ); ?></span>
									<span><strong><?php esc_html_e( 'Players', 'never-alone-core' ); ?></strong><?php echo esc_html( $max_players ? sprintf( '%1$d/%2$d', $current_players, $max_players ) : (string) $current_players ); ?></span>
									<span><strong><?php esc_html_e( 'Starts', 'never-alone-core' ); ?></strong><?php echo esc_html( self::format_lobby_start_time( (string) $start_time ) ); ?></span>
									<span><strong><?php esc_html_e( 'Host', 'never-alone-core' ); ?></strong><?php echo esc_html( $host_name ); ?></span>
								</div>
								<?php if ( $reasons ) : ?>
									<div class="na-recommended-lobby-card__chips">
										<?php foreach ( $reasons as $reason ) : ?>
											<span class="na-recommendation-chip"><?php echo esc_html( $reason ); ?></span>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
								<div class="na-recommended-lobby-card__actions">
									<a href="<?php echo esc_url( get_permalink( $lobby_id ) ); ?>"><?php esc_html_e( 'View Lobby', 'never-alone-core' ); ?></a>
									<?php if ( $can_join ) : ?>
										<form method="post">
											<?php wp_nonce_field( self::get_join_nonce_action( $lobby_id ), self::JOIN_NONCE_NAME ); ?>
											<input type="hidden" name="vr_join_lobby_action" value="<?php echo esc_attr( self::JOIN_ACTION ); ?>">
											<input type="hidden" name="vr_lobby_id" value="<?php echo esc_attr( $lobby_id ); ?>">
											<button type="submit"><?php esc_html_e( 'Join Lobby', 'never-alone-core' ); ?></button>
										</form>
									<?php endif; ?>
								</div>
							</article>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			<?php endif; ?>
			</div>
		</section>
		<?php

		return ob_get_clean();
	}

	private static function render_match_checkbox_field( string $field_key, string $label, array $options, array $saved_values ): void {
		?>
		<fieldset class="na-match-profile__field na-match-field-card">
			<legend><?php echo esc_html( $label ); ?></legend>
			<div class="na-match-profile__checkboxes na-match-checkbox-list">
				<?php foreach ( $options as $option_value => $option_label ) : ?>
					<label class="na-match-checkbox-card">
						<input
							type="checkbox"
							name="<?php echo esc_attr( $field_key ); ?>[]"
							value="<?php echo esc_attr( $option_value ); ?>"
							<?php checked( in_array( $option_value, $saved_values, true ) ); ?>
						>
						<span><?php echo esc_html( $option_label ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?php
	}

	private static function render_match_checkbox_cards( string $field_key, string $label, array $options, array $saved_values ): void {
		?>
		<fieldset class="na-match-checkbox-list na-match-checkbox-list--cards">
			<legend class="screen-reader-text"><?php echo esc_html( $label ); ?></legend>
			<?php foreach ( $options as $option_value => $option_label ) : ?>
				<label class="na-match-checkbox-card">
					<input
						type="checkbox"
						name="<?php echo esc_attr( $field_key ); ?>[]"
						value="<?php echo esc_attr( $option_value ); ?>"
						<?php checked( in_array( $option_value, $saved_values, true ) ); ?>
					>
					<span><?php echo esc_html( $option_label ); ?></span>
				</label>
			<?php endforeach; ?>
		</fieldset>
		<?php
	}

	private static function render_match_select_field( string $field_key, string $label, array $options, string $saved_value, array $disabled_values = array() ): void {
		?>
		<div class="na-match-profile__field na-match-field-card">
			<label for="<?php echo esc_attr( $field_key ); ?>"><?php echo esc_html( $label ); ?></label>
			<select id="<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $field_key ); ?>">
				<option value=""><?php esc_html_e( 'Select an option', 'never-alone-core' ); ?></option>
				<?php foreach ( $options as $option_value => $option_label ) : ?>
					<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $saved_value, $option_value ); ?> <?php disabled( in_array( $option_value, $disabled_values, true ) ); ?>>
						<?php echo esc_html( $option_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}

	private static function render_match_text_field( string $field_key, string $label, $saved_value ): void {
		$saved_value = is_scalar( $saved_value ) ? sanitize_text_field( (string) $saved_value ) : '';
		?>
		<div class="na-match-profile__field na-match-field-card">
			<label for="<?php echo esc_attr( $field_key ); ?>"><?php echo esc_html( $label ); ?></label>
			<input id="<?php echo esc_attr( $field_key ); ?>" type="text" name="<?php echo esc_attr( $field_key ); ?>" value="<?php echo esc_attr( $saved_value ); ?>">
		</div>
		<?php
	}

	private static function get_saved_match_select_value( int $user_id, string $meta_key, array $allowed_options ): string {
		$value = get_user_meta( $user_id, $meta_key, true );

		if ( is_array( $value ) ) {
			return '';
		}

		$value = sanitize_key( $value );

		return array_key_exists( $value, $allowed_options ) ? $value : '';
	}

	private static function get_saved_match_age_group( int $user_id ): string {
		$value = self::get_saved_match_select_value( $user_id, 'na_match_age_group', self::get_match_age_group_options() );

		return $value ?: 'prefer_not_to_say';
	}

	private static function get_saved_match_language_preference( int $user_id ): string {
		$age_group = self::get_saved_match_age_group( $user_id );
		$value     = self::get_saved_match_select_value( $user_id, 'na_match_language_preference', self::get_match_language_preference_options() );

		return self::normalize_match_language_preference_for_age( $value ?: 'casual', $age_group );
	}

	private static function normalize_match_language_preference_for_age( string $language_preference, string $age_group ): string {
		$language_preference = self::sanitize_match_select_field( $language_preference, self::get_match_language_preference_options() ) ?: 'casual';
		$age_group           = self::sanitize_match_select_field( $age_group, self::get_match_age_group_options() ) ?: 'prefer_not_to_say';

		if ( 'under_18' === $age_group && 'adult_uncensored' === $language_preference ) {
			return 'casual';
		}

		return $language_preference;
	}

	private static function is_adult_match_age_group( string $age_group ): bool {
		return in_array( $age_group, array( '18_24', '25_34', '35_44', '45_plus' ), true );
	}

	private static function sanitize_match_select_field( $value, array $allowed_options ): string {
		if ( is_array( $value ) ) {
			return '';
		}

		$value = sanitize_key( wp_unslash( $value ) );

		return array_key_exists( $value, $allowed_options ) ? $value : '';
	}

	public static function sanitize_match_array_field( $values, $allowed_options ): array {
		if ( ! is_array( $values ) ) {
			return array();
		}

		$allowed_values = array_keys( is_array( $allowed_options ) ? $allowed_options : array() );
		$values         = array_filter(
			array_map(
				static function ( $value ): string {
					return is_scalar( $value ) ? sanitize_key( (string) $value ) : '';
				},
				$values
			)
		);
		$values         = array_intersect( $values, $allowed_values );

		return array_values( array_unique( $values ) );
	}

	private static function calculate_player_match_score( int $user_a_id, int $user_b_id ): array {
		$shared_games        = array_values( array_intersect( self::get_user_match_array_meta( $user_a_id, 'na_game_collection' ), self::get_user_match_array_meta( $user_b_id, 'na_game_collection' ) ) );
		$shared_platforms    = array_values( array_intersect( self::get_user_match_array_meta( $user_a_id, 'na_platforms' ), self::get_user_match_array_meta( $user_b_id, 'na_platforms' ) ) );
		$shared_play_styles  = array_values( array_intersect( self::get_user_match_array_meta( $user_a_id, 'na_play_styles' ), self::get_user_match_array_meta( $user_b_id, 'na_play_styles' ) ) );
		$shared_availability = array_values( array_intersect( self::get_user_match_array_meta( $user_a_id, 'na_availability' ), self::get_user_match_array_meta( $user_b_id, 'na_availability' ) ) );
		$user_a_skill        = self::get_user_match_string_meta( $user_a_id, 'na_skill_level' );
		$user_b_skill        = self::get_user_match_string_meta( $user_b_id, 'na_skill_level' );
		$user_a_region       = self::get_user_match_string_meta( $user_a_id, 'na_region' );
		$user_b_region       = self::get_user_match_string_meta( $user_b_id, 'na_region' );
		$user_a_age_group    = self::get_saved_match_age_group( $user_a_id );
		$user_b_age_group    = self::get_saved_match_age_group( $user_b_id );
		$user_a_language     = self::get_saved_match_language_preference( $user_a_id );
		$user_b_language     = self::get_saved_match_language_preference( $user_b_id );

		$skill_match = '' !== $user_a_skill && '' !== $user_b_skill && $user_a_skill === $user_b_skill;
		$region_match = '' !== $user_a_region && '' !== $user_b_region && $user_a_region === $user_b_region;
		$language_boost = self::get_match_language_preference_score( $user_a_language, $user_b_language, $user_a_age_group, $user_b_age_group );
		$age_boost      = self::get_match_age_group_score( $user_a_age_group, $user_b_age_group );

		if (
			( 'under_18' === $user_a_age_group && 'adult_uncensored' === $user_b_language )
			|| ( 'under_18' === $user_b_age_group && 'adult_uncensored' === $user_a_language )
		) {
			return array(
				'score'               => 0,
				'shared_games'        => $shared_games,
				'shared_platforms'    => $shared_platforms,
				'shared_play_styles'  => $shared_play_styles,
				'shared_availability' => $shared_availability,
				'skill_match'         => $skill_match,
				'region_match'        => $region_match,
				'language_match'      => false,
				'age_group_match'     => false,
			);
		}

		$score  = min( count( $shared_games ) * 10, 35 );
		$score += min( count( $shared_platforms ) * 10, 20 );
		$score += min( count( $shared_play_styles ) * 5, 20 );
		$score += min( count( $shared_availability ) * 5, 10 );
		$score += $language_boost;
		$score += $age_boost;

		if ( $skill_match ) {
			$score += 10;
		} elseif ( '' !== $user_a_skill && '' !== $user_b_skill ) {
			$score += 5;
		}

		if ( $region_match ) {
			$score += 5;
		} elseif ( '' !== $user_a_region && '' !== $user_b_region && ( 'global' === $user_a_region || 'global' === $user_b_region ) ) {
			$score += 3;
		}

		return array(
			'score'               => min( 100, absint( $score ) ),
			'shared_games'        => $shared_games,
			'shared_platforms'    => $shared_platforms,
			'shared_play_styles'  => $shared_play_styles,
			'shared_availability' => $shared_availability,
			'skill_match'         => $skill_match,
			'region_match'        => $region_match,
			'language_match'      => $language_boost > 0,
			'age_group_match'     => $age_boost > 0,
		);
	}

	private static function get_match_language_preference_score( string $language_a, string $language_b, string $age_group_a, string $age_group_b ): int {
		if ( '' === $language_a || '' === $language_b ) {
			return 0;
		}

		if ( 'adult_uncensored' === $language_a || 'adult_uncensored' === $language_b ) {
			return (
				'adult_uncensored' === $language_a
				&& 'adult_uncensored' === $language_b
				&& self::is_adult_match_age_group( $age_group_a )
				&& self::is_adult_match_age_group( $age_group_b )
			) ? 8 : 0;
		}

		if ( $language_a === $language_b ) {
			return 8;
		}

		$pair = array( $language_a, $language_b );
		sort( $pair );
		$pair_key = implode( ':', $pair );

		$scores = array(
			'clean:stream_friendly'  => 6,
			'clean:quiet'            => 5,
			'casual:stream_friendly' => 4,
		);

		return absint( $scores[ $pair_key ] ?? 0 );
	}

	private static function get_match_age_group_score( string $age_group_a, string $age_group_b ): int {
		if (
			'' === $age_group_a
			|| '' === $age_group_b
			|| 'prefer_not_to_say' === $age_group_a
			|| 'prefer_not_to_say' === $age_group_b
		) {
			return 0;
		}

		if ( $age_group_a === $age_group_b ) {
			return 5;
		}

		$adult_order = array( '18_24', '25_34', '35_44', '45_plus' );
		$a_index     = array_search( $age_group_a, $adult_order, true );
		$b_index     = array_search( $age_group_b, $adult_order, true );

		if ( false !== $a_index && false !== $b_index && 1 === absint( $a_index - $b_index ) ) {
			return 3;
		}

		return 0;
	}

	private static function generate_match_summary_placeholder( int $current_user_id, int $matched_user_id, array $match_data ): string {
		unset( $current_user_id, $matched_user_id );

		$score           = isset( $match_data['score'] ) ? absint( $match_data['score'] ) : 0;
		$shared_games    = isset( $match_data['shared_games'] ) && is_array( $match_data['shared_games'] ) ? $match_data['shared_games'] : array();
		$shared_platforms = isset( $match_data['shared_platforms'] ) && is_array( $match_data['shared_platforms'] ) ? $match_data['shared_platforms'] : array();
		$shared_styles   = isset( $match_data['shared_play_styles'] ) && is_array( $match_data['shared_play_styles'] ) ? $match_data['shared_play_styles'] : array();
		$reasons         = array();

		foreach ( array_slice( $shared_games, 0, 2 ) as $game ) {
			$reasons[] = self::get_option_label( sanitize_key( $game ), self::get_match_game_options() );
		}

		foreach ( array_slice( $shared_platforms, 0, 1 ) as $platform ) {
			$reasons[] = self::get_option_label( sanitize_key( $platform ), self::get_match_platform_options() );
		}

		if ( $shared_styles ) {
			$style_labels = array();

			foreach ( array_slice( $shared_styles, 0, 2 ) as $style ) {
				$style_labels[] = self::get_option_label( sanitize_key( $style ), self::get_match_play_style_options() );
			}

			if ( $style_labels ) {
				$reasons[] = sprintf(
					/* translators: %s: comma-separated play style labels. */
					__( '%s play styles', 'never-alone-core' ),
					self::format_match_summary_list( $style_labels )
				);
			}
		}

		if ( ! $reasons ) {
			return sprintf(
				/* translators: %d: match score percentage. */
				__( 'You are a potential match with a %d%% compatibility score.', 'never-alone-core' ),
				$score
			);
		}

		$strength = $score >= 70 ? __( 'strong', 'never-alone-core' ) : __( 'good', 'never-alone-core' );

		return sprintf(
			/* translators: 1: match strength, 2: readable list of shared match reasons. */
			__( 'You are a %1$s match because you share %2$s.', 'never-alone-core' ),
			$strength,
			self::format_match_summary_list( $reasons )
		);
	}

	private static function format_match_summary_list( array $items ): string {
		$items = array_values(
			array_filter(
				array_map(
					static function ( $item ): string {
						return trim( wp_strip_all_tags( (string) $item ) );
					},
					$items
				)
			)
		);

		if ( count( $items ) < 2 ) {
			return $items[0] ?? '';
		}

		if ( 2 === count( $items ) ) {
			return sprintf(
				/* translators: 1: first list item, 2: second list item. */
				__( '%1$s and %2$s', 'never-alone-core' ),
				$items[0],
				$items[1]
			);
		}

		$last = array_pop( $items );

		return sprintf(
			/* translators: 1: comma-separated list items, 2: final list item. */
			__( '%1$s, and %2$s', 'never-alone-core' ),
			implode( ', ', $items ),
			$last
		);
	}

	private static function get_user_match_array_meta( int $user_id, string $meta_key ): array {
		$allowed_options = array();

		switch ( $meta_key ) {
			case 'na_game_collection':
				$allowed_options = self::get_match_game_options();
				break;
			case 'na_platforms':
				$allowed_options = self::get_match_platform_options();
				break;
			case 'na_play_styles':
				$allowed_options = self::get_match_play_style_options();
				break;
			case 'na_availability':
				$allowed_options = self::get_match_availability_options();
				break;
		}

		if ( ! $allowed_options ) {
			return array();
		}

		return self::sanitize_match_array_field( get_user_meta( $user_id, $meta_key, true ), $allowed_options );
	}

	private static function get_user_match_string_meta( int $user_id, string $meta_key ): string {
		$allowed_options = array();

		switch ( $meta_key ) {
			case 'na_skill_level':
				$allowed_options = self::get_match_skill_options();
				break;
			case 'na_region':
				$allowed_options = self::get_match_region_options();
				break;
			case 'na_voice_preference':
				$allowed_options = self::get_match_voice_options();
				break;
			case 'na_match_age_group':
				$allowed_options = self::get_match_age_group_options();
				break;
			case 'na_match_language_preference':
				$allowed_options = self::get_match_language_preference_options();
				break;
			case 'na_match_preferred_mode':
				$allowed_options = self::get_match_preferred_mode_options();
				break;
			case 'na_match_lobby_vibe':
				$allowed_options = self::get_match_lobby_vibe_options();
				break;
			case 'na_friend_request_preference':
				$allowed_options = self::get_friend_request_preference_options();
				break;
			case 'na_contact_visibility':
				$allowed_options = self::get_contact_visibility_options();
				break;
		}

		if ( ! $allowed_options ) {
			return '';
		}

		$value = get_user_meta( $user_id, $meta_key, true );

		if ( is_array( $value ) ) {
			return '';
		}

		$value = sanitize_key( (string) $value );

		return array_key_exists( $value, $allowed_options ) ? $value : '';
	}

	private static function calculate_user_lobby_match_score( int $user_id, int $lobby_id ): array {
		return self::score_lobby_for_user_profile( $lobby_id, self::get_user_match_profile_data( $user_id ) );
	}

	private static function get_user_match_profile_data( int $user_id ): array {
		return array(
			'games'              => self::get_user_match_array_meta( $user_id, 'na_game_collection' ),
			'platforms'          => self::get_user_match_array_meta( $user_id, 'na_platforms' ),
			'play_styles'        => self::get_user_match_array_meta( $user_id, 'na_play_styles' ),
			'skill_level'        => self::get_user_match_string_meta( $user_id, 'na_skill_level' ),
			'region'             => self::get_user_match_string_meta( $user_id, 'na_region' ),
			'voice_preference'   => self::get_user_match_string_meta( $user_id, 'na_voice_preference' ),
			'availability'       => self::get_user_match_array_meta( $user_id, 'na_availability' ),
			'age_group'          => self::get_saved_match_age_group( $user_id ),
			'comms_preference'   => self::get_saved_match_language_preference( $user_id ),
			'preferred_mode'     => self::get_user_match_string_meta( $user_id, 'na_match_preferred_mode' ),
			'lobby_vibe'         => self::get_user_match_string_meta( $user_id, 'na_match_lobby_vibe' ),
		);
	}

	private static function get_recommended_lobbies_for_user( int $user_id, int $limit = 12 ): array {
		if ( ! $user_id ) {
			return array();
		}

		$profile = self::get_user_match_profile_data( $user_id );
		$query   = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 100,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$recommendations = array();

		foreach ( $query->posts as $post_id ) {
			$lobby_id = absint( $post_id );
			$match    = self::score_lobby_for_user_profile( $lobby_id, $profile );

			if ( ! empty( $match['excluded'] ) || absint( $match['score'] ) < 20 ) {
				continue;
			}

			$recommendations[] = array(
				'lobby_id' => $lobby_id,
				'match'    => $match,
			);
		}

		usort(
			$recommendations,
			static function ( array $a, array $b ): int {
				$score_compare = absint( $b['match']['score'] ) <=> absint( $a['match']['score'] );

				if ( 0 !== $score_compare ) {
					return $score_compare;
				}

				$a_start = strtotime( (string) self::get_lobby_meta_value( absint( $a['lobby_id'] ), '_start_time', 'start_time' ) ) ?: 0;
				$b_start = strtotime( (string) self::get_lobby_meta_value( absint( $b['lobby_id'] ), '_start_time', 'start_time' ) ) ?: 0;

				return $a_start <=> $b_start;
			}
		);

		return array_slice( $recommendations, 0, max( 1, absint( $limit ) ) );
	}

	private static function score_lobby_for_user_profile( int $lobby_id, array $profile ): array {
		$raw_status      = sanitize_key( (string) ( self::get_lobby_meta_value( $lobby_id, '_lobby_status', 'lobby_status' ) ) );
		$status          = self::get_lobby_status( $lobby_id );
		$current_players = absint( self::get_lobby_meta_value( $lobby_id, '_current_players', 'current_players' ) );
		$max_players     = absint( self::get_lobby_meta_value( $lobby_id, '_max_players', 'max_players' ) );

		if ( in_array( $status, array( 'Full', 'Cancelled' ), true ) || in_array( $raw_status, array( 'full', 'closed', 'cancelled', 'canceled' ), true ) || ( $max_players > 0 && $current_players >= $max_players ) ) {
			return array(
				'score'     => 0,
				'reasons'   => array(),
				'excluded'  => true,
			);
		}

		$lobby_game     = self::normalize_lobby_value_for_match( self::get_lobby_meta_value( $lobby_id, '_game_name', 'game_name' ) );
		$lobby_platform = self::normalize_lobby_value_for_match( self::get_lobby_meta_value( $lobby_id, '_platform', 'platform' ) );
		$lobby_skill    = self::normalize_lobby_value_for_match( self::get_lobby_meta_value( $lobby_id, '_skill_level', 'skill_level' ) );
		$lobby_region   = self::normalize_lobby_value_for_match( self::get_lobby_meta_value( $lobby_id, '_region', 'region' ) );
		$lobby_voice    = self::normalize_lobby_value_for_match( self::get_lobby_meta_value( $lobby_id, '_voice_chat', 'voice_chat' ) );
		$mic_required   = self::normalize_lobby_value_for_match( self::get_lobby_meta_value( $lobby_id, '_mic_required', 'mic_required' ) );
		$hub_type       = self::get_lobby_hub_type( $lobby_id );
		$start_time     = (string) self::get_lobby_meta_value( $lobby_id, '_start_time', 'start_time' );
		$lobby_text     = self::get_lobby_match_text( $lobby_id, $lobby_game, $lobby_platform, $lobby_skill, $hub_type );
		$score          = 0;
		$reasons        = array();
		$reason_slugs   = array();
		$matched_game   = '';
		$matched_platform = '';
		$skill_match    = false;
		$hub_match      = false;
		$region_match   = false;
		$voice_match    = false;

		if ( $lobby_game && in_array( $lobby_game, (array) ( $profile['games'] ?? array() ), true ) ) {
			$score       += 30;
			$matched_game = $lobby_game;
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'game_match', __( 'Game match', 'never-alone-core' ) );
		}

		if ( $lobby_platform && in_array( $lobby_platform, (array) ( $profile['platforms'] ?? array() ), true ) ) {
			$score            += 20;
			$matched_platform = $lobby_platform;
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'platform_match', __( 'Platform match', 'never-alone-core' ) );
		}

		if ( 'cross_platform' === $lobby_platform || 'cross_platform' === $hub_type || in_array( 'cross_platform', (array) ( $profile['platforms'] ?? array() ), true ) ) {
			$score    += 10;
			$hub_match = true;
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'cross_platform', __( 'Cross-platform', 'never-alone-core' ) );
		}

		if ( $lobby_skill && ! empty( $profile['skill_level'] ) && $lobby_skill === $profile['skill_level'] ) {
			$score      += 10;
			$skill_match = true;
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'skill_fit', __( 'Skill fit', 'never-alone-core' ) );
		}

		foreach ( (array) ( $profile['play_styles'] ?? array() ) as $play_style ) {
			if ( self::lobby_text_has_match_cue( $lobby_text, $play_style ) ) {
				$score += 10;
				self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'play_style_' . sanitize_key( $play_style ), self::get_lobby_play_style_reason_label( $play_style ) );
			}
		}

		if ( $lobby_region && ! empty( $profile['region'] ) && $lobby_region === $profile['region'] ) {
			$score       += 8;
			$region_match = true;
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'same_region', __( 'Same region', 'never-alone-core' ) );
		}

		if ( self::is_lobby_voice_compatible( (string) ( $profile['voice_preference'] ?? '' ), $lobby_voice ?: $mic_required ) ) {
			$score      += 5;
			$voice_match = true;
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'voice_fit', __( 'Voice fit', 'never-alone-core' ) );
		}

		if ( self::is_lobby_start_time_available( $start_time, (array) ( $profile['availability'] ?? array() ) ) ) {
			$score += 10;
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'availability_fit', self::is_lobby_start_time_tonight( $start_time ) ? __( 'Starts tonight', 'never-alone-core' ) : __( 'Availability fit', 'never-alone-core' ) );
		}

		if ( 'Open' === $status ) {
			$score += 10;
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'open_lobby', __( 'Open lobby', 'never-alone-core' ) );
		}

		$score += self::score_lobby_preferred_mode_fit( (string) ( $profile['preferred_mode'] ?? '' ), $lobby_text, $lobby_game, $hub_type, $reasons, $reason_slugs );
		$score += self::score_lobby_vibe_fit( (string) ( $profile['lobby_vibe'] ?? '' ), $lobby_text, $reasons, $reason_slugs );

		return array(
			'score'            => min( 100, absint( $score ) ),
			'reasons'          => $reasons,
			'reason_slugs'     => $reason_slugs,
			'matched_game'     => $matched_game,
			'matched_platform' => $matched_platform,
			'skill_match'      => $skill_match,
			'hub_match'        => $hub_match,
			'region_match'     => $region_match,
			'voice_match'      => $voice_match,
			'excluded'         => false,
		);
	}

	private static function add_lobby_recommendation_reason( array &$reasons, array &$reason_slugs, string $slug, string $label ): void {
		$slug = sanitize_key( $slug );

		if ( ! $slug || in_array( $slug, $reason_slugs, true ) ) {
			return;
		}

		$reason_slugs[] = $slug;
		$reasons[]      = $label;
	}

	private static function get_lobby_match_text( int $lobby_id, string $game, string $platform, string $skill, string $hub_type ): string {
		$values = array(
			get_the_title( $lobby_id ),
			get_post_field( 'post_content', $lobby_id ),
			$game,
			$platform,
			$skill,
			$hub_type,
			self::get_lobby_meta_value( $lobby_id, '_region', 'region' ),
			self::get_lobby_meta_value( $lobby_id, '_voice_chat', 'voice_chat' ),
			self::get_lobby_meta_value( $lobby_id, '_mic_required', 'mic_required' ),
		);

		return strtolower( str_replace( array( '-', '_' ), ' ', implode( ' ', array_map( 'sanitize_text_field', array_filter( $values, 'is_scalar' ) ) ) ) );
	}

	private static function lobby_text_has_match_cue( string $text, string $cue ): bool {
		$cue_words = array(
			'casual'            => array( 'casual', 'chill', 'no pressure' ),
			'competitive'       => array( 'competitive', 'ranked', 'sweat', 'pvp' ),
			'tactical'          => array( 'tactical', 'raid', 'extraction', 'objective' ),
			'co_op_focused'     => array( 'co op', 'coop', 'cooperative', 'pve' ),
			'social_chill'      => array( 'social', 'chill', 'hangout', 'open' ),
			'beginner_friendly' => array( 'beginner', 'new player', 'teaching', 'guide' ),
			'objective_focused' => array( 'objective', 'mission', 'raid' ),
			'aggressive'        => array( 'aggressive', 'push', 'rush' ),
			'stealthy'          => array( 'stealth', 'sneak' ),
			'strategic'         => array( 'strategic', 'strategy', 'tactical' ),
			'explorer'          => array( 'explore', 'quest', 'adventure' ),
			'grinder'           => array( 'grind', 'farm', 'leveling' ),
			'teacher_guide'     => array( 'teacher', 'teaching', 'guide', 'mentor' ),
		);

		foreach ( $cue_words[ $cue ] ?? array( str_replace( '_', ' ', $cue ) ) as $word ) {
			if ( false !== strpos( $text, $word ) ) {
				return true;
			}
		}

		return false;
	}

	private static function get_lobby_play_style_reason_label( string $play_style ): string {
		$labels = array(
			'casual'            => __( 'Casual fit', 'never-alone-core' ),
			'competitive'       => __( 'Competitive fit', 'never-alone-core' ),
			'tactical'          => __( 'Tactical fit', 'never-alone-core' ),
			'co_op_focused'     => __( 'Co-op fit', 'never-alone-core' ),
			'social_chill'      => __( 'Social fit', 'never-alone-core' ),
			'beginner_friendly' => __( 'Beginner-friendly', 'never-alone-core' ),
			'objective_focused' => __( 'Objective fit', 'never-alone-core' ),
			'teacher_guide'     => __( 'Teaching fit', 'never-alone-core' ),
		);

		return $labels[ $play_style ] ?? __( 'Play style fit', 'never-alone-core' );
	}

	private static function is_lobby_voice_compatible( string $voice_preference, string $lobby_voice ): bool {
		if ( '' === $voice_preference || '' === $lobby_voice ) {
			return false;
		}

		$voice_text = str_replace( '_', ' ', sanitize_key( $lobby_voice ) );

		if ( 'text_only' === $voice_preference ) {
			return false !== strpos( $voice_text, 'text' ) || false !== strpos( $voice_text, 'no mic' );
		}

		if ( in_array( $voice_preference, array( 'quiet_player', 'mic_optional' ), true ) ) {
			return false === strpos( $voice_text, 'required' );
		}

		return true;
	}

	private static function is_lobby_start_time_available( string $start_time, array $availability ): bool {
		if ( ! $start_time || ! $availability || in_array( 'flexible', $availability, true ) ) {
			return (bool) $start_time && in_array( 'flexible', $availability, true );
		}

		$timestamp = strtotime( $start_time );

		if ( ! $timestamp ) {
			return false;
		}

		$hour       = absint( wp_date( 'G', $timestamp ) );
		$is_weekend = in_array( wp_date( 'N', $timestamp ), array( '6', '7' ), true );

		if ( $is_weekend && in_array( 'weekends', $availability, true ) ) {
			return true;
		}

		if ( $hour >= 5 && $hour < 12 && in_array( 'weekday_mornings', $availability, true ) ) {
			return true;
		}

		if ( $hour >= 12 && $hour < 17 && in_array( 'weekday_afternoons', $availability, true ) ) {
			return true;
		}

		if ( $hour >= 17 && $hour < 22 && in_array( 'weekday_evenings', $availability, true ) ) {
			return true;
		}

		return ( $hour >= 22 || $hour < 5 ) && in_array( 'late_night', $availability, true );
	}

	private static function is_lobby_start_time_tonight( string $start_time ): bool {
		$timestamp = strtotime( $start_time );

		if ( ! $timestamp ) {
			return false;
		}

		$today = wp_date( 'Y-m-d', current_time( 'timestamp' ) );
		$hour  = absint( wp_date( 'G', $timestamp ) );

		return $today === wp_date( 'Y-m-d', $timestamp ) && $hour >= 17;
	}

	private static function score_lobby_preferred_mode_fit( string $mode, string $text, string $game, string $hub_type, array &$reasons, array &$reason_slugs ): int {
		$mode = sanitize_key( $mode );

		if ( ! $mode ) {
			return 0;
		}

		$is_pve        = self::lobby_text_contains_any( $text, array( 'pve', 'co op', 'coop', 'cooperative', 'mission' ) );
		$is_pvp        = self::lobby_text_contains_any( $text, array( 'pvp', 'competitive', 'ranked', 'battle royale' ) );
		$is_social     = self::lobby_text_contains_any( $text, array( 'social', 'chill', 'hangout', 'vrchat', 'rec room' ) ) || 'cross_platform' === $hub_type;
		$is_extraction = self::is_extraction_lobby_match( $text, $game );

		if ( 'pve' === $mode && $is_pve ) {
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'pve_fit', __( 'PvE fit', 'never-alone-core' ) );
			return 12;
		}

		if ( 'pvp' === $mode && $is_pvp ) {
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'pvp_fit', __( 'PvP fit', 'never-alone-core' ) );
			return 12;
		}

		if ( 'both' === $mode && ( $is_pve || $is_pvp ) ) {
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'mode_fit', __( 'Mode fit', 'never-alone-core' ) );
			return 6;
		}

		if ( in_array( $mode, array( 'co_op', 'coop' ), true ) && $is_pve ) {
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'coop_fit', __( 'Co-op fit', 'never-alone-core' ) );
			return 12;
		}

		if ( in_array( $mode, array( 'competitive', 'pvp' ), true ) && $is_pvp ) {
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'competitive_fit', __( 'Competitive fit', 'never-alone-core' ) );
			return 12;
		}

		if ( 'extraction' === $mode && $is_extraction ) {
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'extraction_fit', __( 'Extraction fit', 'never-alone-core' ) );
			return 12;
		}

		if ( 'social' === $mode && $is_social ) {
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'social_fit', __( 'Social fit', 'never-alone-core' ) );
			return 8;
		}

		return 0;
	}

	private static function score_lobby_vibe_fit( string $vibe, string $text, array &$reasons, array &$reason_slugs ): int {
		$vibe = sanitize_key( $vibe );

		if ( ! $vibe ) {
			return 0;
		}

		$vibe_map = array(
			'serious'           => array( 8, __( 'Serious squad', 'never-alone-core' ), array( 'tactical', 'competitive', 'objective', 'mission' ) ),
			'serious_squad'     => array( 8, __( 'Serious squad', 'never-alone-core' ), array( 'tactical', 'competitive', 'objective', 'mission' ) ),
			'chill'             => array( 8, __( 'Chill lobby', 'never-alone-core' ), array( 'casual', 'social', 'beginner', 'chill' ) ),
			'casual_chill'      => array( 8, __( 'Chill lobby', 'never-alone-core' ), array( 'casual', 'social', 'beginner', 'chill' ) ),
			'social_butterfly'  => array( 8, __( 'Social squad', 'never-alone-core' ), array( 'social', 'chill', 'open', 'hangout' ) ),
			'competitive'       => array( 8, __( 'Competitive fit', 'never-alone-core' ), array( 'competitive', 'pvp', 'ranked' ) ),
			'teaching'          => array( 8, __( 'Teaching fit', 'never-alone-core' ), array( 'beginner', 'guide', 'teaching', 'mentor' ) ),
			'beginner_friendly' => array( 8, __( 'Teaching fit', 'never-alone-core' ), array( 'beginner', 'guide', 'teaching', 'mentor' ) ),
			'high_intensity'    => array( 8, __( 'High intensity', 'never-alone-core' ), array( 'tactical', 'raid', 'extraction', 'intense' ) ),
			'high_energy'       => array( 8, __( 'High intensity', 'never-alone-core' ), array( 'tactical', 'raid', 'extraction', 'intense', 'fast' ) ),
			'no_pressure'       => array( 8, __( 'No pressure', 'never-alone-core' ), array( 'casual', 'chill', 'no pressure' ) ),
			'quiet_focus'       => array( 6, __( 'Quiet focus', 'never-alone-core' ), array( 'quiet', 'focus', 'objective' ) ),
		);

		if ( empty( $vibe_map[ $vibe ] ) ) {
			return 0;
		}

		list( $points, $label, $needles ) = $vibe_map[ $vibe ];

		if ( self::lobby_text_contains_any( $text, $needles ) ) {
			self::add_lobby_recommendation_reason( $reasons, $reason_slugs, 'vibe_' . $vibe, $label );
			return absint( $points );
		}

		return 0;
	}

	private static function lobby_text_contains_any( string $text, array $needles ): bool {
		foreach ( $needles as $needle ) {
			if ( false !== strpos( $text, $needle ) ) {
				return true;
			}
		}

		return false;
	}

	private static function is_extraction_lobby_match( string $text, string $game ): bool {
		return in_array( $game, array( 'ghosts_of_tabor', 'arc_raiders', 'contractors_showdown' ), true )
			|| self::lobby_text_contains_any( $text, array( 'extraction', 'tactical', 'raid', 'ghosts of tabor', 'arc raiders', 'contractors showdown' ) );
	}

	private static function normalize_lobby_value_for_match( $value ): string {
		if ( is_array( $value ) ) {
			return '';
		}

		return str_replace( '-', '_', sanitize_key( (string) $value ) );
	}
public static function handle_join_hangout_space_action(): void {
	$action = isset( $_POST['na_hangout_action'] ) ? sanitize_key( wp_unslash( $_POST['na_hangout_action'] ) ) : '';

	if ( 'join_hangout_space' !== $action ) {
		return;
	}

	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( esc_url_raw( wp_login_url( wp_get_referer() ?: home_url( '/' ) ) ) );
		exit;
	}

	if (
		! isset( $_POST['na_hangout_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['na_hangout_nonce'] ) ), 'na_join_hangout_space' )
	) {
		wp_die( esc_html__( 'Security check failed.', 'never-alone-core' ) );
	}

	$hangout_id = isset( $_POST['na_hangout_id'] ) ? absint( wp_unslash( $_POST['na_hangout_id'] ) ) : 0;

	if ( ! $hangout_id || self::HANGOUT_SPACE_POST_TYPE !== get_post_type( $hangout_id ) || 'publish' !== get_post_status( $hangout_id ) ) {
		wp_die( esc_html__( 'Hangout space not found.', 'never-alone-core' ) );
	}

	$status = sanitize_key( get_post_meta( $hangout_id, '_na_hangout_status', true ) );

	if ( 'closed' === $status ) {
		wp_die( esc_html__( 'This hangout space is currently closed.', 'never-alone-core' ) );
	}

	$user_id = get_current_user_id();

	update_user_meta( $user_id, 'na_current_hangout_id', $hangout_id );
	update_user_meta( $user_id, 'na_player_status', 'available' );
	update_user_meta( $user_id, 'na_status_updated_at', current_time( 'mysql' ) );

	$redirect_url = wp_get_referer() ?: home_url( '/' );
	$redirect_url = remove_query_arg( 'hangout_joined', $redirect_url );
	$redirect_url = add_query_arg( 'hangout_joined', $hangout_id, $redirect_url );

	wp_safe_redirect( esc_url_raw( $redirect_url ) );
	exit;
}
	public static function handle_create_lobby_form(): void {
		$form_action = isset( $_POST['vr_create_lobby_action'] ) ? sanitize_text_field( wp_unslash( $_POST['vr_create_lobby_action'] ) ) : '';

		if ( self::FORM_ACTION !== $form_action ) {
			return;
		}

		self::$form_values = self::sanitize_lobby_form_values( $_POST );

		if ( ! is_user_logged_in() ) {
			self::$form_errors[] = __( 'Please log in to create a lobby.', 'never-alone-core' );
			return;
		}

		if (
			! isset( $_POST[ self::FORM_NONCE_NAME ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::FORM_NONCE_NAME ] ) ), self::FORM_NONCE_ACTION )
		) {
			self::$form_errors[] = __( 'Security check failed. Please try again.', 'never-alone-core' );
			return;
		}

		self::$form_errors = self::validate_lobby_form_values( self::$form_values );

		if ( self::$form_errors ) {
			return;
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => self::POST_TYPE,
				'post_status'  => 'publish',
				'post_title'   => self::$form_values['lobby_title'],
				'post_content' => self::$form_values['description'],
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			self::$form_errors[] = $post_id->get_error_message();
			return;
		}

		update_post_meta( $post_id, 'lobby_title', self::$form_values['lobby_title'] );
		update_post_meta( $post_id, 'description', self::$form_values['description'] );
		self::set_lobby_hub_type( $post_id, self::$form_values['hub_type'] );

		foreach ( self::META_FIELDS as $field_key => $field_type ) {
			$value = self::sanitize_field_by_type( self::$form_values[ $field_key ], $field_type );

			update_post_meta( $post_id, $field_key, $value );

			if ( 'lobby_status' === $field_key ) {
				update_post_meta( $post_id, '_lobby_status', $value );
			} else {
				update_post_meta( $post_id, '_' . $field_key, $value );
			}
		}

		self::maybe_send_new_lobby_discord_alert( absint( $post_id ) );

		$redirect_url = remove_query_arg( array( 'vr_lobby_created' ) );
		$redirect_url = add_query_arg( 'vr_lobby_created', '1', $redirect_url );

		wp_safe_redirect( esc_url_raw( $redirect_url ) );
		exit;
	}
public static function handle_edit_lobby_form(): void {
    // code here
}
	public static function handle_join_lobby_action(): void {
		$form_action = isset( $_POST['vr_join_lobby_action'] ) ? sanitize_text_field( wp_unslash( $_POST['vr_join_lobby_action'] ) ) : '';

		if ( self::JOIN_ACTION !== $form_action ) {
			return;
		}

		$post_id = isset( $_POST['vr_lobby_id'] ) ? absint( wp_unslash( $_POST['vr_lobby_id'] ) ) : 0;

		if ( ! $post_id || self::POST_TYPE !== get_post_type( $post_id ) ) {
			self::$join_errors[] = __( 'Invalid lobby.', 'never-alone-core' );
			return;
		}

		if ( ! is_user_logged_in() ) {
			self::$join_errors[] = __( 'Please log in to join this lobby.', 'never-alone-core' );
			return;
		}

		if (
			! isset( $_POST[ self::JOIN_NONCE_NAME ] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::JOIN_NONCE_NAME ] ) ), self::get_join_nonce_action( $post_id ) )
		) {
			self::$join_errors[] = __( 'Security check failed. Please try again.', 'never-alone-core' );
			return;
		}

		$user_id         = get_current_user_id();
		$post_author_id  = absint( get_post_field( 'post_author', $post_id ) );
		$joined_users    = self::get_joined_users( $post_id );
		$lobby_status    = self::get_lobby_status( $post_id );
		$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );
		$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );

		if ( $post_author_id === $user_id ) {
			self::$join_errors[] = __( 'You are the host of this lobby.', 'never-alone-core' );
			return;
		}

		if ( in_array( $user_id, $joined_users, true ) ) {
			self::$join_errors[] = __( 'You are already in this lobby.', 'never-alone-core' );
			return;
		}

		if ( in_array( $lobby_status, array( 'Full', 'Cancelled' ), true ) ) {
			self::$join_errors[] = self::get_closed_lobby_message( $lobby_status );
			return;
		}

		if ( $max_players > 0 && $current_players >= $max_players ) {
			self::set_lobby_status( $post_id, 'Full' );
			self::$join_errors[] = self::get_closed_lobby_message( 'Full' );
			return;
		}

		$joined_users[] = $user_id;
		$joined_users   = self::sanitize_joined_users_meta( $joined_users );
		$current_players++;

		self::update_lobby_compat_meta( $post_id, '_joined_users', 'joined_users', $joined_users );
		self::update_lobby_compat_meta( $post_id, '_current_players', 'current_players', $current_players );
		self::award_join_xp( $user_id );
		self::maybe_reward_lobby_invite_acceptance( $user_id, $post_id );

		if ( $max_players > 0 && $current_players >= $max_players ) {
			self::set_lobby_status( $post_id, 'Full' );
		}

		$redirect_url = remove_query_arg( array( 'vr_lobby_joined' ), get_permalink( $post_id ) );
		$redirect_url = add_query_arg( 'vr_lobby_joined', '1', $redirect_url );

		wp_safe_redirect( esc_url_raw( $redirect_url ) );
		exit;
	}
	private static function render_lobby_management_messages(): void {
	if ( isset( $_GET['lobby_cancelled'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['lobby_cancelled'] ) ) ) {
		echo '<p class="vr-single-lobby__success">Lobby cancelled.</p>';
	}

	if ( isset( $_GET['lobby_reopened'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['lobby_reopened'] ) ) ) {
		echo '<p class="vr-single-lobby__success">Lobby reopened.</p>';
	}

	if ( isset( $_GET['lobby_error'] ) ) {
		$error = sanitize_text_field( wp_unslash( $_GET['lobby_error'] ) );

		if ( 'permission' === $error ) {
			echo '<p class="vr-single-lobby__errors">You do not have permission to manage this lobby.</p>';
		}

		if ( 'security' === $error ) {
			echo '<p class="vr-single-lobby__errors">Security check failed. Please try again.</p>';
		}

		if ( 'full' === $error ) {
			echo '<p class="vr-single-lobby__errors">This lobby cannot be reopened because it is already full.</p>';
		}
	}
}

private static function render_lobby_management_controls( int $post_id, string $lobby_status ): void {
	?>
	<div class="vr-single-lobby__management">
		<h3><?php esc_html_e( 'Host Controls', 'never-alone-core' ); ?></h3>

		<?php if ( 'Cancelled' !== $lobby_status ) : ?>
			<form method="post">
				<?php wp_nonce_field( 'na_manage_lobby_' . $post_id, 'na_manage_lobby_nonce' ); ?>
				<input type="hidden" name="na_lobby_manage_action" value="cancel_lobby">
				<input type="hidden" name="na_lobby_id" value="<?php echo esc_attr( $post_id ); ?>">
				<button class="vr-single-lobby__button vr-single-lobby__button--danger" type="submit">
					<?php esc_html_e( 'Cancel Lobby', 'never-alone-core' ); ?>
				</button>
			</form>
		<?php endif; ?>

		<?php if ( 'Cancelled' === $lobby_status ) : ?>
			<form method="post">
				<?php wp_nonce_field( 'na_manage_lobby_' . $post_id, 'na_manage_lobby_nonce' ); ?>
				<input type="hidden" name="na_lobby_manage_action" value="reopen_lobby">
				<input type="hidden" name="na_lobby_id" value="<?php echo esc_attr( $post_id ); ?>">
				<button class="vr-single-lobby__button" type="submit">
					<?php esc_html_e( 'Reopen Lobby', 'never-alone-core' ); ?>
				</button>
			</form>
		<?php endif; ?>

		<?php if ( current_user_can( 'edit_post', $post_id ) ) : ?>
			<a class="vr-single-lobby__edit-link" href="<?php echo esc_url( add_query_arg( 'lobby_id', absint( $post_id ), home_url( '/edit-lobby/' ) ) ); ?>">
	<?php esc_html_e( 'Edit Lobby', 'never-alone-core' ); ?>
</a>
		<?php endif; ?>
	</div>
	<?php
}
	private static function current_user_can_manage_lobby( int $post_id ): bool {
	if ( ! is_user_logged_in() ) {
		return false;
	}

	if ( ! $post_id || self::POST_TYPE !== get_post_type( $post_id ) ) {
		return false;
	}

	$current_user_id = get_current_user_id();
	$post_author_id  = absint( get_post_field( 'post_author', $post_id ) );

	return $current_user_id === $post_author_id || current_user_can( 'manage_options' );
}

	private static function current_user_can_use_lobby_chat( $lobby_id ): bool {
		$lobby_id = absint( $lobby_id );

		if ( ! is_user_logged_in() || ! $lobby_id || self::POST_TYPE !== get_post_type( $lobby_id ) ) {
			return false;
		}

		if ( current_user_can( 'manage_options' ) || self::current_user_can_manage_lobby( $lobby_id ) ) {
			return true;
		}

		return in_array( get_current_user_id(), self::get_joined_users( $lobby_id ), true );
	}

public static function handle_cancel_lobby_action(): void {
	$form_action = isset( $_POST['na_lobby_manage_action'] ) ? sanitize_text_field( wp_unslash( $_POST['na_lobby_manage_action'] ) ) : '';

	if ( 'cancel_lobby' !== $form_action ) {
		return;
	}

	$post_id = isset( $_POST['na_lobby_id'] ) ? absint( wp_unslash( $_POST['na_lobby_id'] ) ) : 0;

	if ( ! $post_id || self::POST_TYPE !== get_post_type( $post_id ) ) {
		return;
	}

	if (
		! isset( $_POST['na_manage_lobby_nonce'] )
		|| ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['na_manage_lobby_nonce'] ) ),
			'na_manage_lobby_' . $post_id
		)
	) {
		wp_safe_redirect( add_query_arg( 'lobby_error', 'security', get_permalink( $post_id ) ) );
		exit;
	}

	if ( ! self::current_user_can_manage_lobby( $post_id ) ) {
		wp_safe_redirect( add_query_arg( 'lobby_error', 'permission', get_permalink( $post_id ) ) );
		exit;
	}

	self::set_lobby_status( $post_id, 'Cancelled' );

	wp_safe_redirect( add_query_arg( 'lobby_cancelled', '1', get_permalink( $post_id ) ) );
	exit;
}

public static function handle_reopen_lobby_action(): void {
	$form_action = isset( $_POST['na_lobby_manage_action'] ) ? sanitize_text_field( wp_unslash( $_POST['na_lobby_manage_action'] ) ) : '';

	if ( 'reopen_lobby' !== $form_action ) {
		return;
	}

	$post_id = isset( $_POST['na_lobby_id'] ) ? absint( wp_unslash( $_POST['na_lobby_id'] ) ) : 0;

	if ( ! $post_id || self::POST_TYPE !== get_post_type( $post_id ) ) {
		return;
	}

	if (
		! isset( $_POST['na_manage_lobby_nonce'] )
		|| ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['na_manage_lobby_nonce'] ) ),
			'na_manage_lobby_' . $post_id
		)
	) {
		wp_safe_redirect( add_query_arg( 'lobby_error', 'security', get_permalink( $post_id ) ) );
		exit;
	}

	if ( ! self::current_user_can_manage_lobby( $post_id ) ) {
		wp_safe_redirect( add_query_arg( 'lobby_error', 'permission', get_permalink( $post_id ) ) );
		exit;
	}

	$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );
	$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );

	if ( $max_players > 0 && $current_players >= $max_players ) {
		wp_safe_redirect( add_query_arg( 'lobby_error', 'full', get_permalink( $post_id ) ) );
		exit;
	}

	self::set_lobby_status( $post_id, 'Open' );

	wp_safe_redirect( add_query_arg( 'lobby_reopened', '1', get_permalink( $post_id ) ) );
	exit;
}

	public static function load_single_lobby_template( string $template ): string {
		if ( is_singular( self::POST_TYPE ) ) {
			$plugin_template = plugin_dir_path( __FILE__ ) . 'templates/single-game-lobby.php';

			if ( file_exists( $plugin_template ) ) {
				return $plugin_template;
			}
		}

		return $template;
	}

	public static function render_lobby_chat_shortcode( $atts = array() ): string {
		$atts = is_array( $atts ) ? $atts : array();
		$atts = shortcode_atts(
			array(
				'lobby_id' => 0,
			),
			$atts,
			'na_lobby_chat'
		);

		$lobby_id = absint( $atts['lobby_id'] );

		if ( ! $lobby_id && is_singular( self::POST_TYPE ) ) {
			$lobby_id = absint( get_the_ID() );
		}

		if ( ! $lobby_id || self::POST_TYPE !== get_post_type( $lobby_id ) ) {
			return '<div class="na-chat na-chat--notice"><p>' . esc_html__( 'Lobby chat is available inside an active lobby.', 'never-alone-core' ) . '</p></div>';
		}

		if ( ! is_user_logged_in() ) {
			return '<div class="na-chat na-chat--notice"><p>' . esc_html__( 'Log in to join the lobby chat.', 'never-alone-core' ) . '</p></div>';
		}

		if ( ! self::current_user_can_use_lobby_chat( $lobby_id ) ) {
			return '<div class="na-chat na-chat--notice"><p>' . esc_html__( 'Join this lobby to access squad chat.', 'never-alone-core' ) . '</p></div>';
		}

		ob_start();
		?>
		<div
			class="na-chat"
			data-lobby-id="<?php echo esc_attr( $lobby_id ); ?>"
			data-rest-url="<?php echo esc_url( rest_url() ); ?>"
			data-rest-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>"
			data-current-user-id="<?php echo esc_attr( get_current_user_id() ); ?>"
		>
			<div class="na-chat-header">
				<h3><?php esc_html_e( 'Squad Chat', 'never-alone-core' ); ?></h3>
				<span class="na-chat-status"><?php esc_html_e( 'Live lobby channel', 'never-alone-core' ); ?></span>
			</div>

			<div class="na-chat-messages" aria-live="polite">
				<div class="na-chat-empty"><?php esc_html_e( 'No messages yet. Start the squad signal.', 'never-alone-core' ); ?></div>
			</div>

			<form class="na-chat-form">
				<textarea class="na-chat-input" maxlength="500" placeholder="<?php esc_attr_e( 'Send a message to your squad...', 'never-alone-core' ); ?>"></textarea>
				<button class="na-chat-send" type="submit"><?php esc_html_e( 'Send', 'never-alone-core' ); ?></button>
			</form>
			<div class="na-chat-error" role="alert" hidden></div>
		</div>
		<?php

		return ob_get_clean();
	}

	private static function render_lobby_social_share_buttons( $lobby_id ): string {
		$lobby_id = absint( $lobby_id );

		if ( ! $lobby_id || self::POST_TYPE !== get_post_type( $lobby_id ) || ! self::is_social_option_enabled( 'na_social_share_buttons_enabled' ) ) {
			return '';
		}

		$lobby_url       = get_permalink( $lobby_id );
		$lobby_title     = get_the_title( $lobby_id );
		$game_name       = self::get_lobby_meta_value( $lobby_id, '_game_name', 'game_name' );
		$game_label      = self::get_option_label( $game_name, self::get_game_options() ) ?: __( 'Game TBD', 'never-alone-core' );
		$discord_message = sprintf(
			"Join my Never Alone lobby:\n%s\n%s\n%s",
			$lobby_title,
			$game_label,
			$lobby_url
		);
		$facebook_url    = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $lobby_url );

		ob_start();
		?>
		<div class="na-social-share">
			<h3 class="na-social-share-title"><?php esc_html_e( 'Share Lobby', 'never-alone-core' ); ?></h3>
			<div class="na-social-share-buttons">
				<button class="na-social-share-button na-social-share-button--copy na-copy-lobby-link" type="button" data-copy-text="<?php echo esc_attr( $lobby_url ); ?>">
					<?php esc_html_e( 'Copy Lobby Link', 'never-alone-core' ); ?>
				</button>

				<?php if ( self::is_social_option_enabled( 'na_facebook_share_enabled' ) ) : ?>
					<a class="na-social-share-button na-social-share-button--facebook" href="<?php echo esc_url( $facebook_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Share to Facebook', 'never-alone-core' ); ?>
					</a>
				<?php endif; ?>

				<?php if ( self::is_social_option_enabled( 'na_discord_share_enabled' ) ) : ?>
					<button class="na-social-share-button na-social-share-button--discord na-copy-discord-message" type="button" data-copy-text="<?php echo esc_attr( $discord_message ); ?>">
						<?php esc_html_e( 'Copy Discord Message', 'never-alone-core' ); ?>
					</button>
				<?php endif; ?>
			</div>
			<p class="na-social-share-feedback" aria-live="polite" hidden></p>
		</div>
		<?php

		return ob_get_clean();
	}

public static function render_edit_lobby_form_shortcode( $atts = array() ): string {
	if ( ! is_user_logged_in() ) {
		return '<p class="vr-create-lobby__notice">Please log in to edit this lobby.</p>';
	}

	$lobby_id = isset( $_GET['lobby_id'] ) ? absint( wp_unslash( $_GET['lobby_id'] ) ) : 0;

	if ( ! $lobby_id || self::POST_TYPE !== get_post_type( $lobby_id ) ) {
		return '<p class="vr-create-lobby__notice">Invalid lobby.</p>';
	}

	if ( ! self::current_user_can_manage_lobby( $lobby_id ) ) {
		return '<p class="vr-create-lobby__notice">You do not have permission to edit this lobby.</p>';
	}

	$title           = get_the_title( $lobby_id );
	$description     = get_post_field( 'post_content', $lobby_id );
	$hub_type        = self::get_lobby_hub_type( $lobby_id );
	$game_name       = self::get_lobby_meta_value( $lobby_id, '_game_name', 'game_name' );
	$platform        = self::get_lobby_meta_value( $lobby_id, '_platform', 'platform' );
	$max_players     = self::get_lobby_meta_value( $lobby_id, '_max_players', 'max_players' );
	$current_players = self::get_lobby_meta_value( $lobby_id, '_current_players', 'current_players' );
	$start_time      = self::get_lobby_meta_value( $lobby_id, '_start_time', 'start_time' );
	$skill_level     = self::get_lobby_meta_value( $lobby_id, '_skill_level', 'skill_level' );
	$lobby_status    = self::get_lobby_status( $lobby_id );
	$invite_link     = self::get_lobby_meta_value( $lobby_id, '_invite_link', 'invite_link' );

	if ( $start_time ) {
		$start_time = date( 'Y-m-d\TH:i', strtotime( $start_time ) );
	}

	ob_start();
	self::render_form_styles();
	?>

	<div class="vr-create-lobby">
		<?php if ( isset( $_GET['lobby_updated'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['lobby_updated'] ) ) ) : ?>
			<p class="vr-create-lobby__success">Lobby updated successfully.</p>
		<?php endif; ?>

		<form class="vr-create-lobby__form" method="post">
			<?php wp_nonce_field( 'na_edit_lobby_' . $lobby_id, 'na_edit_lobby_nonce' ); ?>

			<input type="hidden" name="na_edit_lobby_action" value="edit_lobby">
			<input type="hidden" name="na_lobby_id" value="<?php echo esc_attr( $lobby_id ); ?>">

			<div class="vr-create-lobby__grid">

				<div class="vr-create-lobby__field">
					<label for="na-edit-lobby-title">Lobby Title <span aria-hidden="true">*</span></label>
					<input id="na-edit-lobby-title" type="text" name="lobby_title" value="<?php echo esc_attr( $title ); ?>" required>
				</div>

				<div class="vr-create-lobby__field">
					<label for="na-edit-hub-type">Lobby Hub <span aria-hidden="true">*</span></label>
					<select id="na-edit-hub-type" name="hub_type" required>
						<?php foreach ( self::get_hub_type_options() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $hub_type, $value ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="vr-create-lobby__field">
					<label for="na-edit-game-name">Game <span aria-hidden="true">*</span></label>
					<select id="na-edit-game-name" name="game_name" required>
						<?php foreach ( self::get_game_options() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $game_name, $value ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="vr-create-lobby__field">
					<label for="na-edit-platform">Platform <span aria-hidden="true">*</span></label>
					<select id="na-edit-platform" name="platform" required>
						<?php foreach ( self::get_platform_options() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $platform, $value ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="vr-create-lobby__field">
					<label for="na-edit-max-players">Max Players <span aria-hidden="true">*</span></label>
					<input id="na-edit-max-players" type="number" name="max_players" min="1" step="1" value="<?php echo esc_attr( $max_players ); ?>" required>
				</div>

				<div class="vr-create-lobby__field">
					<label for="na-edit-current-players">Current Players</label>
					<input id="na-edit-current-players" type="number" name="current_players" min="0" step="1" value="<?php echo esc_attr( $current_players ); ?>">
				</div>

				<div class="vr-create-lobby__field">
					<label for="na-edit-start-time">Start Date and Time <span aria-hidden="true">*</span></label>
					<input id="na-edit-start-time" type="datetime-local" name="start_time" value="<?php echo esc_attr( $start_time ); ?>" required>
				</div>

				<div class="vr-create-lobby__field">
					<label for="na-edit-skill-level">Skill Level <span aria-hidden="true">*</span></label>
					<select id="na-edit-skill-level" name="skill_level" required>
						<?php foreach ( self::get_skill_level_options() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $skill_level, $value ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="vr-create-lobby__field">
					<label for="na-edit-lobby-status">Lobby Status <span aria-hidden="true">*</span></label>
					<select id="na-edit-lobby-status" name="lobby_status" required>
						<?php foreach ( self::get_lobby_statuses() as $value => $label ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $lobby_status, $value ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="vr-create-lobby__field">
					<label for="na-edit-invite-link">Invite Link or Room Code</label>
					<input id="na-edit-invite-link" type="text" name="invite_link" value="<?php echo esc_attr( $invite_link ); ?>">
				</div>

			</div>

			<div class="vr-create-lobby__field vr-create-lobby__field--full">
				<label for="na-edit-description">Description <span aria-hidden="true">*</span></label>
				<textarea id="na-edit-description" name="description" rows="5" required><?php echo esc_textarea( $description ); ?></textarea>
			</div>

			<button class="vr-create-lobby__button" type="submit">Save Lobby Changes</button>
		</form>
	</div>

	<?php
	return ob_get_clean();
}
	public static function render_create_lobby_form_shortcode( $atts = array() ): string {
		$atts = is_array( $atts ) ? $atts : array();
		$atts = shortcode_atts(
			array(
				'hub' => '',
			),
			$atts,
			'vr_create_lobby_form'
		);

		$url_hub = isset( $_GET['hub'] ) ? sanitize_key( wp_unslash( $_GET['hub'] ) ) : '';

$default_hub = self::normalize_hub_type( $url_hub ?: $atts['hub'] );
		if ( ! self::$form_values && array_key_exists( $default_hub, self::get_hub_type_options() ) ) {
			self::$form_values['hub_type'] = $default_hub;
		}
		if ( ! isset( self::$form_values['lobby_status'] ) ) {
			self::$form_values['lobby_status'] = 'Open';
		}

		ob_start();
		self::render_form_styles();
		?>
		<div class="vr-create-lobby">
			<?php if ( ! is_user_logged_in() ) : ?>
				<p class="vr-create-lobby__notice"><?php esc_html_e( 'Please log in to create a lobby.', 'never-alone-core' ); ?></p>
			<?php else : ?>
				<?php if ( isset( $_GET['vr_lobby_created'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['vr_lobby_created'] ) ) ) : ?>
					<p class="vr-create-lobby__success"><?php esc_html_e( 'Your lobby has been created.', 'never-alone-core' ); ?></p>
				<?php endif; ?>

				<?php if ( self::$form_errors ) : ?>
					<div class="vr-create-lobby__errors" role="alert">
						<p><?php esc_html_e( 'Please fix the following:', 'never-alone-core' ); ?></p>
						<ul>
							<?php foreach ( self::$form_errors as $error ) : ?>
								<li><?php echo esc_html( $error ); ?></li>
							<?php endforeach; ?>
						</ul>
					</div>
				<?php endif; ?>

				<form class="vr-create-lobby__form" method="post">
					<?php wp_nonce_field( self::FORM_NONCE_ACTION, self::FORM_NONCE_NAME ); ?>
					<input type="hidden" name="vr_create_lobby_action" value="<?php echo esc_attr( self::FORM_ACTION ); ?>">

					<div class="vr-create-lobby__grid">
						<?php self::render_select_field( 'hub_type', __( 'Lobby Hub', 'never-alone-core' ), self::get_hub_type_options(), true ); ?>
						<?php self::render_text_field( 'lobby_title', __( 'Lobby Title', 'never-alone-core' ), 'text', true ); ?>
						<?php self::render_game_select_field(); ?>
						<?php self::render_select_field( 'platform', __( 'Platform', 'never-alone-core' ), self::get_platform_options(), true ); ?>
						<?php self::render_text_field( 'max_players', __( 'Max Players', 'never-alone-core' ), 'number', true, array( 'min' => '1', 'step' => '1' ) ); ?>
						<?php self::render_text_field( 'current_players', __( 'Current Players', 'never-alone-core' ), 'number', false, array( 'min' => '0', 'step' => '1' ) ); ?>
						<?php self::render_text_field( 'start_time', __( 'Start Date and Time', 'never-alone-core' ), 'datetime-local', true ); ?>
						<?php self::render_select_field( 'skill_level', __( 'Skill Level', 'never-alone-core' ), self::get_skill_level_options(), true ); ?>
						<?php self::render_select_field( 'lobby_status', __( 'Lobby Status', 'never-alone-core' ), self::get_lobby_statuses(), true ); ?>
						<?php self::render_text_field( 'invite_link', __( 'Invite Link or Room Code', 'never-alone-core' ), 'text', false ); ?>
					</div>

					<div class="vr-create-lobby__field vr-create-lobby__field--full">
						<label for="vr-create-description"><?php esc_html_e( 'Description', 'never-alone-core' ); ?> <span aria-hidden="true">*</span></label>
						<textarea id="vr-create-description" name="description" rows="5" required><?php echo esc_textarea( self::get_form_value( 'description' ) ); ?></textarea>
					</div>

					<button class="vr-create-lobby__button" type="submit"><?php esc_html_e( 'Create Lobby', 'never-alone-core' ); ?></button>
				</form>
				<?php self::render_create_lobby_form_script(); ?>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	public static function render_single_lobby_page(): void {
		while ( have_posts() ) {
			the_post();

			$post_id         = get_the_ID();
			$author_id       = absint( get_post_field( 'post_author', $post_id ) );
			$hub_type        = self::get_lobby_hub_type( $post_id );
			$game_name       = self::get_lobby_meta_value( $post_id, '_game_name', 'game_name' );
			$platform        = self::get_lobby_meta_value( $post_id, '_platform', 'platform' );
			$max_players     = absint( self::get_lobby_meta_value( $post_id, '_max_players', 'max_players' ) );
			$current_players = absint( self::get_lobby_meta_value( $post_id, '_current_players', 'current_players' ) );
			$start_time      = self::get_lobby_meta_value( $post_id, '_start_time', 'start_time' );
			$skill_level     = self::get_lobby_meta_value( $post_id, '_skill_level', 'skill_level' );
			$lobby_status    = self::get_lobby_status( $post_id );
			$invite_link     = self::get_lobby_meta_value( $post_id, '_invite_link', 'invite_link' );
			$region          = self::get_lobby_meta_value( $post_id, '_region', 'region' );
			$voice_chat      = self::get_lobby_meta_value( $post_id, '_voice_chat', 'voice_chat' );
			$mic_required    = self::get_lobby_meta_value( $post_id, '_mic_required', 'mic_required' );
			$joined_users    = self::get_joined_users( $post_id );
			$hub_label       = self::get_option_label( $hub_type, self::get_hub_type_options() );
			$game_label      = self::get_option_label( $game_name, self::get_game_options() );
			$platform_label  = self::get_option_label( $platform, self::get_platform_options() );
			$skill_label     = self::get_option_label( $skill_level, self::get_skill_level_options() );
			$status_label    = self::get_option_label( $lobby_status, self::get_lobby_statuses() );
			$status_class    = 'vr-single-lobby__status--' . sanitize_html_class( strtolower( $lobby_status ) );
			$host_user       = get_user_by( 'id', $author_id );
			$host_name       = $host_user ? $host_user->display_name : get_the_author_meta( 'user_login', $author_id );
			$host_username   = $host_user ? $host_user->user_login : get_the_author_meta( 'user_login', $author_id );
			$voice_label     = $voice_chat ?: $mic_required;
			?>
			<?php self::render_single_lobby_styles(); ?>
			<main class="vr-single-lobby">
				<section class="vr-single-lobby__hero">
					<div class="vr-single-lobby__hero-copy">
						<p class="vr-single-lobby__eyebrow"><?php esc_html_e( 'Never Alone Game Room', 'never-alone-core' ); ?></p>
						<h1><?php echo esc_html( get_the_title() ); ?></h1>
						<div class="vr-single-lobby__meta-line">
							<span><?php echo esc_html( $hub_label ?: __( 'Unassigned Hub', 'never-alone-core' ) ); ?></span>
							<span><?php echo esc_html( $game_label ?: __( 'Game TBD', 'never-alone-core' ) ); ?></span>
							<span><?php echo esc_html( $platform_label ?: __( 'Platform TBD', 'never-alone-core' ) ); ?></span>
						</div>
					</div>
					<span class="vr-single-lobby__status <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_label ); ?></span>
				</section>

				<section class="vr-single-lobby__layout">
					<div class="vr-single-lobby__main">
						<section class="vr-single-lobby__panel">
							<h2><?php esc_html_e( 'Lobby Details', 'never-alone-core' ); ?></h2>
						<dl class="vr-single-lobby__details">
							<div>
								<dt><?php esc_html_e( 'Host username', 'never-alone-core' ); ?></dt>
								<dd><?php echo esc_html( $host_username ?: __( 'Unknown host', 'never-alone-core' ) ); ?></dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Players', 'never-alone-core' ); ?></dt>
								<dd>
									<?php
									if ( $max_players ) {
										printf(
											esc_html__( '%1$d / %2$d', 'never-alone-core' ),
											$current_players,
											$max_players
										);
									} else {
										echo esc_html( $current_players );
									}
									?>
								</dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Start time', 'never-alone-core' ); ?></dt>
								<dd><?php echo esc_html( self::format_lobby_start_time( $start_time ) ); ?></dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Skill level', 'never-alone-core' ); ?></dt>
								<dd><?php echo esc_html( $skill_label ?: __( 'Not set', 'never-alone-core' ) ); ?></dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Region', 'never-alone-core' ); ?></dt>
								<dd><?php echo esc_html( $region ? sanitize_text_field( $region ) : __( 'Not set', 'never-alone-core' ) ); ?></dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Voice chat / mic', 'never-alone-core' ); ?></dt>
								<dd><?php echo esc_html( $voice_label ? sanitize_text_field( $voice_label ) : __( 'Not set', 'never-alone-core' ) ); ?></dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Lobby hub', 'never-alone-core' ); ?></dt>
								<dd><?php echo esc_html( $hub_label ?: __( 'Not set', 'never-alone-core' ) ); ?></dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Game / platform', 'never-alone-core' ); ?></dt>
								<dd><?php echo esc_html( trim( ( $game_label ?: __( 'Game TBD', 'never-alone-core' ) ) . ' / ' . ( $platform_label ?: __( 'Platform TBD', 'never-alone-core' ) ) ) ); ?></dd>
							</div>
							<div>
								<dt><?php esc_html_e( 'Invite link or room code', 'never-alone-core' ); ?></dt>
								<dd>
									<?php if ( $invite_link && wp_http_validate_url( $invite_link ) ) : ?>
										<a href="<?php echo esc_url( $invite_link ); ?>"><?php echo esc_html( $invite_link ); ?></a>
									<?php elseif ( $invite_link ) : ?>
										<?php echo esc_html( $invite_link ); ?>
									<?php else : ?>
										<?php esc_html_e( 'Not shared yet', 'never-alone-core' ); ?>
									<?php endif; ?>
								</dd>
							</div>
						</dl>
						</section>

						<section class="vr-single-lobby__description">
							<h2><?php esc_html_e( 'Description', 'never-alone-core' ); ?></h2>
							<div class="vr-single-lobby__content">
								<?php echo wp_kses_post( apply_filters( 'the_content', get_the_content() ) ); ?>
							</div>
						</section>

						<section class="vr-single-lobby__players">
							<h2><?php esc_html_e( 'Joined Players', 'never-alone-core' ); ?></h2>
							<?php self::render_joined_players( $author_id, $joined_users ); ?>
						</section>

						<?php echo do_shortcode( '[na_lobby_chat]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>

					<aside class="vr-single-lobby__join">
						<h2><?php esc_html_e( 'Join Lobby', 'never-alone-core' ); ?></h2>
						<?php self::render_join_state( $post_id, $author_id, $joined_users, $lobby_status ); ?>
						<?php echo self::render_lobby_social_share_buttons( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</aside>
				</section>
			</main>
			<?php
		}
	}

	private static function render_join_state( int $post_id, int $author_id, array $joined_users, string $lobby_status ): void {
		$current_user_id = get_current_user_id();
		$just_joined     = isset( $_GET['vr_lobby_joined'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['vr_lobby_joined'] ) );
self::render_lobby_management_messages();

if ( self::current_user_can_manage_lobby( $post_id ) ) {
	self::render_lobby_management_controls( $post_id, $lobby_status );
}
		if ( $just_joined && $current_user_id && in_array( $current_user_id, $joined_users, true ) ) {
			?>
			<p class="vr-single-lobby__success"><?php esc_html_e( 'You joined this lobby.', 'never-alone-core' ); ?></p>
			<?php
			return;
		}

		if ( self::$join_errors ) {
			?>
			<div class="vr-single-lobby__errors" role="alert">
				<?php foreach ( self::$join_errors as $error ) : ?>
					<p><?php echo esc_html( $error ); ?></p>
				<?php endforeach; ?>
			</div>
			<?php
			return;
		}

		if ( in_array( $lobby_status, array( 'Full', 'Cancelled' ), true ) ) {
			?>
			<p class="vr-single-lobby__notice"><?php echo esc_html( self::get_closed_lobby_message( $lobby_status ) ); ?></p>
			<?php
			return;
		}

		if ( ! is_user_logged_in() ) {
			?>
			<p class="vr-single-lobby__notice"><?php esc_html_e( 'Please log in to join this lobby.', 'never-alone-core' ); ?></p>
			<?php
			return;
		}

		if ( $author_id === $current_user_id ) {
			?>
			<p class="vr-single-lobby__notice"><?php esc_html_e( 'You are the host of this lobby.', 'never-alone-core' ); ?></p>
			<?php
			return;
		}

		if ( in_array( $current_user_id, $joined_users, true ) ) {
			?>
			<p class="vr-single-lobby__success"><?php esc_html_e( 'You are already in this lobby.', 'never-alone-core' ); ?></p>
			<?php
			return;
		}
		?>
		<form class="vr-single-lobby__join-form" method="post">
			<?php wp_nonce_field( self::get_join_nonce_action( $post_id ), self::JOIN_NONCE_NAME ); ?>
			<input type="hidden" name="vr_join_lobby_action" value="<?php echo esc_attr( self::JOIN_ACTION ); ?>">
			<input type="hidden" name="vr_lobby_id" value="<?php echo esc_attr( $post_id ); ?>">
			<button class="vr-single-lobby__button" type="submit"><?php esc_html_e( 'Join Lobby', 'never-alone-core' ); ?></button>
		</form>
		<?php
	}

	private static function render_joined_players( int $author_id, array $joined_users ): void {
		$host_user = get_user_by( 'id', $author_id );
		$host_name = $host_user ? $host_user->display_name : __( 'Unknown host', 'never-alone-core' );
		$players   = array();

		foreach ( $joined_users as $user_id ) {
			if ( $author_id === absint( $user_id ) ) {
				continue;
			}

			$user = get_user_by( 'id', absint( $user_id ) );

			if ( $user ) {
				$players[] = $user;
			}
		}
		?>
		<div class="vr-single-lobby__player-list">
			<div class="vr-single-lobby__player vr-single-lobby__player--host na-lobby-player-card">
				<?php self::render_user_avatar_preview( $author_id ); ?>
				<span class="vr-single-lobby__player-role"><?php esc_html_e( 'Host', 'never-alone-core' ); ?></span>
			</div>

			<?php if ( empty( $players ) ) : ?>
				<p class="vr-single-lobby__empty-players"><?php esc_html_e( 'No players have joined yet.', 'never-alone-core' ); ?></p>
			<?php else : ?>
				<?php foreach ( $players as $user ) : ?>
					<div class="vr-single-lobby__player na-lobby-player-card">
						<?php self::render_user_avatar_preview( absint( $user->ID ) ); ?>
						<span class="vr-single-lobby__player-role"><?php esc_html_e( 'Joined', 'never-alone-core' ); ?></span>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function sanitize_meta_value( $meta_value, string $meta_key = '', string $object_type = '' ) {
		unset( $object_type );

		$meta_key   = ltrim( $meta_key, '_' );
		$field_type = self::META_FIELDS[ $meta_key ] ?? 'text';

		return self::sanitize_field_by_type( $meta_value, $field_type );
	}

	public static function sanitize_joined_users_meta( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$user_ids = array_map( 'absint', $value );
		$user_ids = array_filter( $user_ids );

		return array_values( array_unique( $user_ids ) );
	}

	private static function get_joined_users( int $post_id ): array {
		$joined_users = get_post_meta( $post_id, '_joined_users', true );

		if ( ! is_array( $joined_users ) ) {
			$joined_users = get_post_meta( $post_id, 'joined_users', true );
		}

		return self::sanitize_joined_users_meta( is_array( $joined_users ) ? $joined_users : array() );
	}

	private static function get_lobby_meta_value( int $post_id, string $primary_key, string $fallback_key = '' ) {
		$value = get_post_meta( $post_id, $primary_key, true );

		if ( '' !== $value || ! $fallback_key ) {
			return $value;
		}

		return get_post_meta( $post_id, $fallback_key, true );
	}

	private static function update_lobby_compat_meta( int $post_id, string $primary_key, string $legacy_key, $value ): void {
		update_post_meta( $post_id, $primary_key, $value );

		if ( $legacy_key ) {
			update_post_meta( $post_id, $legacy_key, $value );
		}
	}

	private static function award_join_xp( int $user_id ): void {
		self::award_user_xp( $user_id, 25, 'joined_lobby' );
	}

	private static function reward_key_exists( $user_id, $reward_key ): bool {
		$user_id    = absint( $user_id );
		$reward_key = sanitize_key( (string) $reward_key );

		if ( ! $user_id || '' === $reward_key ) {
			return false;
		}

		$keys = get_user_meta( $user_id, 'na_reward_keys', true );
		$keys = is_array( $keys ) ? array_map( 'sanitize_key', $keys ) : array();

		return in_array( $reward_key, $keys, true );
	}

	private static function mark_reward_key( $user_id, $reward_key ): void {
		$user_id    = absint( $user_id );
		$reward_key = sanitize_key( (string) $reward_key );

		if ( ! $user_id || '' === $reward_key ) {
			return;
		}

		$keys   = get_user_meta( $user_id, 'na_reward_keys', true );
		$keys   = is_array( $keys ) ? array_map( 'sanitize_key', $keys ) : array();
		$keys[] = $reward_key;

		update_user_meta( $user_id, 'na_reward_keys', array_values( array_unique( array_filter( $keys ) ) ) );
	}

	private static function maybe_reward_lobby_invite_acceptance( int $joined_user_id, int $lobby_id ): void {
		$joined_user_id = absint( $joined_user_id );
		$lobby_id       = absint( $lobby_id );

		if ( ! $joined_user_id || ! $lobby_id || self::POST_TYPE !== get_post_type( $lobby_id ) ) {
			return;
		}

		$notifications = self::sanitize_friend_notifications( get_user_meta( $joined_user_id, 'na_friend_notifications', true ) );
		$changed       = false;

		foreach ( $notifications as $index => $notification ) {
			if ( 'lobby_invite' !== ( $notification['type'] ?? '' ) || $lobby_id !== absint( $notification['lobby_id'] ?? 0 ) ) {
				continue;
			}

			$inviter_id = absint( $notification['from_user_id'] ?? 0 );

			if ( ! $inviter_id || ! get_userdata( $inviter_id ) ) {
				continue;
			}

			$reward_key = 'lobby_invite_accepted_' . $lobby_id . '_' . $inviter_id . '_' . $joined_user_id;

			if ( ! self::reward_key_exists( $joined_user_id, $reward_key ) && empty( $notification['rewarded'] ) ) {
				$context = array(
					'lobby_id'       => $lobby_id,
					'inviter_id'     => $inviter_id,
					'joined_user_id' => $joined_user_id,
				);

				self::award_user_xp( $inviter_id, 25, 'lobby_invite_accepted', $context );
				self::award_user_points( $inviter_id, 5, 'lobby_invite_accepted', $context );
				self::award_user_xp( $joined_user_id, 10, 'joined_lobby_from_invite', $context );
				self::mark_reward_key( $joined_user_id, $reward_key );
				self::mark_reward_key( $inviter_id, $reward_key );
			}

			$notifications[ $index ]['accepted'] = true;
			$notifications[ $index ]['rewarded'] = true;
			$changed = true;
			break;
		}

		if ( $changed ) {
			update_user_meta( $joined_user_id, 'na_friend_notifications', $notifications );
		}
	}

	private static function get_level_thresholds(): array {
		return array(
			1  => 0,
			2  => 250,
			3  => 750,
			4  => 1500,
			5  => 2500,
			6  => 4000,
			7  => 6000,
			8  => 8500,
			9  => 11500,
			10 => 15000,
			15 => 30000,
			20 => 55000,
			25 => 85000,
			30 => 125000,
			40 => 200000,
			50 => 350000,
		);
	}

	private static function get_user_level_from_xp( $xp ): int {
		$xp    = max( 0, absint( $xp ) );
		$level = 1;

		foreach ( self::get_level_thresholds() as $threshold_level => $threshold_xp ) {
			if ( $xp >= absint( $threshold_xp ) ) {
				$level = absint( $threshold_level );
			}
		}

		return $level;
	}

	private static function get_user_rank_from_xp( $xp ): string {
		$xp = max( 0, absint( $xp ) );

		if ( $xp >= 30000 ) {
			return __( 'Never Alone Legend', 'never-alone-core' );
		}

		if ( $xp >= 15000 ) {
			return __( 'Community Vanguard', 'never-alone-core' );
		}

		if ( $xp >= 8000 ) {
			return __( 'Raid Captain', 'never-alone-core' );
		}

		if ( $xp >= 4000 ) {
			return __( 'Neon Operator', 'never-alone-core' );
		}

		if ( $xp >= 1500 ) {
			return __( 'Squad Finder', 'never-alone-core' );
		}

		if ( $xp >= 500 ) {
			return __( 'Lobby Runner', 'never-alone-core' );
		}

		return __( 'Rookie Signal', 'never-alone-core' );
	}

	private static function sync_user_rank_level( $user_id ): void {
		$user_id = absint( $user_id );

		if ( ! $user_id || ! get_userdata( $user_id ) ) {
			return;
		}

		$xp = absint( get_user_meta( $user_id, 'na_xp_total', true ) );
		if ( 0 === $xp ) {
			$xp = absint( get_user_meta( $user_id, 'player_xp', true ) );
			if ( $xp > 0 ) {
				update_user_meta( $user_id, 'na_xp_total', $xp );
			}
		}
		update_user_meta( $user_id, 'na_player_level', self::get_user_level_from_xp( $xp ) );
		update_user_meta( $user_id, 'na_player_rank', self::get_user_rank_from_xp( $xp ) );
	}

	private static function award_user_xp( $user_id, $amount, $reason = '', $context = array() ): bool {
		$user_id = absint( $user_id );
		$amount  = absint( $amount );

		if ( ! $user_id || ! get_userdata( $user_id ) || $amount <= 0 ) {
			return false;
		}

		$reason     = sanitize_text_field( (string) $reason );
		$current_xp = absint( get_user_meta( $user_id, 'na_xp_total', true ) );
		if ( 0 === $current_xp ) {
			$current_xp = absint( get_user_meta( $user_id, 'player_xp', true ) );
		}
		$old_level  = self::get_user_level_from_xp( $current_xp );
		$new_xp     = $current_xp + $amount;
		$new_level  = self::get_user_level_from_xp( $new_xp );

		update_user_meta( $user_id, 'na_xp_total', $new_xp );
		update_user_meta( $user_id, 'player_xp', $new_xp );
		self::sync_user_rank_level( $user_id );
		if ( $new_level > $old_level ) {
			self::add_level_up_notification( $user_id, $old_level, $new_level, self::get_user_rank_from_xp( $new_xp ) );
		}
		self::add_reward_log_entry(
			$user_id,
			array(
				'type'    => 'xp',
				'amount'  => $amount,
				'reason'  => $reason,
				'context' => $context,
			)
		);

		return true;
	}

	private static function add_level_up_notification( int $user_id, int $old_level, int $new_level, string $new_rank ): void {
		$user_id = absint( $user_id );

		if ( ! $user_id || $new_level <= $old_level ) {
			return;
		}

		$notifications = self::sanitize_friend_notifications( get_user_meta( $user_id, 'na_friend_notifications', true ) );

		array_unshift(
			$notifications,
			array(
				'id'           => uniqid( 'na_', true ),
				'type'         => 'level_up',
				'from_user_id' => 0,
				'message'      => sprintf(
					/* translators: 1: level number, 2: rank label. */
					__( 'You reached Level %1$d - %2$s. New avatar choices may be available.', 'never-alone-core' ),
					$new_level,
					$new_rank
				),
				'old_level'    => $old_level,
				'new_level'    => $new_level,
				'new_rank'     => $new_rank,
				'created_at'   => current_time( 'mysql' ),
				'read'         => false,
			)
		);

		update_user_meta( $user_id, 'na_friend_notifications', array_slice( $notifications, 0, 50 ) );
	}

	private static function award_user_points( $user_id, $amount, $reason = '', $context = array() ): bool {
		$user_id = absint( $user_id );
		$amount  = absint( $amount );

		if ( ! $user_id || ! get_userdata( $user_id ) || $amount <= 0 ) {
			return false;
		}

		$reason           = sanitize_text_field( (string) $reason );
		$current_balance  = absint( get_user_meta( $user_id, 'na_points_balance', true ) );
		$current_lifetime = absint( get_user_meta( $user_id, 'na_points_lifetime', true ) );

		update_user_meta( $user_id, 'na_points_balance', $current_balance + $amount );
		update_user_meta( $user_id, 'na_points_lifetime', $current_lifetime + $amount );
		self::add_reward_log_entry(
			$user_id,
			array(
				'type'    => 'points',
				'amount'  => $amount,
				'reason'  => $reason,
				'context' => $context,
			)
		);

		return true;
	}

	private static function add_reward_log_entry( $user_id, $entry ): void {
		$user_id = absint( $user_id );

		if ( ! $user_id || ! is_array( $entry ) ) {
			return;
		}

		$log = get_user_meta( $user_id, 'na_rewards_log', true );
		$log = is_array( $log ) ? $log : array();

		$context = isset( $entry['context'] ) && is_array( $entry['context'] ) ? $entry['context'] : array();
		$context = array_map(
			static function ( $value ) {
				if ( is_scalar( $value ) ) {
					return sanitize_text_field( (string) $value );
				}

				return '';
			},
			$context
		);

		array_unshift(
			$log,
			array(
				'type'       => in_array( $entry['type'] ?? '', array( 'xp', 'points' ), true ) ? $entry['type'] : 'xp',
				'amount'     => intval( $entry['amount'] ?? 0 ),
				'reason'     => sanitize_text_field( (string) ( $entry['reason'] ?? '' ) ),
				'context'    => array_filter( $context, 'strlen' ),
				'created_at' => current_time( 'mysql' ),
			)
		);

		update_user_meta( $user_id, 'na_rewards_log', array_slice( $log, 0, 50 ) );
	}

	private static function get_next_level_xp( int $level, int $xp ): int {
		foreach ( self::get_level_thresholds() as $threshold_level => $threshold_xp ) {
			if ( absint( $threshold_level ) > $level ) {
				return absint( $threshold_xp );
			}
		}

		$thresholds = self::get_level_thresholds();

		return max( $xp, absint( end( $thresholds ) ) );
	}

	private static function get_current_level_xp_floor( int $level ): int {
		$thresholds = self::get_level_thresholds();

		return absint( $thresholds[ $level ] ?? 0 );
	}

	private static function render_user_rank_progress( $user_id ): string {
		$user_id = absint( $user_id );
		$xp      = absint( get_user_meta( $user_id, 'na_xp_total', true ) );
		if ( 0 === $xp ) {
			$xp = absint( get_user_meta( $user_id, 'player_xp', true ) );
		}
		$level   = self::get_user_level_from_xp( $xp );
		$rank    = self::get_user_rank_from_xp( $xp );
		$next_xp = self::get_next_level_xp( $level, $xp );
		$floor   = self::get_current_level_xp_floor( $level );
		$range   = max( 1, $next_xp - $floor );
		$percent = $next_xp <= $xp ? 100 : min( 100, max( 0, ( ( $xp - $floor ) / $range ) * 100 ) );

		ob_start();
		?>
		<div class="na-rank-progress-card">
			<div class="na-rank-progress-header">
				<span class="na-rank-level"><?php echo esc_html( sprintf( __( 'Level %d', 'never-alone-core' ), $level ) ); ?></span>
				<strong class="na-rank-title"><?php echo esc_html( $rank ); ?></strong>
			</div>
			<div class="na-xp-progress-track" aria-hidden="true">
				<span class="na-xp-progress-fill" style="width: <?php echo esc_attr( round( $percent, 2 ) ); ?>%;"></span>
			</div>
			<div class="na-xp-progress-meta">
				<span>
					<?php
					printf(
						esc_html__( '%1$s / %2$s XP', 'never-alone-core' ),
						esc_html( number_format_i18n( $xp ) ),
						esc_html( number_format_i18n( $next_xp ) )
					);
					?>
				</span>
			</div>
		</div>
		<?php

		return ob_get_clean();
	}

	private static function render_user_points_wallet( $user_id ): string {
		$user_id  = absint( $user_id );
		$balance  = absint( get_user_meta( $user_id, 'na_points_balance', true ) );
		$lifetime = absint( get_user_meta( $user_id, 'na_points_lifetime', true ) );
		$log      = get_user_meta( $user_id, 'na_rewards_log', true );
		$log      = is_array( $log ) ? array_slice( $log, 0, 5 ) : array();

		ob_start();
		?>
		<div class="na-points-wallet-card">
			<h3><?php esc_html_e( 'Squad Points', 'never-alone-core' ); ?></h3>
			<div class="na-points-balance">
				<span><?php esc_html_e( 'Balance', 'never-alone-core' ); ?></span>
				<strong><?php echo esc_html( number_format_i18n( $balance ) ); ?></strong>
			</div>
			<div class="na-points-lifetime">
				<span><?php esc_html_e( 'Lifetime Earned', 'never-alone-core' ); ?></span>
				<strong><?php echo esc_html( number_format_i18n( $lifetime ) ); ?></strong>
			</div>
			<?php if ( $log ) : ?>
				<div class="na-reward-log-list">
					<?php foreach ( $log as $entry ) : ?>
						<div class="na-reward-log-item">
							<span><?php echo esc_html( strtoupper( sanitize_text_field( $entry['type'] ?? 'xp' ) ) ); ?></span>
							<strong><?php echo esc_html( number_format_i18n( intval( $entry['amount'] ?? 0 ) ) ); ?></strong>
							<small><?php echo esc_html( sanitize_text_field( $entry['reason'] ?? '' ) ); ?></small>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	public static function render_rank_progress_shortcode( $atts = array() ): string {
		unset( $atts );

		if ( ! is_user_logged_in() ) {
			return '<p class="na-user-dashboard__empty">' . esc_html__( 'Please log in to view your rank progress.', 'never-alone-core' ) . '</p>';
		}

		$user_id = get_current_user_id();
		self::sync_user_rank_level( $user_id );

		return self::render_user_rank_progress( $user_id );
	}

	public static function render_rewards_wallet_shortcode( $atts = array() ): string {
		unset( $atts );

		if ( ! is_user_logged_in() ) {
			return '<p class="na-user-dashboard__empty">' . esc_html__( 'Please log in to view your rewards wallet.', 'never-alone-core' ) . '</p>';
		}

		return self::render_user_points_wallet( get_current_user_id() );
	}

	public static function render_platform_invite_shortcode( $atts = array() ): string {
		unset( $atts );

		if ( ! is_user_logged_in() ) {
			return '<p class="na-user-dashboard__empty">' . esc_html__( 'Please log in to invite players.', 'never-alone-core' ) . '</p>';
		}

		return self::render_platform_invite_card( get_current_user_id() );
	}

	private static function render_platform_invite_card( int $user_id ): string {
		$referral_code  = self::get_user_referral_code( $user_id );
		$referral_url   = self::get_user_referral_signup_url( $user_id );
		$invites        = self::get_platform_invites_sent( $user_id );
		$signup_count   = absint( get_user_meta( $user_id, 'na_referral_signup_count', true ) );
		$referral_points = self::get_user_referral_points_earned( $user_id );
		$status         = isset( $_GET['platform_invite'] ) ? sanitize_key( wp_unslash( $_GET['platform_invite'] ) ) : '';

		ob_start();
		?>
		<section class="na-platform-invite-card">
			<div>
				<h3><?php esc_html_e( 'Grow the Signal', 'never-alone-core' ); ?></h3>
				<p><?php esc_html_e( 'Invite new players to Never Alone. Earn XP when invites go out, then bigger XP and Squad Points when friends join, complete profiles, and jump into lobbies.', 'never-alone-core' ); ?></p>
			</div>

			<?php if ( $status ) : ?>
				<p class="na-platform-invite-card__notice">
					<?php
					$messages = array(
						'sent'      => __( 'Invite sent. You earned 10 XP.', 'never-alone-core' ),
						'invalid'   => __( 'Enter a valid email address that is not your own.', 'never-alone-core' ),
						'duplicate' => __( 'You already invited that address in the last 24 hours.', 'never-alone-core' ),
						'failed'    => __( 'The invite email could not be sent. Please try again.', 'never-alone-core' ),
					);
					echo esc_html( $messages[ $status ] ?? '' );
					?>
				</p>
			<?php endif; ?>

			<form class="na-platform-invite-form" method="post">
				<?php wp_nonce_field( 'na_platform_invite', 'na_platform_invite_nonce' ); ?>
				<input type="hidden" name="na_platform_invite_action" value="na_send_platform_invite">
				<input class="na-platform-invite-input" type="email" name="invitee_email" placeholder="<?php esc_attr_e( 'friend@example.com', 'never-alone-core' ); ?>" required>
				<textarea class="na-platform-invite-message" name="invite_message" rows="3" placeholder="<?php esc_attr_e( 'Optional message', 'never-alone-core' ); ?>"></textarea>
				<button class="na-platform-invite-button" type="submit"><?php esc_html_e( 'Send Invite', 'never-alone-core' ); ?></button>
			</form>

			<div class="na-referral-link-box">
				<span><?php esc_html_e( 'Your referral link', 'never-alone-core' ); ?></span>
				<input type="text" value="<?php echo esc_attr( $referral_url ); ?>" readonly>
				<button class="na-referral-copy-button" type="button" data-na-copy="<?php echo esc_attr( $referral_url ); ?>"><?php esc_html_e( 'Copy Link', 'never-alone-core' ); ?></button>
			</div>

			<div class="na-referral-stats">
				<div class="na-referral-stat">
					<span><?php esc_html_e( 'Invites Sent', 'never-alone-core' ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( count( $invites ) ) ); ?></strong>
				</div>
				<div class="na-referral-stat">
					<span><?php esc_html_e( 'Successful Signups', 'never-alone-core' ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( $signup_count ) ); ?></strong>
				</div>
				<div class="na-referral-stat">
					<span><?php esc_html_e( 'Referral Points', 'never-alone-core' ); ?></span>
					<strong><?php echo esc_html( number_format_i18n( $referral_points ) ); ?></strong>
				</div>
			</div>
			<small><?php echo esc_html( sprintf( __( 'Referral code: %s', 'never-alone-core' ), $referral_code ) ); ?></small>
		</section>
		<script>
			(function () {
				document.querySelectorAll('.na-referral-copy-button[data-na-copy]').forEach(function (button) {
					button.addEventListener('click', function () {
						var value = button.getAttribute('data-na-copy');
						if (navigator.clipboard && value) {
							navigator.clipboard.writeText(value);
							button.textContent = '<?php echo esc_js( __( 'Copied', 'never-alone-core' ) ); ?>';
						}
					});
				});
			}());
		</script>
		<?php

		return ob_get_clean();
	}

	public static function render_leaderboard_shortcode( $atts = array() ): string {
		$atts = is_array( $atts ) ? $atts : array();
		$atts = shortcode_atts(
			array(
				'limit' => 10,
			),
			$atts,
			'na_leaderboard'
		);

		$limit     = min( 25, max( 1, absint( $atts['limit'] ) ) );
		$panels    = array(
			'players'   => array(
				'title' => __( 'Top Players', 'never-alone-core' ),
				'rows'  => self::get_top_players( $limit ),
			),
			'inviters'  => array(
				'title' => __( 'Top Inviters', 'never-alone-core' ),
				'rows'  => self::get_top_inviters( $limit ),
			),
			'streamers' => array(
				'title' => __( 'Top Streamers', 'never-alone-core' ),
				'rows'  => self::get_top_streamers( $limit ),
			),
		);

		ob_start();
		?>
		<section class="na-leaderboard">
			<div class="na-leaderboard__intro">
				<h2><?php esc_html_e( 'Never Alone Leaderboard', 'never-alone-core' ); ?></h2>
				<p><?php esc_html_e( 'See the players lighting up the signal through XP, invites, and creator presence.', 'never-alone-core' ); ?></p>
			</div>
			<div class="na-leaderboard-grid">
				<?php foreach ( $panels as $context => $panel ) : ?>
					<section class="na-leaderboard-panel">
						<h3 class="na-leaderboard-title"><?php echo esc_html( $panel['title'] ); ?></h3>
						<div class="na-leaderboard-list">
							<?php if ( $panel['rows'] ) : ?>
								<?php foreach ( $panel['rows'] as $placement => $row ) : ?>
									<?php echo self::render_leaderboard_user_row( absint( $row['user_id'] ), $placement + 1, $context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								<?php endforeach; ?>
							<?php else : ?>
								<p class="na-leaderboard-empty"><?php esc_html_e( 'No leaderboard entries yet. The signal is waiting for its first contender.', 'never-alone-core' ); ?></p>
							<?php endif; ?>
						</div>
					</section>
				<?php endforeach; ?>
			</div>
		</section>
		<?php

		return ob_get_clean();
	}

	public static function render_top_players_shortcode( $atts = array() ): string {
		$atts = is_array( $atts ) ? $atts : array();
		$atts = shortcode_atts(
			array(
				'limit' => 5,
			),
			$atts,
			'na_top_players'
		);

		$players = self::get_top_players( min( 25, max( 1, absint( $atts['limit'] ) ) ) );

		ob_start();
		?>
		<div class="na-leaderboard-list na-leaderboard-list--top-players">
			<?php if ( $players ) : ?>
				<?php foreach ( $players as $placement => $player ) : ?>
					<?php echo self::render_leaderboard_user_row( absint( $player['user_id'] ), $placement + 1, 'players' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php endforeach; ?>
			<?php else : ?>
				<p class="na-leaderboard-empty"><?php esc_html_e( 'No leaderboard entries yet.', 'never-alone-core' ); ?></p>
			<?php endif; ?>
		</div>
		<?php

		return ob_get_clean();
	}

	public static function get_top_player_rows( $limit = 10 ): array {
		return self::get_top_players( $limit );
	}

	private static function get_user_display_name( int $user_id ): string {
		$user = get_userdata( $user_id );

		if ( ! $user ) {
			return __( 'Player', 'never-alone-core' );
		}

		$name = $user->display_name ?: $user->user_login;

		return sanitize_text_field( $name );
	}

	private static function get_top_players( $limit = 10 ): array {
		$limit = max( 1, absint( $limit ) );

		$users = get_users(
			array(
				'number'     => 1000,
				'fields'     => 'ids',
				'meta_query' => array(
					'relation' => 'OR',
					array(
						'key'     => 'na_xp_total',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
					array(
						'key'     => 'player_xp',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
					array(
						'key'     => 'na_points_balance',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
					array(
						'key'     => 'na_status_updated_at',
						'compare' => 'EXISTS',
					),
				),
			)
		);

		$ranked_users = array();

		foreach ( $users as $user_id ) {
			$user_id = absint( $user_id );

			if ( ! $user_id ) {
				continue;
			}

			$xp        = absint( get_user_meta( $user_id, 'na_xp_total', true ) );
			$legacy_xp = absint( get_user_meta( $user_id, 'player_xp', true ) );

			if ( $legacy_xp > $xp ) {
				$xp = $legacy_xp;
				update_user_meta( $user_id, 'na_xp_total', $legacy_xp );
			}

			$points      = absint( get_user_meta( $user_id, 'na_points_balance', true ) );
			$last_active = (string) get_user_meta( $user_id, 'na_status_updated_at', true );

			if ( $xp <= 0 && $points <= 0 && '' === trim( $last_active ) ) {
				continue;
			}

			self::sync_user_rank_level( $user_id );

			$ranked_users[] = array(
				'user_id'     => $user_id,
				'xp'          => $xp,
				'points'      => $points,
				'last_active' => $last_active,
			);
		}

		usort(
			$ranked_users,
			static function ( array $a, array $b ): int {
				$xp_compare = absint( $b['xp'] ) <=> absint( $a['xp'] );

				if ( 0 !== $xp_compare ) {
					return $xp_compare;
				}

				$points_compare = absint( $b['points'] ) <=> absint( $a['points'] );

				if ( 0 !== $points_compare ) {
					return $points_compare;
				}

				return strtotime( (string) $b['last_active'] ) <=> strtotime( (string) $a['last_active'] );
			}
		);

		$ranked_users = array_slice( $ranked_users, 0, $limit );

		return array_map(
			static function ( array $player ) {
				$user_id = absint( $player['user_id'] );
				$xp      = absint( $player['xp'] );

				return array(
					'user_id'      => $user_id,
					'display_name' => self::get_user_display_name( $user_id ),
					'xp'           => $xp,
					'points'       => absint( $player['points'] ),
					'last_active'  => (string) $player['last_active'],
					'level'        => self::get_user_level_from_xp( $xp ),
					'rank'         => self::get_user_rank_from_xp( $xp ),
				);
			},
			$ranked_users
		);
	}

	private static function get_top_inviters( $limit = 10 ): array {
		$users = get_users(
			array(
				'number'     => max( 1, absint( $limit ) ),
				'fields'     => 'ids',
				'meta_key'   => 'na_referral_signup_count',
				'orderby'    => 'meta_value_num',
				'order'      => 'DESC',
				'meta_query' => array(
					array(
						'key'     => 'na_referral_signup_count',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		return array_map(
			static function ( $user_id ) {
				$user_id = absint( $user_id );

				return array(
					'user_id'      => $user_id,
					'display_name' => self::get_user_display_name( $user_id ),
					'invites'      => absint( get_user_meta( $user_id, 'na_referral_signup_count', true ) ),
					'xp'           => absint( get_user_meta( $user_id, 'na_xp_total', true ) ),
				);
			},
			$users
		);
	}

	private static function get_top_streamers( $limit = 10 ): array {
		$users = get_users(
			array(
				'number'     => max( 1, absint( $limit ) ),
				'fields'     => 'ids',
				'meta_key'   => 'na_streamer_tier',
				'orderby'    => 'meta_value_num',
				'order'      => 'DESC',
				'meta_query' => array(
					array(
						'key'     => 'na_streamer_tier',
						'value'   => 0,
						'compare' => '>',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		usort(
			$users,
			static function ( $a, $b ): int {
				$a = absint( $a );
				$b = absint( $b );
				$tier_compare = absint( get_user_meta( $b, 'na_streamer_tier', true ) ) <=> absint( get_user_meta( $a, 'na_streamer_tier', true ) );

				if ( 0 !== $tier_compare ) {
					return $tier_compare;
				}

				return absint( get_user_meta( $b, 'na_xp_total', true ) ) <=> absint( get_user_meta( $a, 'na_xp_total', true ) );
			}
		);

		return array_map(
			static function ( $user_id ) {
				$user_id = absint( $user_id );
				$xp      = absint( get_user_meta( $user_id, 'na_xp_total', true ) );

				return array(
					'user_id'      => $user_id,
					'display_name' => self::get_user_display_name( $user_id ),
					'streamer_tier' => absint( get_user_meta( $user_id, 'na_streamer_tier', true ) ),
					'xp'           => $xp,
					'level'        => self::get_user_level_from_xp( $xp ),
					'rank'         => self::get_user_rank_from_xp( $xp ),
				);
			},
			$users
		);
	}

	private static function render_leaderboard_user_row( $user_id, $placement, $context = 'players' ): string {
		$user_id   = absint( $user_id );
		$placement = absint( $placement );
		$context   = sanitize_key( $context );
		$user      = get_userdata( $user_id );

		if ( ! $user ) {
			return '';
		}

		$xp        = absint( get_user_meta( $user_id, 'na_xp_total', true ) );
		$legacy_xp = absint( get_user_meta( $user_id, 'player_xp', true ) );

		if ( $legacy_xp > $xp ) {
			$xp = $legacy_xp;
			update_user_meta( $user_id, 'na_xp_total', $legacy_xp );
		}
		$level         = self::get_user_level_from_xp( $xp );
		$rank          = self::get_user_rank_from_xp( $xp );
		$invites       = absint( get_user_meta( $user_id, 'na_referral_signup_count', true ) );
		$streamer_tier = absint( get_user_meta( $user_id, 'na_streamer_tier', true ) );
		$name          = $user->display_name ?: $user->user_login;

		ob_start();
		?>
		<article class="na-leaderboard-row <?php echo 1 === $placement ? 'is-first' : ''; ?>">
			<div class="na-leaderboard-placement"><?php echo esc_html( '#' . $placement ); ?></div>
			<div class="na-leaderboard-avatar">
				<?php self::render_compact_user_avatar( $user_id, 'small' ); ?>
			</div>
			<div class="na-leaderboard-player">
				<div class="na-leaderboard-meta">
					<strong class="na-leaderboard-name"><?php echo esc_html( $name ); ?></strong>
					<?php self::render_featured_badge( $user_id ); ?>
					<?php if ( 'streamers' === $context ) : ?>
						<?php self::render_streamer_tier_badge( $user_id ); ?>
					<?php endif; ?>
					<span><?php echo esc_html( sprintf( __( 'Level %1$d / %2$s', 'never-alone-core' ), $level, $rank ) ); ?></span>
				</div>
				<div class="na-leaderboard-stat">
					<?php if ( 'inviters' === $context ) : ?>
						<span><?php esc_html_e( 'Successful Invites', 'never-alone-core' ); ?></span>
						<strong><?php echo esc_html( number_format_i18n( $invites ) ); ?></strong>
						<small><?php echo esc_html( sprintf( __( '%s XP', 'never-alone-core' ), number_format_i18n( $xp ) ) ); ?></small>
					<?php elseif ( 'streamers' === $context ) : ?>
						<span><?php esc_html_e( 'Streamer Tier', 'never-alone-core' ); ?></span>
						<strong><?php echo esc_html( number_format_i18n( $streamer_tier ) ); ?></strong>
						<small><?php echo esc_html( sprintf( __( '%s XP', 'never-alone-core' ), number_format_i18n( $xp ) ) ); ?></small>
					<?php else : ?>
						<span><?php esc_html_e( 'Total XP', 'never-alone-core' ); ?></span>
						<strong><?php echo esc_html( number_format_i18n( $xp ) ); ?></strong>
					<?php endif; ?>
				</div>
			</div>
		</article>
		<?php

		return ob_get_clean();
	}

	private static function get_joined_lobbies_meta_query( int $user_id ): array {
		return array(
			'relation' => 'OR',
			array(
				'key'     => '_joined_users',
				'value'   => 'i:' . $user_id . ';',
				'compare' => 'LIKE',
			),
			array(
				'key'     => '_joined_users',
				'value'   => '"' . $user_id . '"',
				'compare' => 'LIKE',
			),
			array(
				'key'     => 'joined_users',
				'value'   => 'i:' . $user_id . ';',
				'compare' => 'LIKE',
			),
			array(
				'key'     => 'joined_users',
				'value'   => '"' . $user_id . '"',
				'compare' => 'LIKE',
			),
		);
	}

	private static function get_user_profile_meta_value( int $user_id, array $keys ): string {
		foreach ( $keys as $key ) {
			$value = get_user_meta( $user_id, $key, true );

			if ( '' !== $value ) {
				return sanitize_text_field( (string) $value );
			}
		}

		return '';
	}

	private static function get_player_rank( int $player_xp ): string {
		return self::get_user_rank_from_xp( $player_xp );
	}

	private static function get_current_page_url(): string {
		$uri   = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path  = wp_parse_url( $uri, PHP_URL_PATH );
		$query = wp_parse_url( $uri, PHP_URL_QUERY );
		$url   = home_url( $path ?: '/' );

		if ( $query ) {
			$params = array();
			wp_parse_str( $query, $params );
			$url = add_query_arg( $params, $url );
		}

		return esc_url_raw( $url );
	}

	private static function get_join_nonce_action( int $post_id ): string {
		return self::JOIN_ACTION . '_' . absint( $post_id );
	}

	private static function get_closed_lobby_message( string $lobby_status ): string {
		if ( 'Cancelled' === self::normalize_lobby_status( $lobby_status ) ) {
			return __( 'This lobby has been cancelled.', 'never-alone-core' );
		}

		return __( 'This lobby is full.', 'never-alone-core' );
	}

	private static function normalize_lobby_status( $value ): string {
		$value = trim( sanitize_text_field( (string) $value ) );

		foreach ( self::get_lobby_statuses() as $status_value => $status_label ) {
			if (
				0 === strcasecmp( $value, $status_value )
				|| 0 === strcasecmp( $value, wp_strip_all_tags( $status_label ) )
			) {
				return $status_value;
			}
		}

		return 'Open';
	}

	private static function get_lobby_status( int $post_id ): string {
		$status = get_post_meta( $post_id, '_lobby_status', true );

		if ( '' !== $status ) {
			return self::normalize_lobby_status( $status );
		}

		return self::normalize_lobby_status( get_post_meta( $post_id, 'lobby_status', true ) );
	}

	private static function set_lobby_status( int $post_id, string $status ): void {
		$status = self::normalize_lobby_status( $status );

		update_post_meta( $post_id, '_lobby_status', $status );
		update_post_meta( $post_id, 'lobby_status', $status );
	}

	private static function sanitize_field_by_type( $value, string $field_type ) {
		switch ( $field_type ) {
			case 'number':
				return absint( $value );
			case 'hub':
				$value = sanitize_key( $value );

				return array_key_exists( $value, self::get_hub_type_options() ) ? $value : 'vr';
			case 'datetime':
				$value     = sanitize_text_field( $value );
				$timestamp = strtotime( $value );

				return $timestamp ? date( 'Y-m-d H:i:s', $timestamp ) : '';
			case 'select':
				return self::normalize_lobby_status( $value );
			default:
				return sanitize_text_field( $value );
		}
	}

	private static function sanitize_lobby_form_values( array $source ): array {
		return array(
			'hub_type'        => isset( $source['hub_type'] ) ? sanitize_key( wp_unslash( $source['hub_type'] ) ) : '',
			'lobby_title'     => isset( $source['lobby_title'] ) ? sanitize_text_field( wp_unslash( $source['lobby_title'] ) ) : '',
			'game_name'       => isset( $source['game_name'] ) ? sanitize_text_field( wp_unslash( $source['game_name'] ) ) : '',
			'platform'        => isset( $source['platform'] ) ? sanitize_text_field( wp_unslash( $source['platform'] ) ) : '',
			'max_players'     => isset( $source['max_players'] ) ? absint( wp_unslash( $source['max_players'] ) ) : 0,
			'current_players' => isset( $source['current_players'] ) ? absint( wp_unslash( $source['current_players'] ) ) : 0,
			'start_time'      => isset( $source['start_time'] ) ? self::sanitize_field_by_type( wp_unslash( $source['start_time'] ), 'datetime' ) : '',
			'skill_level'     => isset( $source['skill_level'] ) ? sanitize_text_field( wp_unslash( $source['skill_level'] ) ) : '',
			'lobby_status'    => isset( $source['lobby_status'] ) ? self::normalize_lobby_status( wp_unslash( $source['lobby_status'] ) ) : '',
			'invite_link'     => isset( $source['invite_link'] ) ? sanitize_text_field( wp_unslash( $source['invite_link'] ) ) : '',
			'description'     => isset( $source['description'] ) ? wp_kses_post( wp_unslash( $source['description'] ) ) : '',
		);
	}

	private static function validate_lobby_form_values( array $values ): array {
		$errors = array();

		$required_fields = array(
			'hub_type'     => __( 'Lobby Hub is required.', 'never-alone-core' ),
			'lobby_title'  => __( 'Lobby Title is required.', 'never-alone-core' ),
			'game_name'    => __( 'Game Name is required.', 'never-alone-core' ),
			'platform'     => __( 'Platform is required.', 'never-alone-core' ),
			'max_players'  => __( 'Max Players is required.', 'never-alone-core' ),
			'start_time'   => __( 'Start Date and Time is required.', 'never-alone-core' ),
			'skill_level'  => __( 'Skill Level is required.', 'never-alone-core' ),
			'lobby_status' => __( 'Lobby Status is required.', 'never-alone-core' ),
			'description'  => __( 'Description is required.', 'never-alone-core' ),
		);

		foreach ( $required_fields as $field_key => $message ) {
			if ( empty( $values[ $field_key ] ) ) {
				$errors[] = $message;
			}
		}

		if ( $values['hub_type'] && ! array_key_exists( $values['hub_type'], self::get_hub_type_options() ) ) {
			$errors[] = __( 'Please choose a valid lobby hub.', 'never-alone-core' );
		}

		if ( $values['game_name'] && ! array_key_exists( $values['game_name'], self::get_game_options() ) ) {
			$errors[] = __( 'Please choose a valid game.', 'never-alone-core' );
		}

		if ( $values['hub_type'] && $values['game_name'] ) {
			$allowed_games = 'cross_platform' === $values['hub_type'] ? self::get_cross_platform_game_options() : self::get_vr_game_options();

			if ( ! array_key_exists( $values['game_name'], $allowed_games ) ) {
				$errors[] = __( 'Please choose a game that belongs to the selected lobby hub.', 'never-alone-core' );
			}
		}

		if ( $values['platform'] && ! array_key_exists( $values['platform'], self::get_platform_options() ) ) {
			$errors[] = __( 'Please choose a valid platform.', 'never-alone-core' );
		}

		if ( $values['skill_level'] && ! array_key_exists( $values['skill_level'], self::get_skill_level_options() ) ) {
			$errors[] = __( 'Please choose a valid skill level.', 'never-alone-core' );
		}

		if ( $values['lobby_status'] && ! array_key_exists( $values['lobby_status'], self::get_lobby_statuses() ) ) {
			$errors[] = __( 'Please choose a valid lobby status.', 'never-alone-core' );
		}

		if ( $values['max_players'] < 1 ) {
			$errors[] = __( 'Max Players must be at least 1.', 'never-alone-core' );
		}

		if ( $values['current_players'] > $values['max_players'] && $values['max_players'] > 0 ) {
			$errors[] = __( 'Current Players cannot be greater than Max Players.', 'never-alone-core' );
		}

		return $errors;
	}

	private static function render_text_field( string $field_key, string $label, string $type = 'text', bool $required = false, array $attributes = array() ): void {
		$field_id = 'vr-create-' . str_replace( '_', '-', $field_key );
		?>
		<div class="vr-create-lobby__field">
			<label for="<?php echo esc_attr( $field_id ); ?>">
				<?php echo esc_html( $label ); ?>
				<?php if ( $required ) : ?>
					<span aria-hidden="true">*</span>
				<?php endif; ?>
			</label>
			<input
				id="<?php echo esc_attr( $field_id ); ?>"
				name="<?php echo esc_attr( $field_key ); ?>"
				type="<?php echo esc_attr( $type ); ?>"
				value="<?php echo esc_attr( self::get_form_value( $field_key ) ); ?>"
				<?php echo $required ? 'required' : ''; ?>
				<?php foreach ( $attributes as $attribute_key => $attribute_value ) : ?>
					<?php echo esc_attr( $attribute_key ); ?>="<?php echo esc_attr( $attribute_value ); ?>"
				<?php endforeach; ?>
			>
		</div>
		<?php
	}

	private static function render_select_field( string $field_key, string $label, array $options, bool $required = false ): void {
		$field_id = 'vr-create-' . str_replace( '_', '-', $field_key );
		$value    = self::get_form_value( $field_key );
		?>
		<div class="vr-create-lobby__field">
			<label for="<?php echo esc_attr( $field_id ); ?>">
				<?php echo esc_html( $label ); ?>
				<?php if ( $required ) : ?>
					<span aria-hidden="true">*</span>
				<?php endif; ?>
			</label>
			<select id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $field_key ); ?>" <?php echo $required ? 'required' : ''; ?>>
				<option value=""><?php esc_html_e( 'Select an option', 'never-alone-core' ); ?></option>
				<?php foreach ( $options as $option_value => $option_label ) : ?>
					<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>>
						<?php echo esc_html( $option_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php
	}

	private static function render_game_select_field(): void {
		$value = self::get_form_value( 'game_name' );
		?>
		<div class="vr-create-lobby__field">
			<label for="vr-create-game-name">
				<?php esc_html_e( 'Game Name', 'never-alone-core' ); ?>
				<span aria-hidden="true">*</span>
			</label>
			<select id="vr-create-game-name" name="game_name" required>
				<option value=""><?php esc_html_e( 'Select a game', 'never-alone-core' ); ?></option>
				<optgroup label="<?php esc_attr_e( 'VR Lobby Hub', 'never-alone-core' ); ?>" data-hub-group="vr">
					<?php foreach ( self::get_vr_game_options() as $option_value => $option_label ) : ?>
						<option value="<?php echo esc_attr( $option_value ); ?>" data-hub="vr" <?php selected( $value, $option_value ); ?>>
							<?php echo esc_html( $option_label ); ?>
						</option>
					<?php endforeach; ?>
				</optgroup>
				<optgroup label="<?php esc_attr_e( 'Cross-Platform Lobby Hub', 'never-alone-core' ); ?>" data-hub-group="cross_platform">
					<?php foreach ( self::get_cross_platform_game_options() as $option_value => $option_label ) : ?>
						<option value="<?php echo esc_attr( $option_value ); ?>" data-hub="cross_platform" <?php selected( $value, $option_value ); ?>>
							<?php echo esc_html( $option_label ); ?>
						</option>
					<?php endforeach; ?>
				</optgroup>
			</select>
		</div>
		<?php
	}

	private static function render_create_lobby_form_script(): void {
		?>
		<script>
			(function () {
				var hubSelect = document.getElementById('vr-create-hub-type');
				var gameSelect = document.getElementById('vr-create-game-name');

				if (!hubSelect || !gameSelect) {
					return;
				}

				function syncGameOptions() {
					var selectedHub = hubSelect.value;
					var activeValueStillVisible = false;

					Array.prototype.forEach.call(gameSelect.options, function (option) {
						var optionHub = option.getAttribute('data-hub');
						var isVisible = !optionHub || optionHub === selectedHub;

						option.hidden = !isVisible;
						option.disabled = !isVisible;

						if (option.selected && isVisible) {
							activeValueStillVisible = true;
						}
					});

					if (!activeValueStillVisible) {
						gameSelect.value = '';
					}
				}

				hubSelect.addEventListener('change', syncGameOptions);
				syncGameOptions();
			})();
		</script>
		<?php
	}

	private static function get_form_value( string $field_key ) {
		if ( isset( self::$form_values[ $field_key ] ) ) {
			if ( 'start_time' === $field_key && self::$form_values[ $field_key ] ) {
				return date( 'Y-m-d\TH:i', strtotime( self::$form_values[ $field_key ] ) );
			}

			return self::$form_values[ $field_key ];
		}

		return '';
	}

	private static function get_option_label( string $value, array $options ): string {
		return $options[ $value ] ?? $value;
	}

	private static function normalize_hub_type( $value ): string {
		$value = sanitize_key( $value );

		if ( array_key_exists( $value, self::get_hub_type_options() ) ) {
			return $value;
		}

		foreach ( self::get_hub_type_options() as $hub_value => $hub_label ) {
			unset( $hub_label );

			if ( self::get_hub_term_slug( $hub_value ) === $value ) {
				return $hub_value;
			}
		}

		return '';
	}

	private static function get_hub_term_slug( string $hub_type ): string {
		$map = array(
			'vr'             => 'vr-lobby-hub',
			'cross_platform' => 'cross-platform-lobby-hub',
		);

		return $map[ $hub_type ] ?? '';
	}

	private static function get_hub_type_from_term_slug( string $term_slug ): string {
		foreach ( self::get_hub_type_options() as $hub_value => $hub_label ) {
			unset( $hub_label );

			if ( self::get_hub_term_slug( $hub_value ) === $term_slug ) {
				return $hub_value;
			}
		}

		return '';
	}

	private static function get_lobby_hub_type( int $post_id ): string {
		$terms = wp_get_object_terms(
			$post_id,
			self::HUB_TAXONOMY,
			array( 'fields' => 'slugs' )
		);

		if ( ! is_wp_error( $terms ) && ! empty( $terms ) ) {
			$hub_type = self::get_hub_type_from_term_slug( $terms[0] );

			if ( $hub_type ) {
				return $hub_type;
			}
		}

		$compat_hub_type = self::normalize_hub_type( get_post_meta( $post_id, '_hub_type', true ) );

		if ( $compat_hub_type ) {
			return $compat_hub_type;
		}

		return self::normalize_hub_type( get_post_meta( $post_id, 'hub_type', true ) );
	}

	private static function set_lobby_hub_type( int $post_id, string $hub_type ): void {
		$hub_type = self::normalize_hub_type( $hub_type );

		if ( ! $hub_type ) {
			wp_set_object_terms( $post_id, array(), self::HUB_TAXONOMY, false );
			delete_post_meta( $post_id, '_hub_type' );
			delete_post_meta( $post_id, 'hub_type' );
			return;
		}

		wp_set_object_terms( $post_id, self::get_hub_term_slug( $hub_type ), self::HUB_TAXONOMY, false );
		update_post_meta( $post_id, '_hub_type', $hub_type );
		update_post_meta( $post_id, 'hub_type', $hub_type );
	}

	private static function migrate_legacy_hub_meta_to_taxonomy(): void {
		if ( get_option( 'never_alone_hub_type_taxonomy_migrated' ) ) {
			return;
		}

		$query = new WP_Query(
			array(
				'post_type'      => self::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		foreach ( $query->posts as $post_id ) {
			$hub_type = self::get_lobby_hub_type( absint( $post_id ) );

			if ( $hub_type ) {
				self::set_lobby_hub_type( absint( $post_id ), $hub_type );
			}
		}

		update_option( 'never_alone_hub_type_taxonomy_migrated', '1' );
	}

	private static function get_hub_type_options(): array {
		return array(
			'vr'             => __( 'VR Lobby Hub', 'never-alone-core' ),
			'cross_platform' => __( 'Cross-Platform Lobby Hub', 'never-alone-core' ),
		);
	}

	private static function get_game_community_status_options(): array {
		return array(
			'hot'    => __( 'Hot', 'never-alone-core' ),
			'open'   => __( 'Open', 'never-alone-core' ),
			'new'    => __( 'New', 'never-alone-core' ),
			'live'   => __( 'Live', 'never-alone-core' ),
			'closed' => __( 'Closed', 'never-alone-core' ),
		);
	}

	private static function get_game_community_slug_options(): array {
		return array(
			''                       => __( 'None', 'never-alone-core' ),
			'ghosts-of-tabor'        => __( 'Ghosts of Tabor', 'never-alone-core' ),
			'contractors-showdown'   => __( 'Contractors Showdown', 'never-alone-core' ),
			'arc-raiders'            => __( 'ARC Raiders', 'never-alone-core' ),
			'vrchat'                 => __( 'VRChat', 'never-alone-core' ),
			'fortnite'               => __( 'Fortnite', 'never-alone-core' ),
			'helldivers-2'           => __( 'Helldivers 2', 'never-alone-core' ),
			'contractors'            => __( 'Contractors', 'never-alone-core' ),
			'vr-general'             => __( 'VR General', 'never-alone-core' ),
			'cross-platform'         => __( 'Cross-Platform', 'never-alone-core' ),
		);
	}

	private static function get_hangout_icon_options(): array {
		return array(
			'lounge'     => __( 'Lounge', 'never-alone-core' ),
			'trophy'     => __( 'Trophy', 'never-alone-core' ),
			'music'      => __( 'Music', 'never-alone-core' ),
			'group'      => __( 'Group', 'never-alone-core' ),
			'raid'       => __( 'Raid', 'never-alone-core' ),
			'training'   => __( 'Training', 'never-alone-core' ),
			'new-player' => __( 'New Player', 'never-alone-core' ),
		);
	}

	private static function get_hangout_color_options(): array {
		return array(
			'magenta' => __( 'Magenta', 'never-alone-core' ),
			'cyan'    => __( 'Cyan', 'never-alone-core' ),
			'purple'  => __( 'Purple', 'never-alone-core' ),
			'blue'    => __( 'Blue', 'never-alone-core' ),
			'green'   => __( 'Green', 'never-alone-core' ),
			'orange'  => __( 'Orange', 'never-alone-core' ),
		);
	}

	private static function get_hangout_status_options(): array {
		return array(
			'open'     => __( 'Open', 'never-alone-core' ),
			'live'     => __( 'Live', 'never-alone-core' ),
			'featured' => __( 'Featured', 'never-alone-core' ),
			'closed'   => __( 'Closed', 'never-alone-core' ),
		);
	}

	private static function get_event_status_options(): array {
		return array(
			'upcoming'  => __( 'Upcoming', 'never-alone-core' ),
			'live'      => __( 'Live', 'never-alone-core' ),
			'featured'  => __( 'Featured', 'never-alone-core' ),
			'completed' => __( 'Completed', 'never-alone-core' ),
			'cancelled' => __( 'Cancelled', 'never-alone-core' ),
		);
	}

	private static function get_match_game_options(): array {
		return array(
			'ghosts_of_tabor'       => __( 'Ghosts of Tabor', 'never-alone-core' ),
			'contractors_showdown'  => __( 'Contractors Showdown', 'never-alone-core' ),
			'contractors'           => __( 'Contractors', 'never-alone-core' ),
			'vrchat'                => __( 'VRChat', 'never-alone-core' ),
			'population_one'        => __( 'Population: One', 'never-alone-core' ),
			'rec_room'              => __( 'Rec Room', 'never-alone-core' ),
			'gorilla_tag'           => __( 'Gorilla Tag', 'never-alone-core' ),
			'breachers'             => __( 'Breachers', 'never-alone-core' ),
			'arc_raiders'           => __( 'ARC Raiders', 'never-alone-core' ),
			'fortnite'              => __( 'Fortnite', 'never-alone-core' ),
			'call_of_duty_warzone'  => __( 'Call of Duty / Warzone', 'never-alone-core' ),
			'apex_legends'          => __( 'Apex Legends', 'never-alone-core' ),
			'marvel_rivals'         => __( 'Marvel Rivals', 'never-alone-core' ),
			'helldivers_2'          => __( 'Helldivers 2', 'never-alone-core' ),
			'destiny_2'             => __( 'Destiny 2', 'never-alone-core' ),
			'minecraft'             => __( 'Minecraft', 'never-alone-core' ),
			'roblox'                => __( 'Roblox', 'never-alone-core' ),
			'rocket_league'         => __( 'Rocket League', 'never-alone-core' ),
			'phasmophobia'          => __( 'Phasmophobia', 'never-alone-core' ),
			'lethal_company'        => __( 'Lethal Company', 'never-alone-core' ),
			'valorant'              => __( 'Valorant', 'never-alone-core' ),
			'league_of_legends'     => __( 'League of Legends', 'never-alone-core' ),
		);
	}

	private static function get_match_platform_options(): array {
		return array(
			'meta_quest'       => __( 'Meta Quest', 'never-alone-core' ),
			'pc_vr_steamvr'    => __( 'PC VR / SteamVR', 'never-alone-core' ),
			'playstation_vr2'  => __( 'PlayStation VR2', 'never-alone-core' ),
			'pico'             => __( 'PICO', 'never-alone-core' ),
			'pc'               => __( 'PC', 'never-alone-core' ),
			'xbox_series_xs'   => __( 'Xbox Series X/S', 'never-alone-core' ),
			'xbox_one'         => __( 'Xbox One', 'never-alone-core' ),
			'playstation_5'    => __( 'PlayStation 5', 'never-alone-core' ),
			'playstation_4'    => __( 'PlayStation 4', 'never-alone-core' ),
			'nintendo_switch'  => __( 'Nintendo Switch', 'never-alone-core' ),
			'mobile'           => __( 'Mobile', 'never-alone-core' ),
			'cross_platform'   => __( 'Cross-platform', 'never-alone-core' ),
		);
	}

	private static function get_match_play_style_options(): array {
		return array(
			'casual'             => __( 'Casual', 'never-alone-core' ),
			'competitive'        => __( 'Competitive', 'never-alone-core' ),
			'tactical'           => __( 'Tactical', 'never-alone-core' ),
			'co_op_focused'      => __( 'Co-op focused', 'never-alone-core' ),
			'social_chill'       => __( 'Social / chill', 'never-alone-core' ),
			'beginner_friendly'  => __( 'Beginner-friendly', 'never-alone-core' ),
			'objective_focused'  => __( 'Objective-focused', 'never-alone-core' ),
			'aggressive'         => __( 'Aggressive', 'never-alone-core' ),
			'stealthy'           => __( 'Stealthy', 'never-alone-core' ),
			'strategic'          => __( 'Strategic', 'never-alone-core' ),
			'explorer'           => __( 'Explorer', 'never-alone-core' ),
			'grinder'            => __( 'Grinder', 'never-alone-core' ),
			'teacher_guide'      => __( 'Teacher / guide', 'never-alone-core' ),
		);
	}

	private static function get_match_skill_options(): array {
		return array(
			'beginner'      => __( 'Beginner', 'never-alone-core' ),
			'casual'        => __( 'Casual', 'never-alone-core' ),
			'intermediate'  => __( 'Intermediate', 'never-alone-core' ),
			'competitive'   => __( 'Competitive', 'never-alone-core' ),
			'expert'        => __( 'Expert', 'never-alone-core' ),
		);
	}

	private static function get_match_region_options(): array {
		return array(
			'north_america'  => __( 'North America', 'never-alone-core' ),
			'europe'         => __( 'Europe', 'never-alone-core' ),
			'asia'           => __( 'Asia', 'never-alone-core' ),
			'oceania'        => __( 'Oceania', 'never-alone-core' ),
			'south_america'  => __( 'South America', 'never-alone-core' ),
			'global'         => __( 'Global', 'never-alone-core' ),
		);
	}

	private static function get_match_voice_options(): array {
		return array(
			'mic_on'             => __( 'Mic On', 'never-alone-core' ),
			'mic_optional'       => __( 'Mic Optional', 'never-alone-core' ),
			'text_only'          => __( 'Text Only', 'never-alone-core' ),
			'discord_preferred'  => __( 'Discord Preferred', 'never-alone-core' ),
			'in_game_chat'       => __( 'In-Game Chat Preferred', 'never-alone-core' ),
			'quiet_player'       => __( 'Quiet Player', 'never-alone-core' ),
			'very_social'        => __( 'Very Social', 'never-alone-core' ),
		);
	}

	private static function get_match_age_group_options(): array {
		return array(
			'prefer_not_to_say' => __( 'Prefer not to say', 'never-alone-core' ),
			'under_18'         => __( 'Under 18', 'never-alone-core' ),
			'18_24'            => __( '18–24', 'never-alone-core' ),
			'25_34'            => __( '25–34', 'never-alone-core' ),
			'35_44'            => __( '35–44', 'never-alone-core' ),
			'45_plus'          => __( '45+', 'never-alone-core' ),
		);
	}

	private static function get_match_language_preference_options(): array {
		return array(
			'clean'              => __( 'Clean language preferred', 'never-alone-core' ),
			'casual'             => __( 'Casual language okay', 'never-alone-core' ),
			'stream_friendly'    => __( 'Stream-friendly', 'never-alone-core' ),
			'quiet'              => __( 'Quiet / minimal talking', 'never-alone-core' ),
			'adult_uncensored'   => __( 'Uncensored adult comms', 'never-alone-core' ),
		);
	}

	private static function get_match_preferred_mode_options(): array {
		return array(
			'pve'         => __( 'PvE', 'never-alone-core' ),
			'pvp'         => __( 'PvP', 'never-alone-core' ),
			'co_op'       => __( 'Co-op', 'never-alone-core' ),
			'competitive' => __( 'Competitive', 'never-alone-core' ),
			'social'      => __( 'Social', 'never-alone-core' ),
		);
	}

	private static function get_match_lobby_vibe_options(): array {
		return array(
			'casual_chill'      => __( 'Casual chill', 'never-alone-core' ),
			'serious_squad'     => __( 'Serious squad', 'never-alone-core' ),
			'beginner_friendly' => __( 'Beginner-friendly', 'never-alone-core' ),
			'quiet_focus'       => __( 'Quiet focus', 'never-alone-core' ),
			'high_energy'       => __( 'High energy', 'never-alone-core' ),
		);
	}

	private static function get_match_availability_options(): array {
		return array(
			'weekday_mornings'    => __( 'Weekday Mornings', 'never-alone-core' ),
			'weekday_afternoons'  => __( 'Weekday Afternoons', 'never-alone-core' ),
			'weekday_evenings'    => __( 'Weekday Evenings', 'never-alone-core' ),
			'late_night'          => __( 'Late Night', 'never-alone-core' ),
			'weekends'            => __( 'Weekends', 'never-alone-core' ),
			'flexible'            => __( 'Flexible', 'never-alone-core' ),
		);
	}

	private static function get_friend_request_preference_options(): array {
		return array(
			'anyone'                => __( 'Anyone can send me a friend request', 'never-alone-core' ),
			'strong_matches_only'   => __( 'Only strong matches can send me a request', 'never-alone-core' ),
			'ask_first'             => __( 'Ask before adding me', 'never-alone-core' ),
			'lobby_members_only'    => __( 'Lobby members only', 'never-alone-core' ),
			'hidden'                => __( 'Do not show my gamertags publicly', 'never-alone-core' ),
		);
	}

	private static function get_contact_visibility_options(): array {
		return array(
			'everyone'         => __( 'Show to everyone', 'never-alone-core' ),
			'logged_in_users'  => __( 'Show only to logged-in users', 'never-alone-core' ),
			'matched_players'  => __( 'Show only to matched players', 'never-alone-core' ),
			'lobby_members'    => __( 'Show only to joined lobby members', 'never-alone-core' ),
			'private'          => __( 'Keep private', 'never-alone-core' ),
		);
	}

	private static function get_player_status_options(): array {
		return array(
			'available'          => __( 'Available', 'never-alone-core' ),
			'ready_to_invite'    => __( 'Ready to be Invited', 'never-alone-core' ),
			'looking_for_squad'  => __( 'Looking for Squad', 'never-alone-core' ),
			'in_lobby'           => __( 'In Lobby', 'never-alone-core' ),
			'in_game'            => __( 'In Game', 'never-alone-core' ),
			'in_raid'            => __( 'In Raid', 'never-alone-core' ),
			'away'               => __( 'Away', 'never-alone-core' ),
			'do_not_disturb'     => __( 'Do Not Disturb', 'never-alone-core' ),
			'offline'            => __( 'Offline', 'never-alone-core' ),
		);
	}

	private static function get_avatar_base_options(): array {
		return array(
			'explorer'       => __( 'Explorer', 'never-alone-core' ),
			'tactical'       => __( 'Tactical', 'never-alone-core' ),
			'cyber_runner'   => __( 'Cyber Runner', 'never-alone-core' ),
			'chill_player'   => __( 'Chill Player', 'never-alone-core' ),
			'streamer'       => __( 'Streamer', 'never-alone-core' ),
			'vr_pilot'       => __( 'VR Pilot', 'never-alone-core' ),
			'arcade_hero'    => __( 'Arcade Hero', 'never-alone-core' ),
			'squad_captain'  => __( 'Squad Captain', 'never-alone-core' ),
		);
	}

	private static function get_avatar_presets(): array {
		$presets = array(
			'explorer'              => array( 'label' => __( 'Explorer', 'never-alone-core' ), 'filename' => 'explorer.png', 'description' => __( 'A starter identity for exploring Never Alone.', 'never-alone-core' ), 'unlock_type' => 'default', 'unlock_level' => 0, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'common', 'group' => 'starter' ),
			'chill_player'          => array( 'label' => __( 'Chill Player', 'never-alone-core' ), 'filename' => 'chill-player.png', 'description' => __( 'Relaxed, social, and squad friendly.', 'never-alone-core' ), 'unlock_type' => 'default', 'unlock_level' => 0, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'common', 'group' => 'starter' ),
			'tactical'              => array( 'label' => __( 'Tactical', 'never-alone-core' ), 'filename' => 'tactical.png', 'description' => __( 'For focused squad play.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 3, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'rare', 'group' => 'tactical' ),
			'arcade_hero'           => array( 'label' => __( 'Arcade Hero', 'never-alone-core' ), 'filename' => 'arcade-hero.png', 'description' => __( 'Bright arcade energy.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 5, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'rare', 'group' => 'arcade' ),
			'cyber_runner'          => array( 'label' => __( 'Cyber Runner', 'never-alone-core' ), 'filename' => 'cyber-runner.png', 'description' => __( 'Fast, neon, and cyber-ready.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 10, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'epic', 'group' => 'cyber' ),
			'vr_pilot'              => array( 'label' => __( 'VR Pilot', 'never-alone-core' ), 'filename' => 'vr-pilot.png', 'description' => __( 'Built for immersive VR worlds.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 15, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'epic', 'group' => 'vr' ),
			'squad_captain'         => array( 'label' => __( 'Squad Captain', 'never-alone-core' ), 'filename' => 'squad-captain.png', 'description' => __( 'Lead the raid team.', 'never-alone-core' ), 'unlock_type' => 'hybrid', 'unlock_level' => 25, 'unlock_badge' => 'raid_host', 'unlock_streamer_tier' => 0, 'rarity' => 'legendary', 'group' => 'raid' ),
			'streamer'              => array( 'label' => __( 'Streamer', 'never-alone-core' ), 'filename' => 'streamer.png', 'description' => __( 'Creator-ready identity.', 'never-alone-core' ), 'unlock_type' => 'streamer_tier', 'unlock_level' => 0, 'unlock_badge' => '', 'unlock_streamer_tier' => 1, 'rarity' => 'exclusive', 'group' => 'streamer' ),
			'arcade_rookie'         => array( 'label' => __( 'Arcade Rookie', 'never-alone-core' ), 'filename' => 'arcade-rookie.png', 'description' => __( 'A fresh arcade contender.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 3, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'rare', 'group' => 'arcade' ),
			'neon_scout'            => array( 'label' => __( 'Neon Scout', 'never-alone-core' ), 'filename' => 'neon-scout.png', 'description' => __( 'Scout ahead in neon style.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 3, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'rare', 'group' => 'tactical' ),
			'squad_medic'           => array( 'label' => __( 'Squad Medic', 'never-alone-core' ), 'filename' => 'squad-medic.png', 'description' => __( 'Keeps the squad alive.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 5, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'rare', 'group' => 'tactical' ),
			'vr_nomad'              => array( 'label' => __( 'VR Nomad', 'never-alone-core' ), 'filename' => 'vr-nomad.png', 'description' => __( 'Moves between VR worlds.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 5, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'rare', 'group' => 'vr' ),
			'neon_hacker'           => array( 'label' => __( 'Neon Hacker', 'never-alone-core' ), 'filename' => 'neon-hacker.png', 'description' => __( 'Cyber specialist energy.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 10, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'epic', 'group' => 'cyber' ),
			'rift_walker'           => array( 'label' => __( 'Rift Walker', 'never-alone-core' ), 'filename' => 'rift-walker.png', 'description' => __( 'Steps through the rift.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 10, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'epic', 'group' => 'cyber' ),
			'arena_specialist'      => array( 'label' => __( 'Arena Specialist', 'never-alone-core' ), 'filename' => 'arena-specialist.png', 'description' => __( 'Ready for competitive arenas.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 15, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'epic', 'group' => 'vr' ),
			'ghost_operator'        => array( 'label' => __( 'Ghost Operator', 'never-alone-core' ), 'filename' => 'ghost-operator.png', 'description' => __( 'Quiet tactical presence.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 15, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'epic', 'group' => 'tactical' ),
			'raid_commander'        => array( 'label' => __( 'Raid Commander', 'never-alone-core' ), 'filename' => 'raid-commander.png', 'description' => __( 'Commands high-level raids.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 25, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'legendary', 'group' => 'raid' ),
			'nexus_guardian'        => array( 'label' => __( 'Nexus Guardian', 'never-alone-core' ), 'filename' => 'nexus-guardian.png', 'description' => __( 'Guards the squad nexus.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 25, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'legendary', 'group' => 'raid' ),
			'legendary_signal'      => array( 'label' => __( 'Legendary Signal', 'never-alone-core' ), 'filename' => 'legendary-signal.png', 'description' => __( 'A legendary community signal.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 40, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'legendary', 'group' => 'legendary' ),
			'void_captain'          => array( 'label' => __( 'Void Captain', 'never-alone-core' ), 'filename' => 'void-captain.png', 'description' => __( 'Captain of the void squad.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 40, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'legendary', 'group' => 'legendary' ),
			'neon_warden'           => array( 'label' => __( 'Neon Warden', 'never-alone-core' ), 'filename' => 'neon-warden.png', 'description' => __( 'Warden of neon lobbies.', 'never-alone-core' ), 'unlock_type' => 'level', 'unlock_level' => 40, 'unlock_badge' => '', 'unlock_streamer_tier' => 0, 'rarity' => 'legendary', 'group' => 'legendary' ),
			'clip_runner'           => array( 'label' => __( 'Clip Runner', 'never-alone-core' ), 'filename' => 'clip-runner.png', 'description' => __( 'Creator clip specialist.', 'never-alone-core' ), 'unlock_type' => 'streamer_tier', 'unlock_level' => 0, 'unlock_badge' => '', 'unlock_streamer_tier' => 1, 'rarity' => 'exclusive', 'group' => 'streamer' ),
			'verified_creator'      => array( 'label' => __( 'Verified Creator', 'never-alone-core' ), 'filename' => 'verified-creator.png', 'description' => __( 'Verified creator identity.', 'never-alone-core' ), 'unlock_type' => 'streamer_tier', 'unlock_level' => 0, 'unlock_badge' => '', 'unlock_streamer_tier' => 2, 'rarity' => 'exclusive', 'group' => 'streamer' ),
			'broadcast_legend'      => array( 'label' => __( 'Broadcast Legend', 'never-alone-core' ), 'filename' => 'broadcast-legend.png', 'description' => __( 'Top-tier broadcast partner.', 'never-alone-core' ), 'unlock_type' => 'streamer_tier', 'unlock_level' => 0, 'unlock_badge' => '', 'unlock_streamer_tier' => 5, 'rarity' => 'exclusive', 'group' => 'streamer' ),
			'founder_avatar'        => array( 'label' => __( 'Founder', 'never-alone-core' ), 'filename' => 'founder.png', 'description' => __( 'Founder-exclusive identity.', 'never-alone-core' ), 'unlock_type' => 'badge', 'unlock_level' => 0, 'unlock_badge' => 'founder', 'unlock_streamer_tier' => 0, 'rarity' => 'exclusive', 'group' => 'founder' ),
			'first_wave_avatar'     => array( 'label' => __( 'First Wave', 'never-alone-core' ), 'filename' => 'first-wave.png', 'description' => __( 'First Wave-exclusive identity.', 'never-alone-core' ), 'unlock_type' => 'badge', 'unlock_level' => 0, 'unlock_badge' => 'first_wave', 'unlock_streamer_tier' => 0, 'rarity' => 'exclusive', 'group' => 'founder' ),
			'signal_pioneer_avatar' => array( 'label' => __( 'Signal Pioneer', 'never-alone-core' ), 'filename' => 'signal-pioneer.png', 'description' => __( 'Signal Pioneer-exclusive identity.', 'never-alone-core' ), 'unlock_type' => 'badge', 'unlock_level' => 0, 'unlock_badge' => 'signal_pioneer', 'unlock_streamer_tier' => 0, 'rarity' => 'exclusive', 'group' => 'founder' ),
		);

		foreach ( $presets as $key => $preset ) {
			$presets[ $key ]['key'] = $key;
		}

		return $presets;
	}

	private static function user_can_use_avatar_preset( $user_id, $avatar_key ): bool {
		$user_id    = absint( $user_id );
		$avatar_key = sanitize_key( $avatar_key );
		$presets    = self::get_avatar_presets();

		if ( ! $user_id || ! isset( $presets[ $avatar_key ] ) ) {
			return false;
		}

		$preset        = $presets[ $avatar_key ];
		$unlock_type   = sanitize_key( $preset['unlock_type'] ?? '' );
		$level         = absint( get_user_meta( $user_id, 'na_player_level', true ) );
		$required      = absint( $preset['unlock_level'] ?? 0 );
		$badge         = sanitize_key( $preset['unlock_badge'] ?? '' );
		$streamer_tier = absint( get_user_meta( $user_id, 'na_streamer_tier', true ) );
		$required_tier = absint( $preset['unlock_streamer_tier'] ?? 0 );

		if ( 0 === $level ) {
			self::sync_user_rank_level( $user_id );
			$level = absint( get_user_meta( $user_id, 'na_player_level', true ) );
		}

		if ( 'default' === $unlock_type ) {
			return true;
		}

		if ( 'level' === $unlock_type ) {
			return $level >= $required;
		}

		if ( 'badge' === $unlock_type ) {
			return $badge && self::user_has_badge( $user_id, $badge );
		}

		if ( 'streamer_tier' === $unlock_type ) {
			return $streamer_tier >= $required_tier;
		}

		if ( 'hybrid' === $unlock_type ) {
			return ( $required && $level >= $required ) || ( $badge && self::user_has_badge( $user_id, $badge ) );
		}

		return false;
	}

	private static function get_user_unlocked_avatar_presets( $user_id ): array {
		$unlocked = array();

		foreach ( self::get_avatar_presets() as $key => $preset ) {
			if ( ! self::avatar_preset_file_exists( $preset['filename'] ) ) {
				continue;
			}

			if ( self::user_can_use_avatar_preset( $user_id, $key ) ) {
				$unlocked[ $key ] = $preset;
			}
		}

		return $unlocked;
	}

	private static function get_next_avatar_unlock_for_user( $user_id ): array {
		$user_id = absint( $user_id );

		if ( ! $user_id || ! get_userdata( $user_id ) ) {
			return array();
		}

		self::sync_user_rank_level( $user_id );

		$current_level = absint( get_user_meta( $user_id, 'na_player_level', true ) );
		$candidates    = array();

		foreach ( self::get_avatar_presets() as $key => $preset ) {
			unset( $key );

			$unlock_type = sanitize_key( $preset['unlock_type'] ?? '' );
			$level       = absint( $preset['unlock_level'] ?? 0 );

			if ( ! in_array( $unlock_type, array( 'level', 'hybrid' ), true ) || $level <= $current_level ) {
				continue;
			}

			$candidates[] = array(
				'avatar_label'   => sanitize_text_field( $preset['label'] ?? __( 'Avatar', 'never-alone-core' ) ),
				'required_level' => $level,
				'current_level'  => $current_level,
			);
		}

		if ( ! $candidates ) {
			return array(
				'avatar_label'   => '',
				'required_level' => 0,
				'current_level'  => $current_level,
				'complete'       => true,
			);
		}

		usort(
			$candidates,
			static function ( $a, $b ) {
				return absint( $a['required_level'] ) <=> absint( $b['required_level'] );
			}
		);

		$candidates[0]['complete'] = false;

		return $candidates[0];
	}

	private static function get_avatar_preset_url( $filename ): string {
		return plugin_dir_url( __FILE__ ) . 'assets/avatars/' . sanitize_file_name( $filename );
	}

	private static function avatar_preset_file_exists( $filename ): bool {
		$filename = sanitize_file_name( $filename );

		return $filename && file_exists( plugin_dir_path( __FILE__ ) . 'assets/avatars/' . $filename );
	}

	private static function get_avatar_preset_key_from_stored_value( $stored_value ): string {
		$stored_value = sanitize_text_field( (string) $stored_value );
		$stored_key   = sanitize_key( $stored_value );
		$filename     = sanitize_file_name( $stored_value );
		$presets      = self::get_avatar_presets();

		if ( isset( $presets[ $stored_key ] ) ) {
			return $stored_key;
		}

		foreach ( $presets as $key => $preset ) {
			if ( $filename && sanitize_file_name( $preset['filename'] ) === $filename ) {
				return $key;
			}
		}

		return 'explorer';
	}

	private static function get_safe_user_avatar_preset_key( int $user_id, bool $update_meta = false ): string {
		$stored_key = self::get_avatar_preset_key_from_stored_value( get_user_meta( $user_id, 'na_avatar_image', true ) );
		$presets    = self::get_avatar_presets();

		if (
			isset( $presets[ $stored_key ] )
			&& self::avatar_preset_file_exists( $presets[ $stored_key ]['filename'] )
			&& self::user_can_use_avatar_preset( $user_id, $stored_key )
		) {
			if ( $update_meta ) {
				update_user_meta( $user_id, 'na_avatar_image', $stored_key );
			}

			return $stored_key;
		}

		$fallback = isset( $presets['explorer'] ) && self::avatar_preset_file_exists( $presets['explorer']['filename'] ) ? 'explorer' : 'chill_player';
		if ( $update_meta ) {
			update_user_meta( $user_id, 'na_avatar_image', $fallback );
		}

		return $fallback;
	}

	private static function get_avatar_unlock_requirement_label( array $preset ): string {
		$unlock_type = sanitize_key( $preset['unlock_type'] ?? '' );
		$level       = absint( $preset['unlock_level'] ?? 0 );
		$badge_key   = sanitize_key( $preset['unlock_badge'] ?? '' );
		$tier        = absint( $preset['unlock_streamer_tier'] ?? 0 );

		if ( 'default' === $unlock_type ) {
			return __( 'Unlocked by default', 'never-alone-core' );
		}

		if ( 'level' === $unlock_type ) {
			return sprintf( __( 'Unlocks at Level %d', 'never-alone-core' ), $level );
		}

		if ( 'badge' === $unlock_type ) {
			$badges = self::get_available_badges();
			$label  = isset( $badges[ $badge_key ] ) ? $badges[ $badge_key ]['label'] : $badge_key;

			return sprintf( __( 'Requires %s badge', 'never-alone-core' ), $label );
		}

		if ( 'streamer_tier' === $unlock_type ) {
			return sprintf( __( 'Requires Streamer Tier %d', 'never-alone-core' ), $tier );
		}

		if ( 'hybrid' === $unlock_type ) {
			$badges = self::get_available_badges();
			$label  = isset( $badges[ $badge_key ] ) ? $badges[ $badge_key ]['label'] : $badge_key;

			return sprintf( __( 'Level %1$d or %2$s badge', 'never-alone-core' ), $level, $label );
		}

		return __( 'Locked', 'never-alone-core' );
	}

	private static function get_avatar_image_options(): array {
		$options = array();

		foreach ( self::get_avatar_presets() as $key => $preset ) {
			if ( ! self::avatar_preset_file_exists( $preset['filename'] ) ) {
				continue;
			}

			$options[ $key ] = array(
				'label' => $preset['label'],
				'image' => self::get_avatar_preset_url( $preset['filename'] ),
			);
		}

		return $options;
	}

	private static function get_avatar_color_options(): array {
		return array(
			'neon_blue'        => __( 'Neon Blue', 'never-alone-core' ),
			'electric_purple'  => __( 'Electric Purple', 'never-alone-core' ),
			'hot_pink'         => __( 'Hot Pink', 'never-alone-core' ),
			'lime_green'       => __( 'Lime Green', 'never-alone-core' ),
			'solar_orange'     => __( 'Solar Orange', 'never-alone-core' ),
			'ice_white'        => __( 'Ice White', 'never-alone-core' ),
			'shadow_black'     => __( 'Shadow Black', 'never-alone-core' ),
		);
	}

	private static function get_avatar_style_options(): array {
		return array(
			'futuristic'       => __( 'Futuristic', 'never-alone-core' ),
			'cartoon'          => __( 'Cartoon', 'never-alone-core' ),
			'pixel'            => __( 'Pixel', 'never-alone-core' ),
			'cyberpunk'        => __( 'Cyberpunk', 'never-alone-core' ),
			'minimal'          => __( 'Minimal', 'never-alone-core' ),
			'anime_inspired'   => __( 'Anime Inspired', 'never-alone-core' ),
			'esports'          => __( 'Esports', 'never-alone-core' ),
		);
	}

	private static function get_avatar_accessory_options(): array {
		return array(
			'vr_headset'         => __( 'VR Headset', 'never-alone-core' ),
			'gaming_headset'     => __( 'Gaming Headset', 'never-alone-core' ),
			'hoodie'             => __( 'Hoodie', 'never-alone-core' ),
			'tactical_vest'      => __( 'Tactical Vest', 'never-alone-core' ),
			'neon_glasses'       => __( 'Neon Glasses', 'never-alone-core' ),
			'controller_gloves'  => __( 'Controller Gloves', 'never-alone-core' ),
			'none'               => __( 'None', 'never-alone-core' ),
		);
	}

	private static function get_avatar_badge_options(): array {
		return array(
			'founder'             => __( 'Founder', 'never-alone-core' ),
			'squad_leader'        => __( 'Squad Leader', 'never-alone-core' ),
			'tactical_player'     => __( 'Tactical Player', 'never-alone-core' ),
			'chill_teammate'      => __( 'Chill Teammate', 'never-alone-core' ),
			'mic_on'              => __( 'Mic On', 'never-alone-core' ),
			'beginner_friendly'   => __( 'Beginner Friendly', 'never-alone-core' ),
			'night_owl'           => __( 'Night Owl', 'never-alone-core' ),
			'competitive'         => __( 'Competitive', 'never-alone-core' ),
		);
	}

	private static function get_avatar_background_options(): array {
		return array(
			'neon_grid'      => __( 'Neon Grid', 'never-alone-core' ),
			'vr_arena'       => __( 'VR Arena', 'never-alone-core' ),
			'space_lounge'   => __( 'Space Lounge', 'never-alone-core' ),
			'cyber_city'     => __( 'Cyber City', 'never-alone-core' ),
			'dark_gradient'  => __( 'Dark Gradient', 'never-alone-core' ),
			'arcade_room'    => __( 'Arcade Room', 'never-alone-core' ),
		);
	}

	private static function get_gamertag_field_labels(): array {
		return array(
			'na_meta_quest_username'    => __( 'Meta Quest Username', 'never-alone-core' ),
			'na_steam_username'         => __( 'Steam Username', 'never-alone-core' ),
			'na_steam_friend_code'      => __( 'Steam Friend Code', 'never-alone-core' ),
			'na_playstation_id'         => __( 'PlayStation ID', 'never-alone-core' ),
			'na_xbox_gamertag'          => __( 'Xbox Gamertag', 'never-alone-core' ),
			'na_nintendo_friend_code'   => __( 'Nintendo Friend Code', 'never-alone-core' ),
			'na_epic_games_username'    => __( 'Epic Games Username', 'never-alone-core' ),
			'na_discord_username'       => __( 'Discord Username', 'never-alone-core' ),
			'na_vrchat_username'        => __( 'VRChat Username', 'never-alone-core' ),
			'na_rec_room_username'      => __( 'Rec Room Username', 'never-alone-core' ),
			'na_roblox_username'        => __( 'Roblox Username', 'never-alone-core' ),
			'na_activision_id'          => __( 'Activision ID', 'never-alone-core' ),
			'na_riot_id'                => __( 'Riot ID', 'never-alone-core' ),
			'na_ea_id'                  => __( 'EA ID', 'never-alone-core' ),
		);
	}

	private static function get_game_options(): array {
		return array_merge( self::get_vr_game_options(), self::get_cross_platform_game_options() );
	}

	private static function get_vr_game_options(): array {
		return array(
			'ghosts-of-tabor'       => __( 'Ghosts of Tabor', 'never-alone-core' ),
			'contractors-showdown'  => __( 'Contractors Showdown', 'never-alone-core' ),
			'contractors'           => __( 'Contractors', 'never-alone-core' ),
			'vrchat'                => __( 'VRChat', 'never-alone-core' ),
			'population-one'        => __( 'Population: One', 'never-alone-core' ),
			'rec-room'              => __( 'Rec Room', 'never-alone-core' ),
			'gorilla-tag'           => __( 'Gorilla Tag', 'never-alone-core' ),
			'breachers'             => __( 'Breachers', 'never-alone-core' ),
			'forefront'             => __( 'Forefront', 'never-alone-core' ),
			'demeo'                 => __( 'Demeo', 'never-alone-core' ),
			'walkabout-mini-golf'   => __( 'Walkabout Mini Golf', 'never-alone-core' ),
			'among-us-vr'           => __( 'Among Us VR', 'never-alone-core' ),
			'pavlov'                => __( 'Pavlov', 'never-alone-core' ),
			'onward'                => __( 'Onward', 'never-alone-core' ),
			'zenith-the-last-city'  => __( 'Zenith: The Last City', 'never-alone-core' ),
			'arizona-sunshine-2'    => __( 'Arizona Sunshine 2', 'never-alone-core' ),
			'other-vr-game'         => __( 'Other VR Game', 'never-alone-core' ),
		);
	}

	private static function get_cross_platform_game_options(): array {
		return array(
			'arc-raiders'                => __( 'ARC Raiders', 'never-alone-core' ),
			'fortnite'                   => __( 'Fortnite', 'never-alone-core' ),
			'call-of-duty-warzone'       => __( 'Call of Duty / Warzone', 'never-alone-core' ),
			'apex-legends'               => __( 'Apex Legends', 'never-alone-core' ),
			'marvel-rivals'              => __( 'Marvel Rivals', 'never-alone-core' ),
			'helldivers-2'               => __( 'Helldivers 2', 'never-alone-core' ),
			'overwatch-2'                => __( 'Overwatch 2', 'never-alone-core' ),
			'rainbow-six-siege'          => __( 'Rainbow Six Siege', 'never-alone-core' ),
			'the-finals'                 => __( 'The Finals', 'never-alone-core' ),
			'destiny-2'                  => __( 'Destiny 2', 'never-alone-core' ),
			'minecraft'                  => __( 'Minecraft', 'never-alone-core' ),
			'roblox'                     => __( 'Roblox', 'never-alone-core' ),
			'rocket-league'              => __( 'Rocket League', 'never-alone-core' ),
			'ea-sports-fc'               => __( 'EA Sports FC', 'never-alone-core' ),
			'nba-2k'                     => __( 'NBA 2K', 'never-alone-core' ),
			'madden-nfl'                 => __( 'Madden NFL', 'never-alone-core' ),
			'gta-online'                 => __( 'GTA Online', 'never-alone-core' ),
			'sea-of-thieves'             => __( 'Sea of Thieves', 'never-alone-core' ),
			'no-mans-sky'                => __( 'No Man\'s Sky', 'never-alone-core' ),
			'warframe'                   => __( 'Warframe', 'never-alone-core' ),
			'phasmophobia'               => __( 'Phasmophobia', 'never-alone-core' ),
			'lethal-company'             => __( 'Lethal Company', 'never-alone-core' ),
			'baldurs-gate-3'             => __( 'Baldur\'s Gate 3', 'never-alone-core' ),
			'counter-strike-2'           => __( 'Counter-Strike 2', 'never-alone-core' ),
			'dota-2'                     => __( 'Dota 2', 'never-alone-core' ),
			'valorant'                   => __( 'Valorant', 'never-alone-core' ),
			'league-of-legends'          => __( 'League of Legends', 'never-alone-core' ),
			'other-pc-console-game'      => __( 'Other PC / Console Game', 'never-alone-core' ),
		);
	}

	private static function get_platform_options(): array {
		return array(
			'meta-quest'       => __( 'Meta Quest', 'never-alone-core' ),
			'pc-vr-steamvr'    => __( 'PC VR / SteamVR', 'never-alone-core' ),
			'playstation-vr2'  => __( 'PlayStation VR2', 'never-alone-core' ),
			'pico'             => __( 'PICO', 'never-alone-core' ),
			'pc'               => __( 'PC', 'never-alone-core' ),
			'xbox-series-xs'   => __( 'Xbox Series X/S', 'never-alone-core' ),
			'xbox-one'         => __( 'Xbox One', 'never-alone-core' ),
			'playstation-5'    => __( 'PlayStation 5', 'never-alone-core' ),
			'playstation-4'    => __( 'PlayStation 4', 'never-alone-core' ),
			'nintendo-switch'  => __( 'Nintendo Switch', 'never-alone-core' ),
			'mobile'           => __( 'Mobile', 'never-alone-core' ),
			'cross-platform'   => __( 'Cross-platform', 'never-alone-core' ),
		);
	}

	private static function get_skill_level_options(): array {
		return array(
			'casual'              => __( 'Casual', 'never-alone-core' ),
			'beginner-friendly'   => __( 'Beginner Friendly', 'never-alone-core' ),
			'intermediate'        => __( 'Intermediate', 'never-alone-core' ),
			'competitive'         => __( 'Competitive', 'never-alone-core' ),
		);
	}

	private static function get_field_labels(): array {
		return array(
			'hub_type'        => __( 'Lobby Hub', 'never-alone-core' ),
			'game_name'       => __( 'Game Name', 'never-alone-core' ),
			'platform'        => __( 'Platform', 'never-alone-core' ),
			'max_players'     => __( 'Max Players', 'never-alone-core' ),
			'current_players' => __( 'Current Players', 'never-alone-core' ),
			'start_time'      => __( 'Start Time', 'never-alone-core' ),
			'lobby_status'    => __( 'Lobby Status', 'never-alone-core' ),
			'skill_level'     => __( 'Skill Level', 'never-alone-core' ),
			'invite_link'     => __( 'Invite Link or Room Code', 'never-alone-core' ),
		);
	}

	private static function get_lobby_statuses(): array {
		return array(
			'Open'      => __( 'Open', 'never-alone-core' ),
			'Full'      => __( 'Full', 'never-alone-core' ),
			'Cancelled' => __( 'Cancelled', 'never-alone-core' ),
		);
	}

	private static function get_input_type( string $field_key ): string {
		if ( in_array( $field_key, array( 'max_players', 'current_players' ), true ) ) {
			return 'number';
		}

		if ( 'start_time' === $field_key ) {
			return 'datetime-local';
		}

		return 'text';
	}

	public static function format_lobby_start_time( string $start_time ): string {
		$timestamp = strtotime( $start_time );

		if ( ! $timestamp ) {
			return __( 'Start time TBD', 'never-alone-core' );
		}

		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	private static function render_match_profile_styles(): void {
		static $rendered = false;

		if ( $rendered ) {
			return;
		}

		$rendered = true;
		if ( ! wp_style_is( 'never-alone-lobby', 'enqueued' ) ) {
			wp_enqueue_style(
				'never-alone-lobby',
				plugin_dir_url( __FILE__ ) . 'assets/lobby.css',
				array(),
				'1.0.0'
			);
		}

		return;
		?>
		<style>
			.na-match-profile {
				background:
					radial-gradient(circle at 12% 0%, rgba(34, 211, 238, 0.16), transparent 28%),
					radial-gradient(circle at 88% 8%, rgba(217, 70, 239, 0.16), transparent 26%),
					rgba(3, 7, 18, 0.96);
				border: 1px solid rgba(91, 143, 255, 0.22);
				border-radius: 8px;
				color: #f8fafc;
				margin: 24px 0;
				padding: clamp(16px, 4vw, 28px);
			}
			.na-match-profile,
			.na-match-profile * {
				box-sizing: border-box;
			}
			.na-match-profile__grid {
				display: grid;
				gap: 12px;
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr));
				margin-bottom: 12px;
			}
			.na-match-profile__field {
				background: rgba(8, 13, 32, 0.82);
				border: 1px solid rgba(148, 163, 184, 0.22);
				border-radius: 8px;
				display: grid;
				gap: 10px;
				margin: 0;
				padding: 14px;
			}
			.na-match-profile__field label,
			.na-match-profile__field legend {
				color: #ffffff;
				font-size: 0.95rem;
				font-weight: 900;
				margin: 0;
				padding: 0;
			}
			.na-match-profile__field input,
			.na-match-profile__field select {
				background: rgba(15, 23, 42, 0.92);
				border: 1px solid rgba(34, 211, 238, 0.28);
				border-radius: 8px;
				color: #ffffff;
				font: inherit;
				min-height: 44px;
				padding: 10px 12px;
				width: 100%;
			}
			.na-match-profile__section-title {
				color: #ffffff;
				font-size: 1.15rem;
				margin: 4px 0 10px;
			}
			.na-match-profile__grid--handles {
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
			}
			.na-match-profile__checkboxes {
				display: grid;
				gap: 8px;
			}
			.na-match-profile__checkboxes label {
				align-items: center;
				background: rgba(255, 255, 255, 0.06);
				border: 1px solid rgba(148, 163, 184, 0.14);
				border-radius: 8px;
				color: #dbeafe;
				display: flex;
				font-size: 0.88rem;
				gap: 9px;
				padding: 9px 10px;
			}
			.na-match-profile__checkboxes input {
				accent-color: #22d3ee;
			}
			.na-match-profile__button {
				align-items: center;
				background: linear-gradient(135deg, #e879f9, #2563eb);
				border: 1px solid rgba(255, 255, 255, 0.16);
				border-radius: 8px;
				color: #ffffff;
				cursor: pointer;
				display: inline-flex;
				font-weight: 900;
				justify-content: center;
				min-height: 44px;
				padding: 11px 16px;
				text-decoration: none;
			}
			.na-match-profile__button:focus,
			.na-match-profile__button:hover {
				background: linear-gradient(135deg, #f0abfc, #38bdf8);
				color: #020617;
			}
			.na-match-profile__note {
				background: rgba(34, 211, 238, 0.1);
				border: 1px solid rgba(34, 211, 238, 0.22);
				border-radius: 8px;
				color: #bfdbfe;
				font-weight: 800;
				margin: 0 0 14px;
				padding: 12px 14px;
			}
			.na-match-profile__success,
			.na-match-profile__notice {
				border: 1px solid rgba(148, 163, 184, 0.22);
				border-radius: 8px;
				margin: 0 0 18px;
				padding: 14px 16px;
			}
			.na-match-profile__success {
				background: rgba(34, 197, 94, 0.14);
				color: #bbf7d0;
			}
			.na-match-profile__notice {
				background: rgba(37, 99, 235, 0.14);
				color: #bfdbfe;
				display: grid;
				gap: 12px;
				justify-items: start;
			}
			.na-match-profile__notice p {
				margin: 0;
			}
		</style>
		<?php
	}

	private static function render_player_matches_styles(): void {
		static $rendered = false;

		if ( $rendered ) {
			return;
		}

		$rendered = true;
		if ( ! wp_style_is( 'never-alone-lobby', 'enqueued' ) ) {
			wp_enqueue_style(
				'never-alone-lobby',
				plugin_dir_url( __FILE__ ) . 'assets/lobby.css',
				array(),
				'1.0.0'
			);
		}

		return;
		?>
		<style>
			.na-player-matches {
				background:
					radial-gradient(circle at 14% 0%, rgba(34, 211, 238, 0.16), transparent 28%),
					radial-gradient(circle at 86% 8%, rgba(217, 70, 239, 0.16), transparent 26%),
					rgba(3, 7, 18, 0.96);
				border: 1px solid rgba(91, 143, 255, 0.22);
				border-radius: 8px;
				color: #f8fafc;
				display: grid;
				gap: 16px;
				grid-template-columns: 1fr;
				margin: 24px 0;
				padding: clamp(16px, 4vw, 28px);
			}
			.na-player-matches,
			.na-player-matches * {
				box-sizing: border-box;
			}
			.na-matchmaking-intro,
			.na-matchmaking-section {
				background: rgba(8, 13, 32, 0.74);
				border: 1px solid rgba(148, 163, 184, 0.2);
				border-radius: 8px;
				padding: clamp(14px, 3vw, 20px);
			}
			.na-matchmaking-intro h2 {
				color: #ffffff;
				font-size: clamp(1.45rem, 3vw, 2.1rem);
				line-height: 1.08;
				margin: 0 0 8px;
			}
			.na-matchmaking-intro p {
				color: #bfdbfe;
				line-height: 1.55;
				margin: 0;
				max-width: 820px;
			}
			.na-matchmaking-section__heading {
				align-items: center;
				display: flex;
				justify-content: space-between;
				margin-bottom: 14px;
			}
			.na-matchmaking-section__heading h2 {
				color: #ffffff;
				font-size: clamp(1.15rem, 2.4vw, 1.45rem);
				margin: 0;
			}
			.na-player-matches__grid {
				display: grid;
				gap: 14px;
				grid-template-columns: repeat(2, minmax(0, 1fr));
			}
			.na-player-match-card {
				background: rgba(8, 13, 32, 0.86);
				border: 1px solid rgba(148, 163, 184, 0.22);
				border-radius: 8px;
				box-shadow: 0 18px 48px rgba(0, 0, 0, 0.24);
				display: grid;
				gap: 11px;
				padding: 14px;
			}
			.na-player-match-card__top {
				align-items: flex-start;
				display: flex;
				gap: 12px;
				justify-content: space-between;
				min-height: 34px;
			}
			.na-player-match-card h3 {
				color: #ffffff;
				font-size: 1.08rem;
				line-height: 1.2;
				margin: 0;
			}
			.na-player-match-card__score {
				align-self: flex-start;
				background: rgba(34, 211, 238, 0.12);
				border: 1px solid rgba(34, 211, 238, 0.32);
				border-radius: 999px;
				color: #67e8f9;
				font-size: 0.78rem;
				font-weight: 900;
				padding: 6px 9px;
				white-space: nowrap;
			}
			.na-player-match-card__summary {
				color: #dbeafe;
				font-size: 0.9rem;
				line-height: 1.45;
				margin: 0;
			}
			.na-player-match-card__tags {
				display: grid;
				gap: 8px;
			}
			.na-player-match-card__tags strong {
				color: #93c5fd;
				font-size: 0.72rem;
				text-transform: uppercase;
			}
			.na-player-match-card__tags div {
				display: flex;
				flex-wrap: wrap;
				gap: 6px;
				min-width: 0;
			}
			.na-player-match-card__tags span {
				background: rgba(255, 255, 255, 0.08);
				border: 1px solid rgba(148, 163, 184, 0.16);
				border-radius: 999px;
				color: #dbeafe;
				font-size: 0.78rem;
				font-weight: 800;
				padding: 6px 8px;
			}
			.na-player-match-card__connect {
				background: rgba(255, 255, 255, 0.055);
				border: 1px solid rgba(34, 211, 238, 0.18);
				border-radius: 8px;
				display: grid;
				gap: 8px;
				padding: 10px;
			}
			.na-player-match-card__connect > strong {
				color: #ffffff;
				font-size: 0.82rem;
				text-transform: uppercase;
			}
			.na-player-match-card__friend-preference {
				color: #bfdbfe;
				font-size: 0.82rem;
				margin: 0;
			}
			.na-player-match-card__handles {
				display: grid;
				gap: 7px;
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr));
			}
			.na-player-match-card__handle {
				background: rgba(15, 23, 42, 0.82);
				border: 1px solid rgba(148, 163, 184, 0.14);
				border-radius: 8px;
				display: grid;
				gap: 3px;
				padding: 8px;
			}
			.na-player-match-card__handle strong {
				color: #93c5fd;
				font-size: 0.68rem;
				text-transform: uppercase;
			}
			.na-player-match-card__handle span {
				color: #f8fafc;
				font-size: 0.82rem;
				font-weight: 800;
				overflow-wrap: anywhere;
			}
			.na-player-match-card__actions {
				display: flex;
				flex-wrap: wrap;
				gap: 9px;
				margin-top: 2px;
			}
			.na-player-match-card__actions button {
				background: linear-gradient(135deg, #e879f9, #2563eb);
				border: 1px solid rgba(255, 255, 255, 0.16);
				border-radius: 8px;
				color: #ffffff;
				cursor: pointer;
				font-weight: 900;
				min-height: 40px;
				padding: 9px 12px;
			}
			.na-player-match-card__actions button + button {
				background: rgba(15, 23, 42, 0.88);
				border-color: rgba(34, 211, 238, 0.32);
				color: #bfdbfe;
			}
			.na-player-match-card__actions button:focus,
			.na-player-match-card__actions button:hover {
				background: linear-gradient(135deg, #f0abfc, #38bdf8);
				color: #020617;
			}
			.na-player-matches__notice,
			.na-player-matches__empty {
				background: rgba(37, 99, 235, 0.14);
				border: 1px solid rgba(148, 163, 184, 0.22);
				border-radius: 8px;
				color: #bfdbfe;
				grid-column: 1 / -1;
				margin: 0;
				padding: 14px 16px;
			}
			@media (max-width: 860px) {
				.na-player-matches__grid {
					grid-template-columns: 1fr;
				}
			}
		</style>
		<?php
	}

	private static function render_recommended_lobbies_styles(): void {
		static $rendered = false;

		if ( $rendered ) {
			return;
		}

		$rendered = true;
		if ( ! wp_style_is( 'never-alone-lobby', 'enqueued' ) ) {
			wp_enqueue_style(
				'never-alone-lobby',
				plugin_dir_url( __FILE__ ) . 'assets/lobby.css',
				array(),
				'1.0.0'
			);
		}

		return;
		?>
		<style>
			.na-recommended-lobbies {
				background:
					radial-gradient(circle at 14% 0%, rgba(34, 211, 238, 0.16), transparent 28%),
					radial-gradient(circle at 86% 8%, rgba(217, 70, 239, 0.16), transparent 26%),
					rgba(3, 7, 18, 0.96);
				border: 1px solid rgba(91, 143, 255, 0.22);
				border-radius: 8px;
				color: #f8fafc;
				display: grid;
				gap: 16px;
				grid-template-columns: 1fr;
				margin: 24px 0;
				padding: clamp(16px, 4vw, 28px);
			}
			.na-recommended-lobbies,
			.na-recommended-lobbies * {
				box-sizing: border-box;
			}
			.na-recommended-lobbies .na-matchmaking-section {
				background: rgba(8, 13, 32, 0.74);
				border: 1px solid rgba(148, 163, 184, 0.2);
				border-radius: 8px;
				padding: clamp(14px, 3vw, 20px);
			}
			.na-recommended-lobbies .na-matchmaking-section__heading {
				align-items: center;
				display: flex;
				justify-content: space-between;
				margin-bottom: 14px;
			}
			.na-recommended-lobbies .na-matchmaking-section__heading h2 {
				color: #ffffff;
				font-size: clamp(1.15rem, 2.4vw, 1.45rem);
				margin: 0;
			}
			.na-recommended-lobbies__grid {
				display: grid;
				gap: 14px;
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
			}
			.na-recommended-lobby-card {
				background: rgba(8, 13, 32, 0.86);
				border: 1px solid rgba(148, 163, 184, 0.22);
				border-radius: 8px;
				box-shadow: 0 18px 48px rgba(0, 0, 0, 0.24);
				display: flex;
				flex-direction: column;
				gap: 14px;
				min-height: 220px;
				padding: 16px;
				transition: border-color 160ms ease, box-shadow 160ms ease, transform 160ms ease;
			}
			.na-recommended-lobby-card:focus-within,
			.na-recommended-lobby-card:hover {
				border-color: rgba(34, 211, 238, 0.42);
				box-shadow: 0 22px 58px rgba(0, 0, 0, 0.3), 0 0 28px rgba(34, 211, 238, 0.08);
				transform: translateY(-2px);
			}
			.na-recommended-lobby-card__top {
				align-items: flex-start;
				display: flex;
				gap: 12px;
				justify-content: space-between;
				min-height: 42px;
			}
			.na-recommended-lobby-card h3 {
				color: #ffffff;
				font-size: 1.08rem;
				line-height: 1.2;
				margin: 0;
			}
			.na-recommended-lobby-card__top span {
				align-self: flex-start;
				background: rgba(34, 211, 238, 0.12);
				border: 1px solid rgba(34, 211, 238, 0.32);
				border-radius: 999px;
				color: #67e8f9;
				font-size: 0.78rem;
				font-weight: 900;
				padding: 6px 9px;
				white-space: nowrap;
			}
			.na-recommended-lobby-card__meta {
				display: flex;
				flex-wrap: wrap;
				gap: 8px;
				margin-bottom: auto;
			}
			.na-recommended-lobby-card__meta span {
				background: rgba(255, 255, 255, 0.08);
				border: 1px solid rgba(148, 163, 184, 0.16);
				border-radius: 999px;
				color: #dbeafe;
				font-size: 0.78rem;
				font-weight: 800;
				padding: 6px 8px;
			}
			.na-recommended-lobby-card__button {
				align-items: center;
				background: linear-gradient(135deg, #e879f9, #2563eb);
				border: 1px solid rgba(255, 255, 255, 0.16);
				border-radius: 8px;
				color: #ffffff;
				display: inline-flex;
				font-weight: 900;
				justify-content: center;
				margin-top: auto;
				min-height: 40px;
				padding: 9px 12px;
				text-decoration: none;
			}
			.na-recommended-lobby-card__button:focus,
			.na-recommended-lobby-card__button:hover {
				background: linear-gradient(135deg, #f0abfc, #38bdf8);
				color: #020617;
			}
			.na-recommended-lobbies__notice,
			.na-recommended-lobbies__empty {
				background: rgba(37, 99, 235, 0.14);
				border: 1px solid rgba(148, 163, 184, 0.22);
				border-radius: 8px;
				color: #bfdbfe;
				grid-column: 1 / -1;
				margin: 0;
				padding: 14px 16px;
			}
		</style>
		<?php
	}

	private static function render_single_lobby_styles(): void {
		static $rendered = false;

		if ( $rendered ) {
			return;
		}

		$rendered = true;
		?>
		<style>
			.vr-single-lobby {
				color: #0f172a;
				margin: 0 auto;
				max-width: 1120px;
				padding: clamp(24px, 5vw, 56px) clamp(16px, 4vw, 28px);
			}
			.vr-single-lobby__hero {
				background: #0f172a;
				border-radius: 8px;
				color: #ffffff;
				margin-bottom: 24px;
				padding: clamp(24px, 5vw, 42px);
			}
			.vr-single-lobby__eyebrow {
				color: #67e8f9;
				font-size: 0.82rem;
				font-weight: 700;
				letter-spacing: 0;
				margin: 0 0 10px;
				text-transform: uppercase;
			}
			.vr-single-lobby__hero h1 {
				color: inherit;
				font-size: clamp(2rem, 5vw, 3.5rem);
				line-height: 1.05;
				margin: 0;
			}
			.vr-single-lobby__game {
				color: #d1fae5;
				font-size: 1.1rem;
				margin: 14px 0 0;
			}
			.vr-single-lobby__layout {
				display: grid;
				gap: 22px;
				grid-template-columns: minmax(0, 1fr) minmax(280px, 360px);
				margin-bottom: 22px;
			}
			.vr-single-lobby__panel,
			.vr-single-lobby__join,
			.vr-single-lobby__description {
				background: #ffffff;
				border: 1px solid #dbe3ec;
				border-radius: 8px;
				box-shadow: 0 14px 40px rgba(15, 23, 42, 0.08);
				padding: clamp(18px, 4vw, 28px);
			}
			.vr-single-lobby h2 {
				color: #0f172a;
				font-size: 1.2rem;
				margin: 0 0 16px;
			}
			.vr-single-lobby__details {
				display: grid;
				gap: 14px;
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
				margin: 0;
			}
			.vr-single-lobby__details div {
				background: #f8fafc;
				border: 1px solid #e2e8f0;
				border-radius: 8px;
				padding: 14px;
			}
			.vr-single-lobby__details dt {
				color: #475569;
				font-size: 0.82rem;
				font-weight: 700;
				margin-bottom: 5px;
				text-transform: uppercase;
			}
			.vr-single-lobby__details dd {
				font-weight: 700;
				margin: 0;
				overflow-wrap: anywhere;
			}
			.vr-single-lobby__details a {
				color: #0e7490;
			}
			.vr-single-lobby__join {
				align-self: start;
			}
			.vr-single-lobby__button {
				background: #0f766e;
				border: 0;
				border-radius: 6px;
				color: #ffffff;
				cursor: pointer;
				font-weight: 700;
				min-height: 44px;
				padding: 11px 18px;
				width: 100%;
			}
			.vr-single-lobby__button:focus,
			.vr-single-lobby__button:hover {
				background: #115e59;
			}
			.vr-single-lobby__notice,
			.vr-single-lobby__success,
			.vr-single-lobby__errors {
				border-radius: 8px;
				margin: 0;
				padding: 14px 16px;
			}
			.vr-single-lobby__notice {
				background: #eff6ff;
				color: #1e3a8a;
			}
			.vr-single-lobby__success {
				background: #ecfdf5;
				color: #065f46;
			}
			.vr-single-lobby__errors {
				background: #fef2f2;
				color: #991b1b;
				display: grid;
				gap: 8px;
				margin-bottom: 12px;
			}
			.vr-single-lobby__errors p {
				margin: 0;
			}
			.vr-single-lobby__content > :first-child {
				margin-top: 0;
			}
			.vr-single-lobby__content > :last-child {
				margin-bottom: 0;
			}
			.vr-game-lobby-card__title a {
				color: inherit;
				text-decoration: none;
			}
			.vr-game-lobby-card__title a:focus,
			.vr-game-lobby-card__title a:hover {
				color: #a7f3d0;
			}
			.vr-single-lobby {
				background:
					radial-gradient(circle at 15% 10%, rgba(34, 211, 238, 0.18), transparent 28%),
					radial-gradient(circle at 85% 0%, rgba(217, 70, 239, 0.18), transparent 30%),
					#030712;
				color: #f8fafc;
				max-width: none;
				min-height: 70vh;
				padding: clamp(20px, 4vw, 48px);
			}
			.vr-single-lobby__hero {
				align-items: flex-start;
				background:
					linear-gradient(135deg, rgba(15, 23, 42, 0.92), rgba(8, 13, 32, 0.76)),
					linear-gradient(90deg, rgba(34, 211, 238, 0.16), rgba(217, 70, 239, 0.16));
				border: 1px solid rgba(148, 163, 184, 0.28);
				box-shadow: 0 24px 70px rgba(0, 0, 0, 0.36), inset 0 0 60px rgba(34, 211, 238, 0.08);
				display: flex;
				gap: 22px;
				justify-content: space-between;
				margin: 0 auto 22px;
				max-width: 1180px;
				overflow: hidden;
				position: relative;
			}
			.vr-single-lobby__hero-copy {
				position: relative;
				z-index: 1;
			}
			.vr-single-lobby__hero h1 {
				font-size: clamp(2.15rem, 5vw, 4.4rem);
				max-width: 860px;
			}
			.vr-single-lobby__eyebrow {
				color: #22d3ee;
				text-shadow: 0 0 18px rgba(34, 211, 238, 0.65);
			}
			.vr-single-lobby__meta-line {
				display: flex;
				flex-wrap: wrap;
				gap: 10px;
				margin-top: 18px;
			}
			.vr-single-lobby__meta-line span,
			.vr-single-lobby__status {
				backdrop-filter: blur(12px);
				background: rgba(15, 23, 42, 0.72);
				border: 1px solid rgba(148, 163, 184, 0.24);
				border-radius: 999px;
				color: #e2e8f0;
				font-size: 0.9rem;
				font-weight: 800;
				padding: 9px 12px;
			}
			.vr-single-lobby__status {
				align-self: flex-start;
				text-transform: uppercase;
				white-space: nowrap;
			}
			.vr-single-lobby__status--open {
				border-color: rgba(34, 197, 94, 0.8);
				box-shadow: 0 0 24px rgba(34, 197, 94, 0.34);
				color: #86efac;
			}
			.vr-single-lobby__status--full {
				border-color: rgba(248, 113, 113, 0.8);
				box-shadow: 0 0 24px rgba(248, 113, 113, 0.34);
				color: #fca5a5;
			}
			.vr-single-lobby__status--cancelled {
				border-color: rgba(148, 163, 184, 0.7);
				box-shadow: 0 0 24px rgba(148, 163, 184, 0.22);
				color: #cbd5e1;
			}
			.vr-single-lobby__layout {
				margin: 0 auto;
				max-width: 1180px;
			}
			.vr-single-lobby__main {
				display: grid;
				gap: 22px;
				min-width: 0;
			}
			.vr-single-lobby__panel,
			.vr-single-lobby__join,
			.vr-single-lobby__description,
			.vr-single-lobby__players {
				background: rgba(8, 13, 32, 0.82);
				border: 1px solid rgba(148, 163, 184, 0.22);
				border-radius: 8px;
				box-shadow: 0 20px 60px rgba(0, 0, 0, 0.28);
				color: #f8fafc;
			}
			.vr-single-lobby h2 {
				color: #ffffff;
			}
			.vr-single-lobby__details div {
				background: rgba(15, 23, 42, 0.74);
				border-color: rgba(148, 163, 184, 0.2);
			}
			.vr-single-lobby__details dt {
				color: #93c5fd;
			}
			.vr-single-lobby__details dd {
				color: #f8fafc;
			}
			.vr-single-lobby__details a {
				color: #67e8f9;
			}
			.vr-single-lobby__content {
				color: #dbeafe;
			}
			.vr-single-lobby__join {
				position: sticky;
				top: 22px;
			}
			.vr-single-lobby__join-form {
				margin: 0;
			}
			.vr-single-lobby__button {
				background: linear-gradient(135deg, #e879f9, #2563eb);
				border: 1px solid rgba(255, 255, 255, 0.16);
				box-shadow: 0 16px 34px rgba(37, 99, 235, 0.32);
				font-size: 1rem;
			}
			.vr-single-lobby__button:focus,
			.vr-single-lobby__button:hover {
				background: linear-gradient(135deg, #f0abfc, #38bdf8);
				color: #020617;
			}
			.vr-single-lobby__notice,
			.vr-single-lobby__success,
			.vr-single-lobby__errors {
				border: 1px solid rgba(148, 163, 184, 0.2);
			}
			.vr-single-lobby__notice {
				background: rgba(37, 99, 235, 0.14);
				color: #bfdbfe;
			}
			.vr-single-lobby__success {
				background: rgba(34, 197, 94, 0.14);
				color: #bbf7d0;
			}
			.vr-single-lobby__errors {
				background: rgba(239, 68, 68, 0.14);
				color: #fecaca;
			}
			.vr-single-lobby__player-list {
				display: grid;
				gap: 12px;
			}
			.vr-single-lobby__player {
				background: rgba(15, 23, 42, 0.72);
				border: 1px solid rgba(148, 163, 184, 0.2);
				border-radius: 8px;
				display: grid;
				gap: 12px;
				justify-items: center;
				padding: 12px;
			}
			.vr-single-lobby__player--host {
				border-color: rgba(34, 211, 238, 0.48);
			}
			.vr-single-lobby__player-role {
				background: rgba(34, 211, 238, 0.12);
				border: 1px solid rgba(34, 211, 238, 0.28);
				border-radius: 999px;
				color: #a5f3fc;
				display: inline-flex;
				font-size: 0.78rem;
				font-weight: 900;
				padding: 6px 10px;
			}
			.vr-single-lobby__empty-players {
				color: #94a3b8;
			}
			.vr-single-lobby__empty-players {
				margin: 0;
			}
			@media (max-width: 760px) {
				.vr-single-lobby__layout {
					grid-template-columns: 1fr;
				}
				.vr-single-lobby__hero {
					display: grid;
				}
				.vr-single-lobby__join {
					position: static;
				}
			}
		</style>
		<?php
	}

	private static function render_form_styles(): void {
		static $rendered = false;

		if ( $rendered ) {
			return;
		}

		$rendered = true;
		?>
		<style>
			.vr-create-lobby {
				background: #f8fafc;
				border: 1px solid #dbe3ec;
				border-radius: 8px;
				margin: 24px 0;
				padding: clamp(18px, 4vw, 32px);
			}
			.vr-create-lobby__notice,
			.vr-create-lobby__success,
			.vr-create-lobby__errors {
				border-radius: 8px;
				margin: 0 0 18px;
				padding: 14px 16px;
			}
			.vr-create-lobby__notice {
				background: #eff6ff;
				color: #1e3a8a;
			}
			.vr-create-lobby__success {
				background: #ecfdf5;
				color: #065f46;
			}
			.vr-create-lobby__errors {
				background: #fef2f2;
				color: #991b1b;
			}
			.vr-create-lobby__errors p {
				font-weight: 700;
				margin: 0 0 8px;
			}
			.vr-create-lobby__errors ul {
				margin: 0;
				padding-left: 20px;
			}
			.vr-create-lobby__form {
				display: grid;
				gap: 18px;
			}
			.vr-create-lobby__grid {
				display: grid;
				gap: 18px;
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr));
			}
			.vr-create-lobby__field {
				display: grid;
				gap: 7px;
			}
			.vr-create-lobby__field--full {
				grid-column: 1 / -1;
			}
			.vr-create-lobby__field label {
				color: #0f172a;
				font-size: 0.92rem;
				font-weight: 700;
			}
			.vr-create-lobby__field input,
			.vr-create-lobby__field select,
			.vr-create-lobby__field textarea {
				background: #ffffff;
				border: 1px solid #cbd5e1;
				border-radius: 6px;
				color: #0f172a;
				font: inherit;
				min-height: 44px;
				padding: 10px 12px;
				width: 100%;
			}
			.vr-create-lobby__field textarea {
				min-height: 140px;
				resize: vertical;
			}
			.vr-create-lobby__field input:focus,
			.vr-create-lobby__field select:focus,
			.vr-create-lobby__field textarea:focus {
				border-color: #0891b2;
				box-shadow: 0 0 0 3px rgba(8, 145, 178, 0.16);
				outline: none;
			}
			.vr-create-lobby__button {
				align-self: start;
				background: #0f766e;
				border: 0;
				border-radius: 6px;
				color: #ffffff;
				cursor: pointer;
				font-weight: 700;
				min-height: 44px;
				padding: 11px 18px;
			}
			.vr-create-lobby__button:focus,
			.vr-create-lobby__button:hover {
				background: #115e59;
			}
			.vr-game-lobby-card__code {
				background: rgba(255, 255, 255, 0.1);
				border-radius: 6px;
				color: #f9fafb;
				margin: 0;
				padding: 10px 12px;
			}
		</style>
		<?php
	}

	private static function render_dashboard_styles(): void {
		static $rendered = false;

		if ( $rendered ) {
			return;
		}

		$rendered = true;
		?>
		<style>
			.na-lobby-dashboard {
				display: grid;
				gap: 14px;
				grid-template-columns: repeat(2, minmax(0, 1fr));
			}
			.na-lobby-dashboard,
			.na-lobby-dashboard * {
				box-sizing: border-box;
			}
			.na-lobby-dashboard__section {
				background: rgba(8, 13, 32, 0.82);
				border: 1px solid rgba(91, 143, 255, 0.22);
				border-radius: 8px;
				box-shadow: 0 18px 48px rgba(0, 0, 0, 0.22);
				padding: 14px;
			}
			.na-lobby-dashboard__heading {
				align-items: center;
				display: flex;
				justify-content: space-between;
				margin-bottom: 12px;
			}
			.na-lobby-dashboard__heading h2 {
				color: #ffffff;
				font-size: 1rem;
				margin: 0;
			}
			.na-lobby-dashboard__heading span {
				background: rgba(34, 211, 238, 0.12);
				border: 1px solid rgba(34, 211, 238, 0.28);
				border-radius: 999px;
				color: #67e8f9;
				font-size: 0.78rem;
				font-weight: 900;
				min-width: 32px;
				padding: 5px 9px;
				text-align: center;
			}
			.na-lobby-dashboard__list {
				display: grid;
				gap: 10px;
			}
			.na-lobby-dashboard-card {
				background: rgba(15, 23, 42, 0.78);
				border: 1px solid rgba(148, 163, 184, 0.2);
				border-radius: 8px;
				color: #f8fafc;
				padding: 12px;
			}
			.na-lobby-dashboard-card__top,
			.na-lobby-dashboard-card__meta {
				display: flex;
				flex-wrap: wrap;
				gap: 8px;
			}
			.na-lobby-dashboard-card__top {
				justify-content: space-between;
				margin-bottom: 9px;
			}
			.na-lobby-dashboard-card__role,
			.na-lobby-dashboard-card__status,
			.na-lobby-dashboard-card__meta span {
				border-radius: 999px;
				font-size: 0.72rem;
				font-weight: 800;
				padding: 5px 8px;
			}
			.na-lobby-dashboard-card__role {
				background: rgba(217, 70, 239, 0.14);
				border: 1px solid rgba(217, 70, 239, 0.28);
				color: #f0abfc;
			}
			.na-lobby-dashboard-card__status {
				background: rgba(148, 163, 184, 0.12);
				border: 1px solid rgba(148, 163, 184, 0.22);
				color: #cbd5e1;
			}
			.na-lobby-dashboard-card__status--open {
				border-color: rgba(34, 197, 94, 0.56);
				color: #86efac;
			}
			.na-lobby-dashboard-card__status--full {
				border-color: rgba(248, 113, 113, 0.56);
				color: #fca5a5;
			}
			.na-lobby-dashboard-card__status--cancelled {
				color: #94a3b8;
			}
			.na-lobby-dashboard-card h3 {
				font-size: 0.98rem;
				line-height: 1.2;
				margin: 0 0 4px;
			}
			.na-lobby-dashboard-card h3 a,
			.na-lobby-dashboard-card__link {
				color: #ffffff;
				text-decoration: none;
			}
			.na-lobby-dashboard-card h3 a:focus,
			.na-lobby-dashboard-card h3 a:hover,
			.na-lobby-dashboard-card__link:focus,
			.na-lobby-dashboard-card__link:hover {
				color: #67e8f9;
			}
			.na-lobby-dashboard-card p {
				color: #bfc9df;
				font-size: 0.8rem;
				margin: 0 0 10px;
			}
			.na-lobby-dashboard-card__meta {
				margin-bottom: 10px;
			}
			.na-lobby-dashboard-card__meta span {
				background: rgba(255, 255, 255, 0.08);
				color: #dbeafe;
			}
			.na-lobby-dashboard-card__link {
				display: inline-flex;
				font-size: 0.8rem;
				font-weight: 900;
			}
			.na-lobby-dashboard__empty,
			.na-lobby-dashboard__notice {
				color: #bfc9df;
				margin: 0;
			}
			.na-lobby-dashboard__notice {
				grid-column: 1 / -1;
			}
			@media (max-width: 900px) {
				.na-lobby-dashboard {
					grid-template-columns: 1fr;
				}
			}
		</style>
		<?php
	}

	private static function render_user_dashboard_styles(): void {
		static $rendered = false;

		if ( $rendered ) {
			return;
		}

		$rendered = true;
		?>
		<style>
			.na-user-dashboard {
				background:
					radial-gradient(circle at 18% 0%, rgba(34, 211, 238, 0.16), transparent 28%),
					radial-gradient(circle at 92% 8%, rgba(217, 70, 239, 0.16), transparent 26%),
					rgba(3, 7, 18, 0.96);
				border: 1px solid rgba(91, 143, 255, 0.22);
				border-radius: 8px;
				color: #f8fafc;
				display: grid;
				gap: 16px;
				padding: clamp(16px, 4vw, 28px);
			}
			.na-user-dashboard,
			.na-user-dashboard * {
				box-sizing: border-box;
			}
			.na-user-dashboard__header,
			.na-user-dashboard__section-heading,
			.na-user-dashboard-lobby__top,
			.na-user-dashboard-lobby__buttons {
				align-items: center;
				display: flex;
				gap: 12px;
				justify-content: space-between;
			}
			.na-user-dashboard__eyebrow {
				color: #67e8f9;
				font-size: 0.78rem;
				font-weight: 900;
				margin: 0 0 6px;
				text-transform: uppercase;
			}
			.na-user-dashboard h2,
			.na-user-dashboard h3,
			.na-user-dashboard h4 {
				color: #ffffff;
				margin: 0;
			}
			.na-user-dashboard h2 {
				font-size: clamp(1.7rem, 4vw, 2.6rem);
			}
			.na-user-dashboard__xp,
			.na-user-dashboard__panel {
				background: rgba(8, 13, 32, 0.82);
				border: 1px solid rgba(148, 163, 184, 0.22);
				border-radius: 8px;
				box-shadow: 0 18px 48px rgba(0, 0, 0, 0.24);
			}
			.na-user-dashboard__xp {
				min-width: 116px;
				padding: 12px 14px;
				text-align: right;
			}
			.na-user-dashboard__xp span,
			.na-user-dashboard__stat span,
			.na-user-dashboard-lobby dt {
				color: #93c5fd;
				display: block;
				font-size: 0.72rem;
				font-weight: 900;
				text-transform: uppercase;
			}
			.na-user-dashboard__xp strong {
				color: #ffffff;
				display: block;
				font-size: 1.4rem;
			}
			.na-user-dashboard__panel {
				padding: 14px;
			}
			.na-user-dashboard__section-heading {
				margin-bottom: 12px;
			}
			.na-user-dashboard__section-heading h3 {
				font-size: 1.05rem;
			}
			.na-user-dashboard__section-heading p {
				color: #bfc9df;
				margin: 5px 0 0;
			}
			.na-user-dashboard__section-heading span {
				background: rgba(34, 211, 238, 0.12);
				border: 1px solid rgba(34, 211, 238, 0.3);
				border-radius: 999px;
				color: #67e8f9;
				font-size: 0.78rem;
				font-weight: 900;
				min-width: 32px;
				padding: 5px 9px;
				text-align: center;
			}
			.na-user-dashboard__profile-grid,
			.na-user-dashboard__grid,
			.na-user-dashboard__cards,
			.na-user-dashboard__action-grid {
				display: grid;
				gap: 12px;
			}
			.na-user-dashboard__profile-grid {
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr));
			}
			.na-user-dashboard__grid {
				grid-template-columns: repeat(2, minmax(0, 1fr));
			}
			.na-user-dashboard__action-grid {
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 180px), 1fr));
			}
			.na-dashboard-player-search {
				display: grid;
				gap: 12px;
			}
			.na-dashboard-player-search__form {
				display: grid;
				gap: 10px;
				grid-template-columns: minmax(0, 1fr) auto;
			}
			.na-dashboard-player-search__form input {
				background: rgba(2, 6, 23, 0.72);
				border: 1px solid rgba(148, 163, 184, 0.28);
				border-radius: 8px;
				color: #ffffff;
				min-height: 42px;
				padding: 10px 12px;
				width: 100%;
			}
			.na-dashboard-player-search__form input:focus {
				border-color: rgba(34, 211, 238, 0.72);
				box-shadow: 0 0 0 3px rgba(34, 211, 238, 0.14);
				outline: none;
			}
			.na-dashboard-player-search__results {
				display: grid;
				gap: 10px;
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr));
			}
			.na-dashboard-player-search__card {
				align-items: start;
				background: rgba(15, 23, 42, 0.78);
				border: 1px solid rgba(148, 163, 184, 0.2);
				border-radius: 8px;
				display: grid;
				gap: 10px;
				padding: 10px;
			}
			.na-dashboard-player-search__meta {
				display: grid;
				gap: 7px;
				min-width: 0;
				text-align: center;
			}
			.na-dashboard-player-search__meta p {
				color: #bfdbfe;
				font-weight: 800;
				margin: 0;
				overflow-wrap: anywhere;
			}
			.na-dashboard-player-search__actions {
				align-items: center;
				display: flex;
				flex-wrap: wrap;
				gap: 8px;
				justify-content: center;
			}
			.na-dashboard-player-search__actions form {
				margin: 0;
			}
			.na-dashboard-player-search__button {
				align-items: center;
				background: linear-gradient(135deg, #e879f9, #2563eb);
				border: 1px solid rgba(255, 255, 255, 0.16);
				border-radius: 8px;
				color: #ffffff;
				cursor: pointer;
				display: inline-flex;
				font-weight: 900;
				justify-content: center;
				min-height: 40px;
				padding: 9px 13px;
				text-decoration: none;
			}
			.na-dashboard-player-search__button--secondary {
				background: rgba(15, 23, 42, 0.78);
				border-color: rgba(248, 113, 113, 0.42);
				color: #fecaca;
			}
			.na-dashboard-player-search__button:focus,
			.na-dashboard-player-search__button:hover {
				background: linear-gradient(135deg, #f0abfc, #38bdf8);
				color: #020617;
			}
			.na-dashboard-player-search__state {
				background: rgba(34, 211, 238, 0.12);
				border: 1px solid rgba(34, 211, 238, 0.32);
				border-radius: 999px;
				color: #a5f3fc;
				font-size: 0.78rem;
				font-weight: 900;
				padding: 7px 10px;
			}
			.na-dashboard-player-search__empty {
				color: #bfc9df;
				margin: 0;
			}
			.na-user-dashboard__stat,
			.na-user-dashboard-lobby {
				background: rgba(15, 23, 42, 0.78);
				border: 1px solid rgba(148, 163, 184, 0.2);
				border-radius: 8px;
				padding: 12px;
			}
			.na-user-dashboard__stat strong {
				color: #ffffff;
				display: block;
				font-size: 1rem;
				margin-top: 5px;
				overflow-wrap: anywhere;
			}
			.na-user-dashboard-lobby {
				display: grid;
				gap: 12px;
			}
			.na-user-dashboard-lobby h4 {
				font-size: 1rem;
				line-height: 1.2;
			}
			.na-user-dashboard-lobby__status {
				background: rgba(148, 163, 184, 0.12);
				border: 1px solid rgba(148, 163, 184, 0.24);
				border-radius: 999px;
				color: #cbd5e1;
				font-size: 0.72rem;
				font-weight: 900;
				padding: 5px 8px;
				white-space: nowrap;
			}
			.na-user-dashboard-lobby__status--open {
				border-color: rgba(34, 197, 94, 0.58);
				color: #86efac;
			}
			.na-user-dashboard-lobby__status--full {
				border-color: rgba(248, 113, 113, 0.58);
				color: #fca5a5;
			}
			.na-user-dashboard-lobby__status--cancelled {
				color: #94a3b8;
			}
			.na-user-dashboard-lobby__details {
				display: grid;
				gap: 8px;
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 150px), 1fr));
				margin: 0;
			}
			.na-user-dashboard-lobby__details div {
				background: rgba(255, 255, 255, 0.06);
				border-radius: 8px;
				padding: 9px;
			}
			.na-user-dashboard-lobby dd {
				color: #f8fafc;
				font-weight: 800;
				margin: 3px 0 0;
				overflow-wrap: anywhere;
			}
			.na-user-dashboard-lobby__buttons {
				justify-content: flex-start;
			}
			.na-user-dashboard__button,
			.na-user-dashboard-lobby__buttons a {
				align-items: center;
				background: linear-gradient(135deg, #e879f9, #2563eb);
				border: 1px solid rgba(255, 255, 255, 0.16);
				border-radius: 8px;
				color: #ffffff;
				display: inline-flex;
				font-weight: 900;
				justify-content: center;
				min-height: 42px;
				padding: 10px 13px;
				text-decoration: none;
			}
			.na-user-dashboard__button--secondary,
			.na-user-dashboard-lobby__buttons a + a {
				background: rgba(15, 23, 42, 0.78);
				border-color: rgba(34, 211, 238, 0.32);
				color: #bfdbfe;
			}
			.na-user-dashboard__button:focus,
			.na-user-dashboard__button:hover,
			.na-user-dashboard-lobby__buttons a:focus,
			.na-user-dashboard-lobby__buttons a:hover {
				background: linear-gradient(135deg, #f0abfc, #38bdf8);
				color: #020617;
			}
			.na-user-dashboard__empty,
			.na-user-dashboard__login p {
				color: #bfc9df;
				margin: 0;
			}
			.na-user-dashboard__login {
				display: grid;
				gap: 12px;
				max-width: 560px;
			}
			@media (max-width: 900px) {
				.na-user-dashboard__header,
				.na-user-dashboard-lobby__top {
					align-items: flex-start;
					flex-direction: column;
				}
				.na-user-dashboard__grid {
					grid-template-columns: 1fr;
				}
				.na-dashboard-player-search__form {
					grid-template-columns: 1fr;
				}
				.na-user-dashboard__xp {
					text-align: left;
				}
			}
		</style>
		<?php
	}

	private static function render_shortcode_styles(): void {
		static $rendered = false;

		if ( $rendered ) {
			return;
		}

		$rendered = true;
		?>
		<style>
			.vr-game-lobbies {
				display: grid;
				gap: 20px;
				grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
				margin: 24px 0;
			}
			.vr-game-lobby-card {
				background: #111827;
				border: 1px solid rgba(255, 255, 255, 0.14);
				border-radius: 8px;
				color: #f9fafb;
				display: flex;
				flex-direction: column;
				gap: 20px;
				justify-content: space-between;
				padding: 22px;
			}
			.vr-game-lobby-card__eyebrow {
				color: #67e8f9;
				font-size: 0.78rem;
				font-weight: 700;
				letter-spacing: 0;
				margin: 0 0 8px;
				text-transform: uppercase;
			}
			.vr-game-lobby-card__title {
				color: inherit;
				font-size: 1.35rem;
				line-height: 1.2;
				margin: 0 0 14px;
			}
			.vr-game-lobby-card__title a {
				color: inherit;
				text-decoration: none;
			}
			.vr-game-lobby-card__title a:focus,
			.vr-game-lobby-card__title a:hover {
				color: #a7f3d0;
			}
			.vr-game-lobby-card__meta {
				display: flex;
				flex-wrap: wrap;
				gap: 8px;
				margin-bottom: 14px;
			}
			.vr-game-lobby-card__meta span {
				background: rgba(255, 255, 255, 0.1);
				border-radius: 6px;
				font-size: 0.88rem;
				line-height: 1.3;
				padding: 6px 8px;
			}
			.vr-game-lobby-card__excerpt {
				color: #d1d5db;
				margin: 0;
			}
			.vr-game-lobby-card__button {
				align-self: flex-start;
				background: #22d3ee;
				border-radius: 6px;
				color: #082f49;
				font-weight: 700;
				padding: 10px 14px;
				text-decoration: none;
			}
			.vr-game-lobby-card__button:focus,
			.vr-game-lobby-card__button:hover {
				background: #a7f3d0;
				color: #064e3b;
			}
			.vr-game-lobbies__empty {
				margin: 0;
			}
		</style>
		<?php
	}
}

if ( ! function_exists( 'vr_game_lobby_format_start_time' ) ) {
	function vr_game_lobby_format_start_time( string $start_time ): string {
		return VR_Game_Lobby_Core::format_lobby_start_time( $start_time );
	}
}

VR_Game_Lobby_Core::init();
register_activation_hook( __FILE__, array( 'VR_Game_Lobby_Core', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'VR_Game_Lobby_Core', 'deactivate' ) );

