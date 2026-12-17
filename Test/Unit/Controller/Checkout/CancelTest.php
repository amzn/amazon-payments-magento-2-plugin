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
namespace Amazon\Pay\Test\Unit\Controller\Checkout;

use Amazon\Pay\Controller\Checkout\Cancel;
use Amazon\Pay\Gateway\Config\Config;
use Amazon\Pay\Logger\ExceptionLogger;
use Amazon\Pay\Model\Adapter\AmazonPayAdapter;
use Amazon\Pay\Model\AmazonConfig;
use Amazon\Pay\Model\CheckoutSessionManagement;
use Amazon\Pay\Model\Validator\RedirectUrlValidator;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Forward;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Payment;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Checkout cancel controller: redirect target and which orders are cancelled
 *
 * The collaborators built in setUp() get call expectations only in the tests that need them.
 */
#[AllowMockObjectsWithoutExpectations]
class CancelTest extends TestCase
{
    private const STORE_URL = 'https://shop.example.com/';
    private const OTHER_URL = 'https://example.org/';
    private const AMAZON_SESSION_ID = '00000000-0000-4000-8000-000000000001';
    private const ORDER_STORE_ID = 3;

    /**
     * @var mixed
     */
    private $redirectParam;

    /**
     * @var bool
     */
    private $enabled = true;

    /**
     * @var Redirect|MockObject
     */
    private $redirect;

    /**
     * @var Forward|MockObject
     */
    private $forward;

    /**
     * @var Session|MockObject
     */
    private $checkoutSession;

    /**
     * @var CheckoutSessionManagement|MockObject
     */
    private $checkoutSessionManagement;

    /**
     * @var ManagerInterface|MockObject
     */
    private $messageManager;

    /**
     * @var AmazonPayAdapter|MockObject
     */
    private $amazonAdapter;

    /**
     * @var ExceptionLogger|MockObject
     */
    private $exceptionLogger;

    /**
     * @var Order
     */
    private $order;

    /**
     * @var Quote
     */
    private $quote;

    protected function setUp(): void
    {
        $this->redirect = $this->createMock(Redirect::class);
        $this->redirect->method('setPath')->willReturnSelf();
        $this->redirect->method('setUrl')->willReturnSelf();
        $this->forward = $this->createMock(Forward::class);
        $this->forward->method('forward')->willReturnSelf();

        $this->checkoutSession = $this->createMock(Session::class);
        $this->checkoutSessionManagement = $this->createMock(CheckoutSessionManagement::class);
        $this->messageManager = $this->createMock(ManagerInterface::class);
        $this->amazonAdapter = $this->createMock(AmazonPayAdapter::class);
        $this->exceptionLogger = $this->createMock(ExceptionLogger::class);
    }

