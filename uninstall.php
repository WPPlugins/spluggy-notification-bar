<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 * Data is only removed if the site owner enabled "Delete all data on uninstall".
 *
 * @package Spluggy
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$topnote_settings = get_option( 'topnote_settings', array() );

if ( ! empty( $topnote_settings['delete_data'] ) ) {
	$topnote_ids = get_posts(
		array(
			'post_type'      => 'topnote_bar',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	foreach ( $topnote_ids as $topnote_id ) {
		wp_delete_post( $topnote_id, true );
	}
	delete_option( 'topnote_settings' );
	delete_option( 'topnote_state' );
}
