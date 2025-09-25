jQuery(document).ready(function ($) {
	var __ = wp.i18n.__;

	$('.namespace').on('click', function(e){
		const $element = $(this);
		
		const namespace = $element.data('route-namespace');

		const $list = $('[id="namespace-list-'+namespace+'"]');
		
		$list.toggle();

		const $icon = $('span[id="namespace-icon-'+namespace+'"]');

		$icon.toggleClass('dashicons-arrow-down dashicons-arrow-right');
	});

	$('.add-endpoint').on('click', function(e) {
		e.preventDefault();
		createModal({
			endpointsData: {},
			endpoints: {},
			newEndpoint: true
		});
	});

	function getEndpointsData($this) {
		const $element = $($this);
		
		let parts = $element.data('endpoint').split('|');
		
		if (parts.length > 2) {
			var namespace = parts[0];
			parts.shift();
			
			var endpoint = parts.join('|');
		} else {
			var [namespace,endpoint] =  parts;
		}		

		const data = {
			action: 'get_endpoint_data',
			nonce: ajaxData.get_endpoint_data_nonce,
			endpoint_namespace: namespace,
			endpoint: endpoint
		}

		$.ajax({
			url: ajaxData.adminUrl,
			type: 'get',
			data: data,
			dataType: 'json',
			success: function (json) {
				if (json.error) {
					console.log(json);
				} else {					
					const endpointsData = json.endpoint_data;
					const endpoints = endpointsData.data.endpoints;

					createModal({
						endpointsData: endpointsData,
						endpoints: endpoints,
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
		if (Object.keys(argData).length) {
			var argName = Object.keys(argData)[0];
		} else {
			var argName = prompt(__('Input the arg name:', 'sd_easy-rest'));
		}
		
		argData['requestNo'] = $trigger.data('request-number');
		
		if (!argName) {
			return;
		}
		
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

		const InitValue = argData[argName] ? argData[argName] : '{\n\n}';
		
		const $textarea = createTextArea({
			id: `arg__${argName}-request-${argData['requestNo']}`,
			name: `args-${argName}-request-${argData['requestNo']}`,
			value: InitValue,
			is_arg: true,
		});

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

	function createTextArea({id, name, value = '{\n\n}', placeholder, tooltip, label, is_arg = false,}) {
		const $textarea = $('<textarea></textarea>')
			.attr('id', id)
			.attr('name', name)
			.addClass('form-control')
			.css({marginBottom: '1%'})
			.val(typeof(value) == "object" ? JSON.stringify(value, null, 2) : value);
		
		if (is_arg) {
			return $textarea;
		} else {
			$textarea.attr('placeholder', placeholder);

			const $form = $('<div class="form-group sd-easy-rest-form-group"></div>');

			const $label = $('<label></label>')
				.addClass("col-sm-2 control-label")
				.attr('for', id)
				.html(`<span data-toggle="tooltip" title="${tooltip}">${label}</span>`);

			const $textareaContainer = $('<div></div>')
				.addClass("col-sm-10 sd-easy-rest-form");

			$textareaContainer.append($textarea);

			$form.append($label);
			$form.append($textareaContainer);

			return $('<div></div>').append($form).append('<hr/>');
		}
	}

	function createInput({ id, name, value, placeholder, label, tooltip, error }) {
		const $form = $('<div class="form-group sd-easy-rest-form-group"></div>');

		const $label = $('<label></label>')
			.addClass("col-sm-2 control-label")
			.attr('for', id)
			.html(`<span data-toggle="tooltip" title="${tooltip}">${label}</span>`);

		const $inputContainer = $('<div></div>')
			.addClass("col-sm-10 sd-easy-rest-form")

		const $input = $('<input>')
			.addClass('form-control')
			.attr('type', 'text')
			.attr('id', id)
			.attr('name', name)
			.attr('placeholder', placeholder)
			.val( value);

		if ( error ) {
			$input.css({
				border: '1px solid red',
				boxShadow: 'red 0 0 10px'
			})	
		}
		$inputContainer.append($input);

		$form.append($label);
		$form.append($inputContainer);

		
		return $('<div></div>').append($form).append('<hr/>');
	}

		function createCheckbox({ id, name, label, value, checked }) {
		const $form = $('<div class="form-group sd-easy-rest-form-group"></div>')
			.css({
				display: 'flex',
				flexDirection: 'row',
				marginLeft: '4%'
			});

		const $label = $('<label></label>')
			.addClass("control-label")
			.attr('for', id)
			.text(label);

		const $inputContainer = $('<div></div>')
			.addClass("sd-easy-rest-form")
			.css({
				marginLeft: '20%'
			});

		const $input = $('<input>')
			.addClass('form-control')
			.attr('type', 'checkbox')
			.attr('id', id)
			.attr('name', name)
			.attr('checked', checked)
			.val( value);

		$inputContainer.append($input);

		$form.append($label);
		$form.append($inputContainer);

		
		return $form;
	}

	function createSelect({ id, name, options, selected, label, tooltip }) {
		const opts = options.map(opt => {
			if (name.includes('active') || name == 'allow_batch') {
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

	function createRequest({endpoint, endpointKey, newEndpoint = false}) {
		const methods = ['GET', 'POST', 'PUT', 'DELETE'];

		const $pane = $('<div></div>')
			.addClass('tab-pane')
			.attr('id', 'request-' + endpointKey)
			.addClass()

		if ( endpointKey === 0 ) {
			$pane.addClass('active');
		}

		$pane.append('<input type="hidden" name="requestNumber" value="'+endpointKey+'">');
		$pane.append($('<br>'));

		const $deleteRequest = $('<button></button>')
			.addClass('btn btn-danger btn-sm remove-request')
			.attr('data-toggle', 'tooltip')
			.attr('title', __('Delete Request', 'sd_easy-rest'))
			.attr('data-tab-number', endpointKey)
			.css({
				alignSelf: 'end',
				marginTop: '1%'
			})
			.html('<span class="dashicons dashicons-trash"></span>');

		if (endpointKey != 0) {
			const $buttonContainer = $('<div></div>')
				.css({
					display: 'flex',
					flexDirection: 'column'
				})
				.append($deleteRequest)

			$pane.append($buttonContainer);
		}

		$pane.append($('<h4>' + __('Methods:', 'sd_easy-rest') + '</h4>'))
		
		const $methodsContainer = $('<div class="form-group sd-easy-rest-form-group"></div>')
			.css({
				justifyContent: 'space-evenly'
			});

		methods.forEach(function(method){

			if (Object.keys(endpoint).length && Object.hasOwn(endpoint.methods, method)) {
				var checked = endpoint.methods;
			} else if (Object.hasOwn(endpoint, 'methods')) {
				var checked = false
			} else {
				var checked = method == 'GET';
			}
			
			$methodsContainer.append(createCheckbox({
				id: `method-${method}-request-${endpointKey}`,
				name: `methods-request-${endpointKey}[]`,
				value: method,
				label: method,
				checked: checked
			}));
		});

		$pane.append($methodsContainer);

		$pane.append($('<hr>'));

		const errors = endpoint.field_errors;

		const callback_error = Object.hasOwn(errors, 'callback');
		const permission_callback_err = Object.hasOwn(errors, 'permission_callback');

		$pane.append(createInput({
			id: 'callback-request-' + endpointKey,
			name: 'callback-request-' + endpointKey,
			value: !newEndpoint ? endpoint.callback : '',
			placeholder: __('Input the callback.', 'sd_easy-rest'),
			label: __('Callback:', 'sd_easy-rest'),
			tooltip: !callback_error ? __('Input the name of the callback function or the class and method like this: MyClassName:arg1:arg2,CallbackMethod.', 'sd_easy-rest') : errors.callback,
			error: callback_error
		}));

		$pane.append(createInput({
			id: 'permission_callback-request-' + endpointKey,
			name: 'permission_callback-request-' + endpointKey,
			value: !newEndpoint ? endpoint.permission_callback: '',
			placeholder: __('Input the permission_callback.', 'sd_easy-rest'),
			label: __('Permission Callback:', 'sd_easy-rest'),
			tooltip: !permission_callback_err ? __('Input the name of the callback function or the class and method like this: MyClassName:arg1:arg2,CallbackMethod.', 'sd_easy-rest'): errors.permission_callback,
			error: permission_callback_err
		}));

		let value = Object.hasOwn(endpoint, 'schema') && Object.keys(endpoint.schema).length > 0 ? endpoint.schema : '{\n\n}';

		$pane.append(createTextArea({
			id: 'schema-request-' + endpointKey,
			name: 'schema-request-' + endpointKey,
			value: !newEndpoint ? value : '{\n\n}',
			placeholder: __('Input the schema as a json.', 'sd_easy-rest'),
			label: __('Schema:', 'sd_easy-rest'),
			tooltip: __('Input the schema as a json including the \'{\' at the begining and \'}\' at the end.', 'sd_easy-rest')
		}));

		value = Object.hasOwn(endpoint, 'allow_batch') && Object.keys(endpoint.allow_batch).length > 0 ? endpoint.allow_batch : '{\n\n}';

		$pane.append(createTextArea({
			id: 'allow_batch-request-' + endpointKey,
			name: 'allow_batch-request-' + endpointKey,
			value: !newEndpoint ? value : '{\n\n}',
			tooltip: __('Input a json to define the versions of the API to be allowed to have batch requests.', 'sd_easy-rest'),
			label: __('Allow Batch:', 'sd_easy-rest'),
			placeholder: __('Allow or block batch requests.', 'sd_easy-rest')
		}));

		const args = Object.hasOwn(endpoint, 'args' ) ? endpoint.args : {} ;
		const $argsContainer = $('<div class="form-group args-continer"></div>').append('<h4>Args:</h4>');

		const $addArg = $('<button></button>')
			.addClass('btn btn-primary btn-sm add-args')
			.attr('data-toggle', 'tooltip')
			.attr('data-request-number', endpointKey)
			.attr('title', __('Add Args', 'sd_easy-rest'))
			.html('<span class="dashicons dashicons-plus"></span>');

		$argsContainer.append($addArg);

		Object.entries(args).forEach(([key, val]) => {
			let arg = {};
			arg[key] = val;
			
			$argsContainer.append(addArgs($addArg, arg));
		});

		$pane.append($argsContainer);

		return $pane;
	}

	function createModal({ endpointsData, endpoints, newEndpoint }) {
		const $modal = $('<div></div>').addClass('sd-easy-rest-modal');
		const $form = $('<form></form>').addClass('modal-content sd-endpoint-details');

		$modal.on('click', function (e) {
			if ($(e.target).hasClass('sd-close-btn') || $(e.target).hasClass('sd-easy-rest-modal')) {
				$modal.remove();
			}
		});

		const ID = newEndpoint ? 0 : endpointsData.ID;

		$form.append(`<input type="hidden" name="id" value="${ID}" />`);

		const $modalHeader = $('<div></div>');
		$modalHeader.addClass('sd-easy-rest-modal-header');

		$modalHeader.append('<h3>' + __('Endpoint Details:', 'sd_easy-rest') + '</h3>');
		$modalHeader.append(`<button class="btn btn-danger sd-close-btn">X</button>`);

		$form.append($modalHeader);

		$form.append(createInput({
			id: 'namespace',
			name: 'namespace',
			value: !newEndpoint ? endpointsData.route_namespace : '',
			placeholder: __('Input the endpoint namespace.', 'sd_easy-rest'),
			label: __('Endpoint namespace:', 'sd_easy-rest'),
			tooltip: __('Select the namespace for the endpoint.', 'sd_easy-rest')
		}));

		$form.append(createInput({
			id: 'endpoint',
			name: 'endpoint',
			value: !newEndpoint ? endpointsData.endpoint_route : '',
			placeholder: __('Input the endpoint name.', 'sd_easy-rest'),
			label: __('Endpoint:', 'sd_easy-rest'),
			tooltip: __('Input the name of the endpoint beginning by "/".', 'sd_easy-rest')
		}));

		$form.append(createSelect({
			id: 'active',
			name: 'active',
			options: ['1', '0'],
			selected: Boolean(Number(endpointsData.active)) ? '1' : '0',
			label: __('Active:', 'sd_easy-rest'),
			tooltip: __('Activate the endpoint.', 'sd_easy-rest')
		}));
		

		const $requestsTabs = $('<ul></ul>')
			.css({
				overflow: 'warp'
			})
			.addClass('easy-rest-tab-menu nav nav-tabs modal-tabs');

		const $tabContainer = $('<div></div>')
			.addClass('tab-content modal-panel-content');

		const $requestHeader = $('<div></div>')
			.css({
				display: 'flex',
				justifyContent: 'space-between'
			});

		$requestHeader.append($('<h3>'+__('Requests:', 'sd_easy-rest')+'</h3>'));

		const $addRequest = $('<button></button>')
			.addClass('btn btn-primary btn-sm add-request')
			.attr('data-toggle', 'tooltip')
			.attr('title', __('Add Request', 'sd_easy-rest'))
			.html('<span class="dashicons dashicons-plus"></span>');

		$requestHeader.append($addRequest);

		$form.append($requestHeader);

		let endpointKey = 0;
		do {
			let endpoint = endpoints[endpointKey] != undefined ? endpoints[endpointKey] : {};
			const $tab = $('<li></li>')
				.addClass('nav-tab');

			const $link = $(`<a>${endpointKey}</a>`)
				.attr('href', '#request-' + endpointKey);
			
			$tab.append($link);
			$requestsTabs.append($tab);
			
			const $pane = createRequest({
				endpoint: endpoint,
				endpointKey: endpointKey,
				newEndpoint: newEndpoint
			});

			if (endpointKey === 0 ) {
				$tab.addClass('nav-tab-active');
			}

			$tabContainer.append($pane);

			endpointKey++;
		} while (endpointKey <= endpoints.length - 1 );

		$form.append($requestsTabs);
		$form.append($tabContainer);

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

	$('.endpoint-data').on('click',function(e) {
		getEndpointsData(this);
	});

	$(document).on( 'click', '.btn.btn-primary.add-args', function (e){
		e.preventDefault();		

		addArgs($(this));
	});

	$(document).on( 'submit', '.modal-content.sd-endpoint-details', function(e) {
		e.preventDefault();

		const endpointsData = {};

		const args = {};

		const fields = $(this).serializeArray();

		endpointsData['id'] = fields.find((field) => {
			if (Object.hasOwn(field, 'name') && field.name == 'id' ) {
				return field;
			}
		}).value;

		endpointsData['namespace'] = fields.find((field) => {
			if (Object.hasOwn(field, 'name') && field.name == 'namespace' ) {
				return field;
			}
		}).value;

		endpointsData['endpoint'] = fields.find((field) => {
			if (Object.hasOwn(field, 'name') && field.name == 'endpoint' ) {
				return field;
			}
		}).value;

		endpointsData['active'] = fields.find((field) => {
			if (Object.hasOwn(field, 'name') && field.name == 'active' ) {
				return field;
			}
		}).value;

		const requestNum = fields.findLast((field) => {
			if (Object.hasOwn(field, 'name') && field.name == 'requestNumber' ) {
				return field;
			}
		}).value;

		let currentRequest = 0;

		endpointsData['requests'] = [];

		while ( currentRequest <= Number(requestNum)) {
			let request = {};

			request['methods'] = fields.map((field) => {
				if (Object.hasOwn(field, 'name') && field.name === 'methods-request-'+ currentRequest+'[]') {
					return field.value;
				}
			}).filter((method) => {
				if (method != undefined ) {
					return method;
				}
			});

			request['callback'] = fields.find((field) => {
				if (Object.hasOwn(field, 'name') && field.name == 'callback-request-'+currentRequest ) {
					return field;
				}
			}).value;

			request['permission_callback'] = fields.find((field) => {
				if (Object.hasOwn(field, 'name') && field.name == 'permission_callback-request-'+currentRequest ) {
					return field;
				}
			}).value;

			request['schema'] = fields.find((field) => {
				if (Object.hasOwn(field, 'name') && field.name == 'schema-request-'+currentRequest ) {
					return field;
				}
			}).value;

			request['allow_batch'] = fields.find((field) => {
				if (Object.hasOwn(field, 'name') && field.name == 'allow_batch-request-'+currentRequest ) {
					return field;
				}
			}).value;

			const args = fields.filter((field) => {
				if (Object.hasOwn(field, 'name') && field.name.includes('args-') && field.name.includes('-request-'+ currentRequest)) {
					return field;
				}
			});

			request['args'] = {};

			args.forEach((arg) => {
				request.args[ arg.name.replace('args-', '').replace('-request-'+ currentRequest, '')] = arg.value;
			});

			endpointsData.requests.push(request);
			currentRequest++;
		}
		
		const data = {
			action: endpointsData.id  != 0 ? 'update_endpoint_data' : 'create_endpoint_data',
			nonce: endpointsData.id != 0 ? ajaxData.update_endpoint : ajaxData.create_endpoint,
			endpointsData: endpointsData
		};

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

		const endpoint = $(this).data('route');

		const data = {
			action: 'delete_endpoint_data',
			nonce: ajaxData.delete_endpoint,
			endpoint: endpoint.split('|')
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

	$(document).on( 'click', '.btn.btn-primary.add-request', function (e){
		e.preventDefault();		

		const $menu = $('.easy-rest-tab-menu.nav.nav-tabs.modal-tabs');

		let lastTabsNumber = Number($menu.children().last().find('a').attr('href').split('-').pop());
		
		lastTabsNumber++;

		const $tab = $('<li></li>')
			.addClass('nav-tab');

		
		const $link = $(`<a>${lastTabsNumber}</a>`)
			.attr('href', '#request-' + lastTabsNumber);
		
		$tab.append($link);
		$menu.append($tab);

		const $pane = createRequest({
			endpoint: {},
			endpointKey: lastTabsNumber,
			newEndpoint: true
		})

		$('.tab-content.modal-panel-content').append($pane);
	});

	$(document).on( 'click', '.btn.btn-danger.remove-request', function (e){
		e.preventDefault();		

		const tabNumber = $(this).data('tab-number');

		$('#request-' + tabNumber).remove();

		$('li.nav-tab a[href="#request-'+tabNumber+'"]').parent().remove();

		$('.easy-rest-tab-menu.modal-tabs').children().first().addClass('nav-tab-active');
		$('.tab-content.modal-panel-content').children().first().addClass('active');
	});
});