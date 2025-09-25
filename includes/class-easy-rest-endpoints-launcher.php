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
	 * @since       1.0.0
	 */
    public function __construct() {
        $this->DB = new SD_Easy_REST_DB();
    }

    /**
     * Validates the provided parameter value.
     *
     * @since       1.0.0
     * 
     * @access private
     * 
     * @param mixed $param The variable to be validated.
     *
     * @return mixed|bool  Returns a bollean if the param is not valid,
     *                     If is valid returns the param.
     */
    private function _validate_param($param) {
        if($param !== null) {
            return $param;
        } else {
            return false;
        }
    }

    /**
     * Rejects the connection in case of a missing param validate method.
     *
     * @since       1.0.0
     * 
     * @param mixed $param
     * 
     * @return bool
     */
    public function refuse_connection($param) {
        return false;
    }

    /**
     * Handles the case where a class couldn't be instanced.
     *
     * This function is called when a class couldn't be instanced.
     * It returns a standard WP_REST_Response with a helpful message and a detailed print of the request
     * for debugging purposes.
     *
     * @since       1.0.0
     * 
     * @param WP_REST_Request $request The request object.
     * 
     * @return WP_REST_Response A WP_REST_Response object containing an error message and request details.
     */
    public function error_instancing_object($request) {
        $route =  $request->get_route();

        $callback = json_decode( $this->DB->get_endpoint_data( substr( $route, 1))['endpoint_data'], true)['endpoint_data']['callback'];
        
        $error = $this->_validate_callback($callback, false,true);

        return new WP_REST_Response(array(
            'message' => 'The object couldn\'t be instanced.',
            'error' => print_r($error,true),
        ), 200);
    }

    /**
     * Handles the case where no method or class is found by the provided name.
     *
     * This function is called when a request for a method or class that doesn't exist is made.
     * It returns a standard WP_REST_Response with a helpful message and a detailed print of the request
     * for debugging purposes.
     *
     * @since       1.0.0
     * 
     * @param WP_REST_Request $request The request object.
     * 
     * @return WP_REST_Response A WP_REST_Response object containing an error message and request details.
     */
    public function no_method_found($request) {
        return new WP_REST_Response(array(
            'message' => 'No method or class was found by that name.',
            'request' => serialize($request)
        ), 200);
    }

        /**
     * Handles the case of an error at the params.
     *
     * @since       1.0.0
     * 
     * @param WP_REST_Request $request The request object.
     * 
     * @return WP_REST_Response A WP_REST_Response object containing an error message and request details.
     */
    public function params_error($request) {
        return new WP_REST_Response(array(
            'message' => 'Error to instance the class, check the params.',
            'request' => serialize($request)
        ), 200);
    }

    /**
     * Validates a callback string, attempting to resolve it as a class and method.
     *
     * The callback string should be in the format 'Class_method,Method_name'.
     * If the specified class and method exist, an instance of the class is created
     * and returned along with the method name. If not, the method 'no_method_found'
     * is called on the current object and returned.  If the callback is a simple
     * callable (function or string), it is returned as is.
     *
     * @since       1.0.0
     * 
     * @access      private
     * 
     * @param string $callback The callback string to validate.
     * 
     * @param bool $is_param A boolean to check whether or not the callback to validate is part of the params in the request. 
     *
     * @param bool $debug A boolean to output some errors.
     * 
     * @return array|string An array containing the instantiated object and method name,
     *                     or a string representing the callback if it's a simple callable.
     *                     Returns the method 'no_method_found' if the class and method are not found.
     *                     If $is_param is true then returns the method 'refuse_connection'.
     */
    private function _validate_callback ( string $callback, bool $is_param = false, bool $debug = false ) {
            
        // Callback is a string of a function or a class name and the method separated by ',' the followin format 'Class_method,Method_name' 
        if (!function_exists($callback)) {
            $parts = explode(',',$callback);
            
            $class_name_and_params = explode( ':', $parts[0]);

            $class_name = $class_name_and_params[0];

            $method = $parts[1];

            if (count($parts) === 2 && method_exists($class_name, $method)) {
                // The ':' character will define params for instance the class don't add it if not needed.
                // This is the correct format 'My_Class:param1:param2'
                if (count($class_name_and_params) >= 2) {
                    $params = array_slice($class_name_and_params,1);

                    $checked_params = array();
                    
                    $params_error = false;

                    foreach ($params as $param) {
                        $param = $this->_validate_param($param);

                        if ( $param ) {
                            $checked_params[] = $param;
                        } else {
                            $params_error = true;
                            break;
                        }
                    }

                    if ($params_error) {
                        return array( $this, 'params_error' );
                    }

                    try {
                        $reflection = new ReflectionClass($class_name);

                        $instance = $reflection->newInstance(...$checked_params);
                    } catch (\Throwable $error) {
                        $error_instance = new WP_Error( 'error_instancing_object', 'The object couldn\'t be instanced. \n ' . $error->getMessage());

                        return $debug ? $error_instance : array( $this, 'error_instancing_object');
                    }
                } else {
                    try {
                        $instance = new $class_name;
                    } catch (\Throwable $error) {
                        $error_instance = new WP_Error( 'error_instancing_object', 'The object couldn\'t be instanced. \n' . $error->getMessage());
                        
                        return $debug ? $error_instance : array( $this, 'error_instancing_object');
                    }
                } 
                
                return array( $instance, $method);
            } else {
                return $is_param ? array( $this, 'refuse_connection') : array( $this, 'no_method_found');
            }
        } else {
            return $callback;
        }
    }

    /**
     * This function inicialize the endpoints.
     * 
     * This function register all endpoints using register_rest_route function,
     * If no callback methods or functions are found returns a error message and the data of the request,
     * if the validate_callback isn't found rejects the request. 
     * 
     * IF the endpoint is not active the route will be block by passing __return_false as permission callback.
     * 
     * @since   1.0.0
     */
    public function launch_endpoints() {
        $endpoints = $this->DB->load_all_endpoints();

        if (empty($endpoints)) {
            return;
        }

        $server = rest_get_server();
        $routes = $server->get_routes();

        foreach ($endpoints as $endpoint_data) {
            $route = '/' . $endpoint_data['route_namespace'] . $endpoint_data['endpoint_route'];

            $override = array_key_exists($route, $routes);

            $args = json_decode($endpoint_data['endpoint_data'],true)['endpoint_data'];

            $active = (bool)$endpoint_data['active'] ? true : false;

            $requests = array();

            foreach ($args as $request) {
                $request['callback'] = $this->_validate_callback($request['callback']);

                $request['permission_callback'] = $active ? $this->_validate_callback($request['permission_callback'], true) : '__return_false';

               if ( array_key_exists('schema', $request)) {
                    $schema_data = !is_array($request['schema']) ? json_decode( $request['schema'], true) : $request['schema'];

                    if (json_last_error() === JSON_ERROR_NONE) {
                        $schema = $schema_data;
                    } else {
                        $schema = array();
                    }
                } else {
                    $schema = array();
                }

                $request['schema'] = $schema;

                if ( array_key_exists('allow_batch', $request)) {
                    $allow_batch_data = !is_array($request['allow_batch']) ? json_decode( $request['allow_batch'], true) : $request['allow_batch'];

                    if (json_last_error() === JSON_ERROR_NONE) {
                        $allow_batch = $allow_batch_data;
                    } else {
                        $allow_batch = array();
                    }
                } else {
                    $allow_batch = array();
                }

                $request['allow_batch'] = $allow_batch;

                $new_args = array();

                foreach ($request['args'] as $key => $arg_data) {
                    if (array_key_exists('validate_callback', $arg_data)) {
                        $arg_data['validate_callback'] = $this->_validate_callback($arg_data['validate_callback'], true);
                    }

                    if (array_key_exists('sanitize_callback', $arg_data)) {
                        $arg_data['sanitize_callback'] = $this->_validate_callback($arg_data['sanitize_callback'], true);
                    }
                    
                    $new_args[$key] = $arg_data;
                }

                $request['args'] = $new_args;

                $requests[] = $request;
            }

            register_rest_route(
                $endpoint_data['route_namespace'],
                $endpoint_data['endpoint_route'],
                $requests,
                $override
            );
        }
    }
}