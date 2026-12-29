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
namespace Amazon\Pay\Test\Unit\Model\Validator;

use Amazon\Pay\Model\Validator\RedirectUrlValidator;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * Store URL check used by the checkout cancel controller
 */
class RedirectUrlValidatorTest extends TestCase
{
    /**
     * Build the validator over the given store views
     *
     * Each store view is ['web' => [unsecure, secure], 'link' => [unsecure, secure]] base URLs.
     * Default: store view 1 uses one host for everything; store view 2 has unsecure URLs on a
     * non-default port and a secure link URL on a separate host.
     *
     * @param array|null $stores
     * @param StoreManagerInterface|null $storeManager a mock, when a test checks calls on it
     * @return RedirectUrlValidator
     */
    private function createValidator(?array $stores = null, ?StoreManagerInterface $storeManager = null)
    {
        $stores = $stores ?? [
            [
                'web' => ['http://shop.example.com/', 'https://shop.example.com/'],
                'link' => ['http://shop.example.com/', 'https://shop.example.com/'],
            ],
            [
                'web' => ['http://shop.example.de:8080/', 'https://shop.example.de/'],
                'link' => ['http://shop.example.de:8080/de/', 'https://links.example.de/de/'],
            ],
        ];

        $storeStubs = [];
        foreach ($stores as $urls) {
            $store = $this->createStub(Store::class);
            $store->method('getBaseUrl')->willReturnCallback(function ($type, $secure) use ($urls) {
                $key = $type === UrlInterface::URL_TYPE_LINK ? 'link' : 'web';
                return $urls[$key][$secure ? 1 : 0];
            });
            $storeStubs[] = $store;
        }

        $storeManager = $storeManager ?? $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn($storeStubs);

        return new RedirectUrlValidator($storeManager);
    }

    /**
     * Assert that every URL in the list gets the expected result
     *
     * @param RedirectUrlValidator $validator
     * @param array $urls
     * @param bool $expected
     */
    private function assertUrls(RedirectUrlValidator $validator, array $urls, $expected)
    {
        foreach ($urls as $url) {
            $this->assertSame(
                $expected,
                $validator->isValid($url),
                ($expected ? 'Should accept: ' : 'Should reject: ') . var_export($url, true)
            );
        }
    }

    public function testAcceptsStoreUrls()
    {
        $this->assertUrls($this->createValidator(), [
            'https://shop.example.com/',
            'https://shop.example.com/gear/bags.html?a=1&b=2',
            'http://shop.example.com/checkout/cart/',
            'https://shop.example.com:443/checkout/',
            'HTTPS://SHOP.EXAMPLE.COM/upper-case-scheme-and-host',
            'https://shop.example.com/#fragment',
            'https://shop.example.com/?r=https://other.example/',
            'https://shop.example.com/#https://other.example/',
            'https://shop.example.com:/empty-port',
        ], true);
    }

    public function testAcceptsUrlsOfOtherStoreViews()
    {
        // Every store view's base URLs are allowed, whatever store view handles the request
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->expects($this->never())->method('getStore');
        $validator = $this->createValidator([
            [
                'web' => ['http://shop.example.com/', 'https://shop.example.com/'],
                'link' => ['http://shop.example.com/', 'https://shop.example.com/'],
            ],
            [
                'web' => ['https://shop.example.de/', 'https://shop.example.de/'],
                'link' => ['https://shop.example.de/de/', 'https://shop.example.de/de/'],
            ],
            [
                'web' => ['https://shop.example.co.uk/', 'https://shop.example.co.uk/'],
                'link' => ['https://shop.example.co.uk/', 'https://shop.example.co.uk/'],
            ],
            [
                'web' => ['https://shop.example.jp/', 'https://shop.example.jp/'],
                'link' => ['https://shop.example.jp/ja/', 'https://shop.example.jp/ja/'],
            ],
        ], $storeManager);

        $this->assertUrls($validator, [
            'https://shop.example.com/checkout/cart/',
            'https://shop.example.de/de/checkout/cart/',
            'https://shop.example.co.uk/checkout/cart/',
            'https://shop.example.jp/ja/checkout/cart/',
        ], true);
        $this->assertUrls($validator, ['https://shop.example.fr/', 'https://example.jp/'], false);
    }

    public function testAcceptsPortAndHostSpecificToAStoreView()
    {
        $this->assertUrls($this->createValidator(), [
            'http://shop.example.de:8080/de/checkout/cart/',
            'https://shop.example.de/de/',
            'https://links.example.de/de/checkout/cart/',
        ], true);
        // Host of store view 2 with a port that only store view 2's other scheme uses
        $this->assertUrls($this->createValidator(), [
            'http://shop.example.de/',
            'https://shop.example.de:8080/',
            'http://links.example.de/',
        ], false);
    }

    public function testHttpIsAcceptedOnlyForAStoreConfiguredWithHttp()
    {
        $validator = $this->createValidator([
            [
                'web' => ['http://plain.example.net/', 'http://plain.example.net/'],
                'link' => ['http://plain.example.net/', 'http://plain.example.net/'],
            ],
            [
                'web' => ['https://secure.example.net/', 'https://secure.example.net/'],
                'link' => ['https://secure.example.net/', 'https://secure.example.net/'],
            ],
        ]);

        $this->assertUrls($validator, ['http://plain.example.net/', 'https://secure.example.net/'], true);
        $this->assertUrls($validator, ['https://plain.example.net/', 'http://secure.example.net/'], false);
    }

