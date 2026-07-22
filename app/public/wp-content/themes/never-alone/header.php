<?php
/**
 * Never Alone Theme Header
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$na_loader_logo_url = '';
$na_custom_logo_id  = absint( get_theme_mod( 'custom_logo' ) );

if ( $na_custom_logo_id ) {
	$na_loader_logo_url = wp_get_attachment_image_url( $na_custom_logo_id, 'full' );
}

if ( ! $na_loader_logo_url && file_exists( get_template_directory() . '/assets/images/never-alone-logo.png' ) ) {
	$na_loader_logo_url = get_template_directory_uri() . '/assets/images/never-alone-logo.png';
}
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="manifest" href="<?php echo esc_url( home_url( '/manifest.json' ) ); ?>">
	<meta name="theme-color" content="#7c3cff">
	<meta name="mobile-web-app-capable" content="yes">
	<meta name="apple-mobile-web-app-capable" content="yes">
	<meta name="apple-mobile-web-app-title" content="<?php esc_attr_e( 'Never Alone', 'never-alone' ); ?>">
	<?php if ( file_exists( get_template_directory() . '/assets/images/apple-touch-icon.png' ) ) : ?>
		<link rel="apple-touch-icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/images/apple-touch-icon.png' ); ?>">
	<?php endif; ?>
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="na-page-loader" class="na-page-loader" aria-hidden="true">
	<div class="na-page-loader__panel">
		<div class="na-page-loader__logo na-loading-badge">
			<?php if ( $na_loader_logo_url ) : ?>
				<img class="na-loading-badge__logo" src="<?php echo esc_url( $na_loader_logo_url ); ?>" alt="<?php esc_attr_e( 'Never Alone logo', 'never-alone' ); ?>" loading="eager" decoding="async" onerror="this.hidden=true;this.nextElementSibling.hidden=false;">
				<span class="na-loading-badge__fallback" hidden>NA</span>
			<?php else : ?>
				<span class="na-loading-badge__fallback">NA</span>
			<?php endif; ?>
		</div>
		<div class="na-page-loader__spinner" aria-hidden="true"></div>
		<div class="na-page-loader__title"><?php esc_html_e( 'Loading Never Alone', 'never-alone' ); ?></div>
		<div class="na-page-loader__copy"><?php esc_html_e( 'Preparing your squad hub...', 'never-alone' ); ?></div>
	</div>
</div>
<?php
$na_login_url = home_url( '/login/' );
$na_create_account_url = home_url( '/register/' );
$na_app_url = home_url( '/app/' );
$na_create_lobby_url = home_url( '/create-lobby/' );
$na_find_players_url = home_url( '/find-players/' );
$na_logout_url = wp_logout_url( home_url( '/' ) );
$na_primary_menu_location = '';
$na_primary_menu_has_create_lobby = false;
$na_primary_menu_has_login = false;
$na_primary_menu_has_register = false;
$na_primary_menu_has_logout = false;
$na_using_fallback_menu = true;

$na_logged_in_fallback_menu = array(
	array( 'label' => __( 'Home', 'never-alone' ), 'url' => home_url( '/' ) ),
	array( 'label' => __( 'Dashboard', 'never-alone' ), 'url' => home_url( '/dashboard/' ) ),
	array(
		'label'    => __( 'Play', 'never-alone' ),
		'url'      => home_url( '/lobbies/' ),
		'children' => array(
			array( 'label' => __( 'All Lobbies', 'never-alone' ), 'url' => home_url( '/lobbies/' ) ),
			array( 'label' => __( 'Create Lobby', 'never-alone' ), 'url' => $na_create_lobby_url ),
			array( 'label' => __( 'Recommended Lobbies', 'never-alone' ), 'url' => home_url( '/recommended-lobbies/' ) ),
			array( 'label' => __( 'VR Lobby Hub', 'never-alone' ), 'url' => home_url( '/vr-lobby-hub/' ) ),
			array( 'label' => __( 'Cross-Platform Hub', 'never-alone' ), 'url' => home_url( '/cross-platform-lobby-hub/' ) ),
			array( 'label' => __( 'Active Raids', 'never-alone' ), 'url' => home_url( '/lobbies/' ) ),
		),
	),
	array(
		'label'    => __( 'Players', 'never-alone' ),
		'url'      => $na_find_players_url,
		'children' => array(
			array( 'label' => __( 'Find Players', 'never-alone' ), 'url' => $na_find_players_url ),
			array( 'label' => __( 'Match Profile', 'never-alone' ), 'url' => home_url( '/match-profile/' ) ),
			array( 'label' => __( 'Friends', 'never-alone' ), 'url' => home_url( '/friends/' ) ),
			array( 'label' => __( 'Invite Friends', 'never-alone' ), 'url' => home_url( '/invite-friends/' ) ),
			array( 'label' => __( 'Avatars', 'never-alone' ), 'url' => home_url( '/avatars/' ) ),
		),
	),
	array(
		'label'    => __( 'Squads', 'never-alone' ),
		'url'      => home_url( '/squads/' ),
		'children' => array(
			array( 'label' => __( 'Squad Hub', 'never-alone' ), 'url' => home_url( '/squads/' ) ),
			array( 'label' => __( 'Create Squad', 'never-alone' ), 'url' => home_url( '/create-squad/' ) ),
			array( 'label' => __( 'My Squads', 'never-alone' ), 'url' => home_url( '/my-squads/' ) ),
			array( 'label' => __( 'Squad Leaderboard', 'never-alone' ), 'url' => home_url( '/squad-leaderboard/' ) ),
		),
	),
	array(
		'label'    => __( 'Games', 'never-alone' ),
		'url'      => home_url( '/games/' ),
		'children' => array(
			array( 'label' => __( 'Game Catalog', 'never-alone' ), 'url' => home_url( '/games/' ) ),
			array( 'label' => __( 'Game Updates', 'never-alone' ), 'url' => home_url( '/game-updates/' ) ),
			array( 'label' => __( 'Recommended Games', 'never-alone' ), 'url' => home_url( '/recommended-games/' ) ),
			array( 'label' => __( 'Events', 'never-alone' ), 'url' => home_url( '/events/' ) ),
			array( 'label' => __( 'Game Communities', 'never-alone' ), 'url' => home_url( '/game-communities/' ) ),
		),
	),
	array(
		'label'    => __( 'Rewards', 'never-alone' ),
		'url'      => home_url( '/rewards/' ),
		'children' => array(
			array( 'label' => __( 'Rewards', 'never-alone' ), 'url' => home_url( '/rewards/' ) ),
			array( 'label' => __( 'XP & Squad Points Rules', 'never-alone' ), 'url' => home_url( '/points-rules/' ) ),
			array( 'label' => __( 'Trophy Clips', 'never-alone' ), 'url' => home_url( '/trophy-clips/' ) ),
			array( 'label' => __( 'Submit Clip', 'never-alone' ), 'url' => home_url( '/submit-clip/' ) ),
			array( 'label' => __( 'Clip Winners', 'never-alone' ), 'url' => home_url( '/clip-winners/' ) ),
			array( 'label' => __( 'Membership', 'never-alone' ), 'url' => home_url( '/membership/' ) ),
		),
	),
	array(
		'label'    => __( 'Creator Hub', 'never-alone' ),
		'url'      => home_url( '/creator-hub/' ),
		'children' => array(
			array( 'label' => __( 'Streamer Program', 'never-alone' ), 'url' => home_url( '/streamer-program/' ) ),
			array( 'label' => __( 'Creator Dashboard', 'never-alone' ), 'url' => home_url( '/creator-dashboard/' ) ),
			array( 'label' => __( 'Creator Application', 'never-alone' ), 'url' => home_url( '/creator-application/' ) ),
			array( 'label' => __( 'Featured Streamers', 'never-alone' ), 'url' => home_url( '/featured-streamers/' ) ),
			array( 'label' => __( 'Streamer Rewards Rules', 'never-alone' ), 'url' => home_url( '/streamer-rules/' ) ),
			array( 'label' => __( 'Creator Gear', 'never-alone' ), 'url' => home_url( '/creator-gear/' ) ),
		),
	),
	array(
		'label'    => __( 'Gear', 'never-alone' ),
		'url'      => home_url( '/gear/' ),
		'children' => array(
			array( 'label' => __( 'Gear Store', 'never-alone' ), 'url' => home_url( '/gear/' ) ),
			array( 'label' => __( 'Official Gear', 'never-alone' ), 'url' => home_url( '/official-gear/' ) ),
			array( 'label' => __( 'Creator Gear', 'never-alone' ), 'url' => home_url( '/creator-gear/' ) ),
			array( 'label' => __( 'Squad Gear', 'never-alone' ), 'url' => home_url( '/squad-gear/' ) ),
		),
	),
	array(
		'label'    => __( 'Help', 'never-alone' ),
		'url'      => home_url( '/support/' ),
		'children' => array(
			array( 'label' => __( 'Support', 'never-alone' ), 'url' => home_url( '/support/' ) ),
			array( 'label' => __( 'Community Guidelines', 'never-alone' ), 'url' => home_url( '/community-guidelines/' ) ),
			array( 'label' => __( 'Sitemap', 'never-alone' ), 'url' => home_url( '/sitemap/' ) ),
			array( 'label' => __( 'Sitemap', 'never-alone' ), 'url' => home_url( '/sitemap/' ) ),
			array( 'label' => __( 'Privacy Policy', 'never-alone' ), 'url' => home_url( '/privacy-policy/' ) ),
			array( 'label' => __( 'Terms of Service', 'never-alone' ), 'url' => home_url( '/terms-of-service/' ) ),
		),
	),
	array( 'label' => __( 'Log Out', 'never-alone' ), 'url' => $na_logout_url, 'class' => 'na-menu-logout' ),
);

$na_logged_out_fallback_menu = array(
	array( 'label' => __( 'Home', 'never-alone' ), 'url' => home_url( '/' ) ),
	array(
		'label'    => __( 'Play', 'never-alone' ),
		'url'      => home_url( '/lobbies/' ),
		'children' => array(
			array( 'label' => __( 'All Lobbies', 'never-alone' ), 'url' => home_url( '/lobbies/' ) ),
			array( 'label' => __( 'VR Lobby Hub', 'never-alone' ), 'url' => home_url( '/vr-lobby-hub/' ) ),
			array( 'label' => __( 'Cross-Platform Hub', 'never-alone' ), 'url' => home_url( '/cross-platform-lobby-hub/' ) ),
		),
	),
	array( 'label' => __( 'Games', 'never-alone' ), 'url' => home_url( '/games/' ) ),
	array( 'label' => __( 'Membership', 'never-alone' ), 'url' => home_url( '/membership/' ) ),
	array( 'label' => __( 'Creator Hub', 'never-alone' ), 'url' => home_url( '/creator-hub/' ) ),
	array( 'label' => __( 'Gear', 'never-alone' ), 'url' => home_url( '/gear/' ) ),
	array(
		'label'    => __( 'Help', 'never-alone' ),
		'url'      => home_url( '/support/' ),
		'children' => array(
			array( 'label' => __( 'Support', 'never-alone' ), 'url' => home_url( '/support/' ) ),
			array( 'label' => __( 'Community Guidelines', 'never-alone' ), 'url' => home_url( '/community-guidelines/' ) ),
			array( 'label' => __( 'Sitemap', 'never-alone' ), 'url' => home_url( '/sitemap/' ) ),
			array( 'label' => __( 'Sitemap', 'never-alone' ), 'url' => home_url( '/sitemap/' ) ),
		),
	),
	array( 'label' => __( 'Log In', 'never-alone' ), 'url' => $na_login_url ),
	array( 'label' => __( 'Join Free', 'never-alone' ), 'url' => $na_create_account_url, 'class' => 'na-menu-join' ),
);

$na_fallback_menu_items = is_user_logged_in() ? $na_logged_in_fallback_menu : $na_logged_out_fallback_menu;

if ( is_user_logged_in() ) {
	if ( has_nav_menu( 'logged_in_primary' ) ) {
		$na_primary_menu_location = 'logged_in_primary';
	} elseif ( has_nav_menu( 'primary' ) && ! has_nav_menu( 'logged_in_primary' ) ) {
		$na_primary_menu_location = '';
	}
} elseif ( has_nav_menu( 'logged_out_primary' ) ) {
	$na_primary_menu_location = 'logged_out_primary';
}

$na_using_fallback_menu = '' === $na_primary_menu_location;

$na_render_fallback_menu_items = static function ( array $items ) use ( &$na_render_fallback_menu_items ): void {
	foreach ( $items as $item ) {
		$classes = array();
		if ( ! empty( $item['children'] ) ) {
			$classes[] = 'menu-item-has-children';
		}
		if ( ! empty( $item['class'] ) ) {
			$classes[] = sanitize_html_class( (string) $item['class'] );
		}
		?>
		<li<?php echo $classes ? ' class="' . esc_attr( implode( ' ', $classes ) ) . '"' : ''; ?>>
			<a href="<?php echo esc_url( (string) ( $item['url'] ?? '#' ) ); ?>"><?php echo esc_html( (string) ( $item['label'] ?? '' ) ); ?></a>
			<?php if ( ! empty( $item['children'] ) && is_array( $item['children'] ) ) : ?>
				<ul class="sub-menu">
					<?php $na_render_fallback_menu_items( $item['children'] ); ?>
				</ul>
			<?php endif; ?>
		</li>
		<?php
	}
};

if ( $na_primary_menu_location ) {
	$na_menu_locations = get_nav_menu_locations();

	if ( isset( $na_menu_locations[ $na_primary_menu_location ] ) ) {
		$na_primary_menu_items = wp_get_nav_menu_items( $na_menu_locations[ $na_primary_menu_location ] );

		if ( ! is_wp_error( $na_primary_menu_items ) && $na_primary_menu_items ) {
			foreach ( $na_primary_menu_items as $na_primary_menu_item ) {
				$na_menu_item_url   = isset( $na_primary_menu_item->url ) ? strtolower( (string) $na_primary_menu_item->url ) : '';
				$na_menu_item_title = isset( $na_primary_menu_item->title ) ? strtolower( trim( wp_strip_all_tags( (string) $na_primary_menu_item->title ) ) ) : '';

				if ( false !== strpos( $na_menu_item_url, '/create-lobby' ) || false !== strpos( $na_menu_item_title, 'create lobby' ) ) {
					$na_primary_menu_has_create_lobby = true;
				}

				if ( false !== strpos( $na_menu_item_url, '/login' ) || 'login' === $na_menu_item_title || 'log in' === $na_menu_item_title ) {
					$na_primary_menu_has_login = true;
				}

				if ( false !== strpos( $na_menu_item_url, '/register' ) || false !== strpos( $na_menu_item_title, 'create account' ) || false !== strpos( $na_menu_item_title, 'register' ) ) {
					$na_primary_menu_has_register = true;
				}

				if ( false !== strpos( $na_menu_item_url, 'action=logout' ) || false !== strpos( $na_menu_item_title, 'log out' ) || false !== strpos( $na_menu_item_title, 'logout' ) ) {
					$na_primary_menu_has_logout = true;
				}
			}
		}
	}
} else {
	$na_primary_menu_has_create_lobby = true;
	$na_primary_menu_has_login        = true;
	$na_primary_menu_has_register     = true;
	$na_primary_menu_has_logout       = true;
}
?>

<header class="na-site-header">
	<div class="na-floating-header">
		<div class="na-header-inner na-header-shell">
			<?php
			$na_logo_id = function_exists( 'get_theme_mod' ) ? (int) get_theme_mod( 'custom_logo' ) : 0;
			?>

		<a class="na-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Never Alone Home', 'never-alone' ); ?>">
			<span class="na-brand-logo">
				<?php if ( $na_logo_id ) : ?>
					<?php
					echo wp_get_attachment_image(
						$na_logo_id,
						'thumbnail',
						false,
						array(
							'class'    => 'na-logo-image',
							'alt'      => esc_attr__( 'Never Alone', 'never-alone' ),
							'loading'  => 'eager',
							'decoding' => 'async',
						)
					);
					?>
				<?php else : ?>
					<img
						class="na-logo-image"
						src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/never-alone-logo.png' ); ?>"
						alt="<?php esc_attr_e( 'Never Alone', 'never-alone' ); ?>"
						width="96"
						height="96"
						loading="eager"
						decoding="async"
					>
				<?php endif; ?>
			</span>
			<span class="na-brand-name"><?php esc_html_e( 'Never Alone', 'never-alone' ); ?></span>
		</a>

		<nav class="na-primary-nav na-main-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'never-alone' ); ?>">
			<?php if ( $na_primary_menu_location ) : ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => $na_primary_menu_location,
						'container'      => false,
						'menu_class'     => 'na-primary-menu',
						'fallback_cb'    => false,
						'depth'          => 3,
					)
				);
				?>
			<?php else : ?>
				<ul class="na-primary-menu">
					<?php $na_render_fallback_menu_items( $na_fallback_menu_items ); ?>
				</ul>
			<?php endif; ?>
		</nav>

		<div class="na-header-actions">
			<?php if ( is_user_logged_in() ) : ?>
				<?php if ( ! $na_primary_menu_has_create_lobby ) : ?>
					<a class="na-header-cta na-header-button na-header-button-primary" href="<?php echo esc_url( $na_create_lobby_url ); ?>">
						<?php echo na_theme_button_content( __( 'Create Lobby', 'never-alone' ), 'crosshair' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php endif; ?>
				<?php if ( ! $na_primary_menu_has_logout ) : ?>
					<a class="na-header-button na-logout-button na-header-button-logout" href="<?php echo esc_url( $na_logout_url ); ?>">
						<?php echo na_theme_button_content( __( 'Log Out', 'never-alone' ), 'logout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php endif; ?>
			<?php else : ?>
				<?php if ( ! $na_primary_menu_has_login ) : ?>
					<a class="na-header-login na-header-button" href="<?php echo esc_url( $na_login_url ); ?>">
						<?php echo na_theme_button_content( __( 'Login', 'never-alone' ), 'id-card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php endif; ?>
				<?php if ( ! $na_primary_menu_has_register ) : ?>
					<a class="na-header-login na-header-button na-header-button-secondary" href="<?php echo esc_url( $na_create_account_url ); ?>">
						<?php echo na_theme_button_content( __( 'Create Account', 'never-alone' ), 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php endif; ?>
			<?php endif; ?>
		</div>

			<button class="na-mobile-toggle" type="button" aria-expanded="false" aria-controls="na-mobile-menu">
				<span></span>
				<span></span>
				<span></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'never-alone' ); ?></span>
			</button>

		</div>

		<div id="na-mobile-menu" class="na-mobile-menu" hidden>
			<?php if ( $na_primary_menu_location ) : ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => $na_primary_menu_location,
						'container'      => false,
						'menu_class'     => 'na-mobile-menu-list',
						'fallback_cb'    => false,
						'depth'          => 3,
					)
				);
				?>
			<?php else : ?>
				<ul class="na-mobile-menu-list">
					<?php $na_render_fallback_menu_items( $na_fallback_menu_items ); ?>
				</ul>
			<?php endif; ?>

			<div class="na-mobile-menu-actions">
				<?php if ( is_user_logged_in() ) : ?>
					<?php if ( ! $na_primary_menu_has_create_lobby ) : ?>
						<a class="na-header-button na-header-button-primary" href="<?php echo esc_url( $na_create_lobby_url ); ?>"><?php echo na_theme_button_content( __( 'Create Lobby', 'never-alone' ), 'crosshair' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
					<?php if ( ! $na_primary_menu_has_logout ) : ?>
						<a class="na-header-button na-logout-button na-header-button-logout" href="<?php echo esc_url( $na_logout_url ); ?>"><?php echo na_theme_button_content( __( 'Log Out', 'never-alone' ), 'logout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
				<?php else : ?>
					<?php if ( ! $na_primary_menu_has_login ) : ?>
						<a class="na-header-button" href="<?php echo esc_url( $na_login_url ); ?>"><?php echo na_theme_button_content( __( 'Login', 'never-alone' ), 'id-card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
					<?php if ( ! $na_primary_menu_has_register ) : ?>
						<a class="na-header-button na-header-button-secondary" href="<?php echo esc_url( $na_create_account_url ); ?>"><?php echo na_theme_button_content( __( 'Create Account', 'never-alone' ), 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
	</div>
</header>

<main id="primary" class="na-site-main">
