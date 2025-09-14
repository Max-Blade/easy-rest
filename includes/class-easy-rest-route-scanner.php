<?php

/**
 * The admin-specific functionality of the plugin.
 *
 * Defines the plugin name, version, and two examples hooks for how to
 * enqueue the admin-specific stylesheet and JavaScript.
 *
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/admin
 * @author     Samuel Ramos <sammm.blackmail@gmail.com>
 */

class SD_Easy_REST_Route_Scanner {
    /**
	 * An instance of WP_REST_Server to handle routes.
	 * 
	 * @since 	1.1.0
	 * @access 	private
	 * @var 	object 	   $server
	 */
	private $server;

    /**
     * An array containing all the third party plugins realated namespaces and endpoints.
     * 
     * @since   1.1.0
     * @access  private
     * @var     array      $third_party_routes
     */
    private $third_party_routes = array();

     /**
     * An array containing all core defined namespaces and endpoints.
     * 
     * @since   1.1.0
     * @access  private
     * @var     array       $core_routes
     */
    private $core_routes = array();

     /**
     * An array containing all custom namespaces and endpoints,
     * defined or modified with this plugin.
     * 
     * @since   1.1.0
     * @access  private
     * @var     array       $self_routes
     */
    private $self_routes = array();

    /**
     * An array that contains the information about each endpoint.
     * 
     * @since   1.1.0
     * @access  private
     * @var     array       $routes_data
     */
    private $routes_data = array();

    /**
     * An instance of the DB handle object.
     * 
     * @since   1.0.0
     * @access  private
     * @var     object     $DB 
     */
    private $DB;

    /**
     * Loads the routes of namespaces from the core and plugins.
     * 
     * @since   1.1.0
     */
    public function __construct( $DB ) {
        $this->server = rest_get_server();
        $this->DB = $DB;

        $namespaces = $this->server->get_namespaces();
        
        foreach ($namespaces as $namespace) {

            foreach ($this->server->get_routes($namespace) as $route => $endpoint_data) {
                $stripped_route = substr($route, 1);

                if ( $stripped_route === $namespace) {
                    continue;
                }

                $callback = array_key_exists( 'callback', $endpoint_data[0]) ? $endpoint_data[0]['callback'] : false; 
                
                if ($callback) {
                    $endpoint = str_replace( $namespace, '', $stripped_route );

                    $mirror = is_array($callback) ? new ReflectionClass( $callback[0]) : new ReflectionFunction( $callback);
                    
                    $filename = $mirror->getFileName();

                    if (!str_contains( $filename, WP_PLUGIN_DIR)) {
                        $this->core_routes[$namespace][] = $endpoint;
                    } else {
                        $in_bd = $this->DB->is_in_bd($stripped_route);
                        if ( $in_bd ) {
                            $this->self_routes[$namespace][] = $endpoint;
                        } else {
                            $this->third_party_routes[$namespace][] = $endpoint;
                        }
                    }

                    if ( $mirror instanceof ReflectionClass) {
                        $endpoint_data[0]['callback'][0] = $mirror->getName();
                    }

                    if (array_key_exists( 'permission_callback', $endpoint_data[0]) && is_array($endpoint_data[0]['permission_callback'])) {
                        $permission_mirror = new ReflectionClass($endpoint_data[0]['permission_callback'][0]);
                        $per = 
                        $endpoint_data[0]['permission_callback'][0] = $permission_mirror->getName();
                    } else if (array_key_exists( 'permission_callback', $endpoint_data[0]) && is_string($endpoint_data[0]['permission_callback'])) {
                        $permission_mirror = new ReflectionFunction($endpoint_data[0]['permission_callback']);
                        
                        $endpoint_data[0]['permission_callback'] = $permission_mirror->getName();
                    } else if (array_key_exists( 'permission_callback', $endpoint_data[0]) &&  is_object($endpoint_data[0]['permission_callback'])) {
                        $endpoint_data[0]['permission_callback'] = 'Anonim function given.';
                    }

                    $route_data = array(
                        'route_namespace' => $namespace,
                        'endpoint_route' => $endpoint,
                        'endpoint_data' => json_encode( array(
                            'route_namespace' => $namespace,
                            'endpoint_route' => $endpoint,
                            'endpoint_data' => $endpoint_data[0]
                        )),
                        'active' => "1",
                        'outher_endpoint' => "1"
                    );

                    $this->routes_data[ html_entity_decode( $stripped_route) ] = $route_data;
                }
            }   
        }
    }

    /**
     * Returns an array with all the core routes.
     * 
     * @return array
     */
    public function get_core_routes() {
        return $this->core_routes;
    }

    /**
     * Returns an array with all the routes defined or modified with this plugin.
     * 
     * @return array
     */
    public function get_self_routes() {
        return $this->self_routes;
    }

    /**
     * Returns an array with all the third party routes.
     * 
     * @return array
     */
    public function get_third_party_routes() {
        return $this->third_party_routes;
    }

    public function get_endpoint_data( string $route ) {
        $data = $this->routes_data[$route];
        return $data;
    }
}