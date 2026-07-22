<?php
/**
 * Template for normal WordPress pages.
 *
 * Page content must pass through the_content() so shortcodes and blocks render.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( is_page( 'community-guidelines' ) ) {
	$na_guidelines_template = locate_template( 'page-community-guidelines.php' );

	if ( $na_guidelines_template ) {
		require $na_guidelines_template;
		return;
	}
}

if ( is_page( 'dashboard' ) ) {
	$na_dashboard_template = locate_template( 'page-dashboard.php' );

	if ( $na_dashboard_template ) {
		require $na_dashboard_template;
		return;
	}
}

get_header();
?>

<?php if ( have_posts() ) : ?>
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'na-page' ); ?>>
			<header class="na-page-header">
				<h1 class="na-page-title"><?php the_title(); ?></h1>
			</header>

			<div class="na-page-content">
				<?php the_content(); ?>
			</div>
		</article>
	<?php endwhile; ?>
<?php endif; ?>

<?php
get_footer();
