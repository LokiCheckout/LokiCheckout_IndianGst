<?php
declare(strict_types=1);

namespace LokiCheckout\IndianGst\Test\Integration\Setup\Patch\Data;

use Magento\Customer\Api\AddressMetadataInterface;
use Magento\Eav\Model\Config as EavConfig;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

class UpdateGstNumberAttributeValidationTest extends TestCase
{
    public function testValidationRulesAreSet(): void
    {
        $attribute = $this->getEavConfig()->getAttribute('customer_address', 'gst_number');

        $this->assertSame(
            ['min_text_length' => 15, 'max_text_length' => 15, 'input_validation' => 'alphanumeric'],
            $attribute->getValidateRules()
        );
        $this->assertSame('striptags', $attribute->getInputFilter());
    }

    public function testUsedInFormsIsRestricted(): void
    {
        $usedInForms = $this->getEavConfig()->getAttribute('customer_address', 'gst_number')->getUsedInForms();
        sort($usedInForms);

        $this->assertSame(['adminhtml_checkout', 'adminhtml_customer_address', 'customer_address_edit'], $usedInForms);
    }

    public function testAttributeMetadataRejectsInvalidInput(): void
    {
        $metadata = Bootstrap::getObjectManager()->get(AddressMetadataInterface::class);
        $rules = [];
        foreach ($metadata->getAttributeMetadata('gst_number')->getValidationRules() as $rule) {
            $rules[$rule->getName()] = $rule->getValue();
        }

        $this->assertSame('15', (string)$rules['max_text_length']);
        $this->assertSame('alphanumeric', $rules['input_validation']);
    }

    private function getEavConfig(): EavConfig
    {
        $eavConfig = Bootstrap::getObjectManager()->get(EavConfig::class);
        $eavConfig->clear();

        return $eavConfig;
    }
}
