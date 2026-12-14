<?php
defined( 'ABSPATH' ) || exit;
/** @var array $rows @var string $s @var string $type @var string $status @var array $conflicts */
?>
<div class="tn-toolbar">
	<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=topnote-edit' ) ); ?>"><?php esc_html_e( 'Create New Bar', 'spluggy-notification-bar' ); ?></a>
	<form method="get" class="tn-filters">
		<input type="hidden" name="page" value="topnote-bars">
		<label class="screen-reader-text" for="tn-s"><?php esc_html_e( 'Search bars', 'spluggy-notification-bar' ); ?></label>
		<input type="search" id="tn-s" name="s" value="<?php echo esc_attr( $s ); ?>" placeholder="<?php esc_attr_e( 'Search bars', 'spluggy-notification-bar' ); ?>">
		<label class="screen-reader-text" for="tn-type"><?php esc_html_e( 'Filter by type', 'spluggy-notification-bar' ); ?></label>
		<select id="tn-type" name="type">
			<option value=""><?php esc_html_e( 'All types', 'spluggy-notification-bar' ); ?></option>
			<option value="notification" <?php selected( $type, 'notification' ); ?>><?php esc_html_e( 'Notification bar', 'spluggy-notification-bar' ); ?></option>
			<option value="sticky" <?php selected( $type, 'sticky' ); ?>><?php esc_html_e( 'Sticky header', 'spluggy-notification-bar' ); ?></option>
		</select>
		<label class="screen-reader-text" for="tn-status"><?php esc_html_e( 'Filter by status', 'spluggy-notification-bar' ); ?></label>
		<select id="tn-status" name="status">
			<option value=""><?php esc_html_e( 'All statuses', 'spluggy-notification-bar' ); ?></option>
			<?php foreach ( array( 'active', 'scheduled', 'expired', 'disabled' ) as $topnote_st ) : ?>
				<option value="<?php echo esc_attr( $topnote_st ); ?>" <?php selected( $status, $topnote_st ); ?>><?php echo esc_html( Topnote_Config::status_label( $topnote_st ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<button class="button" type="submit"><?php esc_html_e( 'Filter', 'spluggy-notification-bar' ); ?></button>
	</form>
</div>

<?php foreach ( $conflicts as $topnote_item ) : ?>
	<div class="notice notice-warning inline"><p><strong><?php esc_html_e( 'Possible conflict:', 'spluggy-notification-bar' ); ?></strong> <?php echo esc_html( $topnote_item['msg'] ); ?></p></div>
<?php endforeach; ?>

<?php if ( ! $rows ) : ?>
	<div class="tn-card tn-empty-card">
		<h3><?php esc_html_e( 'No bars found', 'spluggy-notification-bar' ); ?></h3>
		<p><?php esc_html_e( 'Create a bar to get started, or clear your filters.', 'spluggy-notification-bar' ); ?></p>
	</div>
<?php else : ?>
	<div class="tn-table-wrap">
	<table class="widefat striped tn-table">
		<thead><tr>
			<th scope="col"><?php esc_html_e( 'Name', 'spluggy-notification-bar' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Type', 'spluggy-notification-bar' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Status', 'spluggy-notification-bar' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Position', 'spluggy-notification-bar' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Last modified', 'spluggy-notification-bar' ); ?></th>
			<th scope="col"><?php esc_html_e( 'Actions', 'spluggy-notification-bar' ); ?></th>
		</tr></thead>
		<tbody>
		<?php foreach ( $rows as $topnote_r ) : $topnote_c = $topnote_r['c']; $id = $topnote_r['post']->ID; ?>
			<tr>
				<td><a href="<?php echo esc_url( Topnote_Admin::edit_url( $id ) ); ?>"><strong><?php echo esc_html( $topnote_c['name'] ); ?></strong></a></td>
				<td><?php echo 'sticky' === $topnote_c['type'] ? esc_html__( 'Sticky header', 'spluggy-notification-bar' ) : esc_html__( 'Notification bar', 'spluggy-notification-bar' ); ?></td>
				<td><span class="tn-badge tn-badge--<?php echo esc_attr( $topnote_r['status'] ); ?>"><?php echo esc_html( Topnote_Config::status_label( $topnote_r['status'] ) ); ?></span></td>
				<td>
					<?php
					if ( 'sticky' === $topnote_c['type'] ) {
						echo '<code>' . esc_html( $topnote_c['st_selector'] ) . '</code>';
					} else {
						echo esc_html( ( 'top' === $topnote_c['pos'] ? __( 'Top', 'spluggy-notification-bar' ) : __( 'Bottom', 'spluggy-notification-bar' ) ) . ' · ' . ( 'fixed' === $topnote_c['pos_mode'] ? __( 'Fixed', 'spluggy-notification-bar' ) : __( 'Scrolls with page', 'spluggy-notification-bar' ) ) );
					}
					?>
				</td>
				<td><?php echo esc_html( get_the_modified_date( '', $topnote_r['post'] ) ); ?></td>
				<td class="tn-actions">
					<a href="<?php echo esc_url( Topnote_Admin::edit_url( $id ) ); ?>"><?php esc_html_e( 'Edit', 'spluggy-notification-bar' ); ?></a>
					<a href="<?php echo esc_url( Topnote_Admin::preview_url( $id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview', 'spluggy-notification-bar' ); ?></a>
					<a href="<?php echo esc_url( Topnote_Admin::action_url( 'duplicate', $id ) ); ?>"><?php esc_html_e( 'Duplicate', 'spluggy-notification-bar' ); ?></a>
					<a href="<?php echo esc_url( Topnote_Admin::action_url( 'toggle', $id ) ); ?>"><?php echo $topnote_c['enabled'] ? esc_html__( 'Disable', 'spluggy-notification-bar' ) : esc_html__( 'Enable', 'spluggy-notification-bar' ); ?></a>
					<a class="tn-danger" data-confirm="<?php esc_attr_e( 'Delete this bar? This cannot be undone.', 'spluggy-notification-bar' ); ?>" href="<?php echo esc_url( Topnote_Admin::action_url( 'delete', $id ) ); ?>"><?php esc_html_e( 'Delete', 'spluggy-notification-bar' ); ?></a>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	</div>
<?php endif; ?>
