<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main class="vr-home-shell na-hub-page">
	<section class="vr-hero na-hub-page-hero na-hub-page-hero-cross">
		<div class="vr-hero-content">
			<h1><?php esc_html_e( 'Cross-Platform Lobby Hub', 'never-alone' ); ?></h1>
			<p><?php esc_html_e( 'Find squads across console, PC, mobile, and cloud games where everyone can play together.', 'never-alone' ); ?></p>
			<div class="vr-hero-actions">
				<a href="#create-lobby" class="vr-btn vr-btn-primary"><?php esc_html_e( 'Create Cross-Platform Lobby', 'never-alone' ); ?></a>
				<a href="#open-lobbies" class="vr-btn"><?php esc_html_e( 'Browse Cross-Platform Lobbies', 'never-alone' ); ?></a>
			</div>
		</div>
	</section>

	<section id="open-lobbies" class="vr-panel">
		<div class="vr-panel-heading">
			<h2><?php esc_html_e( 'Open Cross-Platform Lobbies', 'never-alone' ); ?></h2>
		</div>
		<?php echo do_shortcode( '[vr_game_lobbies hub="cross_platform"]' ); ?>
	</section>

	<section id="create-lobby" class="vr-panel">
		<div class="vr-panel-heading">
			<h2><?php esc_html_e( 'Create a Cross-Platform Lobby', 'never-alone' ); ?></h2>
		</div>
		<?php echo do_shortcode( '[vr_create_lobby_form hub="cross_platform"]' ); ?>
	</section>
</main>

<?php
get_footer();
