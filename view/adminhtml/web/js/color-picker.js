define([
    'jquery',
    'jquery/colorpicker/js/colorpicker'
], function ($) {
    'use strict';

    return function (config, element) {
        const input = $(element);

        input.css('backgroundColor', input.val());
        input.ColorPicker({
            color: input.val(),
            onChange: function (hsb, hex) {
                const color = '#' + hex;

                input.val(color).css('backgroundColor', color);
            }
        });
    };
});
