<?php
/**
 * Copyright © Amazon.com, Inc. or its affiliates. All Rights Reserved.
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
namespace Amazon\Pay\Model\Validator;

use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Accepts only absolute http(s) URLs that point at one of this Magento install's store hosts.
 *
 * The allowlist is every store view's base URLs (web and link, secure and unsecure), not only the
 * current store. That is intentional: all of them are merchant-configured origins, and the store
 * resolved on the return request is not guaranteed to be the one that built the URL. An http origin
 * is accepted only when a store's base URL is configured as http.
 *
 * This is an allowlist check. A URL passes only when its scheme is http or https, it has no
 * credentials, and its scheme, host and port equal those of a store base URL. A URL with
 * whitespace, control characters or backslashes fails, because browsers read those differently
 * than parse_url() does.
 */
class RedirectUrlValidator
{
    private const DEFAULT_PORTS = [
        'http' => 80,
        'https' => 443,
    ];

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var array|null list of "scheme://host:port" strings
     */
    private $allowedOrigins;

    /**
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(StoreManagerInterface $storeManager)
    {
        $this->storeManager = $storeManager;
    }

    /**
     * True if the URL is an absolute http(s) URL on one of the store hosts
     *
     * @param mixed $url
     * @return bool
     */
    public function isValid($url)
    {
        if (!is_string($url) || $url === '') {
            return false;
        }

        // Whitespace, control characters, backslashes and non-ASCII bytes are never valid here
        if (preg_match('/[^\x21-\x7e]|\\\\/', $url)) {
            return false;
        }

        $origin = $this->getOrigin($url);
        if ($origin === null) {
            return false;
        }

        return in_array($origin, $this->getAllowedOrigins(), true);
    }

    /**
     * Return "scheme://host:port" for an absolute http(s) URL without credentials, or null
     *
     * @param string $url
     * @return string|null
     */
    private function getOrigin($url)
    {
        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower($parts['scheme']);
        if (!isset(self::DEFAULT_PORTS[$scheme])) {
            return null;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        // parse_url() accepts "https:/host" and "https:///host"; browsers do not read those the same way
        if (strpos($url, '//') !== strlen($parts['scheme']) + 1) {
            return null;
        }

        $port = $parts['port'] ?? self::DEFAULT_PORTS[$scheme];

        return $scheme . '://' . strtolower($parts['host']) . ':' . $port;
    }

    /**
     * Collect "scheme://host:port" of every store base URL (secure and unsecure, web and link)
     *
     * @return array
     */
    private function getAllowedOrigins()
    {
        if ($this->allowedOrigins !== null) {
            return $this->allowedOrigins;
        }

        $origins = [];
        foreach ($this->storeManager->getStores() as $store) {
            foreach ([UrlInterface::URL_TYPE_WEB, UrlInterface::URL_TYPE_LINK] as $type) {
                foreach ([false, true] as $secure) {
                    $origin = $this->getOrigin((string)$store->getBaseUrl($type, $secure));
                    if ($origin !== null) {
                        $origins[$origin] = true;
                    }
                }
            }
        }

        $this->allowedOrigins = array_keys($origins);
        return $this->allowedOrigins;
    }
}
