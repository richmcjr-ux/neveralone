<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main class="vr-home-shell na-hub-page">
	<section class="vr-hero na-hub-page-hero">
		<div class="vr-hero-content">
			<h1><?php esc_html_e( 'VR Lobby Hub', 'never-alone' ); ?></h1>
			<p><?php esc_html_e( 'Find headset-first squads for VR shooters, social worlds, sports, and co-op adventures.', 'never-alone' ); ?></p>
			<div class="vr-hero-actions">
				<a href="#create-lobby" class="vr-btn vr-btn-primary"><?php esc_html_e( 'Create VR Lobby', 'never-alone' ); ?></a>
				<a href="#open-lobbies" class="vr-btn"><?php esc_html_e( 'Browse VR Lobbies', 'never-alone' ); ?></a>
			</div>
		</div>
	</section>

	<section id="open-lobbies" class="vr-panel">
		<div class="vr-panel-heading">
			<h2><?php esc_html_e( 'Open VR Lobbies', 'never-alone' ); ?></h2>
		</div>
		<?php echo do_shortcode( '[vr_game_lobbies hub="vr"]' ); ?>
	</section>

	<section id="create-lobby" class="vr-panel">
		<div class="vr-panel-heading">
			<h2><?php esc_html_e( 'Create a VR Lobby', 'never-alone' ); ?></h2>
		</div>
		<?php echo do_shortcode( '[vr_create_lobby_form hub="vr"]' ); ?>
	</section>
</main>

<?php
get_footer();
