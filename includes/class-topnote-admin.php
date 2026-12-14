<?php
/**
 * Admin: menus, assets, form handlers, AJAX save, import/export.
 *
 * @package Spluggy
 */

defined( 'ABSPATH' ) || exit;

class Topnote_Admin {

	/** @var array Admin page hooks returned by WordPress. */
	private static $page_hooks = array();

	public static function cap() {
		return apply_filters( 'topnote_capability', 'manage_options' );
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_redirect_after_activation' ) );
		add_action( 'wp_ajax_topnote_save', array( __CLASS__, 'ajax_save' ) );
		foreach ( array( 'bar_action', 'export', 'import', 'reset', 'demo', 'save_settings' ) as $a ) {
			add_action( 'admin_post_topnote_' . $a, array( __CLASS__, 'handle_' . $a ) );
		}
	}

	/* ----------------------------------------------------------------- menu */

	public static function menu() {
		$cap = self::cap();
		self::$page_hooks[] = add_menu_page( __( 'Spluggy', 'spluggy-notification-bar' ), __( 'Spluggy', 'spluggy-notification-bar' ), $cap, 'topnote', array( __CLASS__, 'page_dashboard' ), TOPNOTE_URL . 'assets/spluggy-logo.svg', 58 );
		self::$page_hooks[] = add_submenu_page( 'topnote', __( 'Dashboard', 'spluggy-notification-bar' ), __( 'Dashboard', 'spluggy-notification-bar' ), $cap, 'topnote', array( __CLASS__, 'page_dashboard' ) );
		self::$page_hooks[] = add_submenu_page( 'topnote', __( 'All Bars', 'spluggy-notification-bar' ), __( 'All Bars', 'spluggy-notification-bar' ), $cap, 'topnote-bars', array( __CLASS__, 'page_bars' ) );
		self::$page_hooks[] = add_submenu_page( 'topnote', __( 'Create New Bar', 'spluggy-notification-bar' ), __( 'Create New Bar', 'spluggy-notification-bar' ), $cap, 'topnote-edit', array( __CLASS__, 'page_edit' ) );
		$sticky = add_submenu_page( 'topnote', __( 'Sticky Header', 'spluggy-notification-bar' ), __( 'Sticky Header', 'spluggy-notification-bar' ), $cap, 'topnote-sticky', '__return_null' );
		self::$page_hooks[] = add_submenu_page( 'topnote', __( 'Templates', 'spluggy-notification-bar' ), __( 'Templates', 'spluggy-notification-bar' ), $cap, 'topnote-templates', array( __CLASS__, 'page_templates' ) );
		self::$page_hooks[] = add_submenu_page( 'topnote', __( 'Settings', 'spluggy-notification-bar' ), __( 'Settings', 'spluggy-notification-bar' ), $cap, 'topnote-settings', array( __CLASS__, 'page_settings' ) );
		self::$page_hooks[] = add_submenu_page( 'topnote', __( 'Help & Troubleshooting', 'spluggy-notification-bar' ), __( 'Help & Troubleshooting', 'spluggy-notification-bar' ), $cap, 'topnote-help', array( __CLASS__, 'page_help' ) );
		self::$page_hooks[] = $sticky;
		add_action( 'load-' . $sticky, array( __CLASS__, 'redirect_sticky' ) );
	}

