<?php
/**
 * Plugin activator class.
 *
 * @package MarbakWordCountAnalytics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles plugin activation.
 */
class WOCOAN_Activator {

	/**
	 * Activate plugin.
	 *
	 * @return void
	 */
	public static function activate() {
		$defaults = WOCOAN_Settings::get_defaults();
		$existing = get_option( 'wocoan_settings', array() );

		if ( empty( $existing ) || ! is_array( $existing ) ) {
			add_option( 'wocoan_settings', $defaults );
		} else {
			update_option( 'wocoan_settings', wp_parse_args( $existing, $defaults ) );
		}

		update_option( 'wocoan_version', WOCOAN_VERSION );
	}
}