<?php
/**
 * Human-facing sitemap template for the Never Alone site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$na_sitemap_page_groups = array(
	__( 'Explore', 'never-alone' ) => array(
		array( 'label' => __( 'Home', 'never-alone' ), 'url' => home_url( '/' ) ),
		array( 'label' => __( 'Lobbies', 'never-alone' ), 'slug' => 'lobbies' ),
		array( 'label' => __( 'Games', 'never-alone' ), 'slug' => 'games' ),
		array( 'label' => __( 'Events', 'never-alone' ), 'slug' => 'events' ),
		array( 'label' => __( 'Find Players', 'never-alone' ), 'slug' => 'find-players' ),
	),
	__( 'Community', 'never-alone' ) => array(
		array( 'label' => __( 'Community Guidelines', 'never-alone' ), 'slug' => 'community-guidelines' ),
		array( 'label' => __( 'Streamer Program', 'never-alone' ), 'slug' => 'streamer-program' ),
		array( 'label' => __( 'Featured Streamers', 'never-alone' ), 'slug' => 'featured-streamers' ),
		array( 'label' => __( 'Support', 'never-alone' ), 'slug' => 'support' ),
	),
	__( 'Rewards', 'never-alone' ) => array(
		array( 'label' => __( 'Rewards', 'never-alone' ), 'slug' => 'rewards' ),
		array( 'label' => __( 'Membership', 'never-alone' ), 'slug' => 'membership' ),
		array( 'label' => __( 'Trophy Clips', 'never-alone' ), 'slug' => 'trophy-clips' ),
		array( 'label' => __( 'Clip Winners', 'never-alone' ), 'slug' => 'clip-winners' ),
	),
	__( 'Squads', 'never-alone' ) => array(
		array( 'label' => __( 'Squads', 'never-alone' ), 'slug' => 'squads' ),
		array( 'label' => __( 'Squad Leaderboard', 'never-alone' ), 'slug' => 'squad-leaderboard' ),
	),
);

$na_sitemap_resolve_link = static function ( array $item ): array {
	if ( ! empty( $item['url'] ) ) {
		return array(
			'label' => sanitize_text_field( (string) $item['label'] ),
			'url'   => esc_url_raw( (string) $item['url'] ),
		);
	}

	$page = ! empty( $item['slug'] ) ? get_page_by_path( sanitize_title( (string) $item['slug'] ), OBJECT, 'page' ) : null;

	if ( ! $page instanceof WP_Post || 'publish' !== $page->post_status ) {
		return array();
	}

	return array(
		'label' => sanitize_text_field( (string) $item['label'] ),
		'url'   => get_permalink( $page ),
	);
};

$na_sitemap_get_posts = static function ( string $post_type, array $meta_query = array(), int $limit = 8 ): array {
	if ( ! post_type_exists( $post_type ) ) {
		return array();
	}

	$query_args = array(
		'post_type'      => $post_type,
		'post_status'    => 'publish',
		'posts_per_page' => absint( $limit ),
		'orderby'        => 'date',
		'order'          => 'DESC',
		'no_found_rows'  => true,
	);

	if ( $meta_query ) {
		$query_args['meta_query'] = $meta_query;
	}

	$query = new WP_Query( $query_args );

	return $query->posts;
};

$na_sitemap_public_content = array(
	__( 'Game Communities', 'never-alone' ) => $na_sitemap_get_posts( 'na_game_community', array(), 12 ),
	__( 'Upcoming Events', 'never-alone' )  => $na_sitemap_get_posts(
		'na_event',
		array(
			'relation' => 'AND',
			array(
				'relation' => 'OR',
				array(
					'key'     => '_na_event_status',
					'value'   => array( 'cancelled', 'canceled', 'private', 'internal' ),
					'compare' => 'NOT IN',
				),
				array(
					'key'     => '_na_event_status',
					'compare' => 'NOT EXISTS',
				),
			),
			array(
				'relation' => 'OR',
				array(
					'key'     => 'na_event_status',
					'value'   => array( 'cancelled', 'canceled', 'private', 'internal' ),
					'compare' => 'NOT IN',
				),
				array(
					'key'     => 'na_event_status',
					'compare' => 'NOT EXISTS',
				),
			),
		),
		8
	),
	__( 'Public Squads', 'never-alone' )    => $na_sitemap_get_posts(
		'na_squad',
		array(
			'relation' => 'AND',
			array(
				'key'     => '_na_squad_status',
				'value'   => 'active',
				'compare' => '=',
			),
			array(
				'relation' => 'OR',
				array(
					'key'     => '_na_squad_privacy',
					'value'   => 'private',
					'compare' => '!=',
				),
				array(
					'key'     => '_na_squad_privacy',
					'compare' => 'NOT EXISTS',
				),
			),
		),
		8
	),
	__( 'Trophy Clips', 'never-alone' )     => $na_sitemap_get_posts(
		'na_trophy_clip',
		array(
			array(
				'key'     => '_na_clip_status',
				'value'   => array( 'approved', 'winner' ),
				'compare' => 'IN',
			),
		),
		8
	),
);
?>

<section class="na-sitemap-page">
	<div class="na-sitemap-shell">
		<header class="na-sitemap-hero">
			<p class="na-sitemap-kicker"><?php esc_html_e( 'Site Map', 'never-alone' ); ?></p>
			<h1><?php esc_html_e( 'Find Your Way Around Never Alone', 'never-alone' ); ?></h1>
			<p><?php esc_html_e( 'Browse the public pages, community hubs, squads, events, and rewards areas across Never Alone.', 'never-alone' ); ?></p>
			<div class="na-sitemap-actions">
				<a href="<?php echo esc_url( home_url( '/wp-sitemap.xml' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'XML Sitemap', 'never-alone' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/support/' ) ); ?>"><?php esc_html_e( 'Support', 'never-alone' ); ?></a>
			</div>
		</header>

		<div class="na-sitemap-grid">
			<?php foreach ( $na_sitemap_page_groups as $section_title => $items ) : ?>
				<section class="na-sitemap-card">
					<h2><?php echo esc_html( $section_title ); ?></h2>
					<ul>
						<?php foreach ( $items as $item ) : ?>
							<?php $link = $na_sitemap_resolve_link( $item ); ?>
							<?php if ( $link ) : ?>
								<li><a href="<?php echo esc_url( $link['url'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</section>
			<?php endforeach; ?>
		</div>

		<div class="na-sitemap-content-grid">
			<?php foreach ( $na_sitemap_public_content as $section_title => $posts ) : ?>
				<section class="na-sitemap-card">
					<h2><?php echo esc_html( $section_title ); ?></h2>
					<?php if ( $posts ) : ?>
						<ul>
							<?php foreach ( $posts as $post ) : ?>
								<li><a href="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php echo esc_html( get_the_title( $post ) ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p><?php esc_html_e( 'No public items are available yet.', 'never-alone' ); ?></p>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php
get_footer();
