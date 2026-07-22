<?php
/**
 * Streamer Rewards Rules page template.
 *
 * Used automatically for a published page with the "streamer-rules" slug.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$register_url       = home_url( '/register/' );
$login_url          = home_url( '/login/' );
$application_url    = home_url( '/creator-application/' );
$dashboard_url      = home_url( '/creator-dashboard/' );
$program_url        = home_url( '/streamer-program/' );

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

$tiers = array(
	array(
		'icon'  => 'C1',
		'title' => __( 'Creator', 'never-alone' ),
		'copy'  => __( 'Entry-level creator status with referral tracking and creator dashboard.', 'never-alone' ),
	),
	array(
		'icon'  => 'V2',
		'title' => __( 'Verified Streamer', 'never-alone' ),
		'copy'  => __( 'Verified community creator with bonus reward multipliers and profile highlights.', 'never-alone' ),
	),
	array(
		'icon'  => 'F3',
		'title' => __( 'Featured Streamer', 'never-alone' ),
		'copy'  => __( 'Featured placement, stronger rewards, and eligibility for promoted lobbies/events.', 'never-alone' ),
	),
	array(
		'icon'  => 'P4',
		'title' => __( 'Partner Creator', 'never-alone' ),
		'copy'  => __( 'Top-tier creator status with the highest multipliers, event tools, merch credit, and future revenue opportunities.', 'never-alone' ),
	),
);

$multipliers = array(
	array( __( 'Creator', 'never-alone' ), __( '1x', 'never-alone' ) ),
	array( __( 'Verified Streamer', 'never-alone' ), __( '1.25x', 'never-alone' ) ),
	array( __( 'Featured Streamer', 'never-alone' ), __( '1.5x', 'never-alone' ) ),
	array( __( 'Partner Creator', 'never-alone' ), __( '2x', 'never-alone' ) ),
);

$reward_rows = array(
	array( __( 'New referred signup', 'never-alone' ), __( '+100 XP / +250 Squad Points', 'never-alone' ) ),
	array( __( 'Referred user creates first lobby', 'never-alone' ), __( '+150 Squad Points', 'never-alone' ) ),
	array( __( 'Referred user joins first lobby', 'never-alone' ), __( '+75 Squad Points', 'never-alone' ) ),
	array( __( 'Creator creates public lobby', 'never-alone' ), __( '+50 XP / +100 Squad Points', 'never-alone' ) ),
	array( __( 'Creator hosts lobby with 3+ players', 'never-alone' ), __( '+150 XP / +250 Squad Points', 'never-alone' ) ),
	array( __( 'Creator hosts event', 'never-alone' ), __( '+500 XP / +1000 Squad Points', 'never-alone' ) ),
	array( __( 'Approved Trophy Clip', 'never-alone' ), __( '+250 XP / +500 Squad Points', 'never-alone' ) ),
	array( __( 'Winning Trophy Clip', 'never-alone' ), __( '+1000 XP / +2500 Squad Points', 'never-alone' ) ),
	array( __( 'Featured event participation', 'never-alone' ), __( 'Custom reward', 'never-alone' ) ),
	array( __( 'Merch promotion / campaign', 'never-alone' ), __( 'Admin-defined reward', 'never-alone' ) ),
);

$perks = array(
	array(
		'icon'  => 'CB',
		'title' => __( 'Creator Badge', 'never-alone' ),
		'copy'  => __( 'Show creator status on your profile.', 'never-alone' ),
	),
	array(
		'icon'  => 'RL',
		'title' => __( 'Referral Link', 'never-alone' ),
		'copy'  => __( 'Track signups and community growth.', 'never-alone' ),
	),
	array(
		'icon'  => 'FL',
		'title' => __( 'Featured Lobbies', 'never-alone' ),
		'copy'  => __( 'Eligible creators can receive extra visibility for events and lobbies.', 'never-alone' ),
	),
	array(
		'icon'  => 'EH',
		'title' => __( 'Event Hosting', 'never-alone' ),
		'copy'  => __( 'Host creator nights, tournaments, co-op sessions, and community events.', 'never-alone' ),
	),
	array(
		'icon'  => 'MC',
		'title' => __( 'Merch Credit', 'never-alone' ),
		'copy'  => __( 'Earn credit toward Never Alone merch rewards and special drops.', 'never-alone' ),
	),
	array(
		'icon'  => 'TC',
		'title' => __( 'Trophy Clip Boost', 'never-alone' ),
		'copy'  => __( 'Promote raid clips, community highlights, and squad moments.', 'never-alone' ),
	),
);

$creator_rules = array(
	array(
		'icon'  => '01',
		'title' => __( 'Build, Do Not Exploit', 'never-alone' ),
		'copy'  => __( 'Do not farm fake accounts, fake lobbies, fake votes, or fake referrals.', 'never-alone' ),
	),
	array(
		'icon'  => '02',
		'title' => __( 'Keep Content Respectful', 'never-alone' ),
		'copy'  => __( 'No hate, harassment, threats, doxxing, or abusive community behavior.', 'never-alone' ),
	),
	array(
		'icon'  => '03',
		'title' => __( 'Represent the Brand Well', 'never-alone' ),
		'copy'  => __( 'Creators should help make Never Alone safer, more fun, and more welcoming.', 'never-alone' ),
	),
	array(
		'icon'  => '04',
		'title' => __( 'No Misleading Promotions', 'never-alone' ),
		'copy'  => __( 'Do not promise rewards, prizes, or official status that Never Alone has not approved.', 'never-alone' ),
	),
	array(
		'icon'  => '05',
		'title' => __( 'Respect Platform Rules', 'never-alone' ),
		'copy'  => __( 'Follow Discord, Twitch, YouTube, TikTok, game, and platform rules.', 'never-alone' ),
	),
	array(
		'icon'  => '06',
		'title' => __( 'Moderation Applies', 'never-alone' ),
		'copy'  => __( 'Creator status does not protect users from warnings, restrictions, or bans.', 'never-alone' ),
	),
);

get_header();
?>

<main class="na-rules-page na-streamer-rules" aria-label="<?php esc_attr_e( 'Streamer rewards rules', 'never-alone' ); ?>">
	<div class="na-rules-shell">
		<section class="na-rules-hero">
			<p class="na-rules-kicker"><?php esc_html_e( 'Creator Program', 'never-alone' ); ?></p>
			<h1 class="na-rules-title"><?php esc_html_e( 'Streamer Rewards Rules', 'never-alone' ); ?></h1>
			<p class="na-rules-subtitle"><?php esc_html_e( 'Bring the squad. Build the community. Earn creator rewards.', 'never-alone' ); ?></p>
			<p class="na-rules-copy"><?php esc_html_e( 'Never Alone rewards streamers and creators for helping players connect, hosting lobbies, bringing in new users, creating clips, and building positive community momentum.', 'never-alone' ); ?></p>
		</section>

		<section class="na-rules-section">
			<header class="na-rules-section-header">
				<p class="na-rules-kicker"><?php esc_html_e( 'Creator Ladder', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'Streamer Tiers', 'never-alone' ); ?></h2>
			</header>
			<div class="na-rules-grid na-streamer-tier-grid">
				<?php foreach ( $tiers as $tier ) : ?>
					<article class="na-rules-card na-streamer-tier-card">
						<span class="na-rules-card__icon"><?php echo esc_html( $tier['icon'] ); ?></span>
						<h3 class="na-rules-card__title"><?php echo esc_html( $tier['title'] ); ?></h3>
						<p class="na-rules-card__copy"><?php echo esc_html( $tier['copy'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="na-rules-section na-streamer-multiplier">
			<header class="na-rules-section-header">
				<p class="na-rules-kicker"><?php esc_html_e( 'Boost Table', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'Streamer Reward Multipliers', 'never-alone' ); ?></h2>
			</header>
			<?php
			na_render_rules_table(
				array( __( 'Tier', 'never-alone' ), __( 'Multiplier', 'never-alone' ) ),
				$multipliers
			);
			?>
		</section>

		<section class="na-rules-section">
			<header class="na-rules-section-header">
				<p class="na-rules-kicker"><?php esc_html_e( 'Creator Rewards', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'How Streamers Earn Rewards', 'never-alone' ); ?></h2>
				<p><?php esc_html_e( 'Rewards may be multiplied based on creator tier.', 'never-alone' ); ?></p>
			</header>
			<?php
			na_render_rules_table(
				array( __( 'Action', 'never-alone' ), __( 'Reward', 'never-alone' ) ),
				$reward_rows
			);
			?>
		</section>

		<section class="na-rules-section">
			<header class="na-rules-section-header">
				<p class="na-rules-kicker"><?php esc_html_e( 'Perks', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'Streamer Perks', 'never-alone' ); ?></h2>
			</header>
			<div class="na-rules-grid na-creator-perks-grid">
				<?php foreach ( $perks as $perk ) : ?>
					<article class="na-rules-card">
						<span class="na-rules-card__icon"><?php echo esc_html( $perk['icon'] ); ?></span>
						<h3 class="na-rules-card__title"><?php echo esc_html( $perk['title'] ); ?></h3>
						<p class="na-rules-card__copy"><?php echo esc_html( $perk['copy'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</section>

		<section class="na-rules-section">
			<header class="na-rules-section-header">
				<p class="na-rules-kicker"><?php esc_html_e( 'Creator Code', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'Creator Rules', 'never-alone' ); ?></h2>
			</header>
			<div class="na-rules-grid na-rules-grid--rules">
				<?php foreach ( $creator_rules as $rule ) : ?>
					<article class="na-rules-card">
						<span class="na-rules-card__icon"><?php echo esc_html( $rule['icon'] ); ?></span>
						<h3 class="na-rules-card__title"><?php echo esc_html( $rule['title'] ); ?></h3>
						<p class="na-rules-card__copy"><?php echo esc_html( $rule['copy'] ); ?></p>
					</article>
				<?php endforeach; ?>
			</div>
		</section>

		<aside class="na-rules-warning">
			<p class="na-rules-kicker"><?php esc_html_e( 'Merch & Prize Rules', 'never-alone' ); ?></p>
			<h2><?php esc_html_e( 'Merch Rewards Are Earned, Not Guaranteed', 'never-alone' ); ?></h2>
			<p><?php esc_html_e( 'Merch credit, discount codes, giveaways, and prize rewards may depend on campaign rules, verified activity, available inventory, and admin approval. Never Alone may review suspicious activity before issuing rewards.', 'never-alone' ); ?></p>
		</aside>

		<section class="na-rules-cta">
			<div>
				<p class="na-rules-kicker"><?php esc_html_e( 'Creator Signal', 'never-alone' ); ?></p>
				<h2><?php esc_html_e( 'Ready to build your squad network?', 'never-alone' ); ?></h2>
			</div>
			<div class="na-rules-cta__actions">
				<?php if ( is_user_logged_in() ) : ?>
					<a class="na-rules-button na-rules-button-primary" href="<?php echo esc_url( $application_url ); ?>"><?php echo na_theme_button_content( __( 'Apply to Creator Program', 'never-alone' ), 'form-check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-rules-button na-rules-button-secondary" href="<?php echo esc_url( $dashboard_url ); ?>"><?php echo na_theme_button_content( __( 'Open Creator Dashboard', 'never-alone' ), 'creator' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
					<a class="na-rules-button na-rules-button-secondary" href="<?php echo esc_url( $program_url ); ?>"><?php echo na_theme_button_content( __( 'Streamer Program', 'never-alone' ), 'creator' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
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
