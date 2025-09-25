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
     * The name of the table in the DB.
     * 
     * @since   1.0.0
     * @access  protected
     * @var     string     $table_name  The name of the table in the DB. 
     */
    protected $table_name;

	/**
	 * An array that contains the endppoints stored in the BD.
	 * 
	 * @since 1.1.0
	 * @access private
	 * @var array $stored_endpoints Contains all the endpoints the ID is the keys and the values are a the concatenation of namespaces and routes. Also includes if they are active.
	 */
	private $stored_endpoints = array();

	/**
	 * Define the DB handler.
	 *
	 * Set the tablename for interactions with the DB.
	 *
	 * @since    1.0.0
	 */
	public function __construct() {
        global $wpdb;

        if (defined(SD_EASY_REST_DB_NAME)) {
            $this->table_name = $wpdb->prefix . SD_EASY_REST_DB_NAME;
        } else {
            $this->table_name = $wpdb->prefix . 'sd_easy_rest';
        }

		$this->_get_stored_endpoints();
	}

	/**
	 * Loads all the endpoints from the BD and if they are active.
	 * 
	 * @since 1.1.0
	 * @access private
	 * @return void
	 */
	private function _get_stored_endpoints() {
		global $wpdb;

		$sql = "SELECT ID, CONCAT(route_namespace,endpoint_route) AS 'route', active FROM $this->table_name";

		$results = $wpdb->get_results($sql, ARRAY_A);

		foreach ($results as $result) {
			$this->stored_endpoints[$result['route']] = $result;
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
	 * 
	 * @param int $id Is the id of the endpoind to write, if not included an new endpoint will be writed in the bd.
	 * 
	 * @return bool|WP_Error Returns the results of writing the data in the BD.
	 * */
	public function write_endpoint_data ( array $data, int $id = 0 ) {
		global $wpdb;

		if ( ! isset( $data['endpoint_details']['route_namespace'] ) || ! is_string( $data['endpoint_details']['route_namespace'] ) ) {
			return new WP_Error( 'missing_route_namespace', 'Field "route_namespace" It\'s needed and must be a string.' );
		}

		if ( ! isset( $data['endpoint_details']['endpoint_route'] ) || ! is_string( $data['endpoint_details']['endpoint_route'] ) ) {
			return new WP_Error( 'missing_endpoint_route', 'Field "endpoint_route" It\'s needed and must be a string.' );
		}

		if ( ! isset( $data['endpoint_details'] ) || ! is_array( $data['endpoint_details'] ) ) {
			return new WP_Error( 'missing_endpoint_data', 'Field "endpoint_data" It\'s needed and must be an array.' );
		}

		if ( (int) $id ) {
			$wpdb->update( $this->table_name, array(
				'route_namespace' => $data['endpoint_details']['route_namespace'],
				'endpoint_route' => $data['endpoint_details']['endpoint_route'],
				'active' => $data['active'],
				'endpoint_data' => json_encode($data['endpoint_details'])
			), array( 'ID' => $data['id']));
		} else {
			$wpdb->insert( $this->table_name, array(
				'route_namespace' => $data['endpoint_details']['route_namespace'],
				'endpoint_route' => $data['endpoint_details']['endpoint_route'],
				'endpoint_data' => json_encode($data['endpoint_details'])
			));
		}
		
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
	 * Retrieves endpoint data from the database based on endpoint_route.
	 * 
	 * The match condition is the concatenation of route_namespace and endpoint_route that matches the provided route.
	 *
	 * @since 		1.0.0
	 * 
	 * @param string $endpoint_route The endpoint route to match.
	 *
	 * @return array|bool An array of endpoint data or a string if found, or false if not found.
	 */
	public function get_endpoint_data ( string $endpoint_route ) {
		global $wpdb;

		$sql = "SELECT * FROM $this->table_name WHERE CONCAT(route_namespace, endpoint_route) = '{$endpoint_route}'";

		$endpoint_data = $wpdb->get_row($sql, ARRAY_A);

		if ($endpoint_data) {
			return $endpoint_data;
		} else {
			return false;
		}
	}

    /**
	 * Retrieves all endpoints.
	 *
	 * @since 		1.0.0
	 *
	 * @return array|bool An array of endpoint data if found, or false if not found.
	 */
    public function load_all_endpoints() {
        global $wpdb;

        $sql = "SELECT * FROM $this->table_name";

        $endpoints_data = $wpdb->get_results($sql, ARRAY_A);

        if (!empty($endpoints_data)) {
			return $endpoints_data;
		} else {
			return false;
		}
    }

	/**
	 * Retrives all the namespaces in the BD.
	 * 
	 * @since 		1.0.0
	 * 
	 * @return array|bool
	 */
	public function get_endpoints_namespaces() {
		global $wpdb;

		$sql = "SELECT DISTINCT route_namespace FROM $this->table_name;";

		$namespaces = $wpdb->get_results($sql, ARRAY_A);

		if( empty( $namespaces ) ) {
			return false;
		}

		return $namespaces;
	}

	/**
	 * Retrives all endpoints in determinated namespace.
	 * 
	 * @since 		1.0.0
	 * 
	 * @param string $endpoint_namespace 	The namespace to where the endpoints belong to.
	 * 
	 * @return array|bool Returns an array with all endpopints_routes in the namespace.
	 */
	public function get_endpoints_by_namespace ( string $endpoint_namespace) {
		global $wpdb;

		$endpoint_namespace = $wpdb->_escape($endpoint_namespace);

		$sql = "SELECT ID, endpoint_route FROM $this->table_name WHERE route_namespace = '$endpoint_namespace'";

		$endpoints_route = $wpdb->get_results($sql,ARRAY_A);

		if ( empty($endpoints_route)) {
			return false;
		} else {
			return $endpoints_route;
		}
	}

	/**
	 * Delete the endpoint matching the namecpace and endpoint route given.
	 * 
	 * @param string $namespace The namespace of the element.
	 * 
	 * @param string $endpoint The endpoint route of the element.
	 * 
	 * @return bool
	 */
	public function delete_endpoint( string $namespace, string $endpoint) {
		global $wpdb;

		$results = $wpdb->delete($this->table_name, array(
			'route_namespace' => $namespace,
			'endpoint_route' => $endpoint
		));

		if ($results) {
			return true;
		} else {
			return false;
		}
	}

	/**
	 * Checks wheter or not a given endpoint is registered in the DB.
	 * 
	 * @since 1.1.0
	 * 
	 * @param string $endpoint_route
	 * 
	 * @return bool
	 */
	public function is_in_bd( $endpoint_route = '' ) {
		return array_key_exists($endpoint_route, $this->stored_endpoints);
	}

	/**
	 * Checks wheter or not a given endpoint is active.
	 * 
	 * @since 1.1.0
	 * 
	 * @param string $endpoint_route
	 * 
	 * @return string
	 */
	public function is_active_endpoint( $endpoint_route = '' ) {
		return $this->is_in_bd($endpoint_route) ? $this->stored_endpoints[$endpoint_route]['active'] : '0';
	}

	/**
	 * Retrives the ID of a given endpoint.
	 * 
	 * @since 1.1.0
	 * 
	 * @param string $endpoint_route
	 * 
	 * @return string
	 */
	public function get_endpoint_id( $endpoint_route = '' ) {
		return $this->is_in_bd($endpoint_route) ? $this->stored_endpoints[$endpoint_route]['ID'] : '0';
	}
}