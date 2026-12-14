<?php
defined( 'ABSPATH' ) || exit;
/** @var int $id @var array $c @var string $mode @var int $start */
$topnote_f        = new Topnote_Fields( $c );
$topnote_wizard   = 'wizard' === $mode;
$topnote_roles    = array();
foreach ( wp_roles()->roles as $topnote_slug => $topnote_r ) {
	$topnote_roles[ $topnote_slug ] = translate_user_role( $topnote_r['name'] );
}
$topnote_ptypes = array();
foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $topnote_slug => $topnote_o ) {
	if ( 'attachment' !== $topnote_slug ) {
		$topnote_ptypes[ $topnote_slug ] = $topnote_o->labels->singular_name;
	}
}
$topnote_steps = array(
	1 => __( 'Type', 'spluggy-notification-bar' ),
	2 => __( 'Template', 'spluggy-notification-bar' ),
	3 => __( 'Content', 'spluggy-notification-bar' ),
	4 => __( 'Design', 'spluggy-notification-bar' ),
	5 => __( 'Display', 'spluggy-notification-bar' ),
	6 => __( 'Publish', 'spluggy-notification-bar' ),
);
$topnote_tpls = Topnote_Config::templates();
?>
<form id="tn-form" class="tn-editor" data-mode="<?php echo esc_attr( $mode ); ?>" data-bar-id="<?php echo (int) $id; ?>" data-start="<?php echo (int) $start; ?>" data-tz="<?php echo esc_attr( wp_timezone_string() ); ?>" onsubmit="return false;">
	<input type="hidden" name="cfg[type]" data-key="type" value="<?php echo esc_attr( $c['type'] ); ?>">
	<input type="hidden" name="cfg[template]" data-key="template" value="<?php echo esc_attr( $c['template'] ); ?>">

	<div class="tn-editor-bar">
		<div class="tn-name">
			<label class="screen-reader-text" for="tn-f-name"><?php esc_html_e( 'Bar name', 'spluggy-notification-bar' ); ?></label>
			<input type="text" id="tn-f-name" name="cfg[name]" data-key="name" value="<?php echo esc_attr( $c['name'] ); ?>" maxlength="120" placeholder="<?php esc_attr_e( 'Name this bar (only you see this)', 'spluggy-notification-bar' ); ?>">
		</div>
		<div class="tn-editor-actions">
			<span class="tn-badge tn-badge--<?php echo esc_attr( $id ? Topnote_Config::status( $c ) : 'disabled' ); ?>" id="tn-status"><?php echo esc_html( $id ? Topnote_Config::status_label( Topnote_Config::status( $c ) ) : __( 'Not saved yet', 'spluggy-notification-bar' ) ); ?></span>
			<?php if ( ! $topnote_wizard ) : ?>
				<label class="tn-switch"><input type="checkbox" name="cfg[enabled]" data-key="enabled" value="1" <?php checked( $c['enabled'] ); ?>> <span><?php esc_html_e( 'Enabled', 'spluggy-notification-bar' ); ?></span></label>
			<?php else : ?>
				<input type="hidden" name="cfg[enabled]" data-key="enabled" value="0">
			<?php endif; ?>
			<a class="button" id="tn-view-site" href="<?php echo $id ? esc_url( Topnote_Admin::preview_url( $id ) ) : '#'; ?>" target="_blank" rel="noopener" <?php echo $id ? '' : 'hidden'; ?>><?php esc_html_e( 'View on site', 'spluggy-notification-bar' ); ?></a>
			<?php if ( ! $topnote_wizard ) : ?>
				<button type="button" class="button button-primary" id="tn-save"><?php esc_html_e( 'Save changes', 'spluggy-notification-bar' ); ?></button>
			<?php endif; ?>
		</div>
	</div>
	<div id="tn-notices" role="status" aria-live="polite"></div>

	<?php if ( $topnote_wizard ) : ?>
		<ol class="tn-steps" id="tn-steps">
			<?php foreach ( $topnote_steps as $topnote_n => $topnote_label ) : ?>
				<li data-step="<?php echo (int) $topnote_n; ?>"><button type="button" class="tn-step-btn" data-goto="<?php echo (int) $topnote_n; ?>"><span class="tn-step-num"><?php echo (int) $topnote_n; ?></span> <?php echo esc_html( $topnote_label ); ?></button></li>
			<?php endforeach; ?>
		</ol>
	<?php endif; ?>

	<div class="tn-layout">
		<div class="tn-settings">

			<!-- Step 1: Type -->
			<section class="tn-panel tn-panel--static" data-step="1" data-mode="wizard" data-panel="type">
				<h2><?php esc_html_e( 'What would you like to create?', 'spluggy-notification-bar' ); ?></h2>
				<div class="tn-choice-grid">
					<button type="button" class="tn-choice" data-type="notification"><strong><?php esc_html_e( 'Notification bar', 'spluggy-notification-bar' ); ?></strong><span><?php esc_html_e( 'An announcement, offer or notice shown at the top or bottom of your site.', 'spluggy-notification-bar' ); ?></span></button>
					<button type="button" class="tn-choice" data-type="sticky"><strong><?php esc_html_e( 'Sticky header', 'spluggy-notification-bar' ); ?></strong><span><?php esc_html_e( 'Keep your existing header or menu visible while visitors scroll.', 'spluggy-notification-bar' ); ?></span></button>
				</div>
			</section>

			<!-- Step 2: Template -->
			<section class="tn-panel tn-panel--static" data-step="2" data-panel="template">
				<h2><?php echo $topnote_wizard ? esc_html__( 'Choose a starting point', 'spluggy-notification-bar' ) : esc_html__( 'Start from a template', 'spluggy-notification-bar' ); ?></h2>
				<p class="tn-help"><?php esc_html_e( 'You can change everything afterwards.', 'spluggy-notification-bar' ); ?></p>
				<div class="tn-tpl-grid tn-tpl-grid--sm">
					<?php foreach ( $topnote_tpls as $topnote_slug => $topnote_t ) : ?>
						<button type="button" class="tn-tpl-card" data-template="<?php echo esc_attr( $topnote_slug ); ?>" data-types="<?php echo esc_attr( $topnote_t['values']['type'] ); ?>">
							<span class="tn-tpl-preview" data-tpl="<?php echo esc_attr( $topnote_slug ); ?>" aria-hidden="true"></span>
							<strong><?php echo esc_html( $topnote_t['name'] ); ?></strong>
							<span class="tn-muted"><?php echo esc_html( $topnote_t['desc'] ); ?></span>
						</button>
					<?php endforeach; ?>
				</div>
			</section>

			<!-- Step 3: Sticky element -->
			<details class="tn-panel" data-step="3" data-types="sticky" data-panel="element" open>
				<summary><?php esc_html_e( 'Which element should stick?', 'spluggy-notification-bar' ); ?></summary>
				<div class="tn-panel-body">
					<?php $topnote_f->text( 'st_selector', __( 'CSS selector', 'spluggy-notification-bar' ), array( 'ph' => '#masthead', 'dir' => 'ltr', 'help' => __( 'The id (#header) or class (.site-header) of the header or menu. Not sure? Use “Detect”.', 'spluggy-notification-bar' ) ) ); ?>
					<p class="tn-inline-actions">
						<button type="button" class="button" id="tn-detect"><?php esc_html_e( 'Detect on my homepage', 'spluggy-notification-bar' ); ?></button>
						<button type="button" class="button" id="tn-test-sel"><?php esc_html_e( 'Test this selector', 'spluggy-notification-bar' ); ?></button>
						<span id="tn-detect-msg" aria-live="polite" class="tn-muted"></span>
					</p>
					<div class="tn-field" id="tn-detect-wrap" hidden>
						<label class="tn-label" for="tn-detect-select"><?php esc_html_e( 'Detected elements', 'spluggy-notification-bar' ); ?></label>
						<select id="tn-detect-select"></select>
					</div>
					<?php $topnote_f->number( 'st_distance', __( 'Become sticky after scrolling', 'spluggy-notification-bar' ), 0, 5000, array( 'suffix' => 'px', 'help' => __( '0 means as soon as the header would scroll out of view.', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->check( 'st_hide_on_scroll', __( 'Hide when scrolling down, show when scrolling up', 'spluggy-notification-bar' ) ); ?>
					<p class="tn-help"><?php esc_html_e( 'Troubleshooting: see Help & Troubleshooting for selector examples for popular themes.', 'spluggy-notification-bar' ); ?></p>
				</div>
			</details>

			<!-- Step 3: Notification content -->
			<details class="tn-panel" data-step="3" data-types="notification" data-panel="content" open>
				<summary><?php esc_html_e( 'Content', 'spluggy-notification-bar' ); ?></summary>
				<div class="tn-panel-body">
					<div class="tn-field">
						<label class="tn-label" for="tn-f-message"><?php esc_html_e( 'Message', 'spluggy-notification-bar' ); ?></label>
						<div class="tn-toolbar-mini" role="toolbar" aria-label="<?php esc_attr_e( 'Text formatting', 'spluggy-notification-bar' ); ?>">
							<button type="button" class="button button-small" data-fmt="strong"><b>B</b><span class="screen-reader-text"><?php esc_html_e( 'Bold', 'spluggy-notification-bar' ); ?></span></button>
							<button type="button" class="button button-small" data-fmt="em"><i>I</i><span class="screen-reader-text"><?php esc_html_e( 'Italic', 'spluggy-notification-bar' ); ?></span></button>
							<button type="button" class="button button-small" data-fmt="a"><?php esc_html_e( 'Link', 'spluggy-notification-bar' ); ?></button>
							<?php foreach ( array( '🎉', '🔥', '⭐', '🎁', '🚚', '📣', '⏰', '💚' ) as $topnote_e ) : ?>
								<button type="button" class="button button-small tn-emoji-btn" data-emoji="<?php echo esc_attr( $topnote_e ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: emoji */ __( 'Insert %s', 'spluggy-notification-bar' ), $topnote_e ) ); ?>"><?php echo esc_html( $topnote_e ); ?></button>
							<?php endforeach; ?>
						</div>
						<textarea id="tn-f-message" class="large-text" rows="3" name="cfg[message]" data-key="message" aria-describedby="tn-h-message"><?php echo esc_textarea( $c['message'] ); ?></textarea>
						<p class="tn-help" id="tn-h-message"><?php esc_html_e( 'Allowed formatting: bold, italic, underline, links and line breaks. Emoji work too.', 'spluggy-notification-bar' ); ?></p>
					</div>
					<fieldset class="tn-field">
						<legend class="tn-label"><?php esc_html_e( 'Icon', 'spluggy-notification-bar' ); ?></legend>
						<div class="tn-icon-grid">
							<?php foreach ( Topnote_Config::icon_labels() as $topnote_slug => $topnote_label ) : ?>
								<label class="tn-icon-opt">
									<input type="radio" name="cfg[icon]" data-key="icon" value="<?php echo esc_attr( $topnote_slug ); ?>" <?php checked( $c['icon'], $topnote_slug ); ?>>
									<span title="<?php echo esc_attr( $topnote_label ); ?>"><?php echo 'none' === $topnote_slug ? '∅' : Topnote_Config::icon_svg( $topnote_slug ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span class="screen-reader-text"><?php echo esc_html( $topnote_label ); ?></span></span>
								</label>
							<?php endforeach; ?>
						</div>
					</fieldset>
					<?php $topnote_f->text( 'btn_text', __( 'Button label', 'spluggy-notification-bar' ), array( 'ph' => __( 'Shop now', 'spluggy-notification-bar' ), 'help' => __( 'Leave empty for no button.', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->text( 'btn_url', __( 'Button link', 'spluggy-notification-bar' ), array( 'type' => 'url', 'ph' => 'https://', 'dir' => 'ltr' ) ); ?>
					<?php $topnote_f->check( 'btn_newtab', __( 'Open the button link in a new tab', 'spluggy-notification-bar' ) ); ?>
					<?php $topnote_f->text( 'link_text', __( 'Secondary link text (optional)', 'spluggy-notification-bar' ), array( 'ph' => __( 'Learn more', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->text( 'link_url', __( 'Secondary link address', 'spluggy-notification-bar' ), array( 'type' => 'url', 'ph' => 'https://', 'dir' => 'ltr' ) ); ?>
					<details class="tn-sub">
						<summary><?php esc_html_e( 'Coupon, countdown and rotating messages', 'spluggy-notification-bar' ); ?></summary>
						<?php $topnote_f->text( 'coupon_code', __( 'Coupon code', 'spluggy-notification-bar' ), array( 'ph' => 'WELCOME20', 'dir' => 'ltr', 'help' => __( 'Shows a button that copies the code. Letters, numbers, - and _ only.', 'spluggy-notification-bar' ) ) ); ?>
						<?php $topnote_f->text( 'coupon_label', __( 'Coupon button hint', 'spluggy-notification-bar' ) ); ?>
						<?php $topnote_f->check( 'countdown_on', __( 'Show a countdown', 'spluggy-notification-bar' ) ); ?>
						<?php $topnote_f->text( 'countdown_end', __( 'Countdown ends', 'spluggy-notification-bar' ), array( 'type' => 'datetime-local', 'if' => 'countdown_on', 'help' => sprintf( /* translators: %s: time zone */ __( 'In your site’s time zone (%s).', 'spluggy-notification-bar' ), wp_timezone_string() ) ) ); ?>
						<?php $topnote_f->text( 'countdown_label', __( 'Countdown label', 'spluggy-notification-bar' ), array( 'if' => 'countdown_on' ) ); ?>
						<?php $topnote_f->select( 'countdown_action', __( 'When the countdown ends', 'spluggy-notification-bar' ), array( 'hide_countdown' => __( 'Hide only the countdown', 'spluggy-notification-bar' ), 'hide_bar' => __( 'Hide the whole bar', 'spluggy-notification-bar' ) ), array( 'if' => 'countdown_on' ) ); ?>
						<?php $topnote_f->textarea( 'extra_messages', __( 'More messages to rotate (one per line)', 'spluggy-notification-bar' ), array( 'rows' => 3, 'help' => __( 'Optional. Visitors see one message at a time, rotating automatically. Pauses on hover and focus.', 'spluggy-notification-bar' ) ) ); ?>
						<?php $topnote_f->number( 'rotate_secs', __( 'Seconds per message', 'spluggy-notification-bar' ), 3, 60, array( 'if' => 'extra_messages' ) ); ?>
					</details>
				</div>
			</details>

			<!-- Step 4: Notification design -->
			<details class="tn-panel" data-step="4" data-types="notification" data-panel="design">
				<summary><?php esc_html_e( 'Design', 'spluggy-notification-bar' ); ?></summary>
				<div class="tn-panel-body tn-cols">
					<?php $topnote_f->color( 'bg_color', __( 'Background', 'spluggy-notification-bar' ) ); ?>
					<?php $topnote_f->check( 'use_gradient', __( 'Use a gradient', 'spluggy-notification-bar' ) ); ?>
					<?php $topnote_f->color( 'bg_color2', __( 'Gradient end color', 'spluggy-notification-bar' ), array( 'if' => 'use_gradient' ) ); ?>
					<?php $topnote_f->color( 'text_color', __( 'Text color', 'spluggy-notification-bar' ) ); ?>
					<?php $topnote_f->color( 'btn_bg', __( 'Button background', 'spluggy-notification-bar' ) ); ?>
					<?php $topnote_f->color( 'btn_text_color', __( 'Button text', 'spluggy-notification-bar' ) ); ?>
					<?php $topnote_f->number( 'btn_radius', __( 'Button corner radius', 'spluggy-notification-bar' ), 0, 50, array( 'suffix' => 'px' ) ); ?>
					<?php $topnote_f->check( 'btn_animate', __( 'Gently pulse the button', 'spluggy-notification-bar' ), array( 'help' => __( 'Turned off automatically for visitors who prefer reduced motion.', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->number( 'font_size', __( 'Font size', 'spluggy-notification-bar' ), 10, 32, array( 'suffix' => 'px' ) ); ?>
					<?php $topnote_f->select( 'font_weight', __( 'Font weight', 'spluggy-notification-bar' ), array( '400' => __( 'Regular', 'spluggy-notification-bar' ), '500' => __( 'Medium', 'spluggy-notification-bar' ), '600' => __( 'Semi-bold', 'spluggy-notification-bar' ), '700' => __( 'Bold', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->select( 'text_align', __( 'Alignment', 'spluggy-notification-bar' ), array( 'left' => __( 'Left', 'spluggy-notification-bar' ), 'center' => __( 'Center', 'spluggy-notification-bar' ), 'right' => __( 'Right', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->number( 'padding_y', __( 'Vertical padding', 'spluggy-notification-bar' ), 0, 60, array( 'suffix' => 'px' ) ); ?>
					<?php $topnote_f->number( 'max_width', __( 'Content max width', 'spluggy-notification-bar' ), 0, 2400, array( 'suffix' => 'px', 'help' => __( '0 = full width.', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->number( 'border_width', __( 'Border thickness', 'spluggy-notification-bar' ), 0, 10, array( 'suffix' => 'px' ) ); ?>
					<?php $topnote_f->color( 'border_color', __( 'Border color', 'spluggy-notification-bar' ), array( 'if' => 'border_width' ) ); ?>
					<?php $topnote_f->check( 'shadow', __( 'Add a soft shadow', 'spluggy-notification-bar' ) ); ?>
					<div class="tn-field">
						<span class="tn-label"><?php esc_html_e( 'Background image (optional)', 'spluggy-notification-bar' ); ?></span>
						<input type="url" id="tn-f-bg_image" name="cfg[bg_image]" data-key="bg_image" class="regular-text" value="<?php echo esc_attr( $c['bg_image'] ); ?>" placeholder="https://" dir="ltr">
						<button type="button" class="button" id="tn-pick-image"><?php esc_html_e( 'Choose from media library', 'spluggy-notification-bar' ); ?></button>
						<p class="tn-help"><?php esc_html_e( 'Use a small, compressed image. It sits behind the color or gradient.', 'spluggy-notification-bar' ); ?></p>
					</div>
				</div>
			</details>

			<!-- Step 4: Sticky design -->
			<details class="tn-panel" data-step="4" data-types="sticky" data-panel="stdesign">
				<summary><?php esc_html_e( 'Appearance when sticky', 'spluggy-notification-bar' ); ?></summary>
				<div class="tn-panel-body tn-cols">
					<?php $topnote_f->check( 'st_colors', __( 'Change colors while sticky', 'spluggy-notification-bar' ), array( 'help' => __( 'Off keeps your theme’s own colors.', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->color( 'st_bg', __( 'Background', 'spluggy-notification-bar' ), array( 'if' => 'st_colors' ) ); ?>
					<?php $topnote_f->number( 'st_opacity', __( 'Background opacity', 'spluggy-notification-bar' ), 0, 100, array( 'suffix' => '%', 'if' => 'st_colors' ) ); ?>
					<?php $topnote_f->color( 'st_text', __( 'Text color', 'spluggy-notification-bar' ), array( 'if' => 'st_colors' ) ); ?>
					<?php $topnote_f->color( 'st_link', __( 'Menu link color', 'spluggy-notification-bar' ), array( 'if' => 'st_colors' ) ); ?>
					<?php $topnote_f->select( 'st_transition', __( 'Entrance effect', 'spluggy-notification-bar' ), array( 'none' => __( 'None', 'spluggy-notification-bar' ), 'fade' => __( 'Fade', 'spluggy-notification-bar' ), 'slide' => __( 'Slide down', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->number( 'st_duration', __( 'Transition length', 'spluggy-notification-bar' ), 0, 2000, array( 'suffix' => 'ms', 'if' => 'st_transition!=none' ) ); ?>
				</div>
			</details>

			<!-- Step 5: Position & behavior -->
			<details class="tn-panel" data-step="5" data-types="notification" data-panel="behavior">
				<summary><?php esc_html_e( 'Position and behavior', 'spluggy-notification-bar' ); ?></summary>
				<div class="tn-panel-body tn-cols">
					<?php $topnote_f->select( 'pos', __( 'Position', 'spluggy-notification-bar' ), array( 'top' => __( 'Top of the page', 'spluggy-notification-bar' ), 'bottom' => __( 'Bottom of the page', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->select( 'pos_mode', __( 'Scrolling', 'spluggy-notification-bar' ), array( 'fixed' => __( 'Stay visible while scrolling', 'spluggy-notification-bar' ), 'static' => __( 'Scroll away with the page', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->check( 'close_button', __( 'Show a close button', 'spluggy-notification-bar' ) ); ?>
					<?php $topnote_f->check( 'reopen', __( 'Show a small button to reopen after closing', 'spluggy-notification-bar' ), array( 'if' => 'close_button' ) ); ?>
					<?php $topnote_f->select( 'frequency', __( 'How often to show', 'spluggy-notification-bar' ), array( 'always' => __( 'On every page view', 'spluggy-notification-bar' ), 'once_session' => __( 'Once per visit (browser session)', 'spluggy-notification-bar' ), 'dismiss_session' => __( 'Until closed, then hidden for the visit', 'spluggy-notification-bar' ), 'dismiss_days' => __( 'Until closed, then hidden for several days', 'spluggy-notification-bar' ) ), array( 'help' => __( 'Session options use temporary browser storage that is cleared when the browser closes. “Several days” saves a small flag in the visitor’s browser. No personal data is collected.', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->number( 'freq_days', __( 'Hide for', 'spluggy-notification-bar' ), 1, 365, array( 'suffix' => __( 'days', 'spluggy-notification-bar' ), 'if' => 'frequency=dismiss_days' ) ); ?>
					<?php $topnote_f->number( 'delay', __( 'Appear after', 'spluggy-notification-bar' ), 0, 300, array( 'suffix' => __( 'seconds', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->number( 'scroll_pct', __( 'Appear after scrolling', 'spluggy-notification-bar' ), 0, 100, array( 'suffix' => '%', 'help' => __( '0 = no scroll trigger.', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->number( 'auto_close', __( 'Close automatically after', 'spluggy-notification-bar' ), 0, 600, array( 'suffix' => __( 'seconds', 'spluggy-notification-bar' ), 'help' => __( '0 = stay until closed.', 'spluggy-notification-bar' ) ) ); ?>
				</div>
			</details>

			<!-- Step 5: Devices -->
			<details class="tn-panel" data-step="5" data-panel="devices">
				<summary><?php esc_html_e( 'Devices', 'spluggy-notification-bar' ); ?></summary>
				<div class="tn-panel-body">
					<p class="tn-help" id="tn-dev-help"></p>
					<?php $topnote_f->check( 'dev_desktop', __( 'Desktop', 'spluggy-notification-bar' ) ); ?>
					<?php $topnote_f->check( 'dev_tablet', __( 'Tablet', 'spluggy-notification-bar' ) ); ?>
					<?php $topnote_f->check( 'dev_mobile', __( 'Mobile', 'spluggy-notification-bar' ) ); ?>
					<p class="tn-help"><?php esc_html_e( 'Device sizes are set under Settings (defaults: tablet up to 1024 px, mobile up to 768 px).', 'spluggy-notification-bar' ); ?></p>
				</div>
			</details>

			<!-- Step 5: Conditions -->
			<details class="tn-panel" data-step="5" data-panel="conditions">
				<summary><?php esc_html_e( 'Where to show it', 'spluggy-notification-bar' ); ?></summary>
				<div class="tn-panel-body">
					<div class="tn-callout"><?php esc_html_e( 'Places you pick under “Show on” work as OR (any match shows the bar). Exclusions always win. Visitor rules are combined with AND.', 'spluggy-notification-bar' ); ?></div>
					<?php $topnote_f->select( 'show_on', __( 'Show on', 'spluggy-notification-bar' ), array( 'all' => __( 'The entire website', 'spluggy-notification-bar' ), 'home' => __( 'The homepage only', 'spluggy-notification-bar' ), 'selected' => __( 'Only the places I choose', 'spluggy-notification-bar' ) ) ); ?>
					<div data-if="show_on=selected" class="tn-nested">
						<?php $topnote_f->multi( 'post_types', __( 'Any of these content types', 'spluggy-notification-bar' ), $topnote_ptypes ); ?>
						<?php $topnote_f->text( 'include_ids', __( 'Specific page or post IDs', 'spluggy-notification-bar' ), array( 'ph' => '12, 45', 'help' => __( 'Comma separated. Find the ID in the address bar when editing a page (post=12).', 'spluggy-notification-bar' ) ) ); ?>
						<?php $topnote_f->textarea( 'include_paths', __( 'URL paths', 'spluggy-notification-bar' ), array( 'rows' => 3, 'ph' => "/shop/*\n/about", 'help' => __( 'One per line. Use * as a wildcard.', 'spluggy-notification-bar' ) ) ); ?>
					</div>
					<?php $topnote_f->text( 'exclude_ids', __( 'Never show on these page or post IDs', 'spluggy-notification-bar' ), array( 'ph' => '8, 99' ) ); ?>
					<?php $topnote_f->textarea( 'exclude_paths', __( 'Never show on these URL paths', 'spluggy-notification-bar' ), array( 'rows' => 2, 'ph' => '/checkout/*' ) ); ?>
					<?php $topnote_f->select( 'login', __( 'Who sees it', 'spluggy-notification-bar' ), array( 'all' => __( 'Everyone', 'spluggy-notification-bar' ), 'in' => __( 'Logged-in visitors only', 'spluggy-notification-bar' ), 'out' => __( 'Logged-out visitors only', 'spluggy-notification-bar' ) ) ); ?>
					<?php $topnote_f->multi( 'roles', __( 'Limit to these user roles (optional)', 'spluggy-notification-bar' ), $topnote_roles, array( 'help' => __( 'If you tick any role, only logged-in users with one of those roles will see the bar.', 'spluggy-notification-bar' ) ) ); ?>
				</div>
			</details>

			<!-- Step 5: Schedule -->
			<details class="tn-panel" data-step="5" data-panel="schedule">
				<summary><?php esc_html_e( 'Schedule', 'spluggy-notification-bar' ); ?></summary>
				<div class="tn-panel-body tn-cols">
					<?php $topnote_f->text( 'start', __( 'Start', 'spluggy-notification-bar' ), array( 'type' => 'datetime-local', 'help' => sprintf( /* translators: %s: time zone */ __( 'Optional. Time zone: %s.', 'spluggy-notification-bar' ), wp_timezone_string() ) ) ); ?>
					<?php $topnote_f->text( 'end', __( 'End', 'spluggy-notification-bar' ), array( 'type' => 'datetime-local', 'help' => __( 'Optional. The bar disappears automatically, even if WordPress cron runs late.', 'spluggy-notification-bar' ) ) ); ?>
				</div>
			</details>

			<!-- Step 5: Advanced -->
			<details class="tn-panel" data-step="5" data-panel="advanced">
				<summary><?php esc_html_e( 'Advanced', 'spluggy-notification-bar' ); ?></summary>
				<div class="tn-panel-body">
					<?php $topnote_f->number( 'z_index', __( 'Layer order (z-index)', 'spluggy-notification-bar' ), 1, 999999, array( 'help' => __( 'Raise it if something covers your bar. The WordPress toolbar always stays on top.', 'spluggy-notification-bar' ) ) ); ?>
					<div data-types="notification">
						<?php $topnote_f->check( 'use_shortcodes', __( 'Run shortcodes in the message', 'spluggy-notification-bar' ), array( 'help' => __( 'Shortcodes are rendered by their own plugins. Only enable this for shortcodes you trust.', 'spluggy-notification-bar' ) ) ); ?>
					</div>
					<div data-types="sticky">
						<button type="button" class="button" id="tn-reset-sticky"><?php esc_html_e( 'Reset sticky header settings to defaults', 'spluggy-notification-bar' ); ?></button>
					</div>
				</div>
			</details>

			<!-- Step 6: Review -->
			<section class="tn-panel tn-panel--static" data-step="6" data-mode="wizard" data-panel="review">
				<h2><?php esc_html_e( 'Ready to publish?', 'spluggy-notification-bar' ); ?></h2>
				<ul id="tn-review" class="tn-review"></ul>
				<p class="tn-help"><?php esc_html_e( 'Publishing makes the bar live for visitors who match your display rules. You can disable it any time.', 'spluggy-notification-bar' ); ?></p>
			</section>

			<?php if ( $topnote_wizard ) : ?>
				<div class="tn-wizard-nav">
					<button type="button" class="button" id="tn-back"><?php esc_html_e( 'Back', 'spluggy-notification-bar' ); ?></button>
					<button type="button" class="button button-primary" id="tn-next"><?php esc_html_e( 'Next', 'spluggy-notification-bar' ); ?></button>
					<button type="button" class="button button-primary" id="tn-publish" hidden><?php esc_html_e( 'Publish bar', 'spluggy-notification-bar' ); ?></button>
					<button type="button" class="button" id="tn-save-draft" hidden><?php esc_html_e( 'Save as draft', 'spluggy-notification-bar' ); ?></button>
				</div>
			<?php endif; ?>
		</div>

		<aside class="tn-preview" id="tn-preview" aria-label="<?php esc_attr_e( 'Live preview', 'spluggy-notification-bar' ); ?>">
			<div class="tn-preview-head">
				<strong><?php esc_html_e( 'Live preview', 'spluggy-notification-bar' ); ?></strong>
				<div class="tn-devices" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'spluggy-notification-bar' ); ?>">
					<button type="button" class="button button-small" data-device="desktop" aria-pressed="true"><?php esc_html_e( 'Desktop', 'spluggy-notification-bar' ); ?></button>
					<button type="button" class="button button-small" data-device="tablet" aria-pressed="false"><?php esc_html_e( 'Tablet', 'spluggy-notification-bar' ); ?></button>
					<button type="button" class="button button-small" data-device="mobile" aria-pressed="false"><?php esc_html_e( 'Mobile', 'spluggy-notification-bar' ); ?></button>
				</div>
			</div>
			<div class="tn-frame-wrap"><div class="tn-frame" id="tn-frame"><div id="tn-stage"></div></div></div>
			<p class="tn-preview-note" id="tn-preview-note"></p>
		</aside>
	</div>
</form>
