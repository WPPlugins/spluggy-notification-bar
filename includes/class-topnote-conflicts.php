<?php
/**
 * Detects configurations that are likely to collide.
 *
 * @package Spluggy
 */

defined( 'ABSPATH' ) || exit;

class Topnote_Conflicts {

	/**
	 * @return array[] Each item: array( 'ids' => int[], 'msg' => string ).
	 */
	public static function scan() {
		$live = array();
		foreach ( Topnote_Config::all_posts() as $p ) {
			$c = Topnote_Config::get( $p->ID );
			if ( ! in_array( Topnote_Config::status( $c ), array( 'active', 'scheduled' ), true ) ) {
				continue;
			}
			$live[ $p->ID ] = $c;
		}
		$out    = array();
		$groups = array( 'sticky' => array(), 'top' => array(), 'bottom' => array() );
		foreach ( $live as $id => $c ) {
			if ( 'sticky' === $c['type'] ) {
				$groups['sticky'][ $id ] = $c;
			} elseif ( 'fixed' === $c['pos_mode'] ) {
				$groups[ $c['pos'] ][ $id ] = $c;
			}
		}
		if ( count( $groups['sticky'] ) > 1 ) {
			$sel = array();
			foreach ( $groups['sticky'] as $id => $c ) {
				$sel[ $c['st_selector'] ][] = $id;
			}
			foreach ( $sel as $selector => $ids ) {
				if ( count( $ids ) > 1 ) {
					/* translators: %s: CSS selector */
					$out[] = array( 'ids' => $ids, 'msg' => sprintf( __( 'Several sticky headers use the same selector (%s). Only the first one will apply. Disable the extras.', 'spluggy-notification-bar' ), $selector ) );
				}
			}
			$out[] = array( 'ids' => array_keys( $groups['sticky'] ), 'msg' => __( 'More than one sticky header is enabled. Two sticky elements can overlap each other. Keep only one unless they target different pages.', 'spluggy-notification-bar' ) );
		}
		foreach ( array( 'top', 'bottom' ) as $edge ) {
			if ( count( $groups[ $edge ] ) > 1 ) {
				$msg = 'top' === $edge
					? __( 'Two or more bars are fixed at the top of the page. They may stack awkwardly unless they show on different pages.', 'spluggy-notification-bar' )
					: __( 'Two or more bars are fixed at the bottom of the page. They may overlap unless they show on different pages.', 'spluggy-notification-bar' );
				$out[] = array( 'ids' => array_keys( $groups[ $edge ] ), 'msg' => $msg );
			}
		}
		return $out;
	}

	public static function for_bar( $id ) {
		$msgs = array();
		foreach ( self::scan() as $item ) {
			if ( in_array( (int) $id, array_map( 'intval', $item['ids'] ), true ) ) {
				$msgs[] = $item['msg'];
			}
		}
		return array_values( array_unique( $msgs ) );
	}
}
