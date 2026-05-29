<?php
/**
 * Admin class.
 *
 * @package MarbakWordCountAnalytics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles plugin admin pages and assets.
 */
class WOCOAN_Admin {

	/**
	 * Settings instance.
	 *
	 * @var WOCOAN_Settings
	 */
	protected $settings;

	/**
	 * Reports instance.
	 *
	 * @var WOCOAN_Reports
	 */
	protected $reports;

	/**
	 * Allowed tabs.
	 *
	 * @var array
	 */
	protected $tabs = array(
		'dashboard'  => 'Overview',
		'post-types' => 'Post Types',
		'taxonomies' => 'Taxonomies',
		'settings'   => 'Settings',
	);

	/**
	 * Constructor.
	 *
	 * @param WOCOAN_Settings $settings Settings class instance.
	 * @param WOCOAN_Reports  $reports  Reports class instance.
	 */
	public function __construct( $settings, $reports ) {
		$this->settings = $settings;
		$this->reports  = $reports;
	}

	/**
	 * Register admin menu.
	 *
	 * @return void
	 */
	public function register_admin_menu() {
		add_menu_page(
			__( 'Marbak Word Count Analytics', 'marbak-word-count-analytics' ),
			__( 'Marbak Word Count Analytics', 'marbak-word-count-analytics' ),
			'manage_options',
			'marbak-word-count-analytics',
			array( $this, 'render_admin_page' ),
			'dashicons-text',
			58
		);
	}

