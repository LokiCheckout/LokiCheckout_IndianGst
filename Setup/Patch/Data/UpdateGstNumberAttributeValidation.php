<?php
declare(strict_types=1);

namespace LokiCheckout\IndianGst\Setup\Patch\Data;

use Magento\Customer\Model\ResourceModel\Attribute as AttributeResourceModel;
use Magento\Eav\Model\Config as EavConfig;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class UpdateGstNumberAttributeValidation implements DataPatchInterface
{
    public const USED_IN_FORMS = [
        'adminhtml_checkout',
        'adminhtml_customer_address',
        'customer_address_edit',
    ];

    public function __construct(
        private readonly EavSetupFactory $eavSetupFactory,
        private readonly ModuleDataSetupInterface $moduleDataSetup,
        private readonly EavConfig $eavConfig,
        private readonly AttributeResourceModel $attributeResourceModel,
        private readonly Json $serializer,
    ) {
    }

    public static function getDependencies(): array
    {
        return [AddGstNumberFieldToCustomerAddress::class];
    }

    public function getAliases(): array
    {
        return [];
    }

    public function apply(): self
    {
        $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);
        $eavSetup->updateAttribute(
            'customer_address',
            'gst_number',
            [
                'validate_rules' => $this->serializer->serialize([
                    'min_text_length' => 15,
                    'max_text_length' => 15,
                    'input_validation' => 'alphanumeric',
                ]),
                'input_filter' => 'striptags',
            ]
        );

        $this->eavConfig->clear();
        $attribute = $this->eavConfig->getAttribute('customer_address', 'gst_number');
        $attribute->setData('used_in_forms', self::USED_IN_FORMS);
        $this->attributeResourceModel->save($attribute);

        return $this;
    }
}
