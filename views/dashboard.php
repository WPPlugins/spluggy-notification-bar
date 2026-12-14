<?php
defined( 'ABSPATH' ) || exit;
/** @var array $bars @var array $counts @var array $conflicts @var bool $viewed */
$topnote_total       = count( $bars );
$topnote_has_enabled = false;
foreach ( $bars as $topnote_b ) {
	if ( in_array( $topnote_b['status'], array( 'active', 'scheduled' ), true ) ) {
		$topnote_has_enabled = true;
	}
}
$topnote_sticky_bar = null;
foreach ( $bars as $topnote_b ) {
	if ( 'sticky' === $topnote_b['c']['type'] ) {
		$topnote_sticky_bar = $topnote_b;
		break;
	}
}
$topnote_first_bar_id = $topnote_total ? $bars[0]['post']->ID : 0;
?>
<section class="tn-hero">
	<div>
		<h2><?php echo $topnote_total ? esc_html__( 'Your bars at a glance', 'spluggy-notification-bar' ) : esc_html__( 'Publish your first bar in about three minutes', 'spluggy-notification-bar' ); ?></h2>
		<p><?php esc_html_e( 'Make your header stick, or show an announcement, offer or notice to every visitor. No code needed.', 'spluggy-notification-bar' ); ?></p>
	</div>
	<div class="tn-hero-actions">
		<a class="button button-primary button-hero" href="<?php echo esc_url( admin_url( 'admin.php?page=topnote-edit' ) ); ?>"><?php esc_html_e( 'Create New Bar', 'spluggy-notification-bar' ); ?></a>
		<a class="tn-link" href="<?php echo esc_url( admin_url( 'admin.php?page=topnote-edit&quick=1' ) ); ?>"><?php esc_html_e( 'Skip the wizard', 'spluggy-notification-bar' ); ?></a>
	</div>
</section>

<?php foreach ( $conflicts as $topnote_item ) : ?>
	<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'Possible conflict:', 'spluggy-notification-bar' ); ?></strong> <?php echo esc_html( $topnote_item['msg'] ); ?></p></div>
<?php endforeach; ?>

<div class="tn-grid">
	<div class="tn-card">
		<h3><?php esc_html_e( 'Sticky Header', 'spluggy-notification-bar' ); ?></h3>
		<?php if ( $topnote_sticky_bar ) : ?>
			<p class="tn-status-line"><span class="tn-badge tn-badge--<?php echo esc_attr( $topnote_sticky_bar['status'] ); ?>"><?php echo esc_html( Topnote_Config::status_label( $topnote_sticky_bar['status'] ) ); ?></span>
				<code><?php echo esc_html( $topnote_sticky_bar['c']['st_selector'] ); ?></code></p>
			<a class="button" href="<?php echo esc_url( Topnote_Admin::edit_url( $topnote_sticky_bar['post']->ID ) ); ?>"><?php esc_html_e( 'Edit sticky header', 'spluggy-notification-bar' ); ?></a>
		<?php else : ?>
			<p><?php esc_html_e( 'Keep your menu in view while visitors scroll. Pick the element, choose a style, done.', 'spluggy-notification-bar' ); ?></p>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=topnote-sticky' ) ); ?>"><?php esc_html_e( 'Set up sticky header', 'spluggy-notification-bar' ); ?></a>
		<?php endif; ?>
	</div>
	<div class="tn-card">
		<h3><?php esc_html_e( 'Notification Bars', 'spluggy-notification-bar' ); ?></h3>
		<p class="tn-big">
			<?php
			/* translators: 1: active bars, 2: total bars */
			printf( esc_html__( '%1$d active of %2$d', 'spluggy-notification-bar' ), (int) $counts['notification']['active'], (int) $counts['notification']['total'] );
			?>
		</p>
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=topnote-bars&type=notification' ) ); ?>"><?php esc_html_e( 'Manage bars', 'spluggy-notification-bar' ); ?></a>
	</div>
	<div class="tn-card">
		<h3><?php esc_html_e( 'Setup checklist', 'spluggy-notification-bar' ); ?></h3>
		<ul class="tn-check-list">
			<li class="<?php echo $topnote_total ? 'is-done' : ''; ?>"><?php esc_html_e( 'Create your first bar', 'spluggy-notification-bar' ); ?></li>
			<li class="<?php echo $topnote_has_enabled ? 'is-done' : ''; ?>"><?php esc_html_e( 'Publish it', 'spluggy-notification-bar' ); ?></li>
			<li class="<?php echo $viewed ? 'is-done' : ''; ?>"><?php esc_html_e( 'View it on your site', 'spluggy-notification-bar' ); ?>
				<?php if ( $topnote_first_bar_id && ! $viewed ) : ?>
					<a href="<?php echo esc_url( Topnote_Admin::preview_url( $topnote_first_bar_id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open', 'spluggy-notification-bar' ); ?></a>
				<?php endif; ?>
			</li>
		</ul>
		<?php if ( ! $topnote_total ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="topnote_demo">
				<?php wp_nonce_field( 'topnote_demo' ); ?>
				<button class="button" type="submit"><?php esc_html_e( 'Add a demo bar to explore', 'spluggy-notification-bar' ); ?></button>
			</form>
		<?php endif; ?>
	</div>
</div>

<div class="tn-card tn-recent">
	<div class="tn-card-head">
		<h3><?php esc_html_e( 'Recently edited', 'spluggy-notification-bar' ); ?></h3>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=topnote-bars' ) ); ?>"><?php esc_html_e( 'View all bars', 'spluggy-notification-bar' ); ?></a>
	</div>
	<?php if ( ! $topnote_total ) : ?>
		<p class="tn-empty"><?php esc_html_e( 'No bars yet. Create one to see it here.', 'spluggy-notification-bar' ); ?></p>
	<?php else : ?>
		<ul class="tn-recent-list">
			<?php foreach ( array_slice( $bars, 0, 5 ) as $topnote_b ) : ?>
				<li>
					<a href="<?php echo esc_url( Topnote_Admin::edit_url( $topnote_b['post']->ID ) ); ?>"><strong><?php echo esc_html( $topnote_b['c']['name'] ); ?></strong></a>
					<span class="tn-muted"><?php echo 'sticky' === $topnote_b['c']['type'] ? esc_html__( 'Sticky header', 'spluggy-notification-bar' ) : esc_html__( 'Notification bar', 'spluggy-notification-bar' ); ?></span>
					<span class="tn-badge tn-badge--<?php echo esc_attr( $topnote_b['status'] ); ?>"><?php echo esc_html( Topnote_Config::status_label( $topnote_b['status'] ) ); ?></span>
					<span class="tn-muted"><?php echo esc_html( sprintf( /* translators: %s: time difference */ __( '%s ago', 'spluggy-notification-bar' ), human_time_diff( get_post_modified_time( 'U', true, $topnote_b['post'] ) ) ) ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
</div>

<p class="tn-footer-help">
	<?php esc_html_e( 'Need a hand?', 'spluggy-notification-bar' ); ?>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=topnote-help' ) ); ?>"><?php esc_html_e( 'Troubleshooting and selector examples', 'spluggy-notification-bar' ); ?></a>
</p>
