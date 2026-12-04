define([
    'uiComponent',
    'Magento_Customer/js/customer-data'
], function (Component, customerData) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Yireo_TestLumaFrontend/greeting'
        },

        getCustomer: function () {
            return customerData.get('customer');
        }
    });
});
