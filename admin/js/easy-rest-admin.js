jQuery(document).ready(function ($) {
	$('.namespace').on('click', function(e){
		e.preventDefault();

		const $element = $(this);
		
		const namespace = $element.data('route-namespace');
		
		const adminURL = ajaxData.adminUrl;
		console.log(ajaxData);
		
	});
});