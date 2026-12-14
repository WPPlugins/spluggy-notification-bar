<?php
defined( 'ABSPATH' ) || exit;
$topnote_theme   = wp_get_theme();
$topnote_caches  = array();
if ( defined( 'WP_CACHE' ) && WP_CACHE ) { $topnote_caches[] = 'WP_CACHE'; }
if ( function_exists( 'rocket_clean_domain' ) ) { $topnote_caches[] = 'WP Rocket'; }
if ( defined( 'LSCWP_V' ) ) { $topnote_caches[] = 'LiteSpeed Cache'; }
if ( function_exists( 'w3tc_flush_all' ) ) { $topnote_caches[] = 'W3 Total Cache'; }
if ( function_exists( 'wp_cache_clean_cache' ) ) { $topnote_caches[] = 'WP Super Cache'; }
if ( class_exists( 'WpFastestCache' ) ) { $topnote_caches[] = 'WP Fastest Cache'; }
$topnote_enabled = 0;
$topnote_sticky_selectors = array();
foreach ( Topnote_Config::all_posts() as $topnote_p ) {
	$topnote_c = Topnote_Config::get( $topnote_p->ID );
	if ( in_array( Topnote_Config::status( $topnote_c ), array( 'active', 'scheduled' ), true ) ) {
		$topnote_enabled++;
		if ( 'sticky' === $topnote_c['type'] ) {
			$topnote_sticky_selectors[ $topnote_p->ID ] = $topnote_c['st_selector'];
		}
	}
}
?>
<div class="tn-grid tn-grid--2">
	<div class="tn-card">
		<h3><?php esc_html_e( 'My sticky header does not work', 'spluggy-notification-bar' ); ?></h3>
		<ol class="tn-steps-list">
			<li><?php esc_html_e( 'Open your site in a new tab, right-click your header or menu and choose Inspect.', 'spluggy-notification-bar' ); ?></li>
			<li><?php esc_html_e( 'Look for the element that wraps the whole header. It usually has an id (use # in front) or a class (use . in front).', 'spluggy-notification-bar' ); ?></li>
			<li><?php esc_html_e( 'Paste that selector into the Sticky Header editor and use “Test on my homepage”.', 'spluggy-notification-bar' ); ?></li>
			<li><?php esc_html_e( 'If the header jumps or looks wrong, choose a bigger wrapper (for example the whole header instead of just the menu).', 'spluggy-notification-bar' ); ?></li>
			<li><?php esc_html_e( 'Clear your cache plugin and your browser cache, then reload.', 'spluggy-notification-bar' ); ?></li>
		</ol>
		<h4><?php esc_html_e( 'Common selectors', 'spluggy-notification-bar' ); ?></h4>
		<table class="widefat striped tn-mini">
			<tbody>
				<tr><td><?php esc_html_e( 'Block themes (Twenty Twenty-Four and newer)', 'spluggy-notification-bar' ); ?></td><td><code>header.wp-block-template-part</code></td></tr>
				<tr><td>Astra</td><td><code>#masthead</code></td></tr>
				<tr><td>GeneratePress</td><td><code>#site-navigation</code> / <code>.site-header</code></td></tr>
				<tr><td>OceanWP</td><td><code>#site-header</code></td></tr>
				<tr><td>Storefront</td><td><code>.site-header</code></td></tr>
				<tr><td>Elementor Theme Builder</td><td><code>.elementor-location-header</code></td></tr>
			</tbody>
		</table>
		<p class="tn-help"><?php esc_html_e( 'Themes change over time. Treat these as starting points and confirm with the test button.', 'spluggy-notification-bar' ); ?></p>
	</div>

	<div class="tn-card">
		<h3><?php esc_html_e( 'Diagnostics', 'spluggy-notification-bar' ); ?></h3>
		<table class="widefat striped tn-mini"><tbody>
			<tr><td><?php esc_html_e( 'Spluggy', 'spluggy-notification-bar' ); ?></td><td><?php echo esc_html( TOPNOTE_VERSION ); ?></td></tr>
			<tr><td>WordPress</td><td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td></tr>
			<tr><td>PHP</td><td><?php echo esc_html( PHP_VERSION ); ?></td></tr>
			<tr><td><?php esc_html_e( 'Theme', 'spluggy-notification-bar' ); ?></td><td><?php echo esc_html( $topnote_theme->get( 'Name' ) . ' ' . $topnote_theme->get( 'Version' ) ); ?> (<?php echo wp_is_block_theme() ? esc_html__( 'block theme', 'spluggy-notification-bar' ) : esc_html__( 'classic theme', 'spluggy-notification-bar' ); ?>)</td></tr>
			<tr><td><?php esc_html_e( 'Time zone', 'spluggy-notification-bar' ); ?></td><td><?php echo esc_html( wp_timezone_string() ); ?></td></tr>
			<tr><td><?php esc_html_e( 'Caching detected', 'spluggy-notification-bar' ); ?></td><td><?php echo $topnote_caches ? esc_html( implode( ', ', $topnote_caches ) ) : esc_html__( 'None detected', 'spluggy-notification-bar' ); ?></td></tr>
			<tr><td><?php esc_html_e( 'Live bars', 'spluggy-notification-bar' ); ?></td><td><?php echo (int) $topnote_enabled; ?></td></tr>
		</tbody></table>
		<?php if ( $topnote_caches ) : ?>
			<p class="tn-help"><?php esc_html_e( 'A page cache can show an old copy of a page. After changing a bar, clear the cache. Rules based on logged-in state or user role depend on your cache treating those visitors separately.', 'spluggy-notification-bar' ); ?></p>
		<?php endif; ?>
		<?php if ( $topnote_sticky_selectors ) : ?>
			<h4><?php esc_html_e( 'Selector check', 'spluggy-notification-bar' ); ?></h4>
			<?php foreach ( $topnote_sticky_selectors as $id => $topnote_sel ) : ?>
				<p><code><?php echo esc_html( $topnote_sel ); ?></code> <button type="button" class="button button-small" data-tn-test-selector="<?php echo esc_attr( $topnote_sel ); ?>"><?php esc_html_e( 'Test on my homepage', 'spluggy-notification-bar' ); ?></button> <span class="tn-test-result" aria-live="polite"></span></p>
			<?php endforeach; ?>
		<?php endif; ?>
	</div>

	<div class="tn-card">
		<h3><?php esc_html_e( 'My bar does not appear', 'spluggy-notification-bar' ); ?></h3>
		<ul class="tn-bullets">
			<li><?php esc_html_e( 'Check its status in All Bars. It must be Active, not Disabled, Scheduled or Expired.', 'spluggy-notification-bar' ); ?></li>
			<li><?php esc_html_e( 'Use Preview on the All Bars list. If the bar shows there but not normally, a display rule, device setting or “remember closed” setting is hiding it.', 'spluggy-notification-bar' ); ?></li>
			<li><?php esc_html_e( 'Your theme must call wp_footer(). Almost all themes do. Bars at the top use wp_body_open() when available and are moved to the top automatically otherwise.', 'spluggy-notification-bar' ); ?></li>
			<li><?php esc_html_e( 'Clear the cache and try a private browser window (closing a bar can be remembered).', 'spluggy-notification-bar' ); ?></li>
		</ul>
	</div>

	<div class="tn-card">
		<h3><?php esc_html_e( 'How display rules combine', 'spluggy-notification-bar' ); ?></h3>
		<ul class="tn-bullets">
			<li><?php esc_html_e( 'Under “Show on”, the places you choose (homepage, selected pages, post types, URL paths) are combined with OR: matching any one is enough.', 'spluggy-notification-bar' ); ?></li>
			<li><?php esc_html_e( 'Exclusions always win: if a page matches an exclusion, the bar is hidden there.', 'spluggy-notification-bar' ); ?></li>
			<li><?php esc_html_e( 'Visitor rules (logged-in state and roles) are combined with the location using AND: both must be true.', 'spluggy-notification-bar' ); ?></li>
		</ul>
	</div>
</div>
