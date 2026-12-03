define([
    'jquery',
    'Magento_Ui/js/modal/confirm',
    'mage/translate'
], function ($, confirm, $t) {
    'use strict';

    /**
     * Asks for confirmation before any form with data-mcm-confirm is submitted.
     */
    return function (config, element) {
        $(element).on('submit', 'form[data-mcm-confirm]', function (event) {
            var form = this;

            if ($(form).data('mcmConfirmed')) {
                return true;
            }
            event.preventDefault();
            confirm({
                title: $t('Please confirm'),
                content: $('<div/>').text($(form).attr('data-mcm-confirm')).html(),
                actions: {
                    confirm: function () {
                        $(form).data('mcmConfirmed', true);
                        form.submit();
                    }
                }
            });

            return false;
        });
    };
});
