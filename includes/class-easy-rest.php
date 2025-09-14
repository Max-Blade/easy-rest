<?php

/**
 * The file that defines the core plugin class
 *
 * A class definition that includes attributes and functions used across both the
 * public-facing side of the site and the admin area.
 *
 * @link       http://example.com
 * @since      1.0.0
 *
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/includes
 */

/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin-specific hooks, and
 * public-facing site hooks.
 *
 * Also maintains the unique identifier of this plugin as well as the current
 * version of the plugin.
 *
 * @since      1.0.0
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/includes
 * @author     Your Name <email@example.com>
 */
class SD_Easy_REST {

	/**
	 * The loader that's responsible for maintaining and registering all hooks that power
	 * the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      SD_Easy_REST_Loader    $loader    Maintains and registers all hooks for the plugin.
	 */
	protected $loader;

	/**
	 * The unique identifier of this plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $plugin_name    The string used to uniquely identify this plugin.
	 */
	protected $plugin_name;

	/**
	 * The current version of the plugin.
	 *
	 * @since    1.0.0
	 * @access   protected
	 * @var      string    $version    The current version of the plugin.
	 */
	protected $version;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
		if ( defined( 'SD_EASY_REST_VERSION' ) ) {
			$this->version = SD_EASY_REST_VERSION;
		} else {
			$this->version = '1.0.0';
		}

		if (defined(SD_EASY_REST_PLUGIN_NAME)) {
			$this->plugin_name = SD_EASY_REST_PLUGIN_NAME;
		} else {
			$this->plugin_name = 'easy-rest';
		}
		
		$this->load_dependencies();
		$this->set_locale();
		$this->define_basic_hooks();
		$this->define_admin_hooks();
	}

	/**
	 * Load the required dependencies for this plugin.
	 *
	 * Include the following files that make up the plugin:
	 *
	 * - SD_Easy_REST_Loader. Orchestrates the hooks of the plugin.
	 * - SD_Easy_REST_i18n. Defines internationalization functionality.
	 * - SD_Easy_REST_Admin. Defines all hooks for the admin area.
	 * - SD_Easy_REST_Public. Defines all hooks for the public side of the site.
	 *
	 * Create an instance of the loader which will be used to register the hooks
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function load_dependencies() {

		/**
		 * The class responsible for orchestrating the actions and filters of the
		 * core plugin.
		 */
		require_once SD_EASY_REST_INCLUDES . 'class-easy-rest-loader.php';

		/**
		 * The class responsible for defining internationalization functionality
		 * of the plugin.
		 */
		require_once SD_EASY_REST_INCLUDES . 'class-easy-rest-i18n.php';

		/**
		 * The class responsible for defining all actions that occur in the admin area.
		 */
		require_once SD_EASY_REST_ADMIN_PATH . 'class-easy-rest-admin.php';

		/**
		 * The class responsible for sacnning all existing endpoints.
		 */
		require_once SD_EASY_REST_ADMIN_PATH . 'class-easy-rest-route-scanner.php';

		/**
		 * The class Responsable for DB interactions.
		 */
		require_once SD_EASY_REST_INCLUDES . 'class-easy-rest-db.php';

		/**
		 * The class Responsable launching and inicializing custom endpoints.
		 */
		require_once SD_EASY_REST_INCLUDES . 'class-easy-rest-endpoints-launcher.php';

		$this->loader = new SD_Easy_REST_Loader();

	}

	/**
	 * Define the locale for this plugin for internationalization.
	 *
	 * Uses the SD_Easy_REST_i18n class in order to set the domain and to register the hook
	 * with WordPress.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function set_locale() {

		$plugin_i18n = new SD_Easy_REST_i18n();

		$this->loader->add_action( 'plugins_loaded', $plugin_i18n, 'load_plugin_textdomain' );

	}

	/**
	 * Register all of the hooks related to the admin area functionality
	 * of the plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_admin_hooks() {
		$plugin_admin = new SD_Easy_REST_Admin( $this->get_plugin_name(), $this->get_version() );
		
		if ( array_key_exists('page', $_REQUEST ) && $_REQUEST['page'] === $this->plugin_name ) {
			$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
			$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
			$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'inicialize_js_data');
		}

		if (array_key_exists( 'action', $_REQUEST)) {
			$this->loader->add_action( 'wp_ajax_get_endpoints_routes', $plugin_admin, 'get_endpoints_route');
			$this->loader->add_action( 'wp_ajax_get_endpoint_data', $plugin_admin, 'get_endpoint_data');
			$this->loader->add_action( 'wp_ajax_update_endpoint_data', $plugin_admin, 'update_endpoint_data');
			$this->loader->add_action( 'wp_ajax_create_endpoint_data', $plugin_admin, 'create_endpoint_data');
			$this->loader->add_action( 'wp_ajax_delete_endpoint_data', $plugin_admin, 'delete_endpoint_data');
		}

		$this->loader->add_action( 'admin_menu', $plugin_admin, 'create_menu_entry');
	}

	/**
	 * Register all of the hooks that don't fall into the admin area
	 *
	 * @since    1.0.0
	 * @access   private
	 */
	private function define_basic_hooks() {

		$launcher = new SD_Easy_REST_Endpoints_Launcher();

		$this->loader->add_action( 'rest_api_init', $launcher, 'launch_endpoints', 99 );
	}

	/**
	 * Run the loader to execute all of the hooks with WordPress.
	 *
	 * @since    1.0.0
	 */
	public function run() {
		$this->loader->run();
	}

	/**
	 * The name of the plugin used to uniquely identify it within the context of
	 * WordPress and to define internationalization functionality.
	 *
	 * @since     1.0.0
	 * @return    string    The name of the plugin.
	 */
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	/**
	 * The reference to the class that orchestrates the hooks with the plugin.
	 *
	 * @since     1.0.0
	 * @return    SD_Easy_REST_Loader    Orchestrates the hooks of the plugin.
	 */
	public function get_loader() {
		return $this->loader;
	}

	/**
	 * Retrieve the version number of the plugin.
	 *
	 * @since     1.0.0
	 * @return    string    The version number of the plugin.
	 */
	public function get_version() {
		return $this->version;
	}

}
