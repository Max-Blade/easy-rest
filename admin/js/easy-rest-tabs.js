jQuery(document).ready(function ($) {

    $(document).on('click','.easy-rest-tab-menu .nav-tab', function(e){
        e.preventDefault();
        const $tab = $(this);
        const tabPaneID = $tab.find('a').attr('href');

        const activeClass = 'nav-tab-active';

        const $activeTab = $('.easy-rest-tab-menu').find('li.nav-tab-active');

        $activeTab.removeClass(activeClass);
        $tab.addClass(activeClass);

        $('.tab-content').find('div.tab-pane.active').removeClass('active');

        $(tabPaneID).addClass('active');
    });
});