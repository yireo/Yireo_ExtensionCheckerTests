<?php
declare(strict_types=1);

namespace Yireo\TestUnitTests\Test\Mftf\Helper;

use Magento\Sales\Api\OrderRepositoryInterface;

class OrderHelper
{
    public function __construct(
        private OrderRepositoryInterface $orderRepository
    ) {
    }

    public function getOrderRepository(): OrderRepositoryInterface
    {
        return $this->orderRepository;
    }
}
