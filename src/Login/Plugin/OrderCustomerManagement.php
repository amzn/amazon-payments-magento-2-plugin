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
namespace Amazon\Login\Plugin;

use Amazon\Login\Api\CustomerManagerInterface;
use Amazon\Login\Helper\Session as LoginSessionHelper;
use Amazon\Payment\Model\Method\Amazon as AmazonPaymentMethod;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Sales\Api\OrderCustomerManagementInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

class OrderCustomerManagement
{
    /**
     * @var LoginSessionHelper
     */
    protected $loginSessionHelper;

    /**
     * @var OrderRepositoryInterface
     */
    protected $orderRepository;

    /**
     * @var CustomerManagerInterface
     */
    protected $customerManager;

    /**
     * @param LoginSessionHelper $loginSessionHelper
     * @param OrderRepositoryInterface $orderRepository
     * @param CustomerManagerInterface $customerManager
     */
    public function __construct(
        LoginSessionHelper $loginSessionHelper,
        OrderRepositoryInterface $orderRepository,
        CustomerManagerInterface $customerManager
    ) {
        $this->loginSessionHelper = $loginSessionHelper;
        $this->orderRepository = $orderRepository;
        $this->customerManager = $customerManager;
    }

    /**
     * @param OrderCustomerManagementInterface $subject
     * @param \Closure $proceed
     * @param int $orderId
     * @return CustomerInterface
     */
    public function aroundCreate(OrderCustomerManagementInterface $subject, \Closure $proceed, $orderId)
    {
        /** @var \Magento\Customer\Api\Data\CustomerInterface $customerData */
        $customerData = $proceed($orderId);
        $paymentMethodName = $this->orderRepository->get($orderId)->getPayment()->getMethod();
        $isAmazonPayment = $paymentMethodName === AmazonPaymentMethod::PAYMENT_METHOD_CODE;
        $amazonCustomer = $this->loginSessionHelper->getAmazonCustomer();

        // The Amazon customer in session isn't proof of ownership on its own, so only link it
        // to the new account when that account uses the same (Amazon-verified) email address
        if ($isAmazonPayment && $amazonCustomer && $this->isSameEmail($amazonCustomer, $customerData)) {
            $this->customerManager->updateLink($customerData->getId(), $amazonCustomer->getId());
            $this->loginSessionHelper->clearAmazonCustomer();
        }

        return $customerData;
    }

    /**
     * True if the Amazon customer and the Magento customer have the same email address
     *
     * @param \Amazon\Core\Domain\AmazonCustomer $amazonCustomer
     * @param CustomerInterface $customer
     * @return bool
     */
    private function isSameEmail($amazonCustomer, $customer)
    {
        $amazonEmail = (string)$amazonCustomer->getEmail();

        return $amazonEmail !== ''
            && strcasecmp($amazonEmail, (string)$customer->getEmail()) === 0;
    }
}
