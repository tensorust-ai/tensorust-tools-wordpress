<?php
/**
 * Remove plugin data on uninstall.
 *
 * @package Tensorust_Tools
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'tensorust_tools_settings' );
foreach ( array( 'tensorust_tools_prices_free', 'tensorust_tools_prices_pro', 'tensorust_tools_tfr_all' ) as $tensorust_tools_key ) {
	delete_transient( $tensorust_tools_key );
}
