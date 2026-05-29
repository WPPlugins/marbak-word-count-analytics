<?php
/**
 * Main plugin bootstrap class.
 *
 * @package MarbakWordCountAnalytics
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
class WOCOAN_Plugin {

	/**
	 * Loader instance.
	 *
	 * @var WOCOAN_Loader
	 */
	protected $loader;

	/**
	 * Admin instance.
	 *
	 * @var WOCOAN_Admin
	 */
	protected $admin;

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
	 * Reports instance.
	 *
	 * @var WOCOAN_Reports
	 */
	protected $reports;

	/**
	 * Export instance.
	 *
	 * @var WOCOAN_Export
	 */
	protected $export;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->load_dependencies();
		$this->define_hooks();
	}

	/**
	 * Load plugin dependencies.
	 *
	 * @return void
	 */
	private function load_dependencies() {
		$this->loader   = new WOCOAN_Loader();
		$this->settings = new WOCOAN_Settings();
		$this->counter  = new WOCOAN_Counter( $this->settings );
		$this->query    = new WOCOAN_Query( $this->settings );
		$this->reports  = new WOCOAN_Reports( $this->settings, $this->counter, $this->query );
		$this->export   = new WOCOAN_Export( $this->reports );
		$this->admin    = new WOCOAN_Admin( $this->settings, $this->reports );
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	private function define_hooks() {
		$this->loader->add_action( 'admin_menu', $this->admin, 'register_admin_menu' );
		$this->loader->add_action( 'admin_init', $this->settings, 'register_settings' );
		$this->loader->add_action( 'admin_enqueue_scripts', $this->admin, 'enqueue_assets' );
		$this->loader->add_action( 'admin_post_wocoan_export_csv', $this->export, 'handle_export' );
	}

	/**
	 * Run plugin hooks.
	 *
	 * @return void
	 */
	public function run() {
		$this->loader->run();
	}
}