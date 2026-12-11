<?php
declare(strict_types=1);

namespace LokiCheckout\IndianGst\Component\Checkout\Address\GstNumber;

use LokiCheckout\Core\Component\Base\AddressField\AddressFieldRepository;

class GstNumberRepository extends AddressFieldRepository
{
    public function saveValue(mixed $value): void
    {
        if (!is_scalar($value)) {
            return;
        }

        parent::saveValue($value);
    }
}
