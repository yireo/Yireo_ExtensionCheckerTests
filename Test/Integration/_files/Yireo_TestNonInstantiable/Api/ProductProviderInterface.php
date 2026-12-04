<?php
declare(strict_types=1);

namespace Yireo\TestNonInstantiable\Api;

use Magento\Catalog\Api\Data\ProductInterface;

interface ProductProviderInterface
{
    public function getProduct(): ProductInterface;
}
