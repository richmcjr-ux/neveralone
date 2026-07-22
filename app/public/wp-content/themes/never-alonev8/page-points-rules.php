<?php
/**
 * XP & Squad Points Rules page template.
 *
 * Used automatically for a published page with the "points-rules" slug.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$register_url     = home_url( '/register/' );
$login_url        = home_url( '/login/' );
$app_url          = home_url( '/app/' );
$lobbies_url      = home_url( '/lobbies/' );
$find_players_url = home_url( '/find-players/' );

if ( ! function_exists( 'na_render_rules_table' ) ) {
	function na_render_rules_table( array $headings, array $rows ): void {
		?>
		<div class="na-rules-table-wrap">
			<table class="na-rules-table">
				<thead>
					<tr>
						<?php foreach ( $headings as $heading ) : ?>
							<th scope="col"><?php echo esc_html( $heading ); ?></th>
						<?php endforeach; ?>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $rows as $row ) : ?>
						<tr>
							<?php foreach ( $row as $index => $cell ) : ?>
								<?php if ( 0 === $index ) : ?>
									<th scope="row"><?php echo esc_html( $cell ); ?></th>
								<?php else : ?>
									<td><?php echo esc_html( $cell ); ?></td>
								<?php endif; ?>
							<?php endforeach; ?>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}

$earn_cards = array(
	array(
		'icon'  => 'XP',
		'title' => __( 'XP', 'never-alone' ),
		'copy'  => __( 'Level up your profile and unlock progression rewards.', 'never-alone' ),
	),
	array(
		'icon'  => 'SP',
		'title' => __( 'Squad Points', 'never-alone' ),
		'copy'  => __( 'Earn points that can be used toward avatar cosmetics, lobby banners, merch rewards, and future perks.', 'never-alone' ),
	),
	array(
		'icon'  => 'BG',
		'title' => __( 'Badges', 'never-alone' ),
		'copy'  => __( 'Unlock profile badges for community milestones, events, clips, referrals, and achievements.', 'never-alone' ),
	),
	array(
		'icon'  => 'RW',
		'title' => __( 'Rewards', 'never-alone' ),
		'copy'  => __( 'Use points and achievements toward merch discounts, featured cosmetics, and special community rewards.', 'never-alone' ),
	),
);

$xp_rewards = array(
	array( __( 'Create account', 'never-alone' ), __( '+50 XP', 'never-alone' ) ),
	array( __( 'Complete match profile', 'never-alone' ), __( '+100 XP', 'never-alone' ) ),
	array( __( 'Upload/select avatar', 'never-alone' ), __( '+50 XP', 'never-alone' ) ),
	array( __( 'Create a lobby', 'never-alone' ), __( '+75 XP', 'never-alone' ) ),
	array( __( 'Join a lobby', 'never-alone' ), __( '+50 XP', 'never-alone' ) ),
	array( __( 'Host a lobby that reaches 3+ players', 'never-alone' ), __( '+150 XP', 'never-alone' ) ),
	array( __( 'Send a friend request', 'never-alone' ), __( '+10 XP', 'never-alone' ) ),
	array( __( 'Accept a friend request', 'never-alone' ), __( '+25 XP', 'never-alone' ) ),
	array( __( 'Referral signup', 'never-alone' ), __( '+100 XP', 'never-alone' ) ),
	array( __( 'Submit approved Trophy Clip', 'never-alone' ), __( '+250 XP', 'never-alone' ) ),
	array( __( 'Win Trophy Clip contest', 'never-alone' ), __( '+500 XP', 'never-alone' ) ),
	array( __( 'Attend event', 'never-alone' ), __( '+150 XP', 'never-alone' ) ),
);

$point_rewards = array(
	array( __( 'Complete profile', 'never-alone' ), __( '+100 points', 'never-alone' ) ),
	array( __( 'Create lobby', 'never-alone' ), __( '+150 points', 'never-alone' ) ),
	array( __( 'Join lobby', 'never-alone' ), __( '+75 points', 'never-alone' ) ),
	array( __( 'Host active lobby', 'never-alone' ), __( '+250 points', 'never-alone' ) ),
	array( __( 'Successful referral signup', 'never-alone' ), __( '+250 points', 'never-alone' ) ),
	array( __( 'Approved Trophy Clip', 'never-alone' ), __( '+500 points', 'never-alone' ) ),
	array( __( 'Trophy Clip winner', 'never-alone' ), __( '+1000 points', 'never-alone' ) ),
	array( __( 'Event participation', 'never-alone' ), __( '+300 points', 'never-alone' ) ),
	array( __( 'Weekly activity bonus', 'never-alone' ), __( '+250 points', 'never-alone' ) ),
);

$use_cards = array(
	array(
		'icon'  => 'AV',
		'title' => __( 'Avatar Cosmetics', 'never-alone' ),
		'copy'  => __( 'Unlock special avatar styles, frames, and profile effects.', 'never-alone' ),
	),
	array(
		'icon'  => 'LB',
		'title' => __( 'Lobby Banners', 'never-alone' ),
		'copy'  => __( 'Use points toward premium lobby card banners and visual upgrades.', 'never-alone' ),
	),
	array(
		'icon'  => 'MC',
		'title' => __( 'Merch Rewards', 'never-alone' ),
		'copy'  => __( 'Redeem points toward merch discounts, giveaways, and special drops.', 'never-alone' ),
	),
	array(
		'icon'  => 'EV',
		'title' => __( 'Events & Contests', 'never-alone' ),
		'copy'  => __( 'Use points for tournament entries, raffle entries, or special event perks.', 'never-alone' ),
	),
);

$rules = array(
	array(
		'icon'  => '01',
		'title' => __( 'Play Fair', 'never-alone' ),
		'copy'  => __( 'No cheating, boosting, exploits, or fake activity.', 'never-alone' ),
	),
	array(
		'icon'  => '02',
		'title' => __( 'Be Respectful', 'never-alone' ),
		'copy'  => __( 'No harassment, hate speech, threats, or toxic behavior.', 'never-alone' ),
	),
	array(
		'icon'  => '03',
		'title' => __( 'No Reward Farming', 'never-alone' ),
		'copy'  => __( 'Do not create fake accounts, fake lobbies, fake referrals, or fake votes.', 'never-alone' ),
	),
	array(
		'icon'  => '04',
		'title' => __( 'Protect Privacy', 'never-alone' ),
		'copy'  => __( 'Do not share private information or expose another player identity.', 'never-alone' ),
	),
	array(
		'icon'  => '05',
		'title' => __( 'Use Reports Responsibly', 'never-alone' ),
		'copy'  => __( 'Report real issues. False reports may affect your account.', 'never-alone' ),
	),
	array(
		'icon'  => '06',
		'title' => __( 'Respect Lobby Hosts', 'never-alone' ),
		'copy'  => __( 'Follow the rules and expectations set by lobby hosts.', 'never-alone' ),
	),
);

get_header();
?>

<main class="na-rules-page na-points-rules" aria-label="<?php esc_attr_e( 'XP and Squad Points rules', 'never-alone' ); ?>">
	<div class="na-rules-shell">
		<section class="na-rules-hero">
			<p class="na-rules-kicker"><?php esc_html_e( 'Player Progression', 'never-alone' ); ?></p>
			<h1 class="na-rules-title"><?php esc_html_e( 'XP & Squad Points Rules', 'never-alone' ); ?></h1>
			<p class="na-rules-subtitle"><?php esc_html_e( 'Play. Connect. Squad up. Earn rewards.', 'never-alone' ); ?></p>
			<p class="na-rules-copy"><?php esc_html_e( 'Never Alone rewards players for building better squads, joining lobbies, helping the community, and staying active. Here is how XP, Squad Points, badges, and rewards work.', 'never-alone' ); ?></p>
		</section>

		<section class="na-rules-section">
			<header class="na-rules-section-header">
				<p class="na-rules-kicker"><?php esc_html_e( 'Rewards Loadout', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'What You Can Earn', 'never-alone' ); ?></h2>
			</header>
			<div class="na-rules-grid">
				<?php foreach ( $earn_cards as $card ) : ?>
					<article class="na-rules-card">
						<span class="na-rules-card__icon"><?php echo esc_html( $card['icon'] ); ?></span>
						<h3 class="na-rules-card__title"><?php echo esc_html( $card['title'] ); ?></h3>
						<p class="na-rules-card__copy"><?php echo esc_html( $card['copy'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="na-rules-section">
			<header class="na-rules-section-header">
				<p class="na-rules-kicker"><?php esc_html_e( 'XP Feed', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'How Regular Users Earn XP', 'never-alone' ); ?></h2>
			</header>
			<?php
			na_render_rules_table(
				array( __( 'Action', 'never-alone' ), __( 'XP Reward', 'never-alone' ) ),
				$xp_rewards
			);
			?>
		</section>

		<section class="na-rules-section">
			<header class="na-rules-section-header">
				<p class="na-rules-kicker"><?php esc_html_e( 'Squad Points', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'How Regular Users Earn Squad Points', 'never-alone' ); ?></h2>
			</header>
			<?php
			na_render_rules_table(
				array( __( 'Action', 'never-alone' ), __( 'Squad Points', 'never-alone' ) ),
				$point_rewards
			);
			?>
		</section>

		<section class="na-rules-section">
			<header class="na-rules-section-header">
				<p class="na-rules-kicker"><?php esc_html_e( 'Spend Path', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'What Squad Points Can Be Used For', 'never-alone' ); ?></h2>
			</header>
			<div class="na-rules-grid">
				<?php foreach ( $use_cards as $card ) : ?>
					<article class="na-rules-card">
						<span class="na-rules-card__icon"><?php echo esc_html( $card['icon'] ); ?></span>
						<h3 class="na-rules-card__title"><?php echo esc_html( $card['title'] ); ?></h3>
						<p class="na-rules-card__copy"><?php echo esc_html( $card['copy'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="na-rules-section">
			<header class="na-rules-section-header">
				<p class="na-rules-kicker"><?php esc_html_e( 'Fair Play', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'Player Rules', 'never-alone' ); ?></h2>
			</header>
			<div class="na-rules-grid na-rules-grid--rules">
				<?php foreach ( $rules as $rule ) : ?>
					<article class="na-rules-card">
						<span class="na-rules-card__icon"><?php echo esc_html( $rule['icon'] ); ?></span>
						<h3 class="na-rules-card__title"><?php echo esc_html( $rule['title'] ); ?></h3>
						<p class="na-rules-card__copy"><?php echo esc_html( $rule['copy'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</section>

		<aside class="na-rules-warning">
			<p class="na-rules-kicker"><?php esc_html_e( 'Abuse Warning', 'never-alone' ); ?></p>
			<h2><?php esc_html_e( 'Abuse Kills Rewards', 'never-alone' ); ?></h2>
			<p><?php esc_html_e( 'Never Alone may remove XP, points, badges, Trophy Clip votes, or rewards from users who exploit the system, create fake activity, harass others, or violate community guidelines.', 'never-alone' ); ?></p>
		</aside>

		<section class="na-rules-cta">
			<div>
				<p class="na-rules-kicker"><?php esc_html_e( 'Ready Up', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'Start earning with your next squad.', 'never-alone' ); ?></h2>
			</div>
			<div class="na-rules-cta__actions">
				<?php if ( is_user_logged_in() ) : ?>
					<a class="na-rules-button na-rules-button-primary" href="<?php echo esc_url( $app_url ); ?>"><?php echo na_theme_button_content( __( 'Open App', 'never-alone' ), 'dashboard' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-rules-button na-rules-button-secondary" href="<?php echo esc_url( $lobbies_url ); ?>"><?php echo na_theme_button_content( __( 'Find Lobbies', 'never-alone' ), 'lobby' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-rules-button na-rules-button-secondary" href="<?php echo esc_url( $find_players_url ); ?>"><?php echo na_theme_button_content( __( 'Find Players', 'never-alone' ), 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php else : ?>
					<a class="na-rules-button na-rules-button-primary" href="<?php echo esc_url( $register_url ); ?>"><?php echo na_theme_button_content( __( 'Create Account', 'never-alone' ), 'plus' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-rules-button na-rules-button-secondary" href="<?php echo esc_url( $login_url ); ?>"><?php echo na_theme_button_content( __( 'Log In', 'never-alone' ), 'id-card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
				<?php endif; ?>
			</div>
		</section>
	</div>
</main>

<?php
get_footer();