    public function testRejectsUrlsOutsideTheStores()
    {
        $this->assertUrls($this->createValidator(), [
            'https://example.org/',
            'http://other.example/',
            // the store host as part of a different host name
            'https://shop.example.com.other.example/',
            'https://othershop.example.com/',
            'https://example.com/',
            'https://shop.example.com./',
            // the store host only in the query, fragment or credentials
            'https://other.example/?r=https://shop.example.com/',
            'https://other.example/#https://shop.example.com/',
            'https://other.example#@shop.example.com/',
            'https://other.example?@shop.example.com/',
            'https://shop.example.com@other.example/',
            'https://shop.example.com:443@other.example/',
            'https://shop.example.com%40other.example/',
            'https://shop.example.com%2F@other.example/',
            // right host, wrong port
            'https://shop.example.com:8443/',
            'https://shop.example.com:99999/',
            // IP addresses
            'https://[::1]/',
            'https://127.0.0.1/',
        ], false);
    }

    public function testRejectsUrlsWithCredentials()
    {
        $this->assertUrls($this->createValidator(), [
            'https://user:pass@shop.example.com/',
            'https://user@shop.example.com/',
            'https://:@shop.example.com/',
        ], false);
    }

    public function testRejectsUrlsWithoutAProperSchemeAndHost()
    {
        $this->assertUrls($this->createValidator(), [
            // scheme-relative and relative URLs
            '//other.example/',
            '///other.example/',
            '/checkout/cart/',
            'checkout/cart',
            '/%5Cother.example',
            // a scheme followed by fewer or more than two slashes
            'https:/other.example',
            'https:///other.example',
            'https:other.example',
            'https:/shop.example.com/',
            'https:///shop.example.com/',
            // backslashes
            '/\\other.example',
            '\\\\other.example',
            'https:\\\\other.example',
            'HTTPS:\\\\shop.example.com',
            'https://shop.example.com\\@other.example/',
            'https://other.example\\@shop.example.com/',
            'https://shop.example.com/a\\b',
            // other schemes
            'javascript:void(0)',
            'JavaScript://shop.example.com/%0Ax',
            'data:text/html,<p>x</p>',
            'ftp://shop.example.com/',
            'mailto:shop@shop.example.com',
        ], false);
    }

    public function testRejectsWhitespaceControlCharactersAndNonAscii()
    {
        $this->assertUrls($this->createValidator(), [
            "https://shop.example.com/\r\nx",
            "https://other\t.example/",
            "java\tscript:void(0)",
            " https://shop.example.com/",
            "https://shop.example.com/ ",
            "https://shop.example.com/\x00",
            "https://shop.example.com/\x7f",
            "https://shop.example.com\xE3\x80\x82other.example/",
            "https://shöp.example.com/",
            "https://shop.example.com/caf\xC3\xA9",
        ], false);
    }

    public function testRejectsNonStrings()
    {
        $this->assertUrls(
            $this->createValidator(),
            ['', null, false, true, 0, 1.5, ['https://shop.example.com/']],
            false
        );
    }

    public function testExplicitDefaultPortInBaseUrlMatchesUrlWithoutPort()
    {
        $validator = $this->createValidator([
            [
                'web' => ['http://shop.example.com:80/', 'https://shop.example.com:443/'],
                'link' => ['', 'https://shop.example.com:443/'],
            ],
        ]);

        $this->assertUrls($validator, ['https://shop.example.com/checkout/cart/', 'http://shop.example.com/'], true);
        $this->assertUrls($validator, ['https://shop.example.com:80/'], false);
    }

    public function testUnusableBaseUrlsAreIgnored()
    {
        $validator = $this->createValidator([
            [
                'web' => ['{{unsecure_base_url}}', '{{secure_base_url}}'],
                'link' => ['/relative/', 'not a url'],
            ],
            [
                'web' => ['https://shop.example.com/', 'https://shop.example.com/'],
                'link' => ['', ''],
            ],
        ]);

        $this->assertUrls($validator, ['https://shop.example.com/'], true);
        $this->assertUrls($validator, ['http://localhost/', 'https://relative/'], false);
    }

    public function testRejectsEverythingWhenNoStoreHasAUsableBaseUrl()
    {
        $validator = $this->createValidator([
            ['web' => ['', ''], 'link' => ['', '']],
        ]);

        $this->assertUrls($validator, ['https://shop.example.com/', 'http://localhost/'], false);
    }

    public function testStoresAreReadOnce()
    {
        $store = $this->createStub(Store::class);
        $store->method('getBaseUrl')->willReturn('https://shop.example.com/');
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->expects($this->once())->method('getStores')->willReturn([$store]);
        $validator = new RedirectUrlValidator($storeManager);

        $this->assertTrue($validator->isValid('https://shop.example.com/'));
        $this->assertTrue($validator->isValid('https://shop.example.com/checkout/cart/'));
        $this->assertFalse($validator->isValid('https://other.example/'));
    }
}
