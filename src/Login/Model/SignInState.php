<?php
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
namespace Amazon\Login\Model;

use Magento\Framework\Session\Config\ConfigInterface as SessionConfig;
use Magento\Framework\Stdlib\Cookie\CookieMetadataFactory;
use Magento\Framework\Stdlib\CookieManagerInterface;

/**
 * Anti-CSRF state for the Amazon login return
 *
 * The login button stores a random state in a cookie and sends it to Amazon, which hands it back with the
 * access token. The return URL must carry the same state, so a token can't be replayed in another browser.
 *
 * @deprecated As of February 2021, this Legacy Amazon Pay plugin has been
 * deprecated, in favor of a newer Amazon Pay version available through GitHub
 * and Magento Marketplace. Please download the new plugin for automatic
 * updates and to continue providing your customers with a seamless checkout
 * experience. Please see https://pay.amazon.com/help/E32AAQBC2FY42HS for details
 * and installation instructions.
 */
class SignInState
{
    const PARAM_NAME = 'state';

    /**
     * Set by Amazon_Login/js/amazon-csrf
     */
    const COOKIE_NAME = 'amazon-csrf-state';

    /**
     * @var CookieManagerInterface
     */
    private $cookieManager;

    /**
     * @var CookieMetadataFactory
     */
    private $cookieMetadataFactory;

    /**
     * @var SessionConfig
     */
    private $sessionConfig;

    /**
     * SignInState constructor.
     *
     * @param CookieManagerInterface $cookieManager
     * @param CookieMetadataFactory  $cookieMetadataFactory
     * @param SessionConfig          $sessionConfig
     */
    public function __construct(
        CookieManagerInterface $cookieManager,
        CookieMetadataFactory $cookieMetadataFactory,
        SessionConfig $sessionConfig
    ) {
        $this->cookieManager         = $cookieManager;
        $this->cookieMetadataFactory = $cookieMetadataFactory;
        $this->sessionConfig         = $sessionConfig;
    }

    /**
     * Check a returned state against the cookie and consume it, so it can't be replayed
     *
     * @param mixed $state
     * @return bool
     */
    public function validate($state)
    {
        $expected = $this->cookieManager->getCookie(self::COOKIE_NAME);

        if ($expected !== null) {
            $this->cookieManager->deleteCookie(
                self::COOKIE_NAME,
                $this->cookieMetadataFactory->createCookieMetadata()
                    ->setPath($this->sessionConfig->getCookiePath())
                    ->setDomain($this->sessionConfig->getCookieDomain())
            );
        }

        return is_string($expected) && $expected !== ''
            && is_string($state) && hash_equals($expected, $state);
    }
}
