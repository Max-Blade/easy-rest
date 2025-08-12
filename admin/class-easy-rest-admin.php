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
