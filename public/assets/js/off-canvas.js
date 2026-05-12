(function ($) {
  'use strict';
  $(function () {
    $('[data-toggle="offcanvas"]').on("click", function () {
      $('.sidebar-offcanvas').toggleClass('active')
    });

    // Close the sidebar when clicking outside of it
    $(document).on("click touchstart", function (event) {
      const $sidebar = $('.sidebar-offcanvas');
      const $toggler = $('[data-toggle="offcanvas"]');

      // If the sidebar is active and the click was outside the sidebar and the toggler
      if ($sidebar.hasClass('active') &&
        !$(event.target).closest('.sidebar-offcanvas').length &&
        !$(event.target).closest('[data-toggle="offcanvas"]').length) {
        $sidebar.removeClass('active');
      }
    });
  });
})(jQuery);