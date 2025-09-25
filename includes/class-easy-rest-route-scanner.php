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

            foreach ($this->server->get_routes($namespace) as $route => $endpoints_data) {
                $stripped_route = substr($route, 1);

                if ( $stripped_route === $namespace) {
                    continue;
                }

                $in_bd = $this->DB->is_in_bd($stripped_route);

                $active = $in_bd ? $this->DB->is_active_endpoint($stripped_route) : '1';

                $endpoint = str_replace( $namespace, '', $stripped_route );

                $route_data = array(
                    'route_namespace' => $namespace,
                    'endpoint_route' => $endpoint,
                    'data' => array(
                        'endpoints' => array(),
                    ),
                    'active' => $active,
                    'ID' => $this->DB->get_endpoint_id($stripped_route)
                );

                $stored_data = $in_bd ? json_decode($this->DB->get_endpoint_data($stripped_route)['endpoint_data'],true) : array();
                
                foreach ($endpoints_data as $request_no => $endpoint_data) {
                    $current_request_data = !empty($stored_data['endpoint_data'][$request_no]) ? $stored_data['endpoint_data'][$request_no] : array();

                    $callback = array_key_exists( 'callback', $endpoint_data) ? $endpoint_data['callback'] : false; 

                    if ($callback) {
                        $mirror = is_array($callback) ? new ReflectionClass( $callback[0]) : new ReflectionFunction( $callback);
                        
                        $filename = $mirror->getFileName();

                        $from_plugins = str_contains( $filename, WP_PLUGIN_DIR);

                        if (!$from_plugins) {
                            if (!array_key_exists($namespace, $this->core_routes)) {
                                $this->core_routes[$namespace] = array();
                            }

                            if(!in_array($endpoint, $this->core_routes[$namespace])) {
                                $this->core_routes[$namespace][] = $endpoint;
                            }
                        } else {
                            if ( $in_bd ) {
                                if (!array_key_exists($namespace, $this->self_routes)) {
                                    $this->self_routes[$namespace] = array();
                                }

                                if (!in_array($endpoint, $this->self_routes[$namespace])) {
                                    $this->self_routes[$namespace][] = $endpoint;
                                }
                            } else {
                                if (!array_key_exists($namespace, $this->third_party_routes)) {
                                    $this->third_party_routes[$namespace] = array();
                                }

                                if (!in_array($endpoint, $this->third_party_routes[$namespace])) {
                                    $this->third_party_routes[$namespace][] = $endpoint;
                                }                                
                            }
                        }

                        $endpoint_data['field_errors'] = array();

                        if (array_key_exists('callback', $current_request_data)) {
                            $stored_callback = $current_request_data['callback'];

                            try {
                                $endpoint_data['callback'] = $this->validate_callback( $stored_callback);
                            } catch (\Throwable $th) {
                                $endpoint_data['callback'] = $stored_callback;

                                $endpoint_data['field_errors']['callback'] = $this->_error_field_setter($callback[1]);
                            }
                        } else {
                            $endpoint_data['callback'] = $this->validate_callback( $callback);
                        }

                        if (array_key_exists( 'permission_callback', $endpoint_data) ) {                         
                            $permission_callback = array_key_exists( 'permission_callback', $endpoint_data) ? $endpoint_data['permission_callback'] : false; 
            
                            if (array_key_exists('permission_callback', $current_request_data)) {
                                try {
                                    $permission_callback = $this->validate_callback($current_request_data['permission_callback']);
                                } catch (\Throwable $th) {
                                    $endpoint_data['field_errors']['permission_callback'] = $this->_error_field_setter($permission_callback[1]);
                                    
                                    $permission_callback = $current_request_data['permission_callback'];
                                }         
                            } else {
                                $endpoint_data['permission_callback'] = $this->validate_callback($permission_callback);
                            }
                        }

                        if (array_key_exists('schema', $endpoint_data)) {
                            $endpoint_data['schema'] = is_callable($endpoint_data['schema']) ? $this->get_schema($endpoint_data['schema']) : $endpoint_data['schema'];
                        }

                        if (array_key_exists('allow_batch', $endpoint_data)) {
                            $allow_batch = array();

                            foreach ($endpoint_data['allow_batch'] as $key => $value) {
                                $batch = $value == '' ? 'false' : 'true';
                                
                                $allow_batch[$key] = $batch;
                            }

                            $endpoint_data['allow_batch'] = $allow_batch;
                        }

                        $route_data['data']['endpoints'][] = $endpoint_data;

                        $this->routes_data[ html_entity_decode( $stripped_route) ] = $route_data;
                    }
                }
            }   
        }
    }

    /**
     * Returns a message to be displayed on the UI.
     * 
     * This function is called when an error occurs, depending on the error is the resulting message.
     * 
     * @param string $method The name of the method that has info on the error occurred.
     * @return string returns a message to be displayed as a tooltip on the UI.
     */
    private function _error_field_setter($method) {
        if ($method == "error_instancing_object") {
            return __('There was an error, the callback object couldn\'t be instanced, check the code.', 'sd_easy-rest');
        } else if ($method == "no_method_found") {
            return __('There was an error, the method wasn\'t found, check the code.', 'sd_easy-rest');
        } else if ($method == "params_error") {
            return __('There was an error with the params, check the code.', 'sd_easy-rest');
        } else {
            return __('Unknown error occured, check the code.', 'sd_easy-rest');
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