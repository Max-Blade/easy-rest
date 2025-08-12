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

		self::_set_permalink_structure();
	}

	/**
	 * Create the basic db structure to store endpoints data.
	 *
	 * Create the Table to store the data about endpoints, Main fields are:
	 * ID int,
	 * route_namespace varchar(255),
	 * endpoint_route varchar(255),
	 * active tinyint default = 0,
	 * endpoint_data text
	 *
	 * @since    1.0.0
	 */
	private static function _create_db() {
		global $wpdb;

		$table_name = $wpdb->prefix . SD_EASY_REST_DB_NAME;

		$sql = "CREATE TABLE IF NOT EXISTS {$table_name} (
			`ID` INT NOT NULL AUTO_INCREMENT,
			`route_namespace` VARCHAR(255) NOT NULL,
			`endpoint_route` VARCHAR(255) NOT NULL,
			`endpoint_data` TEXT CHARACTER SET utf8 COLLATE utf8_bin NOT NULL,
			`active` BOOLEAN DEFAULT FALSE,
			`date_created` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        	`last_modified` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (`ID`)
		)
			DEFAULT CHARACTER SET = utf8;
		";

		require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    	dbDelta($sql);

		$db_error = !empty($wpdb->last_error);

		if ($db_error) {
			error_log("Error creating table: " . $wpdb->last_error); // Log the error
		}
	}
	
	/**
	 * Sets the right permalink structure.
	 * 
	 * Sets the Permalinks Structure to /%postname%/ 
	 * 
	 * @since 		1.0.0
	 */
	private static function _set_permalink_structure() {
		require_once ABSPATH . 'wp-admin/admin.php';

		$permalink_structure = get_option('permalink_structure');

		if ($permalink_structure !== '/%postname%/') {
			$permalink_structure = sanitize_option('permalink_structure','/%postname%/');

			$wp_rewrite->set_permalink_structure( $permalink_structure );

			$structure_updated = true;
		}
	}

}
