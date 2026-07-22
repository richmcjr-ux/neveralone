<?php
/**
 * Login page template.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$app_url           = home_url( '/app/' );
$dashboard_url     = home_url( '/dashboard/' );
$home_url          = home_url( '/' );
$register_url      = home_url( '/register/' );
$lost_password_url = wp_lostpassword_url();
$logout_url        = wp_logout_url( $home_url );
$current_user      = wp_get_current_user();
$display_name      = $current_user instanceof WP_User ? ( $current_user->display_name ?: $current_user->user_login ) : '';

get_header();
?>

<section class="na-login-page" aria-label="<?php esc_attr_e( 'Never Alone login', 'never-alone' ); ?>">
	<div class="na-login-shell">
		<div class="na-login-card">
			<div class="na-login-logo" aria-hidden="true">
				<?php if ( file_exists( get_template_directory() . '/assets/images/app-icon-192.png' ) ) : ?>
					<img class="na-login-logo-img" src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/app-icon-192.png' ); ?>" alt="<?php esc_attr_e( 'Never Alone Gaming', 'never-alone' ); ?>">
				<?php else : ?>
					<span>NA</span>
				<?php endif; ?>
			</div>

			<?php if ( is_user_logged_in() ) : ?>
				<p class="na-login-kicker"><?php esc_html_e( 'Welcome back', 'never-alone' ); ?></p>
				<h1 class="na-login-title"><?php esc_html_e( 'You are already logged in.', 'never-alone' ); ?></h1>
				<?php if ( $display_name ) : ?>
					<p class="na-login-copy">
						<?php
						printf(
							/* translators: %s: logged-in user display name. */
							esc_html__( 'Signed in as %s. Ready to jump back in?', 'never-alone' ),
							esc_html( $display_name )
						);
						?>
					</p>
				<?php endif; ?>

				<div class="na-login-actions">
					<a class="na-login-link na-login-button na-login-button-primary" href="<?php echo esc_url( $app_url ); ?>"><?php echo na_theme_button_content( __( 'Go to App', 'never-alone' ), 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-login-link na-login-button na-login-button-secondary" href="<?php echo esc_url( $dashboard_url ); ?>"><?php echo na_theme_button_content( __( 'Dashboard', 'never-alone' ), 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-login-link na-login-button na-login-button-ghost" href="<?php echo esc_url( $logout_url ); ?>"><?php echo na_theme_button_content( __( 'Log Out', 'never-alone' ), 'logout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			<?php else : ?>
				<p class="na-login-kicker"><?php esc_html_e( 'Never Alone Gaming', 'never-alone' ); ?></p>
				<h1 class="na-login-title"><?php esc_html_e( 'Launch Never Alone', 'never-alone' ); ?></h1>
				<p class="na-login-copy"><?php esc_html_e( 'Sign in to join lobbies, find squads, customize your avatar, and keep earning XP.', 'never-alone' ); ?></p>

				<div class="na-login-form">
					<?php
					echo wp_login_form(
						array(
							'echo'           => false,
							'redirect'       => $app_url,
							'form_id'        => 'na-theme-login-form',
							'label_username' => __( 'Username or Email', 'never-alone' ),
							'label_password' => __( 'Password', 'never-alone' ),
							'label_remember' => __( 'Remember me', 'never-alone' ),
							'label_log_in'   => __( 'Log In', 'never-alone' ),
							'id_username'    => 'na-theme-login-user',
							'id_password'    => 'na-theme-login-pass',
							'id_remember'    => 'na-theme-login-remember',
							'id_submit'      => 'na-theme-login-submit',
						)
					); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</div>

				<div class="na-login-links">
					<a class="na-login-link na-login-button na-login-button-primary" href="<?php echo esc_url( $register_url ); ?>"><?php echo na_theme_button_content( __( 'Create Account', 'never-alone' ), 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-login-link na-login-button na-login-button-secondary" href="<?php echo esc_url( $lost_password_url ); ?>"><?php echo na_theme_button_content( __( 'Forgot Password', 'never-alone' ), 'support' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-login-link na-login-button na-login-button-ghost" href="<?php echo esc_url( $home_url ); ?>"><?php echo na_theme_button_content( __( 'Back to Home', 'never-alone' ), 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
get_footer();
