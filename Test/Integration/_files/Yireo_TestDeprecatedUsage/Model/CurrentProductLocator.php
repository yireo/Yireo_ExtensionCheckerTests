<?php
declare(strict_types=1);

namespace Yireo\TestDeprecatedUsage\Model;

use Magento\Framework\Registry;

class CurrentProductLocator
{
    public function __construct(
        private Registry $registry
    ) {
    }

    public function getCurrentProductId(): int
    {
        return (int)$this->registry->registry('current_product_id');
    }
}
