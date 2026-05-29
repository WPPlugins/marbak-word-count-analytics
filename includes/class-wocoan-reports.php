<?php
/**
 * Reports class.
 *
 * @package MarbakWordCountAnalytics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Builds dashboard and report data.
 */
class WOCOAN_Reports {

	/**
	 * Settings instance.
	 *
	 * @var WOCOAN_Settings
	 */
	protected $settings;

	/**
	 * Counter instance.
	 *
	 * @var WOCOAN_Counter
	 */
	protected $counter;

	/**
	 * Query instance.
	 *
	 * @var WOCOAN_Query
	 */
	protected $query;

	/**
	 * Constructor.
	 *
	 * @param WOCOAN_Settings $settings Settings instance.
	 * @param WOCOAN_Counter  $counter  Counter instance.
	 * @param WOCOAN_Query    $query    Query instance.
	 */
	public function __construct( $settings, $counter, $query ) {
		$this->settings = $settings;
		$this->counter  = $counter;
		$this->query    = $query;
	}

	/**
	 * Get dashboard summary.
	 *
	 * @param array $filters Optional filters.
	 * @return array
	 */
	public function get_dashboard_summary( $filters = array() ) {
		$post_type_report = $this->get_post_type_report( $filters );
		$taxonomy_report  = $this->get_taxonomy_report( $filters );

		$total_words = 0;
		$total_posts = 0;
		$largest     = array(
			'label'       => '—',
			'total_words' => 0,
		);
		$largest_term = array(
			'label'       => '—',
			'total_words' => 0,
		);

		foreach ( $post_type_report as $row ) {
			$total_words += (int) $row['total_words'];
			$total_posts += (int) $row['post_count'];

			if ( (int) $row['total_words'] > (int) $largest['total_words'] ) {
				$largest = array(
					'label'       => $row['label'],
					'total_words' => (int) $row['total_words'],
				);
			}
		}

		foreach ( $taxonomy_report as $row ) {
			if ( (int) $row['total_words'] > (int) $largest_term['total_words'] ) {
				$largest_term = array(
					'label'       => $row['taxonomy_label'] . ': ' . $row['term_name'],
					'total_words' => (int) $row['total_words'],
				);
			}
		}

		$average_words = $total_posts > 0 ? (int) round( $total_words / $total_posts ) : 0;

		return array(
			'total_words'          => $total_words,
			'total_posts'          => $total_posts,
			'average_words'        => $average_words,
			'largest_label'        => $largest['label'],
			'largest_taxonomy_term'=> $largest_term['label'],
		);
	}

	/**
	 * Get post type report rows.
	 *
	 * @param array $filters Optional filters.
	 * @return array
	 */
	public function get_post_type_report( $filters = array() ) {
		$post_ids = $this->query->get_filtered_post_ids( $filters );
		$rows     = array();

		if ( empty( $post_ids ) ) {
			return array();
		}

		foreach ( $post_ids as $post_id ) {
			$post = get_post( $post_id );

			if ( ! $post || ! $post instanceof WP_Post ) {
				continue;
			}

			$post_type = $post->post_type;
			$obj       = get_post_type_object( $post_type );
			$label     = $obj && ! empty( $obj->labels->name ) ? $obj->labels->name : $post_type;
			$words     = $this->counter->count_post_words( $post_id );

			if ( ! isset( $rows[ $post_type ] ) ) {
				$rows[ $post_type ] = array(
					'post_type'   => $post_type,
					'label'       => $label,
					'post_count'  => 0,
					'total_words' => 0,
					'avg_words'   => 0,
				);
			}

			$rows[ $post_type ]['post_count']++;
			$rows[ $post_type ]['total_words'] += $words;
		}

		foreach ( $rows as $key => $row ) {
			$rows[ $key ]['avg_words'] = $row['post_count'] > 0
				? (int) round( $row['total_words'] / $row['post_count'] )
				: 0;
		}

		usort(
			$rows,
			static function( $a, $b ) {
				return (int) $b['total_words'] <=> (int) $a['total_words'];
			}
		);

		return array_values( $rows );
	}

	/**
	 * Get taxonomy term report rows.
	 *
	 * @param array $filters Optional filters.
	 * @return array
	 */
	public function get_taxonomy_report( $filters = array() ) {
		$post_ids = $this->query->get_filtered_post_ids( $filters );
		$rows     = array();

		if ( empty( $post_ids ) ) {
			return array();
		}

		foreach ( $post_ids as $post_id ) {
			$post = get_post( $post_id );

			if ( ! $post || ! $post instanceof WP_Post ) {
				continue;
			}

			$words      = $this->counter->count_post_words( $post_id );
			$taxonomies = get_object_taxonomies( $post->post_type, 'objects' );

			if ( empty( $taxonomies ) ) {
				continue;
			}

			foreach ( $taxonomies as $taxonomy ) {
				if ( empty( $taxonomy->public ) ) {
					continue;
				}

				$terms = get_the_terms( $post_id, $taxonomy->name );

				if ( empty( $terms ) || is_wp_error( $terms ) ) {
					continue;
				}

				foreach ( $terms as $term ) {
					$key = $taxonomy->name . ':' . $term->term_id;

					if ( ! isset( $rows[ $key ] ) ) {
						$rows[ $key ] = array(
							'taxonomy'       => $taxonomy->name,
							'taxonomy_label' => $taxonomy->labels->name,
							'term_id'        => (int) $term->term_id,
							'term_name'      => $term->name,
							'assigned_posts' => array(),
							'total_words'    => 0,
							'avg_words'      => 0,
						);
					}

					if ( ! in_array( $post_id, $rows[ $key ]['assigned_posts'], true ) ) {
						$rows[ $key ]['assigned_posts'][] = $post_id;
						$rows[ $key ]['total_words']     += $words;
					}
				}
			}
		}

		foreach ( $rows as $key => $row ) {
			$post_count = count( $row['assigned_posts'] );

			$rows[ $key ]['assigned_posts'] = $post_count;
			$rows[ $key ]['avg_words']      = $post_count > 0
				? (int) round( $row['total_words'] / $post_count )
				: 0;
		}

		usort(
			$rows,
			static function( $a, $b ) {
				return (int) $b['total_words'] <=> (int) $a['total_words'];
			}
		);

		return array_values( $rows );
	}
}