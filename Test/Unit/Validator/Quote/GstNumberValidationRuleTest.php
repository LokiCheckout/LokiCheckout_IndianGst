<?php
declare(strict_types=1);

namespace LokiCheckout\IndianGst\Test\Unit\Validator\Quote;

use LokiCheckout\IndianGst\Config\Config;
use LokiCheckout\IndianGst\Validator\IndianGstNumberValidator;
use LokiCheckout\IndianGst\Validator\Quote\GstNumberValidationRule;
use Magento\Framework\Validation\ValidationResult;
use Magento\Framework\Validation\ValidationResultFactory;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use PHPUnit\Framework\TestCase;

class GstNumberValidationRuleTest extends TestCase
{
    public function testIndianAddressWithValidGstNumberPasses(): void
    {
        $errors = $this->validate(false, $this->address('IN', '27AAPFU0939F1ZV'), $this->address('IN', '07AAGFF2194N1Z1'));
        $this->assertSame([], $errors);
    }

    public function testEmptyGstNumberPassesWhenNotRequired(): void
    {
        $errors = $this->validate(false, $this->address('IN', null), $this->address('IN', ''));
        $this->assertSame([], $errors);
    }

    public function testEmptyGstNumberFailsWhenRequired(): void
    {
        $errors = $this->validate(true, $this->address('IN', null), $this->address('IN', '27AAPFU0939F1ZV'));
        $this->assertSame(['A GST Number is required for addresses in India'], $errors);
    }

    public function testInvalidGstNumberFails(): void
    {
        $errors = $this->validate(false, $this->address('IN', '<b>x</b>'), $this->address('IN', null));
        $this->assertCount(1, $errors);
        $this->assertStringContainsString('Invalid GST Number', $errors[0]);
    }

    public function testInvalidCheckCharacterFails(): void
    {
        $errors = $this->validate(false, $this->address('IN', '27AAPFU0939F1ZA'), $this->address('IN', null));
        $this->assertSame(['Invalid GST Number: The check character does not match'], $errors);
    }

    public function testNonScalarGstNumberIsTreatedAsEmpty(): void
    {
        $errors = $this->validate(true, $this->address('IN', ['27AAPFU0939F1ZV']), $this->address('US', null));
        $this->assertSame(['A GST Number is required for addresses in India'], $errors);
    }

    public function testNonIndianAddressesAreIgnored(): void
    {
        $errors = $this->validate(true, $this->address('US', 'invalid'), $this->address('NL', null));
        $this->assertSame([], $errors);
    }

    public function testShippingAddressIsIgnoredForVirtualQuote(): void
    {
        $errors = $this->validate(true, $this->address('NL', null), $this->address('IN', null), true);
        $this->assertSame([], $errors);
    }

    public function testDuplicateErrorsAreMerged(): void
    {
        $errors = $this->validate(true, $this->address('IN', ''), $this->address('IN', null));
        $this->assertSame(['A GST Number is required for addresses in India'], $errors);
    }

    private function validate(bool $required, Address $billing, Address $shipping, bool $virtual = false): array
    {
        $config = $this->createMock(Config::class);
        $config->method('isGstNumberRequired')->with(1)->willReturn($required);

        $resultFactory = $this->createMock(ValidationResultFactory::class);
        $resultFactory->method('create')->willReturnCallback(
            fn (array $data) => new ValidationResult($data['errors'])
        );

        $quote = $this->createMock(Quote::class);
        $quote->method('getBillingAddress')->willReturn($billing);
        $quote->method('getShippingAddress')->willReturn($shipping);
        $quote->method('isVirtual')->willReturn($virtual);
        $quote->method('getStoreId')->willReturn(1);

        $rule = new GstNumberValidationRule($config, new IndianGstNumberValidator(), $resultFactory);
        $results = $rule->validate($quote);

        $this->assertCount(1, $results);

        return $results[0]->getErrors();
    }

    private function address(string $countryId, mixed $gstNumber): Address
    {
        $address = $this->createMock(Address::class);
        $address->method('getCountryId')->willReturn($countryId);
        $address->method('getData')->willReturnCallback(
            fn ($key = '') => $key === 'gst_number' ? $gstNumber : null
        );

        return $address;
    }
}
