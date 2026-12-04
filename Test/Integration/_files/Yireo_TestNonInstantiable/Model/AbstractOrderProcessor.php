<?php
declare(strict_types=1);

namespace Yireo\TestNonInstantiable\Model;

use Magento\Sales\Api\OrderRepositoryInterface;

abstract class AbstractOrderProcessor
{
    public function __construct(
        protected OrderRepositoryInterface $orderRepository
    ) {
    }

    abstract public function process(int $orderId): void;
}
