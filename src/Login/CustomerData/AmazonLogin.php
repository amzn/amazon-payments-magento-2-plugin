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
namespace Amazon\Login\CustomerData;

use Amazon\Core\Helper\Data as AmazonCoreHelper;
use Amazon\Login\Model\SignInState;
use Magento\Customer\CustomerData\SectionSourceInterface;

/**
 * Private content section that hands the session's sign-in state to the Amazon button
 *
 * It's loaded through customer data rather than rendered into the page, so it works with full page cache.
 *
 * @deprecated As of February 2021, this Legacy Amazon Pay plugin has been
 * deprecated, in favor of a newer Amazon Pay version available through GitHub
 * and Magento Marketplace. Please download the new plugin for automatic
 * updates and to continue providing your customers with a seamless checkout
 * experience. Please see https://pay.amazon.com/help/E32AAQBC2FY42HS for details
 * and installation instructions.
 */
class AmazonLogin implements SectionSourceInterface
{
    /**
     * @var AmazonCoreHelper
     */
    private $amazonCoreHelper;

    /**
     * @var SignInState
     */
    private $signInState;

    /**
     * @param AmazonCoreHelper $amazonCoreHelper
     * @param SignInState $signInState
     */
    public function __construct(
        AmazonCoreHelper $amazonCoreHelper,
        SignInState $signInState
    ) {
        $this->amazonCoreHelper = $amazonCoreHelper;
        $this->signInState      = $signInState;
    }

    /**
     * {@inheritdoc}
     */
    public function getSectionData()
    {
        // Only Authorize checks the state, and it isn't available without Login with Amazon
        if (!$this->amazonCoreHelper->isLwaEnabled()) {
            return [];
        }

        return ['state' => $this->signInState->get()];
    }
}
