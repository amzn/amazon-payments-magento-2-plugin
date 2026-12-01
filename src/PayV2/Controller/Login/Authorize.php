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
namespace Amazon\PayV2\Controller\Login;

use Amazon\PayV2\Api\Data\AmazonCustomerInterface;
use Amazon\PayV2\Domain\ValidationCredentials;
use Amazon\PayV2\Model\SignInState;
use Magento\Framework\Exception\ValidatorException;
use Magento\Framework\Exception\NotFoundException;
use Zend_Validate;

class Authorize extends \Amazon\PayV2\Controller\Login
{
    /**
     * {@inheritdoc}
     */
    public function execute()
    {
        if (!$this->amazonConfig->isLwaEnabled()) {
            throw new NotFoundException(__('Action is not available'));
        }

        if (!$this->isValidToken()) {
            return $this->getRedirectLogin();
        }

        // The return URL is a plain GET, so make sure this browser is the one that started the sign-in
        if (!$this->signInState->validate($this->getRequest()->getParam(SignInState::PARAM_NAME))) {
            $this->logger->error('Amazon Sign-in return rejected: missing or invalid sign-in state');
            $this->messageManager->addErrorMessage(__('Your Amazon sign-in session has expired. Please try again.'));
            return $this->getRedirectLogin();
        }

        $token = $this->getRequest()->getParam('buyerToken');

        try {
            $amazonCustomer = $this->getAmazonCustomer($token);
            if ($amazonCustomer) {
                $processed = $this->processAmazonCustomer($amazonCustomer);

                if ($processed instanceof ValidationCredentials) {
                    $this->session->setValidationCredentials($processed);
                    $this->session->setAmazonCustomer($amazonCustomer);
                    return $this->_redirect($this->_url->getRouteUrl('*/*/validate'));
                } else {
                    $this->session->login($processed);
                }
            }
        } catch (ValidatorException $e) {
            $this->logger->error($e);
            $this->messageManager->addErrorMessage($e->getMessage());
            $this->_eventManager->dispatch('amazon_login_authorize_validation_error', ['exception' => $e]);
            $this->_eventManager->dispatch('amazon_login_authorize_error', ['exception' => $e]);
        } catch (\Exception $e) {
            $this->logger->error($e);
            $this->messageManager->addErrorMessage(__('Error processing Amazon Login'));
            $this->_eventManager->dispatch('amazon_login_authorize_error', ['exception' => $e]);
        }

        return $this->getRedirectAccount();
    }

    protected function processAmazonCustomer(AmazonCustomerInterface $amazonCustomer)
    {
        $customerData = $this->matcher->match($amazonCustomer);

        if (null === $customerData) {
            return $this->createCustomer($amazonCustomer);
        }

        // An Amazon ID is never linked to an existing account without the password of that account,
        // and this applies to a logged-in session too
        if ($amazonCustomer->getId() != $customerData->getExtensionAttributes()->getAmazonId()) {
            return new ValidationCredentials($customerData->getId(), $amazonCustomer->getId());
        }

        return $customerData;
    }

    protected function createCustomer(AmazonCustomerInterface $amazonCustomer)
    {
        if (! Zend_Validate::is($amazonCustomer->getEmail(), 'EmailAddress')) {
            throw new ValidatorException(__('the email address for your Amazon account is invalid'));
        }

        $customerData = $this->customerLinkManagement->create($amazonCustomer);
        $this->customerLinkManagement->updateLink($customerData->getId(), $amazonCustomer->getId());

        return $customerData;
    }
}
