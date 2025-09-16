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

                    $from_plugins = str_contains( $filename, WP_PLUGIN_DIR);

                    $in_bd = false;

                    if (!$from_plugins) {
                        $this->core_routes[$namespace][] = $endpoint;
                    } else {
                        $in_bd = $this->DB->is_in_bd($stripped_route);
                        if ( $in_bd ) {
                            $this->self_routes[$namespace][] = $endpoint;
                        } else {
                            $this->third_party_routes[$namespace][] = $endpoint;
                        }
                    }

                    $endpoint_data[0]['callback'] = $this->validate_callback( $callback);

                    if (array_key_exists( 'permission_callback', $endpoint_data[0]) ) {
                        $endpoint_data[0]['permission_callback'] = $this->validate_callback($endpoint_data[0]['permission_callback']);
                    }

                    if (array_key_exists('schema', $endpoint_data[0])) {
                        $endpoint_data[0]['schema'] = $this->get_schema($endpoint_data[0]['schema']);
                    }

                    if (array_key_exists('allow_batch', $endpoint_data[0])) {
                        $endpoint_data[0]['allow_batchs'] = 'batches';
                    }
                    
                    $active = $in_bd ? $this->DB->is_active_endpoint($stripped_route) : '1';

                    $route_data = array(
                        'route_namespace' => $namespace,
                        'endpoint_route' => $endpoint,
                        'endpoint_data' => json_encode( array(
                            'route_namespace' => $namespace,
                            'endpoint_route' => $endpoint,
                            'endpoint_data' => $endpoint_data[0],
                        )),
                        'active' => $active,
                    );

                    $this->routes_data[ html_entity_decode( $stripped_route) ] = $route_data;
                }
            }   
        }
    }

    /**
     * Execute the callback to get the schema.
     * 
     * @param callable $callback
     * 
     * @return array|WP_Error
     */
    private function get_schema ($callback) {
        try {
            return call_user_func($callback);
        } catch (\Throwable $th) {
            return new WP_Error( $th->getCode(), $th->getMessage());
        }
    }

    /**
     * Validates the callback.
     * 
     * @since 1.1.0
     * @param callable $callback
     * @return string|array
     */
    private function validate_callback ($callback) {
        if ( is_array($callback)) {
            $permission_mirror = new ReflectionClass($callback[0]);

            $callback[0] = $permission_mirror->getName();
        } else if ( is_string($callback)) {
            $permission_mirror = new ReflectionFunction($callback);
            
            $callback = $permission_mirror->getName();
        } else if ( is_object($callback)) {
            $callback = 'Anonymous function given.';
        }

        return $callback;
    }

    /**
     * Returns an array with all the core routes.
     * 
     * @since 1.1.0
     * @return array
     */
    public function get_core_routes() {
        return $this->core_routes;
    }

    /**
     * Returns an array with all the routes defined or modified with this plugin.
     * 
     * @since 1.1.0
     * @return array
     */
    public function get_self_routes() {
        return $this->self_routes;
    }

    /**
     * Returns an array with all the third party routes.
     * 
     * @since 1.1.0
     * @return array
     */
    public function get_third_party_routes() {
        return $this->third_party_routes;
    }

    /**
     * Returns the data obout the given route.
     * 
     * @since 1.1.0
     * @param string $route
     * @return array
     */
    public function get_endpoint_data( string $route ) {
        return $this->routes_data[$route];
    }
}