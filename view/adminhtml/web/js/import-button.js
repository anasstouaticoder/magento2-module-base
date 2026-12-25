/**
 * Copyright (c) 2023
 * MIT License
 * Module AnassTouatiCoder_Base
 * Author Anass TOUATI anass1touati@gmail.com
 */
define([
    'jquery',
    'Magento_Ui/js/modal/modal',
    'Magento_Ui/js/modal/alert',
    'mage/translate'
], function ($, modal, alert) {
    'use strict';

    return function (config, element) {
        const fileInput = $('<input type="file" name="import_file" />');
        let popup;
        const options = {
            buttons: [{
                text: $.mage.__('Import'),
                class: 'action-primary sitemap-import',
                click: function () {
                    const file = fileInput[0].files[0];
                    if (!file) {
                        alert({content: $.mage.__('Select a CSV file to import.')});
                        return;
                    }
                    const formData = new FormData();
                    formData.append('import_file', file);
                    formData.append('store_id', config.storeId);
                    formData.append('website_id', config.webSiteId);
                    formData.append('form_key', config.formKey);
                    formData.append('data_config', config.dataConfig);

                    $.ajax({
                        url: config.url,
                        type: 'POST',
                        data: formData,
                        dataType: 'json',
                        enctype: 'multipart/form-data',
                        processData: false,
                        contentType: false,
                        success: function (response) {
                            location.reload();
                        },
                        error: function (xhr, status, error) {
                            let errorMessage = $.mage.__('An error occurred: ') + error;
                            if (xhr.status == 401) {
                                errorMessage = $.mage.__('Unauthorized! the page will be refreshed');
                            }
                            alert({
                                title: $.mage.__('Error'),
                                content: errorMessage
                            });
                            location.reload();
                        }
                    });
                }
                },
                {
                    text: $.mage.__('Cancel'),
                    class: 'action-secondary action-dismiss',
                    click: function () {
                        this.closeModal();
                    }
                }
            ],
            innerScroll: true,
            responsive: true,
            title: $.mage.__('Import CSV'),
            type: 'popup'
        };
        $(element).click(function () {
            if (!popup) {
                popup = $('<div/>').html(config.content)
                    .append($('<p/>').text($.mage.__('Select a CSV file to import.')))
                    .append(fileInput)
                    .modal(options);
            }
            fileInput.val('');
            popup.modal('openModal');
        });
    };
});