    /**
     * Build the controller with a real validator over one store at STORE_URL
     *
     * @return Cancel
     */
    private function createController()
    {
        $request = $this->createStub(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(function ($name) {
            return $name === 'redirect' ? $this->redirectParam : null;
        });

        $resultFactory = $this->createStub(ResultFactory::class);
        $resultFactory->method('create')->willReturnCallback(function ($type) {
            return $type === ResultFactory::TYPE_FORWARD ? $this->forward : $this->redirect;
        });

        $amazonConfig = $this->createStub(AmazonConfig::class);
        $amazonConfig->method('isActive')->willReturnCallback(function () {
            return $this->enabled;
        });
        // Buyer not eligible (IP allowlist / currency); the cancel return must still work
        $amazonConfig->method('isEnabled')->willReturn(false);

        $store = $this->createStub(Store::class);
        $store->method('getBaseUrl')->willReturn(self::STORE_URL);
        $storeManager = $this->createStub(StoreManagerInterface::class);
        $storeManager->method('getStores')->willReturn([$store]);

        return new Cancel(
            $request,
            $resultFactory,
            $this->checkoutSession,
            $this->checkoutSessionManagement,
            $this->messageManager,
            $amazonConfig,
            new RedirectUrlValidator($storeManager),
            $this->amazonAdapter,
            $this->exceptionLogger
        );
    }

    /**
     * Put the buyer's last Amazon Pay order in the checkout session, with an inactive quote
     *
     * @param string $state order state
     * @param mixed $amazonSessionId payment additional_information amazon_session_id
     * @param string $method payment method code
     * @param bool|null $quoteActive
     * @param mixed $lastTransId defaults to the session id (order placed before authorization)
     * @param mixed $chargePermissionId set once Amazon has authorized the payment
     */
    private function givenAmazonOrderInSession(
        $state = Order::STATE_PAYMENT_REVIEW,
        $amazonSessionId = self::AMAZON_SESSION_ID,
        $method = Config::CODE,
        $quoteActive = false,
        $lastTransId = self::AMAZON_SESSION_ID,
        $chargePermissionId = null
    ) {
        $payment = $this->createStub(Payment::class);
        $payment->method('getMethod')->willReturn($method);
        $payment->method('getLastTransId')->willReturn($lastTransId);
        $payment->method('getAdditionalInformation')->willReturnCallback(
            function ($key) use ($amazonSessionId, $chargePermissionId) {
                $info = ['amazon_session_id' => $amazonSessionId, 'charge_permission_id' => $chargePermissionId];
                return $info[$key] ?? null;
            }
        );

        $order = $this->createStub(Order::class);
        $order->method('getData')->willReturn(['entity_id' => 7]);
        $order->method('getState')->willReturn($state);
        $order->method('getPayment')->willReturn($payment);
        $order->method('getStoreId')->willReturn(self::ORDER_STORE_ID);

        $quote = $this->createStub(Quote::class);
        $quote->method('getIsActive')->willReturn($quoteActive);

        $this->checkoutSession->method('getLastRealOrder')->willReturn($order);
        $this->checkoutSession->method('getQuote')->willReturn($quote);
        $this->order = $order;
        $this->quote = $quote;
    }

    /**
     * Order placed before authorization, and the buyer cancelled at Amazon
     */
    private function givenPendingAmazonOrderInSession()
    {
        $this->givenAmazonOrderInSession();
        $this->givenAmazonSession(
            ['status' => 200, 'statusDetails' => ['state' => 'Canceled', 'reasonCode' => 'BuyerCanceled']]
        );
    }

    /**
     * What AmazonPayAdapter::getCheckoutSession() returns
     *
     * @param mixed $response
     */
    private function givenAmazonSession($response)
    {
        $this->amazonAdapter->method('getCheckoutSession')->willReturn($response);
    }

    private function expectOrderLeftAlone()
    {
        $this->checkoutSessionManagement->expects($this->never())->method('cancelOrder');
        $this->checkoutSession->expects($this->never())->method('restoreQuote');
    }

    private function expectRedirectToCart()
    {
        $this->redirect->expects($this->once())->method('setPath')->with('checkout/cart');
        $this->redirect->expects($this->never())->method('setUrl');
    }

    public function testExternalUrlRedirectsToCart()
    {
        $this->redirectParam = base64_encode(self::OTHER_URL);
        $this->expectRedirectToCart();

        $this->assertSame($this->redirect, $this->createController()->execute());
    }

    public function testMalformedAndForeignUrlsRedirectToCart()
    {
        $urls = [
            '//other.example/',
            '/\\other.example',
            'https:\\\\other.example',
            'https:/other.example',
            'https://shop.example.com@other.example/',
            'https://shop.example.com.other.example/',
            'javascript:void(0)',
            "https://shop.example.com/\r\nx",
            'https://shop.example.com/a\\b',
        ];
        foreach ($urls as $url) {
            $this->setUp();
            $this->redirectParam = base64_encode($url);
            $this->expectRedirectToCart();
            $this->createController()->execute();
        }
    }

    public function testStoreUrlIsKept()
    {
        $target = self::STORE_URL . 'gear/bags.html?a=1&b=2';
        $this->redirectParam = base64_encode($target);
        $this->redirect->expects($this->once())->method('setUrl')->with($target);
        $this->redirect->expects($this->never())->method('setPath');

        $this->createController()->execute();
    }

    public function testPlusSignTurnedIntoSpaceStillDecodes()
    {
        // base64 of this URL contains "+"; an unencoded "+" in a query string arrives as " "
        $target = self::STORE_URL . '?q=>>>';
        $encoded = base64_encode($target);
        $this->assertStringContainsString('+', $encoded);
        $this->redirectParam = str_replace('+', ' ', $encoded);
        $this->redirect->expects($this->once())->method('setUrl')->with($target);

        $this->createController()->execute();
    }

    public function testInvalidBase64RedirectsToCart()
    {
        // The second value decodes to the store URL if the stray "!" is skipped; strict decoding refuses it
        $this->assertSame(self::STORE_URL, base64_decode('aHR0cHM6Ly9zaG9wLmV4YW1wbGUuY29tLw!=='));
        foreach (['not-base64!!!', 'aHR0cHM6Ly9zaG9wLmV4YW1wbGUuY29tLw!=='] as $param) {
            $this->setUp();
            $this->redirectParam = $param;
            $this->expectRedirectToCart();

            $this->createController()->execute();
        }
    }

    public function testArrayParamRedirectsToCart()
    {
        $this->redirectParam = [base64_encode(self::OTHER_URL)];
        $this->expectRedirectToCart();

        $this->createController()->execute();
    }

    public function testMissingParamRedirectsToCartAndLeavesOrderAlone()
    {
        foreach ([null, '', '0'] as $param) {
            $this->setUp();
            $this->redirectParam = $param;
            $this->givenPendingAmazonOrderInSession();
            $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
            $this->expectOrderLeftAlone();
            $this->expectRedirectToCart();

            $this->createController()->execute();
        }
    }

    public function testCancelMessageIsShownOnEveryReturn()
    {
        foreach ([null, base64_encode(self::STORE_URL), base64_encode(self::OTHER_URL)] as $param) {
            $this->setUp();
            $this->redirectParam = $param;
            $this->givenPendingAmazonOrderInSession();
            $this->messageManager->expects($this->once())->method('addErrorMessage')
                ->with(__('This transaction was cancelled. Please try again.'));

            $this->createController()->execute();
        }
    }

    public function testPendingOrderIsStillCancelledWhenRedirectIsValid()
    {
        $this->redirectParam = base64_encode(self::STORE_URL . 'gear.html');
        $this->givenPendingAmazonOrderInSession();
        $this->checkoutSessionManagement->expects($this->once())->method('cancelOrder');
        $this->checkoutSession->expects($this->once())->method('restoreQuote');
        $this->redirect->expects($this->once())->method('setUrl')->with(self::STORE_URL . 'gear.html');

        $this->createController()->execute();
    }

    public function testPendingOrderIsStillCancelledWhenRedirectIsRejected()
    {
        // Order handling is unchanged; only the destination is replaced
        $this->redirectParam = base64_encode(self::OTHER_URL);
        $this->givenPendingAmazonOrderInSession();
        $this->checkoutSessionManagement->expects($this->once())->method('cancelOrder');
        $this->checkoutSession->expects($this->once())->method('restoreQuote');
        $this->expectRedirectToCart();

        $this->createController()->execute();
    }

    public function testOrderInOtherStatesIsNotCancelled()
    {
        // Only payment_review and processing orders can be cancelled
        foreach ([Order::STATE_COMPLETE, Order::STATE_CLOSED, Order::STATE_NEW,
                     Order::STATE_PENDING_PAYMENT, Order::STATE_HOLDED, Order::STATE_CANCELED] as $state) {
            $this->setUp();
            $this->redirectParam = base64_encode(self::OTHER_URL);
            $this->givenAmazonOrderInSession($state);
            // Even if Amazon said Canceled, a non-pending order is never touched and Amazon is not asked
            $this->givenAmazonSession(['statusDetails' => ['state' => 'Canceled']]);
            $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
            $this->expectOrderLeftAlone();
            $this->expectRedirectToCart();

            $this->createController()->execute();
        }
    }

    public function testPendingOrderIsCancelledOnlyWhenAmazonSaysCanceled()
    {
        $this->redirectParam = base64_encode(self::STORE_URL . 'gear.html');
        $this->givenPendingAmazonOrderInSession();
        $this->amazonAdapter->expects($this->once())->method('getCheckoutSession')
            ->with(self::ORDER_STORE_ID, self::AMAZON_SESSION_ID);
        $this->checkoutSessionManagement->expects($this->once())->method('cancelOrder')
            ->with($this->identicalTo($this->order), $this->identicalTo($this->quote));
        $this->checkoutSession->expects($this->once())->method('restoreQuote');

        $this->createController()->execute();
    }

    public function testDeclinedPaymentIsCancelled()
    {
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession();
        $this->givenAmazonSession(
            ['status' => 200, 'statusDetails' => ['state' => 'Canceled', 'reasonCode' => 'Declined']]
        );
        $this->checkoutSessionManagement->expects($this->once())->method('cancelOrder');
        $this->checkoutSession->expects($this->once())->method('restoreQuote');

        $this->createController()->execute();
    }

    public function testPaidProcessingOrderIsNotCancelledEvenIfAmazonSaysCanceled()
    {
        // Paid order: the last transaction is the charge and a charge permission is set
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession(
            Order::STATE_PROCESSING,
            self::AMAZON_SESSION_ID,
            Config::CODE,
            false,
            'S01-0000000-0000001-C000001',
            'S01-0000000-0000001'
        );
        $this->givenAmazonSession(['statusDetails' => ['state' => 'Canceled']]);
        $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
        $this->expectOrderLeftAlone();

        $this->createController()->execute();
    }

    public function testAsyncPendingOrderWithChargeIsNotCancelled()
    {
        // payment_review after completion (AuthorizationInitiated): charge permission exists
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession(
            Order::STATE_PAYMENT_REVIEW,
            self::AMAZON_SESSION_ID,
            Config::CODE,
            false,
            self::AMAZON_SESSION_ID,
            'S01-0000000-0000001'
        );
        $this->givenAmazonSession(['statusDetails' => ['state' => 'Canceled']]);
        $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
        $this->expectOrderLeftAlone();

        $this->createController()->execute();
    }

    public function testStaleSessionIdFromEarlierAttemptIsNotUsed()
    {
        // Order carries an old Canceled session id copied from the quote, but its transaction is something else
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession(
            Order::STATE_PAYMENT_REVIEW,
            self::AMAZON_SESSION_ID,
            Config::CODE,
            false,
            'S01-0000000-0000000-C000000'
        );
        $this->givenAmazonSession(['statusDetails' => ['state' => 'Canceled']]);
        $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
        $this->expectOrderLeftAlone();

        $this->createController()->execute();
    }

    public function testVaultOrderIsNeverCancelled()
    {
        // Saved Amazon Pay (vault) payments never redirect to Amazon, so they never return to this controller
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession(Order::STATE_PAYMENT_REVIEW, self::AMAZON_SESSION_ID, Config::VAULT_CODE);
        $this->givenAmazonSession(['statusDetails' => ['state' => 'Canceled']]);
        $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
        $this->expectOrderLeftAlone();

        $this->createController()->execute();
    }

    public function testUnpaidProcessingOrderIsCancelledWhenAmazonSaysCanceled()
    {
        // Order placed before authorization where setOrderPendingPaymentReview failed and left it processing
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession(Order::STATE_PROCESSING);
        $this->givenAmazonSession(
            ['status' => 200, 'statusDetails' => ['state' => 'Canceled', 'reasonCode' => 'BuyerCanceled']]
        );
        $this->checkoutSessionManagement->expects($this->once())->method('cancelOrder');
        $this->checkoutSession->expects($this->once())->method('restoreQuote');

        $this->createController()->execute();
    }

    public function testUnpaidProcessingOrderIsLeftAloneWhenAmazonSaysCompleted()
    {
        // Partial failure after completeCheckoutSession: locally looks unpaid, but Amazon completed the checkout
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession(Order::STATE_PROCESSING);
        $this->givenAmazonSession(['status' => 200, 'statusDetails' => ['state' => 'Completed']]);
        $this->amazonAdapter->expects($this->once())->method('getCheckoutSession');
        $this->expectOrderLeftAlone();

        $this->createController()->execute();
    }

    public function testAmazonErrorThrowableIsLoggedAndOrderLeftAlone()
    {
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession();
        $this->amazonAdapter->method('getCheckoutSession')
            ->willThrowException($error = new \Error('Cannot use a scalar value as an array'));
        $this->exceptionLogger->expects($this->once())->method('logException')
            ->with($this->callback(function ($logged) use ($error) {
                return $logged instanceof \Exception && $logged->getPrevious() === $error
                    && $logged->getMessage() === $error->getMessage();
            }));
        $this->expectOrderLeftAlone();
        $this->redirect->expects($this->once())->method('setUrl')->with(self::STORE_URL);

        $this->createController()->execute();
    }

    public function testPendingOrderIsLeftAloneForEveryOtherAmazonAnswer()
    {
        $responses = [
            'Completed (async authorization still pending)' => [
                'status' => 200,
                'statusDetails' => ['state' => 'Completed'],
            ],
            'Open (buyer came back without cancelling)' => ['status' => 200, 'statusDetails' => ['state' => 'Open']],
            'lower-case state' => ['status' => 200, 'statusDetails' => ['state' => 'canceled']],
            'Canceled but no HTTP status' => ['statusDetails' => ['state' => 'Canceled']],
            'Canceled but HTTP 404' => ['status' => 404, 'statusDetails' => ['state' => 'Canceled']],
            'Canceled but HTTP 500' => ['status' => 500, 'statusDetails' => ['state' => 'Canceled']],
            '404 not found' => ['status' => 404, 'reasonCode' => 'ResourceNotFound', 'message' => 'x'],
            '400 bad request' => ['status' => 400, 'reasonCode' => 'InvalidParameterValue'],
            '500 server error' => ['status' => 500],
            '503 throttled' => ['status' => 503, 'reasonCode' => 'TooManyRequests'],
            'empty response (timeout)' => ['status' => null],
            'empty array' => [],
            'null' => null,
            'statusDetails not an array' => ['statusDetails' => 'Canceled'],
        ];
        foreach ($responses as $label => $response) {
            $this->setUp();
            $this->redirectParam = base64_encode(self::STORE_URL);
            $this->givenAmazonOrderInSession();
            $this->givenAmazonSession($response);
            $this->amazonAdapter->expects($this->once())->method('getCheckoutSession');
            $this->expectOrderLeftAlone();
            $this->redirect->expects($this->once())->method('setUrl')->with(self::STORE_URL);

            $this->createController()->execute();
            $this->addToAssertionCount(1);
        }
    }

    public function testAmazonExceptionIsLoggedAndOrderLeftAlone()
    {
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession();
        $this->amazonAdapter->method('getCheckoutSession')
            ->willThrowException($exception = new \RuntimeException('cURL error 28: Operation timed out'));
        $this->exceptionLogger->expects($this->once())->method('logException')
            ->with($this->identicalTo($exception));
        $this->expectOrderLeftAlone();
        $this->redirect->expects($this->once())->method('setUrl')->with(self::STORE_URL);

        $this->createController()->execute();
    }

    public function testMissingAmazonSessionIdLeavesOrderAloneWithoutCallingAmazon()
    {
        foreach ([null, '', ['not-a-string'], 123] as $amazonSessionId) {
            $this->setUp();
            $this->redirectParam = base64_encode(self::STORE_URL);
            $this->givenAmazonOrderInSession(
                Order::STATE_PAYMENT_REVIEW,
                $amazonSessionId,
                Config::CODE,
                false,
                $amazonSessionId
            );
            $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
            $this->expectOrderLeftAlone();

            $this->createController()->execute();
        }
    }

    public function testEmptySessionIdIsRejectedEvenWhenLastTransIdMatches()
    {
        foreach ([null, ''] as $empty) {
            $this->setUp();
            $this->redirectParam = base64_encode(self::STORE_URL);
            $this->givenAmazonOrderInSession(Order::STATE_PAYMENT_REVIEW, $empty, Config::CODE, false, $empty);
            $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
            $this->expectOrderLeftAlone();

            $this->createController()->execute();
        }
    }

    public function testStringStatusIsAccepted()
    {
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession();
        $this->givenAmazonSession(
            ['status' => '200', 'statusDetails' => ['state' => 'Canceled', 'reasonCode' => 'BuyerCanceled']]
        );
        $this->checkoutSessionManagement->expects($this->once())->method('cancelOrder');

        $this->createController()->execute();
    }

    public function testActiveQuoteSkipsAmazonCall()
    {
        // Buyer already has a new cart; the last order is not the one being cancelled
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession(Order::STATE_PAYMENT_REVIEW, self::AMAZON_SESSION_ID, Config::CODE, true);
        $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
        $this->expectOrderLeftAlone();

        $this->createController()->execute();
    }

    public function testOtherPaymentMethodSkipsAmazonCall()
    {
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession(Order::STATE_PAYMENT_REVIEW, self::AMAZON_SESSION_ID, 'checkmo');
        $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
        $this->expectOrderLeftAlone();

        $this->createController()->execute();
    }

    public function testNoOrderInSessionOnlyRedirects()
    {
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->checkoutSession->method('getLastRealOrder')->willReturn(null);
        $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
        $this->expectOrderLeftAlone();
        $this->redirect->expects($this->once())->method('setUrl')->with(self::STORE_URL);

        $this->createController()->execute();
    }

    public function testEmptyOrderInSessionOnlyRedirects()
    {
        // Magento returns an empty order object when the session has no last order id. The other getters
        // look like a pending Amazon Pay order, so only the empty data keeps it from being cancelled.
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenAmazonOrderInSession();
        $this->givenAmazonSession(['status' => 200, 'statusDetails' => ['state' => 'Canceled']]);
        $order = $this->createStub(Order::class);
        $order->method('getData')->willReturn([]);
        $order->method('getState')->willReturn(Order::STATE_PAYMENT_REVIEW);
        $order->method('getPayment')->willReturn($this->order->getPayment());
        $this->checkoutSession = $this->createMock(Session::class);
        $this->checkoutSession->method('getLastRealOrder')->willReturn($order);
        $this->checkoutSession->method('getQuote')->willReturn($this->quote);
        $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
        $this->expectOrderLeftAlone();
        $this->redirect->expects($this->once())->method('setUrl')->with(self::STORE_URL);

        $this->createController()->execute();
    }

    public function testOrderWithoutPaymentIsLeftAlone()
    {
        $this->redirectParam = base64_encode(self::STORE_URL);
        $order = $this->createStub(Order::class);
        $order->method('getData')->willReturn(['entity_id' => 7]);
        $order->method('getState')->willReturn(Order::STATE_PAYMENT_REVIEW);
        $order->method('getPayment')->willReturn(null);
        $this->checkoutSession->method('getLastRealOrder')->willReturn($order);
        $this->amazonAdapter->expects($this->never())->method('getCheckoutSession');
        $this->expectOrderLeftAlone();

        $this->createController()->execute();
    }

    public function testEveryCanceledReasonCancelsTheOrder()
    {
        // The state decides; Amazon's reason code (buyer, decline, expiry, Amazon) does not
        foreach (['BuyerCanceled', 'Declined', 'Expired', 'AmazonCanceled', null] as $reasonCode) {
            $this->setUp();
            $this->redirectParam = base64_encode(self::STORE_URL);
            $this->givenAmazonOrderInSession();
            $this->givenAmazonSession(
                ['status' => 200, 'statusDetails' => ['state' => 'Canceled', 'reasonCode' => $reasonCode]]
            );
            $this->checkoutSessionManagement->expects($this->once())->method('cancelOrder');
            $this->checkoutSession->expects($this->once())->method('restoreQuote');

            $this->createController()->execute();
        }
    }

    public function testOrderIsCancelledBeforeTheCartIsRestored()
    {
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenPendingAmazonOrderInSession();
        $calls = [];
        $this->checkoutSessionManagement->expects($this->once())->method('cancelOrder')
            ->willReturnCallback(function () use (&$calls) {
                $calls[] = 'cancelOrder';
            });
        $this->checkoutSession->expects($this->once())->method('restoreQuote')
            ->willReturnCallback(function () use (&$calls) {
                $calls[] = 'restoreQuote';
                return true;
            });

        $this->createController()->execute();

        $this->assertSame(['cancelOrder', 'restoreQuote'], $calls);
    }

    public function testCancelFailureAfterAmazonSaysCanceledPropagatesWithoutRestoringQuote()
    {
        // Unchanged behaviour: an error while cancelling is not swallowed
        $this->redirectParam = base64_encode(self::STORE_URL);
        $this->givenPendingAmazonOrderInSession();
        $this->checkoutSessionManagement->method('cancelOrder')
            ->willThrowException(new \Magento\Framework\Exception\LocalizedException(__('save failed')));
        $this->checkoutSession->expects($this->never())->method('restoreQuote');

        $this->expectException(\Magento\Framework\Exception\LocalizedException::class);
        $this->createController()->execute();
    }

    public function testDisabledModuleReturns404AndDoesNothingElse()
    {
        $this->enabled = false;
        $this->redirectParam = base64_encode(self::OTHER_URL);
        $this->givenPendingAmazonOrderInSession();
        $this->forward->expects($this->once())->method('forward')->with('noroute');
        $this->redirect->expects($this->never())->method('setUrl');
        $this->redirect->expects($this->never())->method('setPath');
        $this->messageManager->expects($this->never())->method('addErrorMessage');
        $this->checkoutSessionManagement->expects($this->never())->method('cancelOrder');

        $this->assertSame($this->forward, $this->createController()->execute());
    }
}
