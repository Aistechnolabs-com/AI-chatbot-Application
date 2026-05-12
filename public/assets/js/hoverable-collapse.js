/**
 * Hoverable Collapse Plugin
 * Adds hover functionality to collapsible elements
 */
(function($) {
    'use strict';

    // Hoverable collapse functionality
    $('.hoverable-collapse').hover(
        function() {
            // Mouse enter - show collapse
            $(this).find('.collapse').collapse('show');
        },
        function() {
            // Mouse leave - hide collapse
            $(this).find('.collapse').collapse('hide');
        }
    );

    // Alternative implementation for elements with data-hover="collapse"
    $('[data-hover="collapse"]').hover(
        function() {
            var target = $(this).data('target') || $(this).attr('href');
            if (target) {
                $(target).collapse('show');
            }
        },
        function() {
            var target = $(this).data('target') || $(this).attr('href');
            if (target) {
                $(target).collapse('hide');
            }
        }
    );

})(jQuery);
