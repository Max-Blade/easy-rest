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
     * Handles the case where no method or class is found by the provided name.
     *
     * This function is called when a request for a method or class that doesn't exist is made.
     * It returns a standard WP_REST_Response with a helpful message and a detailed print of the request
     * for debugging purposes.
     *
     * @since       1.0.0
     * 
     * @param WP_REST_Request $request The request object containing the requested method/class name.
     * 
     * @return WP_REST_Response A WP_REST_Response object containing an error message and request details.
     */
    public function no_method_found($request) {
        return new WP_REST_Response(array(
            'message' => 'No method or class was found by that name.',
            'request' => json_encode($request)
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
     * @return array|string An array containing the instantiated object and method name,
     *                     or a string representing the callback if it's a simple callable.
     *                     Returns the method 'no_method_found' if the class and method are not found.
     *                     If $is_param is true then returns the method 'refuse_connection'.
     */
    private function _validate_callback ( string $callback, bool $is_param = false ) {
            
        // Callback is a string of a function or a class name and the method separated by ',' the followin format 'Class_method,Method_name' 
        if (!function_exists($callback)) {
            $class_method = explode(',',$callback);

            if (count($class_method) === 2 && method_exists($class_method[0], $class_method[1])) {
                $instance = new $class_method[0];
                return array( $instance, $class_method[1]);
            } else {
                return $is_param ? array( $this, 'refuse_connection') : array( $this, 'no_method_found');
            }
        } else {
            return $callback;
        }
    }

    /**
     * This function inicialize the active endpoints.
     * 
     * This function register all active endpoints using register_rest_route function,
     * If no callback methods or functions are found returns a error message and the data of the request,
     * if the validate_callback isn't found rejects the request. 
     * 
     * @since   1.0.0
     */
    public function launch_endpoints() {
        $active_endpoints = $this->DB->load_active_endpoints();

        if (empty($active_endpoints)) {
            return;
        }

        foreach ($active_endpoints as $endpoint_data) {
            $args = json_decode($endpoint_data->endpoint_data,true)['endpoint_data'];
            
            $args['callback'] = $this->_validate_callback($args['callback']);
            
            $new_args = array();

            foreach ($args['args'] as $key => $arg_data) {
                if (array_key_exists('validate_callback', $arg_data)) {
                    $arg_data['validate_callback'] = $this->_validate_callback($arg_data['validate_callback'], true);
                }

                $new_args[$key] = $arg_data;
            }

            $args['args'] = $new_args;

            register_rest_route(
                $endpoint_data->route_namespace,
                $endpoint_data->endpoint_route,
                $args
            );
        }
    }
}