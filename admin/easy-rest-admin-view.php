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

/**
 * This function handles the view.
 * 
 * @param array $basic_data The basic endpoints data consist on an array of all namespaces in the BD.
 * 
 * @return void
 */
function sd_easy_rest_admin_page_view ( array $basic_data = array()) {
	ob_start();
	?>
		<div class="warp">
			<h2 class="text-center">
				<?php esc_html_e('Easy REST', 'sd_easy-rest'); ?>
			</h2>
			<hr />
			<h3 class="text-center">
				<?php esc_html_e('Endpoints namespaces', 'sd_easy-rest'); ?>
			</h3>
			<ul class="stripped-list">
				<?php foreach ($basic_data as $endpoint_namespace) {
					?>
						<li class="namespace dashicons-before dashicons-arrow-right"
							data-route-namespace="<?php esc_attr_e($endpoint_namespace['route_namespace']);?>"	
						>
							<?php esc_html_e($endpoint_namespace['route_namespace']); ?>
						</li>
					<?php
				} ?>
			</ul>
		</div>
	<?php
	$output = ob_get_clean();
	echo ($output);
}