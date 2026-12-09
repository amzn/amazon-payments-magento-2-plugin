/**
 * Copyright 2016 Amazon.com, Inc. or its affiliates. All Rights Reserved.
 *
 * Licensed under the Apache License, Version 2.0 (the "License").
 * You may not use this file except in compliance with the License.
 * A copy of the License is located at
 *
 *  http://aws.amazon.com/apache2.0
 *
 * or in the "license" file accompanying this file. This file is distributed
 * on an "AS IS" BASIS, WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either
 * express or implied. See the License for the specific language governing
 * permissions and limitations under the License.
 */
define([
    'jquery',
    'mage/cookies'
], function ($) {
    'use strict';

    return {
        /**
         * Post the Amazon access token to the store with the session's form key
         *
         * The authorize action only accepts this POST, so another site can't send a shopper there with its own token.
         *
         * @param {String} url
         * @param {String} accessToken
         */
        redirect: function (url, accessToken) {
            var $form = $('<form>', {
                action: url,
                method: 'post'
            });

            $('<input>', {
                type: 'hidden',
                name: 'access_token',
                value: accessToken
            }).appendTo($form);
            $('<input>', {
                type: 'hidden',
                name: 'form_key',
                value: $.mage.cookies.get('form_key') || $('input[name="form_key"]').val()
            }).appendTo($form);

            $form.appendTo('body').submit();
        }
    };
});
