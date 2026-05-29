<?php
/**
 * Uninstall Marbak Word Count Analytics.
 *
 * @package MarbakWordCountAnalytics
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$wocoan_settings = get_option( 'wocoan_settings', array() );

if ( ! empty( $wocoan_settings['cleanup_on_uninstall'] ) ) {
	delete_option( 'wocoan_settings' );
	delete_option( 'wocoan_version' );
}