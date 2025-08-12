<?php

/**
 * Define the DB handler and operations.
 *
 * Defines the DB interface for basic ops.
 *
 * @since      1.0.0
 *
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/includes
 */

/**
 * Defines the basic class for interactions with DB.
 *
 * @since      1.0.0
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/includes
 * @author     Samuel Ramos <samm.blackmail@gmail.com>
 */

class SD_Easy_REST_DB {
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
     * The name of the table in the DB.
     * 
     * @since   1.0.0
     * @access  protected
     * @var     string     $table_name  The name of the table in the DB. 
     */
    protected $table_name;

	/**
	 * Define the core functionality of the plugin.
	 *
	 * Set the plugin name and the plugin version that can be used throughout the plugin.
	 * Load the dependencies, define the locale, and set the hooks for the admin area of the site.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
        global $wpdb;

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

        if (defined(SD_EASY_REST_DB_NAME)) {
            $this->table_name = $wpdb->prefix . SD_EASY_REST_DB_NAME;
        } else {
            $this->table_name = $wpdb->prefix . 'sd_easy_rest';
        }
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

		$endpoint_data = $wpdb->get_results($sql)[0];

		if (!empty($endpoint_data)) {
			return $endpoint_data;
		} else {
			return false;
		}
	}
}