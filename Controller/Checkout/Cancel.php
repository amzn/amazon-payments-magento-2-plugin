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
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param Session $magentoCheckoutSession
     * @param CheckoutSessionManagement $checkoutSessionManagement
     * @param ManagerInterface $messageManager
     * @param AmazonConfig|null $amazonConfig
     * @param RedirectUrlValidator|null $redirectUrlValidator
     */
    public function __construct(
        RequestInterface $request,
        ResultFactory $resultFactory,
        Session $magentoCheckoutSession,
        CheckoutSessionManagement $checkoutSessionManagement,
        ManagerInterface $messageManager,
        ?AmazonConfig $amazonConfig = null,
        ?RedirectUrlValidator $redirectUrlValidator = null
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

        // check if there is an order still in the session, then and cancel it
        if ($order = $this->magentoCheckoutSession->getLastRealOrder()) {
            if (!empty($order->getData())
                && $order->getState() !== Order::STATE_CANCELED
                && $order->getPayment()
                && (
                    $order->getPayment()->getMethod() === Config::CODE ||
                    $order->getPayment()->getMethod() === Config::VAULT_CODE
                    )
            ) {
                $quote = $this->magentoCheckoutSession->getQuote();

                if (!$quote->getIsActive()) {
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
