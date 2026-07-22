<?php
/**
 * Never Alone Theme Footer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

</main>

<footer class="na-site-footer">
	<div class="na-footer-inner">

		<div class="na-footer-grid">

			<div class="na-footer-brand">
				<a class="na-footer-logo-wrap" href="<?php echo esc_url( home_url( '/' ) ); ?>">
					<span class="na-footer-logo">
						<img
							src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/never-alone-logo.png' ); ?>"
							alt="<?php esc_attr_e( 'Never Alone', 'never-alone' ); ?>"
						>
					</span>

					<span>
						<strong class="na-footer-title"><?php esc_html_e( 'Never Alone', 'never-alone' ); ?></strong>
						<span class="na-footer-tagline"><?php esc_html_e( 'Play together. Belong anywhere.', 'never-alone' ); ?></span>
					</span>
				</a>

				<p class="na-footer-copy">
					<?php esc_html_e( 'A futuristic multiplayer lobby and squad-finder platform for VR and cross-platform games.', 'never-alone' ); ?>
				</p>
			</div>

			<div class="na-footer-column">
				<h3 class="na-footer-heading"><?php esc_html_e( 'Platform', 'never-alone' ); ?></h3>

				<?php if ( has_nav_menu( 'footer_platform_menu' ) ) : ?>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer_platform_menu',
							'container'      => false,
							'menu_class'     => 'na-footer-menu',
							'fallback_cb'    => false,
							'depth'          => 1,
						)
					);
					?>
				<?php else : ?>
					<ul class="na-footer-menu">
						<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/vr-lobby-hub/' ) ); ?>"><?php esc_html_e( 'VR Lobby Hub', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/cross-platform-lobby-hub/' ) ); ?>"><?php esc_html_e( 'Cross-Platform Hub', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/games/' ) ); ?>"><?php esc_html_e( 'Games', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/events/' ) ); ?>"><?php esc_html_e( 'Events', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/leaderboards/' ) ); ?>"><?php esc_html_e( 'Leaderboards', 'never-alone' ); ?></a></li>
					</ul>
				<?php endif; ?>
			</div>

			<div class="na-footer-column">
				<h3 class="na-footer-heading"><?php esc_html_e( 'Player', 'never-alone' ); ?></h3>

				<?php if ( has_nav_menu( 'footer_player_menu' ) ) : ?>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer_player_menu',
							'container'      => false,
							'menu_class'     => 'na-footer-menu',
							'fallback_cb'    => false,
							'depth'          => 1,
						)
					);
					?>
				<?php else : ?>
					<ul class="na-footer-menu">
						<li><a href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>"><?php esc_html_e( 'Dashboard', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/find-players/' ) ); ?>"><?php esc_html_e( 'Find Players', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/friends/' ) ); ?>"><?php esc_html_e( 'Friends', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/avatars/' ) ); ?>"><?php esc_html_e( 'Avatars', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/rewards/' ) ); ?>"><?php esc_html_e( 'Rewards', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/create-lobby/' ) ); ?>"><?php esc_html_e( 'Create Lobby', 'never-alone' ); ?></a></li>
					</ul>
				<?php endif; ?>
			</div>

			<div class="na-footer-column">
				<h3 class="na-footer-heading"><?php esc_html_e( 'Community', 'never-alone' ); ?></h3>

				<?php if ( has_nav_menu( 'footer_community_menu' ) ) : ?>
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'footer_community_menu',
							'container'      => false,
							'menu_class'     => 'na-footer-menu',
							'fallback_cb'    => false,
							'depth'          => 1,
						)
					);
					?>
				<?php else : ?>
					<ul class="na-footer-menu">
						<li><a href="<?php echo esc_url( home_url( '/invite-friends/' ) ); ?>"><?php esc_html_e( 'Invite Friends', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/streamer-program/' ) ); ?>"><?php esc_html_e( 'Streamer Program', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/community-guidelines/' ) ); ?>"><?php esc_html_e( 'Community Guidelines', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/support/' ) ); ?>"><?php esc_html_e( 'Support', 'never-alone' ); ?></a></li>
						<li><a href="<?php echo esc_url( home_url( '/sitemap/' ) ); ?>"><?php esc_html_e( 'Sitemap', 'never-alone' ); ?></a></li>
					</ul>
				<?php endif; ?>
			</div>

		</div>

		<div class="na-footer-bottom">
			<p>&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> <?php esc_html_e( 'Never Alone. All rights reserved.', 'never-alone' ); ?></p>

			<nav class="na-footer-legal" aria-label="<?php esc_attr_e( 'Legal links', 'never-alone' ); ?>">
				<a href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>"><?php esc_html_e( 'Privacy Policy', 'never-alone' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/terms-of-service/' ) ); ?>"><?php esc_html_e( 'Terms of Service', 'never-alone' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/rewards-rules/' ) ); ?>"><?php esc_html_e( 'Rewards Rules', 'never-alone' ); ?></a>
			</nav>
		</div>

	</div>
</footer>

<?php if ( is_user_logged_in() && ! is_admin() ) : ?>
	<?php
	$find_players_url = get_page_by_path( 'find-players' ) ? home_url( '/find-players/' ) : home_url( '/matchmaking/' );
	?>
	<div class="na-mobile-app-overlay" data-na-app-drawer-close></div>

	<aside id="na-mobile-app-drawer" class="na-mobile-app-drawer" aria-label="<?php esc_attr_e( 'App menu', 'never-alone' ); ?>" aria-hidden="true">
		<div class="na-mobile-app-drawer-header">
			<strong><?php esc_html_e( 'Never Alone', 'never-alone' ); ?></strong>
			<button class="na-mobile-app-drawer-close" type="button" data-na-app-drawer-close aria-label="<?php esc_attr_e( 'Close menu', 'never-alone' ); ?>">
				&times;
			</button>
		</div>

		<nav class="na-mobile-app-drawer-links" aria-label="<?php esc_attr_e( 'Mobile app menu links', 'never-alone' ); ?>">
			<a class="na-mobile-app-drawer-link" href="<?php echo esc_url( home_url( '/create-lobby/' ) ); ?>"><?php esc_html_e( 'Create Lobby', 'never-alone' ); ?></a>
			<a class="na-mobile-app-drawer-link" href="<?php echo esc_url( $find_players_url ); ?>"><?php esc_html_e( 'Find Players', 'never-alone' ); ?></a>
			<a class="na-mobile-app-drawer-link" href="<?php echo esc_url( home_url( '/match-profile/' ) ); ?>"><?php esc_html_e( 'Match Profile', 'never-alone' ); ?></a>
			<a class="na-mobile-app-drawer-link" href="<?php echo esc_url( home_url( '/leaderboards/' ) ); ?>"><?php esc_html_e( 'Leaderboards', 'never-alone' ); ?></a>
			<a class="na-mobile-app-drawer-link" href="<?php echo esc_url( home_url( '/invite-friends/' ) ); ?>"><?php esc_html_e( 'Invite Friends', 'never-alone' ); ?></a>
			<a class="na-mobile-app-drawer-link" href="<?php echo esc_url( home_url( '/rewards/' ) ); ?>"><?php esc_html_e( 'Rewards', 'never-alone' ); ?></a>
			<a class="na-mobile-app-drawer-link" href="<?php echo esc_url( home_url( '/streamer-program/' ) ); ?>"><?php esc_html_e( 'Streamer Program', 'never-alone' ); ?></a>
			<a class="na-mobile-app-drawer-link" href="<?php echo esc_url( home_url( '/support/' ) ); ?>"><?php esc_html_e( 'Support', 'never-alone' ); ?></a>
			<a class="na-mobile-app-drawer-link" href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>"><?php esc_html_e( 'Logout', 'never-alone' ); ?></a>
		</nav>
	</aside>

	<nav class="na-mobile-app-nav na-mobile-app-safe-bottom" aria-label="<?php esc_attr_e( 'Mobile app navigation', 'never-alone' ); ?>">
		<a class="na-mobile-app-nav-item" href="<?php echo esc_url( home_url( '/dashboard/' ) ); ?>">
			<span class="na-mobile-app-nav-icon" aria-hidden="true">&#8962;</span>
			<span class="na-mobile-app-nav-label"><?php esc_html_e( 'Home', 'never-alone' ); ?></span>
		</a>
		<a class="na-mobile-app-nav-item" href="<?php echo esc_url( home_url( '/lobbies/' ) ); ?>">
			<span class="na-mobile-app-nav-icon" aria-hidden="true">&#9670;</span>
			<span class="na-mobile-app-nav-label"><?php esc_html_e( 'Lobbies', 'never-alone' ); ?></span>
		</a>
		<a class="na-mobile-app-nav-item" href="<?php echo esc_url( home_url( '/friends/' ) ); ?>">
			<span class="na-mobile-app-nav-icon" aria-hidden="true">&#9679;&#9679;</span>
			<span class="na-mobile-app-nav-label"><?php esc_html_e( 'Friends', 'never-alone' ); ?></span>
		</a>
		<a class="na-mobile-app-nav-item" href="<?php echo esc_url( home_url( '/avatars/' ) ); ?>">
			<span class="na-mobile-app-nav-icon" aria-hidden="true">&#9678;</span>
			<span class="na-mobile-app-nav-label"><?php esc_html_e( 'Avatar', 'never-alone' ); ?></span>
		</a>
		<button class="na-mobile-app-nav-item" type="button" data-na-app-drawer-open aria-expanded="false" aria-controls="na-mobile-app-drawer">
			<span class="na-mobile-app-nav-icon" aria-hidden="true">&#9776;</span>
			<span class="na-mobile-app-nav-label"><?php esc_html_e( 'Menu', 'never-alone' ); ?></span>
		</button>
	</nav>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
	const toggle = document.querySelector('.na-mobile-toggle');
	const menu = document.querySelector('#na-mobile-menu');

	if (toggle && menu) {
		toggle.addEventListener('click', function () {
			const expanded = toggle.getAttribute('aria-expanded') === 'true';

			toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');

			if (expanded) {
				menu.setAttribute('hidden', '');
			} else {
				menu.removeAttribute('hidden');
			}
		});
	}

	const appDrawer = document.querySelector('#na-mobile-app-drawer');
	const appOverlay = document.querySelector('.na-mobile-app-overlay');
	const appOpen = document.querySelector('[data-na-app-drawer-open]');
	const appClose = document.querySelectorAll('[data-na-app-drawer-close]');

	function closeAppDrawer() {
		if (!appDrawer || !appOverlay || !appOpen) {
			return;
		}

		appDrawer.classList.remove('is-open');
		appOverlay.classList.remove('is-open');
		appDrawer.setAttribute('aria-hidden', 'true');
		appOpen.setAttribute('aria-expanded', 'false');
	}

	function openAppDrawer() {
		if (!appDrawer || !appOverlay || !appOpen) {
			return;
		}

		appDrawer.classList.add('is-open');
		appOverlay.classList.add('is-open');
		appDrawer.setAttribute('aria-hidden', 'false');
		appOpen.setAttribute('aria-expanded', 'true');
	}

	if (appOpen) {
		appOpen.addEventListener('click', function () {
			if (appOpen.getAttribute('aria-expanded') === 'true') {
				closeAppDrawer();
			} else {
				openAppDrawer();
			}
		});
	}

	appClose.forEach(function (button) {
		button.addEventListener('click', closeAppDrawer);
	});

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') {
			closeAppDrawer();
		}
	});
});
</script>

<?php wp_footer(); ?>
</body>
</html>
