<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();
?>

<main class="never-alone-site">
	<?php if ( have_posts() ) : ?>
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

<?php
get_footer();
