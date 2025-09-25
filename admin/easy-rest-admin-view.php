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
			<div class="sd-easy-rest-heading">
				<h3 class="text-center" style="margin:2px 0 0 auto;">
					<?php esc_html_e('Easy REST', 'sd_easy-rest'); ?>
				</h3>
				<button class="btn btn-primary btn-sm add-endpoint" 
					data-toggle="tooltip"
					style="margin-left:auto;"
					title="<?php esc_attr_e('Add new Endpoint', 'sd_easy-rest'); ?>"
				>
					<span class="dashicons dashicons-plus"></span>
				</button>
			</div>
			
			<hr />

			<ul class="easy-rest-tab-menu nav nav-tabs">
				<li class="nav-tab nav-tab-active">
					<a href="#easy-rest-endpoints">
						<?php esc_html_e('Easy REST Endpoints', 'sd_easy-rest'); ?>
					</a>
				</li>
				<li class="nav-tab">
					<a href="#plugins-endpoints">
						<?php esc_html_e( 'Plugins Endpoints', 'sd_easy-rest'); ?>
					</a>
				</li>
				<li class="nav-tab">
					<a href="#core-endpoints">
						<?php esc_html_e( 'Core Endpoints', 'sd_easy-rest'); ?>
					</a>
				</li>
			</ul>

			<div class="tab-content">
				<div class="tab-pane active" id="easy-rest-endpoints">
					<h4 class="text-center sd-easy-rest-pane-header">
						<?php esc_html_e('Easy REST Routes', 'sd_easy-rest'); ?>
					</h4>
					<?php display_routes( $basic_data['self'], true); ?>
				</div>

				<div class="tab-pane" id="plugins-endpoints">
					<h4 class="text-center sd-easy-rest-pane-header">
						<?php esc_html_e('Third Party Plugins REST Routes', 'sd_easy-rest'); ?>
					</h4>
					<?php display_routes( $basic_data['other'], false); ?>
				</div>

				<div class="tab-pane" id="core-endpoints">
					<h4 class="text-center sd-easy-rest-pane-header">
						<?php esc_html_e('Core REST Routes', 'sd_easy-rest'); ?>
					</h4>
					<?php display_routes( $basic_data['core'], false); ?>
				</div>
			</div>
			
		</div>
	<?php
	$output = ob_get_clean();
	echo ($output);
}

function display_routes( array $endpoints_data, bool $delete_btn = false ) {
	$DB = new SD_Easy_REST_DB();

	ob_start();
	?>
		<ul class="stripped-list">
			<?php if (!empty($endpoints_data)):
				foreach ($endpoints_data as $namespace => $endpoints):
					$namespace = htmlspecialchars( $namespace);?>

					<li class="namespace-holder">
						<div  class="namespace" data-route-namespace="<?php echo($namespace);?>">
							<span id="namespace-icon-<?php echo($namespace);?>" class="namespace-icon dashicons-before dashicons-arrow-right"></span>
							<p class="namespace-title"><?php echo($namespace); ?></p>
						</div>
					
						<ul class="routes" id="namespace-list-<?php echo($namespace); ?>" style="display: none;">
							<?php foreach ($endpoints as $endpoint): 
								$endpoint = htmlspecialchars( $endpoint);

								if ($DB->is_in_bd( $namespace . $endpoint)) {
									$active = $DB->is_active_endpoint( $namespace. $endpoint);
								}
							?>
								<li class="endpoint-route">
									<div class="endpoint-data" style="margin: auto 0; width: 100%; <?php echo($active == "0" ? 'color: gray;': ''); ?>" data-endpoint="<?php echo($namespace . '|' . $endpoint); ?>">
										<span class="route-icon dashicons-before dashicons-arrow-right" id="<?php echo($endpoint); ?>"></span>
										<?php echo($endpoint); ?>
									</div>
									<?php if ($delete_btn): ?>
										<button data-route="<?php echo($namespace . '|' . $endpoint); ?>" style="margin: 5px; height: 10%;" class="btn btn-danger sd-remove-endpoint">
											<span class="dashicons dashicons-trash"></span>
										</button>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					</li>
				<?php endforeach;
			else: ?>
				<h5 class="text-center">
					<?php esc_html_e('No data.', 'sd_easy-rest'); ?>
				</h5>
			<?php endif;
			 ?>
		</ul>
	<?php
	$output = ob_get_clean();
	echo ($output);
}