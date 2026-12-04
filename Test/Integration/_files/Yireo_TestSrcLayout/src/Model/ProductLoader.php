<?php
declare(strict_types=1);

namespace Yireo\TestSrcLayout\Model;

use Magento\Catalog\Api\ProductRepositoryInterface;

class ProductLoader
{
    public function __construct(
        private ProductRepositoryInterface $productRepository
    ) {
    }

    public function getProductRepository(): ProductRepositoryInterface
    {
        return $this->productRepository;
    }
}
