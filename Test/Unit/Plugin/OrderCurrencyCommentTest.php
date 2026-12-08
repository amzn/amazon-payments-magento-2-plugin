<?php
/**
 * Copyright 2026 Amazon.com, Inc. or its affiliates. All Rights Reserved.
 * SPDX-License-Identifier: Apache-2.0
 */
namespace Amazon\Pay\Test\Unit\Plugin;

use Amazon\Pay\Plugin\OrderCurrencyComment;
use ErrorException;
use Magento\Framework\Phrase;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Payment;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class OrderCurrencyCommentTest extends TestCase
{
    public function testNullTransactionIdLeavesFormattedAmountUnchanged(): void
    {
        $this->assertFormattedAmount(null, null, false);
    }

    public function testVoidAndCancellationFormattingIsPreserved(): void
    {
        $this->assertFormattedAmount('charge-void', null, true);
        $this->assertFormattedAmount('charge-void-suffix', null, true);
        $this->assertFormattedAmount(null, new Phrase('Canceled order online'), true);
        $this->assertFormattedAmount('charge', new Phrase('Canceled order online'), true);
    }

    public function testOtherPaymentsLeaveFormattedAmountUnchanged(): void
    {
        $this->assertFormattedAmount('', null, false);
        $this->assertFormattedAmount('charge', null, false);
        $this->assertFormattedAmount(null, new Phrase('Refunded online'), false);
        $this->assertFormattedAmount(null, null, false, 'EUR');
        $this->assertFormattedAmount('charge-void', null, false, 'EUR');
        $this->assertFormattedAmount(null, null, false, 'SEK', 'checkmo');
    }

    private function assertFormattedAmount(
        ?string $transactionId,
        ?Phrase $message,
        bool $appendCurrency,
        string $orderCurrency = 'SEK',
        string $method = 'amazon_payment_v2'
    ): void {
        $order = $this->getMockBuilder(Order::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['formatPriceTxt'])
            ->getMock();
        $order->setData(['base_currency_code' => 'EUR', 'order_currency_code' => $orderCurrency]);
        $order->expects($appendCurrency ? $this->once() : $this->never())
            ->method('formatPriceTxt')
            ->with(100)
            ->willReturn('SEK 100.00');

        $payment = (new ReflectionClass(Payment::class))->newInstanceWithoutConstructor();
        $payment->setOrder($order);
        $payment->setMethod($method);
        $payment->setTransactionId($transactionId);
        $payment->setMessage($message);
        $payment->setAmountOrdered(100);

        set_error_handler(static function ($severity, $message, $file, $line) {
            if ($severity === E_DEPRECATED) {
                throw new ErrorException($message, 0, $severity, $file, $line);
            }
            return false;
        }, E_DEPRECATED);
        try {
            $result = (new OrderCurrencyComment())->afterFormatPrice($payment, 'EUR 10.00');
        } finally {
            restore_error_handler();
        }

        $this->assertSame($appendCurrency ? 'EUR 10.00 [SEK 100.00]' : 'EUR 10.00', $result);
    }
}
