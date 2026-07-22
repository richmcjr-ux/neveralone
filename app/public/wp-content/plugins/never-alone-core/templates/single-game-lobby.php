<?php
/**
 * Plugin fallback template for single game_lobby posts.
 *
 * @package NeverAloneCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

if ( class_exists( 'VR_Game_Lobby_Core' ) && method_exists( 'VR_Game_Lobby_Core', 'render_single_lobby_page' ) ) {
	VR_Game_Lobby_Core::render_single_lobby_page();
} else {
	?>
	<main class="na-single-lobby-page">
		<div class="na-single-lobby-shell">
			<section class="na-single-lobby-card na-single-lobby-notice">
				<h1 class="na-single-lobby-title"><?php esc_html_e( 'Lobby unavailable', 'never-alone-core' ); ?></h1>
				<p><?php esc_html_e( 'The lobby detail module could not be loaded.', 'never-alone-core' ); ?></p>
				<a class="na-single-lobby-button" href="<?php echo esc_url( home_url( '/lobbies/' ) ); ?>"><?php esc_html_e( 'Back to Lobbies', 'never-alone-core' ); ?></a>
			</section>
		</div>
	</main>
	<?php
}

get_footer();
