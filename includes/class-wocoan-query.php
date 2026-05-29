<?php
/**
 * Query class.
 *
 * @package MarbakWordCountAnalytics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles fetching posts for reports.
 */
class WOCOAN_Query {

	/**
	 * Settings instance.
	 *
	 * @var WOCOAN_Settings
	 */
	protected $settings;

	/**
	 * Constructor.
	 *
	 * @param WOCOAN_Settings $settings Settings instance.
	 */
	public function __construct( $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Get filtered post IDs.
	 *
	 * @param array $filters Optional filters.
	 * @return int[]
	 */
	public function get_filtered_post_ids( $filters = array() ) {
		$settings            = $this->settings->get_settings();
		$included_statuses   = ! empty( $settings['included_post_statuses'] ) ? (array) $settings['included_post_statuses'] : array( 'publish' );
		$excluded_post_types = ! empty( $settings['excluded_post_types'] ) ? (array) $settings['excluded_post_types'] : array();

		$selected_post_type = isset( $filters['post_type'] ) ? sanitize_key( $filters['post_type'] ) : '';
		$date_from          = isset( $filters['date_from'] ) ? sanitize_text_field( $filters['date_from'] ) : '';
		$date_to            = isset( $filters['date_to'] ) ? sanitize_text_field( $filters['date_to'] ) : '';

		if ( '' !== $selected_post_type ) {
			$post_types = array( $selected_post_type );
		} else {
			$post_types = get_post_types(
				array(
					'public' => true,
				),
				'names'
			);

			$post_types = array_values( array_diff( $post_types, $excluded_post_types ) );
		}

		if ( empty( $post_types ) ) {
			return array();
		}

		$args = array(
			'post_type'              => $post_types,
			'post_status'            => $included_statuses,
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'orderby'                => 'date',
			'order'                  => 'DESC',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		if ( '' !== $date_from || '' !== $date_to ) {
			$args['date_query'] = array();

			if ( '' !== $date_from ) {
				$args['date_query'][] = array(
					'after'     => $date_from,
					'inclusive' => true,
				);
			}

			if ( '' !== $date_to ) {
				$args['date_query'][] = array(
					'before'    => $date_to,
					'inclusive' => true,
				);
			}
		}

		$query = new WP_Query( $args );

		if ( empty( $query->posts ) || ! is_array( $query->posts ) ) {
			return array();
		}

		return array_map( 'intval', $query->posts );
	}
}