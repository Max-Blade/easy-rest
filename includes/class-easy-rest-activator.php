<?php

/**
 * Fired during plugin activation
 *
 * @link       https://github.com/Max-Blade/
 * @since      1.0.0
 *
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/includes
 */

/**
 * Fired during plugin activation.
 *
 * This class defines all code necessary to run during the plugin's activation.
 *
 * @since      1.0.0
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/includes
 * @author     Samuel Ramos <samm.blackmail@gmail.com>
 */
class SD_Easy_REST_Activator {

	/**
	 * Sets the basic data for the plugin at the time of activation
	 *
	 * @since    1.0.0
	 */
	public static function activate() {
		self::_create_db();
	}

	/**
	 * Create the basic db structure to store endpoints data.
	 *
	 * Create the Table to store the data about endpoints, Main fields are:
	 * ID int,
	 * route_namespace varchar(255),
	 * endpoint_route varchar(255),
	 * endpoint_data text
	 *
	 * @since    1.0.0
	 */
	private static function _create_db() {
		global $wpdb;

		$table_name = $wpdb->prefix . 'sd_easy_rest';

		$sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
			`ID` INT NOT NULL AUTO_INCREMENT PRIMARY_KEY,
			`route_namespace` VARCHAR(255) NOT NULL,
			`endpoint_route` VARCHAR(255) NOT NULL,
			`endpoint_data` TEXT NOT NULL,
			`date_created` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        	`last_modified` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
		)
			DEFAULT CHARACTER SET = utf8;
		";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    	dbDelta($sql);

		$db_error = !empty($wpdb->last_error);

		if ($db_error) {
			error_log("Error creating table: " . $wpdb->last_error); // Log the error
			add_action( 'admin_notices', function() {
			  ?>
			  <div class="error"><p><?php _e('Error creating the database table. Please check the server logs.', 'easy-rest') ?></p></div>
			  <?php
			 });
		}
	}

}
