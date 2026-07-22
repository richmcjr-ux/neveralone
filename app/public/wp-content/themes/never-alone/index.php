<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$na_index_is_author_profile = is_author();
$na_index_author_id         = 0;
$na_index_author            = false;
$na_index_is_lobby_path     = false;
$na_index_lobby_query       = null;

$na_index_request_uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
$na_index_request_path = trim( (string) wp_parse_url( $na_index_request_uri, PHP_URL_PATH ), '/' );
$na_index_home_path    = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );

if ( $na_index_home_path && 0 === strpos( $na_index_request_path, $na_index_home_path . '/' ) ) {
	$na_index_request_path = substr( $na_index_request_path, strlen( $na_index_home_path ) + 1 );
}

if ( preg_match( '#^game-lobbies/([^/]+)/?$#', $na_index_request_path, $na_index_lobby_matches ) ) {
	$na_index_is_lobby_path = true;
	$na_index_lobby_slug    = sanitize_text_field( rawurldecode( (string) $na_index_lobby_matches[1] ) );
	$na_index_lobby_slugs   = array_values(
		array_unique(
			array_filter(
				array(
					$na_index_lobby_slug,
					str_replace( '_', '-', $na_index_lobby_slug ),
					str_replace( '-', '_', $na_index_lobby_slug ),
					sanitize_title( $na_index_lobby_slug ),
				)
			)
		)
	);

	foreach ( $na_index_lobby_slugs as $na_index_lobby_slug_variant ) {
		$na_index_lobby_query = new WP_Query(
			array(
				'name'           => $na_index_lobby_slug_variant,
				'post_type'      => 'game_lobby',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
			)
		);

		if ( $na_index_lobby_query->have_posts() ) {
			break;
		}
	}

	if ( ! ( $na_index_lobby_query instanceof WP_Query ) || ! $na_index_lobby_query->have_posts() ) {
		$na_index_lobby_query = null;
	}
}

if ( $na_index_lobby_query instanceof WP_Query && $na_index_lobby_query->have_posts() ) {
	global $post, $wp_query;

	$wp_query                    = $na_index_lobby_query;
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

	if ( defined( 'NEVER_ALONE_CORE_URL' ) && defined( 'NEVER_ALONE_CORE_PATH' ) ) {
		wp_enqueue_style(
			'never-alone-lobby',
			NEVER_ALONE_CORE_URL . 'assets/lobby.css',
			array(),
			file_exists( NEVER_ALONE_CORE_PATH . 'assets/lobby.css' ) ? (string) filemtime( NEVER_ALONE_CORE_PATH . 'assets/lobby.css' ) : null
		);
	}
}

if ( $na_index_is_author_profile ) {
	$na_index_author    = get_queried_object();
	$na_index_author_id = $na_index_author instanceof WP_User ? absint( $na_index_author->ID ) : absint( get_query_var( 'author' ) );
	$na_index_author    = $na_index_author_id ? get_user_by( 'id', $na_index_author_id ) : false;

	if ( defined( 'NEVER_ALONE_CORE_URL' ) && defined( 'NEVER_ALONE_CORE_PATH' ) ) {
		wp_enqueue_style(
			'never-alone-lobby',
			NEVER_ALONE_CORE_URL . 'assets/lobby.css',
			array(),
			file_exists( NEVER_ALONE_CORE_PATH . 'assets/lobby.css' ) ? (string) filemtime( NEVER_ALONE_CORE_PATH . 'assets/lobby.css' ) : null
		);
	}
}

$na_index_author_display_name = '';
if ( $na_index_author instanceof WP_User ) {
	foreach ( array( $na_index_author->display_name, $na_index_author->user_nicename, $na_index_author->user_login ) as $na_index_name_candidate ) {
		$na_index_name_candidate = trim( wp_strip_all_tags( (string) $na_index_name_candidate ) );
		if ( '' !== $na_index_name_candidate && ! is_email( $na_index_name_candidate ) ) {
			$na_index_author_display_name = $na_index_name_candidate;
			break;
		}
	}

	if ( '' === $na_index_author_display_name && is_email( (string) $na_index_author->user_email ) ) {
		$na_index_email_parts          = explode( '@', (string) $na_index_author->user_email, 2 );
		$na_index_author_display_name = $na_index_email_parts[0] ?? '';
	}
}

get_header();
?>

<?php if ( $na_index_lobby_query instanceof WP_Query && class_exists( 'VR_Game_Lobby_Core' ) && method_exists( 'VR_Game_Lobby_Core', 'render_single_lobby_page' ) ) : ?>
	<?php VR_Game_Lobby_Core::render_single_lobby_page(); ?>
<?php else : ?>
<main class="never-alone-site">
	<?php if ( $na_index_is_author_profile ) : ?>
		<section class="na-player-profile-page" aria-label="<?php esc_attr_e( 'Never Alone player profile', 'never-alone' ); ?>">
			<?php if ( class_exists( 'VR_Game_Lobby_Core' ) && method_exists( 'VR_Game_Lobby_Core', 'render_public_player_profile' ) ) : ?>
				<?php echo VR_Game_Lobby_Core::render_public_player_profile( $na_index_author_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php elseif ( $na_index_author instanceof WP_User ) : ?>
				<div class="na-player-profile-shell">
					<div class="na-player-profile-empty">
						<h1><?php echo esc_html( $na_index_author_display_name ?: __( 'Player', 'never-alone' ) ); ?></h1>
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
	<?php elseif ( $na_index_is_lobby_path ) : ?>
		<section class="na-single-lobby-page">
			<div class="na-single-lobby-shell">
				<div class="na-single-lobby-card na-single-lobby-notice">
					<h1 class="na-single-lobby-title"><?php esc_html_e( 'Lobby not found', 'never-alone' ); ?></h1>
					<p><?php esc_html_e( 'This lobby could not be found. It may have been deleted, unpublished, or its link may have changed.', 'never-alone' ); ?></p>
					<a class="na-single-lobby-button" href="<?php echo esc_url( home_url( '/lobbies/' ) ); ?>"><?php esc_html_e( 'Back to Lobbies', 'never-alone' ); ?></a>
				</div>
			</div>
		</section>
	<?php elseif ( have_posts() ) : ?>
		<?php while ( have_posts() ) : ?>
			<?php the_post(); ?>
			<article <?php post_class( 'na-entry' ); ?>>
				<h1><?php the_title(); ?></h1>
				<div class="na-entry-content">
					<?php the_content(); ?>
				</div>
			</article>
		<?php endwhile; ?>
	<?php else : ?>
		<section class="vr-hero">
			<div class="vr-hero-content">
				<div class="vr-kicker"><?php esc_html_e( 'Multiplayer VR starts here', 'never-alone' ); ?></div>
				<h1><?php esc_html_e( 'Never Play', 'never-alone' ); ?> <span class="vr-gradient-text"><?php esc_html_e( 'Alone.', 'never-alone' ); ?></span></h1>
				<p><?php esc_html_e( 'Find VR players, join live game lobbies, compete in community events, and hang out with people who are ready to jump into the same worlds you love.', 'never-alone' ); ?></p>
			</div>
		</section>
	<?php endif; ?>
</main>
<?php endif; ?>

<?php
get_footer();
