<?php
defined( 'ABSPATH' ) || exit;
/** @var array $s */
?>
<div class="tn-grid tn-grid--2">
	<form class="tn-card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h3><?php esc_html_e( 'General settings', 'spluggy-notification-bar' ); ?></h3>
		<input type="hidden" name="action" value="topnote_save_settings">
		<?php wp_nonce_field( 'topnote_save_settings' ); ?>
		<div class="tn-field">
			<label class="tn-label" for="s-bp-tablet"><?php esc_html_e( 'Tablet breakpoint (largest tablet width)', 'spluggy-notification-bar' ); ?></label>
			<input id="s-bp-tablet" type="number" class="small-text" name="s[bp_tablet]" min="481" max="1920" value="<?php echo esc_attr( $s['bp_tablet'] ); ?>"> px
		</div>
		<div class="tn-field">
			<label class="tn-label" for="s-bp-mobile"><?php esc_html_e( 'Mobile breakpoint (largest phone width)', 'spluggy-notification-bar' ); ?></label>
			<input id="s-bp-mobile" type="number" class="small-text" name="s[bp_mobile]" min="320" max="1200" value="<?php echo esc_attr( $s['bp_mobile'] ); ?>"> px
			<p class="tn-help"><?php esc_html_e( 'Screens at or below the mobile width count as mobile; screens up to the tablet width count as tablet; larger screens count as desktop.', 'spluggy-notification-bar' ); ?></p>
		</div>
		<div class="tn-field">
			<label class="tn-check"><input type="checkbox" name="s[delete_data]" value="1" <?php checked( $s['delete_data'] ); ?>> <span><?php esc_html_e( 'Delete all Spluggy data when the plugin is deleted', 'spluggy-notification-bar' ); ?></span></label>
			<p class="tn-help"><?php esc_html_e( 'Off by default, so your bars survive reinstalling the plugin.', 'spluggy-notification-bar' ); ?></p>
		</div>
		<button class="button button-primary" type="submit"><?php esc_html_e( 'Save settings', 'spluggy-notification-bar' ); ?></button>
	</form>

	<div class="tn-card">
		<h3><?php esc_html_e( 'Export and import', 'spluggy-notification-bar' ); ?></h3>
		<p><?php esc_html_e( 'Move your bars to another site. Imported bars start disabled so nothing goes live by accident.', 'spluggy-notification-bar' ); ?></p>
		<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=topnote_export' ), 'topnote_export' ) ); ?>"><?php esc_html_e( 'Download export file', 'spluggy-notification-bar' ); ?></a></p>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="topnote_import">
			<?php wp_nonce_field( 'topnote_import' ); ?>
			<label class="tn-label" for="tn-import"><?php esc_html_e( 'Import file (.json)', 'spluggy-notification-bar' ); ?></label>
			<input id="tn-import" type="file" name="import_file" accept="application/json,.json" required>
			<p><button class="button" type="submit"><?php esc_html_e( 'Import bars', 'spluggy-notification-bar' ); ?></button></p>
		</form>
	</div>

	<div class="tn-card tn-card--danger">
		<h3><?php esc_html_e( 'Reset', 'spluggy-notification-bar' ); ?></h3>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="<?php esc_attr_e( 'Reset settings to their defaults?', 'spluggy-notification-bar' ); ?>">
			<input type="hidden" name="action" value="topnote_reset"><input type="hidden" name="what" value="settings">
			<?php wp_nonce_field( 'topnote_reset' ); ?>
			<button class="button" type="submit"><?php esc_html_e( 'Reset settings', 'spluggy-notification-bar' ); ?></button>
		</form>
		<p></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-confirm="<?php esc_attr_e( 'Delete ALL bars? This cannot be undone.', 'spluggy-notification-bar' ); ?>">
			<input type="hidden" name="action" value="topnote_reset"><input type="hidden" name="what" value="bars">
			<?php wp_nonce_field( 'topnote_reset' ); ?>
			<button class="button tn-danger-btn" type="submit"><?php esc_html_e( 'Delete all bars', 'spluggy-notification-bar' ); ?></button>
		</form>
	</div>

	<div class="tn-card">
		<h3><?php esc_html_e( 'Privacy', 'spluggy-notification-bar' ); ?></h3>
		<p><?php esc_html_e( 'Spluggy does not send data anywhere, loads no external fonts or scripts and sets no cookies. If you choose to remember a closed bar, a small flag (the bar ID and a timestamp) is stored in the visitor’s own browser storage. It never contains personal information.', 'spluggy-notification-bar' ); ?></p>
	</div>
</div>
