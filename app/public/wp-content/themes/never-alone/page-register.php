<?php
/**
 * Registration page template.
 *
 * Create a normal published WordPress page with the slug "register" to use this
 * branded Never Alone registration experience.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$app_url       = home_url( '/app/' );
$dashboard_url = home_url( '/dashboard/' );
$home_url      = home_url( '/' );
$login_url     = home_url( '/login/' );
$register_url  = home_url( '/register/' );
$logout_url    = wp_logout_url( $home_url );
$terms_url     = home_url( '/terms-of-service/' );
$privacy_url   = home_url( '/privacy-policy/' );
$can_register  = (bool) get_option( 'users_can_register', false );
$errors        = array();
$submitted     = 'POST' === strtoupper( $_SERVER['REQUEST_METHOD'] ?? '' ) && isset( $_POST['na_register_submit'] );
$current_user  = wp_get_current_user();
$display_name  = $current_user instanceof WP_User ? ( $current_user->display_name ?: $current_user->user_login ) : '';
$referrer_id   = 0;

$username_value = '';
$email_value    = '';

if ( ! function_exists( 'na_registration_rate_limited' ) ) {
	function na_registration_rate_limited(): bool {
		$ip_sources = array(
			'HTTP_CF_CONNECTING_IP',
			'HTTP_X_FORWARDED_FOR',
			'REMOTE_ADDR',
		);
		$ip         = '';

		foreach ( $ip_sources as $source ) {
			if ( empty( $_SERVER[ $source ] ) ) {
				continue;
			}

			$candidate = explode( ',', (string) wp_unslash( $_SERVER[ $source ] ) )[0];
			$candidate = trim( $candidate );

			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				$ip = $candidate;
				break;
			}
		}

		$identity = $ip ? hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ) : 'anonymous';
		$key      = 'na_register_rate_' . md5( $identity );
		$window   = HOUR_IN_SECONDS;
		$limit    = 5;
		$entries  = get_transient( $key );
		$entries  = is_array( $entries ) ? array_map( 'absint', $entries ) : array();
		$cutoff   = time() - $window;
		$entries  = array_values(
			array_filter(
				$entries,
				static function ( int $timestamp ) use ( $cutoff ): bool {
					return $timestamp >= $cutoff;
				}
			)
		);

		if ( count( $entries ) >= $limit ) {
			set_transient( $key, $entries, $window );
			return true;
		}

		$entries[] = time();
		set_transient( $key, array_slice( $entries, -1 * $limit ), $window );

		return false;
	}
}

if ( isset( $_POST['na_referrer_id'] ) ) {
	$referrer_id = absint( wp_unslash( $_POST['na_referrer_id'] ) );
} elseif ( isset( $_GET['na_ref'] ) && is_scalar( $_GET['na_ref'] ) && ctype_digit( trim( (string) wp_unslash( $_GET['na_ref'] ) ) ) ) {
	$referrer_id = absint( wp_unslash( $_GET['na_ref'] ) );
} elseif ( isset( $_COOKIE['na_referrer_id'] ) ) {
	$referrer_id = absint( wp_unslash( $_COOKIE['na_referrer_id'] ) );
}

if ( $submitted && ! is_user_logged_in() ) {
	$username_value = sanitize_user( wp_unslash( $_POST['na_register_username'] ?? '' ), true );
	$email_value    = sanitize_email( wp_unslash( $_POST['na_register_email'] ?? '' ) );
	$password       = (string) wp_unslash( $_POST['na_register_password'] ?? '' );
	$confirm        = (string) wp_unslash( $_POST['na_register_confirm_password'] ?? '' );
	$accepted_terms = ! empty( $_POST['na_register_terms'] );
	$nonce          = sanitize_text_field( wp_unslash( $_POST['na_register_nonce'] ?? '' ) );

	if ( na_registration_rate_limited() ) {
		$errors[] = __( 'Too many registration attempts. Please wait a bit and try again.', 'never-alone' );
	} elseif ( ! $can_register ) {
		$errors[] = __( 'Registration is currently disabled.', 'never-alone' );
	} elseif ( ! wp_verify_nonce( $nonce, 'na_register_account' ) ) {
		$errors[] = __( 'Your registration session expired. Please try again.', 'never-alone' );
	}

	if ( '' === $username_value ) {
		$errors[] = __( 'Please enter a username.', 'never-alone' );
	} elseif ( username_exists( $username_value ) ) {
		$errors[] = __( 'Username already exists.', 'never-alone' );
	}

	if ( '' === $email_value || ! is_email( $email_value ) ) {
		$errors[] = __( 'Please enter a valid email address.', 'never-alone' );
	} elseif ( email_exists( $email_value ) ) {
		$errors[] = __( 'Email already in use.', 'never-alone' );
	}

	if ( '' === $password ) {
		$errors[] = __( 'Please enter a password.', 'never-alone' );
	} elseif ( strlen( $password ) < 8 ) {
		$errors[] = __( 'Password must be at least 8 characters.', 'never-alone' );
	} elseif ( $password !== $confirm ) {
		$errors[] = __( 'Passwords do not match.', 'never-alone' );
	}

	if ( ! $accepted_terms ) {
		$errors[] = __( 'Please agree to the Terms of Service and Privacy Policy.', 'never-alone' );
	}

	if ( empty( $errors ) ) {
		$user_id = wp_insert_user(
			array(
				'user_login' => $username_value,
				'user_email' => $email_value,
				'user_pass'  => $password,
				'role'       => 'subscriber',
			)
		);

		if ( is_wp_error( $user_id ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'Never Alone registration failed: ' . $user_id->get_error_message() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
			$errors[] = __( 'Your account could not be created. Please check the form and try again.', 'never-alone' );
		} else {
			$user = get_user_by( 'id', $user_id );
			wp_new_user_notification( $user_id, null, 'both' );
			wp_set_current_user( $user_id );
			wp_set_auth_cookie( $user_id, true );
			if ( $user instanceof WP_User ) {
				do_action( 'wp_login', $user->user_login, $user );
			}
			wp_safe_redirect( $app_url );
			exit;
		}
	}
}

get_header();
?>

<section class="na-register-page" aria-label="<?php esc_attr_e( 'Never Alone registration', 'never-alone' ); ?>">
	<div class="na-register-shell">
		<div class="na-register-card">
			<div class="na-register-logo" aria-hidden="true">
				<?php if ( file_exists( get_template_directory() . '/assets/images/never-alone-logo.png' ) ) : ?>
					<img class="na-register-logo-img" src="<?php echo esc_url( get_template_directory_uri() . '/assets/images/never-alone-logo.png' ); ?>" alt="<?php esc_attr_e( 'Never Alone Gaming', 'never-alone' ); ?>">
				<?php else : ?>
					<span>NA</span>
				<?php endif; ?>
			</div>

			<?php if ( is_user_logged_in() ) : ?>
				<p class="na-register-kicker"><?php esc_html_e( 'Welcome back', 'never-alone' ); ?></p>
				<h1 class="na-register-title"><?php esc_html_e( 'You already have an account.', 'never-alone' ); ?></h1>
				<?php if ( $display_name ) : ?>
					<p class="na-register-copy">
						<?php
						printf(
							/* translators: %s: logged-in user display name. */
							esc_html__( 'Signed in as %s. Your squad is waiting.', 'never-alone' ),
							esc_html( $display_name )
						);
						?>
					</p>
				<?php endif; ?>

				<div class="na-register-actions">
					<a class="na-register-link na-register-button na-register-button-primary" href="<?php echo esc_url( $app_url ); ?>"><?php echo na_theme_button_content( __( 'Go to App', 'never-alone' ), 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-register-link na-register-button na-register-button-secondary" href="<?php echo esc_url( $dashboard_url ); ?>"><?php echo na_theme_button_content( __( 'Dashboard', 'never-alone' ), 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-register-link na-register-button na-register-button-ghost" href="<?php echo esc_url( $logout_url ); ?>"><?php echo na_theme_button_content( __( 'Log Out', 'never-alone' ), 'logout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			<?php else : ?>
				<p class="na-register-kicker"><?php esc_html_e( 'Never Alone Gaming', 'never-alone' ); ?></p>
				<h1 class="na-register-title"><?php esc_html_e( 'Create your player identity.', 'never-alone' ); ?></h1>
				<p class="na-register-copy"><?php esc_html_e( 'Join lobbies, find squads, customize your avatar, and start earning XP with the Never Alone community.', 'never-alone' ); ?></p>

				<?php if ( ! $can_register ) : ?>
					<div class="na-register-notice na-register-error">
						<?php esc_html_e( 'Registration is currently disabled.', 'never-alone' ); ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $errors ) ) : ?>
					<div class="na-register-notice na-register-error" role="alert">
						<?php foreach ( $errors as $error ) : ?>
							<p><?php echo esc_html( $error ); ?></p>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<?php if ( $can_register ) : ?>
					<form class="na-register-form" method="post" action="<?php echo esc_url( $register_url ); ?>">
						<?php wp_nonce_field( 'na_register_account', 'na_register_nonce' ); ?>
						<?php if ( $referrer_id ) : ?>
							<input type="hidden" name="na_referrer_id" value="<?php echo esc_attr( $referrer_id ); ?>">
						<?php endif; ?>

						<label for="na-register-username">
							<?php esc_html_e( 'Username', 'never-alone' ); ?>
							<input id="na-register-username" name="na_register_username" type="text" autocomplete="username" value="<?php echo esc_attr( $username_value ); ?>" required>
						</label>

						<label for="na-register-email">
							<?php esc_html_e( 'Email', 'never-alone' ); ?>
							<input id="na-register-email" name="na_register_email" type="email" autocomplete="email" value="<?php echo esc_attr( $email_value ); ?>" required>
						</label>

						<label for="na-register-password">
							<?php esc_html_e( 'Password', 'never-alone' ); ?>
							<input id="na-register-password" name="na_register_password" type="password" autocomplete="new-password" required>
						</label>

						<label for="na-register-confirm-password">
							<?php esc_html_e( 'Confirm Password', 'never-alone' ); ?>
							<input id="na-register-confirm-password" name="na_register_confirm_password" type="password" autocomplete="new-password" required>
						</label>

						<label class="na-register-terms" for="na-register-terms">
							<input id="na-register-terms" name="na_register_terms" type="checkbox" value="1" required>
							<span>
								<?php esc_html_e( 'I agree to the', 'never-alone' ); ?>
								<a href="<?php echo esc_url( $terms_url ); ?>"><?php esc_html_e( 'Terms of Service', 'never-alone' ); ?></a>
								<?php esc_html_e( 'and', 'never-alone' ); ?>
								<a href="<?php echo esc_url( $privacy_url ); ?>"><?php esc_html_e( 'Privacy Policy', 'never-alone' ); ?></a>.
							</span>
						</label>

						<button class="na-register-button na-register-button-primary" type="submit" name="na_register_submit" value="1">
							<?php echo na_theme_button_content( __( 'Create Account', 'never-alone' ), 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</button>
					</form>
				<?php endif; ?>

				<div class="na-register-links">
					<a class="na-register-link na-register-button na-register-button-secondary" href="<?php echo esc_url( $login_url ); ?>"><?php echo na_theme_button_content( __( 'Already have an account? Log in', 'never-alone' ), 'id-card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-register-link na-register-button na-register-button-ghost" href="<?php echo esc_url( $home_url ); ?>"><?php echo na_theme_button_content( __( 'Back to Home', 'never-alone' ), 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php
get_footer();
