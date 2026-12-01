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
    'sjcl',
    'jquery',
    'Magento_Customer/js/customer-data',
    'mage/cookies'
], function (sjcl, $, customerData) {
    'use strict';

    return {
        options: {
            wordsLength: 8,
            cookieName: 'amazon-csrf-state',
            sectionName: 'amazon-login'
        },

        /**
         * Load the session's sign-in state if the browser doesn't have it yet
         */
        load: function () {
            if (!this.getSessionValue()) {
                customerData.reload([this.options.sectionName], false);
            }
        },

        /**
         * Sign-in state of the current session, checked by the Authorize controller
         * @returns {String}
         */
        getSessionValue: function () {
            var state = customerData.get(this.options.sectionName)().state;

            return typeof state === 'string' ? state : '';
        },

        /**
         * Get the state for Amazon and store it in the CSRF cookie
         *
         * Uses the session's state so the server can check it on return. Without one (Login with Amazon
         * disabled), a random value still covers the cookie check.
         */
        generateNewValue: function () {
            var value = this.getSessionValue() ||
                sjcl.codec.base64.fromBits(sjcl.random.randomWords(this.options.wordsLength));

            $.mage.cookies.set(this.options.cookieName, value);

            return value;
        },

        /**
         * Build the Authorize URL, carrying the sign-in state for the server check
         *
         * The server consumes the state, so the section is invalidated to load a new one on the next page.
         * @param {String} redirectUrl
         * @param {String} accessToken
         * @param {String} state
         * @returns {String}
         */
        getRedirectUrl: function (redirectUrl, accessToken, state) {
            customerData.invalidate([this.options.sectionName]);

            return redirectUrl + '?access_token=' + encodeURIComponent(accessToken) +
                '&amazonSignInState=' + encodeURIComponent(state);
        },

        /**
         * Check if Amazon CSRF cookie is valid and clear cookie
         * @param {String} stateString
         * @returns {Boolean}
         */
        isValid: function (stateString) {
            var isValid = $.mage.cookies.get(this.options.cookieName) === stateString;

            this.clear(); // always clear nonce when validating

            return isValid;
        },

        /**
         * Clear Amazon CSRF cookie
         */
        clear: function () {
            $.mage.cookies.clear(this.options.cookieName);
        }
    };
});
