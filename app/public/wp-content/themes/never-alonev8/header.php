<?php
/**
 * Never Alone Theme Header
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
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
<?php
$na_login_url = home_url( '/login/' );
$na_create_account_url = home_url( '/register/' );
$na_can_access_wp_admin = is_user_logged_in() && function_exists( 'na_user_can_access_wp_admin' ) && na_user_can_access_wp_admin();
?>

<header class="na-site-header">
	<div class="na-header-inner">

		<a class="na-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Never Alone Home', 'never-alone' ); ?>">
			<span class="na-brand-logo">
				<img
					class="na-logo-image"
					src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/never-alone-logo.png' ); ?>"
					alt="<?php esc_attr_e( 'Never Alone', 'never-alone' ); ?>"
				>
			</span>
			<span class="na-brand-name"><?php esc_html_e( 'Never Alone', 'never-alone' ); ?></span>
		</a>

		<nav class="na-primary-nav" aria-label="<?php esc_attr_e( 'Primary navigation', 'never-alone' ); ?>">
			<?php if ( has_nav_menu( 'primary_menu' ) ) : ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'primary_menu',
						'container'      => false,
						'menu_class'     => 'na-primary-menu',
						'fallback_cb'    => false,
						'depth'          => 3,
					)
				);
				?>
			<?php else : ?>
				<ul class="na-primary-menu">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'never-alone' ); ?></a></li>

					<li class="menu-item-has-children">
						<a href="<?php echo esc_url( home_url( '/lobbies/' ) ); ?>"><?php esc_html_e( 'Lobbies', 'never-alone' ); ?></a>
						<ul class="sub-menu">
							<li><a href="<?php echo esc_url( home_url( '/vr-lobby-hub/' ) ); ?>"><?php esc_html_e( 'VR Lobby Hub', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/cross-platform-lobby-hub/' ) ); ?>"><?php esc_html_e( 'Cross-Platform Hub', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/lobbies/' ) ); ?>"><?php esc_html_e( 'All Lobbies', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/recommended-lobbies/' ) ); ?>"><?php esc_html_e( 'Recommended Lobbies', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/create-lobby/' ) ); ?>"><?php esc_html_e( 'Create Lobby', 'never-alone' ); ?></a></li>
						</ul>
					</li>

					<li class="menu-item-has-children">
						<a href="<?php echo esc_url( home_url( '/games/' ) ); ?>"><?php esc_html_e( 'Games', 'never-alone' ); ?></a>
						<ul class="sub-menu">
							<li><a href="<?php echo esc_url( home_url( '/games/' ) ); ?>"><?php esc_html_e( 'All Games', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/games/ghosts-of-tabor/' ) ); ?>"><?php esc_html_e( 'Ghosts of Tabor', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/games/arc-raiders/' ) ); ?>"><?php esc_html_e( 'ARC Raiders', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/games/contractors/' ) ); ?>"><?php esc_html_e( 'Contractors', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/games/contractors-showdown/' ) ); ?>"><?php esc_html_e( 'Contractors Showdown', 'never-alone' ); ?></a></li>
						</ul>
					</li>

					<li><a href="<?php echo esc_url( home_url( '/events/' ) ); ?>"><?php esc_html_e( 'Events', 'never-alone' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/leaderboards/' ) ); ?>"><?php esc_html_e( 'Leaderboards', 'never-alone' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/avatars/' ) ); ?>"><?php esc_html_e( 'Avatars', 'never-alone' ); ?></a></li>

					<li class="menu-item-has-children">
						<a href="<?php echo esc_url( home_url( '/vr-lobby-hub/' ) ); ?>"><?php esc_html_e( 'Community', 'never-alone' ); ?></a>
						<ul class="sub-menu">
							<li><a href="<?php echo esc_url( home_url( '/find-players/' ) ); ?>"><?php esc_html_e( 'Find Players', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/friends/' ) ); ?>"><?php esc_html_e( 'Friends', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/invite-friends/' ) ); ?>"><?php esc_html_e( 'Invite Friends', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/streamer-program/' ) ); ?>"><?php esc_html_e( 'Streamer Program', 'never-alone' ); ?></a></li>
							<li><a href="<?php echo esc_url( home_url( '/community-guidelines/' ) ); ?>"><?php esc_html_e( 'Community Guidelines', 'never-alone' ); ?></a></li>
						</ul>
					</li>

					<li><a href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>"><?php esc_html_e( 'Dashboard', 'never-alone' ); ?></a></li>
				</ul>
			<?php endif; ?>
		</nav>

		<div class="na-header-actions">
			<?php if ( is_user_logged_in() ) : ?>
				<?php if ( $na_can_access_wp_admin ) : ?>
					<a class="na-header-login" href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>">
						<?php echo na_theme_button_content( __( 'Dashboard', 'never-alone' ), 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php else : ?>
					<a class="na-header-login" href="<?php echo esc_url( home_url( '/app/' ) ); ?>">
						<?php echo na_theme_button_content( __( 'App', 'never-alone' ), 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php endif; ?>
			<?php else : ?>
				<a class="na-header-login" href="<?php echo esc_url( $na_login_url ); ?>">
					<?php echo na_theme_button_content( __( 'Login', 'never-alone' ), 'id-card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
				<a class="na-header-login" href="<?php echo esc_url( $na_create_account_url ); ?>">
					<?php echo na_theme_button_content( __( 'Create Account', 'never-alone' ), 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>

			<a class="na-header-cta" href="<?php echo esc_url( home_url( '/create-lobby/' ) ); ?>">
				<?php echo na_theme_button_content( __( 'Create Lobby', 'never-alone' ), 'crosshair' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>

		<button class="na-mobile-toggle" type="button" aria-expanded="false" aria-controls="na-mobile-menu">
			<span></span>
			<span></span>
			<span></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Menu', 'never-alone' ); ?></span>
		</button>

	</div>

	<div id="na-mobile-menu" class="na-mobile-menu" hidden>
		<?php if ( has_nav_menu( 'primary_menu' ) ) : ?>
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary_menu',
					'container'      => false,
					'menu_class'     => 'na-mobile-menu-list',
					'fallback_cb'    => false,
					'depth'          => 3,
				)
			);
			?>
		<?php else : ?>
			<ul class="na-mobile-menu-list">
				<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'never-alone' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/lobbies/' ) ); ?>"><?php esc_html_e( 'Lobbies', 'never-alone' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/games/' ) ); ?>"><?php esc_html_e( 'Games', 'never-alone' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/events/' ) ); ?>"><?php esc_html_e( 'Events', 'never-alone' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/leaderboards/' ) ); ?>"><?php esc_html_e( 'Leaderboards', 'never-alone' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/avatars/' ) ); ?>"><?php esc_html_e( 'Avatars', 'never-alone' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/vr-lobby-hub/' ) ); ?>"><?php esc_html_e( 'Community', 'never-alone' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>"><?php esc_html_e( 'Dashboard', 'never-alone' ); ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/create-lobby/' ) ); ?>"><?php esc_html_e( 'Create Lobby', 'never-alone' ); ?></a></li>
			</ul>
		<?php endif; ?>
	</div>
</header>

<main id="primary" class="na-site-main">
