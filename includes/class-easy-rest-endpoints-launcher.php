<?php

/**
 * Load all the endpoints data and inicialize them. 
 * 
 * @link       http://example.com
 * @since      1.0.0
 *
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/includes
 */

/**
 * Load all the endpoints data and inicialize them.
 *
 * This class it handels how endpoints are loaded and which ones are inicialized on the API.
 *
 * @since      1.0.0
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/includes
 * @author     Samuel Ramos <samm.blackmail@gmail.com>
 */
class SD_Easy_REST_Endpoints_Launcher {
     
    /**
     * An instance of the DB handle object.
     * 
     * @since   1.0.0
     * @access  private
     * @var     object     $DB  An instance of the DB handle object. 
     */
    private $DB;

    /**
	 * Define the launcher.
	 *
	 * Defines a new object for DB interactions.
	 *
	 * @since    1.0.0
	 */
    public function __construct() {
        $this->DB = new SD_Easy_REST_DB();
    }

    /**
     * This function inicialize the active endpoints.
     * 
     * @since   1.0.0
     */
    public function launch_endpoints() {
        $active_endpoints = $this->DB->load_active_endpoints();

        if (empty($active_endpoints)) {
            return;
        }

        foreach ($active_endpoints as $endpoint_data) {
            register_rest_route(
                $endpoint_data->route_namespace,
                $endpoint_data->endpoint_route,
                json_decode($endpoint_data->endpoint_data,true)['endpoint_data']
            );
        }
    }
}