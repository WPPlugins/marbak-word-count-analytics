<?php
/**
 * Export class.
 *
 * @package MarbakWordCountAnalytics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles CSV export.
 */
class WOCOAN_Export {

	/**
	 * Reports instance.
	 *
	 * @var WOCOAN_Reports
	 */
	protected $reports;

	/**
	 * Constructor.
	 *
	 * @param WOCOAN_Reports $reports Reports instance.
	 */
	public function __construct( $reports ) {
		$this->reports = $reports;
	}

	/**
	 * Handle export request.
	 *
	 * @return void
	 */
	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to export this data.', 'marbak-word-count-analytics' ) );
		}

		check_admin_referer( 'wocoan_export_csv', 'wocoan_export_nonce' );

		$report = isset( $_GET['report'] ) ? sanitize_key( wp_unslash( $_GET['report'] ) ) : '';
		$filters = array(
	'post_type'  => isset( $_GET['wocoan_post_type'] ) ? sanitize_key( wp_unslash( $_GET['wocoan_post_type'] ) ) : '',
	'date_from'  => isset( $_GET['wocoan_date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['wocoan_date_from'] ) ) : '',
	'date_to'    => isset( $_GET['wocoan_date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['wocoan_date_to'] ) ) : '',
	'date_range' => isset( $_GET['wocoan_date_range'] ) ? sanitize_key( wp_unslash( $_GET['wocoan_date_range'] ) ) : '',
);

		if ( 'post-types' === $report ) {
			$rows = $this->reports->get_post_type_report( $filters );
			$this->output_post_types_csv( $rows );
		}

		if ( 'taxonomies' === $report ) {
			$rows = $this->reports->get_taxonomy_report( $filters );
			$this->output_taxonomies_csv( $rows );
		}

		wp_die( esc_html__( 'Invalid export request.', 'marbak-word-count-analytics' ) );
	}

	/**
	 * Output post types CSV.
	 *
	 * @param array $rows Report rows.
	 * @return void
	 */
	protected function output_post_types_csv( $rows ) {
		$filename = 'marbak-word-count-analytics-post-types-' . gmdate( 'Y-m-d' ) . '.csv';

		$this->send_csv_headers( $filename );

		$output = fopen( 'php://output', 'w' );

		fputcsv(
			$output,
			array(
				__( 'Post Type', 'marbak-word-count-analytics' ),
				__( 'Posts Count', 'marbak-word-count-analytics' ),
				__( 'Total Words', 'marbak-word-count-analytics' ),
				__( 'Average Words', 'marbak-word-count-analytics' ),
			)
		);

		foreach ( $rows as $row ) {
			fputcsv(
				$output,
				array(
					$row['label'],
					(int) $row['post_count'],
					(int) $row['total_words'],
					(int) $row['avg_words'],
				)
			);
		}

		exit;
	}

	/**
	 * Output taxonomies CSV.
	 *
	 * @param array $rows Report rows.
	 * @return void
	 */
	protected function output_taxonomies_csv( $rows ) {
		$filename = 'marbak-word-count-analytics-taxonomies-' . gmdate( 'Y-m-d' ) . '.csv';

		$this->send_csv_headers( $filename );

		$output = fopen( 'php://output', 'w' );

		fputcsv(
			$output,
			array(
				__( 'Taxonomy', 'marbak-word-count-analytics' ),
				__( 'Term', 'marbak-word-count-analytics' ),
				__( 'Assigned Posts', 'marbak-word-count-analytics' ),
				__( 'Total Words', 'marbak-word-count-analytics' ),
				__( 'Average Words', 'marbak-word-count-analytics' ),
			)
		);

		foreach ( $rows as $row ) {
			fputcsv(
				$output,
				array(
					$row['taxonomy_label'],
					$row['term_name'],
					(int) $row['assigned_posts'],
					(int) $row['total_words'],
					(int) $row['avg_words'],
				)
			);
		}

		exit;
	}

	/**
	 * Send CSV headers.
	 *
	 * @param string $filename File name.
	 * @return void
	 */
	protected function send_csv_headers( $filename ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . $filename );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );
	}
}