<?php
/**
 * Single Game Lobby template.
 *
 * Keeps game_lobby posts out of the generic theme fallback and lets the
 * Never Alone Core plugin render the full lobby experience.
 *
 * @package NeverAlone
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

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

<?php if ( class_exists( 'VR_Game_Lobby_Core' ) && method_exists( 'VR_Game_Lobby_Core', 'render_single_lobby_page' ) ) : ?>
	<?php VR_Game_Lobby_Core::render_single_lobby_page(); ?>
<?php elseif ( have_posts() ) : ?>
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<main class="na-single-lobby-page">
			<div class="na-single-lobby-shell">
				<section class="na-single-lobby-card na-single-lobby-notice">
					<h1 class="na-single-lobby-title"><?php the_title(); ?></h1>
					<p><?php esc_html_e( 'The Never Alone lobby module is temporarily unavailable.', 'never-alone' ); ?></p>
					<a class="na-single-lobby-button" href="<?php echo esc_url( home_url( '/lobbies/' ) ); ?>"><?php esc_html_e( 'Back to Lobbies', 'never-alone' ); ?></a>
				</section>
			</div>
		</main>
	<?php endwhile; ?>
<?php else : ?>
	<main class="na-single-lobby-page">
		<div class="na-single-lobby-shell">
			<section class="na-single-lobby-card na-single-lobby-notice">
				<h1 class="na-single-lobby-title"><?php esc_html_e( 'Lobby not found', 'never-alone' ); ?></h1>
				<p><?php esc_html_e( 'This lobby could not be loaded.', 'never-alone' ); ?></p>
				<a class="na-single-lobby-button" href="<?php echo esc_url( home_url( '/lobbies/' ) ); ?>"><?php esc_html_e( 'Back to Lobbies', 'never-alone' ); ?></a>
			</section>
		</div>
	</main>
<?php endif; ?>

<?php
get_footer();
