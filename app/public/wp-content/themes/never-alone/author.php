<?php
/**
 * Never Alone player profile author template.
 *
 * @package Never_Alone
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$na_author    = get_queried_object();
$na_author_id = $na_author instanceof WP_User ? absint( $na_author->ID ) : absint( get_query_var( 'author' ) );
$na_author    = $na_author_id ? get_user_by( 'id', $na_author_id ) : false;

if ( defined( 'NEVER_ALONE_CORE_URL' ) && defined( 'NEVER_ALONE_CORE_PATH' ) ) {
	wp_enqueue_style(
		'never-alone-lobby',
		NEVER_ALONE_CORE_URL . 'assets/lobby.css',
		array(),
		file_exists( NEVER_ALONE_CORE_PATH . 'assets/lobby.css' ) ? (string) filemtime( NEVER_ALONE_CORE_PATH . 'assets/lobby.css' ) : null
	);
}

get_header();
?>

<section class="na-player-profile-page" aria-label="<?php esc_attr_e( 'Never Alone player profile', 'never-alone' ); ?>">
	<?php if ( class_exists( 'VR_Game_Lobby_Core' ) && method_exists( 'VR_Game_Lobby_Core', 'render_public_player_profile' ) ) : ?>
		<?php echo VR_Game_Lobby_Core::render_public_player_profile( $na_author_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php elseif ( $na_author instanceof WP_User ) : ?>
		<?php
		$na_name_candidates = array( $na_author->display_name, $na_author->user_nicename, $na_author->user_login );
		$na_display_name   = '';

		foreach ( $na_name_candidates as $na_candidate ) {
			$na_candidate = trim( wp_strip_all_tags( (string) $na_candidate ) );
			if ( '' !== $na_candidate && ! is_email( $na_candidate ) ) {
				$na_display_name = $na_candidate;
				break;
			}
		}

		if ( '' === $na_display_name && is_email( (string) $na_author->user_email ) ) {
			$na_display_name = strtok( (string) $na_author->user_email, '@' );
		}
		?>
		<div class="na-player-profile-shell">
			<div class="na-player-profile-empty">
				<h1><?php echo esc_html( $na_display_name ?: __( 'Player', 'never-alone' ) ); ?></h1>
				<p><?php esc_html_e( 'The Never Alone profile module is temporarily unavailable.', 'never-alone' ); ?></p>
			</div>
		</div>
	<?php else : ?>
		<div class="na-player-profile-shell">
			<div class="na-player-profile-empty">
				<h1><?php esc_html_e( 'Player not found', 'never-alone' ); ?></h1>
				<p><?php esc_html_e( 'This Never Alone profile could not be loaded.', 'never-alone' ); ?></p>
			</div>
		</div>
	<?php endif; ?>
</section>

<?php
get_footer();
