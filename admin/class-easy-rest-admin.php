<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * Loads the view and all the admin logic.
 *
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/admin
 * @author     Samuel Ramos <sammm.blackmail@gmail.com>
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
     * An instance of the DB handle object.
     * 
     * @since   1.0.0
     * @access  private
     * @var     object     $DB 
     */
    private $DB;

	/**
	 * Initialize the class and set its properties.
	 *
	 * @since      1.0.0
	 * @param      string    $plugin_name       The name of this plugin.
	 * @param      string    $version    The version of this plugin.
	 */
	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

		$this->DB = new SD_Easy_REST_DB();
	}

	/**
	 * The default response in case of not mattching nonce.
	 * 
	 * @return string
	 */
	private function _default_invalid_nonce_response() {
		return __('Something whent wrong, invalid key. Contanct the admin', 'sd_easy-rest');
	}

	/**
	 * The default response in case of not mattching nonce.
	 * 
	 * @return string
	 */
	private function _corrupted_data_response() {
		return json_encode(array((__('Something whent wrong, Endpoint Data is corrupted. Contanct the admin', 'sd_easy-rest'))));
	}
	/**
	 * Loads all view files.
	 * 
	 * @since 	1.0.0
	 * 
	 * @return void
	 */
	private function view_loader() {
		require_once SD_EASY_REST_ADMIN_PATH . 'easy-rest-admin-view.php';
	}

	/**
	 * This function will load all the vasic data that the view functions need.
	 * 
	 * @since 	1.0.0
	 * 
	 * @return void
	 */
	public function view_handler() {
		$scnr = new SD_Easy_REST_Route_Scanner( $this->DB );

		$endpoints_namespaces = array();

		$endpoints_namespaces['core'] = $scnr->get_core_routes();
		$endpoints_namespaces['other'] = $scnr->get_third_party_routes();
		$endpoints_namespaces['self'] = $scnr->get_self_routes();

		sd_easy_rest_admin_page_view($endpoints_namespaces);
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {
		wp_enqueue_style( 'bootstrap_css', SD_EASY_REST_ADMIN_STYLE_URL . 'bootstrap/css/bootstrap.min.css', array(), '5.3.3', false);

		wp_enqueue_style( $this->plugin_name, SD_EASY_REST_ADMIN_STYLE_URL . 'easy-rest-admin.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {
		wp_enqueue_script( 'bootstrap_js', SD_EASY_REST_ADMIN_STYLE_URL . 'bootstrap/js/bootstrap.min.js', array(), '5.3.3', false);

		wp_enqueue_script( $this->plugin_name, SD_EASY_REST_ADMIN_SCRIPT_URL . 'easy-rest-admin.js', array( 'jquery' ), $this->version, false );
		wp_enqueue_script( $this->plugin_name . 'tabs-menu', SD_EASY_REST_ADMIN_SCRIPT_URL . 'easy-rest-tabs.js', array( 'jquery' ), $this->version, false );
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
			array($this, 'view_handler'),
			'dashicons-share',
			2
		);
	}

	/**
	 * Sanitaze a field to the correct format.
	 * 
	 * @since 1.0.0
	 * 
	 * @param mixed $field Holds the raw data of the field to be sanitazed.
	 * 
	 * @param string $type A string containing the correct output type for the field.
	 * 
	 * @return mixed|bool Returns the sanitazed field. Returns false if no type is passed.
	 */
	private function _sanitaze_fields( mixed $field, string $type ) {
		switch ($type) {
			case 'id':
				$sanitazed_field = (int) $field;
				break;
			
			case 'text_field':
				$sanitazed_field = sanitize_text_field(str_replace(' ', '', (string) $field));
				break;
			
			case 'boolean_field':
				$sanitazed_field = $field == true;
				break;
			
			case 'args':
				$sanitazed_field = array();

				foreach ($field as $arg => $arg_data) {
					$arg_name = sanitize_text_field(str_replace(' ', '', (string) $arg));

					$sanitized_arg = array();

					foreach ($arg_data as $key => $value) {
						$sanitazed_key = sanitize_text_field(str_replace(' ', '', (string) $key));
						
						$sanitized_arg[$sanitazed_key] = sanitize_text_field(str_replace(' ', '', (string) $value));
					}
					
					$sanitazed_field[$arg_name] = $sanitized_arg;
				}

				break;

			default:
				return false;
		}

		return $sanitazed_field;
	}

	/**
	 * Sanitaze the data of the endpoints to be included in the DB, 
	 * If the data is missing or not matching the espected forat stops the proicess.
	 * 
	 * @param array $_data Raw data to be sanitized.
	 * 
	 * @param bool $create_endpoint A boolen to set whether or not a new endpoint is being created.
	 * 
	 * @return array Returns the data of the new endpoint to be included in the DB.
	 */
	private function _sanitaze_validate ( $_data, $create_endpoint = false ) {
		if ( !$create_endpoint ) {
			if (!(is_int((int) $_data['id']) && (int) ($_data['id']) > 0)) {
				die($this->_corrupted_data_response());
			} else {
				$id = $this->_sanitaze_fields($_data['id'], 'id');
			}
		} else {
			$id = 0;
		}	

		if (empty($_data['namespace'])) {
			die($this->_corrupted_data_response());
		} else {
			$namespace = $this->_sanitaze_fields($_data['namespace'], 'text_field');
		}

		if (empty($_data['endpoint'])) {
			die($this->_corrupted_data_response());
		} else {
			$endpoint = $this->_sanitaze_fields($_data['endpoint'], 'text_field');
		}

		$allowed_methods = array('GET', 'POST', 'PUT', 'DELETE');

		if (empty($_data['method']) || !in_array($_data['method'], $allowed_methods)) {
			die($this->_corrupted_data_response());
		}

		if (empty($_data['callback'])) {
			die($this->_corrupted_data_response());
		} else {
			$callback = $this->_sanitaze_fields($_data['callback'], 'text_field');
		}

		if (empty($_data['permission_callback'])) {
			die($this->_corrupted_data_response());
		} else {
			$permission_callback = $this->_sanitaze_fields($_data['permission_callback'], 'text_field');
		}

		if ( !array_key_exists('active', $_data) ) {
			die($this->_corrupted_data_response());
		} else {
			$active = $this->_sanitaze_fields($_data['active'], 'boolean_field');
		}

		if ( (array_key_exists('args',$_data) && empty($_data['args'])) || (array_key_exists('args',$_data) && !is_array($_data['args']))) {
			die($this->_corrupted_data_response());
		} else {
			$args = array_key_exists('args',$_data) ? $this->_sanitaze_fields($_data['args'], 'args') : array();
		}

		return array(
			'id' => $id,
			'active' => $active,
			'endpoint_details' => array(
				'route_namespace' => (string) $namespace,
				'endpoint_route' => (string) $endpoint,
				'endpoint_data' => array(
					'methods' => $_data['method'],
					'callback' => $callback,
					'permission_callback' => $permission_callback,
					'args' => $args
				)
			),
		);
	}

	/**
	 * Defines the nonce for ajax interactions and inicializes basic data.
	 * 
	 * @since 	1.0.0
	 */
	public function inicialize_js_data() {
		$data = array(
			'adminUrl' => admin_url('admin-ajax.php'),
			'get_endpoints_nonce' => wp_create_nonce('get_endpoints_routes'),
			'get_endpoint_data_nonce' => wp_create_nonce('get_endpoint_data'),
			'update_endpoint' => wp_create_nonce('update_endpoint_data'),
			'create_endpoint' => wp_create_nonce('create_endpoint_data'),
			'delete_endpoint' => wp_create_nonce('delete_endpoint_data'),
		);

		wp_localize_script(  $this->plugin_name, 'ajaxData', $data);
	}

	/**
	 * It handles the deletion of endpoints data.
	 * Returns whether or not the process was successful.
	 * 
	 * @return never
	 */
	public function delete_endpoint_data() {
		if (!wp_verify_nonce($_POST['nonce'],'delete_endpoint_data')) {
			die($this->_default_invalid_nonce_response());
		}

		[$namespace, $endpoint] = array_key_exists('endpoint', $_POST) ? $_POST['endpoint'] : false;

		if ( is_string($namespace) && is_string($endpoint) ) {
			$this->DB->delete_endpoint( $namespace, $endpoint );

			die(json_encode(array(
				'error' => false,
				'message' => __('Endpoint deleted correctly.', 'sd_easy-rest')
			)));
		} else {
			die(json_encode(array(
				'error' => true,
				'message' => __('Something whent wrong, missing Data.', 'sd_easy-rest')
			)));
		}
	}
	
	/**
	 * It handles the creation of endpoints.
	 * Returns whether or not the process was successful.
	 * 
	 * @return never
	 */
	public function create_endpoint_data() {
		if (!wp_verify_nonce($_POST['nonce'],'create_endpoint_data')) {
			die($this->_default_invalid_nonce_response());
		}

		$_data = array_key_exists('endpointData', $_POST) ? $_POST['endpointData'] : false;

		$endpoint_data = $this->_sanitaze_validate($_data, true);

		$results = $this->DB->write_endpoint_data($endpoint_data, $endpoint_data['id']);

		if (!is_wp_error($results)) {
			die(json_encode(array(
				'error' => false,
				'message' => __('Endpoint created correctly.', 'sd_easy-rest')
			)));
		} else {
			die(json_encode(array(
				'error' => true,
				'error_info' => $results,
				'message' => __('Something whent wrong. Writing data.', 'sd_easy-rest')
			)));
		}
	}

	/**
	 * It handles the update of endpoints data.
	 * Returns whether or not the process was successful.
	 * 
	 * @return never
	 */
	public function update_endpoint_data() {
		if (!wp_verify_nonce($_POST['nonce'],'update_endpoint_data')) {
			die($this->_default_invalid_nonce_response());
		}

		$_data = array_key_exists('endpointData', $_POST) ? $_POST['endpointData']: false;

		$endpoint_data = $this->_sanitaze_validate($_data);

		$results = $this->DB->write_endpoint_data($endpoint_data, $endpoint_data['id']);

		if (!is_wp_error($results)) {
			die(json_encode(array(
				'error' => false,
				'message' => __('Endpoint updated correctly.', 'sd_easy-rest')
			)));
		} else {
			die(json_encode(array(
				'error' => true,
				'error_info' => $results,
				'message' => __('Something whent wrong. Writing data.', 'sd_easy-rest')
			)));
		}
	}

	/**
	 * Returns a JSON containing all the endpoints routes inside a given namespace.
	 * 
	 * @return never
	 */
	public function get_endpoints_route () {
		if (!wp_verify_nonce($_GET['nonce'],'get_endpoints_routes')) {
			die($this->_default_invalid_nonce_response());
		}

		$namespace = array_key_exists('endpoint_namespace', $_GET) ? $_GET['endpoint_namespace'] : false;

		$endpoints = $namespace != false ? $this->DB->get_endpoints_by_namespace($namespace) : false;

		if (!$endpoints) {
			die(json_encode(array(
				'error' => true,
				'message' => __('Something whent wrong. There is no data.', 'sd_easy-rest')
			)));
		} else {
			die(json_encode(array(
				'error' => false,
				'endpoints_routes' => $endpoints
			)));
		}
	}

	/**
	 * Handle the ajax request and respond with a JSON containing all the data from an endpoint.
	 * 
	 * @return never
	 */
	public function get_endpoint_data() {
		if (!wp_verify_nonce($_GET['nonce'], 'get_endpoint_data')) {
			die($this->_default_invalid_nonce_response());
		}

		$namespace = array_key_exists('endpoint_namespace', $_GET) ? stripslashes($_GET['endpoint_namespace']) : false;
		$endpoint = array_key_exists('endpoint', $_GET) ? stripslashes($_GET['endpoint']) : false;

		if ($namespace != false && $endpoint != false ) {
			$endpoint_data = $this->DB->get_endpoint_data( $namespace . $endpoint);

			if (!$endpoint_data) {
				$scanner = new SD_Easy_REST_Route_Scanner($this->DB);

				$route = html_entity_decode( $namespace . $endpoint);

				$endpoint_data = $scanner->get_endpoint_data( $route );
			}
		} else {
			$endpoint_data = false;
		}

		if (!$endpoint_data) {
			die(json_encode(array(
				'error' => true,
				'message' => __('Something whent wrong. There is no data.', 'sd_easy-rest')
			)));
		} else {
			die(json_encode(array(
				'error' => false,
				'endpoint_data' => $endpoint_data
			)));
		}
	}
}
