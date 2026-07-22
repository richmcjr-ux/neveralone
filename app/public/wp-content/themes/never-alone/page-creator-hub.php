<?php
/**
 * Creator Hub page template.
 *
 * Used automatically for the published page slug "creator-hub".
 *
 * @package Never_Alone
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$na_creator_hub_page_id    = get_queried_object_id();
$na_creator_hub_content    = $na_creator_hub_page_id ? trim( (string) get_post_field( 'post_content', $na_creator_hub_page_id ) ) : '';
$na_creator_hub_is_default = '' === $na_creator_hub_content || 1 === preg_match( '/^\[na_creator_hub[^\]]*\]\s*$/', $na_creator_hub_content );
?>

<?php if ( $na_creator_hub_is_default && shortcode_exists( 'na_creator_hub' ) ) : ?>
	<?php echo do_shortcode( '[na_creator_hub]' ); ?>
<?php elseif ( ! $na_creator_hub_is_default ) : ?>
	<main class="na-page na-page--creator-hub">
		<?php
		while ( have_posts() ) :
			the_post();
			the_content();
		endwhile;
		?>
	</main>
<?php else : ?>
	<main class="na-creator-hub na-creator-hub--fallback">
		<section class="na-creator-hub__hero">
			<div class="na-creator-hub__hero-content">
				<p class="na-creator-hub__eyebrow"><?php esc_html_e( 'Never Alone Creators', 'never-alone' ); ?></p>
				<h1 class="na-creator-hub__title"><?php esc_html_e( 'Creator Hub', 'never-alone' ); ?></h1>
				<p class="na-creator-hub__copy">
					<?php esc_html_e( 'Creator tools are temporarily unavailable. Please make sure Never Alone Core is active.', 'never-alone' ); ?>
				</p>
				<?php if ( current_user_can( 'activate_plugins' ) ) : ?>
					<p class="na-creator-hub__copy">
						<?php esc_html_e( 'Admin note: the na_creator_hub shortcode is not registered.', 'never-alone' ); ?>
					</p>
				<?php endif; ?>
			</div>
		</section>
	</main>
<?php endif; ?>

<?php
get_footer();
