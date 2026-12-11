<?php
declare(strict_types=1);

namespace LokiCheckout\IndianGst\Validator\Quote;

use LokiCheckout\IndianGst\Component\Checkout\Address\GstNumber\GstNumberViewModel;
use LokiCheckout\IndianGst\Config\Config;
use LokiCheckout\IndianGst\Validator\IndianGstNumberValidator;
use Magento\Framework\Validation\ValidationResultFactory;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\ValidationRules\QuoteValidationRuleInterface;

class GstNumberValidationRule implements QuoteValidationRuleInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly IndianGstNumberValidator $gstNumberValidator,
        private readonly ValidationResultFactory $validationResultFactory,
    ) {
    }

    public function validate(Quote $quote): array
    {
        $addresses = [$quote->getBillingAddress()];
        if (false === $quote->isVirtual()) {
            $addresses[] = $quote->getShippingAddress();
        }

        $errors = [];
        foreach ($addresses as $address) {
            foreach ($this->validateAddress($address, (int)$quote->getStoreId()) as $error) {
                $errors[] = $error;
            }
        }

        return [$this->validationResultFactory->create(['errors' => array_values(array_unique($errors))])];
    }

    private function validateAddress(Address $address, int $storeId): array
    {
        if ($address->getCountryId() !== GstNumberViewModel::COUNTRY_ID) {
            return [];
        }

        $gstNumber = $address->getData('gst_number');
        if (!is_scalar($gstNumber) || trim((string)$gstNumber, " \f\n\r\t\v\x00") === '') {
            if ($this->config->isGstNumberRequired($storeId)) {
                return [(string)__('A GST Number is required for addresses in India')];
            }

            return [];
        }

        $result = $this->gstNumberValidator->validate($gstNumber);
        if (true === $result) {
            return [];
        }

        return array_map('strval', $result);
    }
}
