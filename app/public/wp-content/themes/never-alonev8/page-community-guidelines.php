<?php
/**
 * Community Guidelines page template.
 *
 * This template is used automatically for a published page with the
 * "community-guidelines" slug.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$support_url      = home_url( '/support/' );
$report_page      = get_page_by_path( 'report-user' );
$report_url       = $report_page ? home_url( '/report-user/' ) : $support_url;
$find_players_url = home_url( '/find-players/' );
$lobbies_url      = home_url( '/lobbies/' );
$register_url     = home_url( '/register/' );
$app_url          = home_url( '/app/' );
$page_id          = get_queried_object_id();
$hero_image_url   = '';
$hero_image_alt   = __( 'Never Alone community guidelines hero', 'never-alone' );
$hero_classes     = 'na-guidelines-hero';
$hero_style       = '';

if ( $page_id && has_post_thumbnail( $page_id ) ) {
	$hero_image_url = (string) get_the_post_thumbnail_url( $page_id, 'large' );
} else {
	$hero_image_candidates = array(
		'community-guidelines-hero.webp',
		'community-guidelines-hero.jpg',
		'community-guidelines-hero.jpeg',
		'community-guidelines-hero.png',
		'community-guidelines-hero.avif',
	);

	foreach ( $hero_image_candidates as $hero_image_file ) {
		$stylesheet_path = trailingslashit( get_stylesheet_directory() ) . 'assets/images/' . $hero_image_file;
		$template_path   = trailingslashit( get_template_directory() ) . 'assets/images/' . $hero_image_file;

		if ( file_exists( $stylesheet_path ) ) {
			$hero_image_url = trailingslashit( get_stylesheet_directory_uri() ) . 'assets/images/' . $hero_image_file;
			break;
		}

		if ( file_exists( $template_path ) ) {
			$hero_image_url = trailingslashit( get_template_directory_uri() ) . 'assets/images/' . $hero_image_file;
			break;
		}
	}
}

if ( $hero_image_url ) {
	$hero_classes .= ' na-guidelines-hero--has-image';
	$hero_style    = sprintf( ' style="--na-guidelines-hero-image: url(\'%s\');"', esc_url( $hero_image_url ) );
}

$guidelines = array(
	array(
		'number' => '01',
		'icon'   => 'M12 3.2 4.5 6.4v5.2c0 4.7 3.2 9 7.5 10.2 4.3-1.2 7.5-5.5 7.5-10.2V6.4L12 3.2Z',
		'title'  => __( 'Respect Every Player', 'never-alone' ),
		'copy'   => __( 'No hate, bullying, harassment, or personal attacks. Treat everyone how you want to be treated.', 'never-alone' ),
	),
	array(
		'number' => '02',
		'icon'   => 'M5 12h14M12 5v14M7.5 7.5l9 9M16.5 7.5l-9 9',
		'title'  => __( 'No Cheating. No Exploits.', 'never-alone' ),
		'copy'   => __( 'No hacks, boosting, exploits, or unfair play. Play legit or do not play at all.', 'never-alone' ),
	),
	array(
		'number' => '03',
		'icon'   => 'M6 10v4a6 6 0 0 0 12 0v-4M9 10v4a3 3 0 0 0 6 0v-4M12 18v3',
		'title'  => __( 'Keep Voice Chat Solid', 'never-alone' ),
		'copy'   => __( 'Use clear comms and keep it respectful. No screaming, slurs, threats, or disruptive spam in voice or text chat.', 'never-alone' ),
	),
	array(
		'number' => '04',
		'icon'   => 'M8 11V8a4 4 0 0 1 8 0v3M7 11h10v8H7v-8Z',
		'title'  => __( 'Protect Privacy', 'never-alone' ),
		'copy'   => __( 'Do not share private info, dox others, pressure anyone for personal details, or expose real-world identities.', 'never-alone' ),
	),
	array(
		'number' => '05',
		'icon'   => 'M7 12 10.5 15.5 17 9M5 19h14M5 5h14',
		'title'  => __( 'Squad Up Fair', 'never-alone' ),
		'copy'   => __( 'Be honest about your skill, intentions, lobby rules, and expectations. No baiting, griefing, or misleading players.', 'never-alone' ),
	),
	array(
		'number' => '06',
		'icon'   => 'M5 7h14v10H5V7ZM8 10h5M8 13h8M15 10h1',
		'title'  => __( 'Content & Clips', 'never-alone' ),
		'copy'   => __( 'Keep uploads, trophy clips, images, and links appropriate. No graphic abuse, hate content, illegal material, or harassment.', 'never-alone' ),
	),
	array(
		'number' => '07',
		'icon'   => 'M12 4v10M12 18h.01M5.5 20h13L12 3 5.5 20Z',
		'title'  => __( 'Report Bad Actors', 'never-alone' ),
		'copy'   => __( 'Use report and block tools instead of escalating fights. Help us keep the community clean.', 'never-alone' ),
	),
	array(
		'number' => '08',
		'icon'   => 'M7 4h10v5c0 5-2.5 8.5-5 10-2.5-1.5-5-5-5-10V4ZM9 8h6M9 11h6',
		'title'  => __( 'Consequences', 'never-alone' ),
		'copy'   => __( 'Repeated violations may result in warnings, temporary restrictions, or permanent bans.', 'never-alone' ),
	),
);

$code_tiles = array(
	array(
		'title' => __( 'Respect', 'never-alone' ),
		'copy'  => __( 'Value every player. Respect builds stronger squads.', 'never-alone' ),
		'icon'  => 'R',
	),
	array(
		'title' => __( 'Teamwork', 'never-alone' ),
		'copy'  => __( 'Win together. Communicate, support, and uplift.', 'never-alone' ),
		'icon'  => 'T',
	),
	array(
		'title' => __( 'Fair Play', 'never-alone' ),
		'copy'  => __( 'Compete with integrity. Earn it, do not exploit it.', 'never-alone' ),
		'icon'  => 'F',
	),
	array(
		'title' => __( 'Safety', 'never-alone' ),
		'copy'  => __( 'Keep everyone safe. Report issues and protect others.', 'never-alone' ),
		'icon'  => 'S',
	),
);

get_header();
?>

<main class="na-guidelines-page" aria-label="<?php esc_attr_e( 'Never Alone community guidelines', 'never-alone' ); ?>">
	<div class="na-guidelines-shell">
		<section class="<?php echo esc_attr( $hero_classes ); ?>"<?php echo $hero_style; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<div class="na-guidelines-hero__content">
				<p class="na-guidelines-kicker"><?php esc_html_e( 'Community Guidelines', 'never-alone' ); ?></p>
				<h1 class="na-guidelines-title">
					<span class="na-guidelines-title-word"><?php esc_html_e( 'Community', 'never-alone' ); ?></span>
					<span class="na-guidelines-title-word"><?php esc_html_e( 'Guidelines', 'never-alone' ); ?></span>
				</h1>
				<p class="na-guidelines-subtitle"><?php esc_html_e( 'Play hard. Squad up. Respect the community.', 'never-alone' ); ?></p>
				<p class="na-guidelines-copy"><?php esc_html_e( 'Never Alone is built on respect, teamwork, and fair play. These guidelines help keep our community safe, competitive, and fun for everyone across VR and cross-platform games.', 'never-alone' ); ?></p>
				<p class="na-guidelines-trust-pill"><?php esc_html_e( "We're all here to game, connect, and have a great time together.", 'never-alone' ); ?></p>
			</div>

			<div class="na-guidelines-hero__visual" role="img" aria-label="<?php echo esc_attr( $hero_image_alt ); ?>">
				<div class="na-guidelines-visual-frame<?php echo $hero_image_url ? ' na-guidelines-visual-frame--image' : ''; ?>">
					<?php if ( $hero_image_url ) : ?>
						<img class="na-guidelines-hero__image" src="<?php echo esc_url( $hero_image_url ); ?>" alt="<?php echo esc_attr( $hero_image_alt ); ?>" width="1200" height="760" loading="eager" decoding="async" fetchpriority="high">
					<?php endif; ?>
					<span class="na-guidelines-visual-chip"><?php esc_html_e( 'Respect', 'never-alone' ); ?></span>
					<span class="na-guidelines-visual-chip"><?php esc_html_e( 'Fair Play', 'never-alone' ); ?></span>
					<span class="na-guidelines-visual-chip"><?php esc_html_e( 'Safe Squads', 'never-alone' ); ?></span>
					<span class="na-guidelines-visual-signal"></span>
				</div>
			</div>
		</section>

		<section class="na-guidelines-section" aria-labelledby="na-guidelines-rules-title">
			<div class="na-guidelines-section-header">
				<p class="na-guidelines-kicker"><?php esc_html_e( 'Squad Rules', 'never-alone' ); ?></p>
				<h2 id="na-guidelines-rules-title"><?php esc_html_e( 'The Code of Play', 'never-alone' ); ?></h2>
			</div>

			<div class="na-guidelines-grid">
				<?php foreach ( $guidelines as $guideline ) : ?>
					<article class="na-guideline-card">
						<div class="na-guideline-card__top">
							<span class="na-guideline-card__number"><?php echo esc_html( $guideline['number'] ); ?></span>
							<span class="na-guideline-card__icon" aria-hidden="true">
								<svg viewBox="0 0 24 24" focusable="false">
									<path d="<?php echo esc_attr( $guideline['icon'] ); ?>"></path>
								</svg>
							</span>
						</div>
						<h3 class="na-guideline-card__title"><?php echo esc_html( $guideline['title'] ); ?></h3>
						<p class="na-guideline-card__copy"><?php echo esc_html( $guideline['copy'] ); ?></p>
						<span class="na-guideline-card__accent" aria-hidden="true"></span>
					</article>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="na-guidelines-code-safety">
			<div class="na-guidelines-code">
				<header class="na-guidelines-code__header">
					<p class="na-guidelines-kicker"><?php esc_html_e( 'Squad Code', 'never-alone' ); ?></p>
					<h2><?php esc_html_e( 'Our Community Code', 'never-alone' ); ?></h2>
					<p><?php esc_html_e( 'These principles guide how we connect, compete, and create epic moments.', 'never-alone' ); ?></p>
				</header>

				<div class="na-guidelines-code-grid">
					<?php foreach ( $code_tiles as $tile ) : ?>
						<article class="na-guidelines-code-card">
							<span class="na-guidelines-code-card__icon" aria-hidden="true"><?php echo esc_html( $tile['icon'] ); ?></span>
							<h3 class="na-guidelines-code-card__title"><?php echo esc_html( $tile['title'] ); ?></h3>
							<p class="na-guidelines-code-card__copy"><?php echo esc_html( $tile['copy'] ); ?></p>
						</article>
					<?php endforeach; ?>
				</div>
			</div>

			<aside class="na-guidelines-safety">
				<h2 class="na-guidelines-safety__title"><?php esc_html_e( 'Help Keep Never Alone Safe', 'never-alone' ); ?></h2>
				<p class="na-guidelines-safety__copy"><?php esc_html_e( 'See something off? Let our team know. Reports help us protect the community and keep the game worlds great for everyone.', 'never-alone' ); ?></p>
				<div class="na-guidelines-safety__actions">
					<a class="na-guidelines-button na-guidelines-button-primary" href="<?php echo esc_url( $report_url ); ?>"><?php echo na_theme_button_content( __( 'Report a Player', 'never-alone' ), 'warning' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-guidelines-button na-guidelines-button-secondary" href="<?php echo esc_url( $support_url ); ?>"><?php echo na_theme_button_content( __( 'Contact Moderation', 'never-alone' ), 'support' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				</div>
				<p class="na-guidelines-safety__note"><?php esc_html_e( 'All reports are reviewed by our moderation team.', 'never-alone' ); ?></p>
			</aside>
		</section>

		<section class="na-guidelines-final-cta">
			<div>
				<h2><?php esc_html_e( 'Ready to squad up the right way?', 'never-alone' ); ?></h2>
				<p><?php esc_html_e( 'Join lobbies, find players, and help build a better gaming community.', 'never-alone' ); ?></p>
			</div>
			<div class="na-guidelines-final-cta__actions">
				<a class="na-guidelines-button na-guidelines-button-secondary" href="<?php echo esc_url( $find_players_url ); ?>"><?php echo na_theme_button_content( __( 'Find Players', 'never-alone' ), 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<a class="na-guidelines-button na-guidelines-button-secondary" href="<?php echo esc_url( $lobbies_url ); ?>"><?php echo na_theme_button_content( __( 'Join Lobbies', 'never-alone' ), 'enter' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php if ( is_user_logged_in() ) : ?>
					<a class="na-guidelines-button na-guidelines-button-primary" href="<?php echo esc_url( $app_url ); ?>"><?php echo na_theme_button_content( __( 'Open App', 'never-alone' ), 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php else : ?>
					<a class="na-guidelines-button na-guidelines-button-primary" href="<?php echo esc_url( $register_url ); ?>"><?php echo na_theme_button_content( __( 'Create Account', 'never-alone' ), 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</div>
		</section>
	</div>
</main>

<?php
get_footer();
