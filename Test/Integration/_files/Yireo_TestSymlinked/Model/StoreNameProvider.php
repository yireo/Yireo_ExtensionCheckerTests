<?php
declare(strict_types=1);

namespace Yireo\TestSymlinked\Model;

use Magento\Store\Model\StoreManagerInterface;

class StoreNameProvider
{
    public function __construct(
        private StoreManagerInterface $storeManager
    ) {
    }

    public function getStoreName(): string
    {
        return (string)$this->storeManager->getStore()->getName();
    }
}
