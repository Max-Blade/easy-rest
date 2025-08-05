<?php

/**
 * The plugin bootstrap file
 *
 * This file is read by WordPress to generate the plugin information in the plugin
 * admin area. This file also includes all of the dependencies used by the plugin,
 * registers the activation and deactivation functions, and defines a function
 * that starts the plugin.
 *
 * @link              https://github.com/Max-Blade/
 * @since             1.0.0
 * @package           SD_Easy_REST
 *
 * @wordpress-plugin
 * Plugin Name:       Easy REST 
 * Plugin URI:        http://example.com/easy-rest-uri/
 * Description:       Allows you to easily build and extend your REST API by adding new endpoints without coding. Also helps you to manage and organize your endpoints. 
 * Version:           1.0.0
 * Author:            Samuel Ramos
 * Author URI:        https://github.com/Max-Blade/
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       easy-rest
 * Domain Path:       /languages
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define('SD_EASY_REST_DIR_PATH', plugin_dir_path( __FILE__ ));

require_once SD_EASY_REST_DIR_PATH . 'options.php';

/**
 * Currently plugin version.
 * Start at version 1.0.0 and use SemVer - https://semver.org
 * Rename this for your plugin and update it as you release new versions.
 */
define( 'SD_EASY_REST_VERSION', '1.0.0' );

/**
 * The code that runs during plugin activation.
 * This action is documented in includes/class-easy-rest-activator.php
 */
function activate_plugin_name() {
	require_once SD_EASY_REST_INCLUDES . 'class-easy-rest-activator.php';
	SD_Easy_REST_Activator::activate();
}

/**
 * The code that runs during plugin deactivation.
 * This action is documented in includes/class-easy-rest-deactivator.php
 */
function deactivate_plugin_name() {
	require_once SD_EASY_REST_INCLUDES . 'class-easy-rest-deactivator.php';
	SD_Easy_REST_Deactivator::deactivate();
}

register_activation_hook( __FILE__, 'activate_plugin_name' );
register_deactivation_hook( __FILE__, 'deactivate_plugin_name' );

/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require SD_EASY_REST_INCLUDES . 'class-easy-rest.php';

/**
 * Begins execution of the plugin.
 *
 * Since everything within the plugin is registered via hooks,
 * then kicking off the plugin from this point in the file does
 * not affect the page life cycle.
 *
 * @since    1.0.0
 */
function run_plugin_name() {

	$plugin = new SD_Easy_REST();
	$plugin->run();

}
run_plugin_name();
