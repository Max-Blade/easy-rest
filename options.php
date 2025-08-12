<?php

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

define( 'SD_EASY_REST_VERSION', '1.0.0' );

define('SD_EASY_REST_INCLUDES', SD_EASY_REST_DIR_PATH . 'includes/');

define('SD_EASY_REST_LANGUAGE_DIR', SD_EASY_REST_DIR_PATH . 'languages/');

define('SD_EASY_REST_ADMIN_PATH', SD_EASY_REST_DIR_PATH . 'admin/');
define('SD_EASY_REST_ADMIN_STYLE_URL', plugin_dir_url( __FILE__ ) . 'admin/css/');
define('SD_EASY_REST_ADMIN_SCRIPT_URL', plugin_dir_url( __FILE__ ) . 'admin/js/');

define('SD_EASY_REST_PUBLIC_PATH', SD_EASY_REST_DIR_PATH . 'public/');
define('SD_EASY_REST_PUBLIC_STYLE_URL', plugin_dir_url( __FILE__ ) . 'public/css/');
define('SD_EASY_REST_PUBLIC_SCRIPT_URL', plugin_dir_url( __FILE__ ) . 'public/js/');
define('SD_EASY_REST_DB_NAME', 'sd_easy_rest');