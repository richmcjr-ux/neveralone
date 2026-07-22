<?php
/**
 * Dashboard page template.
 *
 * Template Name: Never Alone Dashboard
 *
 * Create a normal published WordPress page with the slug "dashboard". The page
 * content can be blank because this template renders the dashboard directly.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$login_url    = home_url( '/login/' );
$register_url = home_url( '/register/' );

add_filter(
	'body_class',
	static function ( array $classes ): array {
		$classes[] = 'na-dashboard-body';

		return array_values( array_unique( $classes ) );
	}
);

get_header();
?>

<section class="na-dashboard-page" aria-label="<?php esc_attr_e( 'Never Alone dashboard', 'never-alone' ); ?>">
	<div class="na-dashboard-shell">
		<header class="na-dashboard-hero">
			<p class="na-dashboard-kicker"><?php esc_html_e( 'Player Command Center', 'never-alone' ); ?></p>
			<h1><?php esc_html_e( 'Dashboard', 'never-alone' ); ?></h1>
			<p><?php esc_html_e( 'Track your profile, squad activity, status, invites, and progress.', 'never-alone' ); ?></p>
		</header>

		<?php if ( ! is_user_logged_in() ) : ?>
			<div class="na-dashboard-login-required">
				<h2><?php esc_html_e( 'Log in to access your dashboard.', 'never-alone' ); ?></h2>
				<p><?php esc_html_e( 'Your dashboard is where Never Alone keeps your squad updates, player status, invites, and account progress together.', 'never-alone' ); ?></p>
				<div class="na-dashboard-login-actions">
					<a class="na-dashboard-button na-dashboard-button-primary" href="<?php echo esc_url( $login_url ); ?>"><?php echo na_theme_button_content( __( 'Log In', 'never-alone' ), 'id-card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-dashboard-button na-dashboard-button-secondary" href="<?php echo esc_url( $register_url ); ?>"><?php echo na_theme_button_content( __( 'Create Account', 'never-alone' ), 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			</div>
		<?php else : ?>
			<section class="na-dashboard-app">
				<?php
				if ( class_exists( 'VR_Game_Lobby_Core' ) && method_exists( 'VR_Game_Lobby_Core', 'render_dashboard_tabs' ) ) {
					echo VR_Game_Lobby_Core::render_dashboard_tabs( get_current_user_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				} elseif ( shortcode_exists( 'na_user_dashboard' ) ) {
					echo do_shortcode( '[na_user_dashboard]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				} else {
					echo '<div class="na-dashboard-empty-state">' . esc_html__( 'Dashboard modules are loading. The Never Alone Core plugin may not be active.', 'never-alone' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</section>
		<?php endif; ?>
	</div>
</section>

<?php
get_footer();
