<?php
/**
 * Calendar Assistant page template.
 *
 * Used automatically for a published page with the "calendar-assistant" slug.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main class="na-page na-page--calendar-assistant">
	<div class="na-page-content">
		<?php if ( shortcode_exists( 'na_calendar_assistant' ) ) : ?>
			<?php echo do_shortcode( '[na_calendar_assistant]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php else : ?>
			<section class="na-shortcode-fallback">
				<h1><?php esc_html_e( 'Calendar Assistant', 'never-alone' ); ?></h1>
				<p><?php esc_html_e( 'Calendar Assistant is being prepared.', 'never-alone' ); ?></p>
			</section>
		<?php endif; ?>
	</div>
</main>

<?php
get_footer();
