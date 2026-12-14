<?php
defined( 'ABSPATH' ) || exit;
?>
<header class="tn-header">
	<div class="tn-brand">
		<img class="tn-logo" src="<?php echo esc_url( TOPNOTE_URL . 'assets/spluggy-logo.svg' ); ?>" width="34" height="34" alt="">
		<h1 class="tn-title"><?php esc_html_e( 'Spluggy', 'spluggy-notification-bar' ); ?></h1>
		<span class="tn-version">v<?php echo esc_html( TOPNOTE_VERSION ); ?></span>
	</div>
</header>
<hr class="wp-header-end">
