<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/admin
 * @author     Your Name <email@example.com>
 */
class SD_Easy_REST_Admin {

	/**
	 * The ID of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $plugin_name    The ID of this plugin.
	 */
	private $plugin_name;

	/**
	 * The version of this plugin.
	 *
	 * @since    1.0.0
	 * @access   private
	 * @var      string    $version    The current version of this plugin.
	 */
	private $version;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since    1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

	}

	private function view_loader() {
		require_once SD_EASY_REST_ADMIN_PATH . 'easy-rest-admin-view.php';
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in SD_Easy_REST_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The SD_Easy_REST_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_style( $this->plugin_name, SD_EASY_REST_ADMIN_STYLE_URL . 'easy-rest-admin.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {

		/**
		 * This function is provided for demonstration purposes only.
		 *
		 * An instance of this class should be passed to the run() function
		 * defined in SD_Easy_REST_Loader as all of the hooks are defined
		 * in that particular class.
		 *
		 * The SD_Easy_REST_Loader will then create the relationship
		 * between the defined hooks and the functions defined in this
		 * class.
		 */

		wp_enqueue_script( $this->plugin_name, SD_EASY_REST_ADMIN_SCRIPT_URL . 'easy-rest-admin.js', array( 'jquery' ), $this->version, false );

	}

	/**
	 * Write the endpoints data in the bd as json.
	 *
	 * @since 		1.0.0
	 *
	 * @param array $data Is an array holding the data for the endpoints.
	 *                   This array mirrors the structure of `register_rest_route()`.  Each element represents an endpoint and contains:
	 *                   - `'route_namespace'`: The namespace for the route.
	 *                   - `'endpoint_route'`: The route path.
	 *                   - `'endpoint_data'`: An associative array defining the endpoint's behavior, similar to the arguments passed to `register_rest_route()`.
	 * */
	public function write_endpoint_data ( array $data ) {
		global $wpdb;

		$table_name = $wpdb->prefix . SD_EASY_REST_DB_NAME;

		if ( ! isset( $data['route_namespace'] ) || ! is_string( $data['route_namespace'] ) ) {
			return new WP_Error( 'missing_route_namespace', 'Field "route_namespace" It\'s needed and must be a string.' );
		}

		if ( ! isset( $data['endpoint_route'] ) || ! is_string( $data['endpoint_route'] ) ) {
			return new WP_Error( 'missing_endpoint_route', 'Field "endpoint_route" It\'s needed and must be a string.' );
		}

		if ( ! isset( $data['endpoint_data'] ) || ! is_array( $data['endpoint_data'] ) ) {
			return new WP_Error( 'missing_endpoint_data', 'Field "endpoint_data" It\'s needed and must be an array.' );
		}

		$wpdb->insert( $table_name, array(
			'route_namespace' => $data['route_namespace'],
			'endpoint_route' => $data['endpoint_route'],
			'endpoint_data' => json_encode($data)
		));

		// Check if the values where Inserted Correctly.
		if ( $wpdb->last_error ) {
			return new WP_Error(
				'insert_failed',
				"Error at insert data in the bd: " . $wpdb->last_error
			);
		}

		return true;
	}


	/**
	 * Retrieves endpoint data from the database based on route_namespace and endpoint_route.
	 *
	 * @since 		1.0.0
	 * ble.
	 * @param string $route_namespace The route namespace to match.
	 * @param string $endpoint_route The endpoint route to match.
	 *
	 * @return array|bool An array of endpoint data if found, or false if not found.
	 */
	public function get_endpoint_data (string $route_namespace, string $endpoint_route ) {
		global $wpdb;

		$table_name = $wpdb->prefix . SD_EASY_REST_DB_NAME;

		$sql = "SELECT * FROM $table_name WHERE route_namespace = '{$route_namespace}' AND endpoint_route = '{$endpoint_route}'";

		$endpoint_data = $wpdb->get_results($sql);

		if (!empty($endpoint_data)) {
			return $endpoint_data;
		} else {
			return false;
		}
	}

	/**
	 * Creates the admin menu and defines the callback to the admin page
	 * 
	 * @return void
	 * @since		1.0.0
	 */
	public function create_menu_entry() {
		$this->view_loader();

		add_menu_page(
			'easy-rest',
			'Easy REST',
			'manage_options',
			'easy-rest',
			'sd_easy_rest_admin_page_view',
			'dashicons-share',
			2
		);
	}


}
