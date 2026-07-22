<?php
/**
 * Never Alone 404 fallback.
 *
 * Catches legacy/stale rewrite lobby URLs before showing the generic 404 shell.
 *
 * @package NeverAlone
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$na_404_request_uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
$na_404_request_path = trim( (string) wp_parse_url( $na_404_request_uri, PHP_URL_PATH ), '/' );
$na_404_home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
$na_404_lobby_query  = null;
$na_404_is_lobby_url = false;

if ( $na_404_home_path && 0 === strpos( $na_404_request_path, $na_404_home_path . '/' ) ) {
	$na_404_request_path = substr( $na_404_request_path, strlen( $na_404_home_path ) + 1 );
}

if ( preg_match( '#^game-lobbies/([^/]+)/?$#', $na_404_request_path, $na_404_matches ) ) {
	$na_404_is_lobby_url = true;
	$na_404_lobby_slug   = sanitize_text_field( rawurldecode( (string) $na_404_matches[1] ) );
	$na_404_lobby_slugs  = array_values(
		array_unique(
			array_filter(
				array(
					$na_404_lobby_slug,
					str_replace( '_', '-', $na_404_lobby_slug ),
					str_replace( '-', '_', $na_404_lobby_slug ),
					sanitize_title( $na_404_lobby_slug ),
				)
			)
		)
	);

	foreach ( $na_404_lobby_slugs as $na_404_lobby_slug_variant ) {
		$na_404_lobby_query = new WP_Query(
			array(
				'name'           => $na_404_lobby_slug_variant,
				'post_type'      => 'game_lobby',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
			)
		);

		if ( $na_404_lobby_query->have_posts() ) {
			break;
		}
	}

	if ( $na_404_lobby_query instanceof WP_Query && $na_404_lobby_query->have_posts() ) {
		global $wp_query, $post;

		$wp_query                    = $na_404_lobby_query;
		$wp_query->is_404            = false;
		$wp_query->is_single         = true;
		$wp_query->is_singular       = true;
		$wp_query->queried_object    = $wp_query->posts[0] instanceof WP_Post ? $wp_query->posts[0] : get_post( absint( $wp_query->posts[0] ) );
		$wp_query->queried_object_id = $wp_query->queried_object instanceof WP_Post ? absint( $wp_query->queried_object->ID ) : 0;
		$post                        = $wp_query->queried_object;

		if ( $post instanceof WP_Post ) {
			setup_postdata( $post );
		}

		status_header( 200 );
	}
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

<?php if ( $na_404_lobby_query instanceof WP_Query && $na_404_lobby_query->have_posts() && class_exists( 'VR_Game_Lobby_Core' ) && method_exists( 'VR_Game_Lobby_Core', 'render_single_lobby_page' ) ) : ?>
	<?php VR_Game_Lobby_Core::render_single_lobby_page(); ?>
<?php else : ?>
	<main class="never-alone-site">
		<?php if ( $na_404_is_lobby_url ) : ?>
			<section class="na-single-lobby-page">
				<div class="na-single-lobby-shell">
					<div class="na-single-lobby-card na-single-lobby-notice">
						<h1 class="na-single-lobby-title"><?php esc_html_e( 'Lobby not found', 'never-alone' ); ?></h1>
						<p><?php esc_html_e( 'This lobby could not be found. It may have been deleted, unpublished, or its link may have changed.', 'never-alone' ); ?></p>
						<a class="na-single-lobby-button" href="<?php echo esc_url( home_url( '/lobbies/' ) ); ?>"><?php esc_html_e( 'Back to Lobbies', 'never-alone' ); ?></a>
					</div>
				</div>
			</section>
		<?php else : ?>
			<section class="na-single-lobby-page">
				<div class="na-single-lobby-shell">
					<div class="na-single-lobby-card na-single-lobby-notice">
						<h1 class="na-single-lobby-title"><?php esc_html_e( 'Page not found', 'never-alone' ); ?></h1>
						<p><?php esc_html_e( 'The page you are looking for could not be found.', 'never-alone' ); ?></p>
						<a class="na-single-lobby-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Back Home', 'never-alone' ); ?></a>
					</div>
				</div>
			</section>
		<?php endif; ?>
	</main>
<?php endif; ?>

<?php
get_footer();