	/** "Sticky Header" opens the existing sticky bar, or starts a new one. */
	public static function redirect_sticky() {
		foreach ( Topnote_Config::all_posts() as $p ) {
			if ( 'sticky' === Topnote_Config::get( $p->ID )['type'] ) {
				wp_safe_redirect( self::edit_url( $p->ID ) );
				exit;
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=topnote-edit&type=sticky' ) );
		exit;
	}

	public static function maybe_redirect_after_activation() {
		if ( current_user_can( self::cap() ) && get_transient( 'topnote_activation_redirect' ) && ! wp_doing_ajax() && ! isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification -- Core's bulk activation marker only controls the redirect.
			delete_transient( 'topnote_activation_redirect' );
			wp_safe_redirect( admin_url( 'admin.php?page=topnote' ) );
			exit;
		}
	}

	public static function edit_url( $id = 0, $args = array() ) {
		$q = array( 'page' => 'topnote-edit' );
		if ( $id ) {
			$q['bar'] = (int) $id;
		}
		return add_query_arg( array_merge( $q, $args ), admin_url( 'admin.php' ) );
	}

	public static function action_url( $do, $id ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=topnote_bar_action&do=' . $do . '&id=' . (int) $id ), 'topnote_bar_' . $do . '_' . (int) $id );
	}

	public static function preview_url( $id ) {
		return add_query_arg(
			array(
				'topnote_preview' => (int) $id,
				'topnote_nonce'   => wp_create_nonce( 'topnote_preview_' . (int) $id ),
			),
			home_url( '/' )
		);
	}

	/* --------------------------------------------------------------- assets */

	public static function assets( $hook ) {
		if ( ! in_array( $hook, self::$page_hooks, true ) ) {
			return;
		}
		wp_enqueue_style( 'topnote-admin', TOPNOTE_URL . 'assets/css/admin.css', array(), TOPNOTE_VERSION );
		wp_enqueue_style( 'topnote-frontend', TOPNOTE_URL . 'assets/css/frontend.css', array(), TOPNOTE_VERSION );
		wp_enqueue_script( 'topnote-admin', TOPNOTE_URL . 'assets/js/admin.js', array(), TOPNOTE_VERSION, true );
		wp_enqueue_media();
		$icons = array();
		foreach ( Topnote_Config::icon_paths() as $slug => $d ) {
			$icons[ $slug ] = $d;
		}
		$st = Topnote_Settings::get();
		wp_localize_script(
			'topnote-admin',
			'TopnoteAdmin',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'topnote_save' ),
				'defaults'  => Topnote_Config::defaults(),
				'templates' => Topnote_Config::templates(),
				'icons'     => $icons,
				'tzOffset'  => (int) wp_timezone()->getOffset( new DateTimeImmutable( 'now' ) ),
				'bp'        => array( 'tablet' => (int) $st['bp_tablet'], 'mobile' => (int) $st['bp_mobile'] ),
				'homeUrl'   => home_url( '/' ),
				'i18n'      => array(
					'saving'       => __( 'Saving…', 'spluggy-notification-bar' ),
					'saved'        => __( 'Saved.', 'spluggy-notification-bar' ),
					'published'    => __( 'Published. Your bar is live.', 'spluggy-notification-bar' ),
					'error'        => __( 'Something went wrong. Please try again.', 'spluggy-notification-bar' ),
					'unsaved'      => __( 'You have unsaved changes. Leave without saving?', 'spluggy-notification-bar' ),
					'applyTpl'     => __( 'Apply this template? Your current colors and text will be replaced.', 'spluggy-notification-bar' ),
					'needMessage'  => __( 'Add a message or a button label.', 'spluggy-notification-bar' ),
					'needBtnUrl'   => __( 'The button needs a link. Enter a web address or clear the button label.', 'spluggy-notification-bar' ),
					'needSelector' => __( 'Enter the CSS selector of the header or menu you want to make sticky.', 'spluggy-notification-bar' ),
					'needCdEnd'    => __( 'Choose an end date and time for the countdown.', 'spluggy-notification-bar' ),
					'badRange'     => __( 'The end date must be after the start date.', 'spluggy-notification-bar' ),
					'allGood'      => __( 'Everything looks good. You can publish.', 'spluggy-notification-bar' ),
					'linkUrl'      => __( 'The secondary link needs a web address.', 'spluggy-notification-bar' ),
					'urlPrompt'    => __( 'Link address (https://…)', 'spluggy-notification-bar' ),
					'detecting'    => __( 'Looking at your homepage…', 'spluggy-notification-bar' ),
					'detectFail'   => __( 'Could not read your homepage from here. Type the selector manually.', 'spluggy-notification-bar' ),
					'detectNone'   => __( 'No common header elements were found. Type a selector manually.', 'spluggy-notification-bar' ),
					'detectPick'   => __( 'Pick a detected element…', 'spluggy-notification-bar' ),
					/* translators: %d is the number of matching elements on the homepage. */
					'found'        => __( 'Found %d matching element(s) on your homepage.', 'spluggy-notification-bar' ),
					'notFound'     => __( 'No element matches this selector on your homepage.', 'spluggy-notification-bar' ),
					'previewSticky' => __( 'This is how your header looks once it becomes sticky. Scroll behavior, offsets and the admin toolbar are applied on your live site.', 'spluggy-notification-bar' ),
					'previewBar'   => __( 'Preview only. Triggers, delays, close memory and fixed positioning work on your live site. Use “View on site” to test them.', 'spluggy-notification-bar' ),
					'hiddenDevice' => __( 'This bar is turned off for this device size.', 'spluggy-notification-bar' ),
					'rotating'     => __( 'Rotating messages: showing the first one here.', 'spluggy-notification-bar' ),
					'copyCode'     => __( 'Copy code', 'spluggy-notification-bar' ),
					'noMessage'    => __( 'Your message appears here', 'spluggy-notification-bar' ),
				),
			)
		);
	}

