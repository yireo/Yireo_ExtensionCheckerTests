<?php
declare(strict_types=1);

namespace Yireo\TestCrossVendor\Model;

use Yireo\Test1\Model\ProductLoader;

class ProductConsumer
{
    public function __construct(
        private ProductLoader $productLoader
    ) {
    }

    public function getProductLoader(): ProductLoader
    {
        return $this->productLoader;
    }
}
