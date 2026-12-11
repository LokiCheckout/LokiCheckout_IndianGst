<?php
declare(strict_types=1);

namespace LokiCheckout\IndianGst\Test\Unit\Observer;

use LokiCheckout\IndianGst\Observer\CopyGstNumberToOrderAddress;
use LokiCheckout\IndianGst\Validator\IndianGstNumberValidator;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;
use PHPUnit\Framework\TestCase;

class CopyGstNumberToOrderAddressTest extends TestCase
{
    public function testValidGstNumberIsNormalizedAndCopied(): void
    {
        $orderAddress = $this->copy(' 27aapfu0939f1zv ', 'IN');
        $this->assertSame('27AAPFU0939F1ZV', $orderAddress->getData('gst_number'));
    }

    public function testInvalidGstNumberIsNotCopied(): void
    {
        $orderAddress = $this->copy('<script>alert(1)</script>', 'IN');
        $this->assertNull($orderAddress->getData('gst_number'));
    }

    public function testNonScalarGstNumberIsNotCopied(): void
    {
        $orderAddress = $this->copy(['27AAPFU0939F1ZV'], 'IN');
        $this->assertNull($orderAddress->getData('gst_number'));
    }

    public function testGstNumberIsNotCopiedOutsideIndia(): void
    {
        $orderAddress = $this->copy('27AAPFU0939F1ZV', 'US');
        $this->assertNull($orderAddress->getData('gst_number'));
    }

    private function copy(mixed $gstNumber, string $countryId): DataObject
    {
        $quoteAddress = new DataObject(['gst_number' => $gstNumber]);
        $orderAddress = new DataObject(['country_id' => $countryId, 'gst_number' => 'stale']);

        $quote = $this->createMock(Quote::class);
        $quote->method('getShippingAddress')->willReturn($quoteAddress);
        $quote->method('getBillingAddress')->willReturn($quoteAddress);

        $order = $this->createMock(Order::class);
        $order->method('getShippingAddress')->willReturn($orderAddress);
        $order->method('getBillingAddress')->willReturn($orderAddress);

        $observer = new Observer(['event' => new Event(['quote' => $quote, 'order' => $order])]);
        (new CopyGstNumberToOrderAddress(new IndianGstNumberValidator()))->execute($observer);

        return $orderAddress;
    }
}
