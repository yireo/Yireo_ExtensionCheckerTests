<?php
declare(strict_types=1);

namespace Yireo\TestUnitTests\Test\Fixture;

use Magento\Sales\Api\Data\OrderInterface;

class OrderFixture
{
    public function getIncrementId(OrderInterface $order): string
    {
        return (string)$order->getIncrementId();
    }
}
