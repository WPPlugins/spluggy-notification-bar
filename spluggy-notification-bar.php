<?php
/**
 * Plugin Name:       Spluggy Notification Bar
 * Description:       Make your header sticky and publish beautiful announcement bars, promo banners and floating notices — with a live preview, display rules, scheduling and no accounts or upsells.
 * Version:           1.0.5
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Spluggy
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       spluggy-notification-bar
 * Domain Path:       /languages
 *
 * @package Spluggy
 */

defined( 'ABSPATH' ) || exit;

define( 'TOPNOTE_VERSION', '1.0.5' );
define( 'TOPNOTE_FILE', __FILE__ );
define( 'TOPNOTE_DIR', plugin_dir_path( __FILE__ ) );
define( 'TOPNOTE_URL', plugin_dir_url( __FILE__ ) );

require_once TOPNOTE_DIR . 'includes/class-topnote-config.php';
require_once TOPNOTE_DIR . 'includes/class-topnote-settings.php';
require_once TOPNOTE_DIR . 'includes/class-topnote-conflicts.php';
require_once TOPNOTE_DIR . 'includes/class-topnote-frontend.php';
require_once TOPNOTE_DIR . 'includes/class-topnote-admin.php';

/**
 * Bootstraps the plugin.
 */
final class Topnote_Plugin {

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_post_type' ) );
		Topnote_Frontend::init();
		if ( is_admin() ) {
			Topnote_Admin::init();
		}
		add_filter( 'plugin_action_links_' . plugin_basename( TOPNOTE_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Bars are stored as a private custom post type. No custom tables are needed.
	 */
	public static function register_post_type() {
		register_post_type(
			Topnote_Config::CPT,
			array(
				'labels'              => array( 'name' => __( 'Spluggy bars', 'spluggy-notification-bar' ), 'singular_name' => __( 'Spluggy bar', 'spluggy-notification-bar' ) ),
				'public'              => false,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'rewrite'             => false,
				'query_var'           => false,
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
			)
		);
	}

	/**
	 * Adds quick links on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$mine = array( '<a href="' . esc_url( admin_url( 'admin.php?page=topnote' ) ) . '">' . esc_html__( 'Dashboard', 'spluggy-notification-bar' ) . '</a>' );
		return array_merge( $mine, $links );
	}

	/**
	 * Activation: remember the first run so the dashboard can greet new users.
	 */
	public static function activate() {
		if ( false === get_option( 'topnote_state', false ) ) {
			add_option( 'topnote_state', array( 'installed' => time(), 'viewed' => false ), '', false );
		}
		set_transient( 'topnote_activation_redirect', 1, 60 );
	}
}

register_activation_hook( __FILE__, array( 'Topnote_Plugin', 'activate' ) );
add_action( 'plugins_loaded', array( 'Topnote_Plugin', 'init' ) );
