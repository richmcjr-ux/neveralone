<?php
/**
 * Streamer Program page template.
 *
 * Used automatically for the published page slug "streamer-program".
 *
 * @package Never_Alone
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$na_streamer_page_id      = get_queried_object_id();
$na_streamer_content      = $na_streamer_page_id ? trim( (string) get_post_field( 'post_content', $na_streamer_page_id ) ) : '';
$na_streamer_plain        = strtolower( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $na_streamer_content ) ) );
$na_streamer_is_default   = '' === $na_streamer_content || 1 === preg_match( '/^\[na_streamer_program[^\]]*\]\s*$/', $na_streamer_content );
$na_streamer_is_placeholder = in_array(
	$na_streamer_plain,
	array(
		'streamer program',
		'streamer program coming soon',
		'streamer program coming soon.',
		'streamer program streamer program coming soon',
		'streamer program streamer program coming soon.',
	),
	true
);
?>

<?php if ( ( $na_streamer_is_default || $na_streamer_is_placeholder ) && shortcode_exists( 'na_streamer_program' ) ) : ?>
	<?php echo do_shortcode( '[na_streamer_program]' ); ?>
<?php elseif ( ! $na_streamer_is_default && ! $na_streamer_is_placeholder ) : ?>
	<main class="na-page na-page--streamer-program">
		<?php
		while ( have_posts() ) :
			the_post();
			the_content();
		endwhile;
		?>
	</main>
<?php else : ?>
	<main class="na-streamer-program na-streamer-program--fallback">
		<section class="na-streamer-shell">
			<div class="na-streamer-hero">
				<div class="na-streamer-hero__content">
					<p class="na-streamer-hero__eyebrow"><?php esc_html_e( 'Never Alone Creator Program', 'never-alone' ); ?></p>
					<h1 class="na-streamer-hero__title"><?php esc_html_e( 'Streamer Program', 'never-alone' ); ?></h1>
					<p class="na-streamer-hero__copy">
						<?php esc_html_e( 'Creator tools are temporarily unavailable. Please make sure Never Alone Core is active.', 'never-alone' ); ?>
					</p>
					<?php if ( current_user_can( 'activate_plugins' ) ) : ?>
						<p class="na-streamer-hero__copy">
							<?php esc_html_e( 'Admin note: the na_streamer_program shortcode is not registered.', 'never-alone' ); ?>
						</p>
					<?php endif; ?>
				</div>
			</div>
		</section>
	</main>
<?php endif; ?>

<?php
get_footer();
