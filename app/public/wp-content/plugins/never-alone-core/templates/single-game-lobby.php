<?php
/**
 * Single template for VR game lobbies.
 *
 * @package VR_Game_Lobby_Core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

VR_Game_Lobby_Core::render_single_lobby_page();

get_footer();
