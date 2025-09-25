jQuery(document).ready(function ($) {

    $(document).on('click','.easy-rest-tab-menu .nav-tab', function(e){
        e.preventDefault();
        const $tab = $(this);
        const tabPaneID = $tab.find('a').attr('href');

        const isModal = $tab.parent().hasClass('modal-tabs');

        const activeClass = 'nav-tab-active';

        if (!isModal) {
            const $activeTab = $('.easy-rest-tab-menu').find('li.nav-tab-active');

            $activeTab.removeClass(activeClass);
            $tab.addClass(activeClass);

            $('.tab-content').find('div.tab-pane.active').removeClass('active');

            $(tabPaneID).addClass('active');
        } else {
            const $activeTab = $('.easy-rest-tab-menu.modal-tabs').find('li.nav-tab-active');

            $activeTab.removeClass(activeClass);
            $tab.addClass(activeClass);

            $('.tab-content.modal-panel-content').find('div.tab-pane.active').removeClass('active');

            $(tabPaneID).addClass('active');
        }
    });
});