	/**
	 * Enqueue admin assets only on plugin page.
	 *
	 * @param string $hook_suffix Admin hook suffix.
	 * @return void
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'toplevel_page_marbak-word-count-analytics' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			'wocoan-admin',
			WOCOAN_URL . 'assets/css/wocoan-admin.css',
			array(),
			WOCOAN_VERSION
		);

		wp_enqueue_script(
			'wocoan-admin',
			WOCOAN_URL . 'assets/js/wocoan-admin.js',
			array(),
			WOCOAN_VERSION,
			true
		);
	}

	/**
	 * Render main admin page.
	 *
	 * @return void
	 */
	public function render_admin_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'marbak-word-count-analytics' ) );
		}

		$current_tab = $this->get_current_tab();
		$settings    = $this->settings->get_settings();
		$filters     = $this->get_filters();
		?>
		<div class="wrap wocoan-admin-wrap">
			<h1><?php echo esc_html__( 'Marbak Word Count Analytics', 'marbak-word-count-analytics' ); ?></h1>

			<?php $this->render_tabs( $current_tab ); ?>

			<div class="wocoan-tab-panel">
				<?php
				switch ( $current_tab ) {
					case 'post-types':
						$this->render_post_types_tab( $filters );
						break;

					case 'taxonomies':
						$this->render_taxonomies_tab( $filters );
						break;

					case 'settings':
						$this->render_settings_tab( $settings );
						break;

					case 'dashboard':
					default:
						$this->render_dashboard_tab( $filters );
						break;
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Get current tab.
	 *
	 * @return string
	 */
	protected function get_current_tab() {
		$tab = 'dashboard';

		$has_valid_nonce = isset( $_GET['wocoan_tab_nonce'] ) &&
			wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_GET['wocoan_tab_nonce'] ) ),
				'wocoan_admin_tab'
			);

		if ( $has_valid_nonce && isset( $_GET['tab'] ) ) {
			$tab = sanitize_key( wp_unslash( $_GET['tab'] ) );
		}

		if ( ! array_key_exists( $tab, $this->tabs ) ) {
			$tab = 'dashboard';
		}

		return $tab;
	}

	/**
	 * Get screen filters.
	 *
	 * @return array
	 */
	protected function get_filters() {
		$has_valid_nonce = isset( $_GET['wocoan_filter_nonce'] ) &&
			wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_GET['wocoan_filter_nonce'] ) ),
				'wocoan_filter_reports'
			);

		if ( ! $has_valid_nonce ) {
			return array(
				'post_type'  => '',
				'date_from'  => '',
				'date_to'    => '',
				'date_range' => '',
			);
		}

		$filters = array(
			'post_type'  => isset( $_GET['wocoan_post_type'] ) ? sanitize_key( wp_unslash( $_GET['wocoan_post_type'] ) ) : '',
			'date_from'  => isset( $_GET['wocoan_date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['wocoan_date_from'] ) ) : '',
			'date_to'    => isset( $_GET['wocoan_date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['wocoan_date_to'] ) ) : '',
			'date_range' => isset( $_GET['wocoan_date_range'] ) ? sanitize_key( wp_unslash( $_GET['wocoan_date_range'] ) ) : '',
		);

		$timestamp = current_time( 'timestamp' );
		$today     = wp_date( 'Y-m-d', $timestamp );

		switch ( $filters['date_range'] ) {
			case 'last_7_days':
				$filters['date_from'] = wp_date( 'Y-m-d', strtotime( '-7 days', $timestamp ) );
				$filters['date_to']   = $today;
				break;

			case 'last_30_days':
				$filters['date_from'] = wp_date( 'Y-m-d', strtotime( '-30 days', $timestamp ) );
				$filters['date_to']   = $today;
				break;

			case 'last_12_months':
				$filters['date_from'] = wp_date( 'Y-m-d', strtotime( '-12 months', $timestamp ) );
				$filters['date_to']   = $today;
				break;
		}

		return $filters;
	}

	/**
 * Determine whether the report should run.
 *
 * @return bool
 */
protected function should_run_report() {
	$has_valid_nonce = isset( $_GET['wocoan_filter_nonce'] ) &&
		wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_GET['wocoan_filter_nonce'] ) ),
			'wocoan_filter_reports'
		);

	if ( ! $has_valid_nonce ) {
		return false;
	}

	return isset( $_GET['wocoan_run_report'] ) && '1' === sanitize_text_field( wp_unslash( $_GET['wocoan_run_report'] ) );
}

	/**
	 * Render nav tabs.
	 *
	 * @param string $current_tab Current tab.
	 * @return void
	 */
	protected function render_tabs( $current_tab ) {
		$filters           = $this->get_filters();
		$should_run_report = $this->should_run_report();
		?>
		<nav class="nav-tab-wrapper">
			<?php foreach ( $this->tabs as $tab_key => $label ) : ?>
				<?php
				$args = array(
					'page' => 'marbak-word-count-analytics',
					'tab'  => $tab_key,
				);

				if ( $should_run_report && 'settings' !== $tab_key ) {
					$args['wocoan_run_report']   = '1';
					$args['wocoan_post_type']    = $filters['post_type'];
					$args['wocoan_date_range']   = $filters['date_range'];
					$args['wocoan_date_from']    = $filters['date_from'];
					$args['wocoan_date_to']      = $filters['date_to'];
					$args['wocoan_filter_nonce'] = wp_create_nonce( 'wocoan_filter_reports' );
				}

				$url = wp_nonce_url(
					add_query_arg( $args, admin_url( 'admin.php' ) ),
					'wocoan_admin_tab',
					'wocoan_tab_nonce'
				);

				$class = ( $current_tab === $tab_key ) ? 'nav-tab nav-tab-active' : 'nav-tab';
				?>
				<a href="<?php echo esc_url( $url ); ?>" class="<?php echo esc_attr( $class ); ?>">
					<?php echo esc_html( $label ); ?>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * Render filter form.
	 *
	 * @param string $current_tab Current tab.
	 * @param array  $filters     Current filters.
	 * @return void
	 */
	protected function render_filters_form( $current_tab, $filters ) {
		$settings            = $this->settings->get_settings();
		$excluded_post_types = ! empty( $settings['excluded_post_types'] ) ? (array) $settings['excluded_post_types'] : array();
		$public_post_types   = get_post_types(
			array(
				'public' => true,
			),
			'objects'
		);

		$post_types = array();

		foreach ( $public_post_types as $post_type ) {
			if ( in_array( $post_type->name, $excluded_post_types, true ) ) {
				continue;
			}

			$post_types[ $post_type->name ] = $post_type;
		}
		?>
		<form method="get" class="wocoan-filters">
			<?php wp_nonce_field( 'wocoan_filter_reports', 'wocoan_filter_nonce' ); ?>
			<input type="hidden" name="page" value="marbak-word-count-analytics" />
			<input type="hidden" name="tab" value="<?php echo esc_attr( $current_tab ); ?>" />
			<input type="hidden" name="wocoan_run_report" value="1" />

			<div class="wocoan-filters-row">
				<div class="wocoan-filter-field">
					<label for="wocoan_post_type"><?php esc_html_e( 'Post type', 'marbak-word-count-analytics' ); ?></label>
					<select id="wocoan_post_type" name="wocoan_post_type">
						<option value=""><?php esc_html_e( 'All public post types', 'marbak-word-count-analytics' ); ?></option>
						<?php foreach ( $post_types as $post_type ) : ?>
							<option value="<?php echo esc_attr( $post_type->name ); ?>" <?php selected( $filters['post_type'], $post_type->name ); ?>>
								<?php echo esc_html( $post_type->label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="wocoan-filter-field">
					<label for="wocoan_date_range"><?php esc_html_e( 'Quick range', 'marbak-word-count-analytics' ); ?></label>
					<select id="wocoan_date_range" name="wocoan_date_range">
						<option value=""><?php esc_html_e( 'All Time', 'marbak-word-count-analytics' ); ?></option>
						<option value="last_7_days" <?php selected( $filters['date_range'], 'last_7_days' ); ?>>
							<?php esc_html_e( 'Last 7 Days', 'marbak-word-count-analytics' ); ?>
						</option>
						<option value="last_30_days" <?php selected( $filters['date_range'], 'last_30_days' ); ?>>
							<?php esc_html_e( 'Last 30 Days', 'marbak-word-count-analytics' ); ?>
						</option>
						<option value="last_12_months" <?php selected( $filters['date_range'], 'last_12_months' ); ?>>
							<?php esc_html_e( 'Last 12 Months', 'marbak-word-count-analytics' ); ?>
						</option>
					</select>
				</div>

				<div class="wocoan-filter-field">
					<label for="wocoan_date_from"><?php esc_html_e( 'Date from', 'marbak-word-count-analytics' ); ?></label>
					<input type="date" id="wocoan_date_from" name="wocoan_date_from" value="<?php echo esc_attr( $filters['date_from'] ); ?>" />
				</div>

				<div class="wocoan-filter-field">
					<label for="wocoan_date_to"><?php esc_html_e( 'Date to', 'marbak-word-count-analytics' ); ?></label>
					<input type="date" id="wocoan_date_to" name="wocoan_date_to" value="<?php echo esc_attr( $filters['date_to'] ); ?>" />
				</div>

				<div class="wocoan-filter-actions">
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'Apply Filters', 'marbak-word-count-analytics' ); ?>
					</button>

					<a href="<?php echo esc_url( admin_url( 'admin.php?page=marbak-word-count-analytics&tab=' . $current_tab ) ); ?>" class="button">
						<?php esc_html_e( 'Reset', 'marbak-word-count-analytics' ); ?>
					</a>
				</div>
			</div>
		</form>
		<?php
	}

	/**
	 * Get export URL.
	 *
	 * @param string $report_type Report type.
	 * @param array  $filters     Current filters.
	 * @return string
	 */
	protected function get_export_url( $report_type, $filters ) {
		$args = array(
			'action'              => 'wocoan_export_csv',
			'report'              => $report_type,
			'wocoan_post_type'    => $filters['post_type'],
			'wocoan_date_range'   => $filters['date_range'],
			'wocoan_date_from'    => $filters['date_from'],
			'wocoan_date_to'      => $filters['date_to'],
			'wocoan_run_report'   => '1',
			'wocoan_export_nonce' => wp_create_nonce( 'wocoan_export_csv' ),
		);

		return admin_url( 'admin-post.php?' . http_build_query( $args ) );
	}

	/**
	 * Render Dashboard tab.
	 *
	 * @param array $filters Current filters.
	 * @return void
	 */
	protected function render_dashboard_tab( $filters ) {
		$this->render_filters_form( 'dashboard', $filters );

		if ( ! $this->should_run_report() ) {
			?>
			<div class="wocoan-card">
				<h2><?php esc_html_e( 'Start a report', 'marbak-word-count-analytics' ); ?></h2>
				<p><?php esc_html_e( 'Use the filters above and click Apply Filters to scan your site and generate word count reports.', 'marbak-word-count-analytics' ); ?></p>
				<p><?php esc_html_e( 'Overview shows the global summary, while Post Types and Taxonomies provide detailed breakdowns.', 'marbak-word-count-analytics' ); ?></p>
			</div>
			<?php
			return;
		}

		$summary = $this->reports->get_dashboard_summary( $filters );
		?>
		<div class="wocoan-card">
			<p><?php esc_html_e( 'Shows a site-wide summary of total words, post counts, averages, and top content groups.', 'marbak-word-count-analytics' ); ?></p>
		</div>

		<div class="wocoan-card-grid">
			<div class="wocoan-card">
				<h3><?php esc_html_e( 'Total Words', 'marbak-word-count-analytics' ); ?></h3>
				<p class="wocoan-stat"><?php echo esc_html( number_format_i18n( $summary['total_words'] ) ); ?></p>
			</div>

			<div class="wocoan-card">
				<h3><?php esc_html_e( 'Posts Counted', 'marbak-word-count-analytics' ); ?></h3>
				<p class="wocoan-stat"><?php echo esc_html( number_format_i18n( $summary['total_posts'] ) ); ?></p>
			</div>

			<div class="wocoan-card">
				<h3><?php esc_html_e( 'Average Words per Item', 'marbak-word-count-analytics' ); ?></h3>
				<p class="wocoan-stat"><?php echo esc_html( number_format_i18n( $summary['average_words'] ) ); ?></p>
			</div>

			<div class="wocoan-card">
				<h3><?php esc_html_e( 'Largest Post Type', 'marbak-word-count-analytics' ); ?></h3>
				<p class="wocoan-stat-label"><?php echo esc_html( $summary['largest_label'] ); ?></p>
			</div>

			<div class="wocoan-card">
				<h3><?php esc_html_e( 'Largest Taxonomy Term', 'marbak-word-count-analytics' ); ?></h3>
				<p class="wocoan-stat-label"><?php echo esc_html( $summary['largest_taxonomy_term'] ); ?></p>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Post Types tab.
	 *
	 * @param array $filters Current filters.
	 * @return void
	 */
	protected function render_post_types_tab( $filters ) {
		$this->render_filters_form( 'post-types', $filters );

		if ( ! $this->should_run_report() ) {
			?>
			<div class="wocoan-card">
				<h2><?php esc_html_e( 'Post Types Report', 'marbak-word-count-analytics' ); ?></h2>
				<p><?php esc_html_e( 'Use the filters above and click Apply Filters to generate the report.', 'marbak-word-count-analytics' ); ?></p>
				<p><?php esc_html_e( 'This tab shows word count totals and averages grouped by post type.', 'marbak-word-count-analytics' ); ?></p>
			</div>
			<?php
			return;
		}

		$rows       = $this->reports->get_post_type_report( $filters );
		$export_url = $this->get_export_url( 'post-types', $filters );
		?>
		<div class="wocoan-card">
			<div class="wocoan-section-header">
				<h2><?php esc_html_e( 'Post Types Report', 'marbak-word-count-analytics' ); ?></h2>
				<a href="<?php echo esc_url( $export_url ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Export CSV', 'marbak-word-count-analytics' ); ?>
				</a>
			</div>

			<p><?php esc_html_e( 'Shows word count totals and averages grouped by post type.', 'marbak-word-count-analytics' ); ?></p>

			<?php if ( empty( $rows ) ) : ?>
				<p><?php esc_html_e( 'No content matched the current filters.', 'marbak-word-count-analytics' ); ?></p>
			<?php else : ?>
				<div class="wocoan-table-wrap">
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Post Type', 'marbak-word-count-analytics' ); ?></th>
								<th><?php esc_html_e( 'Posts Count', 'marbak-word-count-analytics' ); ?></th>
								<th><?php esc_html_e( 'Total Words', 'marbak-word-count-analytics' ); ?></th>
								<th><?php esc_html_e( 'Average Words', 'marbak-word-count-analytics' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $row ) : ?>
								<tr>
									<td><?php echo esc_html( $row['label'] ); ?></td>
									<td><?php echo esc_html( number_format_i18n( $row['post_count'] ) ); ?></td>
									<td><?php echo esc_html( number_format_i18n( $row['total_words'] ) ); ?></td>
									<td><?php echo esc_html( number_format_i18n( $row['avg_words'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render Taxonomies tab.
	 *
	 * @param array $filters Current filters.
	 * @return void
	 */
	protected function render_taxonomies_tab( $filters ) {
		$this->render_filters_form( 'taxonomies', $filters );

		if ( ! $this->should_run_report() ) {
			?>
			<div class="wocoan-card">
				<h2><?php esc_html_e( 'Taxonomies Report', 'marbak-word-count-analytics' ); ?></h2>
				<p><?php esc_html_e( 'Use the filters above and click Apply Filters to generate the report.', 'marbak-word-count-analytics' ); ?></p>
				<p><?php esc_html_e( 'This tab shows word count totals and averages grouped by categories, tags, and custom taxonomies.', 'marbak-word-count-analytics' ); ?></p>
			</div>
			<?php
			return;
		}

		$rows       = $this->reports->get_taxonomy_report( $filters );
		$export_url = $this->get_export_url( 'taxonomies', $filters );
		?>
		<div class="wocoan-card">
			<div class="wocoan-section-header">
				<h2><?php esc_html_e( 'Taxonomies Report', 'marbak-word-count-analytics' ); ?></h2>
				<a href="<?php echo esc_url( $export_url ); ?>" class="button button-secondary">
					<?php esc_html_e( 'Export CSV', 'marbak-word-count-analytics' ); ?>
				</a>
			</div>

			<p><?php esc_html_e( 'Shows word count totals and averages grouped by categories, tags, and custom taxonomies.', 'marbak-word-count-analytics' ); ?></p>

			<?php if ( empty( $rows ) ) : ?>
				<p><?php esc_html_e( 'No taxonomy terms matched the current filters.', 'marbak-word-count-analytics' ); ?></p>
			<?php else : ?>
				<div class="wocoan-table-wrap">
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Taxonomy', 'marbak-word-count-analytics' ); ?></th>
								<th><?php esc_html_e( 'Term', 'marbak-word-count-analytics' ); ?></th>
								<th><?php esc_html_e( 'Assigned Posts', 'marbak-word-count-analytics' ); ?></th>
								<th><?php esc_html_e( 'Total Words', 'marbak-word-count-analytics' ); ?></th>
								<th><?php esc_html_e( 'Average Words', 'marbak-word-count-analytics' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $rows as $row ) : ?>
								<tr>
									<td><?php echo esc_html( $row['taxonomy_label'] ); ?></td>
									<td><?php echo esc_html( $row['term_name'] ); ?></td>
									<td><?php echo esc_html( number_format_i18n( $row['assigned_posts'] ) ); ?></td>
									<td><?php echo esc_html( number_format_i18n( $row['total_words'] ) ); ?></td>
									<td><?php echo esc_html( number_format_i18n( $row['avg_words'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render Settings tab.
	 *
	 * @param array $settings Current settings.
	 * @return void
	 */
	protected function render_settings_tab( $settings ) {
		$public_post_types = get_post_types(
			array(
				'public' => true,
			),
			'objects'
		);
		?>
		<div class="wocoan-card">
			<h2><?php esc_html_e( 'Settings', 'marbak-word-count-analytics' ); ?></h2>

			<form method="post" action="options.php">
				<?php settings_fields( 'wocoan_settings_group' ); ?>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="wocoan_include_excerpt"><?php esc_html_e( 'Include excerpt', 'marbak-word-count-analytics' ); ?></label>
							</th>
							<td>
								<label>
									<input
										type="checkbox"
										id="wocoan_include_excerpt"
										name="wocoan_settings[include_excerpt]"
										value="1"
										<?php checked( ! empty( $settings['include_excerpt'] ) ); ?>
									/>
									<?php esc_html_e( 'Include post excerpts in future word counts.', 'marbak-word-count-analytics' ); ?>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="wocoan_strip_shortcodes"><?php esc_html_e( 'Strip shortcodes', 'marbak-word-count-analytics' ); ?></label>
							</th>
							<td>
								<label>
									<input
										type="checkbox"
										id="wocoan_strip_shortcodes"
										name="wocoan_settings[strip_shortcodes]"
										value="1"
										<?php checked( ! empty( $settings['strip_shortcodes'] ) ); ?>
									/>
									<?php esc_html_e( 'Remove shortcode markup before counting words.', 'marbak-word-count-analytics' ); ?>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Excluded post types', 'marbak-word-count-analytics' ); ?></th>
							<td>
								<fieldset>
									<?php foreach ( $public_post_types as $post_type ) : ?>
										<?php $is_checked = in_array( $post_type->name, $settings['excluded_post_types'], true ); ?>
										<label style="display:block; margin-bottom:6px;">
											<input
												type="checkbox"
												name="wocoan_settings[excluded_post_types][]"
												value="<?php echo esc_attr( $post_type->name ); ?>"
												<?php checked( $is_checked ); ?>
											/>
											<?php echo esc_html( $post_type->label . ' (' . $post_type->name . ')' ); ?>
										</label>
									<?php endforeach; ?>
								</fieldset>
								<p class="description">
									<?php esc_html_e( 'Choose public post types you want excluded from analysis.', 'marbak-word-count-analytics' ); ?>
								</p>
							</td>
						</tr>

						<tr>
							<th scope="row">
								<label for="wocoan_cleanup_on_uninstall"><?php esc_html_e( 'Cleanup on uninstall', 'marbak-word-count-analytics' ); ?></label>
							</th>
							<td>
								<label>
									<input
										type="checkbox"
										id="wocoan_cleanup_on_uninstall"
										name="wocoan_settings[cleanup_on_uninstall]"
										value="1"
										<?php checked( ! empty( $settings['cleanup_on_uninstall'] ) ); ?>
									/>
									<?php esc_html_e( 'Delete plugin settings when plugin is uninstalled.', 'marbak-word-count-analytics' ); ?>
								</label>
							</td>
						</tr>
					</tbody>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}