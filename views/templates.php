<?php
defined( 'ABSPATH' ) || exit;
/** @var array $templates */
?>
<p class="tn-lead"><?php esc_html_e( 'Templates are starting points. Pick one when you create a bar, then change anything you like.', 'spluggy-notification-bar' ); ?></p>
<h2 class="tn-h2"><?php esc_html_e( 'Notification bars', 'spluggy-notification-bar' ); ?></h2>
<div class="tn-tpl-grid">
	<?php foreach ( $templates as $topnote_slug => $topnote_t ) : if ( 'notification' !== $topnote_t['values']['type'] ) { continue; } ?>
		<div class="tn-tpl">
			<div class="tn-tpl-preview" data-tpl="<?php echo esc_attr( $topnote_slug ); ?>" aria-hidden="true"></div>
			<h3><?php echo esc_html( $topnote_t['name'] ); ?></h3>
			<p><?php echo esc_html( $topnote_t['desc'] ); ?></p>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=topnote-edit&type=notification&tpl=' . $topnote_slug ) ); ?>"><?php esc_html_e( 'Use this template', 'spluggy-notification-bar' ); ?></a>
		</div>
	<?php endforeach; ?>
</div>
<h2 class="tn-h2"><?php esc_html_e( 'Sticky header styles', 'spluggy-notification-bar' ); ?></h2>
<div class="tn-tpl-grid">
	<?php foreach ( $templates as $topnote_slug => $topnote_t ) : if ( 'sticky' !== $topnote_t['values']['type'] ) { continue; } ?>
		<div class="tn-tpl">
			<div class="tn-tpl-preview" data-tpl="<?php echo esc_attr( $topnote_slug ); ?>" aria-hidden="true"></div>
			<h3><?php echo esc_html( $topnote_t['name'] ); ?></h3>
			<p><?php echo esc_html( $topnote_t['desc'] ); ?></p>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=topnote-edit&type=sticky&tpl=' . $topnote_slug ) ); ?>"><?php esc_html_e( 'Use this style', 'spluggy-notification-bar' ); ?></a>
		</div>
	<?php endforeach; ?>
</div>
