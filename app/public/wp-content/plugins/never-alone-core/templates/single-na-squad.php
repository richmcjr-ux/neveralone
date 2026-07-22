<?php
/**
 * Single Squad template.
 *
 * @package NeverAloneCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main class="na-squad-single-template">
	<?php
	while ( have_posts() ) {
		the_post();

		echo VR_Game_Lobby_Core::render_squad_profile_shortcode( array( 'squad_id' => get_the_ID() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	?>
</main>

<?php
get_footer();