	/* ---------------------------------------------------------------- views */

	public static function view( $name, $vars = array() ) {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'spluggy-notification-bar' ), '', array( 'response' => 403 ) );
		}
		$vars['notice'] = self::notice_html();
		extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
		echo '<div class="wrap topnote-wrap">';
		include TOPNOTE_DIR . 'views/partials-header.php';
		echo $notice; // phpcs:ignore WordPress.Security.EscapeOutput -- built with esc_html below.
		include TOPNOTE_DIR . 'views/' . $name . '.php';
		echo '</div>';
	}

	private static function notice_html() {
		if ( empty( $_GET['tn'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return '';
		}
		$code = sanitize_key( wp_unslash( $_GET['tn'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$n    = isset( $_GET['n'] ) ? absint( $_GET['n'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$map  = array(
			'duplicated'     => array( 'success', __( 'Bar duplicated. The copy is disabled until you enable it.', 'spluggy-notification-bar' ) ),
			'deleted'        => array( 'success', __( 'Bar deleted.', 'spluggy-notification-bar' ) ),
			'toggled'        => array( 'success', __( 'Bar updated.', 'spluggy-notification-bar' ) ),
			'settings_saved' => array( 'success', __( 'Settings saved.', 'spluggy-notification-bar' ) ),
			/* translators: %d: number of bars */
			'imported'       => array( 'success', sprintf( _n( 'Imported %d bar. Imported bars start disabled.', 'Imported %d bars. Imported bars start disabled.', $n, 'spluggy-notification-bar' ), $n ) ),
			'import_failed'  => array( 'error', __( 'Import failed. Choose a JSON file exported from Spluggy (max 1 MB).', 'spluggy-notification-bar' ) ),
			'reset_settings' => array( 'success', __( 'Settings were reset to their defaults.', 'spluggy-notification-bar' ) ),
			'reset_bars'     => array( 'success', __( 'All bars were deleted.', 'spluggy-notification-bar' ) ),
			'failed'         => array( 'error', __( 'That action could not be completed.', 'spluggy-notification-bar' ) ),
		);
		if ( ! isset( $map[ $code ] ) ) {
			return '';
		}
		return '<div class="notice notice-' . esc_attr( $map[ $code ][0] ) . ' is-dismissible"><p>' . esc_html( $map[ $code ][1] ) . '</p></div>';
	}

	public static function page_dashboard() {
		$posts  = Topnote_Config::all_posts();
		$bars   = array();
		$counts = array( 'notification' => array( 'total' => 0, 'active' => 0 ), 'sticky' => array( 'total' => 0, 'active' => 0 ) );
		foreach ( $posts as $p ) {
			$c      = Topnote_Config::get( $p->ID );
			$status = Topnote_Config::status( $c );
			$bars[] = array( 'post' => $p, 'c' => $c, 'status' => $status );
			$counts[ $c['type'] ]['total']++;
			if ( 'active' === $status ) {
				$counts[ $c['type'] ]['active']++;
			}
		}
		self::view( 'dashboard', array( 'bars' => $bars, 'counts' => $counts, 'conflicts' => Topnote_Conflicts::scan(), 'viewed' => (bool) Topnote_Settings::state( 'viewed' ) ) );
	}

	public static function page_bars() {
		$s      = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$type   = isset( $_GET['type'] ) ? sanitize_key( wp_unslash( $_GET['type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$status = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$rows   = array();
		foreach ( Topnote_Config::all_posts() as $p ) {
			$c  = Topnote_Config::get( $p->ID );
			$st = Topnote_Config::status( $c );
			if ( $type && $c['type'] !== $type ) {
				continue;
			}
			if ( $status && $st !== $status ) {
				continue;
			}
			if ( $s && false === stripos( $p->post_title . ' ' . wp_strip_all_tags( $c['message'] ), $s ) ) {
				continue;
			}
			$rows[] = array( 'post' => $p, 'c' => $c, 'status' => $st );
		}
		self::view( 'bars', array( 'rows' => $rows, 's' => $s, 'type' => $type, 'status' => $status, 'conflicts' => Topnote_Conflicts::scan() ) );
	}

	public static function page_edit() {
		$id = isset( $_GET['bar'] ) ? absint( $_GET['bar'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		if ( $id && Topnote_Config::CPT !== get_post_type( $id ) ) {
			$id = 0;
		}
		$type  = isset( $_GET['type'] ) && 'sticky' === $_GET['type'] ? 'sticky' : 'notification'; // phpcs:ignore WordPress.Security.NonceVerification
		$quick = ! empty( $_GET['quick'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( $id ) {
			$c    = Topnote_Config::get( $id );
			$mode = 'editor';
		} else {
			$c = Topnote_Config::defaults();
			if ( 'sticky' === $type ) {
				$c = array_merge( $c, Topnote_Config::templates()['sticky_light']['values'], array( 'name' => __( 'Sticky header', 'spluggy-notification-bar' ), 'template' => 'sticky_light' ) );
			} else {
				$c = array_merge( $c, Topnote_Config::templates()['announcement']['values'], array( 'name' => __( 'My announcement', 'spluggy-notification-bar' ), 'template' => 'announcement' ) );
			}
			$c['type'] = $type;
			$mode      = $quick ? 'editor' : 'wizard';
		}
		$tpl = isset( $_GET['tpl'] ) ? sanitize_key( wp_unslash( $_GET['tpl'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		$all = Topnote_Config::templates();
		if ( ! $id && $tpl && isset( $all[ $tpl ] ) && $all[ $tpl ]['values']['type'] === $type ) {
			$c             = array_merge( $c, $all[ $tpl ]['values'], array( 'template' => $tpl ) );
			$c['type']     = $type;
			$c['name']     = $all[ $tpl ]['name'];
		}
		$start = ( ! $id && isset( $_GET['type'] ) && ! $quick ) ? ( $tpl ? 3 : 2 ) : 1; // phpcs:ignore WordPress.Security.NonceVerification
		self::view( 'editor', array( 'id' => $id, 'c' => $c, 'mode' => $mode, 'start' => $start ) );
	}

	public static function page_templates() {
		self::view( 'templates', array( 'templates' => Topnote_Config::templates() ) );
	}

	public static function page_settings() {
		self::view( 'settings', array( 's' => Topnote_Settings::get() ) );
	}

	public static function page_help() {
		self::view( 'help', array() );
	}

	/* ----------------------------------------------------------------- AJAX */

	public static function ajax_save() {
		check_ajax_referer( 'topnote_save', 'nonce' );
		if ( ! current_user_can( self::cap() ) ) {
			wp_send_json_error( array( 'errors' => array( __( 'You do not have permission to do that.', 'spluggy-notification-bar' ) ) ), 403 );
		}
		$raw = isset( $_POST['cfg'] ) && is_array( $_POST['cfg'] ) ? wp_unslash( $_POST['cfg'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized by Topnote_Config::sanitize().
		$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		$c   = Topnote_Config::sanitize( $raw );
		if ( '' === $c['name'] ) {
			$c['name'] = __( 'Untitled bar', 'spluggy-notification-bar' );
		}
		$errors = Topnote_Config::validate( $c );
		if ( $errors ) {
			wp_send_json_error( array( 'errors' => $errors ), 422 );
		}
		$id = Topnote_Config::save( $id, $c );
		if ( ! $id ) {
			wp_send_json_error( array( 'errors' => array( __( 'The bar could not be saved.', 'spluggy-notification-bar' ) ) ), 500 );
		}
		$status = Topnote_Config::status( $c );
		wp_send_json_success(
			array(
				'id'       => $id,
				'status'   => $status,
				'label'    => Topnote_Config::status_label( $status ),
				'warnings' => Topnote_Conflicts::for_bar( $id ),
				'editUrl'  => self::edit_url( $id ),
				'viewUrl'  => self::preview_url( $id ),
			)
		);
	}

	/* ------------------------------------------------------------- handlers */

	private static function require_capability() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'spluggy-notification-bar' ), '', array( 'response' => 403 ) );
		}
	}

	private static function guard( $nonce_action ) {
		self::require_capability();
		check_admin_referer( $nonce_action );
	}

	private static function back( $page, $code, $extra = array() ) {
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => $page, 'tn' => $code ), $extra ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function handle_bar_action() {
		$do = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- The action is nonce-checked below with the requested operation and ID.
		$id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification
		self::guard( 'topnote_bar_' . $do . '_' . $id );
		if ( ! $id || Topnote_Config::CPT !== get_post_type( $id ) ) {
			self::back( 'topnote-bars', 'failed' );
		}
		$c = Topnote_Config::get( $id );
		if ( 'duplicate' === $do ) {
			$c['name']    = mb_substr( $c['name'] . ' ' . __( '(copy)', 'spluggy-notification-bar' ), 0, 120 );
			$c['enabled'] = false;
			Topnote_Config::save( 0, $c );
			self::back( 'topnote-bars', 'duplicated' );
		} elseif ( 'toggle' === $do ) {
			$c['enabled'] = ! $c['enabled'];
			Topnote_Config::save( $id, $c );
			self::back( 'topnote-bars', 'toggled' );
		} elseif ( 'delete' === $do ) {
			wp_delete_post( $id, true );
			self::back( 'topnote-bars', 'deleted' );
		}
		self::back( 'topnote-bars', 'failed' );
	}

	public static function handle_export() {
		self::guard( 'topnote_export' );
		$bars = array();
		foreach ( Topnote_Config::all_posts() as $p ) {
			$bars[] = Topnote_Config::get( $p->ID );
		}
		$payload = array( 'plugin' => 'topnote', 'version' => TOPNOTE_VERSION, 'exported' => gmdate( 'c' ), 'settings' => Topnote_Settings::get(), 'bars' => $bars );
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="topnote-export-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	}

	public static function handle_import() {
		self::require_capability();
		check_admin_referer( 'topnote_import' );
		$file = isset( $_FILES['import_file'] ) ? $_FILES['import_file'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( ! $file || empty( $file['tmp_name'] ) || ! empty( $file['error'] ) || $file['size'] > 1048576 || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::back( 'topnote-settings', 'import_failed' );
		}
		$data = json_decode( (string) file_get_contents( $file['tmp_name'] ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( ! is_array( $data ) || ( isset( $data['plugin'] ) ? 'topnote' !== $data['plugin'] : true ) || empty( $data['bars'] ) || ! is_array( $data['bars'] ) ) {
			self::back( 'topnote-settings', 'import_failed' );
		}
		$n = 0;
		foreach ( array_slice( $data['bars'], 0, 50 ) as $bar ) {
			if ( ! is_array( $bar ) ) {
				continue;
			}
			$c            = Topnote_Config::sanitize( $bar, true );
			$c['enabled'] = false;
			if ( '' === $c['name'] ) {
				$c['name'] = __( 'Imported bar', 'spluggy-notification-bar' );
			}
			if ( Topnote_Config::save( 0, $c ) ) {
				$n++;
			}
		}
		self::back( 'topnote-settings', 'imported', array( 'n' => $n ) );
	}

	public static function handle_reset() {
		self::guard( 'topnote_reset' );
		$what = isset( $_POST['what'] ) ? sanitize_key( wp_unslash( $_POST['what'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( 'settings' === $what ) {
			delete_option( 'topnote_settings' );
			self::back( 'topnote-settings', 'reset_settings' );
		}
		if ( 'bars' === $what ) {
			foreach ( Topnote_Config::all_posts() as $p ) {
				wp_delete_post( $p->ID, true );
			}
			self::back( 'topnote-settings', 'reset_bars' );
		}
		self::back( 'topnote-settings', 'failed' );
	}

	public static function handle_demo() {
		self::guard( 'topnote_demo' );
		$id = Topnote_Config::save( 0, Topnote_Config::demo_config() );
		wp_safe_redirect( $id ? self::edit_url( $id ) : admin_url( 'admin.php?page=topnote' ) );
		exit;
	}

	public static function handle_save_settings() {
		self::require_capability();
		check_admin_referer( 'topnote_save_settings' );
		$raw = isset( $_POST['s'] ) && is_array( $_POST['s'] ) ? wp_unslash( $_POST['s'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- sanitized in Topnote_Settings::sanitize().
		Topnote_Settings::update( $raw );
		self::back( 'topnote-settings', 'settings_saved' );
	}
}

/**
 * Small helper that prints labelled form controls bound to a bar config.
 */
class Topnote_Fields {

	private $c;

	public function __construct( $c ) {
		$this->c = $c;
	}

	private function wrap( $key, $label, $control, $o ) {
		$if   = ! empty( $o['if'] ) ? ' data-if="' . esc_attr( $o['if'] ) . '"' : '';
		$help = ! empty( $o['help'] ) ? '<p class="tn-help" id="tn-h-' . esc_attr( $key ) . '">' . esc_html( $o['help'] ) . '</p>' : '';
		$cls  = 'tn-field' . ( ! empty( $o['class'] ) ? ' ' . esc_attr( $o['class'] ) : '' );
		echo '<div class="' . $cls . '"' . $if . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( '' !== $label ) {
			echo '<label class="tn-label" for="tn-f-' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
		}
		echo $control . $help . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- control HTML is built with escaping below.
	}

	private function attrs( $key, $o ) {
		$a = 'id="tn-f-' . esc_attr( $key ) . '" name="cfg[' . esc_attr( $key ) . ']" data-key="' . esc_attr( $key ) . '"';
		if ( ! empty( $o['help'] ) ) {
			$a .= ' aria-describedby="tn-h-' . esc_attr( $key ) . '"';
		}
		return $a;
	}

	public function text( $key, $label, $o = array() ) {
		$type = isset( $o['type'] ) ? $o['type'] : 'text';
		$this->wrap( $key, $label, '<input type="' . esc_attr( $type ) . '" class="regular-text" ' . $this->attrs( $key, $o ) . ' value="' . esc_attr( $this->c[ $key ] ) . '"' . ( isset( $o['ph'] ) ? ' placeholder="' . esc_attr( $o['ph'] ) . '"' : '' ) . ( isset( $o['dir'] ) ? ' dir="' . esc_attr( $o['dir'] ) . '"' : '' ) . '>', $o );
	}

	public function textarea( $key, $label, $o = array() ) {
		$rows = isset( $o['rows'] ) ? (int) $o['rows'] : 3;
		$this->wrap( $key, $label, '<textarea class="large-text" rows="' . $rows . '" ' . $this->attrs( $key, $o ) . ( isset( $o['ph'] ) ? ' placeholder="' . esc_attr( $o['ph'] ) . '"' : '' ) . '>' . esc_textarea( $this->c[ $key ] ) . '</textarea>', $o );
	}

	public function number( $key, $label, $min, $max, $o = array() ) {
		$suffix = isset( $o['suffix'] ) ? ' <span class="tn-suffix">' . esc_html( $o['suffix'] ) . '</span>' : '';
		$this->wrap( $key, $label, '<input type="number" class="small-text" min="' . (int) $min . '" max="' . (int) $max . '" ' . $this->attrs( $key, $o ) . ' value="' . esc_attr( $this->c[ $key ] ) . '">' . $suffix, $o );
	}

	public function color( $key, $label, $o = array() ) {
		$this->wrap( $key, $label, '<input type="color" ' . $this->attrs( $key, $o ) . ' value="' . esc_attr( $this->c[ $key ] ) . '"> <code class="tn-hex">' . esc_html( $this->c[ $key ] ) . '</code>', $o );
	}

	public function check( $key, $label, $o = array() ) {
		$ctl = '<label class="tn-check"><input type="checkbox" ' . $this->attrs( $key, $o ) . ' value="1"' . checked( ! empty( $this->c[ $key ] ), true, false ) . '> <span>' . esc_html( $label ) . '</span></label>';
		$this->wrap( $key, '', $ctl, $o );
	}

	public function select( $key, $label, $options, $o = array() ) {
		$html = '<select ' . $this->attrs( $key, $o ) . '>';
		foreach ( $options as $v => $l ) {
			$html .= '<option value="' . esc_attr( $v ) . '"' . selected( (string) $this->c[ $key ], (string) $v, false ) . '>' . esc_html( $l ) . '</option>';
		}
		$this->wrap( $key, $label, $html . '</select>', $o );
	}

	public function multi( $key, $label, $options, $o = array() ) {
		$html = '<div class="tn-multi" role="group" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $options as $v => $l ) {
			$html .= '<label class="tn-check"><input type="checkbox" name="cfg[' . esc_attr( $key ) . '][]" data-key="' . esc_attr( $key ) . '" data-multi="1" value="' . esc_attr( $v ) . '"' . checked( in_array( $v, (array) $this->c[ $key ], true ), true, false ) . '> <span>' . esc_html( $l ) . '</span></label>';
		}
		$this->wrap( $key, '', '<span class="tn-label">' . esc_html( $label ) . '</span>' . $html . '</div>', $o );
	}
}
