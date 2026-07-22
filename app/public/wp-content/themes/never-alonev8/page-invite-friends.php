<?php
/**
 * Invite Friends page template.
 *
 * Used automatically for a published page with the "invite-friends" slug.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main class="na-page na-page--invite-friends">
	<div class="na-page-content">
		<?php if ( shortcode_exists( 'na_invite_friends' ) ) : ?>
			<?php echo do_shortcode( '[na_invite_friends]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php elseif ( shortcode_exists( 'na_platform_invite' ) ) : ?>
			<?php echo do_shortcode( '[na_platform_invite]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php else : ?>
			<section class="na-shortcode-fallback">
				<h1><?php esc_html_e( 'Invite Friends', 'never-alone' ); ?></h1>
				<p><?php esc_html_e( 'Invite tools are temporarily unavailable. Please check back soon.', 'never-alone' ); ?></p>
			</section>
		<?php endif; ?>
	</div>
</main>

<?php
get_footer();
