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
namespace Amazon\Pay\Controller\Checkout;

use Amazon\Pay\Logger\ExceptionLogger;
use Amazon\Pay\Model\Adapter\AmazonPayAdapter;
use Amazon\Pay\Model\AmazonConfig;
use Amazon\Pay\Model\CheckoutSessionManagement;
use Amazon\Pay\Model\Validator\RedirectUrlValidator;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface;
use Magento\Sales\Model\Order;
use Amazon\Pay\Gateway\Config\Config;

class Cancel implements HttpGetActionInterface
{
    /**
     * Amazon checkout session state after the buyer cancelled or the payment was declined
     */
    private const AMAZON_SESSION_STATE_CANCELED = 'Canceled';

    /**
     * @var RequestInterface
     */
    protected $request;

    /**
     * @var ResultFactory
     */
    protected $resultFactory;

    /**
     * @var Session
     */
    protected $magentoCheckoutSession;

    /**
     * @var CheckoutSessionManagement
     */
    protected $checkoutSessionManagement;

    /**
     * @var ManagerInterface
     */
    protected $messageManager;

    /**
     * @var AmazonConfig
     */
    private $amazonConfig;

    /**
     * @var RedirectUrlValidator
     */
    private $redirectUrlValidator;

    /**
     * @var AmazonPayAdapter
     */
    private $amazonAdapter;

    /**
     * @var ExceptionLogger
     */
    private $exceptionLogger;

    /**
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param Session $magentoCheckoutSession
     * @param CheckoutSessionManagement $checkoutSessionManagement
     * @param ManagerInterface $messageManager
     * @param AmazonConfig|null $amazonConfig
     * @param RedirectUrlValidator|null $redirectUrlValidator
     * @param AmazonPayAdapter|null $amazonAdapter
     * @param ExceptionLogger|null $exceptionLogger
     */
    public function __construct(
        RequestInterface $request,
        ResultFactory $resultFactory,
        Session $magentoCheckoutSession,
        CheckoutSessionManagement $checkoutSessionManagement,
        ManagerInterface $messageManager,
        ?AmazonConfig $amazonConfig = null,
        ?RedirectUrlValidator $redirectUrlValidator = null,
        ?AmazonPayAdapter $amazonAdapter = null,
        ?ExceptionLogger $exceptionLogger = null
    ) {
        $this->request = $request;
        $this->resultFactory = $resultFactory;
        $this->magentoCheckoutSession = $magentoCheckoutSession;
        $this->checkoutSessionManagement = $checkoutSessionManagement;
        $this->messageManager = $messageManager;
        $this->amazonConfig = $amazonConfig
            ?: ObjectManager::getInstance()->get(AmazonConfig::class);
        $this->redirectUrlValidator = $redirectUrlValidator
            ?: ObjectManager::getInstance()->get(RedirectUrlValidator::class);
        $this->amazonAdapter = $amazonAdapter
            ?: ObjectManager::getInstance()->get(AmazonPayAdapter::class);
        $this->exceptionLogger = $exceptionLogger
            ?: ObjectManager::getInstance()->get(ExceptionLogger::class);
    }

    /**
     * Handle cancelling Amazon Pay orders when necessary
     *
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function execute()
    {
        // Gate on the admin setting only; buyer eligibility (IP, currency) must not block the cancel return
        if (!$this->amazonConfig->isActive()) {
            return $this->resultFactory->create(ResultFactory::TYPE_FORWARD)->forward('noroute');
        }

        $redirectParam = $this->request->getParam('redirect');
        $result = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        $this->messageManager->addErrorMessage(__('This transaction was cancelled. Please try again.'));

        // redirect to cart if no redirect param provided
        if (empty($redirectParam)) {
            return $result->setPath('checkout/cart');
        }

        // Only cancel orders that were never paid and whose Amazon checkout session is cancelled
        if ($order = $this->magentoCheckoutSession->getLastRealOrder()) {
            if (!empty($order->getData())
                && in_array($order->getState(), [Order::STATE_PAYMENT_REVIEW, Order::STATE_PROCESSING], true)
                && $order->getPayment()
                && $order->getPayment()->getMethod() === Config::CODE
            ) {
                $quote = $this->magentoCheckoutSession->getQuote();

                if (!$quote->getIsActive() && $this->isAmazonCheckoutCanceled($order)) {
                    $this->checkoutSessionManagement->cancelOrder($order, $quote);

                    $this->magentoCheckoutSession->restoreQuote();
                }
            }
        }

        $redirectUrl = $this->decodeRedirectParam($redirectParam);
        if ($redirectUrl === null || !$this->redirectUrlValidator->isValid($redirectUrl)) {
            // Only redirect to a store base URL of this installation; anything else goes to the cart
            return $result->setPath('checkout/cart');
        }

        return $result->setUrl($redirectUrl);
    }

    /**
     * True only if the order was never paid and Amazon reports its checkout session as cancelled
     *
     * The order must still be waiting on the checkout session it was placed with: its last transaction is
     * that session (set when the order is placed before authorization) and it has no charge permission.
     * A paid order, or one carrying a stale session id from an earlier attempt, fails this without calling
     * Amazon. Any Amazon answer other than a successful response with state Canceled (Open, Completed, an
     * error response, an exception) leaves the order alone. An order left in payment_review is resolved by
     * the amazon_pay_cleanup_sessions cron; one left in processing (placement-time status update failed) is not.
     *
     * @param Order $order
     * @return bool
     */
    private function isAmazonCheckoutCanceled(Order $order)
    {
        $payment = $order->getPayment();
        $amazonSessionId = $payment->getAdditionalInformation('amazon_session_id');
        if (!is_string($amazonSessionId) || $amazonSessionId === ''
            || $payment->getLastTransId() !== $amazonSessionId
            || !empty($payment->getAdditionalInformation('charge_permission_id'))
        ) {
            return false;
        }

        try {
            $amazonSession = $this->amazonAdapter->getCheckoutSession($order->getStoreId(), $amazonSessionId);
        } catch (\Throwable $e) {
            $this->exceptionLogger->logException(
                $e instanceof \Exception ? $e : new \RuntimeException($e->getMessage(), 0, $e)
            );
            return false;
        }

        return is_array($amazonSession)
            && (int)($amazonSession['status'] ?? 0) === 200
            && ($amazonSession['statusDetails']['state'] ?? null) === self::AMAZON_SESSION_STATE_CANCELED;
    }

    /**
     * Decode the base64 "redirect" param, or return null if it is not valid base64
     *
     * @param mixed $redirectParam
     * @return string|null
     */
    private function decodeRedirectParam($redirectParam)
    {
        if (!is_string($redirectParam)) {
            return null;
        }

        // An unencoded "+" in the URL (path or query) arrives here as a space after URL decoding
        $redirectParam = str_replace(' ', '+', $redirectParam);

        // phpcs:ignore Magento2.Functions.DiscouragedFunction
        $decoded = base64_decode($redirectParam, true);

        return $decoded === false ? null : $decoded;
    }
}
