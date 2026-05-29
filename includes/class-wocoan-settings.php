<?php
/**
 * Settings class.
 *
 * @package MarbakWordCountAnalytics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles plugin settings.
 */
class WOCOAN_Settings {

	/**
	 * Option key.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'wocoan_settings';

	/**
	 * Get default settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'included_post_statuses' => array( 'publish' ),
			'excluded_post_types'    => array(
				'attachment',
				'revision',
				'nav_menu_item',
				'elementor_library',
				'wp_template',
				'wp_template_part',
			),
			'include_excerpt'        => 0,
			'strip_shortcodes'       => 1,
			'cleanup_on_uninstall'   => 0,
		);
	}

	/**
	 * Get merged settings.
	 *
	 * @return array
	 */
	public function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );

		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'wocoan_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => self::get_defaults(),
			)
		);
	}

	/**
	 * Sanitize settings input.
	 *
	 * @param array $input Raw settings input.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$defaults = self::get_defaults();
		$input    = is_array( $input ) ? $input : array();

		$output = array(
			'included_post_statuses' => $defaults['included_post_statuses'],
			'excluded_post_types'    => array(),
			'include_excerpt'        => empty( $input['include_excerpt'] ) ? 0 : 1,
			'strip_shortcodes'       => empty( $input['strip_shortcodes'] ) ? 0 : 1,
			'cleanup_on_uninstall'   => empty( $input['cleanup_on_uninstall'] ) ? 0 : 1,
		);

		if ( isset( $input['excluded_post_types'] ) && is_array( $input['excluded_post_types'] ) ) {
			$output['excluded_post_types'] = array_values(
				array_unique(
					array_map( 'sanitize_key', $input['excluded_post_types'] )
				)
			);
		} else {
			$output['excluded_post_types'] = $defaults['excluded_post_types'];
		}

		return wp_parse_args( $output, $defaults );
	}
}