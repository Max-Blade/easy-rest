<?php

/**
 * Menu View Page.
 * 
 * Defines the view page for the menu in the admin
 * the file consist mostly in html
 * don't put logic in here. 
 *
 * @package    SD_Easy_REST
 * @subpackage SD_Easy_REST/admin-view
 * @author     Samuel Ramos <samm.blackmail@gmail.com>
 */

function sd_easy_rest_admin_page_view () {
    global $wp_rewrite;
    require_once ABSPATH . 'wp-admin/admin.php';

		$permalink_structure = get_option('permalink_structure');

    print_r($permalink_structure);
}