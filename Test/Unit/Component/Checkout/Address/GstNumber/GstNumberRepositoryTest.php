<?php
declare(strict_types=1);

namespace LokiCheckout\IndianGst\Test\Unit\Component\Checkout\Address\GstNumber;

use LokiCheckout\Core\Util\Component\AddressStateProvider;
use LokiCheckout\IndianGst\Component\Checkout\Address\GstNumber\GstNumberRepository;
use Magento\Framework\Event\Manager as EventManager;
use PHPUnit\Framework\TestCase;

class GstNumberRepositoryTest extends TestCase
{
    public function testNonScalarValuesAreIgnored(): void
    {
        $addressStateProvider = $this->createMock(AddressStateProvider::class);
        $addressStateProvider->expects($this->never())->method('getAddressState');

        $eventManager = $this->createMock(EventManager::class);
        $eventManager->expects($this->never())->method('dispatch');

        $repository = new GstNumberRepository($addressStateProvider, $eventManager);
        $repository->saveValue(['27AAPFU0939F1ZV']);
        $repository->saveValue(new \stdClass());
        $repository->saveValue(null);
    }
}
