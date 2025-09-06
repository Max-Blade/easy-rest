jQuery(document).ready(function ($) {
	var __ = wp.i18n.__;

	$('.namespace').on('click', function(e){
		const $element = $(this);
		
		const namespace = $element.data('route-namespace');
		
		const data = {
			action: 'get_endpoints_routes',
			nonce: ajaxData.get_endpoints_nonce,
			endpoint_namespace: namespace
		}

		$('[id="namespace-icon-'+namespace+'"]').remove();

		let $html = $('<span id="loading-icon" class="spinner is-active"></span>');
		$element.prepend($html);

		const $list = $('[id="namespace-list-'+namespace+'"]');
		
		if(!$list.length) {
			$.ajax({
				url: ajaxData.adminUrl,
				type: 'get',
				data: data,
				dataType: 'json',
				success: function(json) {
					$('#loading-icon').remove();

					if (json.error) {
						console.log(json.error);
					} else {
						const endpoints = json.endpoints_routes;
						
						let $list = $('<ul></ul>').attr('id', 'namespace-list-' + namespace).addClass('routes');
						
						endpoints.map((route) => {
							let $icoNText = `
								<div class="endpoint-data" style="margin:auto 0;" data-endpoint="${namespace}|${route.endpoint_route}">
									<span class="route-icon dashicons-before dashicons-arrow-right" id="${route.endpoint_route}"></span>
									${route.endpoint_route}
								</div>
								`;
							
							let $listItem = $('<li></li>')
							
							$listItem.addClass('endpoint-route');
							
							$listItem.html($icoNText);

							$listItem.on('click', '.endpoint-data',function(e) {
								getEndpointData(this);
							});

							const $removeButton = $('<button></button>')
								.attr('data-id', route.ID)
								.css({
									margin: '5px',
									height:	'10%'
								})
								.addClass('btn btn-danger sd-remove-endpoint')
								.html('<span class="dashicons dashicons-trash"></span>');

							$listItem.append($removeButton)

							$list.append($listItem);
						});

						$element.parent().append($list);

						const $icon = $('<span id="namespace-icon-'+namespace+'" class="namespace-icon dashicons-before dashicons-arrow-down"></span>');
						$element.prepend($icon);
					}
				},
				error : function(err) {
					console.error('Error: ' + err);
					console.log(err);
				}
			});
		} else {
			$('#loading-icon').remove();
			const $icon = $('<span id="namespace-icon-'+namespace+'" class="namespace-icon dashicons-before dashicons-arrow-down"></span>');
			$element.prepend($icon);
		}
	});

	$('.add-endpoint').on('click', function(e) {
		e.preventDefault();
		createModal({
			endpointData: {},
			endpointInnerData: {},
			newEndpoint: true
		});
	});

	function getEndpointData($this) {
		const $element = $($this);
		
		const [namespace,endpint] =  $element.data('endpoint').split('|');

		const data = {
			action: 'get_endpoint_data',
			nonce: ajaxData.get_endpoint_data_nonce,
			endpoint_namespace: namespace,
			endpoint: endpint
		}

		$.ajax({
			url: ajaxData.adminUrl,
			type: 'get',
			data: data,
			dataType: 'json',
			success: function (json) {
				if (json.error) {
					console.log(json.error);
				} else {
					const endpointData = json.endpoint_data;
					const endpointInnerData = JSON.parse(endpointData.endpoint_data).endpoint_data;

					createModal({
						endpointData: endpointData,
						endpointInnerData: endpointInnerData,
						newEndpoint: false
					})
				}
			},
			error: function(err) {
				console.error('Error: ' + err);
				console.log(err);
			}
		});
	}

	function addArgs($trigger, argData = {}) {
		const argName = Object.keys(argData).length ? Object.keys(argData)[0] : prompt(__('Input the arg name:', 'sd_easy-rest'));
		if (!argName) return;
		
		const $padre = $trigger === false ? $('.args-continer') : $trigger.parent();

		if ($padre.find(`[name="${argName}"]`).length > 0) {
			alert(__('Duplicated argument.', 'sd_easy-rest'));
			return;
		}

		const $container = $('<div></div>').addClass('arg-container').css({
			marginTop: '10px',
			padding: '10px',
			border: '1px solid #ccc',
			borderRadius: '5px',
			backgroundColor: '#f9f9f9'
		});

		const $title = $('<h5></h5>').text(argName).css({
			marginBottom: '8px',
			fontWeight: 'bold'
		});

		const InitValue = argData[argName] ? JSON.stringify(argData[argName], null, 2) : '{\n\n}';
		
		const $textarea = $('<textarea></textarea>')
			.attr('name', `args-${argName}`)
			.addClass('form-control')
			.css({marginBottom: '1%'})
			.val(InitValue);

		const $btnDelete = $('<button></button>')
			.addClass('btn btn-danger btn-sm')
			.html('<span class="dashicons dashicons-trash"></span>')
			.attr('data-toggle', 'tootip')
			.attr('title', __('Remove argument', 'sd_easy-rest'))
			.on('click', function () {
				$container.remove();
			});

		$container.append($title, $textarea, $btnDelete);
		$padre.append($container);
	}

	function createInput({ id, name, value, placeholder, label, tooltip }) {
		return `
			<div class="form-group sd-easy-rest-form-group">
				<label for="${id}" class="col-sm-2 control-label">
					<span data-toggle="tooltip" title="${tooltip}">${label}</span>
				</label>
				<div class="col-sm-10 sd-easy-rest-form">
					<input id="${id}" type="text" name="${name}" class="form-control" value="${value}" placeholder="${placeholder}">
				</div>
			</div>
			<hr/>
		`;
	}

	function createSelect({ id, name, options, selected, label, tooltip }) {
		const opts = options.map(opt => {
			if (name === 'active') {
				let optText = opt == '1' ? __('Enable') : __('Disable');

				return `<option value="${opt}" ${opt === selected ? 'selected' : ''}>${optText}</option>`;
			} else {
				return `<option value="${opt}" ${opt === selected ? 'selected' : ''}>${opt}</option>`;
			}
		}).join('');

		return `
			<div class="form-group sd-easy-rest-form-group">
				<label for="${id}" class="col-sm-2 control-label">
					<span data-toggle="tooltip" title="${tooltip}">${label}</span>
				</label>
				<div class="col-sm-10 sd-easy-rest-form">
					<select id="${id}" name="${name}" class="form-control">${opts}</select>
				</div>
			</div>
			<hr/>
		`;
	}

	function createModal({ endpointData, endpointInnerData, newEndpoint }) {
		const $modal = $('<div></div>').addClass('sd-easy-rest-modal');
		const $form = $('<form></form>').addClass('modal-content sd-endpoint-details');

		$modal.on('click', function (e) {
			if ($(e.target).hasClass('sd-close-btn') || $(e.target).hasClass('sd-easy-rest-modal')) {
				$modal.remove();
			}
		});

		const ID = newEndpoint ? 0 : endpointData.ID;

		$form.append(`<input type="hidden" name="id" value="${ID}" />`);

		const $modalHeader = $('<div></div>');
		$modalHeader.addClass('sd-easy-rest-modal-header');

		$modalHeader.append('<h3>' + __('Endpoint Details:', 'sd_easy-rest') + '</h3>');
		$modalHeader.append(`<button class="btn btn-danger sd-close-btn">X</button>`);

		$form.append($modalHeader);

		$form.append(createInput({
			id: 'namespace',
			name: 'namespace',
			value: !newEndpoint ? endpointData.route_namespace : '',
			placeholder: __('Input the endpoint namespace.', 'sd_easy-rest'),
			label: __('Endpoint namespace:', 'sd_easy-rest'),
			tooltip: __('Select the namespace for the endpoint.', 'sd_easy-rest')
		}));

		$form.append(createInput({
			id: 'endpoint',
			name: 'endpoint',
			value: !newEndpoint ? endpointData.endpoint_route : '',
			placeholder: __('Input the endpoint name.', 'sd_easy-rest'),
			label: __('Endpoint:', 'sd_easy-rest'),
			tooltip: __('Input the name of the endpoint beginning by "/".', 'sd_easy-rest')
		}));

		$form.append(createSelect({
			id: 'method',
			name: 'method',
			options: ['GET', 'POST', 'PUT', 'DELETE'],
			selected: !newEndpoint ? endpointInnerData.methods : 'GET',
			label: __('Method:', 'sd_easy-rest'),
			tooltip: __('Select the http method.', 'sd_easy-rest')
		}));

		$form.append(createSelect({
			id: 'active',
			name: 'active',
			options: ['1', '0'],
			selected: endpointData.active ? '1' : '0',
			label: __('Active:', 'sd_easy-rest'),
			tooltip: __('Activate the endpoint.', 'sd_easy-rest')
		}));

		$form.append(createInput({
			id: 'callback',
			name: 'callback',
			value: !newEndpoint ? endpointInnerData.callback : '',
			placeholder: __('Input the callback.', 'sd_easy-rest'),
			label: __('Callback:', 'sd_easy-rest'),
			tooltip: __('Input the name of the callback function or the class and method like this: MyClassName:arg1:arg2,CallbackMethod.', 'sd_easy-rest')
		}));

		$form.append(createInput({
			id: 'permission_callback',
			name: 'permission_callback',
			value: !newEndpoint ? endpointInnerData.permission_callback: '',
			placeholder: __('Input the permission_callback.', 'sd_easy-rest'),
			label: __('Permission Callback:', 'sd_easy-rest'),
			tooltip: __('Input the name of the callback function or the class and method like this: MyClassName:arg1:arg2,CallbackMethod.', 'sd_easy-rest')
		}));

		const args = Object.hasOwn(endpointInnerData, 'args' ) ? endpointInnerData.args : {} ;
		const $argsContainer = $('<div class="form-group args-continer"></div>').append('<h4>Args:</h4>');

		const $addArg = $('<button></button>')
			.addClass('btn btn-primary btn-sm add-args')
			.attr('data-toggle', 'tooltip')
			.attr('title', __('Add Args', 'sd_easy-rest'))
			.html('<span class="dashicons dashicons-plus"></span>');

		$argsContainer.append($addArg);

		Object.entries(args).forEach(([key, val]) => {
			let arg = {};
			arg[key] = val;

			$argsContainer.append(addArgs($addArg, arg));
		});

		$form.append($argsContainer);

		const $submitButton = $('<button></button>')
			.addClass('btn btn-primary sd-submit-endpoint')
			.attr('data-toggle', 'tooltip')
			.css({
				marginTop: '1%',
				display: 'flex',
				justifyContent: 'center',
				padding: '1.5% 0',
  				height: '12%'
			});

		if (newEndpoint) {
			$submitButton.attr('title', __('Create Endpoint.', 'sd_easy-rest'))
				.html('<div style="display:flex;"><span class="dashicons dashicons-plus"></span><p style="margin-left:4px;">' + __('Create', 'sd_easy-rest') + '</p></div>');
		} else {
			$submitButton.attr('title', __('Update Endpoint Data.', 'sd_easy-rest'))
				.html('<div style="display:flex;"><span class="dashicons dashicons-update"></span><p  style="margin-left:4px;">' + __('Update', 'sd_easy-rest') + '</p></div>');
		}
			

		$form.append($submitButton);

		$modal.html($form);
		$('body').append($modal);
	}

	function showResults(json) {
		if (Object.hasOwn(json, 'error')) {
			alert(json.message);

			if (json.error) {
				console.log(json.error_info);
			} else {
				window.location.reload();
			}
		} else {
			console.log(json);
		}
	}

	$(document).on( 'click', '.btn.btn-primary.add-args', function (e){
		e.preventDefault();		

		addArgs($(this));
	});

	$(document).on( 'submit', '.modal-content.sd-endpoint-details', function(e) {
		e.preventDefault();

		const endpointData = {};

		const args = {}

		$(this).serializeArray().forEach((val) => {
			if (val.name.includes('args-')) {
				const argName = val.name.replace('args-','');

				try {
					args[argName] = JSON.parse(val.value);
				} catch (error) {
					alert(`Arg ${argName} must hold a valid json\n Arg Arg ${argName} won't be uploaded.`);
					return;
				}
			} else {
				endpointData[val.name] = val.value;
			}
		});

		endpointData['args'] = args;

		const data = {
			action: endpointData.id  != 0 ? 'update_endpoint_data' : 'create_endpoint_data',
			nonce: endpointData.id != 0 ? ajaxData.update_endpoint : ajaxData.create_endpoint,
			endpointData: endpointData
		};
		
		console.log(data);

		$.ajax({
			url: ajaxData.adminUrl,
			data: data,
			type: 'post',
			dataType: 'json',
			success: function(json) {
				showResults(json);
			},
			error: function(err) {
				console.error('Error: ' + err);
				console.log(err);
			}
		});
	});

	$(document).on( 'click', '.sd-remove-endpoint', function(e) {
		e.preventDefault();
		e.stopPropagation();

		const ID = $(this).data('id');

		const data = {
			action: 'delete_endpoint_data',
			nonce: ajaxData.delete_endpoint,
			id: ID
		}

		if(confirm(__("Are you sure you want to delete the endpoint, this process can't be undone.", 'sd_easy-rest'))) {
			$.ajax({
				url: ajaxData.adminUrl,
				data: data,
				type: 'post',
				dataType: 'json',
				success: function(json) {
					showResults(json);
				},
				error: function(err) {
					console.error('Error: ' + err);
					console.log(err);
				}
			});			
		}
	});
});