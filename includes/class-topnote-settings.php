<?php
/**
 * Global plugin settings (one option) and small state flags.
 *
 * @package Spluggy
 */

defined( 'ABSPATH' ) || exit;

class Topnote_Settings {

	public static function defaults() {
		return array(
			'bp_tablet'   => 1024,
			'bp_mobile'   => 768,
			'delete_data' => false,
		);
	}

	public static function get() {
		$s = get_option( 'topnote_settings', array() );
		return array_merge( self::defaults(), is_array( $s ) ? $s : array() );
	}

	public static function sanitize( $raw ) {
		$raw    = is_array( $raw ) ? $raw : array();
		$tablet = isset( $raw['bp_tablet'] ) ? max( 481, min( 1920, (int) $raw['bp_tablet'] ) ) : 1024;
		$mobile = isset( $raw['bp_mobile'] ) ? max( 320, min( 1200, (int) $raw['bp_mobile'] ) ) : 768;
		if ( $mobile >= $tablet ) {
			$mobile = $tablet - 1;
		}
		return array(
			'bp_tablet'   => $tablet,
			'bp_mobile'   => $mobile,
			'delete_data' => ! empty( $raw['delete_data'] ) && filter_var( $raw['delete_data'], FILTER_VALIDATE_BOOLEAN ),
		);
	}

	public static function update( $raw ) {
		update_option( 'topnote_settings', self::sanitize( $raw ), false );
	}

	public static function state( $key = null ) {
		$s = get_option( 'topnote_state', array() );
		$s = is_array( $s ) ? $s : array();
		return null === $key ? $s : ( isset( $s[ $key ] ) ? $s[ $key ] : null );
	}

	public static function set_state( $key, $value ) {
		$s         = self::state();
		$s[ $key ] = $value;
		update_option( 'topnote_state', $s, false );
	}
}
