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
     * An instance of the DB handle object.
     * 
     * @since   1.0.0
     * @access  private
     * @var     object     $DB  An instance of the DB handle object. 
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
		$endpoints_namespaces = $this->DB->get_endpoints_namespaces();

		sd_easy_rest_admin_page_view($endpoints_namespaces);
	}

	/**
	 * Register the stylesheets for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_styles() {
		wp_enqueue_style( 'bootstrap_css', SD_EASY_REST_ADMIN_STYLE_URL . 'bootstrap/css/bootstrap.min.css');

		wp_enqueue_style( $this->plugin_name, SD_EASY_REST_ADMIN_STYLE_URL . 'easy-rest-admin.css', array(), $this->version, 'all' );

	}

	/**
	 * Register the JavaScript for the admin area.
	 *
	 * @since    1.0.0
	 */
	public function enqueue_scripts() {
		wp_enqueue_script( 'bootstrap_js', SD_EASY_REST_ADMIN_STYLE_URL . 'bootstrap/js/bootstrap.min.js' );

		wp_enqueue_script( $this->plugin_name, SD_EASY_REST_ADMIN_SCRIPT_URL . 'easy-rest-admin.js', array( 'jquery' ), $this->version, false );
	}

	/**
	 * Defines the nonce for ajax interactions.
	 * 
	 * @since 	1.0.0
	 */
	public function inicialize_js_data() {
		$data = array(
			'adminUrl' => admin_url('admin-ajax.php'),
			'get_endpoints_nonce' => wp_create_nonce('get_endpoints_routes')
		);

		wp_localize_script(  $this->plugin_name, 'ajaxData', $data);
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
	 * Returns a JSON containing all the endpoints routes inside a given namespace.
	 * 
	 * @return never
	 */
	public function get_endpoints_route () {
		if (!wp_verify_nonce($_GET['nonce'],'get_endpoints_routes')) {
			die( __('Something whent wrong, invalid key. Contanct the admin', 'sd_easy-rest'));
		}

		$endpoints = $this->DB->get_endpoints_by_namespace($_GET['endpoint_namespace']);

		if (!$endpoints) {
			die(json_encode(array(
				'error' => true,
				'message' => 'Something whent wrong. There is no data.'
			)));
		} else {
			die(json_encode(array(
				'error' => false,
				'endpoints_routes' => $endpoints
			)));
		}
	}
}
